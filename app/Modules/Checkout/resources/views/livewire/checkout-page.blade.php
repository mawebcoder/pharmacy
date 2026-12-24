{{-- Checkout step 2 «بازبینی و پرداخت» (roadmap B9.7): see App\Modules\Checkout\Livewire\CheckoutPage. --}}
@use('App\Modules\Shared\Support\PersianDigits')
@use('App\Modules\Shared\Support\Toman')
@use('App\Modules\Shipping\Support\DeliveryTime')

<div class="space-y-4">
    <x-checkout::stepper current="review" />
    <h1 class="text-xl font-bold text-ink-900 xl:text-2xl">بازبینی و پرداخت</h1>

    {{-- Messages sit on top and scroll into view when they appear (x-reveal-alert); one settled in the cart links back
         to it (owner, 2026-12-24). --}}
    @if ($notice)
        <div role="alert" x-reveal-alert class="flex flex-col gap-3 rounded-card border border-warning-500 bg-card p-4 md:flex-row md:items-center md:justify-between" data-test="checkout-notice">
            <p class="flex items-start gap-2 text-sm leading-7 text-ink-900">
                <x-heroicon-s-exclamation-triangle class="mt-1 size-5 shrink-0 text-warning-500" />
                {{ $notice }}
            </p>
            @if ($noticeNeedsCart)
                <x-checkout::cart-link />
            @endif
        </div>
    @elseif ($quote?->unavailableNames())
        <div role="alert" x-reveal-alert class="flex flex-col gap-3 rounded-card border border-danger-600 bg-card p-4 md:flex-row md:items-center md:justify-between">
            <div class="flex items-start gap-2 text-sm leading-7 text-ink-900">
                <x-heroicon-s-exclamation-triangle class="mt-1 size-5 shrink-0 text-danger-600" />
                <div>
                    <p class="font-bold text-danger-600">این کالاها دیگر قابل خرید نیستند:</p>
                    <ul class="list-disc ps-5">
                        @foreach ($quote->unavailableNames() as $name)
                            <li>{{ $name }}</li>
                        @endforeach
                    </ul>
                    <p class="mt-1">برای ادامه، آن‌ها را از سبد خرید حذف کنید.</p>
                </div>
            </div>
            <x-checkout::cart-link />
        </div>
    @endif

    @if (! $quote || $quote->cart->isEmpty())
        <x-identity::empty-state icon="shopping-bag" message="سبد خرید شما خالی است." :action-href="route('home')" />
    @else
        <div class="grid gap-4 xl:grid-cols-12 xl:items-start">
            <div class="space-y-4 xl:col-span-8">
                {{-- Address: the picked one, else the default. --}}
                <section class="rounded-card border border-line-200 bg-card p-4" aria-labelledby="checkout-address">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="checkout-address" class="flex items-center gap-2 font-bold text-ink-900">
                            <x-heroicon-s-map-pin class="size-5 text-primary-700" />
                            آدرس ارسال
                        </h2>
                        <a href="{{ route('checkout.address') }}" wire:navigate class="min-h-11 content-center text-sm text-primary-700 hover:underline">تغییر آدرس</a>
                    </div>
                    @if ($address = $quote->address)
                        <p class="mt-2 text-sm font-medium text-ink-900">{{ $address->title }}</p>
                        <p class="mt-1 text-sm leading-7 text-ink-900">{{ $address->text()->line() }}</p>
                        <p class="mt-1 text-sm text-ink-500">
                            گیرنده: {{ $address->receiverName }} · <span dir="ltr">{{ PersianDigits::toPersian($address->receiverMobile) }}</span> · کد پستی <span dir="ltr">{{ PersianDigits::toPersian($address->postalCode) }}</span>
                        </p>
                        @unless ($address->isDeliveryEnabled)
                            <p class="mt-2 text-sm text-danger-600">ارسال به این شهر فعلاً ممکن نیست؛ آدرس دیگری انتخاب کنید.</p>
                        @endunless
                    @endif
                </section>

                {{-- Shipping (S34, owner 2026-11-18): one price, the cheapest Tipax service for the packed cart. --}}
                <section class="rounded-card border border-line-200 bg-card p-4" aria-labelledby="checkout-shipping">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="checkout-shipping" class="flex items-center gap-2 font-bold text-ink-900">
                            <x-heroicon-s-truck class="size-5 text-primary-700" />
                            هزینه ارسال
                        </h2>
                        @if ($quote->shippingPrice === 0)
                            <span class="font-medium text-success-600">رایگان</span>
                        @else
                            <span class="text-ink-900">@toman($quote->shippingPrice)</span>
                        @endif
                    </div>
                    {{-- What the price is made of, always shown, however small (owner, 2026-12-22). --}}
                    @if ($quote->shippingPrice > 0 && $quote->shippingOption->breakdown)
                        <dl class="mt-2 space-y-1 text-xs leading-6 text-ink-500" data-test="shipping-breakdown">
                            @foreach ($quote->shippingOption->breakdown->lines() as $line)
                                <div class="flex items-center justify-between gap-3">
                                    <dt>{{ $line['label'] }}</dt>
                                    <dd class="shrink-0">@toman($line['amount'])</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                    {{-- The packing the price came from: local and dev only, never in production (owner, 2026-11-18). --}}
                    @unless (app()->isProduction())
                        <div class="mt-3 rounded-card border border-dashed border-line-200 p-3 text-xs leading-6 text-ink-500" data-test="shipping-packing">
                            <p class="font-medium text-ink-900">
                                بسته‌بندی (فقط در محیط توسعه): {{ PersianDigits::toPersian((string) count($quote->parcels)) }} بسته
                                · {{ $quote->shippingOption->title }}@if ($quote->shippingOption->deliveryDays) · حدود {{ PersianDigits::toPersian((string) $quote->shippingOption->deliveryDays) }} روز@endif
                                · @toman($quote->shippingOption->price)
                            </p>
                            @foreach ($quote->parcels as $parcel)
                                <div class="mt-2">
                                    <p class="text-ink-900">
                                        بسته {{ PersianDigits::toPersian((string) $loop->iteration) }}: {{ $parcel->box?->name ?? 'بدون کارتن' }}
                                        · {{ PersianDigits::toPersian(number_format($parcel->totalWeightG / 1000, 2)) }} کیلوگرم
                                        · {{ $parcel->content->label() }}
                                        @if ($parcel->isEstimate) · وزن پیش‌فرض @endif
                                    </p>
                                    <ul class="ps-4">
                                        @foreach ($parcel->items as $item)
                                            <li>{{ $item['title'] }} × {{ PersianDigits::toPersian((string) $item['quantity']) }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endunless
                    {{-- How long delivery takes (owner, 2026-12-22): Tehran and Karaj 2–3 working days, other cities 3–4. --}}
                    @if ($quote->address)
                        <p class="mt-2 flex items-start gap-1.5 text-sm leading-6 text-ink-900" data-test="delivery-time">
                            <x-heroicon-s-clock class="mt-0.5 size-4 shrink-0 text-primary-700" />
                            <span>زمان تحویل: {{ DeliveryTime::label($quote->address->cityId) }}</span>
                        </p>
                    @endif
                    {{-- Where to follow the parcel (owner, 2026-11-15); plain text, nothing on checkout leads away from paying. --}}
                    <p class="mt-2 flex items-start gap-1.5 text-xs leading-6 text-ink-500">
                        <x-heroicon-s-information-circle class="mt-0.5 size-4 shrink-0" />
                        <span>پس از ارسال، کد رهگیری مرسوله در «حساب کاربری › سفارش‌ها»، در جزئیات همین سفارش نمایش داده می‌شود.</span>
                    </p>
                </section>

                {{-- Items (collapsed on phones). --}}
                <section class="rounded-card border border-line-200 bg-card" x-data="{ open: window.matchMedia('(min-width: 768px)').matches }" aria-labelledby="checkout-items">
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="checkout-items-list" class="flex min-h-12 w-full items-center justify-between gap-2 px-4 text-start">
                        <h2 id="checkout-items" class="font-bold text-ink-900">کالاها ({{ PersianDigits::toPersian($quote->cart->itemCount) }})</h2>
                        <x-heroicon-s-chevron-down class="size-4 text-ink-500 transition" x-bind:class="open && 'rotate-180'" />
                    </button>
                    <ul id="checkout-items-list" x-show="open" x-cloak class="divide-y divide-line-200 border-t border-line-200">
                        @foreach ($quote->cart->lines as $line)
                            @php($variant = $line->variant)
                            <li wire:key="checkout-line-{{ $variant->variantId }}" @class(['flex items-center gap-3 p-3', 'opacity-60' => ! $line->isAvailable()])>
                                <span class="size-12 shrink-0 overflow-hidden rounded-md bg-media">
                                    <x-media::picture :media="$variant->image" slot-name="cart-thumb" alt="" class="size-full object-contain" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-1 text-sm text-ink-900">{{ $variant->productName }}</p>
                                    <p class="text-xs text-ink-500">
                                        {{ PersianDigits::toPersian($line->quantity) }} عدد
                                        @if ($variant->hasOtherVariants) · {{ $variant->variantTitle }} @endif
                                        @unless ($line->isAvailable()) · <span class="text-danger-600">{{ $variant->refusalMessage() }}</span> @endunless
                                    </p>
                                </div>
                                <span class="shrink-0 text-sm text-ink-900">@toman($line->lineTotal)</span>
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- The invoice (owner, 2026-12-19): digital by default, no paper in the parcel; a company or organisation can
                     ask for an official one, which staff print, stamp and send with the parcel. --}}
                <section class="rounded-card border border-line-200 bg-card p-4" aria-labelledby="checkout-invoice" data-test="checkout-invoice">
                    <h2 id="checkout-invoice" class="flex items-center gap-2 font-bold text-ink-900">
                        <x-heroicon-s-document-text class="size-5 text-primary-700" />
                        فاکتور خرید
                    </h2>
                    <div role="note" class="mt-3 flex items-start gap-3 rounded-card border border-primary-700/30 bg-primary-50 p-3 text-sm leading-7 text-ink-900">
                        <x-heroicon-s-information-circle class="mt-1 size-5 shrink-0 text-primary-700" />
                        <p>
                            <span class="font-bold text-primary-800">فاکتور شما دیجیتال است.</span>
                            برای کمک به حفظ محیط زیست، فاکتور کاغذی همراه بسته نمی‌فرستیم، مگر اینکه پایین‌تر «فاکتور رسمی» را انتخاب کنید. فاکتور همیشه در «حساب کاربری › سفارش‌ها» در دسترس است و هر وقت بخواهید می‌توانید آن را ببینید، ذخیره یا چاپ کنید.
                        </p>
                    </div>

                    <label for="checkout-official-invoice" class="mt-3 flex min-h-11 cursor-pointer items-start gap-3 rounded-card border border-line-200 p-3 hover:bg-surface-50 has-checked:border-primary-700 has-checked:bg-primary-50/50">
                        <input id="checkout-official-invoice" type="checkbox" wire:model.live="wantsOfficialInvoice" wire:loading.attr="disabled" wire:target="wantsOfficialInvoice" aria-controls="checkout-official-invoice-fields" class="mt-1 size-5 shrink-0 rounded border-line-300 text-primary-700 focus:ring-primary-700 disabled:opacity-60">
                        <span class="flex-1 text-sm leading-6">
                            <span class="flex items-center gap-2 font-medium text-ink-900">
                                فاکتور رسمی می‌خواهم
                                <x-heroicon-s-arrow-path class="size-4 animate-spin text-primary-700" wire:loading wire:target="wantsOfficialInvoice" aria-hidden="true" />
                                <span class="sr-only" wire:loading wire:target="wantsOfficialInvoice" role="status">در حال بارگذاری…</span>
                            </span>
                            <span class="block text-ink-500">برای شرکت‌ها، سازمان‌ها و داروخانه‌ها: فاکتور رسمی به نام شما چاپ و مهر می‌شود و همراه بسته ارسال می‌شود.</span>
                        </span>
                    </label>

                    @unless ($wantsOfficialInvoice)
                        <div class="mt-3 grid animate-pulse gap-3 motion-reduce:animate-none sm:grid-cols-2" wire:loading.grid wire:target="wantsOfficialInvoice" aria-hidden="true" data-test="official-invoice-loading">
                            <div class="h-[4.25rem] rounded-card bg-line-200/40 sm:col-span-2"></div>
                            @foreach (range(1, 3) as $placeholder)
                                <div class="h-[4.25rem] rounded-card bg-line-200/40"></div>
                            @endforeach
                        </div>
                    @endunless

                    @if ($wantsOfficialInvoice)
                        <div id="checkout-official-invoice-fields" class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach ([
                                'legal_name' => ['نام شرکت یا سازمان', 'text', 'organization', 'rtl', true],
                                'national_id' => ['شناسه ملی (۱۱ رقم)', 'text', 'off', 'ltr', true],
                                'economic_code' => ['کد اقتصادی (اختیاری)', 'text', 'off', 'ltr', false],
                                'phone' => ['شماره تماس (اختیاری)', 'tel', 'tel', 'ltr', false],
                            ] as $field => [$label, $type, $autocomplete, $dir, $isRequired])
                                <div @class(['sm:col-span-2' => $field === 'legal_name'])>
                                    <label for="official-invoice-{{ $field }}" class="block text-sm font-medium text-ink-900">
                                        {{ $label }}@if ($isRequired) <span class="text-danger-600" aria-hidden="true">*</span>@endif
                                    </label>
                                    <input id="official-invoice-{{ $field }}" type="{{ $type }}" wire:model="officialInvoice.{{ $field }}" dir="{{ $dir }}" autocomplete="{{ $autocomplete }}"
                                        @if ($field !== 'legal_name') inputmode="numeric" @endif
                                        @if ($isRequired) required aria-required="true" @endif
                                        @error('officialInvoice.'.$field) aria-invalid="true" aria-describedby="official-invoice-{{ $field }}-error" @enderror
                                        @class(['mt-1.5 h-11 w-full rounded-card border bg-card px-3 text-sm text-ink-900 focus:outline-2 focus:outline-primary-700', 'border-line-300' => ! $errors->has('officialInvoice.'.$field), 'border-danger-600' => $errors->has('officialInvoice.'.$field)])>
                                    @error('officialInvoice.'.$field)
                                        <p id="official-invoice-{{ $field }}-error" class="mt-1 text-sm text-danger-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach
                            <p class="text-xs leading-6 text-ink-500 sm:col-span-2">نشانی و کد پستی فاکتور همان آدرس ارسال بالاست.</p>
                        </div>
                    @endif
                </section>

                <section class="rounded-card border border-line-200 bg-card p-4">
                    <label for="checkout-note" class="block text-sm font-medium text-ink-900">یادداشت برای سفارش (اختیاری)</label>
                    <textarea id="checkout-note" wire:model="note" rows="2" maxlength="500" class="mt-1.5 w-full rounded-card border border-line-300 bg-card p-3 text-sm text-ink-900 focus:outline-2 focus:outline-primary-700"></textarea>
                </section>
            </div>

            <aside class="space-y-3 xl:sticky xl:top-[calc(var(--header-height,72px)+1rem)] xl:col-span-4" aria-label="خلاصه سفارش">
                {{-- Coupon: worked out on the fly; applying only logs it. --}}
                <div class="rounded-card border border-line-200 bg-card" x-data="{ open: @js($errors->has('couponInput')) }">
                    @if ($quote->coupon)
                        <div class="flex items-start gap-3 p-4">
                            <x-heroicon-s-check-circle class="mt-0.5 size-5 shrink-0 text-success-600" />
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="font-bold text-ink-900">کد <span dir="ltr">{{ $quote->coupon->code }}</span></p>
                                <p class="mt-0.5 text-success-600">{{ $quote->coupon->freeShipping ? 'ارسال رایگان' : Toman::format($quote->coupon->discount).' تخفیف' }}</p>
                            </div>
                            <button type="button" wire:click="removeCoupon" class="min-h-11 shrink-0 px-2 text-sm text-danger-600 hover:underline">حذف</button>
                        </div>
                    @else
                        @if ($quote->couponProblem)
                            <p role="status" class="flex items-start gap-2 p-4 pb-0 text-sm text-ink-900">
                                <x-heroicon-s-exclamation-triangle class="mt-0.5 size-5 shrink-0 text-warning-500" />
                                {{ $quote->couponProblem }}
                            </p>
                        @endif
                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="checkout-coupon" class="flex min-h-12 w-full items-center justify-between gap-2 px-4 text-sm text-ink-900 hover:bg-surface-50">
                            <span class="flex items-center gap-2"><x-heroicon-s-ticket class="size-5 text-primary-700" /> کد تخفیف دارید؟</span>
                            <x-heroicon-s-chevron-down class="size-4 text-ink-500 transition" x-bind:class="open && 'rotate-180'" />
                        </button>
                        {{-- The customer's own coupons (assigned in the admin, valid, unused): a tap fills the field below and
                             leaves applying to «اعمال» (owner, 2026-12-02). --}}
                        @if ($assignedCoupons !== [])
                            <div class="space-y-2 border-t border-line-200 p-4">
                                <p class="text-sm font-medium text-ink-900">کدهای تخفیف شما</p>
                                <ul class="space-y-2">
                                    @foreach ($assignedCoupons as $offer)
                                        <li wire:key="assigned-coupon-{{ $offer->code }}">
                                            <button
                                                type="button"
                                                x-on:click="open = true; $wire.couponInput = @js($offer->code); $nextTick(() => document.getElementById('checkout-coupon-code')?.focus())"
                                                class="flex w-full items-center gap-3 rounded-card border border-dashed border-primary-300 bg-primary-50 p-3 text-start hover:border-primary-700 focus-visible:outline-2 focus-visible:outline-primary-700"
                                                aria-label="گذاشتن کد {{ $offer->code }} در کادر کد تخفیف"
                                            >
                                                <x-cart::assigned-coupon :offer="$offer" />
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <form id="checkout-coupon" x-show="open" x-cloak wire:submit="applyCoupon" class="border-t border-line-200 p-4" novalidate>
                            <label for="checkout-coupon-code" class="sr-only">کد تخفیف</label>
                            <div class="flex gap-2">
                                <input id="checkout-coupon-code" type="text" wire:model="couponInput" dir="ltr" autocomplete="off" maxlength="32" placeholder="کد تخفیف"
                                    @error('couponInput') aria-invalid="true" aria-describedby="checkout-coupon-error" @enderror
                                    @class(['h-11 min-w-0 flex-1 rounded-card border bg-card px-3 text-center uppercase tracking-wider text-ink-900 placeholder:normal-case placeholder:tracking-normal focus:outline-2 focus:outline-primary-700', 'border-line-300' => ! $errors->has('couponInput'), 'border-danger-600' => $errors->has('couponInput')])>
                                <button type="submit" wire:loading.attr="disabled" wire:target="applyCoupon" class="h-11 shrink-0 rounded-card border border-primary-700 px-4 text-sm font-medium text-primary-700 hover:bg-primary-50 disabled:opacity-60">اعمال</button>
                            </div>
                            @error('couponInput')
                                <p id="checkout-coupon-error" class="mt-2 text-sm text-danger-600">{{ $message }}</p>
                            @enderror
                        </form>
                    @endif
                </div>

                <div class="space-y-3 rounded-card border border-line-200 bg-card p-4">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-500">قیمت کالاها</dt><dd class="text-ink-900">@toman($quote->cart->compareAtTotal)</dd></div>
                        @if ($quote->cart->savings() > 0)
                            <div class="flex justify-between"><dt class="text-ink-500">سود شما از خرید</dt><dd class="text-success-600">@toman($quote->cart->savings())</dd></div>
                        @endif
                        @if ($quote->discount() > 0)
                            <div class="flex justify-between"><dt class="text-ink-500">تخفیف کد <span dir="ltr">{{ $quote->coupon?->code }}</span></dt><dd class="text-success-600">@toman($quote->discount())</dd></div>
                        @endif
                        <div class="flex justify-between">
                            <dt class="text-ink-500">هزینه ارسال</dt>
                            @if ($quote->shippingPrice === 0)
                                <dd class="font-medium text-success-600">رایگان</dd>
                            @else
                                <dd class="text-ink-900">@toman($quote->shippingPrice)</dd>
                            @endif
                        </div>
                        <div class="flex justify-between border-t border-line-200 pt-2 text-base"><dt class="font-bold text-ink-900">مبلغ قابل پرداخت</dt><dd class="font-bold text-ink-900">@toman($quote->total())</dd></div>
                    </dl>


                    <div class="fixed inset-x-0 bottom-[calc(4rem+1px+env(safe-area-inset-bottom))] z-30 border-t border-line-200 bg-card p-3 md:static md:border-0 md:p-0">
                        {{-- One press only: disabled from the click until the gateway opens (payButton). Blocked by unavailable
                             items, a tap brings their message on top back into view instead (owner, 2026-12-24). --}}
                        <button
                            type="button"
                            x-data="payButton"
                            @if ($quote->unavailableNames() !== [])
                                x-on:click="$dispatch('reveal-alert')" aria-disabled="true" data-blocked
                            @else
                                x-on:click="pay()"
                            @endif
                            data-own-loading
                            @disabled(! $quote->address?->isDeliveryEnabled)
                            x-bind:disabled="paying || @js(! $quote->address?->isDeliveryEnabled)"
                            class="flex h-12 w-full items-center justify-center gap-2 rounded-card bg-primary-700 font-bold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-700 disabled:cursor-not-allowed disabled:bg-line-200 disabled:text-ink-500 data-blocked:cursor-not-allowed data-blocked:bg-line-200 data-blocked:text-ink-500 data-blocked:hover:bg-line-200"
                        >
                            <x-heroicon-s-arrow-path class="size-5 animate-spin" x-show="paying" x-cloak />
                            @if ($quote->unavailableNames() !== [])
                                ابتدا سبد خرید را اصلاح کنید
                            @else
                                پرداخت @toman($quote->total())
                            @endif
                        </button>
                    </div>
                </div>
            </aside>
        </div>
        {{-- Room for the phone's fixed «پرداخت» bar. --}}
        <div class="h-20 md:hidden" aria-hidden="true"></div>
    @endif
</div>
