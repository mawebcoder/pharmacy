<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\ApplySeoProposal;
use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\SeoProposal;
use App\Modules\Seo\Support\SeoFieldAllowlist;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('seo_apply_proposals')]
#[Description('CHANGES THE LIVE SITE. Applies pending proposals (1–20) to hutana.ir. Call it ONLY after you showed the user the before and after of exactly these proposal ids and the user said yes in chat; never on your own judgement and never for ids the user did not confirm. Each id is applied on its own: one field written, logged as user-confirmed-in-chat, refused if it is no longer pending, marked stale if the live value changed since it was proposed. Health (YMYL) proposals need review_note: what the user confirmed about the wording. A new slug answers with new_url; the old url redirects 301. Every change can be undone with seo_revert_change.')]
#[IsDestructive]
final class SeoApplyProposals extends SeoTool
{
    public const int MAX = 20;

    public function handle(Request $request, ApplySeoProposal $apply): ResponseFactory
    {
        $input = $request->validate([
            'proposal_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX],
            'proposal_ids.*' => ['integer', 'distinct'],
            'review_note' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);
        $results = [];

        foreach ($input['proposal_ids'] as $id) {
            $proposal = SeoProposal::query()->find((int) $id);

            if ($proposal === null) {
                $results[] = ['proposal_id' => $id, 'status' => 'refused', 'reason' => 'not_found', 'url' => null];

                continue;
            }

            try {
                $status = $apply($proposal, null, $input['review_note'] ?? null);
                $result = ['proposal_id' => $id, 'status' => $status->apiName(), 'reason' => null, 'url' => $proposal->getUrl()];

                // A new slug moves the page; the old url now redirects (301) to this one.
                if ($status === SeoProposalStatus::Applied && $proposal->getField() === SeoFieldAllowlist::FIELD_SLUG) {
                    $type = $proposal->getEntityType();
                    $result['new_url'] = $type->url(SeoFieldAllowlist::find($type, $proposal->getEntityId()));
                }

                $results[] = $result;
            } catch (SeoProposalRefused $refused) {
                $results[] = ['proposal_id' => $id, 'status' => 'refused', 'reason' => $refused->reason, 'message' => $refused->getMessage(), 'url' => $proposal->getUrl()];
            }
        }

        return $this->answer(['results' => $results]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'proposal_ids' => $schema->array()->max(self::MAX)->items($schema->integer())->description('Pending proposals the user confirmed in chat.')->required(),
            'review_note' => $schema->string()->description('Required for health (ymyl_review) proposals: what the user confirmed about the wording.'),
        ];
    }
}
