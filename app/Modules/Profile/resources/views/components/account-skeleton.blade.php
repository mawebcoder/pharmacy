{{--
    The skeleton of an account section's content (roadmap B9.9): its title, then the shape of the page in Alpine's `kind`
    (orders, order, notifications, coupons, addresses, profile, wishlist, reviews). The account frame shows it in place
    of the section while a menu link loads (owner, 2026-12-02), and the page-loading layer when the account is opened
    from elsewhere. Plain Tailwind (animate-pulse), no extra package.
--}}
@php
    $bar = 'rounded-full bg-line-200';
    $box = 'rounded-card border border-line-200 bg-card';
@endphp

<div {{ $attributes->merge(['class' => 'space-y-4']) }} aria-hidden="true">
    <div class="h-7 w-40 {{ $bar }}"></div>

    <template x-if="kind === 'orders'">
        <div class="space-y-3">
            <div class="flex gap-2 overflow-hidden border-b border-line-200 pb-3">@foreach ([16, 20, 24, 20, 16] as $width)<div class="h-5 shrink-0 {{ $bar }}" style="width: {{ $width * 4 }}px"></div>@endforeach</div>
            @foreach (range(1, 3) as $order)
                <div class="p-4 {{ $box }}">
                    <div class="flex items-center justify-between"><div class="h-4 w-36 {{ $bar }}"></div><div class="h-6 w-20 rounded-full bg-line-200"></div></div>
                    <div class="mt-2 h-3.5 w-40 {{ $bar }}"></div>
                    <div class="mt-3 flex items-center justify-between"><div class="flex -space-x-2">@foreach (range(1, 3) as $thumb)<div class="size-11 rounded-full border-2 border-card bg-line-200"></div>@endforeach</div><div class="h-5 w-24 {{ $bar }}"></div></div>
                    <div class="mt-3 flex gap-2 border-t border-line-200 pt-3"><div class="h-9 w-24 rounded-card bg-line-200"></div><div class="h-9 w-20 rounded-card bg-line-200"></div></div>
                </div>
            @endforeach
        </div>
    </template>

    <template x-if="kind === 'order'">
        <div class="space-y-4">
            <div class="hidden h-11 items-center xl:flex"><div class="h-4 w-28 {{ $bar }}"></div></div>
            <div class="p-4 md:p-6 {{ $box }}">
                <div class="flex items-center justify-between"><div class="h-6 w-40 {{ $bar }}"></div><div class="h-6 w-24 rounded-full bg-line-200"></div></div>
                <div class="mt-3 grid gap-2 sm:grid-cols-3">@foreach (range(1, 3) as $fact)<div class="space-y-1.5"><div class="h-3.5 w-16 {{ $bar }}"></div><div class="h-4 w-24 {{ $bar }}"></div></div>@endforeach</div>
                <div class="mt-4 flex gap-2 border-t border-line-200 pt-4"><div class="h-9 w-24 rounded-card bg-line-200"></div><div class="h-9 w-20 rounded-card bg-line-200"></div></div>
            </div>
            <div class="grid gap-4 xl:grid-cols-3 xl:items-start">
                <div class="space-y-4 xl:col-span-2">
                    <div class="divide-y divide-line-200 {{ $box }}">
                        <div class="p-4"><div class="h-5 w-24 {{ $bar }}"></div></div>
                        @foreach (range(1, 2) as $item)
                            <div class="flex items-center gap-3 p-4"><div class="size-14 shrink-0 rounded-md bg-line-200"></div><div class="flex-1 space-y-2"><div class="h-3.5 w-2/3 {{ $bar }}"></div><div class="h-3 w-1/3 {{ $bar }}"></div></div><div class="h-4 w-20 {{ $bar }}"></div></div>
                        @endforeach
                    </div>
                    <div class="space-y-3 p-4 {{ $box }}"><div class="h-5 w-28 {{ $bar }}"></div>@foreach (range(1, 3) as $step)<div class="flex items-center gap-3"><div class="size-3 rounded-full bg-line-200"></div><div class="h-3.5 w-40 {{ $bar }}"></div></div>@endforeach</div>
                </div>
                <div class="space-y-4">
                    <div class="space-y-2 p-4 {{ $box }}"><div class="h-5 w-24 {{ $bar }}"></div><div class="h-3.5 w-full {{ $bar }}"></div><div class="h-3.5 w-2/3 {{ $bar }}"></div></div>
                    <div class="space-y-3 p-4 {{ $box }}"><div class="h-5 w-28 {{ $bar }}"></div>@foreach (range(1, 4) as $row)<div class="flex justify-between"><div class="h-3.5 w-20 {{ $bar }}"></div><div class="h-3.5 w-16 {{ $bar }}"></div></div>@endforeach</div>
                </div>
            </div>
        </div>
    </template>

    <template x-if="kind === 'addresses'">
        <div class="space-y-4">
            <div class="flex items-center justify-between"><div class="h-4 w-24 {{ $bar }}"></div><div class="h-11 w-36 rounded-card bg-line-200"></div></div>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach (range(1, 2) as $address)
                    <div class="space-y-3 p-4 {{ $box }}">
                        <div class="flex justify-between"><div class="h-4 w-24 {{ $bar }}"></div><div class="h-6 w-16 rounded-full bg-line-200"></div></div>
                        <div class="space-y-2"><div class="h-3.5 w-full {{ $bar }}"></div><div class="h-3.5 w-2/3 {{ $bar }}"></div><div class="h-3.5 w-1/2 {{ $bar }}"></div></div>
                        <div class="flex gap-2 pt-1"><div class="h-9 w-20 rounded-card bg-line-200"></div><div class="h-9 w-16 rounded-card bg-line-200"></div></div>
                    </div>
                @endforeach
            </div>
        </div>
    </template>

    <template x-if="kind === 'profile'">
        <div class="space-y-4">
            <div class="space-y-5 p-4 md:p-6 {{ $box }}">
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach (range(1, 6) as $field)
                        <div class="space-y-1.5"><div class="h-3.5 w-20 {{ $bar }}"></div><div class="h-11 rounded-card bg-line-200"></div></div>
                    @endforeach
                </div>
                <div class="flex gap-4"><div class="h-5 w-16 {{ $bar }}"></div><div class="h-5 w-16 {{ $bar }}"></div></div>
                <div class="h-11 w-32 rounded-card bg-line-200"></div>
            </div>
            <div class="space-y-3 p-4 md:p-6 {{ $box }}"><div class="h-4 w-24 {{ $bar }}"></div><div class="grid grid-cols-3 gap-3">@foreach (range(1, 3) as $theme)<div class="h-11 rounded-card bg-line-200"></div>@endforeach</div></div>
        </div>
    </template>

    <template x-if="kind === 'wishlist'">
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:gap-4">
            @foreach (range(1, 6) as $card)
                <div @class(['space-y-2', 'hidden md:block' => $card > 4])>
                    <x-ui.product-card-skeleton />
                    <div class="h-11 {{ $box }}"></div>
                </div>
            @endforeach
        </div>
    </template>

    <template x-if="kind === 'reviews'">
        <div class="flex flex-col items-center px-6 py-12 {{ $box }}"><div class="size-14 rounded-full bg-line-200"></div><div class="mt-4 h-4 w-40 {{ $bar }}"></div><div class="mt-2 h-3.5 w-56 max-w-full {{ $bar }}"></div></div>
    </template>

    <template x-if="kind === 'notifications'">
        <ul class="space-y-2">
            @foreach (range(1, 4) as $notification)
                <li class="space-y-2 p-4 {{ $box }}">
                    <div class="flex items-center justify-between"><div class="h-4 w-36 {{ $bar }}"></div><div class="h-3 w-20 {{ $bar }}"></div></div>
                    <div class="h-3.5 w-full {{ $bar }}"></div>
                    <div class="h-3.5 w-2/3 {{ $bar }}"></div>
                </li>
            @endforeach
        </ul>
    </template>

    <template x-if="kind === 'coupons'">
        <div class="space-y-4">
            <div class="h-3.5 w-72 max-w-full {{ $bar }}"></div>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach (range(1, 4) as $coupon)
                    <div class="flex items-center gap-3 rounded-card border border-dashed border-line-200 bg-card p-3"><div class="flex-1 space-y-2"><div class="h-4 w-28 {{ $bar }}"></div><div class="h-3 w-40 {{ $bar }}"></div></div><div class="size-11 shrink-0 rounded-full bg-line-200"></div></div>
                @endforeach
            </div>
        </div>
    </template>
</div>
