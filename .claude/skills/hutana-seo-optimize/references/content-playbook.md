# Hutana content playbook

How each field renders, and how to write it. Verified against the code on 2026-12-06; re-check a field's rule in
the code if the server refuses something this file allows.

## How fields render

| Field | Where it shows | Format |
|---|---|---|
| `seo_title` | `<title>` = value + « | هوتانا»; falls back to the name (brands: «برند …») | plain text; 10–51 characters |
| `seo_description` | `<meta name="description">`; falls back to short description, then description | plain text; 70–155 characters |
| product `short_description` | under the product name, at the top of the product page; second fallback for the meta | **plain text**, max 1000; the first 155 characters matter most |
| product `description` | the product's description section | rich text: H2, H3, bold, italic, underline, strike, link, bulleted and numbered lists, quote |
| category, subcategory, brand `description` | **below** the product list, folded to 5 lines with «مشاهده بیشتر» (brand page: 3 lines) | same rich text; max 5000 |
| page `body` | `/pages/{slug}` under its H1 | rich text plus alignment, horizontal rule and tables; no H1 |
| `image_alt` | the `alt` of that image everywhere it's used | plain text, max about 125 characters |
| `name_fa` (page: `title`) | the H1, breadcrumbs, product cards, menus; the `<title>` when `seo_title` is empty | plain Persian text; 3–90 characters |
| `name_en` | product page under the name, search (shoppers type Latin brand and product names) | Latin letters; 3–90 characters |
| `slug` | the address: `/products/{slug}`, `/categories/{category}/{subcategory}`, `/brands/{slug}` | lowercase Latin words and digits joined by hyphens; 3–80; the old address redirects 301 |

The record's name is always the page's H1. Rich text starts at **H2**. Never write an H1, and never repeat the H1
word for word as the first H2.

The product page already renders the record's ingredients, usage, interactions and warnings in their own sections
under the description. Don't repeat them in `description`; refer to them only when the description needs it.

## Names and slugs

- **Never stage or suggest a new name, title or slug** (`name_fa`, `name_en`, a page's `title`, `slug`) for any record,
  and never touch prices (owner, 2026-12-14). Names and prices stay as the admin set them. When a name is weak, put
  the better wording in the `seo_title` and meta description, and report the name to the user for the admin.
  The notes below are only for judging a name or slug in a report. A good
  product name is product type + what tells it apart (variant, key active, skin or hair type, size) + brand, with no
  hype and no claims. A good category name is the shopper's word for the group («ضدآفتاب‌ها»), and no two listings
  share one.
- **Brand name:** one spelling everywhere («جولیتا اُستی»); report a different spelling, don't stage one.
- **English name (`name_en`):** the manufacturer's Latin product name or the plain English translation; unique per
  product, so variants differ («Very High Protection Sun Cream Oily Skin»).
- **Slug:** the English name, lowercase, hyphenated, without stop words or sizes that may change
  («anti-pigmentation-cream-cherry-kernel-oil»). Never `-2`, never Persian. Keep a working Latin slug unless it is
  wrong: every change starts a 301 that Google must follow.

## Keywords and intent

- One **main phrase** per page, matching its intent:
  - product: the product type with its distinguishing variant («کرم ضد آفتاب پوست چرب SPF50»);
  - subcategory: «خرید + topic» («خرید شامپو ضد شوره»);
  - category: the broader topic («خرید محصولات مراقبت مو»);
  - brand: «محصولات + brand»;
  - collection: what the list gathers, as shoppers search it («خرید ضدآفتاب تابستانی», «هدیه یلدا برای پوست»);
    never the collection's own season or date unless its schedule says so;
  - page: the question it answers («هزینه ارسال سفارش»).
- Two or three **supporting phrases**: synonyms and common Persian spellings (ضدآفتاب / ضد آفتاب; ویتامین C /
  ویتامین سی), and the main use («برای پوست چرب»).
- Put the main phrase in: the title (first), the meta, the first sentence of the description, one H2, and the alt
  text of the main image. Elsewhere, write naturally. Never repeat it just to repeat it.
- One page per phrase. If `seo_map_keywords_to_urls` shows another page competing, decide which page owns it with
  the user, and point the other page's internal links to the owner.

## Product description (rich text)

Use only facts from the record. Leave out any section without facts; don't fill it with generic text.

```
<p>[1–2 sentences: what it is, for whom, the main phrase naturally, brand.]</p>
<h2>ویژگی‌های [product type] [brand]</h2>
<ul><li>[fact from the record: active ingredient and %, texture, SPF, volume…]</li>…</ul>
<h2>مناسب چه کسانی است؟</h2>
<p>[skin or hair type, age, use case from the record]</p>
<h2>روش مصرف</h2>
<p>[from usage]</p>
<h2>ترکیبات</h2>
<p>[from ingredients; key actives first]</p>
<h2>موارد منع مصرف و هشدارها</h2>
<p>[from warnings, side_effects and interactions; for YMYL: consult a doctor or pharmacist]</p>
<p>[1–2 internal links: «بیشتر در <a href="/categories/…/…">ضدآفتاب‌ها</a>» and «<a href="/brands/…">محصولات [brand]</a>»]</p>
```

- **Answer-ready structure:** keep these fixed headings («مناسب چه کسانی است؟»، «ترکیبات»، «روش مصرف»، «موارد منع
  مصرف و هشدارها») with short, direct answers under each. Search features and AI answers quote clear, self-contained
  answers; avoid burying facts in long paragraphs.
- Length follows the facts. Don't pad. Variants (oily vs dry skin) must differ in what differs, and not just swap one
  word in identical text.
- The `short_description` is one to three plain sentences: what it is, the key benefit stated as care («برای آبرسانی
  پوست خشک»), and who it's for. Its first 155 characters serve as the meta when `seo_description` is empty.

## Category and subcategory description (a hub)

```
<h2>خرید [topic] [qualifier]</h2>
<p>[What the shopper finds here; main phrase in the first sentence.]</p>
<h2>انواع [topic]</h2>
<h3>[subcategory or type]</h3>
<p>[1–2 sentences] <a href="[subcategory URL]">خرید [subcategory]</a></p>   ← one link per subcategory
<h2>راهنمای انتخاب [topic]</h2>
<ul><li><strong>[criterion]:</strong> [advice]</li>…</ul>
<h2>پرسش‌های رایج درباره خرید [topic]</h2>
<h3>[question]</h3><p>[answer]</p>   ← 2–4, real buyer questions
<blockquote><p>[YMYL disclaimer when relevant]</p></blockquote>
```

- The first 5 lines show folded, so the first H2 and paragraph must be strong on their own.
- Link each subcategory once, plus 2–5 top products or brands that are really in the category. Use descriptive
  anchors, and vary them.
- Write about the types the category really has (from `seo_list_entities` for its subcategories and products), not
  generic ones.

## Brand description

The brand's origin, specialty and product lines, **only from facts the user or the record gives** (ask the user for
the country, founding year and lines if missing). Then link the brand's main subcategories and 2–3 flagship
products. No claims of being "the best" or "number one".

