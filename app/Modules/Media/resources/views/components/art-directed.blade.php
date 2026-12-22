{{--
    Banner with separate artwork per screen (roadmap D14.3, D14.5): the desktop image, an optional tablet image from
    768px (then the desktop image starts at 1280px), and the mobile image below.
    <x-media::art-directed :desktop="$d" desktop-slot="category-banner-desktop" :mobile="$m" mobile-slot="category-banner-mobile" alt="…" />
    <x-media::art-directed :desktop="$d" desktop-slot="banner-desktop" :tablet="$t" tablet-slot="banner-tablet" :mobile="$m" mobile-slot="banner-mobile" alt="…" />
    Missing images are skipped: with only one image, that image is used everywhere.
--}}
@props([
    'desktop' => null,
    'tablet' => null,
    'mobile' => null,
    'desktopSlot',
    'tabletSlot' => null,
    'mobileSlot',
    'alt' => '',
    'priority' => false,
])

@use('App\Modules\Media\Support\ImageSlot')
@use('App\Modules\Media\Support\Picture')

@php
    $isReady = fn ($media): bool => (bool) $media?->isReady() && ! $media->isSvg();
    $tabletReady = $tabletSlot !== null && $isReady($tablet);

    // Wider artwork first, each with the screen width it starts at; the narrowest ready image is the <img>.
    $tiers = array_values(array_filter([
        $isReady($desktop) ? [$desktop, $desktopSlot, $tabletReady ? '(min-width: 1280px)' : '(min-width: 768px)'] : null,
        $tabletReady ? [$tablet, $tabletSlot, '(min-width: 768px)'] : null,
    ]));
    $fallback = $isReady($mobile) ? [$mobile, $mobileSlot] : (array_pop($tiers) ?? null);
@endphp

@if ($fallback !== null && $tiers !== [])
    @php
        $narrow = Picture::for($fallback[0], ImageSlot::named($fallback[1]));
        $wides = array_map(fn (array $tier): array => [Picture::for($tier[0], ImageSlot::named($tier[1])), $tier[2]], $tiers);

        // Each artwork's own blur until it loads (owner, 2026-12-23): the narrow image's blur behind the wide art looked
        // like a glitch. Tailwind's md and xl are the 768px and 1280px the art switches at.
        // A priority banner has none and is decoded before it is shown: it is preloaded, so a blur would only flash
        // for the few frames the browser takes to decode it.
        $blurs = [$narrow->placeholderImage, ...array_map(fn (array $wide): ?string => $wide[0]->placeholderImage, $wides)];
        $perScreen = ! $priority && ! in_array(null, $blurs, true);
        $atWidth = fn (string $query): ?string => collect($wides)->first(fn (array $wide): bool => $wide[1] === $query)[0]->placeholderImage ?? null;
        $placeholderStyle = $perScreen
            ? 'background-size:cover;--blur:url('.$narrow->placeholderImage.');--blur-md:url('.($atWidth('(min-width: 768px)') ?? $atWidth('(min-width: 1280px)')).');--blur-xl:url('.($atWidth('(min-width: 1280px)') ?? $atWidth('(min-width: 768px)')).')'
            : ($priority ? '' : $narrow->placeholderStyle);

        // A priority banner is preloaded from <head>, each screen width fetching only its own art, so it does not wait
        // for the rest of the HTML (owner, 2026-12-23).
        $preloads = [];
        $upper = null;
        foreach ($wides as [$wide, $query]) {
            $from = (int) preg_replace('/\D/', '', $query);
            $preloads[] = [$wide, $upper === null ? $query : $query.' and (max-width: '.($upper - 0.02).'px)'];
            $upper = $from;
        }
        $preloads[] = [$narrow, '(max-width: '.($upper - 0.02).'px)'];
    @endphp
    @if ($priority)
        @push('head')
            @foreach ($preloads as [$picture, $screen])
                @php($best = $picture->sources[0] ?? null)
                <link rel="preload" as="image" fetchpriority="high" media="{{ $screen }}"{!! $best === null ? '' : ' type="'.e($best['type']).'"' !!} imagesrcset="{{ $best['srcset'] ?? $picture->srcset }}" imagesizes="{{ $picture->sizes }}">
            @endforeach
        @endpush
    @endif
    <picture>
        @foreach ($wides as [$wide, $query])
            @foreach ($wide->sources as $source)
                <source media="{{ $query }}" type="{{ $source['type'] }}" srcset="{{ $source['srcset'] }}" sizes="{{ $wide->sizes }}" width="{{ $wide->width }}" height="{{ $wide->height }}">
            @endforeach
            <source media="{{ $query }}" srcset="{{ $wide->srcset }}" sizes="{{ $wide->sizes }}" width="{{ $wide->width }}" height="{{ $wide->height }}">
        @endforeach
        @foreach ($narrow->sources as $source)
            <source type="{{ $source['type'] }}" srcset="{{ $source['srcset'] }}" sizes="{{ $narrow->sizes }}">
        @endforeach
        <img
            src="{{ $narrow->src }}"
            srcset="{{ $narrow->srcset }}"
            sizes="{{ $narrow->sizes }}"
            width="{{ $narrow->width }}"
            height="{{ $narrow->height }}"
            alt="{{ $alt }}"
            decoding="{{ $priority ? 'sync' : 'async' }}"
            @if ($placeholderStyle !== '') style="{{ $placeholderStyle }}" @endif
            {{ $attributes->class(['[background-image:var(--blur)] md:[background-image:var(--blur-md)] xl:[background-image:var(--blur-xl)]' => $perScreen])->merge($priority ? ['loading' => 'eager', 'fetchpriority' => 'high'] : ['loading' => 'lazy']) }}
        >
    </picture>
@elseif ($fallback !== null)
    <x-media::picture :media="$fallback[0]" :slot-name="$fallback[1]" :alt="$alt" :priority="$priority" {{ $attributes }} />
@elseif ($desktop || $tablet || $mobile)
    {{-- Still processing (or SVG): the picture component shows the placeholder or the file as-is. --}}
    <x-media::picture
        :media="$desktop ?? $tablet ?? $mobile"
        :slot-name="$desktop ? $desktopSlot : ($tablet ? $tabletSlot : $mobileSlot)"
        :alt="$alt"
        :priority="$priority"
        {{ $attributes }}
    />
@endif
