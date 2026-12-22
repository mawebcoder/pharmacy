# Banner design criteria for hutana.ir

Drawn from the hero banners of professional beauty and health stores (owner's request, 2026-12-22): Khanoumi
(Iranian cosmetics), Douglas, Lookfantastic, Cult Beauty and Notino, against hutana.ir's own slider. Every rule here
is checked before a banner is shown to the user (the checklist at the end).

## What the professionals do

| Store | Hero banner |
|---|---|
| Khanoumi | Real products from known brands in a seasonal 3D scene, a short campaign line, a large «تا ۷۰٪ تخفیف», one button, the payment partner's badge |
| Douglas | About ten real best-sellers on a dark winter backdrop, a short headline on one side, a code and one link |
| Lookfantastic | Split layout: a solid brand colour with short text and one button, a photo of real products (Olaplex, Dior sets) |
| Cult Beauty | A close-up product texture, a calm cream background, «15% off» with a code |
| hutana.ir (before) | A generic stock bottle of no brand Hutana sells, «ضد چروک و جوانساز پوست», no offer, no reason to click now |

## The rules

1. **Real products Hutana sells.** Recognisable packaging from the catalog, in stock, from the page the banner links
   to. Never invented or AI-drawn products: they are what makes a banner look cheap and they mislead.
2. **One message.** An eyebrow (campaign or occasion, 1–3 words), a headline of 2–5 words, at most one supporting line
   (desktop and tablet only), one concrete hook (a real discount, free shipping, a brand or collection name, «اصل»,
   «ارسال سریع»), and one button with a verb («مشاهده کالکشن»، «خرید»). Nothing else.
3. **Offers are true.** A percentage or price only when the catalog shows it today (on sale or a live flash deal), and
   «تا ٪X» only when X is the largest discount among the linked products. No invented countdowns, «فقط امروز», ratings,
   badges or «نماد».
4. **Layout (RTL).** The message on the right, the products on the left, empty space between them. Nothing important
   within 6% of an edge (the slider's arrows and dots). The product group reads as one: the hero product biggest and
   centred, two to four others smaller beside it, standing on one surface (podium, shelf, ground line).
5. **A scene with a reason.** The backdrop tells the season or occasion (Yalda: pomegranate, deep red, warm night
   light; winter: cool blue, soft snow; Nowruz: fresh green, sabzeh, spring light; summer: bright sun, sand, water;
   back to school; Mother's Day). Drawn in CSS and SVG, behind the products, never over the text.
6. **One palette per campaign.** Two background tones, one ink, one accent, taken from the hero product's packaging or
   the season, plus Hutana's teal (`#0b6b63`, primary-700) for the button. Light scenes for skincare and personal care,
   deeper tones for gifts and evening campaigns.
7. **Type.** Vazirmatn only, real text (never baked into a photo). Headline 800–900 weight, the rest 500–700. Persian
   digits (۲۵٪). Text contrast at least 4.5:1 against what is behind it. No word alone on a last line
   (`text-wrap: balance`).
8. **Three layouts, not one image scaled.** Desktop 1920×600 (wide: text beside products), tablet 1536×768 (taller:
   bigger products and type), mobile 800×400 (read at arm's length: no supporting line, two products at most, the
   headline at least 7% of the width).
9. **Health rules (YMYL).** Supplements, medicines, devices, baby and pregnancy products: no treatment, cure,
   prevention or guaranteed-result wording («درمان»، «رفع قطعی»، «تضمینی»), no before-and-after, no medical
   authority you can't show. Cosmetic and usage wording only («آبرسان»، «برای پوست خشک»).
10. **Light files.** WebP, under about 400 KB on desktop, 350 KB on tablet and 150 KB on mobile (render.py warns). The
    alt text says what the banner says and shows.
11. **It leads where it promises.** The link target is the collection, brand, category or tag page whose products the
    banner shows, with those products in stock.

## Checklist before showing the user

- [ ] Every product shown is in the catalog, in stock and on the linked page.
- [ ] Headline 2–5 words; one hook; one button; mobile has no supporting line.
- [ ] Every number is true today (catalog data) and in Persian digits.
- [ ] No health claim; no invented badge, rating or deadline.
- [ ] Text right, products left, nothing important near an edge, no overlap of text and products.
- [ ] No word alone on a last line; text readable on the mobile render.
- [ ] No grey rectangles or bitten edges around the product photos.
- [ ] The three files are within their size limits.
