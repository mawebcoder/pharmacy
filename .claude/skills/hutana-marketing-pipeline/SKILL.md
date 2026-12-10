---
name: hutana-marketing-pipeline
description: Runs every hutana.ir marketing skill in order, one after another, as one pass: google-stack-data-gatherer, app-db-data-gatherer, search-seo-strategist, analytics-attribution-cro, paid-acquisition-growth, merchant-center-shopping, local-reputation-gbp, profit-unit-economics, product-ux-codebase-growth, hutana-landing-pages, hutana-analytics-events, then hutana-marketing-analysis to bring them together. Each skill saves its own run on the server under one shared run key, so every page of the marketing panel («بازاریابی») is refreshed and «تحلیل‌ها» shows the pass together. Read-only on every live system. Use when the user asks to run all the marketing skills, a full marketing pass, refresh all marketing pages, or the whole pipeline.
---

# Full marketing pass

Runs the twelve marketing skills of hutana.ir **in order**, each building on the ones before it, and saves every run on the
server so all the skill pages in the admin's marketing panel («بازاریابی») show fresh data.

**Read-only on every live system.** The only writes are the marketing records the skills save
(`marketing_save_analysis`, `marketing_save_suggestions`); they never change the site. Never stage or apply tags or
synonyms, never stage GA4 events unless the user asked for it when starting the pass, never change a suggestion's or
an event proposal's status, never change the code, and never touch Google, ads, feeds or the database during the pass.

## Before starting

1. Check the `hutana-seo` MCP server is connected (`hutana-seo-prod` on production): call `marketing_get_context`. If
   it doesn't answer, stop and tell the user to connect it (skill `hutana-seo-mcp-setup`); a pass that cannot save is
   not worth running.
2. Make the pass's key: `pipeline-<UTC timestamp>`, e.g. `pipeline-2026-12-10T08-30-00Z`. Every skill of this pass
   sends it as `run_key`.
3. Tell the user, in one short message, which sources are connected, which are not (from `marketing_get_context`), and
   that the pass runs twelve skills in order and saves each.

## Order

Run each skill by reading its `SKILL.md` and following it fully, including its "Save the run on the server" step with
this pass's `run_key`. Finish one skill (saved, `analysis_id` in hand) before starting the next.

| # | Skill | Why here |
|---|---|---|
| 1 | `google-stack-data-gatherer` | Raw Google data first: Search Console now; GA4, Tag Manager, Ads, Business Profile, Merchant Center once connected. |
| 2 | `app-db-data-gatherer` | Ground truth from the code and database, so later skills cite real routes, counts and figures. |
| 3 | `search-seo-strategist` | SEO and keyword strategy from 1 and 2. |
| 4 | `analytics-attribution-cro` | Runs every GA4 tool and fills its page with the GA4 data, then tracking and conversion, from 1 and 2. |
| 5 | `paid-acquisition-growth` | Paid efficiency against the funnel from 4. |
| 6 | `merchant-center-shopping` | Feed and Shopping against the catalog from 2. |
| 7 | `local-reputation-gbp` | Local listing and reviews against the site's NAP and schema. |
| 8 | `profit-unit-economics` | Puts margins and repeat value on everything above and says what to cut. |
| 9 | `product-ux-codebase-growth` | Turns the technical and UX findings into change specs in the code. |
| 10 | `hutana-landing-pages` | Scores and optimizes the existing landing pages and introduces new ones, from the search strategy in 3, the conversion findings in 4 and the margins in 8. |
| 11 | `hutana-analytics-events` | Which GA4 events the site should send to answer the questions of 4 and 10: what fires today, what GA4 shows, the missing funnel and feature events. Suggest and save the run only (its step 4 pipeline note). |
| 12 | `hutana-marketing-analysis` | Brings the pass together: reads runs 1–11 of this `run_key` (`marketing_get_analysis`), writes the full analysis, with its Google Analytics section, and the prioritized suggestions. |

Reuse, don't refetch: a later skill reads the earlier runs of this pass with `marketing_get_analysis` (their ids are in
`marketing_get_context` → `skills`) and cites them in `sources` (`tool: marketing_get_analysis`,
`reference: analysis <id>`). Fetch again only what an earlier run did not cover.

## When a skill cannot do its job

A skill whose sources are not connected (today: Tag Manager, Google Ads, Business Profile, Merchant Center; GA4 until `GA4_PROPERTY_ID` is set) still
runs and still saves: what it could check from the site, code and catalog, its `gaps`, and one finding saying what the
missing source blocks. It never invents figures. If saving fails, follow the error table in
`../hutana-marketing-analysis/references/save-run.md`; if it still fails, keep that payload as JSON in the scratchpad,
note it, and go on with the next skill.

## Progress and the final reply

Keep the user's task list to one step per skill. After each skill, one line: the skill, saved or not, `analysis_id`.

At the end, reply with:
- the executive summary from step 12 (5–8 bullets: biggest findings and the first three moves);
- a table: skill, `analysis_id`, findings, suggestions, missing sources, page link;
- the «پیشنهادها» link and how many suggestions are waiting, and the events step 11 suggested (staged only on request);
- anything not saved, with the scratchpad path of its payload.

Never say a run was saved unless its tool call answered with an `analysis_id`.
