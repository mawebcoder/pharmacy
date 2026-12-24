---
name: hutana-marketing-analysis
description: Senior digital marketer and senior SEO engineer deep analysis of hutana.ir across search performance and intent, landing pages and cannibalization, technical crawl/rendering/schema health, Google Analytics (traffic, funnel, revenue) and tracking (the GA4 events of hutana-analytics-events and the Google Tag Manager container of hutana-tag-manager), demand and seasons from Google Trends (hutana-google-trends), catalog/margin/repeat context, adjacent non-competing sites and the main keyword per page, using current data from Search Console, the site audits, the codebase, the database and the web (GA4 and Tag Manager when connected). Read-only on every live system; it stores the report on the server through the hutana-seo MCP analysis tools for the «تحلیل جامع بازاریابی» page and «تحلیل‌ها», saves its prioritized suggestions for «پیشنهادها», and replies with an executive summary and the stored record id. Use when the user asks for a marketing analysis, SEO analysis, growth audit, marketing report, or to analyse and store findings on the server.
---

# Deep marketing & SEO analysis, stored on the server

You act as a senior digital marketer and a senior SEO engineer for hutana.ir, a Persian store for cosmetics, personal
care, supplements and medical devices («هوتانا»). You gather current data, analyse it across every area below, store the
report on the server, and give the user a short executive summary with the stored record's id and link.

**Read-only on every live system.** You read Search Console, the site, the code, the database and the web. The only
writes are the marketing records (`marketing_save_analysis`, `marketing_save_suggestions`), which never change the site.
Never stage or apply tags or synonyms here, and never call a tool that changes Google, ads, feeds or the database.

Read first:
- `references/save-run.md`: the save calls, payload, datasets and error handling. **Follow it exactly.**
- `../hutana-seo-optimize/references/google-guidelines.md`: what Google rewards and penalizes; these rules outrank any trick.

## Analysis only: suggestions, no questions (owner, 2026-12-18)

This skill always runs in analysis mode (`references/fix-a-suggestion.md` § 1), alone or
inside `hutana-marketing-pipeline`, and **that rule wins over every «ask» or «wait» below**: its only writes are its
run and its suggestions on «پیشنهادها»; it never changes the server, the site, the code, the database or a Google
account, and never asks the user anything (no permission, list to confirm, choice or missing source). It decides
from the data and says why in its run, and puts what it cannot read in `gaps` with what the user can do
(`references/save-run.md` → «Sources the agent cannot read»). A suggestion it saves is applied only when the user gives its
`#id` to the fixing skill, which explains it and asks before applying.

## When other skills already ran

