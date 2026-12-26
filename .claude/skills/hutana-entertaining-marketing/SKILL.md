---
name: hutana-entertaining-marketing
description: Senior entertainment-marketing ("shoppertainment") and consumer psychologist review of hutana.ir. Finds the playful, interactive and entertaining formats that make a shopper enjoy the visit and then buy: skin and hair quizzes that end in a routine and a cart, routine builders, «این ماده چیه؟» ingredient cards, myth-or-fact games, shoppable short videos, live Q&A, UGC challenges, seasonal boxes and rituals on the Iranian calendar (یلدا، نوروز، چهارشنبه‌سوری، روز مادر), sample and «اول امتحان کن» paths, progress and collection mechanics. Every format is grounded twice: in a trend that is live now (Google Trends, Instagram and Aparat formats, competitors' current pages read in the built-in browser) and in a practical approach already tested on same-scope stores (Iranian cosmetics, supplement and beauty stores and global beauty retailers such as Sephora, Ulta, Cult Beauty, LookFantastic, iHerb, Paula's Choice), each with its evidence level and source URL; no figure is invented. Reads real data through the hutana-seo MCP server (shopper_signals, sales_report, pricing_list_prices, catalog_*, GA4, Search Console, earlier marketing runs) and maps each format to the psychology that leads to purchase (curiosity gap, IKEA effect, endowed progress, play and flow, reciprocity, personalization, the peak–end rule) and to the exact step of the funnel it moves. No gambling mechanics (spin-to-win, lotteries, scratch cards), no fake urgency or scarcity, no health claims or before-and-after, no promises Hutana can't keep (hutana-banners/references/hutana-facts.md). Saves the run («بازاریابی سرگرم‌کننده» in the marketing panel) and one suggestion per format in «پیشنهادها», asking nothing and changing nothing (owner, 2026-12-26). Only when the user gives a suggestion's #id does it explain it and, after a yes, guide the admin or hand the code to product-ux-codebase-growth. Use when the user asks about entertaining, engaging, playful, interactive or gamified marketing, shoppertainment, quizzes, challenges, viral or trending content formats, or what tested engagement ideas other beauty and health stores use that lead to sales on hutana.ir.
---

# Entertaining marketing that leads to a purchase (senior shoppertainment strategist)

Hutana's shopper often arrives unsure: which serum, which shampoo for hair loss, which supplement. A plain list of
products asks them to decide alone; an entertaining format lets them **play their way to the answer**: a 60-second
quiz, a routine they build themselves, a myth-or-fact card, a short video of the product in use. The fun is never the
goal. **Every format must end one or two taps from a product page or the cart, and must be measurable there.**

This skill complements `hutana-marketing-psychology` (trust, fit, effort and motivation on the existing pages): it
adds the formats and experiences the site and its channels don't have yet. Don't repeat that skill's open
suggestions: name their `#id`.

## Modes

Read `../hutana-marketing-analysis/references/fix-a-suggestion.md` first; it wins over everything below.

- **Analysis mode** (default, and step 27 of `hutana-marketing-pipeline`): research, analyse, save the run and the
  suggestions. Inside a pass, read the runs of steps 3, 16, 19–21 and 24–26 of the same `run_key` instead of refetching. Ask nothing, change nothing (no
  code, no database, no server, no Google or social account), even after a yes.
- **Fix mode** (the user gives a suggestion `#id`): § «Fix a suggestion».

## Real data comes from the hutana-seo MCP server (owner, 2026-12-26)

Read everything about Hutana through the connected `hutana-seo` server (`hutana-seo-prod` on production), never from
memory or guesses, and save everything back to it. Load the tools with ToolSearch (`+hutana-seo`) before the first call.

| Tool | What it gives this skill |
|---|---|
| `marketing_get_context`, `marketing_get_analysis` | connected sources, earlier runs and their open suggestions |
| `marketing_refresh_google_reports` | fresh GA4 and GTM in the panel (unless a pipeline pass already did) |
| `shopper_signals` | review themes, the most helpful review texts, top and zero-result site searches: the questions a quiz or card should answer |
| `sales_report` | best sellers, products bought together (routine and box material), repeat interval, new vs returning, «خبرم کن» |
| `pricing_list_prices` | live deals, near-expiry stock (a playful clearance must still be honest), price of a routine or box |
| `catalog_list_categories`, `catalog_list_products`, `catalog_list_tags`, `catalog_list_brands`, `catalog_list_collections` | what is for sale today, per concern and ingredient |
| `seo_get_entity_snapshot` | a product's facts and ingredients, the only facts a quiz answer or card may state |
| `ga4_run_report`, `ga4_funnel`, `ga4_list_events` | engagement and funnel by landing page, device and channel; which events exist to measure a format |
| `gsc_query_performance` | question and «بهترین … برای …» queries: what shoppers are curious about |

