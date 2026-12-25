{{-- «نظرات کاربران» on the product page (owner, 2026-12-24 and 2026-12-25): see App\Modules\Catalog\Livewire\ProductReviews. --}}
@use('App\Modules\Shared\Support\PersianDigits')

<section
    id="reviews"
    aria-labelledby="reviews-title"
    class="scroll-mt-[var(--header-height)] rounded-card border border-line-200 bg-card p-4 md:p-6"
    {{-- Coming back from sign-in to write a comment opens the form. --}}
    x-data
    x-init="if (location.hash === '#reviews') $wire.openAll()"
>
    <div class="mb-4 flex min-h-11 items-center justify-between gap-3">
        <div class="min-w-0">
            <h2 id="reviews-title" class="text-lg font-bold text-ink-900">نظرات کاربران</h2>
            {{-- The product's rating from the approved comments' stars (owner, 2026-12-26). --}}
            @if ($ratingCount > 0)
                <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-500">
                    <span class="text-base font-bold text-ink-900">{{ PersianDigits::toPersian(number_format($ratingAverage, 1, '٫', '')) }}</span>
                    <x-catalog::rating-stars :rating="$ratingAverage" class="size-4" />
                    <span>از {{ PersianDigits::toPersian($ratingCount) }} امتیاز، {{ PersianDigits::toPersian($total) }} نظر</span>
                </p>
            @elseif ($total > 0)
                <p class="mt-0.5 text-xs text-ink-500">{{ PersianDigits::toPersian($total) }} نظر</p>
            @endif
        </div>
        @if ($total > 0)
            <button type="button" wire:click="openAll" class="flex min-h-11 shrink-0 items-center gap-1 text-sm font-bold whitespace-nowrap text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-700">
                مشاهده {{ PersianDigits::toPersian($total) }} نظر
                <x-heroicon-s-chevron-left class="size-4" />
            </button>
        @endif
    </div>

    @if ($sliderCards === [])
        <div class="flex flex-col items-center gap-2 py-4 text-center">
            <x-heroicon-o-chat-bubble-left-right class="size-10 text-ink-500" />
            <p class="font-medium text-ink-900">هنوز نظری برای این کالا ثبت نشده است.</p>
            <p class="text-sm text-ink-500">اولین نفری باشید که تجربه‌اش را می‌نویسد.</p>
        </div>
    @else
        {{-- The 5 newest comments, folded to three lines; a tap on one, or «مشاهده همه» at the end, opens them all. --}}
        <div class="relative" wire:ignore x-data="slider({ slidesPerView: 'auto', spaceBetween: 12 })">
            <div x-ref="slider" class="swiper">
                <ul class="swiper-wrapper">
                    @foreach ($sliderCards as $card)
                        <li wire:key="slide-{{ $card->id }}" class="swiper-slide h-auto! w-[85%] sm:w-80">
                            <article aria-label="نظر {{ $card->authorName }}" class="flex h-full flex-col rounded-card border border-line-200 p-4">
                                <header class="flex items-start gap-3">
                                    <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-50 text-sm font-bold text-primary-700">{{ mb_substr($card->authorName, 0, 1) }}</span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                            <p class="truncate text-sm font-bold text-ink-900">{{ $card->authorName }}</p>
                                            @if ($card->isBuyer)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2 py-0.5 text-xs font-medium text-primary-700">
                                                    <x-heroicon-s-check-badge class="size-4" />
                                                    خریدار
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 flex flex-wrap items-center gap-x-2 text-xs text-ink-500">
                                            @if ($card->rating !== null)
                                                <x-catalog::rating-stars :rating="$card->rating" class="size-3.5" />
                                            @endif
                                            {{ $card->date }}
                                        </p>
                                    </div>
                                </header>

                                <button type="button" x-on:click="$wire.openAll()" class="mt-3 flex-1 text-start focus-visible:outline-2 focus-visible:outline-primary-700" aria-label="خواندن کامل نظر {{ $card->authorName }}">
                                    <span class="line-clamp-3 text-sm leading-7 text-ink-900">{{ $card->body }}</span>
                                </button>

                                <div class="mt-3 flex min-h-11 items-center justify-between gap-2">
                                    @if ($card->isOwn)
                                        <span class="inline-flex items-center gap-1 text-xs text-ink-500">
                                            <x-heroicon-o-hand-thumb-up class="size-5" />
                                            {{ PersianDigits::toPersian($card->helpfulCount) }} · نظر شما
                                        </span>
                                    @else
                                        <button
                                            type="button"
                                            x-data="{ voted: @js($card->votedHelpful), count: @js($card->helpfulCount), busy: false }"
                                            x-on:click="if (busy) return; busy = true; const result = await $wire.toggleHelpful({{ $card->id }}); busy = false; if (result) { voted = result.voted; count = result.count }"
                                            x-bind:aria-pressed="voted"
                                            x-bind:class="voted ? 'border-primary-700 bg-primary-700 text-white hover:bg-primary-800' : 'border-line-300 text-ink-900 hover:bg-surface-50'"
                                            x-bind:disabled="busy"
                                            aria-label="این نظر برایم مفید بود"
                                            @class([
                                                'inline-flex min-h-11 items-center gap-1.5 rounded-full border px-3 text-sm focus-visible:outline-2 focus-visible:outline-primary-700 disabled:opacity-60',
                                                'border-primary-700 bg-primary-700 text-white' => $card->votedHelpful,
                                                'border-line-300 text-ink-900' => ! $card->votedHelpful,
                                            ])
                                        >
                                            <x-heroicon-o-hand-thumb-up class="size-5" />
                                            <span x-text="new Intl.NumberFormat('fa-IR').format(count)">{{ PersianDigits::toPersian($card->helpfulCount) }}</span>
                                        </button>
                                    @endif
                                    @if ($card->reply !== null)
                                        <span class="inline-flex items-center gap-1 text-xs font-medium text-primary-700">
                                            <x-heroicon-s-shield-check class="size-4" />
                                            پاسخ هوتانا
                                        </span>
                                    @endif
                                </div>
                            </article>
                        </li>
                    @endforeach
                    <li class="swiper-slide h-auto! w-28">
                        <button type="button" x-on:click="$wire.openAll()" class="flex h-full w-full flex-col items-center justify-center gap-2 rounded-card text-sm font-bold text-ink-900 hover:text-primary-700 focus-visible:outline-2 focus-visible:outline-primary-700">
                            <span class="grid size-12 place-items-center rounded-full border border-ink-900">
                                <x-heroicon-o-arrow-left class="size-6" />
                            </span>
                            مشاهده همه
                        </button>
                    </li>
                </ul>
            </div>
            <x-content::slider-arrows previous="نظرهای قبلی" next="نظرهای بعدی" />
        </div>
    @endif

    {{-- Write a comment: the form opens in the modal; a guest signs in first. --}}
    <button
        type="button"
        @if ($signedIn) wire:click="openAll" @else wire:click="signIn" @endif
        class="mt-4 flex min-h-14 w-full items-center gap-3 border-t border-line-200 pt-4 text-start text-sm font-bold text-ink-900 hover:text-primary-700 focus-visible:outline-2 focus-visible:outline-primary-700"
    >
        <x-heroicon-o-chat-bubble-oval-left class="size-6 shrink-0 text-ink-500" />
        <span class="flex-1">نظر خود را دربارهٔ این کالا بنویسید</span>
        <x-heroicon-s-chevron-left class="size-5 shrink-0 text-ink-500" />
    </button>

    {{-- Every comment, 10 at a time, with the form on top. --}}
    <x-ts-modal wire="showAll" handle size="2xl" title="نظرات کاربران">
        <div class="space-y-6">
            {{-- Write a comment: signed-in customers only; it shows once an admin approves it. --}}
            @if ($sent)
                <div class="flex items-start gap-3 rounded-card border border-line-200 bg-primary-50 p-4" role="status">
                    <x-heroicon-o-check-circle class="size-6 shrink-0 text-primary-700" />
                    <div>
                        <p class="font-bold text-ink-900">{{ $thanksName }} عزیز، از اینکه تجربه‌تان را با ما در میان گذاشتید ممنونیم.</p>
                        <p class="mt-1 text-sm leading-7 text-ink-500">نظر شما به دیگران کمک می‌کند انتخاب بهتری داشته باشند. پس از یک بررسی کوتاه، در همین بخش نمایش داده می‌شود.</p>
                    </div>
                </div>
            @elseif ($hasPending)
                <div class="flex items-start gap-3 rounded-card border border-line-200 bg-surface-50 p-4" role="status">
                    <x-heroicon-o-clock class="size-6 shrink-0 text-ink-500" />
                    <p class="text-sm leading-7 text-ink-900">نظر قبلی شما دربارهٔ این کالا در انتظار تأیید است؛ پس از بررسی آن می‌توانید نظر دیگری بنویسید.</p>
                </div>
            @elseif ($signedIn)
                <form wire:submit="submit" class="space-y-3 rounded-card border border-line-200 p-4" novalidate x-data="{ length: 0 }">
                    {{-- Stars, required (owner, 2026-12-26): radio buttons drawn as stars; hovering previews a choice. --}}
                    <fieldset class="space-y-1.5" x-data="{ hovered: 0 }" @error('rating') aria-invalid="true" aria-describedby="review-rating-error" @enderror>
                        <legend class="text-sm font-medium text-ink-900">امتیاز شما به این کالا</legend>
                        <div class="flex flex-wrap items-center gap-3">
                            <div class="flex" x-on:mouseleave="hovered = 0">
                                @foreach ([1 => 'خیلی بد', 2 => 'بد', 3 => 'معمولی', 4 => 'خوب', 5 => 'عالی'] as $stars => $starLabel)
                                    <label class="grid size-11 cursor-pointer place-items-center rounded-full has-focus-visible:outline-2 has-focus-visible:outline-primary-700" x-on:mouseenter="hovered = {{ $stars }}">
                                        <input type="radio" name="rating" value="{{ $stars }}" wire:model.live="rating" class="sr-only">
                                        <span class="sr-only">{{ PersianDigits::toPersian($stars) }} ستاره، {{ $starLabel }}</span>
                                        <x-heroicon-s-star class="size-8 transition-colors" aria-hidden="true" x-bind:class="(hovered || $wire.rating) >= {{ $stars }} ? 'text-warning-500' : 'text-line-300'" />
                                    </label>
                                @endforeach
                            </div>
                            <p class="text-sm text-ink-500" aria-live="polite" x-text="['', 'خیلی بد', 'بد', 'معمولی', 'خوب', 'عالی'][hovered || $wire.rating]"></p>
                        </div>
                        @error('rating')
                            <p id="review-rating-error" class="flex items-center gap-1 text-sm text-danger-600"><x-heroicon-s-exclamation-circle class="size-4 shrink-0" />{{ $message }}</p>
                        @enderror
                    </fieldset>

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
                                        <p class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-ink-500">
                                            @if ($card->rating !== null)
                                                <x-catalog::rating-stars :rating="$card->rating" class="size-4" />
                                            @endif
                                            {{ $card->date }}
                                        </p>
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
    </x-ts-modal>
</section>
