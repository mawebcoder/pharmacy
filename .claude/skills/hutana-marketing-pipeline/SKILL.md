---
name: hutana-marketing-pipeline
description: Runs every hutana.ir marketing skill in order, one after another, as one pass: google-stack-data-gatherer, app-db-data-gatherer, hutana-google-trends, then the tracking skills in order (hutana-analytics-events, hutana-tag-manager, analytics-attribution-cro), search-seo-strategist, hutana-ecommerce-seo, hutana-ai-visibility, profit-unit-economics, hutana-page-speed, product-ux-codebase-growth, hutana-keyword-strategy, hutana-categories, hutana-search-filters, hutana-tags, hutana-search-synonyms, hutana-internal-links, hutana-landing-pages, hutana-guide-content, hutana-homepage-layout, hutana-sitemap, hutana-product-faq, hutana-marketing-psychology, hutana-sales-growth, hutana-pricing-strategy, hutana-entertaining-marketing, then hutana-marketing-analysis to bring them together. Ordered by priority so every skill runs after the steps whose data it uses (Search Console, GA4, Trends, the keyword map, the category tree, site searches…) and reads their runs instead of refetching. Each skill saves its own run on the server under one shared run key, so every page of the marketing panel («بازاریابی») is refreshed and «تحلیل‌ها» shows the pass together. Suggestions only, no questions (owner, 2026-12-17 and 2026-12-18): the pass changes nothing on the server, not even after a yes; it never stages, applies, publishes, changes a status or assigns anything, and never asks the user for permission, a confirmation, a choice or a missing source: each skill decides from the data, records what it could not read in gaps, and saves every change it would make as a suggestion on the suggestion pages («پیشنهادها», «پیشنهاد راهنماها»). A suggestion is applied only later, when the user calls its fixing skill with the #id. Use when the user asks to run all the marketing skills, a full marketing pass, refresh all marketing pages, or the whole pipeline.
---

# Full marketing pass

Runs the twenty-eight marketing skills of hutana.ir **in order**, each building on the ones before it, and saves every run on the
server so all the skill pages in the admin's marketing panel («بازاریابی») show fresh data.

## Suggestions only: the pass changes nothing (owner, 2026-12-17)

Every skill runs in analysis mode (`../hutana-marketing-analysis/references/fix-a-suggestion.md` § 1).
**The pass is read-only on every live system, with no exception, even if the user says yes during it.** Its only
writes are the marketing records: each skill's run (`marketing_save_analysis`) and its suggestions
(`marketing_save_suggestions`), shown on the suggestion pages («پیشنهادها», «پیشنهاد راهنماها»). This rule wins over
every gate, write step or "ask whether to stage/apply" in a skill's own `SKILL.md` while it runs inside the pass:

- Never call a staging, applying or publishing tool: `seo_stage_metadata_update`, `seo_apply_proposals`,
  `seo_revert_change`, `catalog_stage_tag_proposals`, `catalog_apply_tag_proposals`, `catalog_stage_category_moves`,
  `catalog_apply_category_moves`, `search_stage_synonym_proposals`, `search_apply_synonym_proposals`,
  `analytics_stage_event_proposals`, `analytics_update_event_proposal_status`, `ga4_create_key_events`,
  `gtm_stage_changes`, `gtm_apply_changes`, `gtm_update_change_status`, `gtm_publish`.
- Never change a suggestion's status (`marketing_update_suggestion_status`) and never assign suggestions
  (`marketing_assign_suggestions`).
- Never change the code, the database, Google, feeds or the server, and never fix a suggestion.
- Where a skill would stage, apply or implement something, save it instead as a suggestion with that skill as its
  `fixer` (the exact before/after, ids, products or event spec in `before`, `after` and `detail`), and don't ask
  whether to do it. The user runs the fixing skill on the suggestion's `#id` later, outside the pass: that skill
  analyses the suggestion on the application, explains the issue, and asks for the yes before applying it on the
  server (`fix-a-suggestion.md` § 2).

## Names, titles and prices never change (owner, 2026-12-14)

