# Scoring keywords for hutana.ir (owner, 2026-12-14)

Every keyword in the map gets six scores from 1 to 5 and a total. Each score cites its evidence in the map row; a score
with no measured evidence is `basis: assumption` and says what it was inferred from. Never present a Trends value or an
estimate as searches per month.

## The six scores

| Score | 5 | 3 | 1 | Evidence, in this order |
|---|---|---|---|---|
| `demand` | 1,000+ impressions in 28 days, or Trends interest that holds near the top of its comparison set | 50–1,000 impressions, or steady Trends interest | no impressions and «not enough data» in Trends | Search Console (`gsc_query_performance`, the latest `search-seo-strategist` and `hutana-google-trends` runs), then Trends in a set drawn together, then web research (assumption) |
| `difficulty` (5 = easiest) | top 10 has forums, small stores, thin pages; Hutana already in the top 20 | mixed: some big stores, some weak pages | top 10 is Digikala, Snapp Market, Basalam and long-established beauty stores, all with full category pages | the results review (§ «Reading Google's results»), Hutana's position |
| `intent` | transactional («خرید», «قیمت», a product or brand + type) | commercial investigation («بهترین», «مقایسه», «مناسب پوست …») | informational («چیست», «علت», «تفاوت») | the wording, then what ranks (a grid of products = buying, articles = information) |

Navigational searches (a site or brand by name) are a fourth intent, scored by where they lead:
- **A brand Hutana sells** («لافارر», «محصولات سریتا»): owned by the brand page, `intent` 4; with a product type
  («شامپو سریتا») it is transactional, 5.
- **Hutana itself** («هوتانا», «hutana»): not scored or targeted. The home page already owns it. List these queries in
  the map as brand demand and track their impressions and clicks in measure mode.
- **A competitor** («دیجی کالا کرم …»): drop it, since Hutana can't serve that intent.

Never use Keyword Planner's «competition» column for `difficulty`: it measures Google Ads advertisers, not organic
results.
| `business_value` | category with a high margin (latest `profit-unit-economics` run), 12+ products for sale in stock | 6–11 products for sale or an average margin | fewer than 3 products for sale, or low margin | `catalog_list_products`, `profit-unit-economics`; the owner's word on supply when they gave it |
| `opportunity` | Hutana ranks 4–20 with the right page, or owns a page that fits and only needs a fix | a page fits but ranks nowhere yet | no page fits, and the cheapest fit is a code change | Search Console position and page, `seo_map_keywords_to_urls`, `seo_detect_query_cannibalization` |
| `content_advantage` | Hutana can show what the top results lack: products for sale with price and stock, comparison by ingredient, skin or hair type, a pharmacist's review | a page as good as the top results | top results already do everything Hutana could | the results review against what Hutana's page has or could have (`seo_get_entity_snapshot`) |

## Total and tiers

`total = demand × 2 + difficulty + intent × 2 + business_value × 2 + opportunity + content_advantage` (out of 45).
Demand, intent and business value count double because Hutana is new and needs sales from the first rankings.

| Tier | Total | What happens |
|---|---|---|
| A, target now | 32+ | In the 90-day plan, with its owner page fixed or built in month 1. |
| B, support | 24–31 | A supporting keyword on an A keyword's page, or month 2–3. |
| C, later | under 24 | Kept in the map with its scores; not worked on this cycle. |

**Head terms wait.** While Hutana's domain is new, a keyword with `difficulty` 1 is tier B at most, however high its
total: broad, popular terms («کرم ضد آفتاب», «شامپو») whose first page is all marketplaces and long-established stores.
Put it on its hub page as a secondary keyword and reach it later through the narrower keywords of the same cluster.
Winning the narrow keywords gives the first visibility but doesn't guarantee the head term. Lift the cap only when
measure mode shows the cluster's tier A keywords in the top 10.

Within the scope the user chose, keep **20–30 tier A keywords** at most. If more qualify, keep the ones in the chosen
clusters with the highest `business_value`.

## Clusters

A cluster is a group of keywords that one commercial hub page can own, with its supporting pages around it («شامپو ضد
شوره»: the subcategory or tag as hub, product pages, a guide). Pick **3–5 clusters** for the cycle:

1. Group the scored keywords by the hub page that would own them, and inside it by intent: the hub owns the
   transactional and commercial keywords, and the informational ones go to the cluster's guide pages. Keywords that
   share words but not intent never share a page.
2. Rank clusters by the sum of their keywords' totals, then by products for sale in stock and margin.
3. Drop a cluster with fewer than 6 products for sale in stock (3 for a tag hub): that is a sourcing idea, reported as
   such, not a page.
4. Show the user the ranked clusters and let them confirm, drop or add (their stock, supply and margin knowledge wins).

## Reading Google's results

Read the first page of Google for each tier A and B candidate, in the built-in browser
(`https://www.google.com/search?q=<keyword>&hl=fa&gl=ir`), a few keywords at a time with pauses, the way a person
would. Record for the top 10:

- the type of each result: category or listing, product, brand, article or guide, marketplace, forum or Q&A, video;
- how many are marketplaces or large stores (Digikala, Snapp Market, Basalam, Okala and similar);
- whether Hutana appears and with which page;
- what the top three offer that Hutana's page lacks, and what Hutana could offer that they lack.

The dominant result type sets the page type to build: a page of product grids means a category, subcategory or tag
hub; a page of articles means a guide page that links to the hub. The results depend on the browser's location and
history, so note it in `sources` and treat them as a sample, not a ranking report.

When Google shows a CAPTCHA, an «unusual traffic» page or blocks the browser, stop reading results in that browser:
never solve the CAPTCHA, change accounts or use proxies. Try Claude in Chrome if it is connected; otherwise ask the user
(«Sources the agent cannot read» in `../../hutana-marketing-analysis/references/save-run.md`) and, if they skip, score
`difficulty` and `content_advantage` as assumptions from the web research.
