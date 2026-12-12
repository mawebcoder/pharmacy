# Reading Google Trends

Google Trends has no open API for Hutana (the official Trends API is a limited alpha), and Google answers automated
reading with HTTP 429. On 2026-12-10 the in-app browser pane got 429 on the charts of its first explore page, so this
skill reads Trends in the **user's own Chrome** first and falls back to **CSV exports** the user downloads.

## Settings

| Setting | Value | URL parameter |
|---|---|---|
| Country | Iran | `geo=IR` |
| Time | Past 5 years (seasons); past 12 months (now); past 90 days (rising) | `date=today%205-y`, `date=today%2012-m`, `date=today%203-m` |
| Category | All, or Beauty & Fitness (44) / Health (45) when a term has other meanings («ماسک») | `cat=44`, `cat=45` |
| Search type | Web search; Google Shopping for buying intent | (none), `gprop=froogle` |
| Language of the page | English labels, easier to read | `hl=en` |
| Terms | Up to 5, comma-separated, URL-encoded | `q=ضد%20آفتاب,کرم%20ضد%20آفتاب` |

Example: `https://trends.google.com/trends/explore?date=today%205-y&geo=IR&q=<terms>&hl=en`.

Google is replacing "Classic Explore" with a new Explore page; if the classic page is gone or redirects, use the new one
with the same settings. The widgets and the CSV files are the same.

## In Chrome (Claude in Chrome)

1. Load the tools in one ToolSearch call (see the chrome-browser skill) and work in a new tab of the user's Chrome.
   If Chrome is not connected, go to the CSV fallback and ask the user for the exports (also inside the pipeline).
2. Open `https://trends.google.com/trends/?geo=IR&hl=en` first, so the session has Google's cookies, then open each
   comparison set's explore URL. Decline non-essential cookies if a banner asks.
3. Wait about 5 seconds for the widgets, then read with `get_page_text`. Read:
   - **Interest over time**: the chart. If the values are not in the page text, read the peak and low months from a
     screenshot (`zoom` on the chart) and say they were read from the chart.
   - **Interest by subregion**: provinces with their 0–100 values (switch the widget to "Subregion").
   - **Related topics** and **Related queries**: switch each between "Rising" and "Top", and page through with the
     widget's arrows (5 rows a page, up to 25).
4. Pace yourself: one explore page at a time, about 10 seconds between pages, at most about 30 pages a run.
5. **Blocked:** a 429 page, "Oops! Something went wrong", empty widgets after a reload, or a CAPTCHA. Wait about a
   minute and reload **once**. If it is still blocked, stop reading Trends in this run (never solve the CAPTCHA, never
   switch accounts or networks) and list the remaining sets for the CSV fallback.

## CSV fallback (ask the user, always)

When Chrome is not connected or Google blocked it, **stop and ask the user to download the exports** (owner,
2026-12-12), also inside `hutana-marketing-pipeline`. Never reuse exports from an earlier run without asking, and never
skip Trends silently.

1. In one message, list every set still missing: its name, its terms, the explore link with the settings filled in
   (5 years, Iran, Web search), and the widgets to download with the ⬇ icon on each: **Interest over time**, **Interest
   by subregion** (switched to "Subregion"), **Related queries** and **Related topics**. Say that the related widgets
   download both Top and Rising in one file.
2. Ask them to save each set's files in its own folder, `~/Downloads/hutana-trends/<YYYY-MM-DD>/<set-name>/`, using
   the set names you gave, so the ` (1)`, ` (2)` suffixes don't matter.
3. Wait with AskUserQuestion: «فایل‌ها را گذاشتم» (go on), «فقط بعضی را گذاشتم» (read what is there, the rest go in
   `gaps`), «این بار بدون ترندز» (all sets in `gaps` with `User skipped the exports.`). If exports from an earlier run
   exist, say their date and offer «از فایل‌های قبلی استفاده کن» as a choice, never as the default.
4. Read the folder they confirm; any set with no files goes in `gaps` with `No CSV given.`

Google names the files:

| File | Widget | Shape |
|---|---|---|
| `multiTimeline.csv` | Interest over time | a header block, then `Week` or `Month`, one column per term, values 0–100 (`<1` means under 1) |
| `geoMap.csv` | Interest by subregion | `Region`, one column per term |
| `relatedQueries.csv` | Related queries | a `TOP` block and a `RISING` block, each `query,value` (rising values are `+250%` or `Breakout`) |
| `relatedEntities.csv` | Related topics | the same two blocks for topics |

Several downloads of one kind get ` (1)`, ` (2)` suffixes; with one folder per set that doesn't matter, otherwise ask
which file is which (the terms are in each file's header row). Read them with `python3 -I` or shell tools from your
own script outside that folder.

## Reading the numbers

- 0–100 is relative to the highest point **in that chart**; terms compared together share the scale, terms from
  different charts do not.
- Weekly data on a 5-year chart is noisy: judge a season by the same months across several years.
- "Not enough data" or a flat line of zeros means the term is too rare in Iran: use a broader term, never report 0 as
  "nobody searches".
- Rising growth compares the period to the one before it; "Breakout" is above +5000%. Small terms can break out from
  very few searches, so check them against Search Console impressions where Hutana has them.
