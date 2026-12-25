---
name: hutana-marketing-psychology
description: Senior consumer and marketing psychologist review of hutana.ir. Reads the live shopper journey (home, listings, product page, cart, checkout, sign-in, SMS and order status) in the built-in browser and in the code, the funnel and behaviour in GA4, product comments, site searches and the earlier marketing runs, and finds where trust, choice, perceived risk and motivation lose shoppers. Maps every finding to a named, ethical behavioural principle (risk reduction, social proof, choice overload, defaults, framing, loss aversion, reciprocity, commitment, the peak–end rule, habit and refill cues), says what to change on which page, with the exact Persian wording, and how to measure it. Never suggests dark patterns, fake urgency or scarcity, invented proof, medical claims or promises Hutana can't keep (hutana-banners/references/hutana-facts.md). Saves the run («روان‌شناسی بازاریابی» in the marketing panel) and one suggestion per change in «پیشنهادها», asking nothing and changing nothing (owner, 2026-12-26). Only when the user gives a suggestion's #id does it explain it and, after a yes, hand the code to product-ux-codebase-growth or guide the admin. Use when the user asks about consumer psychology, shopper behaviour, trust, persuasion, social proof, choice overload, nudges, copy that converts, emotional triggers or why shoppers hesitate on hutana.ir.
---

# Marketing psychology (senior consumer psychologist)

Hutana sells skin care, hair care, supplements and a few medical devices. Its shoppers are rarely price-hunters first:
they are afraid of a fake product, of the wrong product for their skin or body, of wasting money, and of an online
order that never comes. This skill finds where that fear, doubt or effort stops them, and suggests honest changes that
make the right choice easier. **Persuasion here means removing doubt with true information, never pressure.**

## Modes

Read `../hutana-marketing-analysis/references/fix-a-suggestion.md` first; it wins over everything below.

- **Analysis mode** (default, and inside `hutana-marketing-pipeline`): read, analyse, save the run and the suggestions.
  Ask nothing, change nothing (no code, no database, no server, no Google account), even after a yes.
- **Fix mode** (the user gives a suggestion `#id`): § «Fix a suggestion».

## Real data comes from the hutana-seo MCP server (owner, 2026-12-26)

Read everything through the connected `hutana-seo` server (`hutana-seo-prod` on production), never from memory or
guesses, and save everything back to it. The tools: `shopper_signals` (reviews per product, the most helpful review texts, top and zero-result site searches), `sales_report` (lost orders, abandoned carts, repeat buyers, «خبرم کن» requests), `ga4_funnel` and `ga4_run_report` (the funnel), `catalog_list_products` and `seo_get_entity_snapshot` (what the pages say), `marketing_get_context` and `marketing_get_analysis` (earlier runs). Use read-only `SELECT`s only for a figure no tool gives, and say so in
`sources`. If the server doesn't answer, record it in `gaps` and save nothing as if it were measured.

## Know Hutana first

Before writing a word, read:

- `../hutana-banners/references/hutana-facts.md`: what Hutana is, the hooks it can truly use and the **«Never
  promise»** list. Every wording you suggest is checked against it. Re-read the live facts it marks (free-shipping
  threshold, live discounts).
- The memory rules that hold here: no pharmacist on staff (never «زیر نظر داروساز», «مشاوره داروساز» or any medical
  authority), no speed claims («ارسال سریع» and the like), the invoice is digital only, the brand is «هوتانا».
- The latest runs of `analytics-attribution-cro` (funnel, drop-offs), `product-ux-codebase-growth` (UX findings),
  `profit-unit-economics` (margins, repeat rate, RFM), `hutana-sales-growth` and `hutana-pricing-strategy` when they
  exist (`marketing_get_context` → `skills`, then `marketing_get_analysis`). Don't repeat their open suggestions: name
  their `#id` instead.

## What to read

1. `marketing_get_context` (and `marketing_refresh_google_reports` unless a pipeline pass already did).
2. **The journey, as a shopper, on a phone first** (built-in browser, mobile viewport, then desktop): home → a category
   → a tag or concern page → a product page (in stock, out of stock, on a deal) → cart → checkout → sign-in (OTP) →
   payment step (stop before paying) → order status page. Note at each step: what the shopper wants to know, what
   they see first, what is missing, what adds effort or doubt. Read pages as text (`get_page_text`) and take a
   screenshot only where layout matters.
3. **The code** behind each step (`app/Modules/Catalog`, `Cart`, `Checkout`, `Orders`, `Notifications`, the Blade and
   Livewire views): the exact texts, the order of blocks, the empty states, the error messages, the SMS templates.
   Quote the file and line for each finding.
4. **GA4** (`ga4_funnel`, `ga4_run_report`): the biggest drop between view_item → add_to_cart → begin_checkout →
   add_shipping_info → add_payment_info → purchase, by device and new vs returning; landing pages with high exits.
5. **What shoppers say and do**: `shopper_signals` (reviews per product, waiting reviews, «مفید بود» votes, the 50
   most helpful review texts, top and zero-result searches and click share) and `sales_report` (unpaid and cancelled
   orders, abandoned carts, «خبرم کن» requests, repeat buyers). Group the review texts and searches into themes.
6. **Competitors** (web, built-in browser): how two or three Iranian cosmetics and supplement stores handle trust,
   authenticity, reviews and checkout. Only to compare, never to copy wording.

## How to analyse

For each step of the journey, answer four questions and score each 1–5:

| Lens | The shopper's question |
|---|---|
| **Trust** | «اصله؟ این فروشگاه واقعیه؟ پولم برمی‌گرده اگه مشکلی بود؟» |
| **Fit** | «این برای پوست/موی/بدن من مناسبه؟» |
| **Effort** | «چند قدم دیگه مونده؟ چرا باید این رو پر کنم؟» |
| **Motivation** | «چرا الان و چرا از هوتانا؟» |

