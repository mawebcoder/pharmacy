---
name: google-stack-data-gatherer
description: Queries all connected Google marketing and telemetry tools (Search Console, GA4 and Google Tag Manager) one by one in read-only mode, accounting for data lag, quotas, and cross-tool discrepancies. Use whenever gathering Google data for an audit or growth plan.
---

# Google Stack Data Gatherer (Read-Only)

Collect clean, auditable snapshots from every connected Google tool **one by one**.

## Analysis only: suggestions, no questions (owner, 2026-12-18)

This skill always runs in analysis mode (`../hutana-marketing-analysis/references/fix-a-suggestion.md` § 1), alone or
inside `hutana-marketing-pipeline`, and **that rule wins over every «ask» or «wait» below**: its only writes are its
run and its suggestions on «پیشنهادها»; it never changes the server, the site, the code, the database or a Google
account, and never asks the user anything (no permission, list to confirm, choice or missing source). It decides
from the data and says why in its run, and puts what it cannot read in `gaps` with what the user can do
(`../hutana-marketing-analysis/references/save-run.md` → «Sources the agent cannot read»). A suggestion it saves is applied only when the user gives its
`#id` to the fixing skill, which explains it and asks before applying.

## Rules
* **One-by-One Reporting:** Run and report each tool check sequentially. If a tool, MCP server, or account is not available in the current environment, mark it `Not available` with what the user can do and go on, without asking (`../hutana-marketing-analysis/references/save-run.md` → «Sources the agent cannot read»).
* **Read-Only Only:** Never call write, mutate, create, update, delete, publish, or submit endpoints during data gathering.
* **Respect Data Lag & Quotas:** Exclude the most recent ~3 days in GSC performance comparisons, note GA4 reporting lag/thresholding/sampling if present, and stay within URL Inspection rate limits.

## Sequential Tool Checklist
1. **GSC — Properties:** List verified properties, identify the primary canonical property, and flag duplicate/split URL-prefix or protocol properties.
2. **GSC — Sitemaps:** Report sitemap URLs, status, last downloaded date, submitted vs. indexed counts, and errors/warnings.
3. **GSC — Search Performance (Queries):** Compare the last 28 complete days vs. prior 28 days (and YoY if available). Surface top drivers, striking-distance queries (pos 4–15), high-pos/low-CTR queries, declines, brand vs. non-brand split, and generative AI/overview visibility if exposed.
4. **GSC — Search Performance (Pages):** Surface top landing pages, declining pages, low-yield/zero-click bloat, and multi-URL keyword cannibalization.
5. **GSC — Search Performance (Dimensions):** Break down by `device`, `country`, and `searchAppearance` (rich results, AI/Discover/News surfaces).
6. **GSC — URL Inspection:** Inspect priority URLs (winners, losers, cannibalized, or unindexed money/content URLs) for index verdict, canonical alignment, last crawl, and rich results.
7. **GA4 — Events & Key Events:** `ga4_list_events` (events received, key events, key events never received) and `ga4_realtime` (is data arriving now).
8. **GA4 — Traffic, Landing Pages & Funnels:** `ga4_run_report` with `compare: previous` for sessions, engaged sessions and engagement rate by `date`, `sessionDefaultChannelGroup`, `sessionSourceMedium` and `landingPage`; `ga4_funnel` for view_item → purchase drop-off.
9. **GA4 — E-Commerce / Conversion Value:** `ga4_run_report` for purchases, revenue and average order value by channel and landing page, and items (`itemName`, `itemBrand`) viewed, added and purchased. Amounts are toman labelled USD. The full GA4 pass with its datasets is `../analytics-attribution-cro/references/ga4-pass.md`; here save the raw figures only.
10. **GTM — Accounts, Containers & Workspaces:** List GTM accounts, containers (Web, Server-side, app), active workspaces, and last published container version/date.
11. **GTM — Tags, Triggers, Variables & Consent:** Audit active/paused tags (GA4 config/events, third-party pixels), firing triggers, custom variables, and Consent Mode / tag-firing conflicts (flagging duplicate tags, unattached triggers, or deprecated tags).
12. **GA4 + GTM + GSC Reconciliation:** Cross-check GTM conversion tags against GA4 key events and GSC organic clicks to spot missing conversions, double-firing tags, or broken attribution.

## Save the run on the server (every run)

Every run of this skill ends by saving it on the server, so its page in the admin's marketing panel
(«بازاریابی» → داده‌های گوگل, `/admin/marketing/skills/google-stack-data-gatherer`) shows the new data. Follow
`../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first (connected sources, Search Console snapshot ids, earlier runs), then
   `marketing_refresh_google_reports` without asking, with `search_console: true` (this skill is the pipeline's first
   step, so it refreshes the GA4 pages, «کانتینر زنده» and the 28-day Search Console snapshot for the whole pass).
2. After the checks above, `marketing_save_analysis` with `skill: google-stack-data-gatherer`, `idempotency_key:
   google-stack-data-gatherer-<UTC timestamp>`, `run_key` when a `hutana-marketing-pipeline` pass gave you one, the areas (search, technical, analytics, local), every
   source read with its window and `captured_at`, every unavailable source in `gaps`, the findings by section (observed
   or assumption), and these datasets when the data exists: `headline` (stat: clicks, impressions, CTR, position, sitemap URLs), `daily_clicks` (line: date, clicks, impressions), `top_queries` (table), `top_pages` (bar: path, clicks, impressions), `devices` (pie: device, clicks), `countries` (table), `sitemaps` (table: path, submitted, errors, warnings, last read), `url_inspection` (table: path, verdict, coverage, canonical match, last crawl), `ga4_headline` (stat: users, sessions, engagement rate, purchases, revenue), `ga4_daily` (line: date, sessions, purchases), `ga4_channels` (bar: channel, sessions, purchases, revenue), `ga4_events` (table: event, events, users, key event), and one `tool_status` table (check number, tool, status: done / Not available).
3. Suggestions: no suggestions (it only gathers). When it makes them, `marketing_save_suggestions` with the `analysis_id` from step 2; they stay
   `proposed`.
4. Reply with the short summary, the `analysis_id` and the page `url`. If the server is not reachable, say so and keep
   the payload as JSON in the scratchpad; never claim it was saved.
