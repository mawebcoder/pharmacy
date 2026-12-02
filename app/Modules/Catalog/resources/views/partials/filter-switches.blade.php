{{-- The on/off filters, as switches (owner, 2026-11-30); they have no sub-list, so they stay on the first level. --}}
<div class="space-y-1 py-3">
    {{-- «فقط کالاهای موجود» only while the admin shows out-of-stock products (owner, 2026-12-02). --}}
    @foreach (app(\App\Modules\Settings\Queries\StoreSettings::class)->showsOutOfStock() ? ['inStock' => 'فقط کالاهای موجود'] : [] as $property => $label)
        <label class="flex min-h-11 cursor-pointer items-center justify-between gap-3 text-sm text-ink-900">
            <span>{{ $label }}</span>
            <input type="checkbox" role="switch" wire:model.live="{{ $property }}" class="peer sr-only">
            <span
                class="relative h-6 w-11 shrink-0 rounded-full bg-line-300 transition-colors peer-checked:bg-primary-700 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary-700 after:absolute after:top-0.5 after:start-0.5 after:size-5 after:rounded-full after:bg-card after:shadow-sm after:transition-transform peer-checked:after:-translate-x-5 motion-reduce:transition-none motion-reduce:after:transition-none"
                aria-hidden="true"
            ></span>
        </label>
    @endforeach
</div>
