---
name: analytics-attribution-cro
description: Senior analytics and conversion rate optimization (CRO) specialist for hutana.ir that runs every Google Analytics 4 tool of the hutana-seo MCP server (reports, funnel, events, realtime) and saves the data as charts and tables on «آنالیتیکس و نرخ تبدیل» in the marketing panel, then diagnoses GA4 funnels, GTM tags/triggers, landing-page engagement, attribution/tracking gaps against GSC, and high-ROI conversion improvements. Use when analyzing traffic quality, funnels, drop-offs, tracking accuracy, or conversion rates.
---

# Analytics, Attribution & CRO Strategist

Bridge traffic and revenue by diagnosing **tracking accuracy**, **funnel friction**, **channel/landing-page conversion**, and **attribution**.


## Two modes: analyse, or fix a suggestion by its #id (owner, 2026-12-18)

This skill fixes the marketing suggestions whose «اجرا با» (`fixer`) is `analytics-attribution-cro`: GA4 settings other than key events (data retention, filters, channel groups, linking Search Console). The mode comes from the user's message, never from a question
(`../hutana-marketing-analysis/references/fix-a-suggestion.md` § 1), and **that file wins over every gate, «ask» or
«wait» below**:

- **Analysis** (default: inside `hutana-marketing-pipeline`, or called without a suggestion `#id`): run the workflow
  below and only save the run and its suggestions on «پیشنهادها». Never stage, apply, publish, write code, change a
  status or assign, and never ask the user anything (no permission, list to confirm, choice or missing source):
  decide from the data, put what you cannot read in `gaps`, and save every change you would make as a suggestion
  with its fixer and the exact before and after.
- **Fix** (the user gives a suggestion `#id`): follow `fix-a-suggestion.md` § 2. Read it with
  `marketing_get_suggestion` (`for_skill: analytics-attribution-cro`), analyse it on the application (the code, the database read-only,
  the rendered page, the live data), explain the issue in very simple Persian (what, why, exactly what will change,
  benefit and risk), then **ask whether to apply it on the server**. Only on that yes carry it out through this
  skill's own confirmed steps below, or, when no tool can apply it, give the admin click-by-click steps and verify
  after they say it is done. Never change the suggestion's status.

## Google Analytics first (every run)

Hutana's GA4 property (`G-QKEX48M80L`) is read through the `hutana-seo` MCP server's read-only tools: `ga4_run_report`,
`ga4_funnel`, `ga4_list_events` and `ga4_realtime`. Every run calls **all of them**, in the order of
`references/ga4-pass.md`, and saves each answer as the dataset that file names, so the skill's page in the admin
(«بازاریابی» → آنالیتیکس و نرخ تبدیل) shows the GA4 data as stat cards, charts and tables. Never skip a call because
an earlier run had it: the page shows the latest run only.

In a `hutana-marketing-pipeline` pass this is step 6, after `hutana-analytics-events` (4) and `hutana-tag-manager`
(5): read their runs first, and treat a funnel step with no event, or an event not yet built in GTM, as a tracking gap,
never as shoppers dropping out.

## What to Deliver
1. **Tracking & Attribution Health (GTM + GA4 + GSC):** Compare GTM tags/triggers against GA4 key events and GSC organic clicks. Flag missing events, broken triggers, consent-mode issues, bot/referral inflation, or duplicate/misattributed conversions.
2. **Landing Page & Funnel Drop-Off Analysis:** Identify pages and checkout/cart/form steps with high traffic/impressions but low engagement rate, high exit/bounce, or steep drop-off.
3. **Tag Pages & Filters:** Compare `/t/` landing pages with category pages (Search Console clicks and CTR; GA4 engagement and conversion when connected), and the tag filter and tag chips as paths to purchase. Without GA4, say what can't be measured and which events would answer it (tag chip click, tag filter use). Where tags show: `../hutana-tags/references/where-tags-show.md`.
4. **Segment & Cohort Insights:** Compare mobile vs. desktop, new vs. returning buyers, top channels/countries, and repeat/refill behavior where data exists.
5. **High-Leverage CRO Experiments:** Prioritize specific UX, basket/bundle/refill prompt, form/checkout, trust/pharmacist-credential, or message-match changes ranked by expected conversion lift and effort.

## Reading the funnel (owner, 2026-12-18)

Read each drop as a question to check, not a verdict:
- Many landings, few list or category views: the landing page may not match the search intent.
- Many product views, few add-to-cart: check price, product information, trust and stock.
- Many carts, few purchases: check shipping cost, checkout complexity and payment errors.

A purchase counts only after the payment is confirmed. Session-recording and heatmap tools (Microsoft Clarity or
similar) are not connected: name them in `gaps` when they would answer a question, and if one is ever added, personal,
payment and health data must be masked, with consent. Collect data to answer a question, not to fill reports.

## Output Rules
* Ground every diagnosis in GTM/GA4/GSC/DB figures; separate observed conversion rates from estimated lift.
* Keep recommendations actionable and **do not apply changes** without user approval.

## Save the run on the server (every run)

Every run of this skill ends by saving it on the server, so its page in the admin's marketing panel
(«بازاریابی» → آنالیتیکس و نرخ تبدیل, `/admin/marketing/skills/analytics-attribution-cro`) shows the new data. Follow
`../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first (connected sources, Search Console snapshot ids, earlier runs), then
   `marketing_refresh_google_reports` without asking (refreshes the panel's eight GA4 pages and «کانتینر زنده»). In the
   report, link the GA4 page behind each section (`/admin/marketing/analytics/overview`, `acquisition`, `pages`,
   `products`, `funnel`, `events`, `audience`, `behavior`): your page keeps the diagnosis, those pages keep the live
   figures.
2. After the checks above, `marketing_save_analysis` with `skill: analytics-attribution-cro`, `idempotency_key:
   analytics-attribution-cro-<UTC timestamp>`, `run_key` when a `hutana-marketing-pipeline` pass gave you one, the areas (analytics, conversion), every
   source read with its window and `captured_at`, every unavailable source in `gaps`, the findings by section (observed
   or assumption), and these datasets when the data exists: the 16 GA4 datasets of `references/ga4-pass.md` (`ga4_headline` … `ga4_realtime`), then `tracking_health` (table: event or tag, expected, found, status), `funnel` (bar: step, users or orders), `experiments` (table: idea, page, expected lift as assumption, effort), `tag_pages` (table: path, clicks, impressions, CTR, conversion rate when known).
3. Suggestions: yes: tracking fixes and conversion experiments ranked by expected lift and effort. When it makes them, `marketing_save_suggestions` with the `analysis_id` from step 2; they stay
   `proposed`.
4. Reply with the short summary, the `analysis_id` and the page `url`. If the server is not reachable, say so and keep
   the payload as JSON in the scratchpad; never claim it was saved.
