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
4. **Taxonomy before what points at it** (13–16): categories, then filters and site search (what shoppers look for
   and don't find), then tags (needs and ingredients), then search synonyms (words that lead to those tags and
   products). A tag or synonym planned here changes what the links, landing pages and home page can use.
5. **What links to and features the taxonomy** (17–21): internal links, landing pages, the keyword map, the guides
   that answer its informational keywords, home page.
6. **The sitemap** (22), once every page the pass keeps, adds or drops is known.
7. **Synthesis last** (23).

## Data → who makes it → who uses it

| Data | Made by | Used by |
|---|---|---|
| Search Console: queries, pages, clicks, impressions, CTR, positions | 1 (snapshot), 7 (striking distance, CTR anomalies, cannibalization) | 7, 8, 9, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23 |
| GA4: traffic, landing pages, funnel, items, revenue | 1, 6 | 7, 10, 13, 17, 18, 21, 23 |
| GA4 site search (`view_search_results`, `search_term`) and `filter_list` | 1, 6 (whether they arrive: 4, 5) | 14, 15, 16 |
| Tracking gaps (events missing or broken, GTM issues) | 4, 5 | 6, 12, 23 |
| Code and database facts: routes, counts, products for sale, `search_logs` | 2 | every step |
| Trends: seasons, rising and top related queries, spelling-variant and brand comparisons, provinces | 3 | 7, 9, 13, 15, 16, 18, 19, 20, 21 |
| Keyword → owner page, cannibalization | 7 | 8, 13, 14, 15, 17, 18, 19, 22 |
| Listing, facet and pagination findings | 8 | 13, 14, 22 |
| How AI assistants word the shoppers' questions and answers | 9 | 15, 18, 20, 22 |
| Margins and repeat value per category and brand | 10 | 13, 15, 17, 18, 19, 20, 21 |
| Core Web Vitals per template | 11 | 12, 21 |
| Category tree, query each category owns, missing subcategories | 13 | 14, 15, 17, 18, 19, 20, 21, 22 |
| Filter use, top and zero-result searches, missing tags, searches needing a synonym | 14 | 15, 16, 18, 22 |
| Tags planned, staged or applied (need, nutrient, general) | 15 | 16, 17, 18, 19, 20, 21, 22 |
| Synonym groups planned, staged or applied | 16 | 18, 19, 23 |
| Internal link plan, click depth, orphan pages | 17 | 18, 21, 22 |
| Landing page plan, owner page per query | 18 | 19, 20, 21, 22, 23 |
| Keyword map: target keywords, scores, clusters, owner page and content per keyword, 90-day plan | 19 | 20, 21, 23 |
| Guide plan: informational questions, the guides chosen, their hubs and products | 20 | 21, 22, 23 |
| Home page layout | 21 | 22, 23 |
| Sitemap: listed, missing and thin URLs, index state per section, lastmod | 22 | 23 |

## For tags (15) and synonyms (16) in particular

- **Tags** take: concern and ingredient queries from Search Console that land on no tag page or on the wrong owner (1,
  7); rising concerns and ingredients and their wording from Trends (3); shoppers' site searches and `tag[]` filter use
  from GA4 (6) and the zero-result searches and missing tags of 14; the category tree (13), so no tag repeats a
  category; margins (10), to fill the tags that sell first; AI answer wording (9) for need tags' intros.
- **Synonyms** take: spelling and brand variants Trends compared (3); query wording variants in Search Console (1, 7:
  the same intent written two ways); GA4 `search_term` and the zero-result searches of 14; the need tags of 15, so
  a shopper's concern words lead to them.

## Hutana-tags and hutana-search-synonyms have no run of their own

They have no page in the marketing panel and don't call `marketing_save_analysis`. Their record is the proposals they
stage («پیشنهادهای برچسب», synonym proposals). Inside a pass, whatever the user did not stage (said no or later) is
kept as JSON in the scratchpad (`pipeline-<run_key>-tags.json`, `-synonyms.json`) with the table as the user last
saw it, and step 23 saves each row as a suggestion (fixer `hutana-tags` or `hutana-search-synonyms`). Later steps read
the staged and applied ones with `catalog_list_tag_proposals` and `search_list_synonym_proposals`, and the unstaged ones
from that JSON.
