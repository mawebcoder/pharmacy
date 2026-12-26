# What each step hands on (owner, 2026-12-14)

Every piece of data one skill gathers may help another. The pass is ordered so that a skill runs after every step
whose data it uses, and each skill reads those runs (`marketing_get_context` → `skills`, then `marketing_get_analysis`)
before it fetches anything itself. Outside a pass, the same table tells a skill which **latest** runs to read first;
if the latest run is older than 30 days or doesn't cover what it needs, it fetches that part itself.

## Priority rule

1. **Data producers first** (1–3): Search Console, GA4, Tag Manager, the code and database, Google Trends. Nearly every
   later step reads them.
2. **Tracking before analysis of it** (4–6), so missing events are not read as missing shoppers.
3. **Strategy before structure** (7–12): which page owns which query, store pages, AI answers, margins, speed.
4. **Keyword map before the structure that serves it** (13): keyword research → mapping → structure. The map needs
   only 1–3, 7, 9 and 10 and today's catalog, so it runs before every taxonomy, link and page step, and they build on
   its owner pages instead of each deciding query ownership alone. It reads the latest earlier runs of 14–19 (from an
   earlier pass) as background only, never as this pass's data.
5. **Taxonomy before what points at it** (14–17): categories, then filters and site search (what shoppers look for
   and don't find), then tags (needs and ingredients), then search synonyms (words that lead to those tags and
   products). A tag or synonym planned here changes what the links, landing pages and home page can use.
6. **What links to and features the taxonomy** (18–21): internal links, landing pages, the guides that answer the
   map's informational keywords, home page.
7. **The sitemap** (22), once every page the pass keeps, adds or drops is known.
8. **Product FAQs** (23): they add no page, so they come after every step whose questions and product signals they use.
9. **Psychology, sales and pricing** (24–26): they read every step before them and turn it into trust, order and
   price changes; pricing last, once the sales levers are known.
10. **Entertaining formats** (27): after them, so each format sells products with real trust, sales and price facts.
11. **Synthesis last** (28).

## Data → who makes it → who uses it

| Data | Made by | Used by |
|---|---|---|
| Search Console: queries, pages, clicks, impressions, CTR, positions | 1 (snapshot), 7 (striking distance, CTR anomalies, cannibalization) | 7, 8, 9, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 27, 28 |
| GA4: traffic, landing pages, funnel, items, revenue | 1, 6 | 7, 10, 14, 18, 19, 21, 23, 24, 25, 26, 27, 28 |
| GA4 site search (`view_search_results`, `search_term`) and `filter_list` | 1, 6 (whether they arrive: 4, 5) | 15, 16, 17 |
| Tracking gaps (events missing or broken, GTM issues) | 4, 5 | 6, 12, 28 |
| Code and database facts: routes, counts, products for sale, `search_logs` | 2 | every step |
| Trends: seasons, rising and top related queries, spelling-variant and brand comparisons, provinces | 3 | 7, 9, 13, 14, 16, 17, 19, 20, 21, 23, 27 |
| Keyword → owner page, cannibalization | 7 | 8, 13, 14, 15, 16, 18, 19, 22 |
| Listing, facet and pagination findings, thin product pages | 8 | 14, 15, 22, 23 |
| How AI assistants word the shoppers' questions and answers | 9 | 13, 16, 19, 20, 22, 23 |
| Margins and repeat value per category and brand | 10 | 13, 14, 16, 18, 19, 20, 21, 23, 25, 26, 27, 28 |
| Core Web Vitals per template | 11 | 12, 21 |
| Category tree, query each category owns, missing subcategories | 14 | 15, 16, 18, 19, 20, 21, 22 |
| Filter use, top and zero-result searches, missing tags, searches needing a synonym | 15 | 16, 17, 19, 22 |
| Tags planned (need, nutrient, general) | 16 | 17, 18, 19, 20, 21, 22, 27 |
| Synonym groups planned | 17 | 19, 28 |
| Internal link plan, click depth, orphan pages | 18 | 19, 21, 22 |
| Landing page plan, owner page per query | 19 | 20, 21, 22, 27, 28 |
| Keyword map: target keywords and intent, scores, clusters, owner page per keyword with its secondary keywords, related topics, title, meta and internal links, 90-day plan | 13 | 14, 15, 16, 18, 19, 20, 21, 22, 23, 28 |
| Keywords with no owner page, spelling variants the map dropped, head terms waiting | 13 | 14 (no subcategory), 16 (no tag), 17 (variants), 19 (pages to build) |
| Ranking queries per owner page and how the map moved (measure mode) | 13 | 18, 19, 20, 28 |
| Guide plan: informational questions, the guides chosen, their hubs and products | 20 | 21, 22, 23, 27, 28 |
| Home page layout | 21 | 22, 27, 28 |
| Sitemap: listed, missing and thin URLs, index state per section, lastmod | 22 | 28 |
| Product FAQs planned: products, questions and answers, old answers to fix | 23 | 28 |
| Journey scores, shopper doubts, trust changes | 24 | 25, 27, 28 |
| Sales health, lost orders, product pairs, sales levers and calendar | 25 | 26, 27, 28 |
| Price position, SKU price actions, discount ladder, clearance | 26 | 27, 28 |
| Trend radar, tested approaches, entertaining formats and their measurement | 27 | 28 |

## For tags (16) and synonyms (17) in particular

- **Tags** take: the concern and ingredient keywords the keyword map (13) gives a tag page or no owner yet; concern and ingredient queries from Search Console that land on no tag page or on the wrong owner (1,
  7); rising concerns and ingredients and their wording from Trends (3); shoppers' site searches and `tag[]` filter use
  from GA4 (6) and the zero-result searches and missing tags of 15; the category tree (14), so no tag repeats a
  category; margins (10), to fill the tags that sell first; AI answer wording (9) for need tags' intros.
- **Synonyms** take: spelling and brand variants Trends compared (3); the spelling variants the keyword map (13) dropped; query wording variants in Search Console (1, 7:
  the same intent written two ways); GA4 `search_term` and the zero-result searches of 15; the need tags of 16, so
  a shopper's concern words lead to them.

## Hutana-tags, hutana-search-synonyms and hutana-product-faq have no run of their own

They have no page in the marketing panel and don't call `marketing_save_analysis`. Inside a pass they stage nothing
(§ «Suggestions only» in `../SKILL.md`): the table as the skill built it is kept as JSON in the scratchpad
(`pipeline-<run_key>-tags.json`, `-synonyms.json`, `-product-faqs.json`), later steps read it from there, and step 28 saves each row as a
suggestion (fixer `hutana-tags`, `hutana-search-synonyms` or `hutana-product-faq`).
