{{-- The account menu list (roadmap B9.9) in the desktop sidebar; phones get tabs in the account frame. `active` in
     Alpine is the frame's, so a clicked item turns active before its page arrives (owner, 2026-12-02). --}}
@props(['items', 'active'])

<nav aria-label="منوی حساب">
    <ul class="divide-y divide-line-200">
        @foreach ($items as $item)
            <li>
                <a
                    href="{{ $item['href'] }}"
                    wire:navigate
                    @if ($item['key'] === $active) aria-current="page" @endif
                    @class([
                        'flex min-h-12 items-center gap-3 px-4 text-sm hover:bg-surface-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-700',
                        'font-bold text-primary-700' => $item['key'] === $active,
                        'text-ink-900' => $item['key'] !== $active,
                    ])
                    x-bind:aria-current="active === @js($item['key']) ? 'page' : false"
                    x-bind:class="{ 'font-bold text-primary-700': active === @js($item['key']), 'text-ink-900': active !== @js($item['key']) }"
                >
                    <x-ts-icon :icon="$item['icon']" class="size-5 shrink-0" />
                    <span class="flex-1">{{ $item['label'] }}</span>
                    @if (($item['badge'] ?? 0) > 0)
                        <span class="rounded-full bg-danger-600 px-1.5 text-xs font-bold text-white" aria-label="{{ $item['badge'] }} {{ $item['badgeLabel'] ?? '' }}">{{ \App\Modules\Shared\Support\PersianDigits::toPersian($item['badge']) }}</span>
                    @endif
                    <x-heroicon-s-chevron-left class="size-4 text-ink-500" />
                </a>
            </li>
        @endforeach
        <li>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex min-h-12 w-full items-center gap-3 px-4 text-sm text-danger-600 hover:bg-surface-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-700">
                    <x-heroicon-s-arrow-right-start-on-rectangle class="size-5 shrink-0" />
                    خروج
                </button>
            </form>
        </li>
    </ul>
</nav>
