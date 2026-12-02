<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Enums;

use App\Modules\Shared\Contracts\HasLabel;
use App\Modules\Shared\Enums\LabelledEnum;

/**
 * Sort orders of product lists (roadmap D21.2 item 5). "Relevant" only applies to text searches; "Recommended" is the
 * default of every other list (owner, 2026-12-02): in stock first, then the admin's score, then units sold. Without a
 * search text, out-of-stock products go last whatever the sort; a search keeps them in place.
 */
enum ListingSort: string implements HasLabel
{
    use LabelledEnum;

    case Relevant = 'relevant';
    case Recommended = 'recommended';
    case Featured = 'featured';
    case BestSelling = 'best_selling';
    case Newest = 'newest';
    case Cheapest = 'cheapest';
    case MostExpensive = 'expensive';
    case BiggestDiscount = 'discount';

    public function label(): string
    {
        return match ($this) {
            self::Relevant => 'مرتبط‌ترین',
            self::Recommended => 'پیشنهادی',
            self::Featured => 'ترتیب کالکشن',
            self::BestSelling => 'پرفروش‌ترین',
            self::Newest => 'جدیدترین',
            self::Cheapest => 'ارزان‌ترین',
            self::MostExpensive => 'گران‌ترین',
            self::BiggestDiscount => 'بیشترین تخفیف',
        };
    }

    /**
     * Meilisearch sort rules; relevance needs none. Without a search text, in-stock products come first.
     *
     * @return list<string>
     */
    public function meilisearchSort(bool $outOfStockLast = true): array
    {
        $rules = match ($this) {
            self::Relevant => [],
            self::Recommended => ['score:desc', 'units_sold:desc', 'created_at:desc'],
            // The collection's own order, applied by ProductListing after the search.
            self::Featured => [],
            // Units sold in the last 30 days (S39); newest breaks ties.
            self::BestSelling => ['sales_30d:desc', 'created_at:desc'],
            self::Newest => ['created_at:desc'],
            self::Cheapest => ['price:asc'],
            self::MostExpensive => ['price:desc'],
            self::BiggestDiscount => ['discount_pct:desc'],
        };

        return $outOfStockLast && $this !== self::Relevant && $this !== self::Featured ? ['in_stock_rank:desc', ...$rules] : $rules;
    }

    /**
     * The orders a list offers: relevance only when a text is searched, the admin's order only on a collection.
     *
     * @return list<self>
     */
    public static function available(bool $isSearch, bool $isCollection = false): array
    {
        return array_values(array_filter(self::cases(), fn (self $sort): bool => match ($sort) {
            self::Relevant => $isSearch,
            self::Featured => $isCollection,
            default => true,
        }));
    }
}
