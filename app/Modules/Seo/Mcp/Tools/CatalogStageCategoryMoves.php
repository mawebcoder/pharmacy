<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\StageProductCategoryMoves;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\CatalogFacts;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\ProductCategoryMove;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('catalog_stage_category_moves')]
#[Description('Stages moves of products to another main subcategory (1–20 moves, up to 100 products each); nothing changes on the site. Use it so one page owns a query, e.g. every sunscreen in «ضد آفتاب». Each: to_subcategory_id (catalog_list_categories), product_ids (catalog_list_products), rationale, and suggestion_id when it carries out a marketing suggestion. Refused: a product that already has that main subcategory or a pending move, an unknown product or subcategory. All or nothing. Then show the user each move (the products by name, from and to, the page URL) and apply only what they confirm with catalog_apply_category_moves.')]
final class CatalogStageCategoryMoves extends SeoTool
{
    public function handle(Request $request, StageProductCategoryMoves $stage): Response|ResponseFactory
    {
        $input = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.to_subcategory_id' => ['required', 'integer'],
            'items.*.product_ids' => ['required', 'array', 'min:1'],
            'items.*.product_ids.*' => ['integer'],
            'items.*.rationale' => ['required', 'string', 'max:1000'],
            'items.*.suggestion_id' => ['nullable', 'integer'],
        ]);

        try {
            $moves = $stage($input['items'], 'agent:'.($request->user()?->getAuthIdentifier() ?? 'stdio'));
        } catch (SeoProposalRefused $refused) {
            return $this->refused($refused);
        }

        return $this->answer(['moves' => array_map(fn (ProductCategoryMove $move): array => CatalogFacts::categoryMove($move), $moves)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'items' => $schema->array()->max(StageProductCategoryMoves::MAX_ITEMS)->items($schema->object([
                'to_subcategory_id' => $schema->integer()->description('The new main subcategory; its category becomes the main category.')->required(),
                'product_ids' => $schema->array()->max(StageProductCategoryMoves::MAX_PRODUCTS)->items($schema->integer())->required(),
                'rationale' => $schema->string()->description('Why: the query the page should own, and how the products were picked.')->required(),
                'suggestion_id' => $schema->integer()->description('The marketing suggestion this carries out, if any.'),
            ]))->required(),
        ];
    }
}
