# GA4 event catalog for Hutana

The GA4 property is `G-QKEX48M80L` (stream «Hutana Web», `https://hutana.ir`), created 2026-12-10. Reporting
currency is **US Dollar, read as toman** (GA4 has no rial), time zone Türkiye or Tehran, Enhanced measurement on.

## Sent automatically (never suggest these)

Enhanced measurement: `page_view` (also on Livewire `wire:navigate` page changes, through browser history),
`session_start`, `first_visit`, `user_engagement`, `scroll`, `click` (outbound), `view_search_results` (reads `q` from
`/search?q=`), `file_download`, `form_start`/`form_submit` when form interactions are on.

## Recommended e-commerce events (use these names and parameters)

| Event | When on Hutana | Required parameters |
|---|---|---|
| `view_item_list` | a product list is shown (category, subcategory, brand, tag, collection, deals, search results, product rails) | `item_list_id`, `item_list_name`, `items` (the first page shown) |
| `select_item` | a product card in a list is clicked | `item_list_id`, `item_list_name`, `items` (one) |
| `view_item` | product page opens, and when another SKU is picked | `currency`, `value`, `items` (one) |
| `add_to_cart` | an add succeeds (not a refusal) | `currency`, `value`, `items` (one, with the added quantity) |
| `remove_from_cart` | a quantity is lowered, an item removed, or the cart emptied | `currency`, `value`, `items` |
| `view_cart` | cart page opens | `currency`, `value`, `items` |
| `add_to_wishlist` | a product is saved to the wishlist | `currency`, `value`, `items` (one) |
| `begin_checkout` | «بازبینی و پرداخت» opens with a cart | `currency`, `value`, `coupon`, `items` |
| `add_shipping_info` | the address step is completed | `currency`, `value`, `shipping_tier`, `items` |
| `add_payment_info` | «پرداخت» is pressed and the order is placed | `currency`, `value`, `payment_type`, `items` |
| `purchase` | the payment result page shows a **paid** order, once per order | `transaction_id` (order number), `currency`, `value` (order total), `tax: 0`, `shipping`, `coupon`, `items` |
| `refund` | not from the browser; only if a server-side Measurement Protocol is ever added | |

Other recommended events: `login` and `sign_up` (`method: 'sms'`), `search` (only for the instant search box, since
`view_search_results` covers the results page), `share` (`method`, `content_type`, `item_id`), `select_promotion` /
`view_promotion` (home banners and flash deals, `promotion_id`, `promotion_name`, `creative_slot`).

## Custom events (only when no recommended one fits)

| Event | When | Parameters |
|---|---|---|
| `stock_alert` | «خبرم کن» on an out-of-stock product | `items` (one) |
| `pharmacist_chat` | WhatsApp or Telegram chat opened from the product page or header | `method` (`whatsapp`, `telegram`), `item_id` when on a product |
| `filter_list` | a filter applied on a product list (tag «نیاز و ترکیب», brand, price, in stock, discount) | `item_list_id`, `filter_type`, `filter_value` (a tag or brand slug, never free text) |
| `app_install` | the install prompt is accepted | `method` (`banner`, `menu`, `footer`) |
| `apply_coupon` | a coupon is accepted at checkout | `coupon` |

A custom parameter shows in reports only after it is registered in GA4 (Admin → Custom definitions); say which ones
need it in the suggestion.

## Item shape (one builder for all events)

| Parameter | Hutana value |
|---|---|
| `item_id` | the SKU code (`ProductVariant::getSku()`), the same id as the Product schema `sku` |
| `item_name` | the product's Persian name |
| `item_brand` | the brand's Persian name |
| `item_category` | the primary category's Persian name |
| `item_category2` | the primary subcategory's Persian name |
| `item_variant` | the SKU title, only when the product has more than one SKU |
| `price` | `Toman::fromRial(currentPrice())`, the price paid now |
| `discount` | `Toman::fromRial(compareAtPrice() - currentPrice())` when struck through |
| `quantity` | the quantity in the event |
| `item_list_id`, `item_list_name`, `index` | in list events and when the item came from a list |

For `purchase`, items come from the order's lines (`OrderItem`: SKU, name, brand, variant title, unit price paid,
quantity), not from the live catalog, so later price changes don't rewrite the order.

## Rules

- Names: GA4's when one fits, else `snake_case`, ≤ 40 characters, no reserved prefixes (`google_`, `firebase_`, `ga_`).
- ≤ 25 parameters per event, values ≤ 100 characters, ≤ 200 items.
- `value` is the sum of `price × quantity` of the event's items (for `purchase`, the order total paid).
- No personal data anywhere: no name, mobile, email, address, customer id, prescription, or free text.
- Health products: send names and categories as they are on the site; never a diagnosis or a reason for buying.
- Key events: `purchase` always; `begin_checkout` if the user wants a micro-conversion. Marked by the user in GA4.
