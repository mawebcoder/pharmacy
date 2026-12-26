# Hutana facts for banners and campaigns

What Hutana is, what it sells and what it can truly promise. `hutana-banner-ideas` and `hutana-banners` read this file
before they write a single word of copy (owner, 2026-12-23: a banner said «ارسال سریع», which Hutana doesn't offer).
A hook, a supporting line or an angle that isn't backed by this file or by today's catalog does not go on a banner.

Facts change. The ones marked **live** are read again on every run; the rest come from the site's own pages (/faq,
/pages/about-us, /pages/terms), last read on 2026-12-23. If a page now says something else, the page wins: update
this file and tell the user.

## Who Hutana is

- **Name:** هوتانا (Hutana), hutana.ir. Never «داروخانه آنلاین» or "online pharmacy".
- **Business:** an online store for food supplements, skin and hair care, cosmetics and personal care, plus a few
  medical devices. Behind it are more than eight years of supplying the same products to pharmacies and doctors in
  Tehran, Karaj and Qazvin (/pages/about-us).
- **Sourcing:** straight from manufacturers and official importers, so Hutana guarantees every product is genuine.
- **People:** «کارشناسان» answer questions before purchase, in working hours. **There is no pharmacist on staff**:
  never «زیر نظر داروساز», «مشاوره داروساز» or any medical authority.
- **Look:** Hutana teal `#0b6b63` (primary-700), deep teal `#0c5550` (primary-800), light teal `#eef8f6`
  (primary-50), ink `#10242b`, soft ink `#5b6b70`, coral accent `#ff7a59` (sparingly). Vazirmatn type. The shield-
  and-plus logo is in the site header right above the slider, so a banner carries no logo; it looks like Hutana
  through its teal button, its calm type and true copy in a warm, colloquial voice that talks to the shopper as «تو»
  (owner, 2026-12-26; `design-criteria.md` rule 2).
- **Spelling:** «جولیتا اُستی» (Giulietta Osti) everywhere.

## What it sells (live)

Read the scope from `catalog_list_categories` and `catalog_list_brands` on each run; only areas with products for sale
can carry a banner. On 2026-12-23: skin care 74 products for sale (cleansers, moisturisers, sunscreens, serums, body
and hand care), hair care 24 (shampoos, hair loss, masks, leave-in), supplements 18, medical devices 4 (orthopaedic),
cosmetics 1. Mother and baby, oral care, sports nutrition, slimming, immune and wound care have **nothing for sale**:
no banner, no idea, no product from them.

Brands are mostly Iranian dermocosmetic and supplement makers: شیلاندر، جولیتا اُستی، اسپارک وودن، فلوبیون، رپلر،
دیلی کر، سویلیفت، ویتان، کلسی شور and others. Show the brand names a shopper recognises; they are a real reason to
click.

## Hooks Hutana can use

Pick one per banner, the one that fits the products.

| Hook | Wording | Backed by |
|---|---|---|
| Genuine | «اصل»، «ضمانت اصالت کالا»، «محصولات اصل» | /pages/about-us |
| Fresh stock | «تاریخ انقضای مطمئن» | /pages/about-us: nothing near its expiry date is sent |
| Advice | «مشاوره رایگان پیش از خرید» | /pages/about-us; for supplements only as advice on choosing, never medical |
| Brands | the brand names on the banner, «از شیلاندر و جولیتا اُستی» | the products shown |
| Nationwide | «ارسال با تیپاکس به سراسر ایران» | /faq |
| Back in stock | «خبرم کن» | /faq |
| A real discount | «٪X تخفیف»، «تا ٪X» | **live**: only when `on_sale` and the product page shows it today; X is the largest |
| A real coupon | the code and its condition | **live**: only a coupon an admin gave you for this campaign |
| Free shipping | «ارسال رایگان برای خرید بالای …» | **live**: only when `cart.free_shipping_threshold` > 0 (SELECT on `settings`), with that amount; on 2026-12-23 it is 0, so **no** |

## Never promise

- «ارسال سریع»، «ارسال فوری»، «ارسال امروز»، «تحویل یک‌روزه» or any speed. Tipax takes 2–3 working days in Tehran and
  Karaj and 3–4 elsewhere; state that only as a fact, never as "fast".
- «ارسال رایگان» while the threshold is 0, «پرداخت در محل»، «اقساط»، «کارت‌به‌کارت» (online payment only).
- «ارزان‌ترین»، «بهترین قیمت»، «کمترین قیمت بازار»; «قیمت منصفانه» only as the about page puts it, never as a
  comparison.
- «زیر نظر داروساز» or any pharmacist, doctor or clinic authority.
- Results or treatment: «درمان»، «رفع قطعی»، «جلوگیری»، «رویش»، «تضمینی»، before-and-after; the YMYL rules in
  `design-criteria.md` § 9.
- Countdowns, «فقط امروز»، «آخرین فرصت»، ratings, «پرفروش‌ترین» (no sales figure backs it yet), badges or «نماد» on
  the artwork.
- An easy-returns promise: returns are open for 24 hours after delivery, so a banner doesn't advertise them.

## Who buys and where they look

- Most visits start on the home page and come from people who already know Hutana (hutana-homepage-layout run, 1 Dey
  1405: 20 of 24 sessions; brand queries at position 1.8). The slider is the first thing they see, on a phone first.
- They are looking for a concern or a product type («ریزش مو»، «پوست خشک»، «ضد آفتاب») and for brands they trust,
  so the clearest banner names the concern in Persian, shows the recognisable packs and offers one true reason.
- Iran's calendar sets the mood: solar seasons, Nowruz, Yalda, and lunar months. In Muharram and on mourning days, no
  festive or discount campaign; in Ramadan, a calm tone with no party imagery.
