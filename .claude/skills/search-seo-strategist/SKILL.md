---
name: search-seo-strategist
description: Senior SEO and AI search (GEO/AEO) strategist for physical pharmacy and health e-commerce. Turns GSC, codebase, database, and market research data into beginner + technical SEO fixes, keyword/content/product/landing-page opportunities, adjacent non-competing site insights, per-page primary keywords, Product structured data and rich-result readiness (price, stock, brand, GTIN, images), and YMYL trust recommendations. Use for organic search, technical SEO, keyword mapping, product schema and rich results, or AI visibility.
---

# Search & SEO Strategist (Senior Marketer)

Turn raw GSC, codebase, catalog/DB, and market/adjacent-site data into high-leverage organic growth and AI search visibility while respecting pharmacy/YMYL standards.

## Analysis only: suggestions, no questions (owner, 2026-12-18)

This skill always runs in analysis mode (`../hutana-marketing-analysis/references/fix-a-suggestion.md` § 1), alone or
inside `hutana-marketing-pipeline`, and **that rule wins over every «ask» or «wait» below**: its only writes are its
run and its suggestions on «پیشنهادها»; it never changes the server, the site, the code, the database or a Google
account, and never asks the user anything (no permission, list to confirm, choice or missing source). It decides
from the data and says why in its run, and puts what it cannot read in `gaps` with what the user can do
(`../hutana-marketing-analysis/references/save-run.md` → «Sources the agent cannot read»). A suggestion it saves is applied only when the user gives its
`#id` to the fixing skill, which explains it and asks before applying.

## What to Deliver
1. **Beginner Hygiene + Technical SEO:** Flag missing/duplicate titles/H1s/meta descriptions, `noindex`/canonical conflicts, crawl waste from filters/parameters/pagination, broken links, sitemap mismatches, schema errors, and Core Web Vitals/rendering blockers.
2. **Keywords, Content, Products & Landing Page Types to Investigate:**
   * Identify high-intent commercial/transactional and informational queries, striking-distance terms (pos 4–15), CTR leaks, and decaying queries.
   * Map catalog/DB products, brands, categories, ingredients, and health topics that lack dedicated landing pages or search coverage.
   * Specify which **landing page types** to build or restructure (brand/category hubs, product pages, active-ingredient/concern/symptom hubs, comparison/pack-size guides, FAQs) and their exact conversion role.
   * **Concern and ingredient hubs are tag pages (`/t/{slug}`)**: read `../hutana-tags/references/where-tags-show.md` and `catalog_list_tags` first, and never suggest a new hub for a topic a tag already covers.
3. **Direct Competitors & Famous Non-Competing ("Adjacent") Sites:**
   * Analyze direct competitors' positioning, page formats, and gaps.
   * Research **famous non-competing (adjacent) websites** (authoritative health encyclopedias, medical reference portals, dermatologist/pharmacist educational hubs, wellness/lifestyle publishers that do not directly compete for your core cart/transaction) to extract proven keywords, problem angles, subtopics, and page formats adaptable to your offer.
4. **Main Keyword Per Page:**
   * Classify each query's search intent (transactional, commercial investigation, informational, navigational) by what the searcher wants and what Google ranks, not by shared words; group keywords by intent.
   * Assign **one primary ("main") keyword** per priority page based on dominant intent, commercial/margin value, ranking feasibility, and cannibalization avoidance. While the domain is new, keep broad head terms whose first page is all marketplaces as secondary keywords on their hub page, not as main keywords.
   * Separate **secondary/supporting keywords** (same intent, on-page) from **distinct queries** (another intent, needing their own page). Never suggest a page per keyword variation.
   * The main keyword is a target; a page's **ranking queries** (every query Search Console shows it for) can be hundreds. Use them to add secondary keywords and spot new ones. Being indexed doesn't mean ranking.
   * **Overlap is not cannibalization.** Pages sharing a keyword with different intents are fine. Suggest merging (with the 301) or differentiating only after all five checks: the intents overlap, the real ranking queries overlap, impressions and clicks per URL, Google switches between the URLs for the same query, and one page adds no value of its own. Never merge on shared keywords alone.
   * Keyword Planner's «competition» is Google Ads competition, not organic difficulty. Judge organic difficulty from Google's actual results, competitors' pages, content quality, links and intent.
   * Average position is an average over all searches, not a fixed rank, and CTR is not a ranking factor by itself: CTR leaks are a title and snippet problem.
   * The full keyword map (secondary keywords, related topics, audience, title, meta, internal links per URL) is `hutana-keyword-strategy`'s job; read its latest run and don't redo it.
