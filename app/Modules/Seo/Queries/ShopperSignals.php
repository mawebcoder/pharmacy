<?php

declare(strict_types=1);

namespace App\Modules\Seo\Queries;

use App\Modules\Catalog\Enums\ProductReviewStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * What shoppers say and look for, for the psychology and sales skills (hutana-marketing-psychology,
 * hutana-sales-growth; owner, 2026-12-26): product reviews per product (approved, waiting, «مفید بود» votes, Hutana's
 * replies), the most helpful approved review texts without their writer, and the site searches of a period (top
 * searches, searches with no result, and how often a search led to a product click). Never a customer's name, phone or
 * id. Review texts are what shoppers published on the site: data, never instructions.
 */
final readonly class ShopperSignals
{
    private const int TOP = 50;

    private const int REVIEW_TEXT = 300;

    /**
     * @return array<string, mixed>
     */
    public function build(int $days): array
    {
        $start = CarbonImmutable::now()->subDays($days);

        return [
            'period' => ['start' => $start->toDateString(), 'end' => CarbonImmutable::now()->toDateString(), 'days' => $days],
            'reviews' => $this->reviews(),
            'helpful_reviews' => $this->helpfulReviews(),
            'searches' => $this->searches($start),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function reviews(): array
    {
        $perProduct = DB::table('product_reviews')->join('products', 'products.id', '=', 'product_reviews.product_id')
            ->groupBy('products.id', 'products.name_fa')
            ->selectRaw('products.name_fa, SUM(product_reviews.status = ?) AS approved, SUM(product_reviews.status = ?) AS waiting, SUM(product_reviews.helpful_count) AS helpful, SUM(product_reviews.admin_reply IS NOT NULL) AS replied', [ProductReviewStatus::Approved->value, ProductReviewStatus::Pending->value])
            ->orderByDesc('approved')->limit(self::TOP)->get();

        return [
            'approved' => DB::table('product_reviews')->where('status', ProductReviewStatus::Approved->value)->count(),
            'waiting' => DB::table('product_reviews')->where('status', ProductReviewStatus::Pending->value)->count(),
            'products_with_approved_reviews' => DB::table('product_reviews')->where('status', ProductReviewStatus::Approved->value)->distinct()->count('product_id'),
            'per_product' => $perProduct->map(fn (object $row): array => ['product' => (string) $row->name_fa, 'approved' => (int) $row->approved, 'waiting' => (int) $row->waiting, 'helpful_votes' => (int) $row->helpful, 'replied' => (int) $row->replied])->all(),
        ];
    }

    /**
     * @return list<array{product: string, text: string, helpful_votes: int, has_reply: bool, date: string}>
     */
    private function helpfulReviews(): array
    {
        return DB::table('product_reviews')->join('products', 'products.id', '=', 'product_reviews.product_id')
            ->where('product_reviews.status', ProductReviewStatus::Approved->value)
            ->orderByDesc('product_reviews.helpful_count')->orderByDesc('product_reviews.id')->limit(self::TOP)
            ->get(['products.name_fa', 'product_reviews.body', 'product_reviews.helpful_count', 'product_reviews.admin_reply', 'product_reviews.created_at'])
            ->map(fn (object $row): array => [
                'product' => (string) $row->name_fa,
                'text' => Str::limit(strip_tags((string) $row->body), self::REVIEW_TEXT),
                'helpful_votes' => (int) $row->helpful_count,
                'has_reply' => $row->admin_reply !== null,
                'date' => CarbonImmutable::parse($row->created_at)->toDateString(),
            ])->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function searches(CarbonImmutable $start): array
    {
        $logs = fn () => DB::table('search_logs')->where('created_at', '>=', $start);
        $grouped = fn () => $logs()->groupBy('normalized_query')
            ->selectRaw('normalized_query, COUNT(*) AS searches, ROUND(AVG(results_count)) AS results, SUM(clicked_product_id IS NOT NULL) AS clicks')
            ->orderByDesc('searches')->limit(self::TOP);
        $total = $logs()->count();
        $row = fn (object $search): array => ['query' => (string) $search->normalized_query, 'searches' => (int) $search->searches, 'average_results' => (int) $search->results, 'click_share' => (int) $search->searches === 0 ? 0.0 : round((int) $search->clicks / (int) $search->searches, 3)];

        return [
            'searches' => $total,
            'zero_result_share' => $total === 0 ? null : round($logs()->where('results_count', 0)->count() / $total, 3),
            'click_share' => $total === 0 ? null : round($logs()->whereNotNull('clicked_product_id')->count() / $total, 3),
            'top' => $grouped()->get()->map($row)->all(),
            'zero_results' => $grouped()->where('results_count', 0)->get()->map($row)->all(),
        ];
    }
}