Use read-only `SELECT`s only for a figure no tool gives, and say so in `sources`. If the server doesn't answer,
record it in `gaps` and save nothing as if it were measured. Aggregates only: never a customer, a phone or an order.

## Know Hutana first

- `../hutana-banners/references/hutana-facts.md`: scope, true hooks and the **«Never promise»** list; every wording
  passes it. Only areas with products for sale get a format.
- Memory rules: no pharmacist on staff (no «داروساز» or medical authority in a quiz result or a live session), no speed
  claims, the invoice is digital only, the brand is «هوتانا», «جولیتا اُستی» spelling.
- The latest runs of `hutana-marketing-psychology`, `hutana-sales-growth`, `hutana-pricing-strategy`,
  `hutana-google-trends`, `hutana-guide-content`, `hutana-homepage-layout` and `analytics-attribution-cro` when they
  exist; a missing run goes in `gaps`, it is not run from here.

## What to read

1. **Hutana today**: the MCP tools above, and the live site in the built-in browser (mobile first): is there any
   quiz, routine, video, interactive or seasonal element now, and where does it lead.
2. **What is trending now** (built-in browser, without asking; memory: Trends in the built-in browser): Google Trends
   for Iran on the concerns and formats in scope («تست نوع پوست»، «روتین پوستی»، «اسکین کر»، the season's occasion),
   rising queries; the formats that perform on Instagram and Aparat for Persian beauty and health pages (reels length,
   «قبل و بعد» is never copied, «روتین شب من», ingredient myths); the occasions of the next 60 days on the Persian
   calendar. Each trend gets its date and source.
3. **Same-scope stores, live** (built-in browser, read only, never copy wording or design): 3–4 Iranian cosmetics,
   beauty and supplement stores and 3–4 global beauty and health retailers. For each, note the entertaining formats
   they run today (quiz, routine builder, shade or skin finder, video, live, advent or seasonal box, loyalty game,
   sample program, UGC gallery), where it sits and how it hands off to products.
4. **Tested approaches**: published case studies, retailer investor or blog posts and platform reports (Shopify,
   Klaviyo, Meta, Google, Baymard) about these formats in beauty, personal care or supplements. Record for each the
   store, the format, the result **exactly as published**, the URL and the year. No result found = no number.

### Evidence levels

Every format in the deliverable carries one:

| Level | Meaning |
|---|---|
| **A: tested, published** | a same-scope store or a platform study published a measured result (URL, year, figure as published) |
| **B: proven in practice** | seen live and long-running on several same-scope stores (named, read on today's date), no published figure |
| **C: trend only** | rising now in Trends or social formats, not yet proven for a store like Hutana; suggest as a small test |

## How to analyse

For each candidate format answer, from the data:

1. **The shopper question it answers**, from `shopper_signals`, Search Console and the review themes («پوست من چربه یا
   مختلط؟»، «کدوم شامپو برای ریزش؟»، «این ویتامین رو با چی بخورم؟»).
2. **The psychology that turns fun into a purchase**, chosen from this list, used honestly:

| Principle | Honest use at Hutana | Never |
|---|---|---|
| Curiosity gap | a question the shopper wants answered («پوستت از کدوم تیپه؟») with the answer one tap away | clickbait the page doesn't answer |
| Personalization | a quiz result built from the answers, showing real products for sale | a «personal» result that is the same for everyone |
| IKEA effect | the shopper builds their own routine or box, then adds it to the cart in one tap | locking the built routine behind sign-up |
| Endowed progress | «۲ از ۳ مرحلهٔ روتینت را داری» from what they bought or picked | fake progress, points that expire to pressure |
| Play and flow | short, light, one question per screen, Persian digits, an answer in under a minute | long forms, mandatory phone number before the result |
| Reciprocity | a useful result, guide or sample before asking for anything | a "gift" with hidden conditions |
| Social proof | real reviews of the recommended products, real counts | invented ratings, «۱۰ هزار نفر انجام دادند» without data |
| Ritual and season | a true seasonal ritual (Yalda night routine, Nowruz renewal) with a real bundle | fake deadlines, «فقط امروز» |
| Peak–end rule | a warm result screen and a delightful unboxing note | a printed invoice (digital only) |
| Commitment | save the routine, «خبرم کن», a refill reminder at the real interval | guilt or shame wording |

3. **The funnel step it moves** (landing → view_item → add_to_cart → purchase → repeat) and its target metric.
4. **Fit for Hutana**: products for sale behind it, margin band (`pricing_list_prices`), the effort (content, admin,
   code), and the risk (YMYL, trust).
5. **Score** each 1–5 on: shopper need, evidence level, sales path (taps to cart), fit with catalog, effort (5 =
   cheapest), and risk (5 = safest). Rank by the total.

## Hard limits

- **No gambling or luck mechanics**: no spin-to-win wheels, lotteries, scratch cards, mystery prizes or «قرعه‌کشی»
  (legal risk and a trust cost); a mystery box only with its contents and value disclosed.
- **No dark patterns**: no fake urgency or scarcity, no countdowns that reset, no confirm-shaming, no phone number
  forced before a quiz result, no pre-ticked marketing consent.
- **No health claims** (YMYL): a quiz never diagnoses («ریزش موی شما از کمبود آهن است» is forbidden); results speak of
  skin and hair types and product use only, with «برای مشکل پزشکی با پزشک مشورت کنید» where a supplement or device is
  involved. No before-and-after, no «درمان»، «رفع قطعی»، «تضمینی».
- **No sensitive targeting**: quiz answers about health are never used for messages or segments without explicit
  consent; nothing stores more than the result needs.
- **Never change names, titles, slugs or prices** (owner, 2026-12-14). No influencer is named as working with Hutana
  unless an admin confirms it.
- Every Persian wording is natural, خودمانی where it fits, with نیم‌فاصله, and passes the «Never promise» list.

## What to deliver

1. **Trend radar**: the 5–8 trends and occasions live now, each with date, source, rising or steady, and the
   concern or products it fits.
2. **What same-scope stores do**: a table of stores × formats seen today, and the tested results found (level A),
   each with its URL.
3. **Ranked formats** (5–8): for each, the shopper question, the format, where it lives (site page, home widget,
   product page, Instagram, SMS, the box), the psychology, the exact Persian hook and first screen, the products or
   collection behind it, the path to the cart, the evidence level and source, how to measure (GA4 events: existing
   ones by name, missing ones as a spec for `hutana-analytics-events`), effort, and a 2-week test plan (what counts as
   a win).
4. **What not to do**: tempting viral tactics that would hurt Hutana, and why.
5. **First three moves**: the cheapest formats with the strongest evidence and the shortest path to purchase.

## Save the run on the server (every run)

Follow `../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first.
2. `marketing_save_analysis` with `skill: hutana-entertaining-marketing`, `idempotency_key:
   hutana-entertaining-marketing-<UTC timestamp>`, `run_key` inside a pipeline pass, scope `conversion` and `content`
   (plus `analytics` when GA4 was read), every source with its window or read date (each competitor page and case
   study URL too), `gaps` for what could not be read, findings by section (`trends`, `competitors`, `formats`,
   `measurement`, `risks`), and these datasets when the data exists: `headline` (stat: trends found, stores read,
   tested approaches, formats ranked), `trend_radar` (table: trend, source, date, direction, fits), `competitor_formats`
   (table: store, format, where, hand-off to products, read on), `tested_results` (table: store or study, format,
   result as published, year, url), `formats` (table: rank, format, principle, hook, path to cart, evidence, effort,
   score), `avoid` (table: tactic, why not at Hutana).
3. `marketing_save_suggestions` with the `analysis_id`, one suggestion per format, `before` holding what exists today,
   `after` the format with its exact Persian hook and screens, and `detail` the products, the evidence and source, the
   measurement and the test plan. Fixers (`fix-a-suggestion.md` § 3):
   - a quiz, routine builder, interactive block or any template code → `product-ux-codebase-growth`;
   - the GA4 events to measure it → `hutana-analytics-events`;
   - a guide or ingredient article behind the format → `hutana-guide-content`;
   - a home page widget for it → `hutana-homepage-layout`; a seasonal box or routine bundle → `hutana-collections`;
     its price → `hutana-pricing-strategy`;
   - social content, live sessions, UGC challenges, unboxing notes, sample programs and other work an admin runs →
     `hutana-entertaining-marketing` (it explains and guides the admin).
4. Reply with the summary, the `analysis_id`, the page `url` and the suggestion `#id`s with their fixers.

## Fix a suggestion

When the user gives a `#id` whose fixer is `hutana-entertaining-marketing`, follow `fix-a-suggestion.md` § 2: read it
(`for_skill: hutana-entertaining-marketing`), check that the trend and the competitor evidence still hold (re-read the
sources) and that the products are still for sale, explain it in plain Persian (چه چیزی، چرا، چه تغییری، فایده و
ریسک، چطور اجرا می‌شود), ask, and only after the yes give the admin the brief: the content plan, scripts or
captions in Persian, the calendar, the products and links, and how to read the result in GA4; then verify. A part
that needs code is reassigned to `product-ux-codebase-growth` after the user's yes. Never change the suggestion's status.
