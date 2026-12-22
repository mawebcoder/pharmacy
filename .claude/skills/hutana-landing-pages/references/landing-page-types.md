# Hutana's landing page types (checked in the code on 2026-12-10)

The code wins if it has moved on: query the graphify graph, then read the files named here and
`../../hutana-seo-mcp/references/seo-rules.md` (titles, descriptions, canonical and `noindex`).

## Page types

| Type | URL | Ranks for | What an admin can change | Built by | Indexable when |
|---|---|---|---|---|---|
| Category | `/categories/{slug}` | broad product-type queries («ضد آفتاب», «مکمل») | `seo_title`, `seo_description`, description, products' category | admin, `/admin` → دسته‌بندی‌ها | it has a product for sale |
| Subcategory | `/categories/{slug}/{sub}` | narrower type queries («ضد آفتاب رنگی», «شامپو بچه») | same as category | admin | it has a product for sale |
| Brand | `/brands/{slug}` | brand and brand + type queries («لافارر», «سریتا ضد آفتاب») | `seo_title` (default «برند …»), `seo_description`, description, Persian and English name | admin | it has a sellable product |
| Tag | `/t/{slug}` | concern and ingredient queries («کرم پوست چرب», «سرم نیاسینامید») | intro, `seo_title`, `seo_description`, `is_featured`; products via `hutana-tags` | `hutana-tags` (user's yes), then admin text | it has a sellable product |
| Collection | `/collections/{slug}` | cross-cutting intent: routine, season, occasion, gift, price band, audience | name, slug, description, `seo_title`, `seo_description`, members and order, `is_active`, schedule | admin, `/admin` → کالکشن‌ها (plan with `hutana-collections`) | it is active |
| Product | `/products/{slug}` | exact product, product + volume, product + «قیمت»/«خرید» | `seo_title`, `seo_description`, short description, description, alt text | admin | it is sellable |
| Static page | `/pages/{slug}` | informational guides that support a hub («راهنمای انتخاب ضد آفتاب»): type «مقاله / راهنما», listed at `/mag` («مجلهٔ سلامت»), with a hub and featured products set by the admin | title, body, `seo_title`, `seo_description` | admin, `/admin` → صفحات | always |
| Home, `/faq`, `/contact`, `/pharmacist`, `/deals` | fixed | brand and trust queries | hard-coded titles (developer) | developer | always |
| `/products?…`, `/search`, filtered listings | — | nothing | — | — | never: `noindex`, canonical to the clean list |

Consequences:
- **Filter combinations are not landing pages.** «ضد آفتاب سریتا» as `?brand[0]=…` on a category is `noindex`. To own a
  category + brand or category + concern query, use the brand page, a tag, a collection or a subcategory, or suggest a
  code change (indexable facet pages) as a developer item with its cost.
- **Concern and ingredient topics are tags**, never a new collection or page (see `../../hutana-tags/references/where-tags-show.md`).
- **Informational queries** («چطور ضد آفتاب انتخاب کنیم») belong on a static guide page that links to the commercial
  hub, not on the hub itself. Health guides need a pharmacist's review and must not make claims.
- **Product queries** go to the product page; never build a page for one product.

## Cheapest page type that fits (pick in this order)

1. Fix the existing owner page (text, links, products).
2. A tag (concern or ingredient, 3+ products for sale, not a repeat of a category or brand).
3. A collection (routine, season, occasion, gift, price band, audience; 6–24 products for sale).
4. A subcategory (a product type people search for with 6+ products for sale that now sit in a broader one).
5. A static guide page (informational intent that supports a commercial hub).
6. A code change (a new template, an indexable facet, schema): name the file and why the cheaper types don't fit.

## Scoring checklist for an existing landing page (0–2 each, total out of 20)

| # | Check | Source |
|---|---|---|
| 1 | Indexed, Google's canonical = ours, in the sitemap | `gsc_inspect_url`, `seo_audit_canonicals_and_indexability`, `seo_audit_sitemap` |
| 2 | Owns its main query (no other Hutana page ranks for it) | `seo_detect_query_cannibalization`, `seo_map_keywords_to_urls` |
| 3 | Title: main query first, 10–51 characters, unique | `seo_audit_onpage_and_links`, `seo_get_entity_snapshot` |
| 4 | Meta: 70–155 characters, specific, CTR at or above its position's norm | `seo_find_ctr_anomalies` |
| 5 | H1 matches the main query's intent | snapshot |
| 6 | Intro: factual, answers the intent in 2–4 sentences, no claims | snapshot |
| 7 | Products: 6+ for sale, the best-matching in stock first | `catalog_list_products` |
| 8 | Links in from hubs and related pages with descriptive anchors; links out to related tags, brands, guides | `seo_audit_onpage_and_links` |
| 9 | Schema (BreadcrumbList, ItemList or Product) without errors | `seo_audit_catalog_commerce_and_schema` |
| 10 | Speed and conversion: LCP image sized, filters, delivery and pharmacist trust blocks visible | `seo_audit_core_web_vitals_and_images`, the page's Blade view |

A page under 12 with impressions is an optimization priority; a page with high impressions and position 4–20 is first.

## Where each page renders (for developer items)

- Category and subcategory: `app/Modules/Catalog/resources/views/livewire/⚡category-page.blade.php`
- Brand: `⚡brand-page.blade.php`; tag: `⚡tag-page.blade.php`; collection: `⚡collection-page.blade.php`;
  product: `⚡product-page.blade.php`; deals: `⚡deals-page.blade.php` (all in the same folder)
- Static page: `app/Modules/Content/resources/views/livewire/⚡static-page.blade.php`; home: `⚡home-page.blade.php`
- Routes: `app/Modules/Catalog/Routes/web.php`, `app/Modules/Content/Routes/web.php`
- Listing query and filters: `app/Modules/Catalog/Queries/ProductListing.php`; canonical and `noindex`:
  `app/Modules/Seo/Support/SeoDefaults.php`
