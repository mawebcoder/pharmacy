# SEO guidelines

People first: the article answers the question fully; SEO makes it findable. Hutana's rules live in
`../../hutana-seo-optimize/references/content-playbook.md` («Keywords and intent», «Internal linking plan», «Persian»)
and `../../hutana-guide-content/references/guide-writing.md` (page shape, links, SEO title and meta); follow them.
This file adds what research articles need.

## 1. Keywords

- **Main keyword**: the informational phrase Iranians search for the main question («نیاسینامید برای جوش»), from
  Search Console and Google suggestions; Persian form first, the Latin name once at first mention.
- **Supporting keywords** (3–6): spelling variants, the related questions, the ingredient's Latin name.
- **Cannibalization**: `seo_map_keywords_to_urls` and `seo_detect_query_cannibalization`. A commercial phrase
  («خرید سرم نیاسینامید») stays with its hub; the article owns only the informational phrase. If an existing guide owns
  it, the work is an improvement of that page.

## 2. Outline

- H1: the question or topic as shoppers phrase it, 3–90 characters, main keyword in it.
- Opening (no heading, 2–4 sentences): the direct, evidence-graded answer.
- 4–7 H2s before the products and FAQ sections, each one question a shopper asks; H3s only when a section has parallel parts. No generic headings
  («مقدمه»، «نتیجه‌گیری»، «اهمیت …»). The H2s follow the content type's spine and cover the coverage lines in
  `article-standards.md` § 1–2 (for an ingredient: what it is and how it works; what the studies show, by outcome,
  with levels; who it suits and who should be careful; how to choose and use it; common mistakes or myths), then «محصولات مناسب در هوتانا» (only when products fit the evidence); «پرسش‌های رایج». No «منابع» section (owner, 2026-12-24).
- Length follows the question: usually 900–1800 words of body.

## 3. Fields

- **SEO title**: 10–51 characters, main keyword first, no «هوتانا» (the site appends it).
- **Meta description**: 70–155 characters, what the reader learns («بر اساس مطالعات»، «چه کسانی نباید…»), no claim
  words.
- **Slug**: lowercase English words with hyphens, 3–80 characters («niacinamide-for-acne»); a suggestion for the
  admin, never staged.
- **FAQ**: 3–5 questions from the related questions, each answered in 2–3 sentences, every claim in the source map where they make a
  claim.

## 4. Internal links

- Only real, live Hutana pages you read this run: tags (`catalog_list_tags`), categories and subcategories
  (`catalog_list_categories`), brands, products for sale and in stock (`catalog_list_products`), guide pages
  (`seo_list_entities`, `entity_type: page`). Relative paths only. 4–10 links, the hub first, descriptive Persian
  anchors.
- A product is linked only where the evidence supports what it is for, and named with one factual line from its record.
- Thin catalog: if fewer than 3 products for sale fit the evidence, feature what fits (even one), still keep one
  `[[products]]` paragraph, reach the 4 links with the hub's category, subcategory and tag pages, and report the gap
  («کمبود محصول») for the catalog team. No product fits at all: say the article has nothing to support and stop after
  the research report, as `hutana-guide-content` does with «بدون محصول».
- If the `hutana-seo` server is not reachable, list links as «پیشنهاد، نیازمند بررسی آدرس» with the page type you
  expect, and put none in the body.
- Links **into** the article (from the hub's and products' descriptions) are suggestions for `hutana-seo-optimize`
  after the page is live.

## 5. Images

The site's body can't carry images through the server; suggest them for the admin: 2–4 concepts (a labelled diagram of
the mechanism, a comparison table as a graphic, how to apply, a label-reading example), each with Persian alt text
under about 125 characters that describes the image, not a keyword list. No before/after photos (they imply a result
claim) and no images copied from papers.