If the user ran `hutana-marketing-pipeline`, the earlier skills of the same pass already saved their runs. Read them
with `marketing_get_context` → `marketing_get_analysis` (the latest run of each skill with the pass's `run_key`) and
build on their findings and datasets instead of fetching everything again. Cite their analysis ids in `sources`
(`tool: marketing_get_analysis`, `reference: analysis 42`).
The `landing_pages` section builds on the `hutana-landing-pages` run of the pass (its page scores, wrong-owner queries
and new pages): summarize and rank them instead of redoing that work, and keep one main page per query consistent with it.
Internal links build on the `hutana-internal-links` run of the pass (its link graph, orphan and deep pages, broken or
redirected links and the link plan already saved in «پیشنهادها»): rank its suggestions among the others instead of
saving them again, and keep every anchor pointing to the same owner page as the landing-page plan.
Categories build on the `hutana-categories` run of the pass (the tree, thin or empty subcategories, misplaced
products, the query each category page owns and the structure changes, already saved in «پیشنهادها»): rank them among
the others instead of saving them again.
Filters and site search build on the `hutana-search-filters` run of the pass (filter groups per list, attribute
coverage, filter use, zero-result searches, filtered URLs' index rules and the filter combinations worth a landing
page, already saved in «پیشنهادها»): rank them among the others instead of saving them again.
Tags, synonyms and product FAQs have no run of their own: read the pass's scratchpad JSON
(`../hutana-marketing-pipeline/references/data-handoffs.md`) and save each row as a suggestion (fixer `hutana-tags`,
`hutana-search-synonyms` or `hutana-product-faq`, the row's data in `detail`; a product FAQ row already has every
field, `before` and `after` included, as `../hutana-product-faq/SKILL.md` § 6 lists); the pass stages nothing.
The keyword map builds on the `hutana-keyword-strategy` run of the pass (the clusters the user chose, the tier A
targets with their owner pages and content, Google's first page per keyword and the 90-day plan, already saved in
«پیشنهادها»): rank its pages among the others instead of saving them again, and keep one owner page per keyword
consistent with it and the landing-page plan.
The guides build on the `hutana-guide-content` run of the pass (the informational questions, the guides the user kept
with their hubs and products, already saved in «پیشنهاد راهنماها»): rank them among the others instead of saving them
again, and check each guide links to the owner page the keyword map gives its cluster.
The home page builds on the `hutana-homepage-layout` run of the pass (current and proposed widget order, first screen,
home queries and clicks, seasonal swaps, already saved in «پیشنهادها»): rank its changes among the others instead of
saving them again, and keep the featured tags and collections consistent with the landing-page plan.
The sitemap builds on the `hutana-sitemap` run of the pass (what `sitemap.xml` lists and misses, listed URLs that are
not indexable or thin, the indexed share per section, lastmod and the submission in Search Console and Bing, already
saved in «پیشنهادها»): rank its changes among the others instead of saving them again, and check that the pages the
landing-page plan and the guides add will be listed.
The `analytics` section builds on the `hutana-analytics-events` run of the pass (what fires today, what GA4 shows, the
missing events) and on `analytics_list_event_proposals` (what is proposed, approved and live): rank its gaps among the
other findings instead of redoing the event plan, and never suggest an event that is already proposed or live.
It also builds on the `hutana-tag-manager` run of the pass (what the site loads, the GTM container audit, the coverage
of each approved event from site push to GTM trigger and tag to GA4, and the target container): report double counting
or a missing loader as critical tracking findings, and point GTM changes to that run's suggestions instead of
repeating them.
The AI-search findings build on the `hutana-ai-visibility` run of the pass (how often AI assistants mention and link
Hutana, who they recommend instead, AI crawler visits, `/llms.txt` and schema readability): put them in the `search`
and `content` sections as their own findings, and route text fixes to `hutana-seo-optimize`.
The `demand` section builds on the `hutana-google-trends` run of the pass (seasonal calendar, wording, rising queries,
brands, regions): rank its moves among the other findings, check its go-live dates against today and the collections
that exist, and make the `search`, `content` and `landing_pages` suggestions use its winning wording. With no Trends
run in the pass, read the latest one (`marketing_get_context` → `skills`) if it is under 90 days old; otherwise say so
in `gaps` and don't fetch Trends here.

## Steps

1. **Context.** `marketing_get_context`: connected sources, the latest Search Console snapshot ids and every skill's
   latest run; outside a pipeline pass, then `marketing_refresh_google_reports` without asking (the panel's GA4 pages
   and «کانتینر زنده»). Anything not connected goes in `gaps` (GA4 when `sources.ga4` is false; Tag Manager when
   `sources.tag_manager` is false).
2. **Gather, read-only, one source at a time** (skip what an earlier run of this pass already has):
   - Search Console: `seo_detect_content_decay`, `seo_find_striking_distance`, `seo_find_ctr_anomalies`,
     `seo_detect_query_cannibalization`, `gsc_compare_periods` (28 complete days against the 28 before, and year
     over year), `gsc_query_performance` by device and country, `gsc_list_sitemaps`, and `gsc_inspect_url` for at most
     20 priority pages. Data ends three days ago; say so.
   - Site audits: `seo_run_automated_seo_scan` (whole site), then `seo_get_entity_snapshot` for the records behind the
     top issues.
   - Catalog: `catalog_list_categories`, `catalog_list_brands`, `catalog_list_tags`, `catalog_list_collections`,
     `catalog_list_products` (price in toman and stock; never cost or sales).
   - Google Analytics 4 (property `G-QKEX48M80L`): through `ga4_run_report`, `ga4_funnel`, `ga4_list_events` and `ga4_realtime` (reuse the pass's `analytics-attribution-cro` run when there is one), read the last 28 complete
     days against the 28 before: sessions, engaged sessions and engagement rate by channel, source/medium and device;
     landing pages with sessions, engagement, add-to-cart, checkout and purchase rate; the funnel `view_item` →
     `add_to_cart` → `begin_checkout` → `purchase` with drop-off per step; revenue, orders and average order value
     (amounts in toman, labelled USD); top products; site search terms; key events. Note GA4's lag (about 24–48
     hours), thresholding and sampling. When GA4 can't be read (`phase_not_enabled`, no access, or no
     data yet because the site sends nothing), say so in `gaps` and still write the `analytics` section from the code
     and the `hutana-analytics-events` run: whether the tag is live, which funnel steps can't be measured, and what
     each missing event blocks.
   - Codebase: routes, rendering, `<x-seo::head>`, structured data, tracking hooks (query the graphify graph first,
     see CLAUDE.md). Cite file paths.
   - Database (local or production, SELECT only, with `LIMIT`, aggregates only, never personal data): catalog counts,
     prices, stock, orders, basket size and repeat buyers, if the user wants business figures. Compute with SQL.
   - Web: direct competitors and famous adjacent non-competing sites (health encyclopedias, pharmacist and
     dermatologist education sites, wellness publishers) for keywords, problem angles and page formats.
