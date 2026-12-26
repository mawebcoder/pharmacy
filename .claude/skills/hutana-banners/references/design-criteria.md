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
   **Voice: warm and colloquial (owner, 2026-12-26).** Banners talk to the shopper like a friend who knows skin care,
   in everyday spoken Persian addressed to «تو», never stiff or formal: «سرما پوستتو خشک کرده؟» not «پوست شما در سرما
   خشک شده؟»، «آبرسانتو پیدا کن» not «انتخاب آبرسان»، «مخصوص روزای سرد» not «مراقبت پوست در زمستان»، «اصلِ اصل، با
   ضمانت اصالت» not «اصل، با ضمانت اصالت». Middle colloquial only: spoken forms (‑تو، ‑ات، روزای، هرچی) and warm
   words, no street slang, no vulgar or mocking words, no English or Finglish, no emoji. Brand and product names stay
   as written («جولیتا اُستی»). Warm words are still true words: every rule below holds.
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
   the season or Hutana's teals (`hutana-facts.md`). The button is the highest-contrast object on the banner: Hutana
   teal (`#0b6b63`) on light scenes, a white or near-black pill on teal, aqua or deep scenes (owner, 2026-12-26). Light
   scenes for skin and personal care, deeper tones for gifts and evening campaigns; a story scene (rule 14) may be bold
   and saturated when its metaphor asks for it.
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
13. **It makes people click (owner, 2026-12-26).** A banner that is true but gives no reason to tap has failed. Every
    banner is attractive, has an obvious button and joins one trust signal with one honest persuasion principle:
    - **Attractive:** the hero pack large, lit and touchable, a scene with a mood (the season, the ingredient, the
      texture), one strong colour contrast between the teal panel and the light field. It should look like the best
      slide on Khanoumi or Lookfantastic, not like a price list.
    - **Obvious CTA:** the button is the second thing the eye lands on after the headline: the white pill on the teal
      panel, its text a verb that says what happens («مشاهده محصولات»، «خرید شامپوی ضدریزش»، «انتخاب ضدآفتاب»), at least
      as tall as two lines of the supporting text, with space round it and the ‹ arrow toward the products. One button,
      never two; never a pale or outlined button.
    - **Trust:** one line or chip from `hutana-facts.md`'s hooks that answers the shopper's biggest doubt (the
      `shopper_doubts` of the `hutana-marketing-psychology` run): a fake product → «اصل، با ضمانت اصالت»؛ the wrong
      product → «مشاوره رایگان پیش از خرید»؛ old stock → «تاریخ انقضای مطمئن»؛ a far city → «ارسال با تیپاکس به سراسر
      ایران»؛ and the brand names on the packs.
    - **Motivation (honest persuasion):** one principle, named in `brief.md`, that pulls the shopper in without
      pressure: *self-relevance* (the headline names their concern in their words: «موهایت کم‌پشت شده؟»), *gain framing*
      (what they get: «پوست نرم تا آخر زمستان»), *a real price anchor* (a real «تا ٪X» or the old price next to the new
      one, from the product pages today), *a real time frame* (the occasion's own date: «برای یلدا»، «تا نوروز»), *choice
      made easy* (a small curated set: «۴ انتخاب مطمئن برای پوست خشک»), *curiosity* (a question the click answers),
      *authority of the brand* (a brand shoppers know, by name). Never fake urgency or scarcity, countdowns, «فقط
      امروز»، «آخرین فرصت»، «موجودی محدود» without stock data, invented proof, ratings or «پرفروش‌ترین»: those are on
      «Never promise» and the psychology skill's `avoid` list.
    - **Emotional engagement (owner, 2026-12-26):** the banner makes the shopper feel something true about their own
      moment before they read a detail: relief, comfort, care for themselves, warmth on a cold day, the pleasure of
      soft skin or healthy-looking hair. Words and scene work together: the headline names the feeling or the moment
      («سرما پوستتو خشک کرده؟»، «یه کم به خودت برس»)، the scene carries the mood (frost and soft light for winter,
      warm light for an evening gift). Name the one emotion in `brief.md`. Never fear, shame or insecurity («پوستت
      داغونه»، «با این موها خجالت نمی‌کشی؟»), never guilt, and never a feeling the products can't honestly answer.
    - **Value proposition (owner, 2026-12-26):** in one second the shopper knows what they get and why from Hutana.
      One benefit in their words, not a feature list (cosmetic wording only: «پوستت نرم بمونه»، «یه روتین کامل برای
      پوست خشک»، not «حاوی ۲٪ هیالورونیک اسید» on its own and never «درمان»), plus one Hutana reason from the hooks (اصل
      و ضمانت اصالت، تاریخ انقضای مطمئن، the brand names, a real discount). Write it in `brief.md` as one line: «برای
      <who> که <need>، <what they get>، چون <the Hutana reason>». The headline or the supporting line carries the
      benefit, the trust chip the reason.
    - **Curiosity and engagement (owner, 2026-12-26):** give the eye a reason to stay and the thumb a reason to tap:
      a question the shopper answers in their head («سرما پوستتو خشک کرده؟»)، an open loop the click closes («ببین
      کدوم مال پوست توئه»)، a small curated number («۴ انتخاب برای پوست خشک»، only when it is the true count of
      products shown or linked)، a button that invites an action with a result («آبرسانتو پیدا کن»، «روتینتو بچین»)
      rather than a dead «مشاهده». The landing page must deliver what the curiosity promised: no clickbait, no
      mystery the linked page doesn't answer, no fake «راز» or «ترفند».
    - **Sales and price fit:** the products and the offer come from the `hutana-sales-growth` run (its seasonal
      campaigns, banner levers, products bought together) and the `hutana-pricing-strategy` run (the discount ladder
      and margin floor, near-expiry clearance, what not to discount); a discount never goes on a banner for a SKU the
      pricing run says not to discount.

14. **A story scene (owner, 2026-12-26).** The best beauty banners in Iran tell one small story with the product as
    its hero, so the eye stops before it reads. Three references the owner chose (2026-12-26):
    - *Collagen Gold:* the packs under water among peach coral and pearls. Metaphor (marine collagen, moisture,
      precious skin); the coral repeats the pack's peach and the turquoise water is its opposite, so the product jumps
      out; light rays and bubbles add freshness; the pack fills about 60% of the height.
    - *SynSkin:* two tubes skiing down fresh snow wearing knitted scarves. Personification and humour: sunscreen in
      winter, told as a scene you smile at; one cold palette with the gold packs as the warm contrast.
    - *Jute:* two toners in an open shell in an illustrated, neon underwater world with fish and jellyfish. A flat
      illustrated fantasy, bold purple with green and orange accents, the shell as a stage for the hero products.
    What they share, and what every Hutana banner now does:
    - **One concept, from the product's truth:** an ingredient (water and droplets for hyaluronic acid, citrus for
      vitamin C, leaves for herbal, honey or milk), its use (sunscreen in snow or sun, a cream on a cold day), the
      season or occasion (Yalda's pomegranate, Nowruz's sabzeh), or the packaging's own colour and shape. Write the
      concept in one line in `brief.md` («تونرهای آبرسان در یه صدف، تو یه دنیای زیر آب»). A scene with no idea behind it is
      decoration, not a story.
    - **The product as the hero, or as a character:** it fills 55–65% of the banner's height, stands on a stage the
      story gives it (a shell, an ice floe, a podium of coral, a slope of snow), and may play a role through drawn
      props around it (a scarf, skis, a sledge, a gift ribbon). The pack itself is the real catalog photo, never
      redrawn, recoloured or reshaped; props are drawn beside it or over its edges in SVG.
    - **Hutana's brand colours first (owner, 2026-12-26):** every story world is built in Hutana's palette
      (`hutana-facts.md` → Look): teal `#0b6b63` and deep teal `#0c5550` for the water, ground, hills or shapes, light
      teal `#eef8f6` → `#d9ebe7` for the sky and calm areas, ink `#10242b` for text, white for snow, ice, light and
      highlights, and coral `#ff7a59` only as a small warm accent (a glow, a sun, one prop). The hero pack's own colour
      appears only in the pack itself and at most one echo. No night-navy, neon, purple or other off-brand worlds,
      however well they fit the story: the reference banners teach the storytelling, not their colours. A banner that
      looks like another store's is off-brand.
    - **Colour harmony with one contrast:** inside that palette, set the hero against its contrast (teal against
      coral, an aqua pack on deep teal water, a warm pack on light teal), and keep to the brand families plus the
      button.
    - **Depth in layers:** foreground props (coral, snow spray, plants), the product in the middle, the world behind
      (water, sky, light), and a reflection or contact shadow under the product.
    - **Drawn, not generated:** Hutana draws the world itself in SVG and CSS, so the illustrated style of the Jute
      banner (flat shapes, bold colour, simple creatures and plants, bubbles, light rays, snowflakes, pearls) is the
      natural fit; photo-real scenes like Collagen Gold need image AI, which this skill never uses. A photo on a
      coloured or dark scene needs a transparent cut-out (`cutout.py` without `--keep-background`).
    - **Little text in clean space:** the brand or concern in one line, one line of benefit, the button; on the calm
      part of the scene, never over the busy part.
    - **A corner badge that serves the purpose** (step 0 of SKILL.md): a real discount for a promotion («تا ٪X» only
      when the pages show it), a trust line for trust («اصلِ اصل»، «ضمانت اصالت»), nothing invented. Never an
      instalment or payment-partner badge: Hutana offers neither (`hutana-facts.md`).
    - **Never copy** another store's banner, scene or wording: take the principle, build Hutana's own story from
      Hutana's products. Their result claims («ضدچروک و جوان‌کننده») stay out (rule 9).

