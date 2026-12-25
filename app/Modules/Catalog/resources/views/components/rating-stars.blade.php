{{--
    Five stars filled to a rating (owner, 2026-12-26), e.g. ۴٫۳ fills four stars and a third of the fifth, from the start
    side (the right, in Persian). The rating is read out once for screen readers.
    <x-catalog::rating-stars :rating="4.3" class="size-4" />  (class sizes each star)
--}}
@props(['rating'])

@use('App\Modules\Shared\Support\PersianDigits')

@php
    $rating = max(0, min(5, (float) $rating));
    $starClass = $attributes->get('class', 'size-4');
@endphp

<span class="relative inline-flex shrink-0" role="img" aria-label="امتیاز {{ PersianDigits::toPersian(number_format($rating, 1, '٫', '')) }} از ۵">
    <span class="flex text-line-300" aria-hidden="true">
        @for ($star = 0; $star < 5; $star++)
            <x-heroicon-s-star @class([$starClass]) />
        @endfor
    </span>
    <span class="absolute inset-y-0 start-0 flex overflow-hidden text-warning-500" style="width: {{ $rating / 5 * 100 }}%" aria-hidden="true">
        @for ($star = 0; $star < 5; $star++)
            <x-heroicon-s-star @class([$starClass, 'shrink-0']) />
        @endfor
    </span>
</span>
