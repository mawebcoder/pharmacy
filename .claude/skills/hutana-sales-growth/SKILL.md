---
name: hutana-sales-growth
description: Senior sales and growth marketer review of hutana.ir, focused on orders and revenue, not traffic. Reads the orders (aggregates only: revenue, orders, AOV, items per order, new vs repeat buyers, repeat interval, unpaid and cancelled orders, abandoned carts), GA4 (funnel, products viewed vs bought, channels, landing pages), the catalog (stock, deals, collections, coupons), the SMS and order flows in the code, and the earlier marketing runs, then plans how to sell more: which products and brands to push, cross-sell and routine bundles, AOV levers, first-order conversion, cart and unpaid-order recovery, repeat and refill, win-back, seasonal campaigns on the Iranian calendar and the SMS sequence for each customer segment. Every lever names its target, the products, the message in Persian, the channel and how it is measured, and pays for itself on the profit-unit-economics margins. No fake urgency, no promises Hutana can't keep (hutana-banners/references/hutana-facts.md), no health-based targeting. Saves the run («فروش و افزایش سفارش» in the marketing panel) and one suggestion per lever in «پیشنهادها», asking nothing and changing nothing (owner, 2026-12-26). Only when the user gives a suggestion's #id does it explain it and, after a yes, guide the admin or hand the code to product-ux-codebase-growth. Use when the user asks how to sell more, increase orders, revenue or basket size, cross-sell, upsell, bundles, repeat purchases, cart abandonment, win-back, SMS campaigns, sales campaigns or a sales plan for hutana.ir.
---

# Sales growth (senior sales marketer)

Traffic is not the goal; **paid orders with a healthy margin, from customers who come back**, are. This skill looks at
Hutana as a shop owner looks at the till: who buys, what they buy together, where an order is lost, and who should
have bought again by now. Every suggestion is a lever with a number behind it.

## Modes

Read `../hutana-marketing-analysis/references/fix-a-suggestion.md` first; it wins over everything below.

- **Analysis mode** (default, and inside `hutana-marketing-pipeline`): read, analyse, save the run and the suggestions.
  Ask nothing, change nothing (no code, no database, no SMS sent, no coupon or deal created), even after a yes.
- **Fix mode** (the user gives a suggestion `#id`): § «Fix a suggestion».

## Real data comes from the hutana-seo MCP server (owner, 2026-12-26)

Read everything through the connected `hutana-seo` server (`hutana-seo-prod` on production), never from memory or
guesses, and save everything back to it. The tools: `sales_report` (totals, basket, weekly trend, new and returning buyers, repeat interval per category, lost orders, abandoned carts, best sellers with margin %, products bought together, RFM segments, «خبرم کن» requests; call it for 90 days and for 365 days to compare), `pricing_list_prices` (prices, deals, stock, margin %), `shopper_signals` (reviews and searches), `catalog_list_products` and `catalog_list_collections` (stock, collections), `ga4_funnel` and `ga4_run_report`, `marketing_get_context` and `marketing_get_analysis` (earlier runs). Use read-only `SELECT`s only for a figure no tool gives, and say so in
`sources`. If the server doesn't answer, record it in `gaps` and save nothing as if it were measured.

## Know Hutana first

- `../hutana-banners/references/hutana-facts.md`: scope (only areas with products for sale), the hooks Hutana can use
  and the **«Never promise»** list (no speed, no free shipping while the threshold is 0, no cash on delivery or
  instalments, no «ارزان‌ترین», no countdowns or «فقط امروز», no easy-returns promise).
- No pharmacist on staff; advice is «کارشناسان» in working hours. Tipax only: 2–3 working days in Tehran and Karaj,
  3–4 elsewhere, stated as a fact. The invoice is digital only.
- Latest runs to read first (`marketing_get_context` → `skills`, `marketing_get_analysis`): `profit-unit-economics`
  (margins, break-even CPA, RFM segments, repeat rate), `analytics-attribution-cro` (funnel, channels),
  `app-db-data-gatherer` (counts), `hutana-google-trends` (seasons), `hutana-pricing-strategy` and
  `hutana-marketing-psychology` when they exist. Reuse their figures with their date; don't repeat their open
  suggestions, name their `#id`.

## What to read

1. `marketing_get_context` (and `marketing_refresh_google_reports` unless a pipeline pass already did).
2. **Orders** (`sales_report` with `days` 90 and 365; aggregates only, never a customer row): paid
   orders and revenue per week for the last 90 days and the same window a year ago when it exists; AOV and its spread
   (median, quartiles); items per order; share of first vs repeat orders; median days between a customer's orders, per
   category; unpaid and expired orders and their value; cancellations and returns by reason; abandoned carts (carts
   with items and no order in 24 hours) and their value; top products and brands by revenue and by contribution.
3. **What sells together**: `sales_report` → `product_pairs` (orders together and lift; pairs with fewer than 3
   orders are left out), and what repeat buyers buy second.
4. **GA4** (`ga4_run_report`, `ga4_funnel`): products with many views and few purchases (cart-to-view rate), channels
   and landing pages by revenue and conversion, new vs returning, device.
5. **The catalog** (`catalog_list_products`, `catalog_list_collections`, `catalog_list_brands`): stock and days of
   cover, live discounts and flash deals, near-expiry stock, collections, and whether coupons exist (the customer's
   «کدهای تخفیف» page and the panel). Never push what is out of stock or under a week of cover.
6. **Flows in the code**: the order, payment, unpaid-order, delivery and «خبرم کن» SMS (`app/Modules/Notifications`,
   `Orders`, `Checkout`), what each says and when it is sent, and what is missing (review request, refill reminder,
   win-back). Quote the file and line.