15. **Hutana brand-friendly (owner, 2026-12-26).** Every banner must look and feel like Hutana at a glance, even
    without a logo, and sit well next to Hutana's other slides and the site around it:
    - **Colours:** Hutana's palette only (rule 14 «Hutana's brand colours first»): teals, light teal, ink, white, a
      little coral. The button in Hutana teal, or white on a teal scene.
    - **Type:** Vazirmatn, the same weights and hierarchy on every banner (headline 800–900, the rest 500–700).
    - **Mood:** clean, calm, caring and trustworthy, a knowledgeable friend; never loud, cheap, cluttered, neon or
      shouty, even in a festive or promotion banner.
    - **Voice:** warm, colloquial Persian addressed to «تو» (rule 2), true words only (`hutana-facts.md`).
    - **Shapes and details:** soft rounded shapes, pill buttons and chips, gentle shadows, the shield or check icon
      for trust; the same corner-badge style on every banner.
    - **Its own look:** never a copy of another store's look, colours or badges (no instalment or payment-partner
      badges), however good their banner is.
    If a banner could be mistaken for another store's, it is not brand-friendly: change it before showing it.

## Layout families

**Default: a story scene** (rule 14; owner, 2026-12-26, replacing the split teal house style of 2026-12-23 after
the owner asked twice for another template). Each banner gets its own world from its concept, built in its own
`banner.html` (start from `assets/template.html` for the fonts, the product rules and the three media queries, then
replace the scene). The split, stage and texture families stay in the template for when the user asks for one by
name, or for a calm trust banner that wants no story.

