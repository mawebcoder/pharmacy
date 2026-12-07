<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Mcp\Support\CatalogFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\CollectionProposal;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('catalog_list_collection_proposals')]
#[Description('Lists collection proposals by status (pending, rejected, applied, stale), newest first, 50 per page, with the review note. Applied ones carry the collection id and URL; rejected ones explain why.')]
#[IsReadOnly]
final class CatalogListCollectionProposals extends SeoTool
{
    private const int PER_PAGE = 50;

    public function handle(Request $request): ResponseFactory
    {
        $input = $request->validate([
            'status' => ['sometimes', 'string', 'in:'.implode(',', array_column(SeoProposalStatus::cases(), 'value'))],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $page = (int) ($input['page'] ?? 1);
        $proposals = CollectionProposal::query()
            ->when(isset($input['status']), fn ($query) => $query->where(CollectionProposal::COLUMN_STATUS, $input['status']))
            ->latest(CollectionProposal::COLUMN_ID)
            ->forPage($page, self::PER_PAGE + 1)
            ->get();

        return $this->answer([
            'proposals' => $proposals->take(self::PER_PAGE)->map(fn (CollectionProposal $proposal): array => CatalogFacts::proposal($proposal))->values()->all(),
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
