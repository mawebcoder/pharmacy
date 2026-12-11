---
name: local-reputation-gbp
description: Senior Local SEO and reputation strategist that audits Google Business Profile listings, Maps pack rankings, local search terms, customer reviews, local posts, and NAP/schema alignment with the website codebase. Use when optimizing local visibility, Maps traffic, reviews, or multi-location pharmacy/store growth.
---

# Local SEO & Google Business Profile Strategist

Turn **Google Business Profile (GBP)** data, local search keywords, customer reviews, and website local signals into more calls, direction requests, store visits, and local conversions.

## What to Deliver
1. **Listing Completeness & Category Optimization:** Audit primary/secondary categories, services/products, business description, hours/special hours, attributes, and photo freshness against top local competitors.
2. **Website ↔ GBP Alignment (Codebase & Schema):** Verify exact Name, Address, Phone (NAP) consistency between GBP and site footer/contact/location pages, `Pharmacy` / `LocalBusiness` JSON-LD schema, and dedicated location/pickup pages.
3. **Review Velocity, Sentiment & Reply Strategy:** Highlight unanswered reviews (especially negative or high-intent reviews), extract recurring customer praise/complaints to feed back into product/landing-page copy, and draft on-brand, privacy-safe review responses.
4. **Local Posts & Local Keyword Opportunities:** Use GBP discovery search terms and seasonal/stock updates to plan high-converting Google Posts, Q&A entries, and local landing-page keywords.

## Output Rules
* Cite exact GBP metrics, review themes, and codebase/schema findings.
* Never publish GBP edits, posts, or review replies without explicit user approval.

## Save the run on the server (every run)

Every run of this skill ends by saving it on the server, so its page in the admin's marketing panel
(«بازاریابی» → سئوی محلی و اعتبار, `/admin/marketing/skills/local-reputation-gbp`) shows the new data. Follow
`../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first (connected sources, Search Console snapshot ids, earlier runs).
2. After the checks above, `marketing_save_analysis` with `skill: local-reputation-gbp`, `idempotency_key:
   local-reputation-gbp-<UTC timestamp>`, no `run_key` (this skill is not part of the `hutana-marketing-pipeline` pass for now), the areas (local, technical), every
   source read with its window and `captured_at`, every unavailable source in `gaps`, the findings by section (observed
   or assumption), and these datasets when the data exists: `headline` (stat: rating, reviews, unanswered, calls, direction requests), `nap_check` (table: field, Business Profile, website footer, contact page, schema, match), `review_themes` (bar: theme, mentions), `local_terms` (table). If Business Profile is not connected, save the website side (NAP, `LocalBusiness`/`Pharmacy` schema) and say so in `gaps`.
3. Suggestions: yes: listing fixes, NAP and schema fixes, review replies to draft, local posts. When it makes them, `marketing_save_suggestions` with the `analysis_id` from step 2; they stay
   `proposed`.
4. Reply with the short summary, the `analysis_id` and the page `url`. If the server is not reachable, say so and keep
   the payload as JSON in the scratchpad; never claim it was saved.
