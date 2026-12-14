# Problem tags the search and the quiz rely on (owner, 2026-12-14)

Need tags are how Hutana answers a shopper who knows only their problem: search shows the matching tag
(`hutana-search-synonyms` links everyday phrases to it), the tag page `/t/{slug}` is the problem's landing page
(`hutana-landing-pages`), and the skin and hair quizzes (planned) turn answers into these tags. Every run checks the
list below against `catalog_list_tags` and fills the gaps first.

## Coverage

| Level | Products for sale on the tag | Meaning |
|---|---|---|
| Minimum to create | 3 | below this the tag page is thin; don't create it |
| Quiz-ready | 15, at least 10 in stock | the quiz can suggest a routine and vary it by budget |

A quiz-ready tag also spans at least two routine steps (for skin: cleanse, treat, protect; for hair: shampoo, care,
leave-in) and two price bands, so the quiz isn't left with one kind of product. Report each tag's level in the review.

## Skin

| Persian name | Slug | State on 2026-12-14 |
|---|---|---|
| «لک و تیرگی پوست» | `dark-spots` | exists, 13 products |
| «آکنه و جوش» | `acne` | exists, 7 |
| «پوست چرب» | `oily-skin` | exists, 7 |
| «پوست خشک» | `dry-skin` | exists, 9 |
| «پوست حساس» | `sensitive-skin` | exists, 5 |
| «چین و چروک» | `wrinkles` | exists, 11 |
| «پوست مختلط» | `combination-skin` | exists (id 21), 5 |
| «پوست کم‌آب» | `dehydrated-skin` | exists (id 22), 5 |
| «پوست کدر و بی‌روح» | `dull-skin` | exists (id 24), 4 |
| «منافذ باز» | `large-pores` | exists (id 25), 3 |
| «سیاهی و پف دور چشم» | `dark-circles` | missing; only 2 products fit (25, 72) |
| «ترک پوست» | `stretch-marks` | missing; only 1 product fits (10) |
| «ترک پا» | `cracked-heels` | missing; no product's text names it |

Sun protection is not a tag: the quiz uses the sunscreen subcategory, and a tag would only repeat it.

## Hair

| Persian name | Slug | State on 2026-12-14 |
|---|---|---|
| «ریزش مو» | `hair-loss` | exists, 8 |
| «موی خشک و آسیب‌دیده» | `dry-damaged-hair` | exists, 8 |
| «شوره سر» | `dandruff` | missing; only 2 products fit (49, 67) |
| «کف سر چرب» | `oily-scalp` | missing; only 2 products fit (47, 67) |
| «موی رنگ‌شده» | `colored-hair` | missing; only 2 products fit (50, 54) |
| «موی وز» | `frizzy-hair` | missing; only 1 product fits (46) |

Rows marked "only N fit" wait for stock, not tagging: report them as products to buy, not as tags to make.

## Supplements and devices

No need tags named after a symptom or an illness («کم خونی», «بی‌خوابی»): the supplements guide asks about lifestyle
and goals, not symptoms, and such a name reads as a treatment promise. Use nutrient tags for the ingredient and
categories for the product type. Devices are chosen with buying guides, not tags.

## Existing tags to fix in the admin (found 2026-12-14)

Tags 17–20 («کمک به تولید کلاژن در پوست», «مناسب برای عصب و عضله», «بهبود کم خونی», «موثر در خون سازی») are benefit
phrases typed as nutrients, with 0–2 products each; «بهبود کم خونی» and «موثر در خون سازی» are treatment claims. The
nutrient tag «آهن» (id 23) already covers their products. The server can't retype, rename or delete a tag, so list
them for the admin to delete.

Change a row's state only from `catalog_list_tags`, and add a problem to the list only when products for sale fit it.
