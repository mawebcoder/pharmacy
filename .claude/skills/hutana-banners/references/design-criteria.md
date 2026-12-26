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
   to. Gemini renders them from Hutana's own product photos (owner, 2026-12-26), faithful to the real pack: its shape,
   colours and brand name, nothing invented on it (`scene-handoff.md` → checking). Never a product Hutana doesn't
   sell, an invented pack, or a pack with a wrong brand name or a printed claim: they mislead.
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
   as written («جولیتا اُستی»). Playful and witty is welcome (owner, 2026-12-26: the rules were too strict), as long
   as a shopper gets it in a second. Warm words are still true words: every rule below holds.
3. **Offers are true.** A percentage or price only when the catalog shows it today (on sale or a live flash deal), and
   «تا ٪X» only when X is the largest discount among the linked products. No invented countdowns, «فقط امروز», ratings,
   badges or «نماد».
4. **Layout (RTL), free composition (owner, 2026-12-26).** The products and the world go wherever the idea is
   strongest; the only fixed part is a calm area for the Persian text (usually the right side) where nothing busy sits
   behind it, on every size. Nothing important within 6% of an edge (the slider's arrows and dots).
5. **Products that look touchable.** One product leads (biggest, sharpest, in front) and the rest support it, at
   different heights, with real contact shadows and light, as Gemini renders them in the scene. Keep the English
   small print from shouting: the packs are seen, the Persian headline is read.
6. **A picture with a reason.** The world tells the season or occasion when there is one (Yalda: pomegranate, deep
   red, warm night light; winter: snow, frost, wool; Nowruz: fresh green, sabzeh, spring light; summer: bright sun,
   sand, water; Mother's Day), or the ingredient or texture when there isn't (leaves for herbal, droplets for
   hydration, milk and silk, a cream swirl). Rendered by Gemini with photo-quality light and depth of field; never a
   clip-art scatter.
7. **Colours from the story (owner, 2026-12-26: the palette rule was too strict).** The picture takes the colours its
   world and the packs ask for (frost and teal for winter, deep red for Yalda, gold for a serum splash), with one
   contrast that makes the packs jump out. Hutana stays in the typography: ink text, the Hutana teal (`#0b6b63`)
   accent word and button on light pictures, a white pill on dark ones. The button is the highest-contrast object on
   the banner.
8. **Type.** Vazirmatn only, real text (never baked into a photo). Headline 800–900 weight and clearly the largest
   thing on the banner after the hero product, the rest 500–700. Persian digits (۲۵٪). Text contrast at least 4.5:1
   against what is behind it. No word alone on a last line (`text-wrap: balance`).
9. **Health rules (YMYL).** Supplements, medicines, devices, baby and pregnancy products, hair loss: no treatment,
   cure, prevention or guaranteed-result wording («درمان»، «رفع قطعی»، «جلوگیری»، «رویش»، «تضمینی»), no
   before-and-after, no medical or pharmacist authority (Hutana has no pharmacist on staff). Cosmetic and usage
   wording only («آبرسان»، «برای پوست خشک»، «مراقبت از موی کم‌پشت»).
10. **Three crops, not one image squashed.** Desktop 1920×600 (a 3.2:1 band of Gemini's 21:9), tablet 1536×768 and
    mobile 800×400 (a 2:1 window, ideally from Gemini's own 2:1 run). Each crop keeps the products whole and the text on
    calm ground; mobile is read at arm's length: no supporting line, the headline at least 7% of the width.
11. **Light files.** WebP, under about 400 KB on desktop, 350 KB on tablet and 150 KB on mobile (render.py warns). The
    alt text says what the banner says and shows.
12. **It leads where it promises.** The link target is the collection, brand, category or tag page whose products the
    banner shows, with those products in stock.
13. **It makes people click (owner, 2026-12-26).** A banner that is true but gives no reason to tap has failed. Every
    banner is attractive, has an obvious button and joins one trust signal with one honest persuasion principle:
    - **Attractive:** the products large, lit and touchable, a picture with a mood (the season, the ingredient, the
      texture), one strong colour contrast. It should look like the best slide on Khanoumi or Digikala, not like a
      price list.
    - **Obvious CTA:** the button is the second thing the eye lands on after the headline: the teal pill (white on a
      dark picture), its text a verb that says what happens («مشاهده محصولات»، «خرید شامپوی ضدریزش»، «انتخاب ضدآفتاب»), at least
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
    its hero, so the eye stops before it reads (more in `scene-handoff.md`: Khanoumi's and Digikala's sliders). Three
    references the owner chose (2026-12-26):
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
    - **The product as the hero, or as a character:** the products are the clear subject (about 55–65% of the height
      is a good start, not a rule), sitting in a stage the story gives them (a shell, an ice floe, a wool nest, a
      slope of snow), and may play a role through props around them (a scarf, skis, a gift ribbon). Gemini renders the
      packs faithful to Hutana's photos; never a reshaped, recoloured or relabelled pack.
    - **Colour harmony with one contrast:** the story's colours, with the packs set against their contrast (a pink
      tube and a sky-blue bottle on frosty teal, an amber serum in warm light), so they jump out.
    - **Depth in layers:** a blurred foreground (wool loops, snow spray, petals), the products sharp in the middle,
      the world soft behind (a window, the sky, light), with real shadows and reflections.
    - **Rendered, not drawn (owner, 2026-12-26):** Gemini renders the picture from the prompt and Hutana's photos
      (`scene-handoff.md`); photo-real like Collagen Gold, or illustrated like Jute when the idea is illustrated. SVG
      and CSS drawing only when the user asks for a drawn banner.
    - **Little text in clean space:** the brand or concern in one line, one line of benefit, the button; on the calm
      part of the scene, never over the busy part.
    - **A corner badge that serves the purpose** (step 0 of SKILL.md): a real discount for a promotion («تا ٪X» only
      when the pages show it), a trust line for trust («اصلِ اصل»، «ضمانت اصالت»), nothing invented. Never an
      instalment or payment-partner badge: Hutana offers neither (`hutana-facts.md`).
    - **Never copy** another store's banner, scene or wording: take the principle, build Hutana's own story from
      Hutana's products. Their result claims («ضدچروک و جوان‌کننده») stay out (rule 9).

15. **Hutana brand-friendly (owner, 2026-12-26).** Every banner must look and feel like Hutana at a glance, even
    without a logo, and sit well next to Hutana's other slides and the site around it:
    - **Colours:** the picture follows its story (rule 7); the typography carries Hutana: ink text, a teal accent
      word, the teal pill button (white on a dark picture) and the white trust chip.
    - **Type:** Vazirmatn, the same weights and hierarchy on every banner (headline 800–900, the rest 500–700).
    - **Mood:** clean, calm, caring and trustworthy, a knowledgeable friend; never loud, cheap, cluttered, neon or
      shouty, even in a festive or promotion banner.
    - **Voice:** warm, colloquial Persian addressed to «تو» (rule 2), true words only (`hutana-facts.md`).
    - **Shapes and details:** soft rounded shapes, pill buttons and chips, gentle shadows, the shield or check icon
      for trust; the same corner-badge style on every banner.
    - **Its own look:** never a copy of another store's look, colours or badges (no instalment or payment-partner
      badges), however good their banner is.
    If a banner could be mistaken for another store's, it is not brand-friendly: change it before showing it.

16. **Feel the concern, then the relief (owner, 2026-12-26).** The picture makes the shopper *feel* the problem the
    products answer before they read a word, and shows the products as the relief. Dry, cracked winter hands
    («دستای ترک‌خورده»): a parched, cracked surface (cracked frost, dry cracked earth or bark, a cracked wax or clay
    texture) that turns smooth, glossy and dewy where the products stand. Dull, tired skin: a grey, matte, flat world
    that lights up with glow and clarity around the products. Dehydrated skin: dry, flaking ground that drinks up water
    droplets. Hair loss or thin hair: sparse, brittle strands against full, glossy ones in the world, not on a head.
    Oily skin: shine and oil drops calmed into a clean matte surface. The problem side and the relief side sit in one
    picture, the relief nearest the products, so the eye moves from the feeling to the answer.
    - Show it in the world, as texture and metaphor. A hand or skin close-up only when the concern needs it (dry
      hands), with the dryness subtle and real, never gross, never a face, and never next to a "fixed" version of the
      same skin: that is a before-and-after (rule 9). A character the user asked for at step 0 (a hand or a person
      using the products, SKILL.md «A character») shows the relief, calm and comfortable; the problem stays in the
      world around them, never on their face.
    - The words name the same feeling in the shopper's language («دستات تو سرما ترک خورده؟»، «پوستت کدر شده؟»), and
      the promise stays cosmetic («نرم بمونه»، «آبرسانی»), never «ترمیم»، «درمان» or «رفع».
    - No fear, shame or disgust (rule 13): the problem looks like a real winter moment the shopper recognises, not a
      flaw to be ashamed of.

## Layout families

**Default: a Gemini scene** (`layout-scene`; owner, 2026-12-26): the picture Gemini renders from the prompt and
Hutana's photos, cropped per size by `compose.py`, with the Persian text and button in HTML on its calm side. The
drawn families stay in `assets/template.html` only for when the user asks for a drawn banner:

| Family | Looks like | Best for |
|---|---|---|
| **Scene** (`layout-scene`, default) | Gemini's photo-quality picture, the products rendered in it, text on the calm side | every banner |
| **Stage** (`layout-stage`) | a soft arch and a podium drawn in CSS, the product photos standing on it | a drawn banner on request |
| **Split** (`layout-split`) | a deep teal panel holding the text, the product photos on a light teal field | a drawn banner on request |
| **Texture** (`layout-texture`) | a large drawn texture (cream swirl, droplets, leaves), one product photo in it | a drawn banner on request |

## Checklist before showing the user

- [ ] Every product shown is in the catalog, in stock and on the linked page.
- [ ] Every word of copy is backed by `hutana-facts.md` or today's catalog; nothing from its «Never promise» list.
- [ ] Headline 2–5 words; one hook; one button on every size (never dropped, owner, 2026-12-23); mobile has no
      supporting line; no eyebrow that only invents a season.
- [ ] Every number is true today (catalog data) and in Persian digits.
- [ ] No health claim; no pharmacist; no invented badge, rating or deadline.
- [ ] The text on calm ground on every size, nothing important near an edge, no overlap of text and products.
- [ ] One product leads (biggest, sharpest, in front); real shadows; no flat row of equal heights.
- [ ] No word alone on a last line, the trust chip on one line; text readable on the mobile render.
- [ ] Every pack passed the check in `scene-handoff.md`: real shape, colours and brand name; no invented word, claim
      or number; garbled small print softened without blurring a brand name.
- [ ] No text, logo, watermark (Gemini's ✦) or frame left in the picture.
- [ ] The three files are within their size limits.
- [ ] The button is the second thing the eye lands on, on every size; a verb that says where the click goes; one only.
- [ ] One trust line or chip that answers the shopper's biggest doubt, and one honest persuasion principle, named in
      `brief.md` (rule 13); no fake urgency, scarcity or proof.
- [ ] The products and any offer agree with the latest `hutana-sales-growth` and `hutana-pricing-strategy` runs.
- [ ] The emotion, the value proposition line and the curiosity hook are named in `brief.md` and visible on the
      mobile render; no fear, shame or clickbait.
- [ ] Warm, colloquial Persian addressed to «تو» (rule 2 voice); no formal «شما» copy, no street slang.
- [ ] The purpose (SKILL.md step 0) shows: the headline, badge and button do that purpose's job.
- [ ] Hutana brand-friendly (rule 15): Hutana's type, voice, teal button and chip, a premium caring mood; it could
      not be mistaken for another store's banner and sits well next to Hutana's other slides.
- [ ] A story scene (rule 14): one bold idea written in `brief.md`, the products its clear subject, one colour
      contrast, depth in layers; no copied scene or wording.
- [ ] The concern is felt (rule 16): the picture shows the problem's sensation and the products as the relief, in
      one picture; no before-and-after on skin, no face (unless step 0 asked for a person, who shows the relief),
      nothing gross or shaming.
- [ ] The banner type chosen at step 0 (SKILL.md «Banner type»): studio is a clean abstract backdrop with clear
      space for the text, lifestyle a real moment of use softly out of focus, metaphorical a symbol or the
      ingredient's world; never a mix that blurs the type.
- [ ] A character only in a lifestyle banner, as step 0 asked: modest, Iran-appropriate, no medical look or celebrity likeness,
      natural hands and face, the packs still the hero with their brand names readable.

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
| Concern felt | a shopper with this problem recognises the feeling in the picture and sees the products as the relief |
| Purpose | it does the job it was made for (marketing, a click, trust, or a real promotion) |
| Attraction | it stops the scroll: mood, light, the hero pack you want to pick up; it stands next to the best beauty stores' slides |
| Product appeal | the packs look real and touchable, the hero is unmistakable, the group reads as one |
| Craft | balanced space, a clear type hierarchy, a palette that feels deliberate, no clip-art |
| Truth | every word passes `hutana-facts.md` and the health rules |
| Fit | it looks and sounds like Hutana (teal button, warm colloquial voice, true words) and like the page it links to |
