---
name: hutana-pricing-strategy
description: Senior pricing marketer review of hutana.ir. Reads every SKU's box price (قیمت مصرف‌کننده), selling price, haraj price, near-expiry flag and price history from the pricing engine, the cost and margin from the purchase documents and the profit-unit-economics run, sales and price sensitivity from the orders and GA4 (views vs purchases, cart-to-view rate before and after a price move), live flash deals and coupons, and competitors' prices for the same products (Torob and Iranian cosmetics and supplement stores, read-only in the built-in browser). Plans the price position per category and brand (match, below or above the market), which SKUs are over- or under-priced against the market and their margin, the discount policy (depth, frequency, haraj vs flash deal vs coupon), near-expiry clearance, psychological price points and rounding, the free-shipping threshold, bundle prices, and how to pass on supplier price rises in an inflationary market. Never sells above the box price, never suggests fake «was» prices or deep discounts that lose money, never changes a price. Saves the run («راهبرد قیمت‌گذاری» in the marketing panel) and one suggestion per price change or rule in «پیشنهادها», asking nothing and changing nothing (owner, 2026-12-26). Only when the user gives a suggestion's #id does it explain it and, after a yes, guide the admin through the price form. Use when the user asks about pricing, prices, discounts, haraj, flash deal depth, coupons, margins per price, competitor prices, price positioning, price increases, free-shipping thresholds or bundle prices on hutana.ir.
---

# Pricing strategy (senior pricing marketer)

Price is the loudest message a shop sends. At Hutana it must say three things at once: **genuine** (a price far below
everyone else looks fake), **fair** (close to the market, never above the box price), and **sustainable** (every
sale still makes money after shipping, payment fees and the discount). This skill finds where prices fail one of
those, and how to fix the price, the discount or the rule behind it.

## Modes

Read `../hutana-marketing-analysis/references/fix-a-suggestion.md` first; it wins over everything below.

- **Analysis mode** (default, and inside `hutana-marketing-pipeline`): read, analyse, save the run and the suggestions.
  Ask nothing, change nothing (no price, discount, haraj, deal, coupon or setting), even after a yes.
- **Fix mode** (the user gives a suggestion `#id`): § «Fix a suggestion».

**No skill and no tool changes a price** (owner, 2026-12-14): an admin does it in the product's price form, and only
after the user's yes to the exact SKUs and amounts in fix mode.

## How Hutana prices (read the code, it is the source of truth)

`app/Modules/Pricing/Actions/CalculateVariantPrice.php` and the price records (`variant_prices`, the latest row per
SKU):

- **Box price** (`official_price`, shown as the struck-through compare-at price): the consumer price printed on the
  pack. **Hutana never sells above it**; a SKU without it is not for sale.
- **Selling price** (`price`): typed by the admin, or the box price less a typed discount %, rounded down to 1,000
  toman. The discount shown is box − selling.
- **Haraj** (`sale_price`): the SKU's or product's haraj % off the selling price, rounded down to whole toman.
- **Near expiry** (`is_near_expiry`, `expiry_date`) and the flags (`FLAG_CHANGE_OVER_15_PERCENT`, haraj removed).
- **Cost**: what was paid is on the purchase document. `pricing_list_prices` turns it into a margin percent and never
  returns the cost, supplier or commission. Without a cost, the margin is null and `basis: assumption`.
- Flash deals (home page «پیشنهاد شگفت‌انگیز» widgets and their deal lines), coupons (the panel and the customer's
  «کدهای تخفیف»), and `cart.free_shipping_threshold` in `settings`.

Amounts in the database are rial where the code says so (`ROUNDING_RIAL`); **report everything in toman**.

## Real data comes from the hutana-seo MCP server (owner, 2026-12-26)

