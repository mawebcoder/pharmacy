<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\StageSeoProposals;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\SeoChange;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('seo_revert_change')]
#[Description('Undoes a logged change by staging a proposal that sets the field back to the value it had before. Nothing changes on the site: show the user the proposal and apply it with seo_apply_proposals only after they confirm. Refused with stale when the field changed again since; when the field already has a pending proposal, the undo is staged anyway and pending_warning names it.')]
final class SeoRevertChange extends SeoTool
{
    public function handle(Request $request, StageSeoProposals $stage): Response|ResponseFactory
    {
        $input = $request->validate(['change_id' => ['required', 'integer']]);
        $change = SeoChange::query()->find((int) $input['change_id']);

        if ($change === null) {
            return $this->refused(new SeoProposalRefused('not_found', "No logged change #{$input['change_id']}."));
        }

        try {
            $proposal = $stage->revert($change, 'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'));
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer(['proposal' => [
            'proposal_id' => $proposal->getId(),
            'entity_type' => $proposal->getEntityType()->value,
            'entity_id' => $proposal->getEntityId(),
            'url' => $proposal->getUrl(),
            'field' => $proposal->getField(),
            'before' => $proposal->getBefore(),
            'after' => $proposal->getAfter(),
            'flags' => $proposal->getFlags(),
            'pending_warning' => $proposal->pendingWarning(),
            'status' => $proposal->getStatus()->apiName(),
        ]]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['change_id' => $schema->integer()->description('The id of a logged change (change_id from seo_list_proposals of applied proposals).')->required()];
    }
}
