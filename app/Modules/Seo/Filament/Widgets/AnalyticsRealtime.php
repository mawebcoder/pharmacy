<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Widgets;

use App\Modules\Seo\Exceptions\SeoProposalRefused;
use App\Modules\Seo\Mcp\Support\GoogleAnalytics;
use App\Modules\Seo\Support\AnalyticsFormat;
use App\Modules\Seo\Support\AnalyticsSiteEvents;
use Filament\Widgets\Widget;

/**
 * «همین حالا» on «نمای کلی آنالیتیکس»: the users of the last 30 minutes by device and the events they sent, asked of
 * GA4's realtime report each time it renders (never saved, never cached). «تازه کن» asks again. Loads after the page,
 * so a slow answer from Google never holds the page up.
 */
final class AnalyticsRealtime extends Widget
{
    protected static bool $isDiscovered = false;

    protected string $view = 'seo::filament.analytics-realtime';

    /** Passed by the page to every widget; realtime asks GA4 itself and does not use it. */
    public ?int $snapshotId = null;

    /** @var int|string|array<string, int|null> */
    protected int|string|array $columnSpan = 'full';

    /**
     * @return array{users: int, devices: list<array{label: string, users: int}>, events: list<array{name: string, label: string, count: int}>, error: string|null}
     */
    public function realtime(): array
    {
        try {
            $analytics = app(GoogleAnalytics::class);
            $devices = $analytics->realtime(['deviceCategory'], ['activeUsers'], 30, 10);
            $events = $analytics->realtime(['eventName'], ['eventCount'], 30, 50);
        } catch (SeoProposalRefused $refused) {
            return ['users' => 0, 'devices' => [], 'events' => [], 'error' => $refused->reason === 'phase_not_enabled' ? 'گوگل آنالیتیکس روی سرور وصل نیست.' : 'گوگل پاسخ نداد: '.$refused->getMessage()];
        }

        return [
            'users' => (int) ($devices['totals']['activeUsers'] ?? 0),
            'devices' => array_map(fn (array $row): array => ['label' => AnalyticsFormat::device((string) $row['deviceCategory']), 'users' => (int) $row['activeUsers']], $devices['rows']),
            'events' => array_map(fn (array $row): array => ['name' => (string) $row['eventName'], 'label' => AnalyticsSiteEvents::label((string) $row['eventName']), 'count' => (int) $row['eventCount']], $events['rows']),
            'error' => null,
        ];
    }
}
