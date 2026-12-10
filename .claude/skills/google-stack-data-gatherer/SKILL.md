---
name: google-stack-data-gatherer
description: Queries all connected Google marketing and telemetry tools (Search Console, GA4, Google Tag Manager, Google Ads, Google Business Profile, and Merchant Center) one by one in read-only mode, accounting for data lag, quotas, and cross-tool discrepancies. Use whenever gathering Google data for an audit or growth plan.
---

# Google Stack Data Gatherer (Read-Only)

Collect clean, auditable snapshots from every connected Google tool **one by one**.

## Rules
* **One-by-One Reporting:** Run and report each tool check sequentially. If a tool, MCP server, or account is not available in the current environment, state `Not available` and move to the next check.
* **Read-Only Only:** Never call write, mutate, create, update, delete, publish, or submit endpoints during data gathering.
* **Respect Data Lag & Quotas:** Exclude the most recent ~3 days in GSC and GBP performance comparisons, note GA4 reporting lag/thresholding/sampling if present, and stay within URL Inspection rate limits.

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
11. **GTM — Tags, Triggers, Variables & Consent:** Audit active/paused tags (GA4 config/events, Google Ads conversion/remarketing, third-party pixels), firing triggers, custom variables, and Consent Mode / tag-firing conflicts (flagging duplicate tags, unattached triggers, or deprecated tags).
12. **GA4 + GTM + GSC Reconciliation:** Cross-check GTM conversion tags against GA4 key events and GSC organic clicks to spot missing conversions, double-firing tags, or broken attribution.
13. **Google Ads — Accounts, Campaigns & Search Terms:** Inspect active/paused campaigns, spend, conversions, CPA, ROAS/conversion value, policy/disapproval status, top search terms, negative/wasted spend terms, and landing-page conversion performance.
14. **Google Business Profile (GBP) — Locations & Listing Health:** List accounts/locations, primary & secondary categories, business hours, website/phone/address attributes, verification status, and NAP consistency against the website.
15. **GBP — Reviews, Posts & Local Performance:** Inspect average rating, review count, unanswered reviews, recurring review sentiment/keywords, recent local posts, and Search/Maps impressions, calls, direction requests, website clicks, and local discovery search terms.
16. **Google Merchant Center — Feed & Product Diagnostics:** Check connected merchant accounts, feed status, approved vs. disapproved/limited products, healthcare/pharmacy policy flags, GTIN/price/availability mismatches, and free-listing vs. Shopping visibility.

## Save the run on the server (every run)

Every run of this skill ends by saving it on the server, so its page in the admin's marketing panel
(«بازاریابی» → داده‌های گوگل, `/admin/marketing/skills/google-stack-data-gatherer`) shows the new data. Follow
`../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first (connected sources, Search Console snapshot ids, earlier runs).
2. After the checks above, `marketing_save_analysis` with `skill: google-stack-data-gatherer`, `idempotency_key:
   google-stack-data-gatherer-<UTC timestamp>`, `run_key` when a `hutana-marketing-pipeline` pass gave you one, the areas (search, technical, analytics, paid, local, feed), every
   source read with its window and `captured_at`, every unavailable source in `gaps`, the findings by section (observed
   or assumption), and these datasets when the data exists: `headline` (stat: clicks, impressions, CTR, position, sitemap URLs), `daily_clicks` (line: date, clicks, impressions), `top_queries` (table), `top_pages` (bar: path, clicks, impressions), `devices` (pie: device, clicks), `countries` (table), `sitemaps` (table: path, submitted, errors, warnings, last read), `url_inspection` (table: path, verdict, coverage, canonical match, last crawl), `ga4_headline` (stat: users, sessions, engagement rate, purchases, revenue), `ga4_daily` (line: date, sessions, purchases), `ga4_channels` (bar: channel, sessions, purchases, revenue), `ga4_events` (table: event, events, users, key event), and one `tool_status` table (check number, tool, status: done / Not available).
3. Suggestions: no suggestions (it only gathers). When it makes them, `marketing_save_suggestions` with the `analysis_id` from step 2; they stay
   `proposed`.
4. Reply with the short summary, the `analysis_id` and the page `url`. If the server is not reachable, say so and keep
   the payload as JSON in the scratchpad; never claim it was saved.
