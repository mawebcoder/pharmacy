# SEO rules as the code implements them (verified 2026-12-06)

Re-check the files named here before relying on a rule; the code wins.

## Title and description

- `app/Modules/Seo/resources/views/components/head.blade.php` renders `<title>{title} | هوتانا</title>` (the site
  name comes from settings). Stored `seo_title` values must **not** contain «هوتانا».
- Title fallbacks: product, category, subcategory and page use `seo_title ?? name/title`. Brand uses
  `seo_title ?? 'برند '.name_fa`. Collection uses `seo_title ?? name_fa` and `seo_description`, then `description`. Tag uses `seo_title ?? name_fa` and `seo_description`, then its intro `description` (columns added 2026-12-10).
- Description: `SeoText::description(...$candidates)` takes the first non-empty candidate, strips HTML, collapses
  whitespace and cuts at a word near **155** characters, adding «…».
  - Product: `seo_description`, then `short_description`, then `description` (`Catalog/Support/ProductSeo.php`).
  - Category and subcategory: `seo_description`, then `description`, then «خرید آنلاین {name} در هوتانا.»
  - Brand: `seo_description`, then `description`, then «خرید آنلاین محصولات …».
  - Page: `seo_description`, passed as the layout `description`.
  - If nothing is set: `SeoDefaults::DESCRIPTION`.

## Canonical and robots (`app/Modules/Seo/Support/SeoDefaults.php`)

- The canonical URL is the current URL without a query string, except that `?page=N` (N > 1) is kept. It's never
  stored per record, and the agent never sets it.
- `noindex, follow` when:
  - the route matches `NOINDEX_ROUTES` (`account*`, `cart*`, `checkout*`, `login`, `orders.*`, `payments.*`,
    `search*`, `dev.*`), or
  - the query string has any parameter other than `page`, `utm_*` or the `TRACKING_PARAMETERS` (so filters, sort and
    search text are `noindex` and canonical to the clean list), or
  - the page passes `SeoMeta(noindex: true)`:
    - category and subcategory: no product for sale (`scopeWithProductsForSale`);
    - brand and tag: no sellable product (`products()->sellable()`, `Product::scopeSellable`).
- Inactive records aren't `noindex`; they return 404.
- Paginated lists (`?page=N`) stay indexable with their own canonical.
- Slug changes are redirected automatically (`Listeners/RecordSlugRedirects`, `SeoRedirect`), also when the agent
  applies one. Change an address only when the old one is wrong (Persian, misleading or a duplicate): a 301 passes
  its signals on, but Google takes time to move to the new URL.

## robots.txt (`Seo/Http/Controllers/RobotsController.php`)

In production it disallows `RobotsController::CLOSED` (`/admin`, `/horizon`, `/telescope`, `/livewire`,
`/account`, `/cart`, `/checkout`, `/login`, `/pay/`, `/payment/`, `/track`, `/search/open/`) and links the sitemap.
Outside production it's `Disallow: /`. So audit tools run locally report every URL as blocked; run robots checks
with the production rules (`app()->isProduction()` faked in tests).

Note: `/track` is disallowed, although the spec lists it as a public utility page. Report it; don't change it.

## Sitemaps (`Seo/Queries/SitemapUrls.php`, `Catalog/Queries/SitemapAddresses.php`)

The sections are `pages`, `categories`, `brands`, `tags` and `collections`, plus paged product files of sellable
products. Tags only appear when they have a sellable product. They're cached for 1 hour (`seo:sitemap:*`).

## What the agent may and may not do with each URL type

| URL type | Agent |
|---|---|
| Product, category, subcategory, brand, collection, page | audit, and propose `seo_title`/`seo_description` |
| Tag `/t/{slug}` | audit and report only. A tag that duplicates a category or subcategory topic gets an `overlapping_taxonomy` issue for a human to decide (merge, drop, or write its intro and SEO fields). |
| `/products` with filters or sort, `/search`, `/deals` | read and report only; `noindex` and canonical are handled by code |
| `/contact`, `/faq`, `/pharmacist`, `/track`, home | read and report only; titles are hard-coded in the components |

## Content rules for proposals

- **Facts only:** use the record's own name, brand, category, short description, description, ingredients, usage
  and warnings. If the record doesn't give enough to write a specific title or description, propose nothing and
  report it.
- **Language:** natural Persian with ZWNJ (نیم‌فاصله) where standard (`مرطوب‌کننده`, `می‌شود`), Persian digits in
  running text, and Latin for units and actives (`SPF50`, `AHA`, `B5`, `ml` when the product name uses them).
- **Title:** up to 51 characters (Google sets no limit but truncates long titles; see `google-guidance.md`), main search phrase first, include the brand for products, no «هوتانا», no
  superlatives such as «بهترین», no ALL CAPS, no pipes (the layout adds one).
- **Description:** 70–155 characters, unique, says what the page offers. Calls to action are fine; invented promises
  (free delivery, fastest, guaranteed) are not unless store settings or pages state them.
- **Unique:** no two records of the same type share a title or description, pending proposals included.
- **No stuffing:** each keyword once; no lists of synonyms.

## YMYL (health, supplements, medical devices, mother and baby)

- Don't write treatment, cure or prevention claims (درمان، علاج، پیشگیری از بیماری، رفع قطعی، تضمینی), disease names
  used as an outcome («درمان اگزما»), or before/after promises.
- Use cosmetic and usage wording instead: «برای پوست خشک», «مناسب موهای رنگ‌شده», «برای مراقبت از پوست مستعد
  آکنه».
- If the record's own text contains medical claims, don't repeat them. Mention it in the proposal rationale; `seo_run_automated_seo_scan`
  reports it as `ymyl_claim_in_text`.
- Supplements, medicines, medical devices, baby formula and pregnancy products: set `ymyl_review`. Approval requires
  a reviewer note (a pharmacist sign-off).
- The health-claim word list (auto-flags `ymyl_review` and blocks the words in `after`): درمان، علاج، معجزه،
  تضمین، قطعی، صددرصد، ۱۰۰٪، بدون عارضه، FDA (unless it's in the record), plus disease names next to a verb of
  cure or prevention. Keep this list in one place (for example `SeoContentRules`), and test it.

## Core Web Vitals

No write tool changes anything that affects Core Web Vitals. In phase 1, `seo_audit_core_web_vitals_and_images`
reports image problems from `Media` records and rendered HTML (missing `alt_fa`, missing `width`/`height`, no WebP or
AVIF conversion, a lazy-loaded first image). In phase 3 it adds field data from CrUX and lab data from PageSpeed
Insights against LCP ≤ 2.5 s, INP ≤ 200 ms and CLS ≤ 0.1. Fixes are normal code changes made by a developer, not
agent proposals.