| Family | Looks like | Best for |
|---|---|---|
| **Stage** (`layout-stage`) | a soft arch and a podium in a seasonal or ingredient scene, the product group standing on it | seasons and occasions, gift sets, a group from several brands |
| **Story** (default, rule 14) | a whole illustrated world built from the concept (under water, snow, a garden, a night sky), the product its hero, text on the calm side | every banner, unless the user asks for another family |
| **Split** (`layout-split`) | the deep teal panel on the right holding the text, the products on a light teal field on the left, the seam a gentle curve | when the user asks for it, or a calm trust banner |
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
- [ ] Product photos look sharp at their size on every render (about 1200 px or more on the source's long side, or
      improved and kept small enough); low-resolution photos are reported to the user.
- [ ] The three files are within their size limits.
- [ ] The button is the second thing the eye lands on, on every size; a verb that says where the click goes; one only.
- [ ] One trust line or chip that answers the shopper's biggest doubt, and one honest persuasion principle, named in
      `brief.md` (rule 13); no fake urgency, scarcity or proof.
- [ ] The products and any offer agree with the latest `hutana-sales-growth` and `hutana-pricing-strategy` runs.
- [ ] The emotion, the value proposition line and the curiosity hook are named in `brief.md` and visible on the
      mobile render; no fear, shame or clickbait.
- [ ] Warm, colloquial Persian addressed to «تو» (rule 2 voice); no formal «شما» copy, no street slang.
- [ ] The purpose (SKILL.md step 0) shows: the headline, badge and button do that purpose's job.
- [ ] Hutana brand-friendly (rule 15): Hutana's palette, type, calm mood, voice and shapes; it could not be mistaken
      for another store's banner and sits well next to Hutana's other slides.
- [ ] A story scene (rule 14): one concept written in `brief.md`, the hero at 55–65% of the height, the pack's colour
      repeated against one contrast, depth in layers; the real pack untouched, no copied scene or wording.

## Scorecard (each 1–5; show it to the user with the renders)

Score each variant honestly from its mobile and desktop renders. Below 4 on any line: fix it before showing it, or
say plainly why it stays.

| Line | 5 means |
|---|---|
| One-second read | on the phone render, the concern and the reason to click are clear at a glance |
| Click pull | a shopper with this concern would want to tap: it speaks to them, the trust line answers their doubt, the motivation is real |
| CTA | the button is unmistakable on the phone, says what happens, and nothing competes with it |
| Emotion | it touches a true feeling of the shopper's moment (relief, comfort, self-care), never fear or shame |
| Value | in one second you know what you get and why from Hutana |
| Curiosity | a question or open loop makes you want to tap, and the linked page answers it |
| Brand | it is unmistakably Hutana: palette, type, calm caring mood, voice, shapes |
| Story | one idea you get at a glance, the product its hero, a world that is Hutana's own |
| Purpose | it does the job it was made for (marketing, a click, trust, or a real promotion) |
| Attraction | it stops the scroll: mood, light, the hero pack you want to pick up; it stands next to the best beauty stores' slides |
| Product appeal | the packs look real and touchable, the hero is unmistakable, the group reads as one |
| Craft | balanced space, a clear type hierarchy, a palette that feels deliberate, no clip-art |
| Truth | every word passes `hutana-facts.md` and the health rules |
| Fit | it looks and sounds like Hutana (teal button, warm colloquial voice, true words) and like the page it links to |
