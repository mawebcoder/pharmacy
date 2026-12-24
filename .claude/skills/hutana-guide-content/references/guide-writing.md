# Writing a Hutana guide

A guide is a static page of type **«مقاله / راهنما»** (article) at `/pages/{slug}`
(`app/Modules/Content/resources/views/livewire/⚡static-page.blade.php`; owner, 2026-12-15). The page `title` is the H1
and the breadcrumb (خانه › راهنماها › H1); the `body` is rich text under it (H2, H3, bold, italic, links, lists, quotes,
tables, horizontal rule; no H1, no images through the server). The page itself adds, from fields the admin sets:
- under the H1, the publish date and «به‌روزرسانی» (the last change), and «بازبینی‌شده توسط …» when the reviewer is set;
- the **featured products** (up to 6, the admin's order, only those for sale) as product cards, where the body has a
  paragraph `[[products]]`, else after the body;
- a link to the **hub** («خرید <hub> در هوتانا») at the end, and the guide's title on the hub's page under «مجلهٔ سلامت»;
- `Article` structured data (headline, dates, Hutana as author and publisher, the reviewer as `reviewedBy`) and
  BreadcrumbList; the guide is listed at `/mag` («مجلهٔ سلامت») and in the sitemap.
The admin creates the page, sets its type, reviewer, hub and products, and turns it active; this skill fills its text
(title, body, SEO title and meta) through the staged gates. The type, dates, reviewer, hub and products can't be
staged: they are read in `seo_get_entity_snapshot` (`page_type`, `published_at`, `reviewer`, `hub`, `products`).

## Choosing guides

Score each candidate question 1–5 on each line; keep the ones at 18 or more, ranked by total, then by margin of the
hub they support.

| Score | 5 | 3 | 1 |
|---|---|---|---|
| Demand | Search Console impressions for it, or Trends shows steady interest | Found in «People also ask», AI answers or competitors' guides | Only our idea |
| Link to sales | The hub has 6+ products for sale that answer the question | 3–5 products | 1–2 products (0: not a guide, list under «بدون محصول») |
| Content advantage | Top results are thin, old, forum posts or one brand's ad; Hutana can compare by ingredient and skin or hair type | Mixed | Strong, specific guides from health publishers already fill page one |
| Opportunity | Hutana already shows for it at position 8–30 | Shows for related questions | Nothing yet |
| Fit with the map | An informational keyword of a chosen cluster in the keyword map | Same category, another cluster | Outside the chosen categories |

A health question that needs a doctor (diagnosis, a disease, prescription medicine, pregnancy risks) is not a guide
for Hutana: drop it and say why.

## Shape of the body

1. **Opening (2–4 sentences, no heading).** Answer the question directly in plain words, then say what the guide
   covers. This is the part Google and AI assistants quote, so it must stand alone.
2. **H2 sections (4–7)**, each answering one sub-question shoppers ask: what it is, how it works on skin or hair (in
   cosmetic terms), who it suits by skin or hair type, how to choose (what to look for on the label: ingredient,
   concentration as written on the product, texture, SPF), how to use it and what not to combine, common mistakes.
   Lists and a comparison table where they help (for example, fluid vs cream sunscreen: texture, skin type, finish).
3. **«محصولات مناسب در هوتانا» (H2).** 3–6 products for sale, each with one factual line from its record (skin type,
   key ingredient, volume) and a link to the product; then a paragraph with only `[[products]]`, where the page shows
   the featured products as cards (the same products, set by the admin); then a link to the hub («همهٔ ضد آفتاب‌های
   پوست چرب»). No prices, discounts, ratings or «پرفروش‌ترین»: they change, and the cards and product pages show them.
4. **«پرسش‌های رایج» (H2)** with 3–5 questions as H3 and a short answer each.
5. **Caution line (health topics and every skin or scalp condition):** «این راهنما برای آگاهی عمومی است و جای مشورت با
   پزشک را نمی‌گیرد. پیش از مصرف، برگهٔ راهنمای محصول را بخوانید و اگر حساسیت یا بیماری پوستی دارید با پزشک مشورت
   کنید.» No «داروساز» and no link to `/pharmacist`: Hutana has no pharmacist on staff (owner, 2026-12-22 and
   2026-12-24); write «با پزشک مشورت کنید», never «با پزشک یا داروساز».
6. **No sources in the body** (owner, 2026-12-24): no «منابع» list, no citation numbers, no study or organisation
   names; facts are written plainly and the sources stay in the run's report. The editor's script fails a «منابع»
   section or «[۱]» citations.

Length follows the question: usually 900–1800 words. Longer is not better; cut anything that doesn't answer it.

## Links

- 4–10 internal links, relative paths only, descriptive Persian anchors, all to live indexable pages (the server
  refuses others): the hub first, then tags, brands and products. No link lists.
- External sources are cited in the run (`sources`) and, when a claim needs it, once in the text as the organisation's
  name («به گفتهٔ آکادمی درماتولوژی آمریکا»). No outbound links through the server; the body's links must be site paths.
- Links **into** the guide (hub and product descriptions) are added after it is live, through `hutana-seo-optimize`.

## Wording

- خودمانی Persian with روح, the way a knowledgeable friend explains to a customer (owner, 2026-12-24): colloquial
  spoken forms in the polite «شما» form («اگه پوستتون چربه»), warm, no hype, no exclamation marks; the H1, SEO title,
  meta, keyword phrase and caution line stay standard (`../../hutana-article-editor/references/human-voice.md`).
  نیم‌فاصله in compounds (ضدآفتاب‌ها، مرطوب‌کننده، می‌شود), ی and ک (not ي and ك), Persian digits in text, Latin for
  actives and codes (SPF50، AHA، pH). The ingredient's Latin name once, at first mention («نیاسینامید (Niacinamide)»).
- The main keyword in the H1, the opening and one H2, as people would say it; supporting keywords where they belong.
  Never repeat a phrase to rank.
- Cosmetic, not medical, effects. Use the table in `../../hutana-seo-optimize/references/content-playbook.md` → «YMYL
  wording». Words the server refuses anywhere: «درمان»، «علاج»، «معجزه»، «تضمین»، «قطعی»، «صددرصد»، «صد درصد»،
  «۱۰۰٪»، «بدون عارضه»، «شفا». Write «مراقبت از پوست مستعد جوش» rather than «درمان جوش», and «کاهش ظاهر شوره» rather
  than «رفع قطعی شوره».
- Numbers only from a product record or a cited source, written exactly as the source gives them.
- Every guide is new text. The server refuses a body mostly identical to another page (`duplicate_content`); never
  paste a manufacturer's or competitor's text.

## SEO title and meta

- `title` (H1): the question or topic as shoppers phrase it, 3–90 characters («ضد آفتاب فلوئیدی یا کرمی؛ کدام برای
  پوست شما مناسب است؟»).
- `seo_title`: 10–51 characters, main keyword first, no «هوتانا».
- `seo_description`: 70–155 characters, what the reader learns and that it helps them choose; no claim words.

## Before showing the draft

Check: opening answers the question; every product named is in stock and for sale and is among the page's featured
products (or listed for the admin to add); `[[products]]` appears once, alone in its paragraph; every fact has its source; no
refused word; links point to live pages; caution line present when needed; no prices or ratings; spelling of brands as
the catalog writes them («جولیتا اُستی»).
