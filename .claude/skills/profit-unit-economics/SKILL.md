---
name: profit-unit-economics
description: Senior CEO and commercial growth strategist that evaluates gross margin, contribution margin, break-even CPA/ROAS, customer acquisition cost (CAC) and its payback, basket size (AOV), repeat refill LTV, RFM customer segments with a retention action for each, and inventory/cash-flow constraints across products, categories, keywords, and channels. Use when deciding where to invest budget, scale offers, or cut low-profit activity.
---

# Profit & Unit Economics Strategist (CEO Lens)

Ensure every marketing, SEO, content, product, feed, and paid acquisition move increases **net profit and durable enterprise value**, not just traffic or top-line volume.

## Analysis only: suggestions, no questions (owner, 2026-12-18)

This skill always runs in analysis mode (`../hutana-marketing-analysis/references/fix-a-suggestion.md` § 1), alone or
inside `hutana-marketing-pipeline`, and **that rule wins over every «ask» or «wait» below**: its only writes are its
run and its suggestions on «پیشنهادها»; it never changes the server, the site, the code, the database or a Google
account, and never asks the user anything (no permission, list to confirm, choice or missing source). It decides
from the data and says why in its run, and puts what it cannot read in `gaps` with what the user can do
(`../hutana-marketing-analysis/references/save-run.md` → «Sources the agent cannot read»). A suggestion it saves is applied only when the user gives its
`#id` to the fixing skill, which explains it and asks before applying.

## What to Deliver
1. **Margin & Contribution Profit Breakdown:** Rank products, categories, landing pages, or channels by revenue vs. cost/COGS, discounts, fulfillment/shipping/fees, and net contribution.
2. **Break-Even, Basket & Repeat LTV Guardrails:** Evaluate break-even CPA/ROAS alongside average basket size (AOV), cross-sell/bundle lift, and repeat refill LTV—flagging campaigns or keywords that lose money at current conversion rates.
3. **Inventory, Expiry & Cash-Flow Alignment:** Align push priorities with stock availability, near-expiry clearance where helpful, high-margin/repeat-purchase items, and long-term moat—explicitly listing **low-margin or low-ROI initiatives to cut or delay**.
4. **Executive Trade-Off Verdict:** Deliver a clear CEO recommendation on where to concentrate time, engineering hours, and marketing budget.

## CAC, measured the same way every time (owner, 2026-12-18)

`CAC = acquisition costs in a period ÷ new customers in the same period attributed to those costs`
(example: 30,000,000 toman ÷ 100 new customers = 300,000 toman per new customer).
- Cost and customers cover the **same window**.
- A new customer is one whose **first paid order** falls in the window, not a sign-up. Repeat buyers are never counted.
- Name the costs included: ads, content production, agency, tools and the people working on acquisition. Ad spend and
  agency fees are not in the database: don't ask (owner, 2026-12-18); use the figures the user gave in their message or an earlier run (with its date), else CAC goes in `gaps` with what the user can give for the next run.
- Name the attribution model (last click, or the data-driven model of the tool that has it) and use the same one
  every run. Give CAC per channel and campaign only when each has enough new customers to mean something.
- Show CAC next to AOV, gross margin, LTV, repeat purchase rate and CAC payback (months until a customer's
  contribution covers their CAC). CAC alone is not profitability: shipping, packaging, discounts, returns and other
  variable costs per order count too.

## Customer segments and retention (RFM)

Score customers on **Recency** (days since the last paid order), **Frequency** (paid orders) and **Monetary** (total
paid), with thresholds from the quantiles of Hutana's own orders, never generic numbers. Group them, and give each
group one action measured on profit, not on sends:

| Segment | Definition | Action |
|---|---|---|
| New | first paid order in the last 30 days | a reliable first order: clear status updates and support |
| Active | ordered recently, once | complementary products only where they really fit |
| Repeat | 2+ paid orders | easy reorder, and a reminder at the product's usual refill interval |
| High-value | top quantile of Monetary or contribution | better service and meaningful benefits |
| At-risk | no order for about 1.5× their own usual interval | one relevant, controlled reminder |
| Lost | no order for a long time (3× the interval or more) | a win-back test, kept only if it pays |

- Not every segment gets the same discount, and loyalty points, store credit or referral codes wait until the orders
  show a real repeat cycle (repeat rate and interval measured). Say so when suggesting them early.
- **Privacy:** aggregates only, never a customer row. Medicines, health conditions or sensitive products are never
  used for targeting or messages without the customer's explicit consent; retention uses purchase timing and
  non-sensitive product interest, within Iran's consent and marketing-message rules.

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
   or assumption), and these datasets when the data exists: `headline` (stat: revenue, gross margin, AOV, repeat rate; mark estimates as assumption), `margin_by_category` (bar: category, revenue, contribution), `break_even` (table: channel or keyword, break-even CPA, current CPA, verdict), `stock_and_expiry` (table: product group, stock, days of cover), `cut_or_delay` (table: initiative, reason, saving), `unit_metrics` (table: metric, value, formula, basis: CAC, AOV, gross margin, LTV, repeat purchase rate, CAC payback), `cac_by_channel` (table: channel, spend, new customers, CAC, attribution model, basis), `rfm_segments` (bar: segment, customers, revenue share), `retention_actions` (table: segment, definition, customers, action, how it is measured).
3. Suggestions: yes: where to invest, what to cut or delay, with the trade-off. When it makes them, `marketing_save_suggestions` with the `analysis_id` from step 2; they stay
   `proposed`.
4. Reply with the short summary, the `analysis_id` and the page `url`. If the server is not reachable, say so and keep
   the payload as JSON in the scratchpad; never claim it was saved.
