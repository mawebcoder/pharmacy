<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Shared\Support\PersianDigits;

/**
 * Draws the datasets of a marketing skill run on its page: Chart.js definitions for bar, line and pie datasets, and
 * cell text for stat cards and tables (Persian digits; percent saved as a share 0–1; money in toman).
 *
 * @phpstan-import-type Dataset from MarketingDatasets
 */
final class MarketingDatasetView
{
    public const int MAX_CHART_POINTS = 60;

    /**
     * @param  Dataset  $dataset
     * @return array{type: string, heading: string, description: string|null, data: array<string, mixed>, options: array<string, mixed>}
     */
    public static function chart(array $dataset): array
    {
        $label = $dataset['columns'][0];
        $series = array_values(array_filter(array_slice($dataset['columns'], 1), fn (array $column): bool => in_array($column['type'], MarketingDatasets::NUMERIC_TYPES, true)));
        $rows = array_slice($dataset['rows'], 0, self::MAX_CHART_POINTS);
        $pie = $dataset['kind'] === 'pie';
        $series = $pie ? array_slice($series, 0, 1) : $series;
        $value = fn (array $row, array $column): float|int|null => $row[$column['key']] === null ? null : ($column['type'] === 'percent' ? round((float) $row[$column['key']] * 100, 2) : $row[$column['key']]);

        return [
            'type' => $dataset['kind'],
            'heading' => $dataset['title'],
            'description' => self::description($dataset),
            'data' => [
                'labels' => array_map(fn (array $row): string => (string) ($row[$label['key']] ?? '—'), $rows),
                'datasets' => array_map(fn (array $column, int $index): array => [
                    'label' => $column['label'].($column['type'] === 'percent' ? ' ٪' : ''),
                    'data' => array_map(fn (array $row): float|int|null => $value($row, $column), $rows),
                    'backgroundColor' => $pie ? array_map(fn (int $slice): string => SearchConsoleCharts::PALETTE[$slice % count(SearchConsoleCharts::PALETTE)], array_keys($rows)) : SearchConsoleCharts::PALETTE[$index % count(SearchConsoleCharts::PALETTE)],
                    'borderColor' => $pie ? null : SearchConsoleCharts::PALETTE[$index % count(SearchConsoleCharts::PALETTE)],
                    'tension' => 0.3,
                ], $series, array_keys($series)),
            ],
            'options' => $pie ? [] : ['scales' => ['y' => ['beginAtZero' => true]], 'plugins' => ['legend' => ['display' => count($series) > 1]]],
        ];
    }

    /**
     * @param  Dataset  $dataset
     */
    public static function description(array $dataset): ?string
    {
        $parts = array_filter([
            $dataset['description'],
            $dataset['basis'] === 'assumption' ? 'برآورد، نه دادهٔ اندازه‌گیری‌شده.' : null,
            count($dataset['rows']) > self::MAX_CHART_POINTS && in_array($dataset['kind'], MarketingDatasets::CHART_KINDS, true)
                ? PersianDigits::toPersian(self::MAX_CHART_POINTS).' ردیف اول نشان داده شده؛ همه در جدول پایین صفحه.'
                : null,
        ]);

        return $parts === [] ? null : implode(' ', $parts);
    }

    public static function cell(string|int|float|null $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (! is_numeric($value)) {
            return (string) $value;
        }

        $number = (float) $value;

        return match ($type) {
            'percent' => PersianDigits::toPersian(number_format($number * 100, 1, '٫', '٬')).'٪',
            'money' => PersianDigits::toPersian(number_format($number, 0, '٫', '٬')).' تومان',
            'number' => PersianDigits::toPersian(number_format($number, floor($number) === $number ? 0 : 2, '٫', '٬')),
            default => PersianDigits::toPersian((string) $value),
        };
    }
}
