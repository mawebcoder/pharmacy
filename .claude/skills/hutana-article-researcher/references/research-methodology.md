# Research methodology

## 1. Topic, lens and intent

| Topic | Specialist lens | Search first |
|---|---|---|
| Skin, acne, pigment, ageing, sun, cosmetics actives | Dermatology researcher | PubMed (dermatology journals), Cochrane Skin, AAD, British Association of Dermatologists, NHS |
| Hair, scalp, dandruff, hair loss | Hair and scalp science researcher | PubMed, AAD, NHS, Cochrane |
| Supplements, vitamins, minerals, nutrition | Nutrition and supplement science researcher | NIH Office of Dietary Supplements fact sheets, Cochrane, EFSA opinions, PubMed meta-analyses, NHS |
| Braces, supports, insoles, mobility aids, posture | Orthopedic research specialist | Cochrane Musculoskeletal, NICE, PubMed RCTs, professional orthopedic societies |
| Thermometers, BP monitors, first aid, general care | Evidence-based healthcare researcher | NHS, NICE, WHO, validation registries (e.g. STRIDE BP, BIHS lists), PubMed |

Write down before searching:
- **Intent**: informational (what is it, how it works), comparison (A vs B), choosing (which one for me), usage (how to
  use, combine), safety (side effects, who should avoid). A title can mix two; the main one decides the opening.
- **Audience**: who asks it in Iran (skin type, age group, budget, climate), and what they already believe.
- **The main question** in one Persian sentence, as a shopper would type it.
- **Related questions** (6–12): Search Console queries (`gsc_query_performance` by `query`, 28 days ending three days
  ago, filtered with `contains` on each main Persian term and its common spelling, e.g. «منیزیم» and «خواب»), Google's
  «People also ask» and suggestions (built-in browser, one search for the main keyword at
  `google.com/search?q=…&hl=fa&gl=ir`, a few minutes at most; if a CAPTCHA or block appears, never solve it: skip and
  say so), and the questions the
  evidence raises (safety, combinations, how long).
- **Out of scope**: what the article will not cover (a disease, a prescription medicine) and why.

## 2. Search

Turn the question into English concepts with synonyms and MeSH-style terms («نیاسینامید» → niacinamide OR
nicotinamide; «جوش» → acne vulgaris). Search in this order and stop each tier when it is saturated:

1. `literature.py search "<concepts>" --types sr,ma --years 10` (systematic reviews, meta-analyses). Results keep
   PubMed's relevance order; add `--by-evidence` only on a focused query.
2. Guidelines: PubMed tags few of them as such, so search `"<concepts>" AND (guideline[ti] OR consensus[ti])` and use
   `WebSearch` for guidelines and institutions (`site:nhs.uk`, `site:ods.od.nih.gov`,
   `site:aad.org`, `site:who.int`, `site:cochranelibrary.com`, `site:nice.org.uk`, `site:efsa.europa.eu`)
3. `--types rct,ct --years 15` (trials; older landmark trials are fine when nothing newer exists)
4. `--types obs` and `--types review` only to fill gaps (mechanism, safety signals)
5. One untyped search of the core concepts (`--max 30`): many trials, especially from Iran, are indexed only as
   «Journal Article» and the typed searches miss them.

If an institution's page is blocked (NIH ODS often answers 403 to scripts), try the built-in browser once; if it is
still blocked, use EFSA or the German BfR for limits, NHS for everyday guidance, and a PubMed review for interactions
and forms, and record the blocked page as a gap.

Widen `--years` when a tier returns little; narrow the query when it returns hundreds. Keep the queries and counts
for the methodology section. Read titles and abstracts of the top results; drop off-topic, animal-only or in-vitro-only
work unless the claim is about a mechanism (and say it is lab evidence).

## 3. What counts as a source

Prefer: systematic reviews and meta-analyses, Cochrane, RCTs, clinical guidelines, NIH/NHS/WHO/NICE/EFSA pages,
dermatology and nutrition societies, peer-reviewed journals indexed in PubMed.

Never use as evidence: brand or retailer pages (except for a product's own label facts), blogs, magazines, forums,
press releases, AI-generated sites, Wikipedia (it can point to sources; cite the source), predatory journals, preprints
for safety claims, retracted papers (`retracted: true` in the script's output; also check Crossref's
`retraction_or_update`).

Aim for at least five strong, relevant sources. If fewer exist, use what exists and say «evidence is limited» in the
report and the article; never pad.

## 4. Source ledger

Keep `research-<slug>/sources.json` as you go, one object per source you used:

```json
{
  "n": 1,
  "title": "...",
  "authors": ["Walocko FM", "Eber AE", "Keri JE", "et al."],
  "year": "2017",
  "journal_or_org": "Dermatologic Therapy",
  "url": "https://pubmed.ncbi.nlm.nih.gov/28220628/",
  "doi": "10.1111/dth.12481",
  "pmid": "28220628",
  "study_type": "narrative review",
  "access": "abstract",
  "population_and_size": "...",
  "main_findings": "...",
  "limitations": "...",
  "relevance": "...",
  "claims_supported": ["C3", "C7"],
  "verified": "PMID and DOI resolved 2026-12-24"
}
```

- `access` is `full_text` (you read the paper: `literature.py fulltext` with `source: full_text`, or the publisher's
  open page), `abstract` (PubMed abstract only, or `source: abstract_only`) or `page` (a guideline or institution page
  you opened). Write findings only from what that access level shows.
- Copy titles, authors, years and identifiers from the script's output or the page, never from memory.
- Run `literature.py verify --ledger research-<slug>/sources.json` before the article is written: it checks every
  PMID and DOI and compares titles and years with the ledger. A `not_found` or a title that differs drops the source
  (or fixes the ledger if you copied it wrong). When PubMed and Crossref give different years, use PubMed's year and
  note the other as the online-first year.

## 5. Citations

- In the article: Persian numbers in brackets after the claim, before the full stop: «… کمک می‌کند [۲، ۵].» One
  number per source, in order of first use in the final text. Renumber once, after writing (step 6) and before the
  self-check: update the ledger's `n`, the citations and the claim table in `knowledge.md` together, then rerun
  `verify --ledger`.
- Cite every claim about an effect, a mechanism, a risk, a number or a comparison. Common knowledge («ضدآفتاب باید
  هر روز زده شود» from a guideline) still gets its guideline.
- In the article's «منابع» section (last, H2): one line per source, plain text, no links (the site's body links must be
  site paths): `۱. Authors. Title. Journal or organisation. 2021. DOI: … / PMID: …`. Only the leading number is
  Persian; the rest of the line is a Latin citation with Latin digits (the editor's script skips «منابع»).
- In the research report: the same list with the DOI link (`https://doi.org/…`), the PubMed or page URL, the study
  type and the access level.
- Never cite a source you did not open this run. A review's own conclusion or stated rationale (for example a
  proposed mechanism) can be cited as the review's view, at level C; a single study it reports in passing is cited only
  if you opened that study too.
