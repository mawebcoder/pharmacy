{{--
    Account area frame (roadmap B9.9). Desktop: sidebar 3/12 with the customer and menu + content 9/12.
    Mobile and tablet: the sections as a row of tabs on top, swiped sideways (owner, 2026-11-19: no «پیشخوان»).
    A page inside a section (an order) passes :back and back-label: a link back to the section, on every size.
    Moving between sections (owner, 2026-12-02): the menu stays where it is, its tapped item turns active at once, and
    the section underneath shows its skeleton until the next page swaps in; the tab row keeps its sideways scroll.
    The section hides by a class, not x-show, so it goes in the same tick as the skeleton appears.
--}}
@props(['active', 'title', 'back' => null, 'backLabel' => null])

@php
    $customer = auth('customer')->user();
    // Unread «اعلان‌ها» show as a badge on the menu (owner, 2026-11-21).
    $unread = app(\App\Modules\Identity\Queries\CustomerInbox::class)->unreadCount((int) $customer->getAuthIdentifier());
    // And how many coupons are there for them (owner, 2026-12-02).
    $coupons = count(app(\App\Modules\Cart\Queries\CheckoutCart::class)->assignedCoupons((int) $customer->getAuthIdentifier()));
    $items = [
        ['key' => 'orders', 'label' => 'سفارش‌ها', 'icon' => 'shopping-bag', 'href' => route('account.orders')],
        ['key' => 'notifications', 'label' => 'اعلان‌ها', 'icon' => 'bell', 'href' => route('account.notifications'), 'badge' => $unread, 'badgeLabel' => 'خوانده نشده'],
        ['key' => 'coupons', 'label' => 'کدهای تخفیف', 'icon' => 'ticket', 'href' => route('account.coupons'), 'badge' => $coupons, 'badgeLabel' => 'کد فعال'],
        ['key' => 'addresses', 'label' => 'آدرس‌ها', 'icon' => 'map-pin', 'href' => route('account.addresses')],
        ['key' => 'wishlist', 'label' => 'علاقه‌مندی‌ها', 'icon' => 'heart', 'href' => route('account.wishlist')],
        ['key' => 'reviews', 'label' => 'نظرات من', 'icon' => 'chat-bubble-bottom-center-text', 'href' => route('account.reviews')],
        ['key' => 'profile', 'label' => 'اطلاعات حساب', 'icon' => 'user', 'href' => route('account.profile')],
    ];
@endphp

<div
    class="grid gap-6 xl:grid-cols-12"
    data-account-shell
    x-data="{
        active: @js($active),
        kind: null,
        timer: null,
        kindOf(url) {
            const path = new URL(url, location.origin).pathname.replace(/\/+$/, '');
            if (path === '/account') return 'orders';
            if (/^\/account\/orders\/[^/]+$/.test(path)) return 'order';
            const section = path.match(/^\/account\/([a-z]+)$/)?.[1];
            return @js(array_column($items, 'key')).includes(section) ? section : null;
        },
        open(url) {
            const kind = this.kindOf(url);
            if (! kind) return;
            this.active = kind === 'order' ? 'orders' : kind;
            try { sessionStorage.setItem('account-tabs-scroll', this.$refs.tabs.scrollLeft); } catch (error) {}
            clearTimeout(this.timer);
            this.timer = setTimeout(() => (this.kind = kind), 150);
        },
        restoreTabsScroll(tabs) {
            try {
                const left = sessionStorage.getItem('account-tabs-scroll');
                if (left !== null) {
                    tabs.scrollLeft = Number(left);
                    sessionStorage.removeItem('account-tabs-scroll');
                }
            } catch (error) {}
        },
    }"
    x-on:livewire:navigate.document="open($event.detail?.url ?? location.href)"
>
    <aside class="hidden xl:col-span-3 xl:block" aria-label="منوی حساب">
        <div class="sticky top-[calc(var(--header-height,72px)+1rem)] rounded-card border border-line-200 bg-card">
            <div class="flex items-center gap-3 border-b border-line-200 p-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-full bg-primary-50 text-primary-700">
                    <x-heroicon-s-user class="size-6" />
                </span>
                <div class="min-w-0">
                    <p class="truncate font-bold text-ink-900">{{ \App\Modules\Shared\Support\PersianDigits::toPersian($customer->displayName()) }}</p>
                    <p class="text-sm text-ink-500" dir="ltr">{{ \App\Modules\Shared\Support\PersianDigits::toPersian($customer->getMobile()) }}</p>
                </div>
            </div>
            <x-profile::account-menu :items="$items" :active="$active" />
        </div>
    </aside>

    {{-- min-w-0: a grid item is as wide as its content by default, and the tab row below is wider than a phone. --}}
    <section class="min-w-0 space-y-4 xl:col-span-9">
        <nav
            aria-label="منوی حساب"
            class="-mx-4 overflow-x-auto px-4 [scrollbar-width:none] xl:hidden"
            x-ref="tabs"
            x-init="restoreTabsScroll($el)"
        >
            <ul class="flex w-max gap-2">
                @foreach ($items as $item)
                    <li>
                        <a href="{{ $item['href'] }}" wire:navigate @if ($item['key'] === $active) aria-current="page" @endif @class([
                            'inline-flex min-h-11 items-center gap-1.5 whitespace-nowrap rounded-full border px-4 text-sm focus-visible:outline-2 focus-visible:outline-primary-700',
                            'border-primary-700 bg-primary-700 font-bold text-white' => $item['key'] === $active,
                            'border-line-200 bg-card text-ink-900 hover:border-primary-700' => $item['key'] !== $active,
                        ])
                            x-bind:aria-current="active === @js($item['key']) ? 'page' : false"
                            x-bind:class="{
                                'border-primary-700 bg-primary-700 font-bold text-white': active === @js($item['key']),
                                'border-line-200 bg-card text-ink-900 hover:border-primary-700': active !== @js($item['key']),
                            }"
                        >
                            <x-ts-icon :icon="$item['icon']" class="size-4" />
                            {{ $item['label'] }}
                            @if (($item['badge'] ?? 0) > 0)
                                <span class="rounded-full bg-danger-600 px-1.5 text-xs font-bold text-white" aria-label="{{ $item['badge'] }} {{ $item['badgeLabel'] ?? '' }}">{{ \App\Modules\Shared\Support\PersianDigits::toPersian($item['badge']) }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 whitespace-nowrap rounded-full border border-line-200 bg-card px-4 text-sm text-danger-600 hover:border-danger-600 focus-visible:outline-2 focus-visible:outline-primary-700">
                            <x-heroicon-s-arrow-right-start-on-rectangle class="size-4" />
                            خروج
                        </button>
                    </form>
                </li>
            </ul>
        </nav>

        <div class="space-y-4" x-bind:class="{ 'hidden': kind }">
            @if ($back)
                <a href="{{ $back }}" wire:navigate class="inline-flex min-h-11 items-center gap-1 text-sm text-primary-700 hover:underline">
                    <x-heroicon-s-chevron-right class="size-4" />
                    {{ $backLabel ?? 'بازگشت' }}
                </a>
            @endif

            <h1 class="text-xl font-bold text-ink-900 xl:text-2xl">{{ $title }}</h1>

            {{ $slot }}
        </div>

        <template x-if="kind">
            <x-profile::account-skeleton class="animate-pulse motion-reduce:animate-none" />
        </template>
        <p class="sr-only" role="status" x-text="kind ? 'در حال بارگذاری صفحه…' : ''"></p>
    </section>
</div>
