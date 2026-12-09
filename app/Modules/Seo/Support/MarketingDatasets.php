<?php

declare(strict_types=1);

namespace App\Modules\Seo\Support;

use App\Modules\Seo\Exceptions\MarketingRecordRefused;

/**
 * The datasets of a marketing analysis: the figures a skill run gathered, drawn on its page in the marketing panel.
 * Each has a kind (stat: one card per row with label, value and an optional note; bar, line, pie: the first column
 * labels the axis or slices, every number column after it is a series; table: all columns as they are), columns with
 * a type, and rows keyed by column. Normalized here so a resend hashes the same and a page can draw it as saved.
 *
 * @phpstan-type Column array{key: string, label: string, type: string}
 * @phpstan-type Dataset array{key: string, title: string, kind: string, description: string|null, basis: string, columns: list<Column>, rows: list<array<string, string|int|float|null>>}
 */
final class MarketingDatasets
{
    public const array KINDS = ['stat', 'bar', 'line', 'pie', 'table'];

    public const array CHART_KINDS = ['bar', 'line', 'pie'];

    public const array COLUMN_TYPES = ['text', 'number', 'percent', 'money', 'date'];

    public const array NUMERIC_TYPES = ['number', 'percent', 'money'];

    public const int MAX_DATASETS = 20;

    public const int MAX_ROWS = 500;

    public const int MAX_STATS = 12;

    /**
     * @param  list<array<string, mixed>>  $datasets  validated by the tool
     * @return list<Dataset>
     *
     * @throws MarketingRecordRefused
     */
    public static function normalized(array $datasets): array
    {
        $keys = [];

        return array_map(function (array $dataset) use (&$keys): array {
            $key = trim((string) $dataset['key']);

            if (isset($keys[$key])) {
                throw MarketingRecordRefused::invalidDataset($key, 'two datasets share this key');
            }

            $keys[$key] = true;
            $columns = array_map(fn (array $column): array => [
                'key' => trim((string) $column['key']),
                'label' => trim((string) $column['label']),
                'type' => (string) $column['type'],
            ], array_values($dataset['columns']));
            $types = array_column($columns, 'type', 'key');

            if (count($types) !== count($columns)) {
                throw MarketingRecordRefused::invalidDataset($key, 'two columns share a key');
            }

            $rows = array_map(fn (array $row): array => self::row($key, $row, $types), array_values($dataset['rows']));
            $kind = (string) $dataset['kind'];
            self::refuseUndrawable($key, $kind, $columns, count($rows));

            return [
                'key' => $key,
                'title' => trim((string) $dataset['title']),
                'kind' => $kind,
                'description' => blank($dataset['description'] ?? null) ? null : trim((string) $dataset['description']),
                'basis' => (string) $dataset['basis'],
                'columns' => $columns,
                'rows' => $rows,
            ];
        }, $datasets);
    }

    /**
     * Every column present, numbers as numbers.
     *
     * @param  array<array-key, mixed>  $row
     * @param  array<string, string>  $types
     * @return array<string, string|int|float|null>
     *
     * @throws MarketingRecordRefused
     */
    private static function row(string $key, array $row, array $types): array
    {
        $unknown = array_diff(array_map('strval', array_keys($row)), array_keys($types));

        if ($unknown !== []) {
            throw MarketingRecordRefused::invalidDataset($key, 'rows have keys that are not columns: '.implode(', ', $unknown));
        }

        $normalized = [];

        foreach ($types as $column => $type) {
            $value = $row[$column] ?? null;

            if (is_array($value) || is_bool($value) || (is_string($value) && mb_strlen($value) > 500)) {
                throw MarketingRecordRefused::invalidDataset($key, "«{$column}» must be a number or text up to 500 characters");
            }

            if ($value !== null && in_array($type, self::NUMERIC_TYPES, true)) {
                if (! is_numeric($value)) {
                    throw MarketingRecordRefused::invalidDataset($key, "«{$column}» is a {$type} column and holds «{$value}»");
                }

                $value += 0;
            }

            $normalized[$column] = is_string($value) ? trim($value) : $value;
        }

        return $normalized;
    }

    /**
     * @param  list<Column>  $columns
     *
     * @throws MarketingRecordRefused
     */
    private static function refuseUndrawable(string $key, string $kind, array $columns, int $rows): void
    {
        $types = array_column($columns, 'type', 'key');

        if ($kind === 'stat') {
            if (! isset($types['label'], $types['value'])) {
                throw MarketingRecordRefused::invalidDataset($key, 'stat datasets need label and value columns');
            }

            if ($rows > self::MAX_STATS) {
                throw MarketingRecordRefused::invalidDataset($key, 'at most '.self::MAX_STATS.' stat cards');
            }

            return;
        }

        if (! in_array($kind, self::CHART_KINDS, true)) {
            return;
        }

        if (! in_array($columns[0]['type'], ['text', 'date'], true)) {
            throw MarketingRecordRefused::invalidDataset($key, 'the first column of a chart must be text or date');
        }

        if (array_filter(array_slice($columns, 1), fn (array $column): bool => in_array($column['type'], self::NUMERIC_TYPES, true)) === []) {
            throw MarketingRecordRefused::invalidDataset($key, 'a chart needs at least one number column after the first');
        }
    }
}
