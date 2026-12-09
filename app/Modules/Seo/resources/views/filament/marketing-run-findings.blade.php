{{-- A marketing skill page: the run's findings by section, each with its severity, whether it was observed or assumed, its figures and pages (MarketingSkillPage). --}}
@use('App\Modules\Seo\Enums\MarketingArea')
@use('App\Modules\Seo\Enums\MarketingFindingSeverity')

<div style="display: grid; gap: 1.25rem;">
    @foreach ($run?->getSections() ?? [] as $section)
        <section>
            <h3 style="font-weight: 700; font-size: 0.9375rem;">
                {{ $section['title'] }}
                <span style="font-weight: 400; font-size: 0.75rem; opacity: 0.65;">— {{ MarketingArea::labelFor($section['area']) }}</span>
            </h3>
            @if ($section['summary'] !== null)
                <p style="font-size: 0.8125rem; opacity: 0.8; margin-top: 0.25rem;">{{ $section['summary'] }}</p>
            @endif

            <div style="display: grid; gap: 0.75rem; margin-top: 0.625rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 24rem), 1fr));">
                @foreach ($section['findings'] as $finding)
                    @php($severity = MarketingFindingSeverity::from($finding['severity']))
                    <article style="border-radius: 0.75rem; padding: 0.875rem 1rem; border: 1px solid color-mix(in oklab, currentColor 12%, transparent); border-inline-start: 4px solid var(--{{ $severity->color() }}-600);">
                        <div style="display: flex; justify-content: space-between; gap: 0.5rem; align-items: baseline;">
                            <h4 style="font-weight: 600; font-size: 0.875rem;">{{ $finding['title'] }}</h4>
                            <span style="font-size: 0.75rem; white-space: nowrap; color: var(--{{ $severity->color() }}-600); font-weight: 600;">{{ $severity->label() }}</span>
                        </div>
                        <p style="font-size: 0.8125rem; opacity: 0.85; margin-top: 0.25rem; white-space: pre-line;">{{ $finding['detail'] }}</p>
                        @if ($finding['metrics'] !== [])
                            <ul style="display: flex; flex-wrap: wrap; gap: 0.375rem; margin-top: 0.5rem;">
                                @foreach ($finding['metrics'] as $metric)
                                    <li style="font-size: 0.75rem; padding: 0.125rem 0.5rem; border-radius: 999px; background: color-mix(in oklab, currentColor 7%, transparent);" dir="auto">{{ $metric['name'] }}: {{ $metric['value'] }}{{ $metric['unit'] !== null ? ' '.$metric['unit'] : '' }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($finding['paths'] !== [])
                            <p style="font-size: 0.75rem; margin-top: 0.5rem; opacity: 0.75;" dir="ltr">{{ implode('  ·  ', $finding['paths']) }}</p>
                        @endif
                        <p style="font-size: 0.6875rem; margin-top: 0.5rem; opacity: 0.55;">{{ $finding['basis'] === 'observed' ? 'اندازه‌گیری‌شده' : 'فرض و برآورد' }} · {{ $finding['id'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
