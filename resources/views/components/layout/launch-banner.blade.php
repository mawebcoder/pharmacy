{{-- Before launch, while checkout is closed (payments.checkout_enabled, owner 2026-12-12): one line in place of the
     announcement, leading to the waiting list. Not shown on /waitlist itself. --}}
<div class="bg-primary-800 text-white">
    <div class="mx-auto flex h-8 max-w-7xl items-center justify-center px-4 text-xs md:px-6 xl:px-8">
        @if (request()->routeIs('waitlist'))
            <p class="truncate">فروش آنلاین هوتانا به‌زودی شروع می‌شود</p>
        @else
            <a href="{{ route('waitlist') }}" wire:navigate class="flex min-h-8 items-center gap-1 truncate hover:underline focus-visible:outline-2 focus-visible:outline-white">
                فروش آنلاین هوتانا به‌زودی شروع می‌شود؛ عضو لیست انتظار شوید
                <x-heroicon-s-chevron-left class="size-3 shrink-0" />
            </a>
        @endif
    </div>
</div>
