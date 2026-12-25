{{-- «نظرات» on the product page (owner, 2026-12-24): see App\Modules\Catalog\Livewire\ProductReviews. --}}
@use('App\Modules\Shared\Support\PersianDigits')

<div class="max-w-3xl space-y-6">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-lg font-bold text-ink-900">نظرات</h2>
        @if ($total > 0)
            <p class="text-sm text-ink-500">{{ PersianDigits::toPersian($total) }} نظر</p>
        @endif
    </div>

    {{-- Write a comment: signed-in customers only; it shows once an admin approves it. --}}
    @if ($sent)
        <div class="flex items-start gap-3 rounded-card border border-line-200 bg-primary-50 p-4" role="status">
            <x-heroicon-o-check-circle class="size-6 shrink-0 text-primary-700" />
            <div>
                <p class="font-bold text-ink-900">نظر شما ثبت شد.</p>
                <p class="mt-1 text-sm text-ink-500">پس از بررسی و تأیید، در همین بخش نمایش داده می‌شود.</p>
            </div>
        </div>
    @elseif ($hasPending)
        <div class="flex items-start gap-3 rounded-card border border-line-200 bg-surface-50 p-4" role="status">
            <x-heroicon-o-clock class="size-6 shrink-0 text-ink-500" />
            <p class="text-sm leading-7 text-ink-900">نظر قبلی شما دربارهٔ این کالا در انتظار تأیید است؛ پس از بررسی آن می‌توانید نظر دیگری بنویسید.</p>
        </div>
    @elseif ($signedIn)
        <form wire:submit="submit" class="space-y-3 rounded-card border border-line-200 p-4" novalidate x-data="{ length: 0 }">
            <div class="space-y-1.5">
                <label for="review-body" class="block text-sm font-medium text-ink-900">نظر خود را دربارهٔ این کالا بنویسید</label>
                <textarea
                    id="review-body"
                    wire:model="body"
                    rows="4"
                    maxlength="{{ $maxLength }}"
                    x-on:input="length = $event.target.value.length"
                    placeholder="مثلاً بافت، بو، نتیجه‌ای که دیدید یا نحوهٔ استفاده"
                    class="w-full rounded-card border bg-card px-3 py-2 text-sm leading-7 text-ink-900 focus:outline-2 focus:outline-primary-700 {{ $errors->has('body') ? 'border-danger-600' : 'border-line-300' }}"
                    @error('body') aria-invalid="true" aria-describedby="review-body-error" @enderror
                ></textarea>
                <div class="flex items-start justify-between gap-3 text-xs text-ink-500">
                    @error('body')
                        <p id="review-body-error" class="flex items-center gap-1 text-sm text-danger-600"><x-heroicon-s-exclamation-circle class="size-4 shrink-0" />{{ $message }}</p>
                    @else
                        <p>نظر شما پس از بررسی نمایش داده می‌شود.</p>
                    @enderror
                    <p class="shrink-0" aria-live="polite"><span x-text="new Intl.NumberFormat('fa-IR').format(length)">۰</span> / {{ PersianDigits::toPersian($maxLength) }}</p>
                </div>
            </div>
            <button type="submit" wire:loading.attr="disabled" wire:target="submit" data-own-loading class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-card bg-primary-700 px-6 text-sm font-bold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 disabled:opacity-60 md:w-auto">
                <x-heroicon-s-arrow-path class="size-4 animate-spin" wire:loading wire:target="submit" />
                ثبت نظر
            </button>
        </form>
    @else
        <div class="flex flex-col gap-3 rounded-card border border-line-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-sm leading-7 text-ink-900">برای نوشتن نظر دربارهٔ این کالا وارد حساب خود شوید.</p>
            <button type="button" wire:click="signIn" class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-card border border-primary-700 px-5 text-sm font-bold text-primary-700 hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-primary-700">
                <x-heroicon-o-arrow-left-end-on-rectangle class="size-5" />
                ورود و نوشتن نظر
            </button>
        </div>
    @endif

    @if ($cards === [])
        <div class="flex flex-col items-center gap-2 py-6 text-center">
            <x-heroicon-o-chat-bubble-left-right class="size-10 text-ink-500" />
            <p class="font-medium text-ink-900">هنوز نظری برای این کالا ثبت نشده است.</p>
            <p class="text-sm text-ink-500">اولین نفری باشید که تجربه‌اش را می‌نویسد.</p>
        </div>
    @else
        <ul class="divide-y divide-line-200">
            @foreach ($cards as $card)
                <li wire:key="review-{{ $card->id }}" class="py-4 first:pt-0">
                    <article aria-label="نظر {{ $card->authorName }}">
                        <header class="flex items-start gap-3">
                            <span aria-hidden="true" class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-50 font-bold text-primary-700">{{ mb_substr($card->authorName, 0, 1) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <p class="font-bold text-ink-900">{{ $card->authorName }}</p>
                                    @if ($card->isBuyer)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-700">
                                            <x-heroicon-s-check-badge class="size-4" />
                                            خریدار این محصول
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-ink-500">{{ $card->date }}</p>
                            </div>
                        </header>

                        {{-- Long comments fold to five lines behind «مشاهده بیشتر» (owner, 2026-12-24). --}}
                        <x-catalog::clamped-text :text="$card->body" :lines="5" class="mt-3 leading-8 text-ink-900" />

                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            @if ($card->isOwn)
                                <span class="inline-flex items-center gap-1 text-sm text-ink-500">
                                    <x-heroicon-o-hand-thumb-up class="size-5" />
                                    {{ PersianDigits::toPersian($card->helpfulCount) }} نفر این نظر را مفید دانستند · نظر شما
                                </span>
                            @else
                                <button
                                    type="button"
                                    wire:click="toggleHelpful({{ $card->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="toggleHelpful({{ $card->id }})"
                                    aria-pressed="{{ $card->votedHelpful ? 'true' : 'false' }}"
                                    @class([
                                        'inline-flex min-h-11 items-center gap-1.5 rounded-full border px-4 text-sm focus-visible:outline-2 focus-visible:outline-primary-700 disabled:opacity-60',
                                        'border-primary-700 bg-primary-700 font-medium text-white hover:bg-primary-800' => $card->votedHelpful,
                                        'border-line-300 text-ink-900 hover:bg-surface-50' => ! $card->votedHelpful,
                                    ])
                                >
                                    @if ($card->votedHelpful)
                                        <x-heroicon-s-hand-thumb-up class="size-5" />
                                    @else
                                        <x-heroicon-o-hand-thumb-up class="size-5" />
                                    @endif
                                    این نظر برایم مفید بود
                                    @if ($card->helpfulCount > 0)
                                        <span>({{ PersianDigits::toPersian($card->helpfulCount) }})</span>
                                    @endif
                                </button>
                            @endif
                        </div>

                        @if ($card->reply !== null)
                            <div class="ms-6 mt-4 rounded-card border-s-4 border-primary-700 bg-primary-50 p-3 md:ms-12">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <x-heroicon-s-shield-check class="size-5 text-primary-700" />
                                    <p class="font-bold text-primary-700">پاسخ هوتانا</p>
                                    @if ($card->replyDate !== null && $card->replyDate !== '')
                                        <p class="text-xs text-ink-500">{{ $card->replyDate }}</p>
                                    @endif
                                </div>
                                <x-catalog::clamped-text :text="$card->reply" :lines="4" class="mt-2 text-sm leading-7 text-ink-900" />
                            </div>
                        @endif
                    </article>
                </li>
            @endforeach
        </ul>

        @if ($total > count($cards))
            <div class="text-center">
                <button type="button" wire:click="showMore" wire:loading.attr="disabled" wire:target="showMore" class="inline-flex min-h-11 items-center gap-2 rounded-card border border-line-300 px-5 text-sm font-medium text-ink-900 hover:bg-surface-50 focus-visible:outline-2 focus-visible:outline-primary-700 disabled:opacity-60">
                    <x-heroicon-s-arrow-path class="size-4 animate-spin" wire:loading wire:target="showMore" />
                    نمایش نظرهای بیشتر ({{ PersianDigits::toPersian($total - count($cards)) }})
                </button>
            </div>
        @endif
    @endif
</div>
