# Where Hutana's events fire, and how to implement them

Built 2026-12-11 (proposals 1–17, approved): the GTM container snippet (`GOOGLE_TAG_MANAGER_ID`, GTM-MSTTDHZP) in
`resources/views/layouts/app.blade.php`; the browser bridge `resources/js/components/analytics.js` (the `analytics`
event → `dataLayer`); the Livewire trait `App\Modules\Shared\Livewire\Concerns\SendsAnalyticsEvents`; the item
builders `App\Modules\Catalog\Support\AnalyticsItems`, `CartSummaryData::analyticsItems()`,
`CheckoutQuoteData::analyticsParams()` and `App\Modules\Orders\Support\PurchaseAnalytics`; tests in
`tests/Feature/GoogleTagManagerEventsTest.php`. Live once `GOOGLE_TAG_MANAGER_ID` is set on production and the GTM tags
are published. Check with `grep -rn "sendAnalyticsEvent\|analytics'" app resources` before adding an event.

## Where each event fires

| Event | Fires from | Notes |
|---|---|---|
| base tag | `resources/views/layouts/app.blade.php` (storefront layout only; Filament has its own) | `<head>`, only when the measurement id is set |
| `view_item_list` | `app/Modules/Catalog/Livewire/ProductListing.php` (category, subcategory, brand, tag, collection, deals, search; `$categoryId`, `$brandId`, `$tagId`, `$collectionId`, `$query`), rails in `Catalog/resources/views/components/product-rail.blade.php` | on mount and on «بیشتر» (`$shown`); `item_list_id` like `category_12`, `tag_5`, `search` |
| `select_item` | `Catalog/resources/views/components/product-card.blade.php` | Alpine click on the card link, before `wire:navigate` |
| `filter_list` | `ProductListing` URL filters: `$tags` («نیاز و ترکیب»), `$brands`, `$minPrice`/`$maxPrice`, `$inStock`, `$discount`, `$flashDeal`, `$filters` | `updated*` hooks; send slugs, not free text |
| `view_item` | `Catalog/resources/views/livewire/⚡product-page.blade.php` (`mount`, `updatedVariantId`) | `selectedVariant` is the SKU |
| `add_to_cart` | `app/Modules/Cart/Livewire/CartState.php` `add()` after `AddToCart` succeeds | not in the `CartRefused` branch |
| `remove_from_cart` | `CartState::set()` when the quantity goes down, `CartState::clear()` | compare with `$this->state['items']` before the change |
| `view_cart` | `app/Modules/Cart/Livewire/CartPage.php` | on render of a non-empty cart, once per visit |
| `add_shipping_info` | `app/Modules/Checkout/Livewire/AddressStep.php` | when it moves on to `checkout` |
| `begin_checkout` | `app/Modules/Checkout/Livewire/CheckoutPage.php` `mount()` | only when not redirected away |
| `add_payment_info` | `CheckoutPage::pay()` after `PlaceOrder` succeeds | before the redirect to the gateway |
| `apply_coupon` | `CheckoutPage::applyCoupon()` after the coupon is accepted | |
| `purchase` | `app/Modules/Checkout/Livewire/PaymentResult.php` when `Order::getPaymentStatus()` is `PaymentStatus::Paid` | once per order: remember sent order ids in the session; items from `Order::items()` |
| `add_to_wishlist` | `app/Modules/Catalog/Livewire/WishlistToggle.php` `toggle()` when it adds | not on remove |
| `stock_alert` | `app/Modules/Catalog/Livewire/StockAlertToggle.php` `toggle()` when it subscribes | |
| `pharmacist_chat` | `resources/views/components/ui/pharmacist-chat.blade.php` (product page and header) | Alpine click on the chat link |
| `login` / `sign_up` | `app/Modules/Identity/Livewire/LoginPage.php` `verify()` (new customer → `sign_up`), `method: 'sms'` | never the mobile number |
| `share` | `Catalog/resources/views/components/share-button.blade.php` | |
| `app_install` | `resources/js/components/install-app.js` | when the prompt's choice is accepted |

## Through Google Tag Manager (owner, 2026-12-11)

Hutana loads GA4 through GTM, not a hard-coded gtag: the base tag step builds the GTM container snippet
(`GOOGLE_TAG_MANAGER_ID`, storefront only, never `/admin`) instead of `gtag/js`, and the JS listener pushes each event
to `window.dataLayer` in the GA4 shape (`dataLayer.push({ ecommerce: null })`, then
`dataLayer.push({ event, ecommerce: { currency, value, items, … } })`). The tags, triggers and variables that send
them to GA4 are built by the user in GTM, following `../../hutana-tag-manager/references/gtm-plan.md`. Where the steps
below say gtag, use the dataLayer push.

## Implementation pattern

Follow it so every event goes through one path and stays testable.

1. **Config.** `config/services.php` key `google_analytics` with `measurement_id` from
   `env('GOOGLE_ANALYTICS_MEASUREMENT_ID')` (production `.env`: `G-QKEX48M80L`), commented like the `recaptcha` block
   (owner, date, what it is, that amounts are toman labelled USD). Add the key to `.env.example` empty. Local and test
   environments leave it empty, so nothing is sent from them.
2. **Base tag.** In `layouts/app.blade.php`, when the id is set: the async `https://www.googletagmanager.com/gtag/js?id=…`
   script and the inline `gtag('js', new Date()); gtag('config', id)`. Google may not load from Iran; the site
   must work the same without it (every call goes through `window.gtag?.(…)`).
3. **One JS listener.** `resources/js/components/analytics.js`, imported in `resources/js/app.js`: listens for the
   `analytics` window event (`{ name, params }`) and calls `window.gtag?.('event', name, params)`. Alpine clicks
   (`select_item`, `pharmacist_chat`, `share`) dispatch the same event with `$dispatch('analytics', …)`.
4. **From Livewire.** `$this->dispatch('analytics', name: 'add_to_cart', params: [...])`; Livewire turns it into the
   browser event. Tests use `->assertDispatched('analytics', ...)`.
5. **On page load.** A Blade component (`<x-analytics-event name="view_item" :params="$params" />`) that renders an
   Alpine `x-init` dispatching `analytics` with `@js($params)`; it renders nothing when the id is not set. Tests
   `assertSee` the event name and item id.
6. **One item builder.** A class in `app/Modules/Shared/Support` (or the module that owns the data) that turns a
   `ProductVariant` (with product, brand, category) or an `OrderItem` into the item array of `event-catalog.md`, in
   toman via `Toman::fromRial()`. Every event uses it; eager-load what it reads to avoid N+1.
7. **Octane-safe.** No static state; the purchase "already sent" memory lives in the session, not a static array.
8. **Tests** (Pest, in the module's `Tests/Feature`): the event's name, items and value; no personal data in the
   payload; `purchase` once per paid order and never for unpaid or someone else's order; the tag and events absent when
   the id is empty and on `/admin`.
