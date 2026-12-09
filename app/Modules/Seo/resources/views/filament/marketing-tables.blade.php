{{-- A marketing skill page: every table dataset of the run, plus the rows of its charts, each in a scrollable table (MarketingSkillPage). --}}
@use('App\Modules\Seo\Support\MarketingDatasetView')
@use('App\Modules\Shared\Support\PersianDigits')

<div style="display: grid; gap: 1rem;">
    @foreach (array_filter($run?->getDatasets() ?? [], fn (array $dataset): bool => $dataset['kind'] !== 'stat') as $dataset)
        <details @if ($dataset['kind'] === 'table') open @endif style="border-radius: 0.75rem; padding: 0.875rem 1rem; border: 1px solid color-mix(in oklab, currentColor 12%, transparent);">
            <summary style="cursor: pointer; font-weight: 600; font-size: 0.875rem;">
                {{ $dataset['kind'] === 'table' ? $dataset['title'] : 'دادهٔ نمودار: '.$dataset['title'] }}
                <span style="font-weight: 400; opacity: 0.65;">({{ PersianDigits::toPersian(count($dataset['rows'])) }} ردیف)</span>
            </summary>
            @if ($dataset['kind'] === 'table' && MarketingDatasetView::description($dataset) !== null)
                <p style="font-size: 0.75rem; opacity: 0.7; margin-top: 0.375rem;">{{ MarketingDatasetView::description($dataset) }}</p>
            @endif
            <div style="overflow-x: auto; margin-top: 0.625rem; max-height: 32rem; overflow-y: auto;">
                <table style="width: 100%; font-size: 0.8125rem; border-collapse: collapse;">
                    <thead>
                        <tr>
                            @foreach ($dataset['columns'] as $column)
                                <th style="text-align: start; padding: 0.375rem 0.625rem; font-weight: 600; border-bottom: 1px solid color-mix(in oklab, currentColor 18%, transparent); position: sticky; top: 0; background: var(--gray-50, white);">{{ $column['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dataset['rows'] as $row)
                            <tr>
                                @foreach ($dataset['columns'] as $column)
                                    <td dir="auto" style="padding: 0.375rem 0.625rem; border-bottom: 1px solid color-mix(in oklab, currentColor 7%, transparent); unicode-bidi: plaintext; {{ in_array($column['type'], ['number', 'percent', 'money'], true) ? 'white-space: nowrap;' : '' }}">{{ MarketingDatasetView::cell($row[$column['key']] ?? null, $column['type']) }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($dataset['columns']) }}" style="padding: 0.75rem; opacity: 0.7;">ردیفی نیست.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </details>
    @endforeach
</div>
