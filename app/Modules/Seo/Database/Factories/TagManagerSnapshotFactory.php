<?php

declare(strict_types=1);

namespace App\Modules\Seo\Database\Factories;

use App\Modules\Seo\Enums\SearchConsoleSnapshotStatus;
use App\Modules\Seo\Models\TagManagerSnapshot;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A ready read of the GTM container shaped like TagManagerReport::build(): Hutana's published setup (the Google tag and
 * the GA4 event tags), minus the stock_alert tag so the coverage has a gap to show.
 *
 * @extends Factory<TagManagerSnapshot>
 */
final class TagManagerSnapshotFactory extends Factory
{
    protected $model = TagManagerSnapshot::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            TagManagerSnapshot::COLUMN_STATUS => SearchConsoleSnapshotStatus::Ready,
            TagManagerSnapshot::COLUMN_CONTAINER => 'GTM-MSTTDHZP',
            TagManagerSnapshot::COLUMN_DATA => self::sampleData(),
            TagManagerSnapshot::COLUMN_STARTED_AT => now()->subMinute(),
            TagManagerSnapshot::COLUMN_FINISHED_AT => now(),
        ];
    }

    public function pending(): self
    {
        return $this->state([
            TagManagerSnapshot::COLUMN_STATUS => SearchConsoleSnapshotStatus::Pending,
            TagManagerSnapshot::COLUMN_CONTAINER => null,
            TagManagerSnapshot::COLUMN_DATA => null,
            TagManagerSnapshot::COLUMN_STARTED_AT => null,
            TagManagerSnapshot::COLUMN_FINISHED_AT => null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function sampleData(): array
    {
        $tag = fn (string $id, string $name, string $type, ?string $event, array $triggers, array $parameters = [], bool $ecommerce = false): array => [
            'id' => $id, 'name' => $name, 'type' => $type, 'event_name' => $event, 'measurement_id' => 'G-QKEX48M80L',
            'sends_ecommerce' => $ecommerce, 'parameters' => $parameters, 'triggers' => $triggers, 'paused' => false,
        ];
        $trigger = fn (string $id, string $name, string $match, string $value): array => ['id' => $id, 'name' => $name, 'type' => 'customEvent', 'match' => $match, 'value' => $value];

        return [
            'container' => 'GTM-MSTTDHZP',
            'workspace' => 'accounts/6437039625/containers/327282608/workspaces/2',
            'live_version' => ['container_version_id' => '2', 'name' => 'GA4 events v1', 'tags' => 6, 'triggers' => 5, 'variables' => 8],
            'tags' => [
                $tag('17', 'Google tag - G-QKEX48M80L', 'googtag', null, ['Initialization - All Pages']),
                $tag('18', 'GA4 - Event - ecommerce', 'gaawe', '{{Event}}', ['CE - ecommerce events'], ecommerce: true),
                $tag('19', 'GA4 - Event - filter_list', 'gaawe', 'filter_list', ['CE - filter_list'], ['filter_type = {{DLV - filter_type}}']),
                $tag('21', 'GA4 - Event - pharmacist_chat', 'gaawe', 'pharmacist_chat', ['CE - pharmacist_chat'], ['method = {{DLV_method}}']),
                $tag('22', 'GA4 - Event - account', 'gaawe', '{{Event}}', ['CE - account'], ['method = {{DLV_method}}']),
                $tag('23', 'GA4 - Event - apply_coupon', 'gaawe', 'apply_coupon', ['CE - apply_coupon'], ['coupon = {{DLV_coupon}}']),
            ],
            'triggers' => [
                $trigger('11', 'CE - filter_list', 'equals', 'filter_list'),
                $trigger('12', 'CE - ecommerce events', 'matchRegex', '^(view_item_list|select_item|view_item|add_to_cart|remove_from_cart|view_cart|add_to_wishlist|begin_checkout|add_shipping_info|add_payment_info|purchase)$'),
                $trigger('14', 'CE - pharmacist_chat', 'equals', 'pharmacist_chat'),
                $trigger('15', 'CE - account', 'matchRegex', '^(login|sign_up)$'),
                $trigger('16', 'CE - apply_coupon', 'equals', 'apply_coupon'),
            ],
            'variables' => [
                ['id' => '3', 'name' => 'DLV - filter_type', 'type' => 'v', 'key' => 'filter_type'],
                ['id' => '6', 'name' => 'DLV_method', 'type' => 'v', 'key' => 'method'],
                ['id' => '8', 'name' => 'DLV_coupon', 'type' => 'v', 'key' => 'coupon'],
            ],
            'built_in_variables' => ['Event', 'Page Path'],
            'versions' => [
                ['container_version_id' => '2', 'name' => 'GA4 events v1', 'tags' => 6, 'triggers' => 5, 'variables' => 8, 'deleted' => false],
                ['container_version_id' => '1', 'name' => 'Empty Container', 'tags' => 0, 'triggers' => 0, 'variables' => 0, 'deleted' => false],
            ],
            'unpublished' => [],
        ];
    }
}
