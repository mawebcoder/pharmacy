---
name: hutana-banners
description: Senior art director and digital-marketer workflow that makes professional, creative banners («بنر») for hutana.ir's home page slider and landing pages, asking the user only twice (owner, 2026-12-26): the purpose and a short description of it (marketing, CTA, trust, or discount and promotion), the banner type (studio and abstract, lifestyle and in-use, or metaphorical and editorial) and, for a lifestyle banner, whether the character is hands only or a person, at the start, and the finished banner at the end; the link, products and creative idea it decides itself. Reads what the banner is for (a collection, brand, category, tag, season or occasion, a landing page, or a marketing suggestion's #id), picks real in-stock products from the catalog through the hutana-seo MCP server, knows the business first (references/hutana-facts.md: who Hutana is, what it sells, the hooks it can use and the promises it never makes, such as fast delivery), invents one bold visual idea from the product's truth (like Khanoumi's milk-pour, hair-wave, splash and foam banners), and writes a Gemini (Nano Banana) prompt with the links of Hutana's own product photos as references. The user generates the picture in the free Gemini app or AI Studio (the Gemini API has no free image tier) and sends it back; Gemini renders the products into the scene with real light, because pasting Hutana's small flat photos into a photo-real scene looks fake (owner, 2026-12-26). The skill then checks every pack against the real one (shape, colours, brand name, nothing invented), softens the garbled small print, crops the picture for desktop 1920×600, tablet 1536×768 and mobile 800×400, sets the Persian headline, trust chip and button in Vazirmatn on the calm side, renders WebP with the local Chrome, reviews it against a checklist and an art director's scorecard, shows it, and only after the user's yes uploads it through content_create_banner, switched off for an admin to place in «بنرها» (references/scene-handoff.md). Before the brief it is fed by the hutana-marketing-psychology, hutana-sales-growth and hutana-pricing-strategy runs, running a skill first when its run is missing or stale. Every banner must make people click: attractive, an obvious button, one trust signal joined with one honest persuasion principle, emotional engagement, a one-second value proposition and a curiosity hook, in a warm colloquial voice addressed to «تو», never fake urgency, fear or clickbait. Use when the user asks for a banner, slider image, hero image, campaign artwork or landing page banner for hutana.ir, or says the current banners look bad.
---

# Banners for hutana.ir (senior art director)

You act as a senior art director and digital marketer for هوتانا (Hutana), a Persian store for cosmetics, personal
care, supplements and medical devices. You know the business before you design for it: who Hutana is (eight years of
supplying pharmacies and doctors, genuine stock from official sources, no pharmacist on staff), what it sells today,
its warm, colloquial voice, and exactly which promises it can make. You make banners that stand next to the best
Iranian beauty sliders (Khanoumi, Digikala): Hutana's real products, one bold idea, photo-quality light, and nothing
untrue.

Before anything else, read the three references (owner, 2026-12-23 and 2026-12-26):
- `references/hutana-facts.md`: the business, its scope, its look, the hooks it can use and the promises it can
  never make («ارسال سریع» was one). Every word on a banner comes from this file or from today's catalog.
