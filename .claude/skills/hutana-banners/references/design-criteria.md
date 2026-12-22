# Banner design criteria for hutana.ir

Drawn from the hero banners of professional beauty and health stores (owner's request, 2026-12-22): Khanoumi
(Iranian cosmetics), Douglas, Lookfantastic, Cult Beauty and Notino, against hutana.ir's own slider. Raised on
2026-12-23 after the owner asked for banners a senior art director would sign: one idea per banner, real depth, copy
built only from `hutana-facts.md`. Every rule here is checked before a banner is shown to the user (the checklist and
the scorecard at the end).

## What the professionals do

| Store | Hero banner |
|---|---|
| Khanoumi | Real products from known brands in a seasonal 3D scene, a short campaign line, a large «تا ۷۰٪ تخفیف», one button, the payment partner's badge |
| Douglas | About ten real best-sellers on a dark winter backdrop, a short headline on one side, a code and one link |
| Lookfantastic | Split layout: a solid brand colour with short text and one button, a photo of real products (Olaplex, Dior sets) |
| Cult Beauty | A close-up product texture, a calm cream background, «15% off» with a code |
| hutana.ir (before) | A generic stock bottle of no brand Hutana sells, «ضد چروک و جوانساز پوست», no offer, no reason to click now |

What they share: one idea you get in a second, products that look touchable (shadow, light, overlap), a type
hierarchy where the headline wins, and nothing on the banner that isn't true.

## The rules

1. **Real products Hutana sells.** Recognisable packaging from the catalog, in stock, from the page the banner links
   to. Never invented or AI-drawn products: they are what makes a banner look cheap and they mislead.
2. **One idea, true words.** One concern or occasion per banner, named in plain Persian. Eyebrow optional (1–3 words,
   only when it adds the occasion or the brand; leave it out rather than invent a season), a headline of 2–5 words, at
   most one supporting line (desktop and tablet only), one hook taken from `hutana-facts.md` («اصل»، brand names, a
   real discount; never «ارسال سریع» or free shipping while it is off), and one button with a verb («مشاهده محصولات»،
   «خرید»). Nothing else.
3. **Offers are true.** A percentage or price only when the catalog shows it today (on sale or a live flash deal), and
   «تا ٪X» only when X is the largest discount among the linked products. No invented countdowns, «فقط امروز», ratings,
   badges or «نماد».
4. **Layout (RTL).** The message on the right, the products on the left, empty space between them. Nothing important
   within 6% of an edge (the slider's arrows and dots). Pick one of the layout families below.
5. **A product group with depth.** One hero, biggest and in front; two to three supporting products smaller and set
   back (a little lower, a little smaller, staggered heights, never a flat row of equal steps). Every product stands
   on the surface with a soft contact shadow under it, and the surface shows a faint reflection or light pool. Keep
   the English text of the packs from shouting: the packs are seen, the Persian headline is read.
6. **A scene with a reason.** The backdrop tells the season or occasion only when there is one (Yalda: pomegranate,
   deep red, warm night light; winter: cool blue, soft snow; Nowruz: fresh green, sabzeh, spring light; summer: bright
   sun, sand, water; back to school; Mother's Day). For a concern with no occasion (hair loss, oily skin), the scene
   tells the ingredient or the texture instead (leaves for herbal, droplets for hydration, a cream swirl), or stays a
   clean brand-colour field. Drawn in CSS and SVG, behind the products, never over the text. A few large soft shapes
   beat many small icons; no clip-art scatter.
7. **One palette per campaign.** Two background tones, one ink, one accent, taken from the hero product's packaging,
   the season or Hutana's teals (`hutana-facts.md`), and Hutana teal (`#0b6b63`) for the button. Light scenes for skin
   and personal care, deeper tones for gifts and evening campaigns.
8. **Type.** Vazirmatn only, real text (never baked into a photo). Headline 800–900 weight and clearly the largest
   thing on the banner after the hero product, the rest 500–700. Persian digits (۲۵٪). Text contrast at least 4.5:1
   against what is behind it. No word alone on a last line (`text-wrap: balance`).
9. **Health rules (YMYL).** Supplements, medicines, devices, baby and pregnancy products, hair loss: no treatment,
   cure, prevention or guaranteed-result wording («درمان»، «رفع قطعی»، «جلوگیری»، «رویش»، «تضمینی»), no
   before-and-after, no medical or pharmacist authority (Hutana has no pharmacist on staff). Cosmetic and usage
   wording only («آبرسان»، «برای پوست خشک»، «مراقبت از موی کم‌پشت»).
10. **Three layouts, not one image scaled.** Desktop 1920×600 (wide: text beside products), tablet 1536×768 (taller:
    bigger products and type), mobile 800×400 (read at arm's length: no supporting line, the hero plus at most one
    more, the headline at least 7% of the width).
11. **Light files.** WebP, under about 400 KB on desktop, 350 KB on tablet and 150 KB on mobile (render.py warns). The
    alt text says what the banner says and shows.
12. **It leads where it promises.** The link target is the collection, brand, category or tag page whose products the
    banner shows, with those products in stock.

## Layout families

**House style: split** (owner, 2026-12-23). Every banner uses the split teal layout of banner #9, so the slides read
as one Hutana set: the deep teal panel `#0c5550` with white text and a white button on the right, the products on the
light teal field `#f3f8f7` → `#d9ebe7` on the left. The template opens in it (`body` class `layout-split`). Stage and
texture stay in the template only for when the user asks for one by name.

| Family | Looks like | Best for |
|---|---|---|
| **Stage** (`layout-stage`) | a soft arch and a podium in a seasonal or ingredient scene, the product group standing on it | seasons and occasions, gift sets, a group from several brands |
| **Split** (`layout-split`, the house style) | the deep teal panel on the right holding the text, the products on a light teal field on the left, the seam a gentle curve | every banner, unless the user asks for another family |
| **Texture** (`layout-texture`) | a large drawn texture (cream swirl, droplets, leaves) filling the left, the hero product standing in it, one or two others small | one hero product, an ingredient story (کافئین، هیالورونیک اسید) |

## Checklist before showing the user

- [ ] Every product shown is in the catalog, in stock and on the linked page.
- [ ] Every word of copy is backed by `hutana-facts.md` or today's catalog; nothing from its «Never promise» list.
- [ ] Headline 2–5 words; one hook; one button on every size (never dropped, owner, 2026-12-23); mobile has no
      supporting line; no eyebrow that only invents a season.
- [ ] Every number is true today (catalog data) and in Persian digits.
- [ ] No health claim; no pharmacist; no invented badge, rating or deadline.
- [ ] Text right, products left, nothing important near an edge, no overlap of text and products.
- [ ] The hero is the biggest product and in front; every product has a contact shadow; no flat row of equal heights.
- [ ] No word alone on a last line; text readable on the mobile render.
- [ ] No grey rectangles or bitten edges around the product photos.
- [ ] The three files are within their size limits.

## Scorecard (each 1–5; show it to the user with the renders)

Score each variant honestly from its mobile and desktop renders. Below 4 on any line: fix it before showing it, or
say plainly why it stays.

| Line | 5 means |
|---|---|
| One-second read | on the phone render, the concern and the reason to click are clear at a glance |
| Product appeal | the packs look real and touchable, the hero is unmistakable, the group reads as one |
| Craft | balanced space, a clear type hierarchy, a palette that feels deliberate, no clip-art |
| Truth | every word passes `hutana-facts.md` and the health rules |
| Fit | it looks like Hutana (teal, calm, plain) and like the page it links to |