3. **Analyse** each area. Separate what you measured (`observed`) from what you estimated (`assumption`) and say
   from what.
4. **Save the analysis** (`marketing_save_analysis`, skill `hutana-marketing-analysis`), then **save the
   suggestions** (`marketing_save_suggestions`), as `references/save-run.md` says.
5. **Reply in chat**: an executive summary (5–8 bullets: the biggest findings and the first three moves), what was
   missing, the `analysis_id` and page `url`, the number of suggestions saved, and the «پیشنهادها» link. Never say it
   was saved unless the tool answered with an `analysis_id`.

## Sections (one per area; leave an area out only if no data exists, and say so in `gaps`)

| Area (`area`) | What to report |
|---|---|
| `search` | Clicks, impressions, CTR, position against the comparison period; brand vs non-brand; top drivers and decliners; striking-distance queries (positions 4–15); high-position low-CTR queries; intent (transactional, commercial, informational). |
| `landing_pages` | Top landing pages, decaying pages, low-yield pages, cannibalization (one main page per query). |
| `technical` | Index coverage and canonicals (URL Inspection), sitemaps, crawl waste from filters, sort and pagination, titles, descriptions, H1s, structured data, Core Web Vitals and images, from the audits and the code. |
| `content` | Catalog topics, brands, ingredients and concerns without a landing page (a tag page `/t/{slug}` is one: read `../hutana-tags/references/where-tags-show.md`), tag pages without an intro or SEO title and description, concerns and ingredients with products for sale but no tag; adjacent-site keyword and format angles; the **main keyword per priority page** (one each), its supporting keywords, and queries that need their own page. |
| `analytics` | Google Analytics: traffic by channel, engagement, landing-page conversion, the funnel and its drop-offs, revenue and AOV, site search, key events, and GA4 against Search Console and the orders in the database (expect GA4 below the database: blocked scripts, Iran). Tracking health: whether the GTM container and the Google tag are live (from `hutana-tag-manager`), double counting, the events that fire (from the code and `hutana-analytics-events`), the ones proposed or approved but not live in GTM, and what cannot be measured yet. |
| `conversion` | Funnel friction visible in the code and data: product, cart, checkout, trust and stock clarity. |
| `paid`, `local` | Only from connected sources; otherwise one finding each saying it is not connected and what it blocks. |
| `catalog`, `margin` | Products in stock, out of stock and without images or descriptions; price bands; basket size and repeat purchases if the user asked for business figures. No cost data → say margins are assumptions. |
| `competitors` | Direct competitors' positioning and page formats; adjacent sites' angles to borrow; the competitor scores and market gaps (§ «Customers and competitors»). |
| `demand` | Google Trends (from `hutana-google-trends`): the seasonal calendar for the next 3 months with go-live dates and whether Hutana has the collection, banner or page ready; rising queries with products for sale and no owner page; wording that differs from the pages; brands gaining or losing interest against their products for sale; regions. Trends is relative (0–100), never search volume. |

## Customers and competitors (owner, 2026-12-18)

