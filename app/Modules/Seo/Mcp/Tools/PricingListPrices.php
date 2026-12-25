<?php

declare(strict_types=1);

namespace App\Modules\Seo\Mcp\Tools;

use App\Modules\Seo\Mcp\Support\SeoTool;
use App\Modules\Seo\Queries\PriceReport;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('pricing_list_prices')]
#[Description('Read-only. Every SKU for sale, 100 per page, for the pricing skill: product, variant, SKU, URL, brand, main category; box price (قیمت مصرف‌کننده), selling price, haraj and flash deal price and what is charged now, in toman; the discount from the box price; near expiry and expiry date; stock status; the gross margin as a whole percent of what is charged and its band (loss, 0-10, 10-20, 20-30, 30+; null when no cost is known); units and revenue of the last 90 days; price changes and the biggest move in 90 days; since when the current price and the current discount have held. Never the cost in toman, the supplier or the commission. Filter by category, brand, near expiry or discounted. It changes no price: prices are changed only by an admin in the product\'s price form.')]
#[IsReadOnly]
final class PricingListPrices extends SeoTool
{
    public function handle(Request $request, PriceReport $report): ResponseFactory
    {
        $input = $request->validate([
            'category_id' => ['sometimes', 'integer'],
            'brand_id' => ['sometimes', 'integer'],
            'near_expiry_only' => ['sometimes', 'boolean'],
            'discounted_only' => ['sometimes', 'boolean'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        return $this->answer($report->build($input));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'category_id' => $schema->integer()->description('SKUs of a category, as its page lists them.'),
            'brand_id' => $schema->integer(),
            'near_expiry_only' => $schema->boolean(),
            'discounted_only' => $schema->boolean()->description('Only SKUs sold below their box price.'),
            'page' => $schema->integer()->description('Page number, from 1.'),
        ];
    }
}