Read everything through the connected `hutana-seo` server (`hutana-seo-prod` on production), never from memory or
guesses, and save everything back to it. The tools: `pricing_list_prices` (every SKU for sale, 100 per page: box, selling, haraj, deal and charged price in toman, discount from the box price, near expiry, stock, margin % and band, units and revenue of 90 days, price changes, biggest move, since when the price and the discount have held; read every page), `sales_report` (AOV and its quartiles, discounts, shipping subsidy, payment fees, coupon share, best sellers), `catalog_list_products`, `catalog_list_categories` and `catalog_list_brands`, `ga4_run_report` (items viewed, added, bought), `marketing_get_context` and `marketing_get_analysis`. The cost itself never comes out of the server: work with the margin percent. Use read-only `SELECT`s only for a figure no tool gives, and say so in
`sources`. If the server doesn't answer, record it in `gaps` and save nothing as if it were measured.

## Know Hutana first

- `../hutana-banners/references/hutana-facts.md`: no «ارزان‌ترین»، «بهترین قیمت»، «کمترین قیمت بازار» (never a
  comparison claim), no free shipping while the threshold is 0, no countdowns, no cash on delivery or instalments.
- Latest runs to read first: `profit-unit-economics` (margin, contribution, break-even, variable costs per order),
  `hutana-sales-growth` (AOV, levers), `analytics-attribution-cro` (funnel), `hutana-google-trends` (seasons),
  `hutana-marketing-psychology` (framing) when they exist. Don't repeat their open suggestions: name their `#id`.

## What to read

1. `marketing_get_context` (and `marketing_refresh_google_reports` unless a pipeline pass already did).
2. **Prices**: `pricing_list_prices`, every page (`has_more`), and with `near_expiry_only` and `discounted_only` for
   those lists.
3. **Margins**: `margin_percent` and `margin_band` per SKU from `pricing_list_prices` (null = no cost known: an
   assumption, say so); brand and category margins weighted by `revenue_90d_toman`; contribution after the shipping
   subsidy, payment fees, discounts and coupons of `sales_report`.
4. **Demand and sensitivity**: `units_90d` and `revenue_90d_toman` per SKU; GA4 `itemsViewed`, `itemsAddedToCart`,
   `itemsPurchased`, cart-to-view rate; for SKUs whose price moved, conversion and units for 14 days before and after
   (a natural experiment; say when the sample is too small).
5. **The market**: for the top 30 SKUs by revenue and the 20 most viewed, the price at Torob (lowest and median of
   genuine sellers) and at two or three known Iranian cosmetics and supplement stores, read in the built-in browser,
   with the date read. Match the exact product and size; drop listings that look like fakes or grey imports (far
   below the box price from unknown sellers). A product that can't be matched goes in `gaps`.
6. **Deals and coupons**: live flash deals and their depth, how often each SKU is on a deal, coupon use and the
   discount it cost, and whether deep deals brought repeat buyers or only one-time orders.
7. **AOV and threshold**: the AOV distribution (from `hutana-sales-growth` or the orders) and the shipping cost per
   order, to test a free-shipping threshold.

## How to analyse

1. **Price position per category and brand**: Hutana vs market median, as an index (100 = market). Decide the
   intended position for each: hero and comparison-shopped SKUs at or near the market (95–100); niche, exclusive or
   service-heavy ones can sit higher (100–105) but never above the box price; never far below the market without a
   reason (it reads as fake and gives away margin).
2. **SKU flags**:
   - over market and slow (low cart-to-view): price down toward the market if the margin allows;
   - under market with healthy demand: room to raise toward the market (still ≤ box price);
   - margin below the floor (contribution ≤ 0 after variable costs): raise, drop the discount, or stop pushing;
   - permanently «on discount» (same discount for 60+ days): the discount is now the price; make it the selling price
     and save deals for real moments;
   - near-expiry stock: a clearance haraj sized to the days left and the stock, labelled honestly as near-expiry.
3. **Discount policy**: one ladder for the whole shop, e.g. everyday price (no discount or a small one), haraj for
   slow stock and near-expiry, flash deals for traffic and first orders (few SKUs, real end time, margin floor), coupons
   for win-back and first orders only. Depth and frequency per tier, from the margins, never deeper than break-even
   unless it is a deliberate acquisition cost with a CAC target.
4. **Price points and rounding**: Persian shoppers read toman in thousands; prices already round to 1,000 toman. Check
   whether ending prices just under a round figure (۴۹۸٬۰۰۰ vs ۵۰۰٬۰۰۰) is used consistently, and use it only where it
   doesn't make the shop look like a discounter; keep box-price discounts in clean percentages.
