{{--
    «خبرم کن» (owner, 2026-12-02) on an out-of-stock product: the customer is texted when it is back in stock or gets a
    discount. Its state comes from the Alpine «stockAlerts» store (catalog::stock-alert-toggle); guests are asked to sign
    in. :wide makes it the full-width button of the product page; :note adds the line saying a discount is texted too.
    <x-catalog::stock-alert-button :product-id="$product->getId()" />
--}}
@props(['productId', 'wide' => false, 'note' => false])

<div {{ $attributes->class(['relative z-10' => ! $wide]) }}>
    <button
        type="button"
        x-data="{ id: {{ (int) $productId }} }"
        x-on:click.prevent.stop="$dispatch('stock-alert-toggle', { productId: id })"
        x-bind:aria-pressed="$store.stockAlerts.has(id) ? 'true' : 'false'"
        aria-pressed="false"
        @class([
            'flex w-full items-center justify-center gap-1.5 rounded-card border text-sm font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700',
            'h-11 px-2' => ! $wide,
            'min-h-12 px-4' => $wide,
        ])
        x-bind:class="$store.stockAlerts.has(id) ? 'border-primary-700 bg-primary-50 text-primary-700' : 'border-primary-700 bg-card text-primary-700 hover:bg-primary-50'"
    >
        <x-heroicon-o-bell-alert class="size-5 shrink-0" x-show="! $store.stockAlerts.has(id)" aria-hidden="true" />
        <x-heroicon-s-check-circle class="size-5 shrink-0" x-show="$store.stockAlerts.has(id)" x-cloak aria-hidden="true" />
        <span x-text="$store.stockAlerts.has(id) ? 'خبرتان می‌کنیم' : 'خبرم کن'">خبرم کن</span>
    </button>

    @if ($note)
        {{-- A plain line, not an alert box (owner, 2026-12-02). --}}
        <p class="mt-2 flex items-start gap-1.5 text-xs leading-5 text-ink-500">
            <x-heroicon-o-information-circle class="mt-px size-4 shrink-0 text-primary-700" aria-hidden="true" />
            {{ \App\Modules\Catalog\Livewire\StockAlertToggle::WAITING_NOTE }}
        </p>
    @endif
</div>
