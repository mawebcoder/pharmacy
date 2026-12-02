{{-- «کدهای تخفیف» (owner, 2026-12-02): see App\Modules\Profile\Livewire\Coupons. --}}
<x-profile::account-shell active="coupons" title="کدهای تخفیف">
    @if ($coupons === [])
        <x-identity::empty-state icon="ticket" message="فعلاً کد تخفیفی برای شما نیست." hint="کدهای تخفیفی که برای شما فعال شود اینجا و در صفحه پرداخت نمایش داده می‌شوند." />
    @else
        <p class="text-sm text-ink-500">در صفحه پرداخت، با زدن هر کد آن را در کادر کد تخفیف می‌گذاریم.</p>
        <ul class="grid gap-3 md:grid-cols-2">
            @foreach ($coupons as $offer)
                <li wire:key="account-coupon-{{ $offer->code }}" class="flex items-center gap-3 rounded-card border border-dashed border-primary-300 bg-primary-50 p-3">
                    <x-cart::assigned-coupon :offer="$offer" />
                    <button
                        type="button"
                        x-data="{ copied: false }"
                        x-on:click="navigator.clipboard?.writeText(@js($offer->code)); copied = true; setTimeout(() => copied = false, 2000)"
                        class="grid size-11 shrink-0 place-items-center rounded-full text-primary-700 hover:bg-primary-100 focus-visible:outline-2 focus-visible:outline-primary-700"
                        x-bind:aria-label="copied ? 'کپی شد' : 'کپی کد {{ $offer->code }}'"
                        aria-label="کپی کد {{ $offer->code }}"
                    >
                        <x-heroicon-o-clipboard-document class="size-5" x-show="! copied" aria-hidden="true" />
                        <x-heroicon-s-check class="size-5" x-show="copied" x-cloak aria-hidden="true" />
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</x-profile::account-shell>
