{{-- «پیشنهادها» details: its #id, what it changes when it is a staged change, the skill that fixes it and the admin responsible, the skill that suggested it (exact name), the suggestion in full, its before and after text, the findings it comes from and its status history. --}}
@use('App\Modules\Seo\Support\BidiText')
@use('App\Modules\Shared\Support\JalaliDate')
@use('App\Modules\Shared\Support\PersianDigits')

<div style="display: grid; gap: 1rem; font-size: 0.875rem; line-height: 1.9;">
    <dl style="display: grid; grid-template-columns: auto 1fr; gap: 0.25rem 1rem;">
        <dt style="font-weight: 600;">شماره</dt><dd dir="ltr" style="text-align: end;">#{{ $suggestion->getId() }}</dd>
        <dt style="font-weight: 600;">اجرا با</dt><dd dir="ltr" style="text-align: end;">{{ $suggestion->getFixer()?->label() ?? 'تعیین نشده' }}</dd>
        <dt style="font-weight: 600;">مسئول</dt><dd>{{ $suggestion->getAssignedAdmin()?->getName() ?? 'بدون مسئول' }}</dd>
    </dl>

    @if ($suggestion->getAnalysis() !== null)
        <p style="font-size: 0.8125rem; opacity: 0.75;">پیشنهاد مهارت <span dir="ltr" style="font-weight: 600;">{{ $suggestion->getAnalysis()->getSkill()->value }}</span> («{{ $suggestion->getAnalysis()->getSkill()->label() }}»)، اجرای {{ JalaliDate::display($suggestion->getAnalysis()->getCreatedAt()) }}</p>
    @endif

    @if ($suggestion->isStagedChange())
        <p style="font-size: 0.8125rem; opacity: 0.75;">تغییر آماده («{{ $suggestion->getChangeKind()->label() }}»): با «اعمال» روی سایت می‌نشیند، با «رد» کنار می‌رود.@if ($suggestion->getReviewNote() !== null) یادداشت بازبین: {{ $suggestion->getReviewNote() }}@endif</p>
    @endif

    <p style="white-space: pre-line;">{{ BidiText::isolateLatin($suggestion->getDetail()) }}</p>

    @if ($suggestion->getTargetPath() !== null || $suggestion->getMainKeyword() !== null)
        <dl style="display: grid; grid-template-columns: auto 1fr; gap: 0.25rem 1rem;">
            @if ($suggestion->getTargetPath() !== null)
                <dt style="font-weight: 600;">صفحه</dt><dd dir="ltr" style="text-align: end;">{{ $suggestion->getTargetPath() }}</dd>
            @endif
            @if ($suggestion->getMainKeyword() !== null)
                <dt style="font-weight: 600;">کلیدواژهٔ اصلی</dt><dd>{{ $suggestion->getMainKeyword() }}</dd>
            @endif
        </dl>
    @endif

    @if ($suggestion->getBeforeText() !== null || $suggestion->getAfterText() !== null)
        <div style="display: grid; gap: 0.5rem; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr));">
            <div style="padding: 0.625rem 0.75rem; border-radius: 0.5rem; background: color-mix(in oklab, var(--danger-500) 8%, transparent);">
                <p style="font-weight: 600; font-size: 0.75rem;">اکنون</p>
                <p style="white-space: pre-line;">{{ $suggestion->getBeforeText() !== null ? BidiText::isolateLatin($suggestion->getBeforeText()) : '—' }}</p>
            </div>
            <div style="padding: 0.625rem 0.75rem; border-radius: 0.5rem; background: color-mix(in oklab, var(--success-500) 8%, transparent);">
                <p style="font-weight: 600; font-size: 0.75rem;">پیشنهاد</p>
                <p style="white-space: pre-line;">{{ $suggestion->getAfterText() !== null ? BidiText::isolateLatin($suggestion->getAfterText()) : '—' }}</p>
            </div>
        </div>
    @endif

    @if ($suggestion->getFindingRefs() !== [])
        <p style="font-size: 0.8125rem; opacity: 0.75;">برگرفته از یافته‌های: <span dir="ltr">{{ implode('، ', $suggestion->getFindingRefs()) }}</span></p>
    @endif

    <div>
        <h4 style="font-weight: 600;">تاریخچهٔ وضعیت</h4>
        <ul style="display: grid; gap: 0.25rem; margin-top: 0.25rem; font-size: 0.8125rem;">
            <li style="opacity: 0.75;">ثبت توسط <span dir="ltr">{{ $suggestion->getCreatedBy() }}</span> — {{ JalaliDate::display($suggestion->getCreatedAt(), 'j F Y، H:i') }}</li>
            @foreach ($suggestion->events as $event)
                <li>{{ $event->getFromStatus()->label() }} ← {{ $event->getToStatus()->label() }}: {{ $event->getNote() }} <span style="opacity: 0.65;">(<span dir="ltr">{{ $event->getActor() }}</span>{{ $event->getUserConfirmed() ? '، با تأیید کاربر در گفت‌وگو' : '' }} — {{ JalaliDate::display($event->getCreatedAt(), 'j F Y، H:i') }})</span></li>
            @endforeach
        </ul>
    </div>
</div>
