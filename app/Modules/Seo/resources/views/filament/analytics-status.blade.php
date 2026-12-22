{{-- GA4 and Tag Manager pages: where the shown data comes from, a refresh in progress (polls until done), or why the last one failed;
     and the page's action modals, so they never sit inside a hidden tab (AnalyticsPage::content, TagManagerContainer::content). --}}
@use('App\Modules\Shared\Support\JalaliDate')

<div style="display: grid; gap: 0.75rem;">
    @if ($unfinished !== null)
        <div wire:poll.3s="checkRefresh" style="display: flex; align-items: center; gap: 0.75rem; padding: 0.875rem 1rem; border-radius: 0.75rem; background: color-mix(in oklab, var(--primary-500) 12%, transparent); border: 1px solid color-mix(in oklab, var(--primary-500) 35%, transparent);">
            <x-filament::loading-indicator style="width: 1.25rem; height: 1.25rem; color: var(--primary-600);" />
            <div>
                <div style="font-weight: 600;">{{ $unfinished->getStatus()->label() }}…</div>
                <div style="font-size: 0.8125rem; opacity: 0.75;">یکی دو دقیقه طول می‌کشد. این صفحه خودش به‌روز می‌شود.</div>
            </div>
        </div>
    @endif

    @if ($failure !== null)
        <div style="padding: 0.875rem 1rem; border-radius: 0.75rem; background: color-mix(in oklab, var(--danger-500) 10%, transparent); border: 1px solid color-mix(in oklab, var(--danger-500) 35%, transparent);">
            <div style="font-weight: 600; color: var(--danger-600);">آخرین به‌روزرسانی ناموفق بود ({{ JalaliDate::display($failure->getFinishedAt(), 'j F H:i') }})</div>
            <div style="font-size: 0.8125rem; opacity: 0.8;" dir="auto">{{ $failure->getError() }}</div>
        </div>
    @endif

    @if ($snapshot === null)
        @if ($unfinished === null)
            <div style="padding: 2.5rem 1rem; text-align: center; border-radius: 0.75rem; border: 1px dashed color-mix(in oklab, currentColor 25%, transparent);">
                <div style="font-size: 1.0625rem; font-weight: 600;">هنوز داده‌ای از گوگل نگرفته‌ایم.</div>
                <div style="font-size: 0.875rem; opacity: 0.75; margin-top: 0.375rem;">دکمهٔ «به‌روزرسانی از گوگل» را بزنید تا {{ $sourceName }} دریافت و ذخیره شود.</div>
            </div>
        @endif
    @else
        <div style="font-size: 0.8125rem; opacity: 0.7;">
            {{ $sourceLabel }} · به‌روز شده {{ JalaliDate::display($snapshot->getFinishedAt(), 'j F Y، H:i') }}
            @if ($requester = $snapshot->getRequester())
                به درخواست {{ $requester->getName() }}
            @else
                (به‌روزرسانی خودکار)
            @endif
            @if ($note !== null)
                · {{ $note }}
            @endif
        </div>
    @endif
</div>

{{ $actionModals }}
