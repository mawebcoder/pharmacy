{{--
    Site footer (roadmap B8.2, B9.2 item 8): trust block with counters (x-layout.trust), link columns, contact details
    with social links, and the trust badges (e-Namad).
    The link columns are the footer menus («منوها», S29); contact details, social links and badges are set in the admin
    (S30). On phones the titled columns and the contact details fold into collapsible rows, one under the other, and a
    «رفتن به بالا» button scrolls smoothly back to the top (owner, 2026-12-03); from tablets up every column stays open.
--}}
@props(['offersInstall' => true])

@php
    // The three footer columns are menus edited in the admin («منوها», S29; owner, 2026-11-17).
    $menuLinks = app(\App\Modules\Content\Queries\MenuLinks::class);
    $columns = array_values(array_filter(
        array_map(fn ($location): array => $menuLinks->for($location), [
            \App\Modules\Content\Enums\MenuLocation::Footer1,
            \App\Modules\Content\Enums\MenuLocation::Footer2,
            \App\Modules\Content\Enums\MenuLocation::Footer3,
        ]),
        fn (array $column): bool => $column['links'] !== [],
    ));
    // Contact details, social links and trust badges come from the admin (S30); empty ones are left out.
    $settings = app(\App\Modules\Settings\Queries\StoreSettings::class);
    $contact = array_values(array_filter([
        $settings->phone() === null ? null : ['icon' => 'phone', 'text' => \App\Modules\Shared\Support\PersianDigits::toPersian($settings->phone()), 'href' => $settings->phoneUrl(), 'ltr' => true],
        $settings->email() === null ? null : ['icon' => 'envelope', 'text' => $settings->email(), 'href' => 'mailto:'.$settings->email(), 'ltr' => true],
        $settings->workingHours() === null ? null : ['icon' => 'clock', 'text' => $settings->workingHours(), 'href' => null, 'ltr' => false],
        $settings->address() === null ? null : ['icon' => 'map-pin', 'text' => $settings->address(), 'href' => null, 'ltr' => false],
    ]));
    $socialLinks = $settings->socialLinks();
    $badges = app(\App\Modules\Settings\Queries\TrustBadges::class)->shown();
    // A folded section on phones: its height animates through grid rows and it leaves the tab order while folded.
    $foldedClass = 'max-md:grid-rows-[0fr] max-md:invisible';
    // The column title is written once, in the heading (search engines read it as it is); on phones a button laid over
    // the heading row, named by the heading, folds the column (owner, 2026-12-06).
    $sectionHeadingClass = 'flex min-h-14 items-center justify-between gap-2 text-sm font-bold text-ink-900 md:mb-3 md:block md:min-h-0';
    $sectionToggleClass = 'absolute inset-0 w-full focus-visible:outline-2 focus-visible:outline-primary-700 md:hidden';
@endphp

