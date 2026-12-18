---
name: app-db-data-gatherer
description: Inspects the application codebase and database in read-only mode to extract routes, rendering/SEO signals, tracking events, catalog/pharmacy entities, and order/margin/repeat-purchase metrics one by one. Use whenever grounding marketing or SEO decisions in real app and database data.
---

# Application & Database Data Gatherer (Read-Only)

Gather ground-truth technical and business data from the codebase and database **one check at a time**.

## Analysis only: suggestions, no questions (owner, 2026-12-18)

This skill always runs in analysis mode (`../hutana-marketing-analysis/references/fix-a-suggestion.md` § 1), alone or
inside `hutana-marketing-pipeline`, and **that rule wins over every «ask» or «wait» below**: its only writes are its
run and its suggestions on «پیشنهادها»; it never changes the server, the site, the code, the database or a Google
account, and never asks the user anything (no permission, list to confirm, choice or missing source). It decides
from the data and says why in its run, and puts what it cannot read in `gaps` with what the user can do
(`../hutana-marketing-analysis/references/save-run.md` → «Sources the agent cannot read»). A suggestion it saves is applied only when the user gives its
`#id` to the fixing skill, which explains it and asks before applying.

## Rules
* **One-by-One Reporting:** Run and report each codebase and database check sequentially. When a file, schema or DB tool can't be read, mark it `Not available` with what the user can do and go on, without asking (`../hutana-marketing-analysis/references/save-run.md` → «Sources the agent cannot read»).
* **Safe Read-Only Queries Only:** Never run `INSERT`, `UPDATE`, `DELETE`, `DROP`, `ALTER`, `TRUNCATE`, or unapproved migrations. Enforce row limits (`LIMIT`), select only needed columns, and **never** expose passwords, API keys, tokens, or personal user PII (names, emails, phones, addresses, prescriptions/health records, payment details).
* **Deterministic Math:** Compute counts, totals, margins, and conversion rates via SQL/scripts rather than mental estimation.

## Sequential Check Checklist
1. **Codebase — Routes & URL Patterns:** Map public/marketing/catalog/category/product/content routes, slug rules, trailing-slash/redirect middleware, pagination, and query/filter/sort/search parameters.
2. **Codebase — Rendering & Indexability Signals:** Inspect SSR/SSG/CSR/hydration setup, `robots.txt`, meta robots/canonical tags, `X-Robots-Tag` headers, and auth/JS barriers on indexable pages.
3. **Codebase — Metadata, Headings, Links & Schema:** Check dynamic `<title>`, meta description, `<h1>`–`<h3>` structure, internal linking helpers/components, `hreflang`, and JSON-LD structured data (`Product`, `BreadcrumbList`, `FAQPage`, `Pharmacy` / `LocalBusiness`, `MedicalWebPage`).
4. **Codebase — Analytics & Conversion Instrumentation:** Inspect GTM/GA4/dataLayer/server-side event tracking and conversion/cart/checkout/lead event firing across key user journeys.
5. **Codebase — Performance & Facet Bottlenecks:** Flag N+1 queries, uncached heavy queries, unindexed filters, or large assets affecting page speed and Core Web Vitals.
6. **Database — Schema & Catalog/Content Inventory:** Inspect relevant tables/views (products, categories, brands, active ingredients/attributes, articles/guides) and count active/published vs. draft/inactive/out-of-stock items.
7. **Database — Tag Inventory:** From `catalog_list_tags` and `catalog_list_products` (or `tags` and `product_tag`, SELECT only): tags by type, products for sale per tag, featured tags, tags with fewer than 3 products for sale, tags without an intro or SEO title and description, and products for sale with no tag. Where tags show: `../hutana-tags/references/where-tags-show.md`.
8. **Database — SKU Readiness & Compliance Fields:** Count active SKUs missing `gtin`/barcode, brand, active ingredient, dosage/pack size, weight/dimensions, description, or images.
9. **Database — Pricing, Cost, Stock, Expiry & Margin:** Query unit price, cost/COGS, discounts, stock levels, near-expiry items, and gross/contribution margin by category/SKU (explicitly flag missing cost fields as assumptions).
10. **Database — Orders, Basket Size & Repeat Refill Cohorts:** Query completed orders, revenue, refunds/cancellations, average order value (AOV), items per order, repeat purchase rate, average days between reorders for consumables, and top/bottom performing products or landing paths. For CAC and RFM (`profit-unit-economics`): new customers per month (first paid order in the month) and returning ones, the quantiles of recency, order count and total paid, customers per RFM band, the spread of days between orders, and the share of orders with a coupon or store credit. Counts and sums only.

## Save the run on the server (every run)

Every run of this skill ends by saving it on the server, so its page in the admin's marketing panel
(«بازاریابی» → داده‌های سایت و پایگاه داده, `/admin/marketing/skills/app-db-data-gatherer`) shows the new data. Follow
`../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first (connected sources, Search Console snapshot ids, earlier runs).
2. After the checks above, `marketing_save_analysis` with `skill: app-db-data-gatherer`, `idempotency_key:
   app-db-data-gatherer-<UTC timestamp>`, `run_key` when a `hutana-marketing-pipeline` pass gave you one, the areas (technical, analytics, catalog, margin, conversion), every
   source read with its window and `captured_at`, every unavailable source in `gaps`, the findings by section (observed
   or assumption), and these datasets when the data exists: `headline` (stat: active products, in stock, out of stock, completed orders, AOV in toman), `routes` (table: route, path pattern, indexable, notes), `seo_signals` (table: page type, title, description, canonical, schema types), `tracking_events` (table: event, where fired, file), `catalog_inventory` (bar: category, active, out of stock), `sku_readiness` (bar: missing field, products), `tag_inventory` (table: tag, type, featured, products for sale, intro, SEO title, SEO description), `orders_by_month` (line: month, orders, revenue), `repeat_buyers` (stat: repeat rate as percent, average days between orders), `new_customers_by_month` (line: month, new customers, returning customers), `rfm_bands` (table: recency band, frequency band, monetary band, customers, revenue). Aggregates only; never a customer row.
3. Suggestions: no suggestions (it only gathers). When it makes them, `marketing_save_suggestions` with the `analysis_id` from step 2; they stay
   `proposed`.
4. Reply with the short summary, the `analysis_id` and the page `url`. If the server is not reachable, say so and keep
   the payload as JSON in the scratchpad; never claim it was saved.
