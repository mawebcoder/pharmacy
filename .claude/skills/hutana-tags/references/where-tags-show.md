# Where tags reach shoppers (checked in the code on 2026-12-10)

Tag links are always visible to shoppers too, never hidden for Google only: hidden links break Google's spam
policies (owner chose the folded bottom placement, 2026-12-10).

Read this before judging, suggesting or changing tags. The code wins if it has moved on: query the graphify graph,
then read the files named here.

## Who decides what

| Decision | Who | How |
|---|---|---|
| Which tags exist, their names, slugs and type | `hutana-tags` | stages, the user confirms in chat, then applies |
| Which products carry a tag | `hutana-tags` | `attach_products` after the user's yes; the product's own name, text or ingredients must say it |
| Removing a tag from a product, renaming, deleting, un-featuring | an admin | `/admin` → برچسب‌ها, or the product's form |
| A tag's intro, SEO title and meta description | `hutana-tags` (or an admin) | the skill drafts, the user confirms, `seo_stage_metadata_update` → the user confirms the ids → `seo_apply_proposals`; an admin can still edit «معرفی» and «سئو» |
| Which tags the home page shows | an admin | `/admin` → home widgets → «برچسب‌ها (نیازها و مواد مغذی)», up to 6, picked by hand |
| New tag ideas, missing products, rewrites | the marketing skills | report and `marketing_save_suggestions` only; they point to `hutana-tags` for the change |

No marketing skill stages or applies tags.

## Places

| Place | What shows | Code |
|---|---|---|
| Tag page `/t/{slug}` | H1, type, the product list with filters, then the intro folded under it, ending in a «نیازهای دیگر» line of links to the other featured tags. Title = `seo_title` ?? name; meta description = `seo_description` ?? intro ?? «خرید آنلاین محصولات … در هوتانا.»; BreadcrumbList. `noindex` while it has no product for sale. A banner slot (`place="tag"`). | `app/Modules/Catalog/resources/views/livewire/⚡tag-page.blade.php` |
| Product page | a «نیاز و ترکیب» line of links to its tags, in chip order, at the bottom under the info tabs (not beside the buy box) | `⚡product-page.blade.php`, `components/related-tags.blade.php` |
| Product lists (category, subcategory, brand, search, collection) | a «نیاز و ترکیب» filter group with the listed products' tags (URL `?tag[0]=id`); not on a tag's own page | `app/Modules/Catalog/Queries/ProductListing.php` (`tagFacet`), `Livewire/ProductListing.php` |
| Category and subcategory pages | no tag row above the products (shoppers use the «نیاز و ترکیب» filter); a «خرید بر اساس نیاز» line of links to the `need` tags of its products for sale ends the folded description under the list | `⚡category-page.blade.php`, `Tag::scopeNeedsAmong` |
| Search page `/search` | featured tags under «پیشنهاد ما / جستجوهای پرطرفدار» when the box is empty or nothing was found | `search-page.blade.php` |
| Instant search (typing) | up to 3 matching tags, typo-tolerant, with synonyms | `SearchSuggestionsQuery.php` |
| Product search | tag names are in the product documents, so «پوست چرب» finds the tagged products | `Search/ProductDocument.php` |
| Home page | only the tags a «برچسب‌ها» widget picks. The featured row shows there only when the home page has no widgets at all (not the case on production). | `widgets/tags.blade.php`, `⚡home-page.blade.php` |
| Sitemap | tag pages with a product for sale | `Queries/SitemapAddresses.php` |

## What the flags mean

- `is_featured` («برچسب پیشنهادی» in the admin): suggested on the search page and on other tags' pages, at most 12, in
  `sort` order. It does not put a tag on the home page.
- Tags take no icon (owner, 2026-12-10). Don't ask for one.

## Is a tag page a landing page?

Yes. `/t/{slug}` is the landing page for a concern or ingredient search («کرم پوست چرب», «سرم نیاسینامید»). Don't
suggest building a separate landing page for a topic that has a tag. Suggest instead: the tag's intro, SEO title and
meta description, products to add to it, and internal links to it. Suggest a new tag only when about 3 or more
products for sale fit it and it doesn't repeat a category or a brand.
