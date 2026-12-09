{{-- Marketing panel «تحلیل»: each finding with its level, the figures it rests on and what to do next (SearchConsoleFindings). --}}
@php
    $colors = ['danger' => 'var(--danger-600)', 'warning' => 'var(--warning-600)', 'success' => 'var(--success-600)', 'info' => 'var(--primary-600)'];
    $labels = ['danger' => 'فوری', 'warning' => 'فرصت', 'success' => 'خوب', 'info' => 'نکته'];
@endphp

<div style="display: grid; gap: 0.875rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 26rem), 1fr));">
    @forelse ($findings as $finding)
        <section style="border-radius: 0.75rem; padding: 1rem 1.125rem; border: 1px solid color-mix(in oklab, currentColor 12%, transparent); border-inline-start: 4px solid {{ $colors[$finding['level']] }};">
            <div style="display: flex; align-items: baseline; gap: 0.5rem; justify-content: space-between;">
                <h3 style="font-weight: 700; font-size: 0.9375rem;">{{ $finding['title'] }}</h3>
                <span style="font-size: 0.75rem; font-weight: 600; color: {{ $colors[$finding['level']] }}; white-space: nowrap;">{{ $labels[$finding['level']] }}</span>
            </div>
            <p style="font-size: 0.8125rem; opacity: 0.8; margin-top: 0.25rem;">{{ $finding['detail'] }}</p>

            @if ($finding['items'] !== [])
                <ul style="margin-top: 0.625rem; display: grid; gap: 0.25rem; font-size: 0.8125rem; list-style: disc; padding-inline-start: 1.25rem;">
                    @foreach ($finding['items'] as $item)
                        <li dir="auto" style="unicode-bidi: plaintext;">{{ $item }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($finding['action'] !== null)
                <p style="margin-top: 0.75rem; font-size: 0.8125rem; padding: 0.5rem 0.75rem; border-radius: 0.5rem; background: color-mix(in oklab, {{ $colors[$finding['level']] }} 10%, transparent);">
                    <strong>اقدام:</strong> {{ $finding['action'] }}
                </p>
            @endif
        </section>
    @empty
        <p style="opacity: 0.7;">نکتهٔ خاصی در این داده‌ها نیست.</p>
    @endforelse
</div>
