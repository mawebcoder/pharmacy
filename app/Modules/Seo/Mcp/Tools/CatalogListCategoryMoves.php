<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Enums\SeoProposalStatus;
use App\Modules\Seo\Mcp\Support\CatalogFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\ProductCategoryMove;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('catalog_list_category_moves')]
#[Description('Read-only. Staged product category moves, newest first (50), filtered by status (pending, applied, rejected, stale) or suggestion_id, with the reviewer\'s note when an admin rejected one.')]
#[IsReadOnly]
final class CatalogListCategoryMoves extends SeoTool
{
    public function handle(Request $request): ResponseFactory
    {
        $input = $request->validate([
            'status' => ['sometimes', 'string', 'in:'.implode(',', SeoProposalStatus::apiNames())],
            'suggestion_id' => ['sometimes', 'integer'],
        ]);

        $moves = ProductCategoryMove::query()
            ->with('toSubcategory.category')
            ->when(isset($input['status']), fn ($query) => $query->where(ProductCategoryMove::COLUMN_STATUS, SeoProposalStatus::fromApi($input['status'])))
            ->when(isset($input['suggestion_id']), fn ($query) => $query->where(ProductCategoryMove::COLUMN_MARKETING_SUGGESTION_ID, $input['suggestion_id']))
            ->latest(ProductCategoryMove::COLUMN_ID)
            ->limit(50)
            ->get();

        return $this->answer(['moves' => $moves->map(fn (ProductCategoryMove $move): array => CatalogFacts::categoryMove($move))->values()->all()]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(SeoProposalStatus::apiNames()),
            'suggestion_id' => $schema->integer(),
        ];
    }
}
