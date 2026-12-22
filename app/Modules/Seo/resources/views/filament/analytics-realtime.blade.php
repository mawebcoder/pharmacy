{{-- «همین حالا» on the GA4 overview: the last 30 minutes from GA4's realtime report, asked again by «تازه کن» (AnalyticsRealtime). --}}
@use('App\Modules\Seo\Support\SearchConsoleFormat')
@php($live = $this->realtime())

<x-filament-widgets::widget>
    <x-filament::section icon="heroicon-o-signal" heading="همین حالا" description="کاربرهای ۳۰ دقیقهٔ گذشته و رویدادهایشان، مستقیم از GA4 و بدون ذخیره؛ برای دیدن اثر یک پست یا پیامک در همان لحظه یا امتحان یک رویداد تازه.">
        <x-slot name="afterHeader">
            <x-filament::button size="sm" color="gray" icon="heroicon-o-arrow-path" wire:click="$refresh" wire:loading.attr="disabled">تازه کن</x-filament::button>
        </x-slot>

        @if ($live['error'] !== null)
            <p style="color: var(--danger-600); font-size: 0.875rem;" dir="auto">{{ $live['error'] }}</p>
        @else
            <div style="display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr));">
                <div>
                    <div style="font-size: 2rem; font-weight: 700; line-height: 1;">{{ SearchConsoleFormat::number($live['users']) }}</div>
                    <div style="font-size: 0.8125rem; opacity: 0.75; margin-top: 0.25rem;">کاربر در ۳۰ دقیقهٔ گذشته</div>
                    <ul style="margin-top: 0.75rem; display: grid; gap: 0.25rem; font-size: 0.8125rem;">
                        @foreach ($live['devices'] as $device)
                            <li>{{ $device['label'] }}: {{ SearchConsoleFormat::number($device['users']) }}</li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <div style="font-size: 0.8125rem; font-weight: 600; margin-bottom: 0.5rem;">رویدادها</div>
                    @forelse ($live['events'] as $event)
                        <div style="display: flex; justify-content: space-between; gap: 0.75rem; font-size: 0.8125rem; padding: 0.25rem 0; border-bottom: 1px solid color-mix(in oklab, currentColor 8%, transparent);">
                            <span><span dir="ltr" style="font-family: ui-monospace, monospace;">{{ $event['name'] }}</span> @if ($event['label'] !== $event['name']) <span style="opacity: 0.7;">· {{ $event['label'] }}</span> @endif</span>
                            <span>{{ SearchConsoleFormat::number($event['count']) }}</span>
                        </div>
                    @empty
                        <p style="font-size: 0.8125rem; opacity: 0.7;">در ۳۰ دقیقهٔ گذشته رویدادی نرسیده.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
