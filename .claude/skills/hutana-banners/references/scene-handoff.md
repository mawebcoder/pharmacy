# The banner picture: rendered by Gemini, checked and finished by the skill (owner, 2026-12-26)

The owner compared Hutana's banners with Khanoumi's and Digikala's sliders and asked for that life: photo-quality
light, depth, texture and one bold visual idea. Three routes were tried on 2026-12-26 and only one worked:

| Route | Result |
|---|---|
| Scene drawn by Claude in SVG and CSS | flat and lifeless: "it seems like a 4 years child generated it" |
| Gemini scene, real product photos pasted in by Claude | fake: flat studio photos never match a photo-real 3D scene's light ("2D images in good 3D images is terrible") |
| **Gemini renders the whole picture, products included, from Hutana's own photos as reference** | **"awesome": real light, shadows and depth on the packs** |

So Gemini renders the picture, and the skill does everything around it: the idea, the prompt, the pack check, the
fix of garbled small print, the Persian typography, the three sizes and the upload. Hutana's product photos (about
600–900 px studio shots) are only references: they are too small and too flat to carry a banner themselves.

The Gemini API has no free image tier (official pricing page, 2026-12-26: every image model "Free Tier: Not
available"), so the picture comes from the free Gemini app or Google AI Studio by hand-off: the skill gives the user
the prompt and the photo links, the user generates the image and sends it back. If a Gemini API key with billing is
ever set (`GEMINI_API_KEY` in the local `.env`), the same prompt and photos may go to the API instead.

## What makes the professional sliders work (Khanoumi and Digikala, read 2026-12-26)

One bold visual idea per banner, taken from what the product *is*, so the eye stops before it reads:

| Banner | The idea |
|---|---|
| Sea Gull body lotion | the bottle pours real milk over white silk (milk extract) |
| Fulica shampoo | the bottles lie on waves of glossy brown hair |
| Licolage serum | golden liquid splashes over the bottle and its box |
| SunSafe sunscreen | the packs float in a soap bubble over a sunny snowfield |
| Oveo body wash | «25%» written in foam among bubbles |
| Fanoma mascara | «تا ۵۰٪» written in snow on a red car bonnet |
| Ardene cream | the jars with a snowman made of cotton, on soft grey |
| Jute toner | an illustrated neon underwater world, an open shell as the stage |
| Hydroderm men | an illustrated man in the shower holding the packs |

What they share: the product's ingredient, texture or use becomes the world (milk, hair, oil, foam, snow); sharp
packs with real shadows; photo-quality light and depth of field; very little text (brand, one benefit, one button)
on a calm side. That is the bar for every Hutana banner. Take the principle, never copy a scene.

## The prompt

Write it in English, save it as `gemini-prompt.md` in the work folder, and give it to the user in a code block with
the photo links listed above it in the order they are attached. Sections, in this order:

1. **Style:** "Create a premium beauty e-commerce hero banner, photorealistic 3D product render, soft cinematic
   <season> light, shallow depth of field, crisp and high-end, like a top cosmetics store's homepage slider." (An
   illustrated style instead only when the idea is illustrated, like Jute.) Then the banner type from step 0
   (SKILL.md «Banner type»):
   - **Studio / abstract:** "Clean high-end studio product photography on a seamless abstract gradient backdrop
     (<colours>), soft glowing light, delicate curved light lines, no real-world environment, no props except
     <one or two abstract shapes or the product's texture, such as a cream swatch or water drops>."
   - **Lifestyle / in-use:** "Natural lifestyle photography, a real everyday moment (<the moment>), the background
     softly out of focus, warm natural light, editorial and candid, not posed."
   - **Metaphorical / editorial:** "Artistic editorial still life, the products with symbolic natural elements
     (<balanced river stones, calm water, stepping stones, gentle morning light, or the ingredient's world>), calm,
     premium and timeless."
2. **PRODUCTS:** "render premium 3D versions of the real products in the attached photos, faithful to them", then one
   line per attached image: what it is (shape, colours), the brand name in Latin letters exactly as printed
   («"SPARK wooden"», «"Giulietta Osti"»), and its place (the main product: largest, centre, in front; the others
   smaller, slightly behind, left or right). Then: "Keep each product's real shape, proportions, colours and brand
   name exactly. Keep the other printed text minimal and soft; never add new words, claims or numbers to the packs."
   Never write a role word the model could print on a pack («hero», «main», «sale»): on 2026-12-26 a box came out
   reading "HERO wooden".
3. **SCENE:** the idea in one sentence, within the banner type (a studio scene is only the backdrop, the light and
   the packs' texture, with at most a subtle matte-to-glow shift behind the packs as its concern; a lifestyle scene is
   the moment of use and its place, the concern in the place, never on the person), then the world that makes the
   shopper feel the concern and shows the products
   as the relief (design-criteria rule 16, owner 2026-12-26): the problem side as texture (cracked dry frost or earth
   for dry, cracked skin; a grey, matte world for dull skin; flaking ground for dehydration), turning into the relief
   side around the products (smooth, glossy, dewy, glowing, water droplets). Then the season or ingredient (snow,
   wool, water, milk and silk, citrus, Yalda's pomegranate), how the products sit in it (real soft shadows and
   reflections), the foreground and background in layers, and where the light comes from. A hand or skin close-up only
   when the concern needs it (dry hands), subtle and real, never a face, never a before-and-after of the same skin.
4. **CHARACTER** (only in a lifestyle banner, as step 0 asked, SKILL.md «A character»): who, in one line («a young Iranian woman in
   a soft cream headscarf and a loose knitted sweater»), what they do with which product («smoothing a little of the
   pink tube's cream onto the back of her hand, the tube in her other hand, its brand name facing the camera»), their
   calm, comfortable expression, and that they are softer and partly out of frame when the packs need the room. Hands
   only: "only a hand and wrist, no face, no body", with what the hand does.
5. **COMPOSITION:** the product group (and the character) in the left-centre at about 60% of the height; "the right 45% of the image is
   calm and simple … reserved for Persian text added later"; everything important away from the edges.
6. **Colours:** the story's colours and the packs' own, with one warm or contrasting accent.
7. **Exclusions:** "No text, letters or numbers anywhere except the brand names on the packs. No logos other than the
   packs' own, no watermark, no frame, no border, no people, no hands." With a character, replace the last part with
   "no other people, no celebrity likeness, no white coat, modest clothing, natural hands with five fingers".
8. **Format:** "Aspect ratio 21:9, highest resolution." Then a second message in the same chat: "Same image, aspect
   ratio 2:1" (tablet and mobile).

Attach at most three products, one photo each, from Hutana's own product pages (the `-product-1600-jpg.jpg` file, see
SKILL.md step 2). The more products, the more the model drifts from the real packs.

### Worked example (winter dry skin, metaphorical type, 2026-12-26)

Work folder `storage/app/banners/2026-12-26-winter-dry-skin-soft3d/`: `brief.md`, `gemini-prompt.md` (the full
prompt), `spec.json`, `banner.html`, `render/`.

- Photos attached: Spark Wooden 48h hydrating cream (bottle and box), Giulietta Osti hyaluronic serum (dropper and
  box), Giulietta Osti multi-purpose cream (pink tube), the `-product-1600-jpg.jpg` file of each.
- First run, a knitted-wool nest on snow: the owner's "awesome", but nothing in it said *dry skin*.
- Second run, the one used (rule 16): the packs stand on a frozen surface that is cracked, flaky and dull far from
  them (dry winter skin up close) and turns smooth, glossy and dewy around them, with water beads and a drop of cream;
  a frosted window and soft morning sun behind; the right side calm. The packs came out faithful ("BARRIER REPAIR
  MOISTURIZER", "48hr", "Multi Purpose cream", "30 mL"); five boxes of garbled small print were softened.
- The products filled about 75% of the height, too tall for a 3.2:1 crop of the 21:9, so the desktop background is
  the band y 60–620 scaled to 600 px with the calm right side extended (`"extend": "right"`); tablet and mobile take a
  2:1 window from x 200. Gemini left a darker 30 px strip on the right edge (`"trim_right": 30`).
- Typography: «سرما پوستتو <em>خشک</em> کرده؟», «آبرسانای اصل از اسپارک وودن و جولیتا اُستی، برای روزای سرد», the chip
  «✓ اصلِ اصل، با ضمانت اصالت», the button «آبرسانتو پیدا کن».

## Checking what comes back

Copy the images into the work folder as `scene-desktop.jpg` (21:9) and `scene-mobile.jpg` (2:1; when only one came
back, crop the 2:1 from it). Zoom on every pack (crop it and look at it 2× with the Read tool) and compare it with the
real photo, line by line:

| Check | Pass | Fail → |
|---|---|---|
| Shape and proportions | the real bottle, tube or box | regenerate with the shape described more exactly |
| Colours | the real pack colours | regenerate |
| Brand name | spelled exactly as on the pack | regenerate («brand name exactly "…"») |
| Invented words, claims, numbers or role words on a pack («HERO», «SALE», «50%», «درمان») | none | regenerate, naming what to leave out |
| Small print (ingredients, product line) | garbled is expected | soften it (`soften` boxes in the spec) so it reads as texture |
| Products that aren't ours, extra packs | none | regenerate |
| Text, letters, logos, watermark (Gemini's ✦ in a corner) or a frame in the scene | none | crop it, or regenerate |
| The right side | calm, nothing busy behind the text | regenerate, or move the crop |

Tell the user what passed and what was softened. A pack with a wrong brand name, a wrong shape or an invented claim is
never shown on a banner.

## Finishing it

1. `spec.json` in the work folder (see `scripts/compose.py`): `scene` (and `scene_mobile` when Gemini's 2:1 run came
   back), `trim_right` when an edge is darker, `soften` boxes over the garbled small print (in the picture's pixels,
   kept off the brand names: find them on a 2× zoom of the packs, then zoom on the result), and `crops` per size so
   the products stay whole and the text sits on calm ground: desktop a 3.2:1 band of the 21:9, or, when the products
   are too tall for that, `{"box": [x, y, w, h], "extend": "right"}` (the band scaled to 600 px and the calm side
   extended with a smooth gradient); tablet and mobile a 2:1 window. `python3 -I scripts/compose.py spec.json <work
   folder>` writes `bg-desktop.png`, `bg-tablet.png`, `bg-mobile.png`. Look at the desktop render for a seam where the
   extension starts.
2. `banner.html` from `assets/template.html` with `layout-scene`: the backgrounds per size, no product layer, and the
   Persian text and button in HTML on the calm side (see SKILL.md step 4: typography).
3. `render.py`, review, show, upload as in SKILL.md.
