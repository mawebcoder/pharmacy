{{-- Marketing panel «راهنما»: what this page is for, how to read each chart, and the words it uses (SearchConsoleGuide). --}}
@use('App\Modules\Seo\Support\SearchConsoleGuide')

<details style="border-radius: 0.75rem; padding: 0.75rem 1rem; background: color-mix(in oklab, var(--primary-500) 7%, transparent); border: 1px solid color-mix(in oklab, var(--primary-500) 25%, transparent);">
    <summary style="cursor: pointer; font-weight: 600; display: flex; gap: 0.5rem; align-items: center;">
        <x-filament::icon icon="heroicon-o-question-mark-circle" style="width: 1.25rem; height: 1.25rem; color: var(--primary-600);" />
        راهنمای این صفحه
        <span style="font-weight: 400; font-size: 0.8125rem; opacity: 0.75;">(برای باز شدن کلیک کنید)</span>
    </summary>

    <div style="display: grid; gap: 1rem; margin-top: 0.75rem; font-size: 0.875rem; line-height: 1.9;">
        <p>{{ $guide['intro'] }}</p>

        <div>
            <h4 style="font-weight: 700; margin-bottom: 0.25rem;">نمودارها</h4>
            <dl style="display: grid; gap: 0.5rem;">
                @foreach ($guide['charts'] as $chart => $text)
                    <div>
                        <dt style="font-weight: 600;">{{ $chart }}</dt>
                        <dd style="opacity: 0.85;">{{ $text }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div>
            <h4 style="font-weight: 700; margin-bottom: 0.25rem;">واژه‌ها</h4>
            <dl style="display: grid; gap: 0.5rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 20rem), 1fr));">
                @foreach ($guide['terms'] as $term)
                    <div>
                        <dt style="font-weight: 600;">{{ $term }}</dt>
                        <dd style="opacity: 0.85;">{{ SearchConsoleGuide::TERMS[$term] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div>
            <h4 style="font-weight: 700; margin-bottom: 0.25rem;">دو زبانهٔ پایین صفحه</h4>
            <p style="opacity: 0.85;"><strong>تحلیل:</strong> نکته‌ها و کارهای پیشنهادی به زبان ساده؛ قرمز «فوری»، نارنجی «فرصت»، سبز «خوب» و آبی «نکته». <strong>دادهٔ خام:</strong> همان عددهای گوگل بدون تغییر، با جستجو، مرتب‌سازی و دانلود CSV.</p>
        </div>
    </div>
</details>