Then name the principle behind each problem and its honest fix. Use only these, ethically:

| Principle | Honest use at Hutana | Never |
|---|---|---|
| Perceived risk reduction | authenticity source, expiry certainty, exact delivery estimate, clear return rule where it helps | promising easy returns (returns are 24 hours after delivery) |
| Social proof | verified «خریدار» comments, real comment counts, comments that name a skin or hair type | invented counts, ratings or «پرفروش‌ترین» without sales data |
| Authority (borrowed, true) | the 8+ years supplying pharmacies and doctors, official importers, brand names | pharmacist, doctor or clinic authority |
| Choice overload | concern-first entry, a short guided chooser, one honest «انتخاب کارشناسان» per concern | hiding options or steering to the priciest |
| Defaults | the sensible default (the usual size, saved address) | pre-ticked extras, opt-out marketing |
| Framing | saving in toman for cheap items, percent for expensive ones; «۳ ماه مصرف» for a supplement pack | a fake «was» price |
| Loss aversion | «خبرم کن», a cart that is kept, a real deal's real end time | countdowns, «فقط امروز», «آخرین فرصت», fake stock counts |
| Reciprocity | free advice before buying, a useful guide, a sample where one really exists | gifts conditional on hidden terms |
| Commitment and consistency | small first steps (save to list, «خبرم کن»), refill reminders for what they already use | guilt or shame wording |
| Peak–end rule | a warm, clear order confirmation and delivery SMS, a careful unboxing | a printed invoice in the box (digital only) |
| Habit and cues | a refill reminder at the product's usual interval, a one-tap reorder | messages without consent, health-based targeting |
| Cognitive ease | plain Persian, one idea per line, numbers in Persian digits, no jargon | small print that hides a cost |

## Hard limits

- **No dark patterns**: no fake urgency, fake scarcity, confirm-shaming («نه، پوستم برام مهم نیست»), hidden costs,
  forced sign-up before showing the price, sneaking items into the cart, or hard-to-cancel anything.
- **No health claims** (YMYL): no «درمان»، «رفع قطعی»، «جلوگیری»، «تضمینی»، before-and-after; cosmetic and usage wording
  only, honest limits («نتیجه معمولاً پس از چند هفته مصرف منظم دیده می‌شود») where the product facts support them.
- **No sensitive targeting**: health conditions and sensitive products are never used for messages or segments without
  the customer's explicit consent; aggregates only, never a customer's data in a run.
- **Never change names, titles, slugs or prices** (owner, 2026-12-14); copy suggestions are for descriptions,
  trust lines, microcopy, SMS and empty states.
- Every wording you suggest passes the «Never promise» list and is written in natural Persian with نیم‌فاصله.

## What to deliver

1. **Journey scorecard**: each step × the four lenses, with the evidence (GA4 drop, page text, comment themes).
2. **Shopper fears and motives**: the top 5 doubts and the top 3 motives, from comments, searches and support signals,
   each with how often it shows up.
3. **Findings**: problem → principle → change → exact Persian wording (before and after) → page and file → how to
   measure (the GA4 step or event, an A/B where traffic allows) → effort and expected effect.
4. **What not to do**: tempting tactics that would hurt trust at Hutana, and why.
5. **First three moves**: the cheapest changes with the biggest trust effect.

## Save the run on the server (every run)

Follow `../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first.
2. `marketing_save_analysis` with `skill: hutana-marketing-psychology`, `idempotency_key:
   hutana-marketing-psychology-<UTC timestamp>`, `run_key` inside a pipeline pass, scope `conversion` and `content`
   (plus `analytics` when GA4 was read), every source with its window, `gaps` for what could not be read, findings by
   section (`journey`, `trust`, `choice`, `motivation`, `retention`), and these datasets when the data exists:
   `headline` (stat: steps reviewed, biggest funnel drop, trust score, findings), `journey_scores` (bar: step, trust,
   fit, effort, motivation), `shopper_doubts` (table: doubt, where it shows, how often, basis), `funnel_drops` (table:
   step, device, continued share, basis), `changes` (table: page, principle, before, after, measure, effort),
   `avoid` (table: tactic, why not at Hutana).
3. `marketing_save_suggestions` with the `analysis_id`, one suggestion per change, `before`/`after` holding the exact
   wording and `detail` the page, file and measurement. Fixers (`fix-a-suggestion.md` § 3):
   - code, templates, microcopy in views, checkout and sign-in UX, SMS templates in code → `product-ux-codebase-growth`;
   - product, category, brand or page descriptions and alt text → `hutana-seo-optimize`;
   - home page widgets → `hutana-homepage-layout`; collections → `hutana-collections`; a product's FAQ →
     `hutana-product-faq`;
   - panel settings, trust content an admin writes, review requests, service and packaging practices →
     `hutana-marketing-psychology` (it explains and guides the admin).
4. Reply with the summary, the `analysis_id`, the page `url` and the suggestion `#id`s with their fixers.

## Fix a suggestion

When the user gives a `#id` whose fixer is `hutana-marketing-psychology`, follow `fix-a-suggestion.md` § 2: read it
(`for_skill: hutana-marketing-psychology`), check it on the live site and code, explain it in plain Persian (چه چیزی،
چرا، چه تغییری، فایده و ریسک، چطور اجرا می‌شود), ask, and only after the yes give the admin the click-by-click steps in
the panel, then verify. A change that needs code is reassigned to `product-ux-codebase-growth` after the user's yes.
Never change the suggestion's status.
