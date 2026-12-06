# Google Search guidance (read 2026-12-06)

What Google's own documentation says, rule by rule, with what Hutana does today and what the SEO tools check.
Sources are Google Search Central pages (developers.google.com/search/docs/...) unless marked. Re-read them when a
core update or a documentation change is announced (Search Status Dashboard, Search Central blog).

**No rule set guarantees first-page rankings.** Google ranks relevance first; page experience and markup help most
when many pages are equally relevant. The tools make sure nothing on Hutana works against it and that every page
says clearly what it is. Rankings also depend on things outside the code: links from other sites, brand searches,
prices, stock, reviews and the competition (phase 3 measures them).

## Context (late 2026)

- Core updates: November 2026 (10–24 Nov); December 2026 announced on 24 Nov, focused on longer, complex questions
  and personalised results (Search Status Dashboard, reported by Search Engine Journal).
- FAQ rich results stopped appearing in Google Search on **7 May 2026** for every site. Google still reads FAQPage
  markup to understand a page. Hutana's `/faq` keeps its FAQPage JSON-LD (it matches the visible questions); don't
  add FAQPage elsewhere expecting a rich result.
- Retired earlier: HowTo rich results (2023); in 2025 Google dropped Course Info, Claim Review, Estimated Salary,
  Learning Video, Special Announcement and Vehicle Listing, plus Practice Problems (Search Central blog, June and
  November 2025). None of these apply to Hutana.
- AI Overviews / AI Mode: no special markup, `llms.txt`, chunking or rewriting is needed. A page must be indexed and
  snippet-eligible. Google asks for original, accurate, well-structured content, good page experience and no mass
  production of pages for query variations (appearance/ai-features).

## Titles (appearance/title-link)

| Rule | Hutana today | Check (code) |
|---|---|---|
| Every page has a descriptive, concise `<title>`; no vague "Home". | Layout: `{title} | هوتانا`; home uses its headline. | `missing_title`, `title_vague` |
| No length limit, but long titles are truncated; keep them concise. | Editorial limit 51 + suffix (about 60). | `title_length` (MEDIUM) |
| Unique per page; avoid boilerplate that varies by one word. | Many pages fall back to the bare name. | `duplicate_title`, `title_boilerplate` |
| No keyword stuffing (repeated words or phrases). | — | `title_repetition` (a word 3 or more times) |
| Brand once, at the start or end, with a separator. | « | هوتانا» added by the layout. | stage refuses «هوتانا» in `seo_title` |
| The main title is the most prominent text, ideally the first visible `<h1>`, and they agree. | H1 = name; titles may differ. | `h1_count` (exactly one), `title_h1_mismatch` (no shared main word) |
| Same language and script as the page (Persian, not transliterated). | Persian. | `title_script` (Latin-only title on a Persian page) |
| No outdated years. | — | `title_year` (a year other than the current Jalali/Gregorian one) |

## Meta descriptions (appearance/snippet)

- Unique per page, specific, summarise the whole page, put the most important information first; no keyword lists;
  not a bare product name. Programmatic descriptions are fine if human-readable, varied and built from page data.
- Google often writes its own snippet from the page and the query; the description is used when it describes the
  page better.
- Checks: `missing_description`, `duplicate_description`, `description_length` (under 70 or over 155, where
  `SeoText` cuts), `description_keyword_list` (four or more comma or «،» separated fragments of one to two words).
- Hutana already sends `max-image-preview:large` on indexable pages; don't add `nosnippet` or `max-snippet`.

## Canonical, duplicates, pagination, facets

- Canonical: absolute URL, in `<head>`, self-referencing on the canonical page, one method only, consistent with
  internal links and the sitemap. Don't use `noindex` or robots.txt to pick a canonical (crawling-indexing/consolidate-duplicate-urls).
  Hutana: `SeoDefaults::canonical()` (absolute, self, keeps `?page=N`). Check `canonical_not_self`, `canonical_relative`,
  `canonical_to_noindex`, `sitemap_not_canonical`.
- Pagination: a unique URL per page, linked with `<a href>`, each page canonical to itself, never to page 1, no
  fragments; `rel=next/prev` is not used by Google (specialty/ecommerce/pagination-and-incremental-page-loading).
  Hutana does this; infinite scroll must keep crawlable `?page=N` links. Check `pagination_link_missing`.
