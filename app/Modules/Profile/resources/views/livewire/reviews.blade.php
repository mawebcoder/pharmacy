{{-- «نظرات من» (owner, 2026-12-24): see App\Modules\Profile\Livewire\Reviews. --}}
@use('App\Modules\Catalog\Enums\ProductReviewStatus')
@use('App\Modules\Shared\Support\JalaliDate')

<x-profile::account-shell active="reviews" title="نظرات من">
    @if ($reviews->isEmpty())
        <x-identity::empty-state icon="chat-bubble-bottom-center-text" message="هنوز نظری ننوشته‌اید." hint="در صفحهٔ هر کالا، از بخش «نظرات» تجربه‌تان را بنویسید." />
    @else
        <ul class="space-y-3">
            @foreach ($reviews as $review)
                @php($product = $review->getProduct())
                <li wire:key="my-review-{{ $review->getId() }}" class="rounded-card border border-line-200 bg-card p-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            @if ($product !== null && $product->isActive())
                                <a href="{{ route('products.show', $product->getSlug()) }}#reviews" wire:navigate class="font-bold text-ink-900 hover:text-primary-700">{{ $product->getNameFa() }}</a>
                            @else
                                <p class="font-bold text-ink-900">{{ $product?->getNameFa() }}</p>
                            @endif
                            <p class="mt-0.5 text-xs text-ink-500">{{ JalaliDate::display($review->getCreatedAt()) }}</p>
                        </div>
                        <span @class([
                            'inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                            'bg-primary-50 text-primary-700' => $review->getStatus() === ProductReviewStatus::Approved,
                            'bg-surface-50 text-ink-500 border border-line-200' => $review->getStatus() === ProductReviewStatus::Pending,
                            'bg-danger-600/10 text-danger-600' => $review->getStatus() === ProductReviewStatus::Rejected,
                        ])>{{ $review->getStatus()->label() }}</span>
                    </div>
                    <p class="mt-3 text-sm leading-7 whitespace-pre-line text-ink-900">{{ $review->getBody() }}</p>
                    @if ($review->getAdminReply() !== null)
                        <div class="mt-3 rounded-card border-s-4 border-primary-700 bg-primary-50 p-3">
                            <p class="flex items-center gap-1 text-sm font-bold text-primary-700"><x-heroicon-s-shield-check class="size-4" />پاسخ هوتانا</p>
                            <p class="mt-1 text-sm leading-7 whitespace-pre-line text-ink-900">{{ $review->getAdminReply() }}</p>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>

        {{ $reviews->links() }}
    @endif
</x-profile::account-shell>
