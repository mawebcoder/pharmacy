<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Actions\ApplyProductCategoryMove;
use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Models\ProductCategoryMove;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('catalog_apply_category_moves')]
#[Description('CHANGES THE LIVE SITE. Applies pending product category moves (1–20): each product gets the new main subcategory and its category, and search is updated. Call it ONLY after you showed the user exactly these moves and the user said yes in chat; never on your own judgement and never for ids the user did not confirm. Each id is applied on its own: refused if it is no longer pending, marked stale if the subcategory or a product was deleted or a product\'s main subcategory changed since it was staged. Answers with the page URL of each move.')]
#[IsDestructive]
final class CatalogApplyCategoryMoves extends SeoTool
{
    public const int MAX = 20;

    public function handle(Request $request, ApplyProductCategoryMove $apply): ResponseFactory
    {
        $input = $request->validate([
            'move_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX],
            'move_ids.*' => ['integer', 'distinct'],
        ]);
        $results = [];

        foreach ($input['move_ids'] as $id) {
            $move = ProductCategoryMove::query()->find((int) $id);

            if ($move === null) {
                $results[] = ['move_id' => $id, 'status' => 'refused', 'reason' => 'not_found'];

                continue;
            }

            try {
                $status = $apply($move, null);
                $results[] = ['move_id' => $id, 'status' => $status->apiName(), 'url' => $move->getToSubcategory()?->url(), 'products_count' => count($move->getProductIds())];
            } catch (SeoProposalRefused $refused) {
                $results[] = ['move_id' => $id, 'status' => 'refused', 'reason' => $refused->reason, 'message' => $refused->getMessage()];
            }
        }

        return $this->answer(['results' => $results]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'move_ids' => $schema->array()->max(self::MAX)->items($schema->integer())->description('Pending moves the user confirmed in chat.')->required(),
        ];
    }
}
