{{-- A marketing skill page: the run's summary, its stat cards, the sources it read and the ones it could not (MarketingSkillPage). --}}
@use('App\Modules\Seo\Support\MarketingDatasetView')
@use('App\Modules\Shared\Support\PersianDigits')
@use('App\Modules\Shared\Support\JalaliDate')

@php
    $card = 'border-radius: 0.75rem; padding: 1rem 1.125rem; border: 1px solid color-mix(in oklab, currentColor 12%, transparent);';
@endphp

@if ($run === null)
    <section style="{{ $card }} text-align: center; padding: 2.5rem 1rem;">
        <x-filament::icon icon="heroicon-o-inbox" style="width: 2rem; height: 2rem; margin: 0 auto 0.5rem; opacity: 0.5;" />
        <p style="font-weight: 600;">هنوز اجرایی از این مهارت ذخیره نشده است.</p>
        <p style="font-size: 0.8125rem; opacity: 0.75; margin-top: 0.25rem;" dir="auto">
            مهارت <code dir="ltr">/{{ $skill->value }}</code> را در Claude Code اجرا کنید (یا همه را با <code dir="ltr">/hutana-marketing-pipeline</code>)؛ نتیجه اینجا نمایش داده می‌شود.
        </p>
    </section>
@else
    <div style="display: grid; gap: 1rem;">
        <section style="{{ $card }}">
            <h2 style="font-weight: 700; font-size: 1rem;">{{ $run->getTitle() }}</h2>
            <p style="font-size: 0.875rem; line-height: 1.9; margin-top: 0.375rem; white-space: pre-line;">{{ $run->getSummary() }}</p>
            @if ($run->getRunKey() !== null)
                <p style="font-size: 0.75rem; opacity: 0.65; margin-top: 0.5rem;">بخشی از اجرای کامل <span dir="ltr">{{ $run->getRunKey() }}</span></p>
            @endif
        </section>

        @foreach (array_filter($run->getDatasets(), fn (array $dataset): bool => $dataset['kind'] === 'stat') as $dataset)
            <section>
                <h3 style="font-weight: 600; font-size: 0.875rem; margin-bottom: 0.5rem;">{{ $dataset['title'] }}</h3>
                <div style="display: grid; gap: 0.75rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 11rem), 1fr));">
                    @php($types = array_column($dataset['columns'], 'type', 'key'))
                    @foreach ($dataset['rows'] as $row)
                        <div style="{{ $card }}">
                            <p style="font-size: 0.8125rem; opacity: 0.75;">{{ $row['label'] }}</p>
                            <p style="font-size: 1.5rem; font-weight: 700; margin-top: 0.25rem;">{{ MarketingDatasetView::cell($row['value'], $types['value']) }}</p>
                            @if (isset($types['note']) && filled($row['note'] ?? null))
                                <p style="font-size: 0.75rem; opacity: 0.7; margin-top: 0.25rem;">{{ MarketingDatasetView::cell($row['note'], $types['note']) }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
                @if (MarketingDatasetView::description($dataset) !== null)
                    <p style="font-size: 0.75rem; opacity: 0.7; margin-top: 0.375rem;">{{ MarketingDatasetView::description($dataset) }}</p>
                @endif
            </section>
        @endforeach

        <details style="{{ $card }}">
            <summary style="cursor: pointer; font-weight: 600; font-size: 0.875rem;">
                منابع داده ({{ PersianDigits::toPersian(count($run->getSources())) }})
                @if ($run->getGaps() !== [])
                    <span style="color: var(--warning-600); font-weight: 500;"> — {{ PersianDigits::toPersian(count($run->getGaps())) }} منبع در دسترس نبود</span>
                @endif
            </summary>
            <div style="display: grid; gap: 1rem; margin-top: 0.75rem; font-size: 0.8125rem;">
                <ul style="display: grid; gap: 0.375rem;">
                    @foreach ($run->getSources() as $source)
                        <li>
                            <code dir="ltr">{{ $source['tool'] }}</code>
                            @if ($source['window_start'] !== null)
                                <span style="opacity: 0.75;" dir="ltr">{{ $source['window_start'] }} → {{ $source['window_end'] }}</span>
                            @endif
                            <span style="opacity: 0.6;"> — خوانده‌شده {{ JalaliDate::display(\Illuminate\Support\Carbon::parse($source['captured_at']), 'j F، H:i') }}</span>
                            @if ($source['note'] !== null)
                                <span style="display: block; opacity: 0.75;">{{ $source['note'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($run->getGaps() !== [])
                    <div>
                        <h4 style="font-weight: 600; color: var(--warning-600);">در دسترس نبود</h4>
                        <ul style="display: grid; gap: 0.25rem; margin-top: 0.25rem;">
                            @foreach ($run->getGaps() as $gap)
                                <li><code dir="ltr">{{ $gap['source'] }}</code>: {{ $gap['reason'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </details>
    </div>
@endif
