<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\SeoChange;
use App\Modules\Seo\Models\SeoProposal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('seo_list_proposals')]
#[Description('Lists SEO proposals by status (pending, rejected, applied, stale), newest first, 50 per page, with the review note. Applied ones carry change_id, for seo_revert_change; rejected ones explain why, so new wording can be proposed.')]
#[IsReadOnly]
final class SeoListProposals extends SeoTool
{
    private const int PER_PAGE = 50;

    public function handle(Request $request): Response|ResponseFactory
    {
        $input = $request->validate([
            'status' => ['sometimes', 'string', 'in:'.implode(',', array_column(SeoProposalStatus::cases(), 'value'))],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $page = (int) ($input['page'] ?? 1);
        $proposals = SeoProposal::query()
            ->with('reviewer')
            ->addSelect(['change_id' => SeoChange::query()->select(SeoChange::COLUMN_ID)->whereColumn(SeoChange::COLUMN_SEO_PROPOSAL_ID, 'seo_proposals.id')->limit(1)])
            ->when(isset($input['status']), fn ($query) => $query->where(SeoProposal::COLUMN_STATUS, $input['status']))
            ->latest(SeoProposal::COLUMN_ID)
            ->forPage($page, self::PER_PAGE + 1)
            ->get();

        return $this->answer([
            'proposals' => $proposals->take(self::PER_PAGE)->map(fn (SeoProposal $proposal): array => [
                'proposal_id' => $proposal->getId(),
                'entity_type' => $proposal->getEntityType()->value,
                'entity_id' => $proposal->getEntityId(),
                'url' => $proposal->getUrl(),
                'field' => $proposal->getField(),
                'before' => $proposal->getBefore(),
                'after' => $proposal->getAfter(),
                'flags' => $proposal->getFlags(),
                'status' => $proposal->getStatus()->value,
                'change_id' => $proposal->getAttribute('change_id'),
                'review_note' => $proposal->getReviewNote(),
                'reviewed_at' => $proposal->getReviewedAt()?->toIso8601String(),
                'created_at' => $proposal->getCreatedAt()?->toIso8601String(),
            ])->values()->all(),
            'page' => $page,
            'has_more' => $proposals->count() > self::PER_PAGE,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(array_column(SeoProposalStatus::cases(), 'value')),
            'page' => $schema->integer(),
        ];
    }
}
