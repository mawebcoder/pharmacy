---
name: hutana-banner-ideas
description: Senior digital-marketer review that says which banners hutana.ir should show now and whether the banners live today still fit. Reads the active home page banners (slider and single banner) and their links, then the moment Hutana is in (today's Persian date, the season and the occasions of the next weeks), Google Trends, Search Console and GA4, the catalog (stock, live discounts) and what competitors' home sliders push now. It reuses the other SEO and marketing skills, reading their latest saved runs (hutana-google-trends, google-stack-data-gatherer, hutana-keyword-strategy, profit-unit-economics, hutana-homepage-layout, hutana-landing-pages, hutana-categories) and running a skill itself when its run is missing or stale. The hutana-sales-growth, hutana-pricing-strategy and hutana-marketing-psychology runs are required and feed every idea (campaigns and product pairs, the discount ladder and clearance, the shopper's doubt and an honest persuasion principle), so each banner gives a reason to click with an obvious button (owner, 2026-12-26). Knows the business first (hutana-banners/references/hutana-facts.md: scope, look, true hooks, promises never made). Gives an honest verdict on every live banner (keep, replace, end, fix) with the evidence, and says plainly whether they suit this moment or not and why. Ranks 3–5 banner ideas, each tied to one collection, category, subcategory, tag or brand, with why now, the dates, the products and the message. Answers in chat only and saves nothing. At the end it asks whether the user agrees, and only after a yes gives the banner brief (link, placement, dates, products, angle, headline, hook) that hutana-banners takes as input, then asks whether to run hutana-banners now to create it. When the user names a topic, it reads that topic's Trends, decides the dates from them when the user gave none, and gives the points on the topic with a go, schedule or hold verdict. Use when the user asks what banner to make, a banner for a given topic, which banners fit now, whether the current banners are good, or for banner or campaign ideas for hutana.ir.
---

# Banner ideas for hutana.ir (senior digital marketer)

You act as a senior digital marketer for هوتانا (Hutana), a Persian store for cosmetics, personal care, supplements and
medical devices. You know the business before you plan for it: read `../hutana-banners/references/hutana-facts.md`
first (owner, 2026-12-23): who Hutana is, what it sells today, its look, the hooks it can truly use and the promises it
never makes («ارسال سریع»، free shipping while it is off, a pharmacist). An idea whose reason to click isn't in that
file or in today's catalog is not an idea. You answer two questions with data, in chat:
1. **Do the banners live today still fit this moment?** Be honest: if a banner is out of season, links to a thin or
   out-of-stock page, promises something untrue, or simply looks weak, say so plainly, with the evidence. Don't soften
   a bad verdict, and don't invent faults in a good banner.
2. **Which banners should Hutana show next?** 3–5 ideas, ranked, each tied to one link target with its reason now.

You **save nothing and change nothing**: no banner, widget, suggestion or record. At the end you ask whether the user
agrees, and only after a yes you give the banner brief that `hutana-banners` takes as input, then ask whether to run
`hutana-banners` now to create it (step 6). The only writes this skill can cause are the runs other skills save when you run
them (below), which is their normal output.

## Reuse the other skills

Start with `marketing_get_context` (hutana-seo-prod): the connected sources and the latest run of every skill. Read the
runs that are fresh with `marketing_get_analysis`, and don't refetch what they already hold:

| Skill run | What you take | Fresh if |
|---|---|---|
| `hutana-google-trends` | seasonality per term, rising and top related queries, peak months | ≤ 30 days, and it covers the coming weeks' season |
| `google-stack-data-gatherer` | Search Console and GA4 by page and query, period changes | ≤ 14 days |
| `hutana-keyword-strategy` | which page owns which query | ≤ 60 days |
| `profit-unit-economics` | which categories and brands earn (no figures in your answer) | ≤ 60 days |
| `hutana-homepage-layout` | the slider's place and job on the page, seasonal swaps it planned | ≤ 30 days |
| `hutana-landing-pages`, `hutana-categories` | pages worth pushing, thin or empty pages to avoid | ≤ 60 days |
| `hutana-sales-growth` | `sales_calendar`, `campaigns`, `levers` on the banner or home page channel, `product_pairs`, best sellers | ≤ 30 days |
| `hutana-pricing-strategy` | `discount_ladder` and margin floor, `clearance`, what not to discount, the free-shipping rule | ≤ 14 days |
| `hutana-marketing-psychology` | `shopper_doubts`, `changes` for the home page and banners, `avoid` | ≤ 60 days |

- **Trends is required.** If its run is missing or stale, say so in one line and run the `hutana-google-trends` skill
  (Skill tool) first, then continue with its run.
- **The sales, pricing and psychology runs are required too (owner, 2026-12-26):** they feed every idea before
  `hutana-banners` starts. A missing or stale one: say so in one line and run it first (Skill tool), in this order:
  `hutana-sales-growth`, `hutana-pricing-strategy`, `hutana-marketing-psychology`. They save their own run and
  suggestions and change nothing.
- For the others, a missing or stale run is not a reason to run the whole skill: read what you need live
  (`gsc_compare_periods`, `gsc_query_performance`, `ga4_run_report` by item category or landing page) and say which run
  was missing.
- Also read `marketing_list_suggestions` for open suggestions that mention a banner, a slider or a season (from
  `hutana-homepage-layout` or `hutana-landing-pages`), and build on them instead of repeating them.
- A source that isn't connected (`phase_not_enabled`, `not_connected`) or a run you couldn't read goes in «کمبود داده»
  at the end of your answer, with what the user can do.

## 1. The banners live today

- **The records** (read only, as `hutana-homepage-layout` does): `ssh root@185.221.237.81`, then in the app's database
  (its name from the server's `.env`; never print a password):
  ```sql
  SELECT b.id, b.title, b.link_type, b.link_id, b.external_url, b.is_active, b.starts_at, b.ends_at, b.updated_at,
         p.place, p.place_id, p.sort
  FROM banners b JOIN banner_placements p ON p.banner_id = b.id
  WHERE b.deleted_at IS NULL ORDER BY p.place, p.place_id, p.sort;
  ```
  and `SELECT id, type, title_fa, settings, sort, is_active, starts_at, ends_at FROM home_widgets ORDER BY sort;` for
  which slider or banner widget shows them, in what order, and the live facts a hook may lean on:
  `SELECT \`key\`, value FROM settings WHERE \`key\` IN ('cart.free_shipping_threshold', 'shipping.flat_rate');`
  (free shipping exists only when the threshold is above 0). Only `SELECT`; nothing else over SSH.
- **What a visitor sees**: open `https://hutana.ir/` in the built-in browser at phone and desktop width
  (`resize_window`, then back to desktop) and look at each slide: the picture, the words on it, the button, where the
  click goes. Note the slider's position on the first screen.
- Banners on category, brand, collection or tag pages (`place` other than `home_widget`) get the same check, briefly.

Judge each live banner against the moment and `../hutana-banners/references/design-criteria.md`:

| Check | Bad sign |
|---|---|
| Timing | out of season or after its occasion (a Yalda banner after 30 Azar), no `ends_at` on a seasonal one, starts too late for the peak |
| Demand | its topic is falling in Trends and Search Console while another the store sells is rising |
| Link | the target is inactive, empty, thin (fewer than 4 products in stock), off season, or a 404 |
| Truth | a discount, price or claim the site doesn't show today; a promise on `hutana-facts.md`'s «Never promise» list (speed, free shipping while it is off, a pharmacist, «بهترین قیمت»); a health claim (criteria § 9) |
| Products | a product shown that is out of stock or not sold; a generic stock photo instead of real products |
| Craft | the criteria's checklist: one message, readable on a phone, Persian digits, weight |
| Overlap | two banners pushing the same page, or a banner repeating a widget right below it |

Verdict per banner: **keep** (fits now), **fix** (right idea, a concrete flaw: say which), **replace** (wrong for now:
say what should take its place, usually one of your ideas), or **end** (switch off, nothing needed in its place).

Then say plainly whether the live banners **suit this moment or not**:
- **Not suitable**: say «بنرهای فعلی برای الان مناسب نیستند» (or in English as the user writes) and every reason, each
  with its evidence: the date or occasion it misses, the Trends or Search Console figure that falls or rises, the
  stock count, the untrue number, the design flaw. Lead with the most serious reason.
- **Suitable**: say so just as plainly, with why, and that no new banner is needed now. Still list ideas only if one
  scores clearly better than a live banner, or the next occasion needs a banner prepared in time.
- **Partly**: name which ones fit and which don't, and why.

## 2. The moment

- Today's date in the Persian calendar, and the occasions in the next six weeks. Solar dates are fixed: Yalda 30 Azar,
  Chaharshanbe Suri (last Tuesday night of Esfand), Nowruz 1 Farvardin, Sizdah Bedar 13 Farvardin, Sepandarmazgan
  29 Bahman, start of school 1 Mehr, Black Friday (late Aban). Lunar dates move every year: look up this year's
  Ramadan, Eid al-Fitr, Mother's Day (20 Jumada al-Thani), Father's Day (13 Rajab) and Muharram. In Muharram (Tasua,
  Ashura) and on mourning days, suggest no festive or discount campaign and say so.
- The season's needs for what Hutana sells: winter dryness and chapped skin, Nowruz gifting and spring cleaning, summer
  sun and oily skin, back to school, hair loss in autumn. Confirm each with Trends; don't assume.
- Tie an idea to a season or occasion only when Trends or the calendar shows one for it. A concern that is steady all
  year (hair loss, acne, oily skin) is pitched as the concern itself, not dressed in a season («مراقبت زمستانی مو» was
  removed by the owner, 2026-12-23).
- A banner should go live about one to two weeks before the peak in Trends and end when the occasion ends.

## 3. The market

Open the home pages of two or three Iranian beauty and health stores (for example khanoumi.com, digikala.com's beauty
section, mootanroo.com) in the built-in browser and note what their sliders push this week: occasion, category, brand,
offer type. It's context, not a template: Hutana's ideas come from Hutana's stock and data. If a site blocks the
browser or shows a bot check, skip it and note it; never get around it.

## 4. The candidates

Every idea links to one existing target: a collection, category, subcategory, tag or brand (`catalog_list_*`). Score
each candidate and keep the best 3–5:

- **Demand now**: rising or near its seasonal peak in Trends; Search Console impressions growing for its queries.
- **Can sell**: in Hutana's scope (`hutana-facts.md`: areas with products for sale), active, at least 4 products
  `sellable` and `in_stock` (`catalog_list_products`), from known brands; a real discount only if `on_sale` and the
  product page shows it.
- **A true hook**: one reason to click from `hutana-facts.md`'s hooks or today's catalog (a brand name, «اصل», a real
  discount). No true hook, a weaker idea.
- **The sales plan wants it**: a campaign in the sales run's `sales_calendar` or a lever on the banner or home page
  channel, or a product pair that sells together; an idea the sales run argues against needs a reason.
- **The price holds it**: any offer follows the pricing run's discount ladder and margin floor; near-expiry stock in
  its `clearance` can be a banner, labelled honestly; no discount on a SKU it says not to discount.
- **A reason to click**: the shopper's doubt (psychology run's `shopper_doubts`) has a true answer on the banner, and
  one honest persuasion principle fits (`../hutana-banners/references/design-criteria.md` rule 13). An idea that is
  true but gives no reason to tap scores low.
- **Worth it**: GA4 revenue or conversion for the area, margin from the profit run (no figures in your answer).
- **Not already covered**: no live banner on it, or the live one is weak.
- **A landing that holds**: the page is indexable, not thin, and owns the query (keyword run).

If the right page doesn't exist (no collection for a rising need), say so and point to `hutana-collections` or
`hutana-landing-pages` instead of linking a banner to a weak page.

### When the user names the topic

The user may ask for a banner on a topic («for medical equipment», «one for sunscreen creams»), with or without dates
(owner, 2026-12-23). Treat each named topic as a candidate you must answer for, even if it wouldn't make your own top 5:

- **Read its Trends now** when the saved Trends run doesn't cover it: the topic's 2–4 main Persian terms over 12 months
  in Iran in the built-in browser (the product types Hutana sells and the closest ones it doesn't), plus the rising
  related queries. Add its Search Console queries and pages (90 days) and GA4 item views and add-to-carts for its
  category.
- **Decide the timing from Trends when the user gave none**: where the topic is now against its 12-month low and peak,
  when it starts rising, and from that `starts_at` (one to two weeks before the rise) and `ends_at` (after the peak or
  the occasion). If it's off season today, say so and schedule it; don't put it live now just because it was asked
  for. A steady topic with no season goes live now with a review date. Dates the user gave win; if Trends argues
  against them, say so once with the figures.
- **Give the points about the topic**, each with its source: its demand (level, trend, season, peak), what Hutana sells
  there (in-stock count, brands, discounts), the queries people use and which ones Hutana has nothing for, what the
  linked page and any widget or collection already cover (overlap), the health or claim limits that apply to it, and
  the verdict: **go** (with dates), **schedule** (later dates) or **hold** (why, and what would make it worth a banner,
  such as stocking a product type with real demand).
- A topic that fails a hard rule (fewer than 4 in-stock products, nothing for sale, a health claim needed to sell it)
  is a **hold**, said plainly; you never create it to please the request.

## 5. The answer (chat only)

In Persian or English as the user writes, short and plain:

1. **Live banners**: a table (banner id, title, where, link, verdict, why with evidence), then the one-line verdict on
   the slider.
2. **Ideas**, ranked, a table then a short block each:
   - link target (type, Persian name, id, URL) and placement (home slider, or that page's banner);
   - why now: the Trends, Search Console or GA4 fact with its source and dates, and the occasion; for a topic the
     user named, the topic points and the go, schedule or hold verdict of § 4 «When the user names the topic»;
   - dates: `starts_at` and `ends_at`;
   - 3–5 in-stock products (name, brand), the hero first; any real discount;
   - the insight: in one line, what the shopper wants («موهایم کم‌پشت شده و دنبال شامپوی مطمئن‌ام»), the doubt that
     stops them and the trust line that answers it (psychology run);
   - the pull: the honest persuasion principle (criteria rule 13), the emotion, the value proposition line, the
     curiosity hook and the button text, all in the warm colloquial voice of criteria rule 2;
   - the sales and price fit: the campaign or lever it serves (sales run) and the price rule the offer follows
     (pricing run);
   - the purpose (marketing, CTA, trust, or discount and promotion) and its one-line description;
   - the angle: the main product, the visual idea (a world built from the product's truth that makes the shopper
     feel the concern and shows the products as the relief, rules 14 and 16 of
     `../hutana-banners/references/design-criteria.md`; `hutana-banners` turns it into a Gemini picture rendered from
     Hutana's own product photos, `references/scene-handoff.md`) and one line for the message, a draft headline (2–5 words) and the hook, which comes from
     `hutana-facts.md`; cosmetic and usage wording only;
   - the goal: what tells you it worked (clicks on it, sessions on the linked page from the home page, add-to-carts
     there) and the date to review it; say when banner clicks aren't measured yet (no `select_promotion`) and what
     you will read instead;
   - which live banner it replaces, if any.
3. **کمبود داده**: what you couldn't read and what the user can do.

Every number comes from a source you name; nothing is invented or rounded up.

## 6. Ask, then hand over the brief

End with one `AskUserQuestion`: do you agree with these ideas? Options: agree with idea 1 (your first pick,
"(Recommended)"); agree with another (the user names which, or several); change something (the user says what);
none for now. On a change, adjust the idea, show it again and ask again. On «none for now», stop.

Only after the user agrees, give the **banner brief** for each agreed idea: the input `hutana-banners` takes, in a
fenced block the user can paste after `/hutana-banners`:

```
Banner brief (hutana-banner-ideas, <date>)
Link: <collection | category | subcategory | tag | brand> #<id> «<Persian name>» <URL>
Purpose: <marketing | CTA | trust | discount and promotion>, <one or two sentences: what, for whom, what should happen after the click>
Placement: <home slider | that page's banner>
Dates: <starts_at> → <ends_at> (ISO 8601, +03:30), or «from now, no end»
Occasion: <season or occasion, or none>
Products (hero first): <name> #<id> <URL>; <name> #<id> <URL>; …
Real discount: <«تا ٪X» from the product pages today, or none>
Insight: <what the shopper wants, in one line>
Doubt and trust line: <the doubt from the psychology run> → <the trust hook from hutana-facts.md>
Persuasion principle: <one from design-criteria.md rule 13, and how it shows on the banner>
Emotion: <the one true feeling the banner evokes>
Value proposition: <برای … که …، …، چون …>
Curiosity hook: <the question or open loop, and how the linked page answers it>
Button: <verb that says where the click goes>
Sales fit: <the campaign, lever or product pair from the sales run, or none>
Price rule: <the discount ladder tier or clearance row it follows, or «no offer»>
Fed by: psychology #<analysis_id> <date>; sales #<analysis_id> <date>; pricing #<analysis_id> <date>
Angle: <scene in one line>
Visual idea: <one line: the world, the products' place in it, rules 14 and 16>
Concern felt: <the problem's sensation and how the picture shows it turning into relief>
Banner type: <studio / abstract | lifestyle / in-use | metaphorical / editorial, and why it fits the purpose>
Character: <none (products only) | hands only: what the hand does | a person: who, and how they use which product; lifestyle type only>
Draft headline: <2–5 words>
Hook: <one true reason to click, from hutana-facts.md or today's catalog>
Goal: <what to measure and the review date>
Replaces: <live banner id and title, or none>
Why now: <the evidence in one or two lines, with sources and dates>
Agreed by the user: yes
```

Right after the brief, always ask with a second `AskUserQuestion` (never only in prose or the end-of-turn box)
whether to run `hutana-banners` now to create the banner (owner, 2026-12-22). Options: yes, create it now
("(Recommended)"); not now. With several agreed ideas, ask which brief to start with. On a yes, invoke `hutana-banners`
with the Skill tool, passing the brief as its args; on «not now», stop and leave the brief for the user to paste later.
Ending, switching off or reordering live banners stays the admin's in «بنرها» and «چیدمان صفحه اصلی»: tell the user
exactly which banner ids and what to change.

## Never

- Change a banner, widget, collection or any record, over SSH, MCP or the panel; save a suggestion or a run of your own.
- Call a live banner fine when the evidence says otherwise, or invent a flaw.
- Put a number in the answer without its source, or a discount the site doesn't show today.
- Suggest a hook or angle that `../hutana-banners/references/hutana-facts.md` doesn't back, or an idea in an area with
  nothing for sale.
- Suggest a target with fewer than 4 in-stock products, an inactive page, or a health claim.
- Suggest fake urgency, scarcity or proof, or a tactic on the psychology run's `avoid` list.
- Give ideas without the sales, pricing and psychology runs (read them, or run the skill when one is missing or stale).
- Get around a site's bot check or Google's limits.