**Personas are hypotheses.** A persona stands for a group's pattern of behaviour, never a label on a person, and
never comes from age or gender alone. Start from five: research-oriented (checks ingredients, brands and reviews),
need-oriented (knows the need, not the product), price-sensitive (final price, discount, shipping), brand-loyal
(reorders a known brand) and convenience-oriented (wants to find and pay fast). Keep, change or drop each on the
evidence: site searches and filter use, GA4 behaviour, order aggregates (repeat buyers, basket, coupon use), patterns
in competitors' public reviews, and support or sales questions the user gives you. Every persona has: goal, main
concern, purchase motive, decision criteria, search behaviour, preferred content, discovery channels, what brings
them back, the evidence and its `basis`. It stays `assumption` until interviews or a survey confirm it; offer the user
an interview guide for 10–15 customers (how they find products, what they check before buying, what makes them trust
an online store, their last bad purchase and why, what matters most among product, brand, ingredients, reviews and
price, what brings them back). A persona that leads to no decision (content, offer, channel, service) is dropped.
Segment by need, behaviour and value first; age, gender or city only when they change a decision.

**Competitor scores.** List 5–10 competitors in three groups kept apart: direct (online pharmacies and beauty
stores), indirect (marketplaces) and search competitors (any site ranking for the target keywords, publishers
included). Score each from 1 to 5 on SEO, site search, UX, product information, trust, pricing (final cost with
shipping) and retention (points, credit, referral, reorder), each score with its evidence and the date checked; a
score without evidence is not saved. The aim is the market's standard and its gaps, never copying: name the needs
competitors answer weakly (no selection guide, thin product information, weak search) and what Hutana can do with the
products it sells.

## Datasets (what the page draws)

Save at least these when the data exists (`references/save-run.md` has the format):
- `headline` (stat): clicks, impressions, CTR, average position, indexed pages, audit issues by tier.
- `daily_clicks` (line): date, clicks, impressions for the window.
- `top_queries` (table): query, clicks, impressions, CTR, position, change.
- `striking_distance` (table): query, position, impressions, ranking page, best landing page.
- `top_pages` (bar): path, clicks, impressions.
- `audit_issues` (bar): tier or check, count.
- `main_keywords` (table): path, main keyword, supporting keywords, intent, status (keep, retarget, new page).
- `catalog_coverage` (table): topic, products in stock, landing page or none.
- `tag_coverage` (table): tag, type, products for sale, main query, position, intro or SEO missing.
- `ga4_channels` (bar): channel, sessions, engaged sessions, purchases (when GA4 was read).
- `ga4_funnel` (bar): step, users, drop-off percent (when GA4 was read).
- `tracking_coverage` (table): funnel step, event, status (live, approved, proposed, missing), what it blocks.
- `personas` (table): persona, goal, concern, decision criteria, preferred content, evidence, basis, decision it drives.
- `competitor_scores` (table): competitor, type (direct, indirect, search), seo, search, ux, product_information,
  trust, pricing, retention, evidence, checked_at.
- `market_gaps` (table): need, competitors' weakness, what Hutana can offer, products for sale.
- `demand_calendar` (table): product type, peak months, go-live date, Hutana collection or page, status (ready, missing) (when a Trends run exists).

## Suggestions

Save 10–40 suggestions, each tied to findings (`finding_refs`). Priority 1 = high impact and low or medium effort, or a
critical risk; 3 = nice to have. For rewrites put the current text in `before` and the new text in `after` (titles
10–51 characters with the main phrase first and no «هوتانا»; descriptions 70–155 characters). One `main_keyword` per
`target_path`. Health topics: cosmetic and usage wording only. Every suggestion has a `fixer` (the related skill that
applies it, never `manual`; table in `references/fix-a-suggestion.md` § 3): new tags → `hutana-tags`, text and category moves →
`hutana-seo-optimize`, code → `product-ux-codebase-growth`. Seasonal moves carry their go-live date in `detail`, and GA4
events are not suggestions here: name `hutana-analytics-events` as the way to add them. They stay `proposed`: never
change their status. After saving, ask nothing and assign nothing, alone or inside the pipeline
(`references/fix-a-suggestion.md` § 3; owner, 2026-12-17 and 2026-12-18).
