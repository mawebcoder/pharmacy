<?php

declare(strict_types=1);

namespace App\Modules\Seo\Filament\Pages;

use App\Modules\Seo\Filament\AnalyticsPage;
use App\Modules\Seo\Models\AnalyticsSnapshot;
use App\Modules\Seo\Support\AnalyticsFindings;
use App\Modules\Seo\Support\AnalyticsFormat;
use App\Modules\Seo\Support\AnalyticsGuide;
use App\Modules\Seo\Support\AnalyticsSiteEvents;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * «فیلتر، جستجو و گفت‌وگو»: the parameters of Hutana's own events in GA4: which list filters shoppers use and pick, what
 * they type in the site search, and how they chat with the pharmacist or log in. The custom-parameter reports stay
 * empty until those parameters are registered as custom dimensions in GA4.
 */
final class AnalyticsBehavior extends AnalyticsPage
{
    private const array KINDS = ['filter_type' => 'نوع فیلتر', 'filter_value' => 'گزینهٔ فیلتر', 'filter_list' => 'فهرست فیلترشده', 'search' => 'جستجوی سایت', 'method' => 'گفت‌وگو و ورود'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 8;

    protected static ?string $navigationLabel = 'فیلتر، جستجو و گفت‌وگو';

    protected static ?string $title = 'فیلتر، جستجو و گفت‌وگو';

    protected static ?string $slug = 'marketing/analytics/behavior';

    protected function charts(): array
    {
        return [
            $this->chart('filter_types'),
            $this->chart('filter_values'),
            $this->chart('search_terms'),
            $this->chart('methods'),
        ];
    }

    protected function dataSourceKey(): string
    {
        return 'behavior';
    }

    protected function guide(): array
    {
        return AnalyticsGuide::behavior();
    }

    protected function findings(AnalyticsFindings $findings, AnalyticsSnapshot $snapshot): array
    {
        return $findings->behavior($snapshot);
    }

    protected function rawRows(AnalyticsSnapshot $snapshot): array
    {
        $row = fn (string $kind, string $name, string $detail, array $values): array => ['kind' => $kind, 'name' => $name !== '' ? $name : 'نامشخص', 'detail' => $detail, 'events' => $values['eventCount'], 'users' => $values['totalUsers']];
        $filter = fn (string $type): string => AnalyticsFormat::FILTER_TYPE_LABELS[$type] ?? $type;

        return [
            ...array_map(fn (array $values): array => $row('filter_type', $filter((string) $values['customEvent:filter_type']), (string) $values['customEvent:filter_type'], $values), $snapshot->dataset('filter_types')),
            ...array_map(fn (array $values): array => $row('filter_value', (string) $values['customEvent:filter_value'], $filter((string) $values['customEvent:filter_type']), $values), $snapshot->dataset('filter_values')),
            ...array_map(fn (array $values): array => $row('filter_list', (string) $values['customEvent:item_list_id'], '', $values), $snapshot->dataset('filter_lists')),
            ...array_map(fn (array $values): array => $row('search', (string) $values['searchTerm'], '', $values), $snapshot->dataset('search_terms')),
            ...array_map(fn (array $values): array => $row('method', AnalyticsFormat::METHOD_LABELS[(string) $values['customEvent:method']] ?? (string) $values['customEvent:method'], AnalyticsSiteEvents::label((string) $values['eventName']), $values), $snapshot->dataset('methods')),
        ];
    }

    protected function searchableKeys(): array
    {
        return ['name', 'detail'];
    }

    protected function rawTable(Table $table): Table
    {
        return $table
            ->heading('فیلترها، جستجوها و روش‌ها')
            ->description('هر ردیف یک نوع یا گزینهٔ فیلتر، یک فهرست فیلترشده، یک عبارت جستجوی سایت، یا یک روش گفت‌وگو و ورود، با تعداد و کاربر. اگر جدول برای فیلترها خالی است، «تحلیل» را ببینید: بعد سفارشی هنوز در GA4 ثبت نشده.')
            ->columns([
                TextColumn::make('kind')->label('نوع')->badge()->formatStateUsing(fn (string $state): string => self::KINDS[$state] ?? $state),
                TextColumn::make('name')->label('مقدار')->wrap(),
                TextColumn::make('detail')->label('جزئیات'),
                $this->countColumn('events', 'تعداد'),
                $this->countColumn('users', 'کاربر'),
            ])
            ->filters([SelectFilter::make('kind')->label('نوع')->options(self::KINDS)])
            ->defaultSort('events', 'desc');
    }
}
