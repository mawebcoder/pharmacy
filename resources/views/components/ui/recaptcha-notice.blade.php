{{-- Google's required notice for reCAPTCHA v3 (owner, 2026-11-30), shown under a protected form instead of the floating
     badge (hidden in app.css, it sat on the bottom navigation); nothing while reCAPTCHA is off. --}}
@if (app(\App\Modules\Shared\Support\Recaptcha::class)->isEnabled())
    <p {{ $attributes->class('text-center text-xs leading-6 text-ink-500') }}>
        این فرم با reCAPTCHA گوگل محافظت می‌شود و
        <a href="https://policies.google.com/privacy" target="_blank" rel="noopener" class="text-primary-700 underline-offset-4 hover:underline">حریم خصوصی</a> و
        <a href="https://policies.google.com/terms" target="_blank" rel="noopener" class="text-primary-700 underline-offset-4 hover:underline">شرایط استفاده</a> گوگل درباره آن اعمال می‌شود.
    </p>
@endif
