{{--
    The banners of a place (roadmap D3.6, B9.2, S14): nothing, one banner, or a Swiper slider of up to 6 (slider in
    resources/js) that swipes with touch, pen and mouse, with one bullet per banner below it instead of side arrows
    (owner, 2026-12-23; arrows until then). It moves forward every 5 seconds until the shopper first swipes, presses a
    bullet or hovers over it, then stays where they put it (owner, 2026-11-30). Each banner shows its desktop, tablet or mobile artwork for the screen.
    The banners sit 16px apart, so no sliver of the next banner shows at the edge when the slider's width is a fraction
    of a pixel (owner, 2026-12-23).
    Phones show it at 2:1 (owner, 2026-11-15), so older 4:5 mobile artwork is cropped to its middle until replaced.
    <x-content::banners :place="BannerPlace::HomeWidget" :place-id="$widget->getId()" :priority="true" />
--}}
@props([
    'place' => null,
    'placeId' => null,
    'banners' => null,
    'priority' => false,
])

@use('App\Modules\Content\Enums\BannerPlace')
@use('App\Modules\Content\Queries\PlaceBanners')
@use('App\Modules\Shared\Support\PersianDigits')

@php
    $banners ??= $place === null ? collect() : app(PlaceBanners::class)->for($place instanceof BannerPlace ? $place : BannerPlace::from($place), $placeId);
    $count = $banners->count();
@endphp

@if ($count > 0)
    <section
        {{ $attributes->class('relative') }}
        aria-roledescription="carousel"
        aria-label="بنرها"
        @if ($count > 1) x-data="slider({ rewind: true, spaceBetween: 16, autoplay: { delay: 5000 } })" @endif
    >
        <div @if ($count > 1) x-ref="slider" @endif class="swiper rounded-card">
            <div class="swiper-wrapper">
                @foreach ($banners as $banner)
                    <a
                        href="{{ $banner->linkUrl() }}"
                        @if ($banner->opensInNewTab()) target="_blank" rel="noopener" @else wire:navigate.hover @endif
                        class="swiper-slide block focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-primary-700"
                        aria-roledescription="slide"
                        aria-label="{{ $banner->getTitle() }} ({{ $loop->iteration }} از {{ $count }})"
                        wire:key="banner-{{ $banner->getId() }}"
                    >
                        <x-media::art-directed
                            :desktop="$banner->getDesktopImage()"
                            desktop-slot="banner-desktop"
                            :tablet="$banner->getTabletImage()"
                            tablet-slot="banner-tablet"
                            :mobile="$banner->getMobileImage()"
                            mobile-slot="banner-mobile"
                            :alt="$banner->getTitle()"
                            :priority="$priority && $loop->first"
                            class="h-auto w-full rounded-card max-md:aspect-[2/1] max-md:object-cover"
                            draggable="false"
                        />
                    </a>
                @endforeach
            </div>
        </div>

        @if ($count > 1)
            {{-- The dot is small; the button around it is a 24px target. --}}
            <div class="mt-2 flex justify-center gap-1" role="group" aria-label="انتخاب بنر">
                @foreach ($banners as $banner)
                    <button
                        type="button"
                        class="group grid h-6 min-w-6 place-items-center rounded-full focus-visible:outline-2 focus-visible:outline-primary-700"
                        x-on:click="goTo({{ $loop->index }})"
                        data-active="{{ $loop->first ? 'true' : 'false' }}"
                        x-bind:data-active="active === {{ $loop->index }}"
                        x-bind:aria-current="active === {{ $loop->index }}"
                        aria-label="بنر {{ PersianDigits::toPersian($loop->iteration) }} از {{ PersianDigits::toPersian($count) }}: {{ $banner->getTitle() }}"
                        wire:key="banner-bullet-{{ $banner->getId() }}"
                    >
                        <span class="block h-2 w-2 rounded-full bg-line-300 transition-all duration-300 group-hover:bg-ink-500 group-data-[active=true]:w-6 group-data-[active=true]:bg-primary-700 motion-reduce:transition-none"></span>
                    </button>
                @endforeach
            </div>
        @endif
    </section>
@endif
