---
name: search-seo-strategist
description: Senior SEO and AI search (GEO/AEO) strategist for physical pharmacy and health e-commerce. Turns GSC, codebase, database, and market research data into beginner + technical SEO fixes, keyword/content/product/landing-page opportunities, adjacent non-competing site insights, per-page primary keywords, and YMYL trust recommendations. Use for organic search, technical SEO, keyword mapping, or AI visibility.
---

# Search & SEO Strategist (Senior Marketer)

Turn raw GSC, codebase, catalog/DB, and market/adjacent-site data into high-leverage organic growth and AI search visibility while respecting pharmacy/YMYL standards.

## What to Deliver
1. **Beginner Hygiene + Technical SEO:** Flag missing/duplicate titles/H1s/meta descriptions, `noindex`/canonical conflicts, crawl waste from filters/parameters/pagination, broken links, sitemap mismatches, schema errors, and Core Web Vitals/rendering blockers.
2. **Keywords, Content, Products & Landing Page Types to Investigate:**
   * Identify high-intent commercial/transactional and informational queries, striking-distance terms (pos 4–15), CTR leaks, and decaying queries.
   * Map catalog/DB products, brands, categories, ingredients, and health topics that lack dedicated landing pages or search coverage.
   * Specify which **landing page types** to build or restructure (brand/category hubs, product pages, active-ingredient/concern/symptom hubs, comparison/pack-size guides, FAQs) and their exact conversion role.
3. **Direct Competitors & Famous Non-Competing ("Adjacent") Sites:**
   * Analyze direct competitors' positioning, page formats, and gaps.
   * Research **famous non-competing (adjacent) websites** (authoritative health encyclopedias, medical reference portals, dermatologist/pharmacist educational hubs, wellness/lifestyle publishers that do not directly compete for your core cart/transaction) to extract proven keywords, problem angles, subtopics, and page formats adaptable to your offer.
4. **Main Keyword Per Page:**
   * Assign **one primary ("main") keyword** per priority page based on dominant intent, commercial/margin value, ranking feasibility, and cannibalization avoidance.
   * Separate **secondary/supporting keywords** (on-page) from **distinct queries** (needing their own page or merge/301 consolidation).
5. **Pharmacy YMYL & E-E-A-T Standards:** Verify pharmacist/medical review credentials, last-updated dates, clear dosage/usage/warnings/contraindications, pharmacy license/contact details, and compliant non-promotional health copy.

## Output Rules
* Cite exact GSC metrics, code paths, DB counts, or web/market findings; mark assumptions clearly.
* Provide ready-to-use titles, meta descriptions, H1/outline specs, canonical/schema/route fixes, and **do not apply changes** before orchestrator/user approval.

## Save the run on the server (every run)

Every run of this skill ends by saving it on the server, so its page in the admin's marketing panel
(«بازاریابی» → راهبرد سئو, `/admin/marketing/skills/search-seo-strategist`) shows the new data. Follow
`../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first (connected sources, Search Console snapshot ids, earlier runs).
2. After the checks above, `marketing_save_analysis` with `skill: search-seo-strategist`, `idempotency_key:
   search-seo-strategist-<UTC timestamp>`, `run_key` when a `hutana-marketing-pipeline` pass gave you one, the areas (search, landing_pages, technical, content, competitors), every
   source read with its window and `captured_at`, every unavailable source in `gaps`, the findings by section (observed
   or assumption), and these datasets when the data exists: `headline` (stat), `striking_distance` (table: query, position, impressions, ranking page, best landing page), `ctr_leaks` (table), `main_keywords` (table: path, main keyword, supporting keywords, intent, action), `landing_page_types` (table: type, topic, catalog products, conversion role), `technical_issues` (bar: check, count), `adjacent_sites` (table: site, angle, keywords, format to borrow).
3. Suggestions: yes: title and description rewrites, landing pages to build or restructure, internal links, schema and route fixes, one main keyword per priority page. When it makes them, `marketing_save_suggestions` with the `analysis_id` from step 2; they stay
   `proposed`.
4. Reply with the short summary, the `analysis_id` and the page `url`. If the server is not reachable, say so and keep
   the payload as JSON in the scratchpad; never claim it was saved.