- Facets, filters, sort: `noindex` or block crawling; canonical to the less-filtered page; if crawlable, return
  **404 for empty or nonsensical combinations** (crawling-managing-faceted-navigation). Hutana: any parameter except
  `page` and tracking makes the page `noindex, follow` with a canonical to the clean list. Empty filter results
  answer 200 (acceptable while `noindex`; report `facet_empty_200` as CONTINUOUS).
- `noindex` pages must stay crawlable or Google never sees the tag (crawling-indexing/robots-meta-tag). Hutana's
  robots.txt disallows `/cart`, `/checkout`, `/account`, `/login`, `/search/open/`, `/track`…; those URLs can still
  appear URL-only if linked from elsewhere. Report `noindex_blocked_by_robots` as MEDIUM, for a human decision.
- Ecommerce URLs: readable words, `key=value` parameters, no session or tracking IDs in internal links, one case,
  no fragments for distinct content (specialty/ecommerce/designing-a-url-structure). Check `internal_link_tracking`
  (`utm_`, `ref=`, session IDs in internal links), `persian_slug` (Persian slugs are valid UTF-8 URLs; report only
  for consistency, never change).

## Sitemaps and robots (crawling-indexing/sitemaps/build-sitemap)

- Up to 50,000 URLs or 50 MB per file; UTF-8; absolute canonical URLs only; `lastmod` only when accurate (Google
  ignores `priority` and `changefreq`); `Sitemap:` line in robots.txt. Hutana: `SitemapUrls`, product files, robots
  links the index. Checks: `sitemap_non_200`, `sitemap_noindex`, `sitemap_not_canonical`, `sitemap_file_too_large`,
  `sitemap_lastmod_future`.

## Structured data

- Product, merchant listing (appearance/structured-data/merchant-listing): required `name`, `image`, `offers` with
  `price` (> 0) and `priceCurrency` (ISO 4217). Recommended: `brand`, `sku`, `gtin*`, `description`, `availability`,
  `itemCondition`, `shippingDetails` (rate, destination country, handling and transit days), `hasMerchantReturnPolicy`
  (or once on the Organization), `priceValidUntil` (never in the past), `aggregateRating`/`review` only from real,
  visible reviews.
  Hutana (`Catalog/Support/ProductSeo.php`): name, image, sku, gtin13, brand, Offer with IRR price, availability,
  NewCondition, seller. **Missing:** `shippingDetails` and a return policy (product or `OnlineStore`). These
  are code changes for a developer (phase 2 list), not agent proposals. Checks: `product_schema_required`,
  `product_schema_recommended`.
- Variants (structured-data/product-variants): `ProductGroup` with `hasVariant`, `variesBy`, `productGroupID`; one
  canonical for the group when variants share a page. Hutana marks one Product per page; report
  `variants_without_group` as MEDIUM when a product has more than one active variant.
- Organization / OnlineStore on the home page (structured-data/organization): name, url, logo (raster, at least
  112×112), sameAs, contactPoint, address with country, telephone, email, `hasMerchantReturnPolicy`,
  `hasShippingService`. Hutana has OnlineStore with name, logo `/icon-512.png`, address, sameAs, contactPoint.
  **Missing:** return and shipping policies. Check `organization_schema`.
- WebSite on the home page (appearance/site-names): `name` consistent with the home `<title>` and `og:site_name`,
  optional `alternateName` (for example «Hutana», `hutana.ir`). Check `site_name_consistency`.
- BreadcrumbList: at least two items, `item` on all but the last. Hutana: categories, brands, products, static pages.
  Check `breadcrumb_schema`.
- Markup must describe visible content; never mark up hidden or absent reviews or prices.

## Content quality, E-E-A-T, YMYL (fundamentals/creating-helpful-content, essentials/spam-policies)

- People-first: original, accurate, complete, better than other results; titles and headings without exaggeration;
  no target word count; changing dates or text only to look fresh doesn't help.
- Trust matters most; YMYL (health) needs strong E-E-A-T and agreement with expert consensus. Show who wrote or
  reviewed health content. Hutana has `/pharmacist` (responsible pharmacist with structured data). Gap: product and
  category pages don't say they were reviewed by the pharmacist (phase 2 suggestion; never invent a reviewer).
