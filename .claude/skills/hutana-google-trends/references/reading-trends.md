# Reading Google Trends

Google Trends has no open API for Hutana (the official Trends API is a limited alpha), and Google answers automated
reading with HTTP 429. So this skill reads Trends as a person would, in a browser, in this order (owner, 2026-12-12):

1. **The built-in browser** (`mcp__Claude_Browser__*`, the app's browser pane), always first and without asking the
   user. On 2026-12-12 it read all 9 sets of a pass (interest over time and related queries) with no 429.
2. **Claude in Chrome**, only when the built-in browser is not in the session or Google blocked it, and Chrome is
   connected.
3. **CSV exports** the user downloads, only when both browsers are unavailable or blocked. Never ask for CSVs while a
   browser can still read Trends.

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

## In a browser (built-in browser first, then Claude in Chrome)

1. **Built-in browser:** read the built-in-browser skill, then `preview_start` with
   `https://trends.google.com/trends/?geo=IR&hl=en` (one tab for the whole run) and `navigate` that tab to each set.
   Don't ask the user first; this is the default, also inside the pipeline. Only when it is not in the session or stays
   blocked (step 5) move to **Claude in Chrome** (tools loaded in one ToolSearch call, see the chrome-browser skill,
   a new tab of the user's Chrome), and only when that is not connected or blocked too, to the CSV fallback.
2. Open `https://trends.google.com/trends/?geo=IR&hl=en` first, so the session has Google's cookies, then open each
   comparison set's explore URL. Leave the cookie banner alone or decline non-essential cookies.
3. Wait about 8 seconds, then scroll down about 10 ticks and wait about 5 more: the per-term widgets load only when
   scrolled into view. Then read with `get_page_text`, or, to read only the widgets below the chart, with
   `javascript_tool`: `document.body.innerText` from «Compared breakdown by subregion» on (it reads, never clicks).
   The interest-over-time table (week, one column per term) is in the page text. Read:
   - **Interest over time**: the chart. If the values are not in the page text, read the peak and low months from a
     screenshot (`zoom` on the chart) and say they were read from the chart.
   - **Interest by subregion**: provinces with their 0–100 values (switch the widget to "Subregion"). The map is not
     in the page text; switch the widget to its list view, or read it from a `zoom` screenshot and say so.
   - **Related topics** and **Related queries**: the page text shows the first 5 Rising rows per term; switch to "Top"
     and page through with the widget's arrows (5 rows a page, up to 25) when you need more.
4. Pace yourself: one explore page at a time, about 10 seconds between pages, at most about 30 pages a run.
5. **Blocked:** a 429 page, "Oops! Something went wrong", empty widgets after a reload, or a CAPTCHA. Wait about a
   minute and reload **once**. If it is still blocked, stop reading Trends in that browser (never solve the CAPTCHA,
   never switch accounts or networks): try the next browser of the order above, and only when none is left, list the
   remaining sets for the CSV fallback.

## CSV fallback (only when no browser can read Trends)

When neither the built-in browser nor Claude in Chrome can read Trends (not in the session, not connected, or blocked
by Google), **stop and ask the user to download the exports** (owner, 2026-12-12), also inside
`hutana-marketing-pipeline`. Never reuse exports from an earlier run without asking, and never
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