<footer class="mt-12 border-t border-line-200 bg-card">
    <div class="mx-auto max-w-7xl px-4 md:px-6 xl:px-8">
        <div class="flex justify-center pt-6">
            <button type="button" x-data x-on:click="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })" class="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-surface-50 px-5 text-sm text-ink-900 hover:bg-line-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                <x-heroicon-s-chevron-up class="size-4" />
                رفتن به بالا
            </button>
        </div>
        <x-layout.trust class="py-8" />
        <x-layout.trust-counters class="pb-8" />
        <div class="border-b border-line-200" aria-hidden="true"></div>

        <div class="grid py-2 max-md:divide-y max-md:divide-line-200 md:grid-cols-3 md:gap-8 md:py-8 xl:grid-cols-5">
            @foreach ($columns as $column)
                <div x-data="{ open: false }" class="max-md:py-1">
                    @if ($column['title'] !== null)
                        <div class="relative">
                            <h2 id="footer-column-{{ $loop->index }}" class="{{ $sectionHeadingClass }}">
                                {{ $column['title'] }}
                                <x-heroicon-s-chevron-down class="size-5 shrink-0 text-ink-500 transition-transform motion-reduce:transition-none md:hidden" x-bind:class="open && 'rotate-180'" aria-hidden="true" />
                            </h2>
                            <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-labelledby="footer-column-{{ $loop->index }}" class="{{ $sectionToggleClass }}"></button>
                        </div>
                    @endif
                    <div @if ($column['title'] !== null) x-bind:class="open ? '' : @js($foldedClass)" class="grid grid-rows-[1fr] transition-[grid-template-rows,visibility] duration-200 motion-reduce:transition-none" @endif>
                        <div class="overflow-hidden md:overflow-visible">
                            <ul class="space-y-1 max-md:pb-3">
                                @foreach ($column['links'] as $link)
                                    <li><a href="{{ $link['href'] }}" @if ($link['newTab']) target="_blank" rel="noopener" @endif class="inline-block py-1 text-sm text-ink-500 hover:text-primary-700">{{ $link['label'] }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endforeach

            @if ($contact !== [] || $socialLinks !== [])
                <div x-data="{ open: false }" class="max-md:py-1">
                    <div class="relative">
                        <h2 id="footer-column-contact" class="{{ $sectionHeadingClass }}">
                            ارتباط با ما
                            <x-heroicon-s-chevron-down class="size-5 shrink-0 text-ink-500 transition-transform motion-reduce:transition-none md:hidden" x-bind:class="open && 'rotate-180'" aria-hidden="true" />
                        </h2>
                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-labelledby="footer-column-contact" class="{{ $sectionToggleClass }}"></button>
                    </div>
                    <div x-bind:class="open ? '' : @js($foldedClass)" class="grid grid-rows-[1fr] transition-[grid-template-rows,visibility] duration-200 motion-reduce:transition-none">
                        <div class="overflow-hidden md:overflow-visible">
                            <div class="max-md:pb-3">
                                <ul class="space-y-2">
                                    @foreach ($contact as $item)
                                        <li class="flex items-start gap-2 text-sm text-ink-500">
                                            <x-ts-icon :icon="$item['icon']" class="mt-0.5 size-5 shrink-0" />
                                            @if ($item['href'] !== null)
                                                <a href="{{ $item['href'] }}" @if ($item['ltr']) dir="ltr" @endif class="hover:text-primary-700">{{ $item['text'] }}</a>
                                            @else
                                                <span class="whitespace-pre-line">{{ $item['text'] }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($socialLinks !== [])
                                    <ul class="mt-4 flex flex-wrap gap-2" aria-label="شبکه‌های اجتماعی">
                                        @foreach ($socialLinks as $social)
                                            <li>
                                                <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['platform']->label() }}" title="{{ $social['platform']->label() }}" class="grid size-11 place-items-center rounded-full border border-line-200 text-ink-500 hover:border-primary-700 hover:text-primary-700 focus-visible:outline-2 focus-visible:outline-primary-700">
                                                    <x-settings::social-icon :platform="$social['platform']" class="size-5" />
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($badges !== [])
                <div class="max-md:py-4">
                    <h2 class="mb-3 text-sm font-bold text-ink-900">نمادهای اعتماد</h2>
                    <ul class="flex flex-wrap items-center gap-3">
                        @foreach ($badges as $badge)
                            <li class="grid size-24 place-items-center overflow-hidden rounded-card border border-line-200 bg-white p-1 [&>a]:grid [&>a]:size-full [&>a]:place-items-center [&_img]:max-h-full [&_img]:max-w-full [&_img]:object-contain" title="{{ $badge['title'] }}">
                                @if ($badge['html'] !== null)
                                    {!! $badge['html'] !!}
                                @elseif ($badge['url'] !== null)
                                    <a href="{{ $badge['url'] }}" target="_blank" rel="noopener"><x-media::picture :media="$badge['image']" slot-name="trust-badge" :alt="$badge['title']" class="max-h-20 w-auto object-contain" /></a>
                                @else
                                    <x-media::picture :media="$badge['image']" slot-name="trust-badge" :alt="$badge['title']" class="max-h-20 w-auto object-contain" />
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- Install the shop at any time (owner, 2026-12-03); only where the browser can, never inside the app, and not on
             the way to a purchase. --}}
        @if ($offersInstall)
            <div x-data x-show="$store.installApp.available" x-cloak class="flex justify-center border-t border-line-200 py-4">
                <button type="button" x-on:click="$store.installApp.ask()" class="inline-flex min-h-11 items-center gap-2 rounded-card border border-primary-700 px-5 text-sm font-bold text-primary-700 hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700">
                    <x-ts-icon icon="arrow-down-tray" class="size-5" />
                    نصب اپلیکیشن {{ config('app.display_name') }}
                </button>
            </div>
        @endif

        <p class="border-t border-line-200 py-4 text-center text-xs text-ink-500">
            © @jalali(now(), 'Y') {{ config('app.display_name') }}
        </p>
    </div>
</footer>