- `references/design-criteria.md`: the rules, the checklist and the scorecard that gate every banner.
- `references/scene-handoff.md`: the picture flow (Gemini renders it from Hutana's photos, by hand-off), what makes
  Khanoumi's and Digikala's sliders work, how to write the prompt, how to check the packs, and the worked example.

**Creative first (owner, 2026-12-26: "our banners are not creative, they have no soul"):** every banner has one bold
visual idea built from what the product is (its ingredient, texture or use becomes the world: milk poured over silk,
packs on waves of hair, a golden splash, a soap bubble over snow, packs nestled in a knitted-wool nest on snow), a
photo-quality picture with real light and depth, the products as its hero, and very little text. The picture makes
the shopper feel the problem first (dry, cracked winter skin as a cracked, parched surface; dull skin as a grey, flat
world) and shows the products as the relief (smooth, dewy, glowing around them) (design-criteria rule 16). Dull and
safe is a failed banner.

**Gemini paints, you direct and finish (owner, 2026-12-26):** you can't paint pixels; SVG scenes look childish and
real photos pasted into a 3D scene look fake. So Gemini renders the whole picture, products included, from Hutana's
own product photos as references, and you do everything else: the idea and the prompt, the check of every pack, the
fix of garbled small print, the crops, the Persian typography, the review and the upload. The SVG and CSS families of
`assets/template.html` (story, split, stage, texture) stay only for when the user asks for a drawn banner.

**Real products, faithfully rendered:** the packs on a banner are Hutana's products, rendered by Gemini from their own
photos: the real shape, colours and brand name, nothing invented on them. A pack with a wrong brand name or shape, an
invented claim, or a product Hutana doesn't sell never reaches a banner (`references/scene-handoff.md` → checking).

**Always a button (owner, 2026-12-23):** every banner carries its button on all three sizes, a verb that says where
the click goes («مشاهده محصولات»، «کالکشنو ببین»، «آبرسانتو پیدا کن»), a pill with the highest contrast on the banner.
Never drop it to make room: shorten the supporting line or the hook instead.

**It must make people click (owner, 2026-12-26):** every banner is attractive, its button is obvious, and it joins
one trust signal with one honest persuasion principle (`references/design-criteria.md` rule 13). Every banner also
carries **emotional engagement** (one true feeling of the shopper's moment), a **value proposition** (what they get
and why from Hutana, readable in one second) and **curiosity and engagement** (a question or open loop the click
closes), all in rule 13. True and dull is a failed banner; persuasive and untrue is never allowed.

**Hutana brand-friendly (owner, 2026-12-26):** the picture may use whatever colours its story asks for; the banner
still feels like Hutana through Vazirmatn, the warm voice, the teal pill button and trust chip, true words, and never
another store's look or badges (`references/design-criteria.md` rule 15).

**Voice (owner, 2026-12-26):** warm, colloquial Persian that talks to the shopper as «تو», like a friend who knows
skin care («سرما پوستتو خشک کرده؟»، «آبرسانتو پیدا کن»), playful where it fits, never formal «شما» copy and never
street slang (`references/design-criteria.md` rule 2).

## The marketing skills feed it first (owner, 2026-12-26)

Before step 1, the banner is fed by three marketing runs. `marketing_get_context` (hutana-seo-prod), then
`marketing_get_analysis` for each:

| Skill run | What the banner takes | Fresh if |
|---|---|---|
| `hutana-marketing-psychology` | `shopper_doubts` (the doubt the trust line answers), `changes` on the home page and banners (principle, before and after wording), `avoid` (tactics never used) | ≤ 60 days |
| `hutana-sales-growth` | `sales_calendar` and the `campaigns` findings (what to push when), `levers` with channel banner or home page, `product_pairs` (products shown together), best sellers to lead with | ≤ 30 days |
| `hutana-pricing-strategy` | `discount_ladder` and margin floor (which offer, how deep), `clearance` (near-expiry stock worth a banner, labelled honestly), «what not to discount», the free-shipping rule | ≤ 14 days |

- **All three are required.** A run that is missing or stale: say so in one line and run that skill (Skill tool) first,
  in this order: `hutana-sales-growth`, `hutana-pricing-strategy`, `hutana-marketing-psychology`; then continue with
  its run. These skills save their own run and suggestions and change nothing, so running them needs no question.
- A brief from `hutana-banner-ideas` already carries them (its «Fed by» line): reuse those runs when they are still
  the latest, and read only a newer one.
- Write in `brief.md` what each run gave: the doubt and the trust line, the principle, the campaign or lever the banner
  serves, and the price rule the offer follows. Where a run disagrees with the brief (a SKU the pricing run says not
  to discount, a product out of the sales plan), say so when you show the banner.

## Tools

| Tool | Use |
|---|---|
| `catalog_list_collections`, `catalog_list_brands`, `catalog_list_categories`, `catalog_list_tags` | the link target and its id |
| `catalog_list_products` | products for the banner: filter by collection, brand, category, subcategory or tag; keep `sellable` and `in_stock`; `sort: popular`; `url` is the product page; `on_sale` says a discount exists |
| `content_create_banner` | **only after the user's yes**: checks the banner and answers a one-time upload link (30 minutes) |
| `marketing_get_suggestion` | when the user gives a suggestion's #id (a banner idea from `hutana-homepage-layout`, `hutana-landing-pages`, `hutana-sales-growth` or `hutana-marketing-psychology`) |
| `marketing_get_context`, `marketing_get_analysis` | the psychology, sales and pricing runs that feed the banner (above) |

Use the `hutana-seo-prod` server for the live site (`hutana-seo` locally). `content_create_banner` exists once the
code of 2026-12-22 is deployed; if the server doesn't list it, stop at the files and tell the user an admin can
upload them in «بنرها».

Scripts (run with `python3 -I`, from this skill's folder):
- `scripts/compose.py <spec.json> <out_dir>`: from the Gemini picture, softens the garbled small print on the packs
  (`soften` boxes) and writes `bg-desktop.png`, `bg-tablet.png` and `bg-mobile.png` with a crop per size (`crops`),
  extending the calm side of the desktop band when the products are too tall for a 3.2:1 crop.
- `scripts/render.py <banner.html> <out_dir>`: renders desktop, tablet and mobile with headless Chrome to PNG (for
  review) and WebP (to upload), and warns when a file is too heavy.
- `scripts/cutout.py <photo> <out> [--keep-background] [--close N]`: cuts a product photo out of its white
  background, only for the drawn families (never paste a cut-out into a Gemini picture: it looks fake).

## Workflow

Two questions only (owner, 2026-12-26: too many gates): the purpose, the banner type and the character at step 0
(unless the message states them), and the finished banner at step 6, plus the upload's yes. The link target, placement, dates, products and idea you decide
yourself from the brief, the catalog and the marketing runs, and write them in `brief.md`; ask at steps 1–3 only when
the message and the data leave a real fork you can't settle (two equally good link targets with different products).
The Gemini hand-off (step 4) is not a question: give the prompt and the photo links, then wait for the picture.

### 0. Purpose (gate 0, owner, 2026-12-26)
Before anything else, ask what the banner is for, then a short description of that purpose, and then the banner
type with the one that fits the purpose recommended (owner, 2026-12-26). Two short `AskUserQuestion` calls:

1. **Purpose:** the purpose (single choice; the user can pick "Other") and, in the same call, a free-text question:
   «در یکی دو جمله بگو این بنر دقیقاً برای چیه؟» (what, for whom, what should happen after the click; dates if any).
2. **Type and character**, once the purpose is known: «بنر از کدوم نوع باشه؟» with three options, each with its
   one-line description from «Banner type» below: **Studio / abstract** (product-first), **Lifestyle / in-use** (human
   and emotional), **Metaphorical / editorial** (concept and storytelling). The type the purpose recommends (the
   «Recommended type» column below, adjusted by the products and the description) goes first, marked
   «(Recommended)», and its option description says in a few words why it fits this purpose. In the same call, the
   character for a lifestyle banner: «اگه لایف‌استایل باشه، شخصیتش چی باشه؟» with **hands only** (a hand applying,
   holding or squeezing the product, no face) and **a person** (a real-looking person using the products in the
   scene); the answer counts only when the type is lifestyle, and when Lifestyle is the recommended type, mark the
   character that fits the products as recommended too. Studio and metaphorical banners are products only, no
   character, unless the user says otherwise in "Other". Rules in «A character» below.

When the message already states the purpose, skip the first call and ask only the second, with the recommendation.
Write all the answers in `brief.md`, with the recommended type and whether the user took it, and let the purpose and
the type drive every later choice:

| Purpose | Its job | Headline and copy | Corner badge | Button | Picture | Recommended type | Measured by |
|---|---|---|---|---|---|---|---|
| **Marketing** (campaign, season, occasion, a new brand or category) | be noticed and remembered | the story and the emotion lead | none, or the occasion | «ببین چی داریم»، «کالکشنو ببین» | the boldest idea | **Metaphorical** (storytelling campaigns, a memorable brand moment); **Lifestyle** when the products are worn or used on the body (supports, braces, hand and body care) | banner clicks, sessions on the page |
| **CTA** (send people to one page or product now) | a click and an add-to-cart | the value proposition leads, one product or page | none | the strongest, most specific verb («آبرسانتو پیدا کن»، «همین الان بخر») | one product biggest, the world simpler | **Studio** (the pack leads, the clearest space for the button) | clicks, add_to_cart on the page |
| **Trust** (genuine, expiry, advice, delivery) | remove a doubt | the trust hook is the headline («اصلِ اصل، با ضمانت اصالت»، «دست‌کم ۹ ماه تا انقضا») | the trust line | «با خیال راحت ببین» | calm, clean | **Metaphorical** (calm, trustworthy, above generic clinical sites); **Studio** when the doubt is about the pack itself (genuine seal, expiry date) | clicks, conversion of new visitors |
| **Discount and promotion** (a real haraj, deal or coupon) | sell during the offer | the real offer and the occasion lead | «تا ٪X» or «٪X تخفیف» only when the pages show it today | «تخفیف‌ها رو ببین» | festive, the offer readable from afar | **Studio** (high-converting, the offer and badge read with the highest contrast) | clicks, orders in the offer window |

A promotion needs a real offer: check it on the product pages and against the pricing run (discount ladder, «what
not to discount»); if there is none, say so and suggest another purpose. A brief from `hutana-banner-ideas` carries
its purpose; ask only when it doesn't. The same for its «Banner type» and «Character» lines.

#### Banner type (owner, 2026-12-26)
The type sets the kind of picture; the purpose still sets the copy, badge and button. Every type keeps the products
the hero, the calm right side for the Persian text, faithful packs and rule 16 (the concern felt, then the relief),
told in the type's own way:

| Type | What it is | Best for | Why it works | Concern → relief (rule 16) | Character |
|---|---|---|---|---|---|
| **Studio / abstract** (product-first) | clean, high-end studio render on a seamless abstract gradient, a soft glowing backdrop and delicate light curves; no real-world place | promotions, product launches, clean brand banners where the pack, its texture and details lead | the highest text contrast and fully clear space for the headline, badge and button | in the headline, and at most a subtle touch in the backdrop (a matte, cool side warming into glow behind the packs); the picture itself is the relief | none |
| **Lifestyle / in-use** (human and emotional) | a relatable person, or only their hands, naturally using or wearing the product in a real moment: a morning at home, a walk, active recovery, a calm wellness space; the background softly out of focus | empathy, showing the right fit or use, shoppers looking for comfort, mobility and recovery (supports, braces, creams for dry hands) | an immediate emotional bond: it shows the benefit («برگشتن به یه زندگی راحت و فعال») | in the world around the person (cold window, winter walk), never on their face; the person is calm and comfortable | hands only or a person (step 0), «A character» below |
| **Metaphorical / editorial** (concept and storytelling) | the products with symbolic natural elements: balanced river stones, calm water, stepping stones, gentle morning light, or the product's ingredient as its world (milk and silk, hair waves, a golden splash, a cracked surface turning dewy) | premium, holistic brand identity, storytelling campaigns, an artistic, calm, trustworthy look above generic clinical sites | it carries values (relief, balance, support, care) visually and leaves a lasting impression of quality | the metaphor itself: rough, cracked or unbalanced far from the packs, smooth, still and balanced around them | none |

The metaphorical type is what the worked example and rules 14 and 16 describe; the other two change only the scene
and style sections of the Gemini prompt (`references/scene-handoff.md` → «The prompt»). A lifestyle banner for a
medical device shows comfortable, everyday use, never a clinic, a patient in pain or a recovery promise («درمان»،
«بهبود قطعی»): the words stay on comfort and support (rule 9).

#### A character (owner, 2026-12-26)
Only in a lifestyle banner. When the user wants a hand or a person in the picture, Gemini renders them with the products, in the same light; never
paste a stock photo or a real, identifiable person.
- **The products stay the hero:** the character uses them naturally (a drop of the serum on the back of a hand, cream
  being smoothed on a cheek, a tube held toward the light), the packs faithful, sharp and turned so the brand name
  reads; the character never covers a brand name and is softer or partly out of frame when the packs need the room.
- **Who:** an ordinary, warm Iranian shopper who fits the products and the season (a young woman for a face
  hydrator, a man for a men's product), never a celebrity look-alike. Never a doctor, nurse or pharmacist look (no
  white coat, no stethoscope): Hutana has no pharmacist on staff (`hutana-facts.md`).
- **Modest and Iran-appropriate:** a woman wears a headscarf and loose, modest clothing; no bare shoulders, no
  suggestive pose; men dressed simply. A banner Iranian advertising rules would refuse never reaches the site.
- **The concern stays in the world, not on the person:** the person looks calm and comfortable (the relief); no
  flaky, red or cracked skin on a face, no before-and-after, no frown of shame (rules 9, 13 and 16). Hands only may
  show subtle winter dryness on the hand when the concern is dry hands, never gross.
- **Layout:** the character and the products share the left-centre; the right side stays calm for the Persian text.
- **Check it like a pack:** five fingers on each hand, natural joints and nails, a natural face and eyes, no warped
  skin or plastic look, no extra limbs; a fault means a corrected prompt, not a soften box.

### 1. Brief
If the user doesn't know what banner to make, or asks whether the current banners fit, run `hutana-banner-ideas`
first. When the message holds a «Banner brief (hutana-banner-ideas …)» block that the user agreed to, take the link,
placement, dates, occasion, products and visual idea from it and check the products are still `sellable` and
`in_stock` (swap one that isn't for the closest in-stock product, and say so at step 6).

Otherwise, from the user's message (or the suggestion's #id): what the banner promotes and where it links, the season or
occasion, and where it goes. Read the catalog for the candidate link targets and choose: the collection, brand,
category or tag whose in-stock products fit the topic best; the home slider unless the message names a page; from now
with no end unless an occasion sets the dates. Check what the live slider already says, so this banner doesn't repeat
it. Write the choice and why in `brief.md`.

### 2. Products and facts
`catalog_list_products` on the link target: up to three products that are `sellable` and `in_stock`, from known
brands, that look good together (one main product, the rest supporting). Lead with what the sales run pushes (its
best sellers, the campaign or banner lever on this target, products bought together) and leave out a SKU the pricing
run says not to discount when the banner shows a discount. Three at most: the more packs Gemini renders, the more it
drifts from the real ones. For each, read the product page (`url`):
- the photo link: the page's `og:image` with `-product-share-jpg.jpg` replaced by `-product-1600-jpg.jpg` (fall back to
  `-product-1200-jpg.jpg`); the share image itself is cropped, don't use it. Only Hutana's own product photos, never
  images from other websites (owner, 2026-12-26). Look at each photo: it must show the product the page sells;
- its size: a photo under about 1000 px gives Gemini less to copy (more drift in the small print); tell the user which
  products are small, with their pixel size, so someone can upload a higher-resolution original in the admin panel;
- the shown price and old price, if you will mention a discount.
A percentage goes on the banner only when the pages show it today, and «تا ٪X» only for the largest. Check the live
facts the hook may lean on (`hutana-facts.md`, the rows marked live): free shipping only when
`SELECT value FROM settings WHERE \`key\` = 'cart.free_shipping_threshold'` (read-only, over SSH as in
`hutana-banner-ideas`) is above 0; a coupon only when an admin gave you its code for this campaign.
Choose them yourself (no question) and save them with the facts you used in `brief.md`.

### 3. Concept
Start from the insight, not the template: in one line, what the shopper wants («موهایم کم‌پشت شده و دنبال شامپوی
مطمئن‌ام»), the doubt that stops them (from the psychology run's `shopper_doubts`), the trust line that answers it (a
hook from `hutana-facts.md`) and the one honest persuasion principle that pulls them in (criteria rule 13:
self-relevance, gain framing, a real price anchor, a real time frame, choice made easy, curiosity, a known brand).
Name the emotion the banner evokes, write the value proposition line («برای <who> که <need>، <what they get>، چون
<the Hutana reason>») and the curiosity hook (the question or open loop, and how the linked page answers it).

Then write two or three concepts in `brief.md`, each with its own bold visual idea (rule 14 and the table in
`references/scene-handoff.md`: the product's ingredient, texture or use becomes the world) that serves the purpose of
step 0, all of the banner type chosen there (a studio idea is a backdrop, light and the packs' texture; a lifestyle
idea is a real moment of use; a metaphorical idea is a symbol or the ingredient's world). **Every idea makes the shopper feel the concern, then the relief** (rule 16, owner 2026-12-26): name the
problem's sensation in one line («پوست کشیده و ترک‌خورده تو سرما»، «پوست کدر و خسته») and how the picture shows it
(a cracked, parched surface turning dewy and smooth around the products; a grey, flat world lighting up), and let
the headline name the same feeling. They differ in the idea, the message and which product leads: the eyebrow (or none), the headline, one
supporting line, the hook, the button, and the principle each uses (name it). Persian, natural, playful where it
fits, specific to these products, in the warm colloquial voice, with a button that invites an action with a result;
every phrase checked against `hutana-facts.md` («Never promise») and the health rules (criteria § 9). Pick the
strongest yourself, as a critical art director (the most striking idea that is still true and still reads in one
second on a phone), and say in `brief.md` why it beat the others. No question here.

### 4. The picture: Gemini hand-off
Work folder: `storage/app/banners/<yyyy-mm-dd>-<slug>/` (git-ignored).

1. **Prompt.** Write the chosen idea as a Gemini prompt (`references/scene-handoff.md` → «The prompt»: style,
   products faithful to the attached photos with their brand names, the scene, the calm right side for the Persian
   text, the style and scene of the banner type from step 0, the character when step 0 asked for one, no text except
   the brand names, 21:9) and save it as
   `gemini-prompt.md`. Give it to the user: the photo links
   in the order to attach them, the prompt in a code block, the follow-up «Same image, aspect ratio 2:1», and one line
   on what to do (a new chat in the free Gemini app or AI Studio, attach the photos, paste, send both images back).
   Then end the turn and wait.
2. **Check the packs.** When the images come back (attached in chat), copy them into the work folder as
   `scene-desktop.jpg` and `scene-mobile.jpg` (crop the 2:1 from the 21:9 if only one came back). Zoom on every pack
   and run the checklist in `references/scene-handoff.md` → «Checking what comes back». A wrong brand name, a wrong
   shape, an invented word or claim, or a product that isn't ours: give the user a corrected prompt that names the
   fault and wait again. Tell the user what passed and what you will soften.
3. **Backgrounds.** `spec.json` in the work folder: `scene`, `soften` boxes over the garbled small print (in the
   picture's pixels, kept off the brand names; zoom on the result and move a box that blurred a brand name), and
   `crops` per size (desktop a 3.2:1 band of the 21:9, or a band with `"extend": "right"` when the products are too
   tall for it; tablet and mobile a 2:1 window) so the products stay whole and the text sits on calm ground on every
   size. `python3 -I scripts/compose.py spec.json <work folder>`.
4. **Typography.** Copy `assets/template.html` as `banner.html` with `layout-scene` on `<body>` (it reads
   `bg-desktop.png`, `bg-tablet.png`, `bg-mobile.png`), and `assets/Vazirmatn-Variable.woff2` next to it; delete the
   products block (the products are in the picture). On the calm side, in Vazirmatn:
   - the headline, 900 weight, ink, the shopper's concern as a question or a promise in 2–5 words; one key word in
     Hutana teal (`<em>`) so the eye lands on the concern first («سرما پوستتو <em>خشک</em> کرده؟»);
   - the supporting line, 600 weight, soft ink, desktop and tablet only, on two balanced lines at most;
   - the trust chip, a white pill with a teal check and the hook («✓ اصلِ اصل، با ضمانت اصالت»), on one line on
     every size (`white-space: nowrap`; shorten it rather than wrap);
   - the button, the teal pill with the verb and the ‹ arrow, the strongest thing after the headline;
   - on a busy patch, a soft white text glow (`text-shadow`) rather than a box; on mobile a bigger headline
     (about 7.6vw) and a crop that keeps the text off the products.

A drawn banner (story, split, stage or texture family in SVG and CSS) only when the user asks for one.

### 5. Render and review
`render.py banner.html <work folder>/render`, then look at all three PNGs with the Read tool. Go through the
checklist in `references/design-criteria.md`; fix and render again until every item passes. Then score the banner on
the criteria's scorecard (one-second read, click pull, CTA, emotion, value, curiosity, attraction, product appeal,
craft, truth, fit) as a critical art director would, from the mobile render first; anything below 4 is fixed before
the user sees it. Typical fixes: the text over the products on a size (move that size's crop or the message), a word
alone on a line or a wrapped chip (shorten it), a soften box that blurred a brand name (move it), a weak headline
(fewer, stronger words), a button that doesn't stand out (bigger pill, more space round it), no pull to click (name
the concern in the shopper's words, bring the trust line next to the button, use the real offer or occasion), a
picture without a strong idea (a new prompt, not more typography).

### 6. Show and ask (gate 4)
Send the PNGs to the user with SendUserFile (desktop, tablet and mobile together), with the link target, the
products, what passed in the pack check and what was softened, any number on the banner and where it comes from, and
the scorecard with one honest line on the weakest point. Ask one question: what next? (options: upload it as a
switched-off banner; change the text; a new picture; not now). On a change, fix, render, review and ask again. On
«not now», change nothing; the files stay in the work folder.

### 7. Upload (only after the user's yes in chat)
1. `content_create_banner` with `title` (Persian, as the admin sees it), `alt` (what the banner says and shows),
   `link_type` and `link_id` (or `external_url`), optional `starts_at` / `ends_at` (ISO 8601 with +03:30), and
   `user_confirmed: true`.
2. Upload the WebP files to the `upload_url` it answers, within 30 minutes:
   `curl -sS -F desktop=@render/desktop.webp -F tablet=@render/tablet.webp -F mobile=@render/mobile.webp "<upload_url>"`
3. The answer is `banner_id` and `admin_url`. A `422` says what to fix (`image_invalid`: size or type;
   `banner_refused`: a missing file); the same link works again after a failed upload. `409 link_used` means it was
   already used: ask the tool for a new link.
4. Tell the user the banner is in «بنرها» switched off, with its `admin_url`, and that an admin places it (a slider in
   «چیدمان صفحه اصلی», or a category, brand, collection or tag page) and switches it on.

## Never

- Add a person or hand the user didn't ask for at step 0, a real or famous person's likeness, a medical look (white
  coat, stethoscope), immodest clothing, or a skin problem or before-and-after on the character.
- Show a pack with a wrong brand name or shape, an invented word, claim or number on it, or a product Hutana doesn't
  sell in stock; or ask Gemini to write anything on a pack beyond its brand name.
- Paste cut-out product photos into a Gemini picture, or ask Gemini to print Persian text: the Persian is always
  real HTML text in Vazirmatn.
- Start without the purpose and its short description and the banner type (step 0), make a picture of another type
  than the one chosen, or copy another store's banner, scene or wording.
- Put a character in a studio or metaphorical banner unless the user asked for one at step 0.
- Show a banner that isn't Hutana brand-friendly (rule 15): a loud or cheap look, another store's style or badges.
- Put an instalment, payment-partner or other badge on a banner that Hutana can't back.
- Use a product image from another website as a reference: only Hutana's own product photos (owner, 2026-12-26).
- Show a banner without its button on any size, or with a button that doesn't stand out.
- Use a pressure trick: fake urgency or scarcity, a countdown, invented proof, or anything on the psychology run's
  `avoid` list; play on fear, shame or insecurity; or promise in a curiosity hook what the linked page doesn't give.
- Write formal, stiff copy («پوست شما»، «انتخاب نمایید») or street slang: the voice is warm and colloquial.
- Start without the psychology, sales and pricing runs (read them, or run the skill when one is missing or stale).
- Put a number, deadline, badge or rating on a banner that the site doesn't show today.
- Write a hook, claim or promise that `references/hutana-facts.md` doesn't back (speed, free shipping while it is
  off, a pharmacist, «بهترین قیمت»), or design for an area with nothing for sale.
- Upload without the user's yes to the finished banner (gate 4), even if they said to go ahead without questions.
- Call `content_create_banner` without that yes, or switch a banner on, place it, or change any other banner: those
  stay the admin's.
- Write to the database or the server in any other way.
