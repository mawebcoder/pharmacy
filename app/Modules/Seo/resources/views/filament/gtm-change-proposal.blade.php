{{-- «تغییرات تگ منیجر» details: what is created in GTM, its triggers, its Tag Manager API body, why, the Preview check and its status history. --}}
@use('App\Modules\Shared\Support\JalaliDate')

<div style="display: grid; gap: 1rem; font-size: 0.875rem; line-height: 1.9;">
    <dl style="display: grid; grid-template-columns: auto 1fr; gap: 0.25rem 1rem;">
        <dt style="font-weight: 600;">نوع</dt><dd>{{ $proposal->getKind()->label() }}</dd>
        @if ($proposal->getFiringTriggers() !== [])
            <dt style="font-weight: 600;">تریگر</dt><dd dir="ltr" style="text-align: end;">{{ implode(', ', $proposal->getFiringTriggers()) }}</dd>
        @endif
        @if ($proposal->getGtmId() !== null)
            <dt style="font-weight: 600;">شناسه در GTM</dt><dd dir="ltr" style="text-align: end;">{{ $proposal->getGtmId() }}</dd>
        @endif
    </dl>

    <div>
        <h4 style="font-weight: 600;">چرا</h4>
        <p style="white-space: pre-line;">{{ $proposal->getReason() }}</p>
    </div>

    <div>
        <h4 style="font-weight: 600;">بررسی در Preview</h4>
        <p style="white-space: pre-line; opacity: 0.85;">{{ $proposal->getPreviewCheck() }}</p>
    </div>

    <div>
        <h4 style="font-weight: 600;">تنظیمات (Tag Manager API)</h4>
        <pre dir="ltr" style="white-space: pre-wrap; font-size: 0.75rem; padding: 0.5rem; border-radius: 0.5rem; background: color-mix(in oklab, currentColor 6%, transparent);">{{ json_encode($proposal->getResource(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
    </div>

    <div>
        <h4 style="font-weight: 600;">تاریخچهٔ وضعیت</h4>
        <ul style="display: grid; gap: 0.25rem; margin-top: 0.25rem; font-size: 0.8125rem;">
            <li style="opacity: 0.75;">ثبت توسط <span dir="ltr">{{ $proposal->getCreatedBy() }}</span> — {{ JalaliDate::display($proposal->getCreatedAt(), 'j F Y، H:i') }}</li>
            @foreach ($proposal->history as $change)
                <li>{{ $change->getFromStatus()->label() }} ← {{ $change->getToStatus()->label() }}: {{ $change->getNote() }} <span style="opacity: 0.65;">(<span dir="ltr">{{ $change->getActor() }}</span>{{ $change->getUserConfirmed() ? '، با تأیید کاربر در گفت‌وگو' : '' }} — {{ JalaliDate::display($change->getCreatedAt(), 'j F Y، H:i') }})</span></li>
            @endforeach
        </ul>
    </div>
</div>
