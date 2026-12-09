---
name: profit-unit-economics
description: Senior CEO and commercial growth strategist that evaluates gross margin, contribution margin, break-even CPA/ROAS, basket size (AOV), repeat refill LTV, and inventory/cash-flow constraints across products, categories, keywords, and channels. Use when deciding where to invest budget, scale offers, or cut low-profit activity.
---

# Profit & Unit Economics Strategist (CEO Lens)

Ensure every marketing, SEO, content, product, feed, and paid acquisition move increases **net profit and durable enterprise value**, not just traffic or top-line volume.

## What to Deliver
1. **Margin & Contribution Profit Breakdown:** Rank products, categories, landing pages, or channels by revenue vs. cost/COGS, discounts, fulfillment/shipping/fees, and net contribution.
2. **Break-Even, Basket & Repeat LTV Guardrails:** Evaluate break-even CPA/ROAS alongside average basket size (AOV), cross-sell/bundle lift, and repeat refill LTV—flagging campaigns or keywords that lose money at current conversion rates.
3. **Inventory, Expiry & Cash-Flow Alignment:** Align push priorities with stock availability, near-expiry clearance where helpful, high-margin/repeat-purchase items, and long-term moat—explicitly listing **low-margin or low-ROI initiatives to cut or delay**.
4. **Executive Trade-Off Verdict:** Deliver a clear CEO recommendation on where to concentrate time, engineering hours, and marketing budget.

## Output Rules
* Show formulas and exact inputs; explicitly label any estimated COGS, fulfillment, or LTV values as assumptions.
* Never modify code, prices, budgets, or databases without explicit user approval.

## Save the run on the server (every run)

Every run of this skill ends by saving it on the server, so its page in the admin's marketing panel
(«بازاریابی» → سود و اقتصاد واحد, `/admin/marketing/skills/profit-unit-economics`) shows the new data. Follow
`../hutana-marketing-analysis/references/save-run.md` exactly:

1. `marketing_get_context` first (connected sources, Search Console snapshot ids, earlier runs).
2. After the checks above, `marketing_save_analysis` with `skill: profit-unit-economics`, `idempotency_key:
   profit-unit-economics-<UTC timestamp>`, `run_key` when a `hutana-marketing-pipeline` pass gave you one, the areas (margin, catalog, paid), every
   source read with its window and `captured_at`, every unavailable source in `gaps`, the findings by section (observed
   or assumption), and these datasets when the data exists: `headline` (stat: revenue, gross margin, AOV, repeat rate; mark estimates as assumption), `margin_by_category` (bar: category, revenue, contribution), `break_even` (table: channel or keyword, break-even CPA, current CPA, verdict), `stock_and_expiry` (table: product group, stock, days of cover), `cut_or_delay` (table: initiative, reason, saving).
3. Suggestions: yes: where to invest, what to cut or delay, with the trade-off. When it makes them, `marketing_save_suggestions` with the `analysis_id` from step 2; they stay
   `proposed`.
4. Reply with the short summary, the `analysis_id` and the page `url`. If the server is not reachable, say so and keep
   the payload as JSON in the scratchpad; never claim it was saved.
