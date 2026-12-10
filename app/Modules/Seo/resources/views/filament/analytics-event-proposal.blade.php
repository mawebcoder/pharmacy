{{-- «پیشنهاد رویدادها» details: the event's trigger, source, parameters, question and evidence, and its status history. --}}
@use('App\Modules\Shared\Support\JalaliDate')

<div style="display: grid; gap: 1rem; font-size: 0.875rem; line-height: 1.9;">
    <dl style="display: grid; grid-template-columns: auto 1fr; gap: 0.25rem 1rem;">
        <dt style="font-weight: 600;">مرحله</dt><dd>{{ $proposal->getStage()->label() }}{{ $proposal->isKeyEvent() ? '، رویداد کلیدی' : '' }}</dd>
        <dt style="font-weight: 600;">کی فرستاده می‌شود</dt><dd style="white-space: pre-line;">{{ $proposal->getTrigger() }}</dd>
        @if ($proposal->getSourceFile() !== null)
            <dt style="font-weight: 600;">فایل</dt><dd dir="ltr" style="text-align: end;">{{ $proposal->getSourceFile() }}</dd>
        @endif
        @if ($proposal->getTargetPath() !== null)
            <dt style="font-weight: 600;">صفحه</dt><dd dir="ltr" style="text-align: end;">{{ $proposal->getTargetPath() }}</dd>
        @endif
    </dl>

    @if ($proposal->getParameters() !== [])
        <div>
            <h4 style="font-weight: 600;">پارامترها</h4>
            <dl style="display: grid; grid-template-columns: auto 1fr; gap: 0.25rem 1rem; margin-top: 0.25rem;">
                @foreach ($proposal->getParameters() as $parameter)
                    <dt dir="ltr" style="font-family: monospace;">{{ $parameter['name'] }}</dt><dd>{{ $parameter['value'] }}</dd>
                @endforeach
            </dl>
        </div>
    @endif

    <div>
        <h4 style="font-weight: 600;">پاسخ به پرسش</h4>
        <p style="white-space: pre-line;">{{ $proposal->getQuestion() }}</p>
    </div>

    <div>
        <h4 style="font-weight: 600;">شواهد</h4>
        <p style="white-space: pre-line; opacity: 0.85;">{{ $proposal->getEvidence() }}</p>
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