- Spam policies the agent must never trigger: scaled content abuse (mass-generated near-identical text: hence at most
  20 records per call, facts from the record only, and the uniqueness checks), keyword stuffing, hidden text,
  doorway pages (no near-duplicate pages per query), thin copied manufacturer text (report `description_shared`
  when several products share the same description).
- Checks: `thin_listing` (category, subcategory or brand page without a description), `product_text_missing`
  (no short description or description), `description_shared`, `ymyl_claim_in_text`.

## Links and site structure (crawling-indexing/links-crawlable, specialty/ecommerce/site-structure)

- Navigation with `<a href>`; every indexable page linked from at least one other page; categories and best sellers
  linked from the home page; descriptive, concise anchors; no «اینجا کلیک کنید», «بیشتر», «ادامه مطلب» alone; no
  empty anchors; images used as links need `alt`.
- Checks: `orphan_page` (an indexable URL in the sitemap no page links to; sampled from the home page and category
  pages), `anchor_generic`, `anchor_empty`.

## Images (appearance/google-images)

- `<img src>` (CSS backgrounds aren't indexed), descriptive `alt` without stuffing, descriptive file names,
  `srcset`/`<picture>` with an `<img>` fallback, WebP/AVIF supported, images near related text, image in Product markup.
- Checks: `image_alt_missing`, `image_alt_stuffed` (a word 3 or more times), `image_no_dimensions` (no
  `width`/`height`, a CLS risk), `lcp_image_lazy` (the first large image has `loading="lazy"`).

## Page experience (appearance/page-experience, appearance/core-web-vitals)

- Core Web Vitals "good": LCP ≤ 2.5 s, INP ≤ 200 ms, CLS ≤ 0.1. HTTPS, mobile-friendly, no intrusive interstitials,
  no distracting ads, main content easy to find. Relevance still wins; page experience helps among equals.
- Phase 1 reports only HTML hints (above). Phase 3 measures CrUX field data and PageSpeed lab data.

## Checks from the SEO engineering report (2026-12-06)

Read-only findings; each is a code, data or owner decision, never an automatic fix.

| Code | Fix | What it checks |
|---|---|---|
| `facet_link_crawlable` | code | A crawlable `<a href>` to a filter or sort URL (`sort`, `min`, `max`, `brand`, `f`, `stock`, `off`, `deal`); filters should stay `wire:click` buttons or carry `rel=nofollow`. Pagination links are fine. |
| `soft_404_risk` | decision | How many listing pages answer 200 with nothing for sale (they are `noindex`). |
| `http_caching_missing` | code | HTML without `Last-Modified`/`ETag`, or no 304 on a conditional request. Livewire pages carry a CSRF token: design before building. |
| `slow_render` | code | Server render time over 1000 ms, measured in the app (`render_ms` is in every page summary). |
| `offer_price_mismatch`, `offer_availability_mismatch` | code | The Offer's price (as `Toman::format`) and stock label must appear on the page. An `AggregateOffer` is read through its shown offer. |
| `product_group_missing` | code | Several variants marked up as an `AggregateOffer` instead of `ProductGroup` + `hasVariant` + `variesBy`. |
| `rating_without_reviews` | code | `aggregateRating` or `review` in Product markup while the site shows no product reviews. |
| `nap_inconsistent` | code | Store name, phone, email and address differ between the OnlineStore JSON-LD, `/contact` and the footer. |
| `trust_page_unpublished` | admin | Unpublished trust pages among about, terms, privacy, returns, shipping, payment-methods, licenses. |
| `arabic_characters` | admin | Arabic ي or ك in names, SEO text or descriptions. |
| `name_en_missing` | admin | Products without an English name (mixed-script searches). |

Not checkable from inside the app, so report them as advice only:
- **Load and crawl rate:** under real overload the server should answer `503` or `429` (briefly, with
  `Retry-After`) so Googlebot slows down; `Crawl-delay` in robots.txt is ignored by Google, and long 5xx/429 periods
  drop URLs from the index. This is server configuration (Nginx, Octane), a developer and owner decision.
- **Health articles (when built):** each needs a named author, a named expert reviewer (pharmacist or doctor) from
  `/pharmacist`, a visible updated date, sources, and `Article` JSON-LD matching what's shown. Informational intent
  («نیاسینامید چیست») belongs there, not on product or category pages.