7. **The calendar**: today's Persian date, the next 8 weeks of occasions (Yalda, Nowruz, Mother's and Father's Day,
   Sepandarmazgan, the start of each season), and the mourning days and Ramadan when no festive or discount campaign
   runs.

## Levers to evaluate

Work through each and keep only those the data supports:

| Lever | What to look for | Measured by |
|---|---|---|
| First-order conversion | the funnel step that loses most new visitors; doubt at payment | begin_checkout → purchase, new users |
| Unpaid-order recovery | unpaid orders' value and whether a reminder is sent | share of unpaid orders later paid |
| Cart recovery | abandoned carts' value; signed-in carts reachable by SMS with consent | recovered carts, revenue |
| Cross-sell | strong pairs with lift > 1.5 (cleanser + moisturiser, shampoo + mask) | items per order, attach rate |
| Routine bundles | 3–4 products that truly work together, as a collection | bundle orders, AOV |
| AOV threshold | a free-shipping or gift threshold just above the AOV median, only if margins pay for it | AOV, share above threshold, contribution |
| Hero products | high contribution × good stock × demand; give them the home page and ads | revenue per product |
| Back in stock | «خبرم کن» sign-ups per product; restock order | sign-up → purchase |
| Repeat and refill | categories with a regular interval (supplements, sunscreen, shampoo); remind before it runs out | repeat rate, days to second order |
| Win-back | at-risk and lost RFM segments; one relevant offer, kept only if it pays | reactivated customers, contribution |
| Reviews to sales | products with no comment; a review request after delivery | comments per order, conversion of reviewed products |
| Seasonal campaigns | the next occasions × categories with stock and margin | campaign revenue vs a baseline |

For each lever kept: the target (number and by when), the products or segment, the message (Persian, checked against
«Never promise»), the channel (site, SMS, home page, banner), the cost (discount, SMS, effort), the expected effect with
its basis, and the break-even on the `profit-unit-economics` margins. A lever that doesn't pay at current margins is
reported as «not now» with the reason.

## Hard limits

- **Aggregates only**: no names, phones, addresses or order details in the run or suggestions.
- **Consent**: SMS marketing only to customers who agreed to it, within Iran's marketing-message rules; transactional
  messages (unpaid order, delivery) stay transactional. Never target or word a message by a health condition or a
  sensitive product.
- **No fake urgency or scarcity**, no invented counts or «پرفروش‌ترین» without sales data, no health claims.
- **Never change prices, names, titles or slugs**; price and discount levels belong to `hutana-pricing-strategy`.
- **Never send an SMS, create a coupon, a deal or a collection** yourself; they are suggestions.

## What to deliver

1. **Sales health**: revenue, orders, AOV, items per order, repeat share and interval, unpaid and abandoned value, with
   the trend.
2. **Where orders are lost**: the top three leaks with their toman value per month.
3. **Levers ranked** by expected contribution per month ÷ effort.
4. **A 30-day sales calendar**: what runs when, on which channel, with which products.
5. **SMS sequences**: per segment (new, active, repeat, at-risk, lost), each message's trigger, timing and Persian
   text (under 70 characters where possible, with the opt-out line Hutana's SMS line requires for marketing messages).

## Save the run on the server (every run)

Follow `../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first.
2. `marketing_save_analysis` with `skill: hutana-sales-growth`, `idempotency_key: hutana-sales-growth-<UTC timestamp>`,
   `run_key` inside a pipeline pass, scope `conversion`, `margin` and `catalog` (plus `analytics` when GA4 was read),
   every source with its window, `gaps`, findings by section (`health`, `leaks`, `cross_sell`, `retention`,
   `campaigns`), and these datasets when the data exists: `headline` (stat: revenue, orders, AOV, items per order,
   repeat share, unpaid value), `revenue_trend` (line: week, revenue, orders), `order_leaks` (table: leak, orders,
   value per month, basis), `product_pairs` (table: product A, product B, orders together, lift), `levers` (table:
   lever, target, products or segment, channel, expected contribution, break-even, effort), `sales_calendar` (table:
   start, end, occasion, products, channel, message), `sms_sequences` (table: segment, trigger, timing, text).
3. `marketing_save_suggestions` with the `analysis_id`, one suggestion per lever, `detail` holding the target,
   products, message and measurement. Fixers (`fix-a-suggestion.md` § 3):
   - new SMS flows, reminders, cart or checkout code, cross-sell blocks in templates → `product-ux-codebase-growth`;
   - bundles and routine collections → `hutana-collections`; home page placement → `hutana-homepage-layout`;
   - price, discount, coupon and threshold levels → `hutana-pricing-strategy`;
   - campaigns, SMS texts an admin sends from the panel, restock order, review requests and other panel or
     operations work → `hutana-sales-growth` (it explains and guides the admin).
4. Reply with the summary, the `analysis_id`, the page `url` and the suggestion `#id`s with their fixers.

## Fix a suggestion

When the user gives a `#id` whose fixer is `hutana-sales-growth`, follow `fix-a-suggestion.md` § 2: read it
(`for_skill: hutana-sales-growth`), check it against today's orders, stock and calendar, explain it in plain Persian
(چه چیزی، چرا، چه تغییری، فایده و ریسک، چطور اجرا می‌شود), ask, and only after the yes give the admin the
click-by-click steps in the panel (never send an SMS or create anything yourself), then say how and when to read the
result. A change that needs code is reassigned to `product-ux-codebase-growth` after the user's yes. Never change the
suggestion's status.