No skill of the pass stages, applies or suggests a change to an existing record's name, title (H1) or slug
(`name_fa`, `name_en`, a page's `title`, `slug`) or to any price. Text work is SEO-friendly descriptions only: the
descriptions, intros and page bodies are rewritten for search, and the SEO title (`seo_title`) and meta description
(`seo_description`) are added or rewritten from the record's name and description; image alt text too. A weak name
or slug is reported for the admin, never staged. New tags, collections and guide pages still get their own names.

## Never ask the user during the pass (owner, 2026-12-18)

**The pass runs from start to end without a question.** This rule wins over every «ask», «wait», «show … and wait for
the user's yes» or AskUserQuestion in a skill's own `SKILL.md` while it runs inside the pass:

- **A list or plan the skill would show for confirmation** (seed terms and comparison sets, events, prompts for the AI
  assistants, pages to test, a container plan, link targets, tags and their products, synonym groups, clusters and
  targets, guides, a home page layout): the skill picks it itself from the evidence, writes in its run what it chose
  and why, and goes on. The user edits or drops the resulting suggestions in «پیشنهادها».
- **A choice** (which source or reading to use, which categories, clusters or intents to focus on): the one with the
  most evidence (Search Console clicks and impressions, Trends demand, GA4 revenue, margins), stated in the run.
- **A write gate**: none exists in the pass (§ «Suggestions only»); the change is saved as a suggestion.
- **Data only the user has** (a source the agent cannot read, an export, answers to paste, a business figure the code
  and database don't hold): recorded in `gaps` with what the user can do (§ «When a skill cannot do its job»).
- **Who is responsible**: nobody is assigned; the user hands suggestions out in «پیشنهادها».

Never invent a figure to fill a gap, and never treat silence or a guess as the user's answer: a choice the skill made
is labelled as its own (`basis: assumption` where it is an estimate).

## Before starting

1. Check the `hutana-seo` MCP server is connected (`hutana-seo-prod` on production): call `marketing_get_context`. If
   it doesn't answer, stop and tell the user to connect it (skill `hutana-seo-mcp-setup`); a pass that cannot save is
   not worth running.
1b. The pass's first skill (`google-stack-data-gatherer`) calls `marketing_refresh_google_reports` with
   `search_console: true`, so the panel's GA4 pages, «کانتینر زنده» and the 28-day Search Console snapshot are refreshed
   once for the whole pass; the later skills don't call it again (`save-run.md` step 1b). It changes nothing on the site.
2. Make the pass's key: `pipeline-<UTC timestamp>`, e.g. `pipeline-2026-12-10T08-30-00Z`. Every skill of this pass
   sends it as `run_key`.
3. Tell the user, in one short message, which sources are connected, which are not (from `marketing_get_context`), and
   that the pass runs twenty-eight skills in order and saves each.

## Order

Run each skill by reading its `SKILL.md` and following it fully, including its "Save the run on the server" step with
this pass's `run_key`. Finish one skill (saved, `analysis_id` in hand; for 16, 17 and 23, their suggestion table in the
scratchpad) before starting the next.

Phases, in order of priority: **data** (1–3), **tracking** (4–6: what to send, how GTM sends it, then what GA4
received), **search and AI** (7–9), **business and product** (10–12), **keyword map** (13: research → mapping, before the
structure that serves it), **taxonomy** (14–17: categories, filters and site search, tags, search synonyms), **links,
landing pages, guides, home page and sitemap** (18–22), **product FAQs** (23), **psychology, sales, pricing and entertaining formats** (24–27), **synthesis** (28). A skill runs
after every step whose data it uses and reads only runs that came before it in this pass.
`references/data-handoffs.md` lists each piece of data, the step that makes it and every step that uses it; read it
before the pass and, at each step, read the runs it names for that step.

| # | Skill | Why here |
|---|---|---|
| 1 | `google-stack-data-gatherer` | Raw Google data first: Search Console, GA4 and Tag Manager. |
| 2 | `app-db-data-gatherer` | Ground truth from the code and database, so later skills cite real routes, counts, tracking hooks and figures. |
| 3 | `hutana-google-trends` | Demand around the catalog from Google Trends: seasons, wording, rising queries, brands and regions in Iran, so every later skill plans with when and how people search. Reads Trends in the app's built-in browser without asking (Claude in Chrome if the built-in browser is missing or blocked, then CSV exports already in the folder); when nothing can read it, the sets go in `gaps` with the CSV links for the next run, and the pass goes on. It picks the seed terms itself. |
| 4 | `hutana-analytics-events` | Tracking, first what to send: the GA4 events live in the code and in GA4 (from 1 and 2), the approved and proposed events, and the missing funnel and feature events. Picks the events itself, saves the run and one suggestion per event (fixer `hutana-analytics-events`); stages nothing in «پیشنهاد رویدادها» and implements nothing. |
| 5 | `hutana-tag-manager` | Tracking, then how it is sent: what the site loads and the GTM container against the events of 4, and the container to build. Saves the run and the build as a suggestion (fixer `hutana-tag-manager`) with a step-by-step GTM guide the user follows; it never creates, changes or publishes anything in GTM (owner, 2026-12-15). |
| 6 | `analytics-attribution-cro` | Tracking, then what arrived: runs every GA4 tool and fills its page with the GA4 data, reading the tracking gaps of 4 and 5 so missing events are not mistaken for missing shoppers; funnel, channels and conversion. |
| 7 | `search-seo-strategist` | SEO and keyword strategy from 1–3 (wording and rising queries from 3) and landing-page conversion from 6, plus Product schema and rich-result readiness against the catalog from 2. |
| 8 | `hutana-ecommerce-seo` | Store pages from the strategy of 7: product pages, Product structured data, listings, filters and pagination, out-of-stock and discontinued products. |
| 9 | `hutana-ai-visibility` | Whether AI assistants (ChatGPT, Perplexity, Gemini, Google's AI answers) mention and link Hutana for the queries of 7 and the store pages of 8, AI crawler visits, and what agents can read (`/llms.txt`, schema). Asks the AI assistants in a browser only if one is connected; otherwise they go in `gaps`. |
| 10 | `profit-unit-economics` | Puts margins and repeat value on everything above and says what to cut. |
| 11 | `hutana-page-speed` | Real Chrome users' Core Web Vitals (CrUX) for the site and its page types, the weekly trend, and Lighthouse tests of the slow templates, so 12 turns them into code fixes. |
| 12 | `product-ux-codebase-growth` | Turns the speed findings of 11 and the technical, tracking and UX findings into change specs in the code. |
| 13 | `hutana-keyword-strategy` | The keyword map, before the site structure that serves it: keyword research → mapping → structure. Keyword ideas in the categories it picks, sorted by intent (transactional, commercial investigation, informational, navigational) and scored on demand, difficulty, intent, business value, ranking opportunity and content advantage, from the Search Console data of 1 and 7 (striking distance, CTR leaks, cannibalization, each page's ranking queries), the wording, rising queries and seasons of 3, the AI assistants' question wording of 9 and the margins of 10, with today's catalog for the pages that exist (`catalog_list_categories`, `catalog_list_tags`, `catalog_list_collections`) and, as background only, the latest earlier runs of the taxonomy and landing-page steps, plus Google's first page read in the built-in browser. Needs no taxonomy step of this pass, so every later step builds on it. While the domain is new, broad head terms that marketplaces own stay secondary keywords on their hub. Picks the categories and intent focus, then the 3–5 clusters and 20–30 targets, from the evidence and states why; maps each target to one owner page (secondary keywords, related topics, audience, title, meta, internal links), lays out the 90-day plan, writes the spelling variants it dropped (for 17), the keywords with no owner page (for 14, 16 and 19) and the head terms waiting, and saves every page to fix or build as a suggestion in «پیشنهادها» without repeating 7's open ones. When a plan run under 90 days old exists, it runs **measure** mode instead (compare Search Console against the saved map and update it from the ranking queries), without asking. Nothing on the site changes. |
| 14 | `hutana-categories` | The category tree as a senior category manager and SEO engineer: thin, empty or bloated subcategories, products in the wrong main subcategory, the query each category page should own against brand, tag and landing pages (the owner pages and keywords with no owner page of the keyword map of 13, owner pages of 7, listing findings of 8), product types with demand (3, 7) and no subcategory, and the menu order by demand, conversion (6) and margin (10). **Saves every change as a suggestion in «پیشنهادها»** (fixers `hutana-seo-optimize` for texts and product moves, `hutana-categories` for new, merged or reordered categories and for names and slugs, `product-ux-codebase-growth` for template code); stages no product move. |
| 15 | `hutana-search-filters` | Filters, sort and site search of the product lists: which filter groups each list shows and in what order, which attributes are filterable and filled, what shoppers filter and search (GA4 `filter_list` and `view_search_results` from 4–6, top and zero-result searches), filtered URLs' `noindex`, canonicals and crawl traps (building on the faceted-navigation findings of 8 and the category tree of 14), and which brand + tag or attribute combinations have the demand of 3, 7 and 13 to become their own landing page. Runs before tags and synonyms because its missing tags and zero-result searches are their input. **Saves every change as a suggestion in «پیشنهادها»** (fixers `product-ux-codebase-growth` for code, `hutana-search-synonyms` for zero-result spellings, `hutana-tags` for missing tags, `hutana-search-filters` for attribute data); nothing is staged or applied. |
| 16 | `hutana-tags` | Need, nutrient and general tags (`hutana-tags`, analysis mode), fed by the pass: the concern and ingredient keywords the map of 13 gives a tag page (target or no owner yet), concern and ingredient queries in Search Console with no tag page or the wrong owner (1, 7), rising concerns and ingredients in Trends (3), site searches and `tag[]` filter use (6, 15), the missing tags of 15, the category tree of 14 (no tag repeats a category), margins (10) and AI answer wording (9). Stages and applies nothing and asks nothing. No run of its own: the tag table goes to the scratchpad and step 28 saves each row as a suggestion (`references/data-handoffs.md`). |
| 17 | `hutana-search-synonyms` | Search synonyms (`hutana-search-synonyms`, analysis mode), fed by the pass: spelling and brand variants Trends compared (3), the same intent written two ways in Search Console (1, 7), the spelling variants the keyword map of 13 dropped, GA4 `search_term` and the zero-result searches of 15, and the need tags of 16, so a shopper's concern words lead to them. Stages and applies nothing and asks nothing. No run of its own: the groups go to the scratchpad and step 28 saves each as a suggestion. |
| 18 | `hutana-internal-links` | Maps the internal link graph (`seo_audit_internal_links`: inlinks, anchors, click depth, broken and redirected links) and plans the links to add, fix or remove, pointing each phrase's links to its owner page from the keyword map of 13 (its internal link targets and anchors) and 7, lifting the striking-distance and high-margin pages of 7 and 10, the store pages of 8, the category tree and query owners of 14, the tag pages of 16 (new or filled) and the seasonal pages of 3. **Saves every planned link as a suggestion in «پیشنهادها»** (`marketing_save_suggestions`, fixers `hutana-seo-optimize` for links in text and `product-ux-codebase-growth` for template blocks); nothing is staged or applied. |
| 19 | `hutana-landing-pages` | Scores and optimizes the existing landing pages and introduces new ones, building the owner pages the keyword map of 13 marks «must be built» and fixing those marked «needs a fix», from the demand in 3, the conversion in 6, the search strategy in 7, the store pages in 8, the AI answers in 9, the margins in 10, the category plan in 14, the filter combinations with demand in 15, the tag pages of 16 (concern and ingredient pages), the synonyms of 17 (a spelling variant is a synonym, not a page) and the link plan in 18. Doesn't repeat the open suggestions of 13 for the same page: names their `#id` instead. |
| 20 | `hutana-guide-content` | The informational side of the map: which guides («راهنماهای آموزشی») Hutana should publish, from the informational keywords and clusters of 13, the question queries in Search Console (1, 7), the rising questions of 3, the questions AI assistants answer without Hutana (9), the guide pages 19 proposed, the hubs of 14 and tag pages of 16 each guide supports, and the margins of 10, plus Google's first page read in the built-in browser. Plan mode only: picks the guides itself, then saves the run and **one suggestion per guide** (fixer `hutana-guide-content`) shown in «پیشنهاد راهنماها». Writes no guide during the pass; nothing on the site changes. |
| 21 | `hutana-homepage-layout` | Which home page widgets to show and in what order, from the seasons of 3, the home page engagement and clicks of 6, the brand and generic queries landing on `/` from 7, the first-screen LCP of 11, the category order of 14, the need tags of 16 for the «برچسب‌ها» widget, the click depth of 18 and the collections and landing pages worth featuring from 19, the target clusters of 13 and the guides of 20 (a guide is linked from its hub, not featured on the home page). **Saves every change as a suggestion in «پیشنهادها»** (fixer `hutana-homepage-layout`: it guides an admin to reorder «چیدمان صفحه اصلی»; `product-ux-codebase-growth` for a block no widget can build). Nothing on the site changes. |
| 22 | `hutana-sitemap` | The XML sitemap last, once the pass knows every page it keeps, adds or drops: what `sitemap.xml` lists against the catalog and the public routes, listed URLs that are non-200, `noindex`, non-canonical or thin (the out-of-stock rules of 8, the thin or merged subcategories of 14, the filtered URLs of 15), indexable pages with impressions (1, 7) or new pages (tags of 16, landing pages of 19, guides of 20) that are missing, orphans it keeps listed (18), lastmod accuracy, and what Google does with it (`gsc_list_sitemaps`, `gsc_inspect_url` per section) and Bing (9). **Saves every change as a suggestion in «پیشنهادها»** (fixers `product-ux-codebase-growth` for the sitemap code, `hutana-sitemap` for submitting in Search Console or Bing and for thin pages); nothing on the site or in Google changes. |
| 23 | `hutana-product-faq` | The FAQ («پرسش‌ها» tab) of the product pages that need one most (analysis mode): picks at most 30 products for sale by the question queries and impressions on their pages (1, 7), their views, add-to-carts and revenue (6), margins (10) and an empty or thin FAQ tab, reads each product's facts and current FAQs (`seo_get_entity_snapshot`), takes the questions from Search Console, Google's «People also ask», the AI assistants' wording of 9, the product questions of the keyword map of 13 and Trends (3), skips the topics of the guides of 20, and writes 3–6 short questions and answers per product from the product's own facts only, with no claims. Runs after every page step because it adds no page and builds on every step before it. Changes nothing on the server (no tool writes product FAQs) and asks nothing. No run of its own: one row per product goes to the scratchpad and step 28 saves each as a suggestion (fixer `hutana-product-faq`), for an admin to add in the product's «پرسش‌های متداول». |
| 24 | `hutana-marketing-psychology` | Real data from the MCP server (`shopper_signals`, `sales_report`, GA4). The shopper journey as a consumer psychologist: trust, fit, effort and motivation at every step from home to payment and the SMS after it, from the funnel of 6, the UX findings of 12, the margins and segments of 10 and the pages the steps before it planned. Saves every change as a suggestion with its principle and exact wording (fixers `product-ux-codebase-growth`, `hutana-seo-optimize`, `hutana-homepage-layout`, `hutana-marketing-psychology`); nothing on the site changes. |
| 25 | `hutana-sales-growth` | Real data from the MCP server (`sales_report` for 90 and 365 days, `pricing_list_prices`, `shopper_signals`, GA4). Orders, not traffic: sales health, lost orders (unpaid, abandoned carts), products bought together, repeat and refill, win-back and the 30-day sales calendar, from the orders, the funnel of 6, the margins and RFM segments of 10, the seasons of 3, the collections and home page of 19–21 and the trust findings of 24. Saves every lever as a suggestion (fixers `hutana-sales-growth`, `hutana-collections`, `hutana-pricing-strategy`, `product-ux-codebase-growth`); sends nothing and creates nothing. |
| 26 | `hutana-pricing-strategy` | Real data from the MCP server (`pricing_list_prices` every page, `sales_report`, GA4; competitors' prices in the built-in browser). Prices last of the business steps, once margins (10), demand (3, 6) and the sales levers of 25 are known: price position against the market, SKU price actions, the discount ladder, near-expiry clearance, the free-shipping threshold and bundle prices. Saves every price change or rule as a suggestion (fixer `hutana-pricing-strategy`, which guides an admin through the price form); never changes a price. |
| 27 | `hutana-entertaining-marketing` | Real data from the MCP server (`shopper_signals`, `sales_report`, `pricing_list_prices`, catalog, GA4, Search Console; same-scope stores and published case studies in the built-in browser). Entertaining formats that lead to a purchase (skin and hair quizzes ending in a routine and the cart, routine collections, ingredient and myth-or-fact cards, build-your-own gift boxes on the Iranian calendar, shoppable videos, unboxing notes), each backed by a trend live now (3) and an approach tested on same-scope stores with its evidence level and source, built on the tags of 16, the collections and home page of 19–21, the guides of 20, the trust findings of 24, the sales calendar of 25 and the prices of 26. Doesn't repeat 24's open suggestions. Saves every format as a suggestion (fixers `product-ux-codebase-growth`, `hutana-analytics-events`, `hutana-collections`, `hutana-guide-content`, `hutana-entertaining-marketing`); nothing on the site changes. |
| 28 | `hutana-marketing-analysis` | Brings the pass together: reads runs 1–22 and 24–27 of this `run_key` (`marketing_get_analysis`) and the scratchpad JSON of the tags, synonym groups and product FAQs of 16, 17 and 23, which it saves as suggestions with fixers `hutana-tags`, `hutana-search-synonyms` and `hutana-product-faq`, writes the full analysis, with its Google Analytics, tracking, demand, AI visibility, categories, filters and site search, tags and synonyms, internal links, keyword map, guides, home page, sitemap and product FAQ sections, and the prioritized suggestions. Assigns nothing: suggestions stay `proposed` and unassigned for the user to hand out in «پیشنهادها». |

Reuse, don't refetch: a later skill reads the earlier runs of this pass with `marketing_get_analysis` (their ids are in
`marketing_get_context` → `skills`) and cites them in `sources` (`tool: marketing_get_analysis`,
`reference: analysis <id>`). Fetch again only what an earlier run did not cover. When a step's finding is data a later
step needs (a query with no owner, a zero-result search, a missing tag, a spelling variant), the step writes it in its
run's datasets, so the next one can read it rather than guess.

## When a skill cannot do its job

**Never stop to ask** (owner, 2026-12-18): follow «Sources the agent cannot read» in
`../hutana-marketing-analysis/references/save-run.md`. The skill tries its fallbacks, puts what it still cannot read
in `gaps` (reason `Not available: … Fix: …`, saying what the user can do: connect Claude in Chrome, download the Google
Trends CSVs, enable an API on a Google Cloud key, export the GTM container, paste an AI assistant's answers, allow
reading the production logs…), adds one finding saying what the missing source blocks, saves what it could check from
the site, code and catalog, and the pass goes on. It never invents figures. If saving fails, follow the error table in
`../hutana-marketing-analysis/references/save-run.md`; if it still fails, keep that payload as JSON in the scratchpad,
note it, and go on with the next skill.

## Progress and the final reply

Keep the user's task list to one step per skill. After each skill, one line: the skill, saved or not, `analysis_id` (for 16, 17 and 23: rows kept for step 28).

At the end, reply with:
- the executive summary from step 28 (5–8 bullets: biggest findings and the first three moves);
- a table: skill, `analysis_id`, findings, suggestions, missing sources, page link;
- the «پیشنهادها» link, how many suggestions are waiting, and per fixing skill the `#id`s to give it, the next seasonal go-live dates from step 3, the events step 4 suggested with their `#id`s, the GTM build plan of step 5, the tier A keywords and clusters of step 13 with their owner pages (or, in measure mode, what moved), the category suggestions of step 14 (structure changes, misplaced products to move), the search filter suggestions of step 15 (filters to change, filter landing pages, zero-result searches), the tags of step 16 and the synonym groups of step 17 with their `#id`s, the internal link suggestions of step 18 (how many links, the first target pages), the guides of step 20 with their `#id`s («پیشنهاد راهنماها»), the sitemap changes of step 22 (URLs to drop or add, the indexed share per section, whether the sitemap is submitted), and the product FAQs of step 23 (products and their `#id`s, questions proposed, old answers flagged);
- the missing sources of the whole pass (from every run's `gaps`) with what the user can do before the next pass;
- anything not saved, with the scratchpad path of its payload.

Never say a run was saved unless its tool call answered with an `analysis_id`.