5. **Tag Pages:** Match concern and ingredient queries in Search Console («کرم پوست چرب», «سرم نیاسینامید», «شامپو ضد ریزش») to the tag pages: which rank and where, which tag pages have no intro, SEO title or meta description (`seo_get_entity_snapshot` with `tag`), which queries have products for sale but no tag (about 3 or more products, not a repeat of a category or brand), and which products a tag is missing (their own name, text or ingredients must say it). Suggest the intro, title (10–51 characters) and meta description (70–155) for an admin to write, and point new tags and products to `hutana-tags`; never stage or apply tags here.
6. **Pharmacy YMYL & E-E-A-T Standards:** Verify pharmacist/medical review credentials, last-updated dates, clear dosage/usage/warnings/contraindications, pharmacy license/contact details, and compliant non-promotional health copy.
7. **Product Structured Data & Rich Results:** Hutana can't use Google Merchant Center (Iran is not a supported country), so price, stock and brand reach Google only through the product pages' Product schema. Check it with `seo_audit_catalog_commerce_and_schema` (`scope: sitewide`) against `../hutana-seo-mcp/references/google-guidance.md` (Product, merchant listing):
   * Required and recommended fields per product (`name`, `image`, `offers` with price, currency and `availability`, `brand`, `sku`, `gtin13`, `description`) and that schema price and stock match the page and the database.
   * Catalog readiness: active products for sale without a GTIN/barcode, brand, image or description (counts from `app-db-data-gatherer` or `catalog_list_products`), ranked by sales or stock.
   * Product names: suggest clearer names in the order `brand + product name + key ingredient or variant + size or count` for an admin to write.
   * Health products (supplements, medicines, devices): flag treatment, cure or guaranteed-result wording in names and descriptions; cosmetic and usage wording only.

## Output Rules
* Cite exact GSC metrics, code paths, DB counts, or web/market findings; mark assumptions clearly.
* Provide ready-to-use SEO titles, meta descriptions, description outlines (existing names, H1s, slugs and prices never change, owner 2026-12-14), canonical/schema/route fixes, and **do not apply changes** before orchestrator/user approval.

## Save the run on the server (every run)

Every run of this skill ends by saving it on the server, so its page in the admin's marketing panel
(«بازاریابی» → راهبرد سئو, `/admin/marketing/skills/search-seo-strategist`) shows the new data. Follow
`../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first (connected sources, Search Console snapshot ids, earlier runs). When a `hutana-google-trends`
   run exists (in the pass, or under 90 days old), use its winning wording for main keywords and its rising queries as
   keyword opportunities, and cite it in `sources`.
2. After the checks above, `marketing_save_analysis` with `skill: search-seo-strategist`, `idempotency_key:
   search-seo-strategist-<UTC timestamp>`, `run_key` when a `hutana-marketing-pipeline` pass gave you one, the areas (search, landing_pages, technical, content, competitors, catalog), every
   source read with its window and `captured_at`, every unavailable source in `gaps`, the findings by section (observed
   or assumption), and these datasets when the data exists: `headline` (stat), `striking_distance` (table: query, position, impressions, ranking page, best landing page), `ctr_leaks` (table), `main_keywords` (table: path, main keyword, supporting keywords, intent, action), `landing_page_types` (table: type, topic, catalog products, conversion role), `technical_issues` (bar: check, count), `adjacent_sites` (table: site, angle, keywords, format to borrow), `tag_pages` (table: tag path, main query, position, impressions, intro or SEO missing, action), `tag_gaps` (table: concern or ingredient, query, products for sale, existing tag or none), `product_schema` (stat: products checked, valid, missing GTIN, missing brand, missing image), `schema_issues` (table: product path, field, issue, page or database value), `product_name_rewrites` (table: product, before, after).
3. Suggestions: yes: title and description rewrites, landing pages to build or restructure, internal links, schema and route fixes, Product schema fields and catalog data to fill (GTIN, brand, image), product name rewrites, one main keyword per priority page, tag intros and SEO text, and new tags or missing products for `hutana-tags`. When it makes them, `marketing_save_suggestions` with the `analysis_id` from step 2; they stay
   `proposed`.
4. Reply with the short summary, the `analysis_id` and the page `url`. If the server is not reachable, say so and keep
   the payload as JSON in the scratchpad; never claim it was saved.
