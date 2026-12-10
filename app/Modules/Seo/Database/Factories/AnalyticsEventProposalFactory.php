<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Seo\Enums\AnalyticsEventStage;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Models\AnalyticsEventProposal;
use App\Modules\Seo\Models\MarketingAnalysis;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A proposed, first-priority add_to_cart event from a new analysis.
 *
 * @extends Factory<AnalyticsEventProposal>
 */
final class AnalyticsEventProposalFactory extends Factory
{
    protected $model = AnalyticsEventProposal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            AnalyticsEventProposal::COLUMN_MARKETING_ANALYSIS_ID => MarketingAnalysis::factory(),
            AnalyticsEventProposal::COLUMN_BATCH_KEY => 'events-'.Str::uuid()->toString(),
            AnalyticsEventProposal::COLUMN_BATCH_HASH => hash('sha256', Str::random()),
            AnalyticsEventProposal::COLUMN_POSITION => 0,
            AnalyticsEventProposal::COLUMN_EVENT_NAME => 'add_to_cart',
            AnalyticsEventProposal::COLUMN_STAGE => AnalyticsEventStage::Cart,
            AnalyticsEventProposal::COLUMN_TRIGGER => 'افزودن موفق یک محصول به سبد خرید',
            AnalyticsEventProposal::COLUMN_SOURCE_FILE => 'app/Modules/Cart/Livewire/CartState.php',
            AnalyticsEventProposal::COLUMN_TARGET_PATH => '/products',
            AnalyticsEventProposal::COLUMN_PARAMETERS => [['name' => 'currency', 'value' => 'USD (تومان)'], ['name' => 'items', 'value' => 'محصول افزوده‌شده']],
            AnalyticsEventProposal::COLUMN_QUESTION => 'کدام محصول‌ها به سبد می‌روند ولی خریده نمی‌شوند؟',
            AnalyticsEventProposal::COLUMN_EVIDENCE => 'هیچ رویدادی برای سبد خرید ارسال نمی‌شود.',
            AnalyticsEventProposal::COLUMN_IS_KEY_EVENT => false,
            AnalyticsEventProposal::COLUMN_PRIORITY => 1,
            AnalyticsEventProposal::COLUMN_EFFORT => 'low',
            AnalyticsEventProposal::COLUMN_STATUS => MarketingSuggestionStatus::Proposed,
            AnalyticsEventProposal::COLUMN_CREATED_BY => 'agent:test',
        ];
    }

    public function approved(): self
    {
        return $this->state([AnalyticsEventProposal::COLUMN_STATUS => MarketingSuggestionStatus::Approved]);
    }
}