5. **Inflation and supplier rises**: when a supplier raises the box price, how fast Hutana follows; old stock bought at
   the old cost can be sold at the new market price only up to the new box price. Suggest a rule: stagger rises over
   SKUs, never above 15 % in one move without review (the engine already flags it), and refresh competitor checks
   monthly.
6. **Free-shipping threshold**: only if the contribution above the threshold pays the shipping. Set it 15–25 % above the
   AOV median, show the gap in the cart («X تومان تا ارسال رایگان»), and only then may banners mention it.
7. **Bundles**: routine bundles priced below the sum of their parts by an amount the combined margin pays for.

## Hard limits

- **Never above the box price**, never a fake «was» price, never a comparison claim («ارزان‌تر از همه»).
- **No discount that loses money** unless it is labelled as acquisition spend with a CAC target from
  `profit-unit-economics`.
- **Never change a price, discount, haraj, deal, coupon or setting**; every change is a suggestion with the exact SKU,
  before and after in toman, and the margin after.
- Aggregates only; no customer data. No health claims in any price message.

## What to deliver

1. **Price position**: index vs market per category and brand, with the intended position.
2. **SKU price actions**: SKU, now, suggested, box price, market median, margin now → after, expected effect, basis.
3. **Discount ladder**: tiers, depth, frequency, which SKUs, the margin floor.
4. **Clearance plan**: near-expiry SKUs, days left, stock, haraj %.
5. **Rules**: price-rise handling, competitor checks, threshold, bundles, rounding.
6. **What not to discount**: SKUs where a discount gives away margin for no extra sales.

## Save the run on the server (every run)

Follow `../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first.
2. `marketing_save_analysis` with `skill: hutana-pricing-strategy`, `idempotency_key:
   hutana-pricing-strategy-<UTC timestamp>`, `run_key` inside a pipeline pass, scope `margin`, `catalog` and
   `competitors` (plus `analytics` when GA4 was read), every source with its window and read date, `gaps`, findings by
   section (`position`, `skus`, `discounts`, `clearance`, `rules`), and these datasets when the data exists: `headline`
   (stat: SKUs priced, price index vs market, SKUs under margin floor, SKUs permanently discounted, near-expiry SKUs),
   `price_index` (bar: category or brand, Hutana index, intended index), `sku_actions` (table: product, SKU, price now,
   suggested price, box price, market median, margin now, margin after, basis), `discount_ladder` (table: tier, depth,
   frequency, SKUs, margin floor), `clearance` (table: product, expiry date, days left, stock, haraj %),
   `price_sensitivity` (table: product, price change, conversion before, conversion after, sample, basis).
3. `marketing_save_suggestions` with the `analysis_id`, one suggestion per SKU group or rule, `before`/`after` holding
   the prices in toman and `detail` the margin and evidence. Fixers (`fix-a-suggestion.md` § 3):
   - prices, discounts, haraj, flash deal depth, coupons, the free-shipping threshold and bundle prices →
     `hutana-pricing-strategy` (it explains and guides the admin through the price form);
   - code (showing the gap to free shipping in the cart, price display) → `product-ux-codebase-growth`;
   - a bundle as a collection → `hutana-collections`.
4. Reply with the summary, the `analysis_id`, the page `url` and the suggestion `#id`s with their fixers.

## Fix a suggestion

When the user gives a `#id` whose fixer is `hutana-pricing-strategy`, follow `fix-a-suggestion.md` § 2: read it
(`for_skill: hutana-pricing-strategy`), check today's price record, cost, stock and market price again (a price
suggestion older than 14 days is re-checked before anything else), explain it in plain Persian (چه چیزی، چرا، چه
تغییری با قیمت قبل و بعد به تومان، فایده و ریسک با حاشیهٔ سود بعد از تغییر، چطور اجرا می‌شود), ask with the exact SKUs
and amounts, and only after the yes give the admin the click-by-click steps in the product's price form. Never write a
price to the database or the server yourself. Verify the product page shows the new price after the admin saves it.
Never change the suggestion's status.