## Static pages (`body`)

Policy pages (shipping, returns, payment, privacy, terms) need clear, scannable answers: H2 per question, short
paragraphs, lists and tables for costs and times. Write **only** the policy facts the user gives or the current body
states; never invent policy terms. Link related pages (`/faq`, `/contact`, other policies). "About" and "licenses"
pages are trust pages: link `/contact` (never `/pharmacist`: Hutana has no pharmacist on staff, owner, 2026-12-22).

## Image alt text (`image_alt`)

- Product main image: «[product name] [brand] [variant]», for example «کرم ضد آفتاب بی‌رنگ پوست چرب جولیتا اُستی
  SPF50».
- Gallery images: describe what's different («بافت کرم ضد آفتاب جولیتا اُستی روی دست»), when the image shows it. If
  you can't see the image, use the product name plus «تصویر ۲» rather than guessing the content.
- Banners: the banner's message or offer, not «بنر».
- Keep each under about 125 characters. No keyword lists.

## Internal linking plan

- **Hub and spoke:** category → its subcategories and top brands; subcategory → its key products and its sibling
  subcategories when related; product → its subcategory and brand (and the related products the page already
  shows); brand → its subcategories and flagship products; policy pages → `/faq` and `/contact`.
- Find pages that nothing links to with `seo_audit_onpage_and_links` (orphan hints), and add a link from the most
  relevant hub.
- Anchors describe the target, in Persian, varied. Use relative paths only (`/categories/…`). Never link to
  `noindex`, empty or redirected pages (the server refuses them).
- About 3–8 internal links in a long description, all useful to the reader. No link lists for SEO's sake.

## Persian

- **Mixed-script searches:** Iranians search actives and brands in Persian and Latin («نیاسینامید» / «niacinamide»,
  «جولیتا اُستی» / «Giulietta Osti»). Use the Persian form in titles and give the Latin form once in the description
  (from `name_en`). Match intent: «خرید سرم نیاسینامید» belongs on a product or subcategory page; «نیاسینامید چیست»
  belongs on an informational page (Hutana has none yet, so report it as a content gap rather than forcing it into a
  product page).

- نیم‌فاصله in compounds and verbs: ضدآفتاب‌ها، مرطوب‌کننده، می‌شود، آسیب‌دیده، ضدلک.
- Persian digits in running text (۲۰٪، ۵۰ میلی‌لیتر). Latin for actives and codes (SPF50، AHA، B5، CFU، pH).
- Use Arabic-free Persian letters (ی not ي, ک not ك).
- One spelling per brand everywhere. Ask the user once and keep it (for example «جولیتا اُستی»).
- Tone: clear, polite, informative. No exclamation marks, no hype.

## YMYL wording

| Don't write | Write instead |
|---|---|
| درمان آکنه | برای مراقبت از پوست مستعد آکنه |
| جلوگیری از ریزش مو | برای تقویت و مراقبت از موهای ضعیف |
| رفع قطعی لک | به یکنواختی ظاهر رنگ پوست کمک می‌کند |
| بدون عارضه، کاملاً بی‌خطر | پیش از مصرف، برگه راهنما را بخوانید |
| تقویت سیستم ایمنی (supplement) | ویتامین C از ویتامین‌های ضروری بدن است؛ میزان مصرف را با پزشک یا داروساز هماهنگ کنید |

Supplements, medicines, medical devices, baby formula and pregnancy products always get a caution line and are marked
for a medical review in the report («نیاز به بازبینی پزشکی»); never suggest a pharmacist's review.
