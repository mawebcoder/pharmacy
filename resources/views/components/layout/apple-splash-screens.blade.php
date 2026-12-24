{{-- Launch screens of the installed app on iPhones and iPads (owner, 2026-12-24): iOS ignores the manifest's
     background_color and shows a blank white screen unless a launch image matches the screen exactly, so each size
     gets its own: the white shield-and-plus on the brand teal, like the Android splash. Files in public/splash/;
     bump $version when they are redrawn so ArvanCloud and the installed apps fetch the new ones.
     iPhones open the app in portrait only; iPads get both orientations. --}}
@php
    $version = '20261224';
    $phones = [[440, 956, 3], [430, 932, 3], [420, 912, 3], [402, 874, 3], [393, 852, 3], [428, 926, 3], [390, 844, 3], [375, 812, 3], [414, 896, 3], [414, 896, 2], [414, 736, 3], [375, 667, 2], [320, 568, 2]];
    $tablets = [[1032, 1376, 2], [1024, 1366, 2], [834, 1210, 2], [834, 1194, 2], [820, 1180, 2], [834, 1112, 2], [810, 1080, 2], [744, 1133, 2], [768, 1024, 2]];
    $screens = [
        ...array_map(fn (array $screen): array => [...$screen, 'portrait'], $phones),
        ...array_map(fn (array $screen): array => [...$screen, 'portrait'], $tablets),
        ...array_map(fn (array $screen): array => [...$screen, 'landscape'], $tablets),
    ];
@endphp
@foreach ($screens as [$width, $height, $ratio, $orientation])
    @php([$pixelWidth, $pixelHeight] = $orientation === 'portrait' ? [$width * $ratio, $height * $ratio] : [$height * $ratio, $width * $ratio])
    <link rel="apple-touch-startup-image" media="screen and (device-width: {{ $width }}px) and (device-height: {{ $height }}px) and (-webkit-device-pixel-ratio: {{ $ratio }}) and (orientation: {{ $orientation }})" href="/splash/apple-splash-{{ $pixelWidth }}x{{ $pixelHeight }}.png?v={{ $version }}">
@endforeach
