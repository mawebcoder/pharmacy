<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Seo\Enums\GtmChangeKind;
use App\Modules\Seo\Enums\MarketingSuggestionStatus;
use App\Modules\Seo\Models\GtmChangeProposal;
use App\Modules\Seo\Models\MarketingAnalysis;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A proposed Custom Event trigger for add_to_cart from a new analysis. States: approved(), tag().
 *
 * @extends Factory<GtmChangeProposal>
 */
final class GtmChangeProposalFactory extends Factory
{
    protected $model = GtmChangeProposal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            GtmChangeProposal::COLUMN_MARKETING_ANALYSIS_ID => MarketingAnalysis::factory(),
            GtmChangeProposal::COLUMN_BATCH_KEY => 'gtm-'.Str::uuid()->toString(),
            GtmChangeProposal::COLUMN_BATCH_HASH => hash('sha256', Str::random()),
            GtmChangeProposal::COLUMN_POSITION => 0,
            GtmChangeProposal::COLUMN_KIND => GtmChangeKind::Trigger,
            GtmChangeProposal::COLUMN_NAME => 'CE - add_to_cart',
            GtmChangeProposal::COLUMN_RESOURCE => ['type' => 'customEvent', 'customEventFilter' => [['type' => 'equals', 'parameter' => [
                ['type' => 'template', 'key' => 'arg0', 'value' => '{{_event}}'],
                ['type' => 'template', 'key' => 'arg1', 'value' => 'add_to_cart'],
            ]]]],
            GtmChangeProposal::COLUMN_FIRING_TRIGGERS => [],
            GtmChangeProposal::COLUMN_REASON => 'رویداد add_to_cart سایت را به تگ GA4 می‌رساند.',
            GtmChangeProposal::COLUMN_PREVIEW_CHECK => 'افزودن به سبد در Preview این تریگر را روشن کند.',
            GtmChangeProposal::COLUMN_STATUS => MarketingSuggestionStatus::Proposed,
            GtmChangeProposal::COLUMN_CREATED_BY => 'agent:test',
        ];
    }

    public function approved(): self
    {
        return $this->state([GtmChangeProposal::COLUMN_STATUS => MarketingSuggestionStatus::Approved]);
    }

    /**
     * A GA4 event tag for add_to_cart firing on the trigger above.
     */
    public function tag(): self
    {
        return $this->state([
            GtmChangeProposal::COLUMN_KIND => GtmChangeKind::Tag,
            GtmChangeProposal::COLUMN_NAME => 'GA4 - Event - add_to_cart',
            GtmChangeProposal::COLUMN_RESOURCE => ['type' => 'gaawe', 'parameter' => [
                ['type' => 'template', 'key' => 'eventName', 'value' => 'add_to_cart'],
                ['type' => 'template', 'key' => 'measurementIdOverride', 'value' => 'G-QKEX48M80L'],
                ['type' => 'boolean', 'key' => 'sendEcommerceData', 'value' => 'true'],
                ['type' => 'template', 'key' => 'getEcommerceDataFrom', 'value' => 'dataLayer'],
            ]],
            GtmChangeProposal::COLUMN_FIRING_TRIGGERS => ['CE - add_to_cart'],
        ]);
    }
}
