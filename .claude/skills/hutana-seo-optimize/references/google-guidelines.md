# Google guidelines that govern every change

Summarized from Google Search Central (Search Essentials, spam policies, helpful content, title links, snippets,
image SEO, link best practices, ecommerce SEO, structured data). Google updates these: when a rule matters for a
decision, re-check the current page on developers.google.com/search.

## 1. Search Essentials

- **Technical requirements:** Googlebot isn't blocked, the page returns 200, and it has indexable content. Hutana's
  `robots.txt`, `noindex` and canonical logic handle this (`../hutana-seo-mcp/references/seo-rules.md`). Report
  problems; don't work around them in content.
- **Spam policies.** Never do these:
  - Keyword stuffing: repeating phrases or lists of keywords, cities or synonyms.
  - Hidden text or links (same colour as the background, tiny font, hidden in HTML).
  - Cloaking: different content for Google and for users.
  - Doorway pages: many near-identical pages targeting slight keyword variations.
  - Scaled content abuse: mass-produced pages with little value, including AI text with no original value.
  - Link schemes: buying or exchanging links, or keyword-rich footer or sitewide links.
  - Fake or self-written reviews, and misleading structured data (ratings that aren't real, prices that don't match).
  - Thin affiliate-style pages: copied manufacturer text with nothing added.
  - Sneaky redirects, and misleading titles that promise what the page doesn't have.
- **Key best practices:** helpful, reliable, people-first content; words people actually search placed in prominent
  spots (title, main heading, alt text, link text); crawlable links; information about the business.
- **Indexed is not ranked.** Indexing means Google has stored the page. Ranking means Google judges it relevant and
  useful for a query, from intent and relevance, content quality, links, page experience, technical SEO and trust.
  An indexed page can still get no traffic.

## 2. Helpful, reliable, people-first content

Ask about every draft:
- Does it give original value beyond the manufacturer's text: who it's for, how to use it, what to check?
- Would a shopper leave satisfied, without needing to search again?
- Is it written for people first, not to hit a word count or a keyword count? Google has no ideal word count.
- Is it accurate, with no exaggerations, and does it show expertise (correct terms for actives, skin types and
  dosage forms)?
- Is the page's purpose obvious: buy this product, compare products in this category, learn this policy?

## 3. E-E-A-T and YMYL

- Health, supplements, medicines and medical devices are **Your Money or Your Life** topics. Google holds them to the
  highest standard of trust.
- Trust signals Hutana has, so use and link them: the responsible pharmacist (`/pharmacist`, Person structured data),
  contact details (`/contact`), the returns, shipping and payment policies (`/pages/*`), licenses (`/pages/licenses`
  when it's published), and the FAQ.
- Content must be accurate and cautious. No disease cure, treatment or prevention claims; no "guaranteed",
  "miracle" or "no side effects". Recommend consulting a doctor or pharmacist where it fits. A health proposal needs
  a reviewer note before it's applied.
- Don't copy medical claims from manufacturer text into Hutana's content.

## 4. Title links (`seo_title`)

- Google builds the title link mostly from `<title>`, but may rewrite titles that are too long, stuffed, boilerplate
  or don't match the page. Keep titles descriptive, concise and unique per page.
- Main topic first, brand of the product included; the site name is appended by the layout (« | هوتانا»).
- No repeated boilerplate across many pages, no keyword lists, no ALL CAPS, no claims the page doesn't back up.

## 5. Snippets (`seo_description`)

- Google may show the meta description as the snippet when it describes the page better than on-page text. A
  unique, accurate summary per page helps the click-through rate. It isn't a ranking factor by itself.
- Write it as a short pitch with concrete facts (type, key ingredient, who it's for). Not a keyword list, and not the
  same text on many pages.
- `max-snippet` and `nosnippet` aren't used on Hutana. Leave them alone.

## 6. Headings and on-page structure

- One clear H1 per page (Hutana renders the record name as the H1; descriptions start at H2). Use H2 and H3 in
  descriptions to structure buying guides and FAQs. Don't skip levels for styling.
- Put the main search phrase naturally in the first paragraph and in one H2. Don't force exact-match repeats: there
  is no target keyword density, and Google understands synonyms and related concepts.
- Never suggest a `<meta name="keywords">` tag: Google doesn't use it for ranking.

## 7. Images

- Descriptive Persian alt text saying what the image shows, including the product name and the distinguishing
  variant (colour, volume). Up to about 125 characters.
- Decorative images: empty alt. No keyword lists in alt text.
- Google prefers images near relevant text, with explicit width and height, in modern formats (WebP or AVIF), and
  without lazy-loading the main (LCP) image. Report template issues as code issues.

## 8. Links

- Links must be crawlable `<a href>` with descriptive anchor text: say what the target page is («خرید سرم ویتامین
  C»), not «اینجا» or «بیشتر». Vary anchors naturally; don't make every anchor an exact-match keyword.
- Internal links help Google discover and understand pages. Every indexable page should be reachable from at least
  one relevant page (no orphans). Link from strong pages (category hubs) to the pages that need visibility.
- A reasonable number of links per page: only those that help the reader. Don't use sitewide keyword links in
  footers or descriptions.
- Never link to `noindex`, redirected or 404 pages (the server refuses them).

## 9. Ecommerce

- **Category pages** are the main landing pages for broad searches («خرید شامپو ضد ریزش»). Give them a helpful
  description: what's in the category, how to choose, links to subcategories and key products. On Hutana, the text
  sits below the product list.
- **Product pages:** unique descriptions, not copied manufacturer text and not identical across variants. Accurate
  price and stock in structured data (the code handles Product and Offer).
- **Faceted navigation:** filter and sort URLs are `noindex` with a canonical to the clean list (in code). Don't
  create content for filter combinations.
- **Out-of-stock and discontinued products:** keep the page if it will return; the code handles status. Report
  discontinued pages with links pointing to them.
- **Duplicate products:** merge or canonicalize in the data. Don't write two different texts to make duplicates
  look unique.

## 10. Structured data

- It must match what's visible on the page. Never mark up content users can't see, fake ratings, or prices that
  differ from the page.
- Hutana emits Product, Offer, BreadcrumbList, OnlineStore and WebSite, FAQPage on `/faq`, ContactPage and the
  pharmacists' AboutPage in code. Content work must keep it true (for example, don't write a price in a description
  that may go out of date).
- FAQ rich results are limited to authoritative government and health sites, so an FAQ section in a description
  helps users and long-tail queries, not as a rich result.

## 10b. Brand entity

- Keep the store's name, phone, email, address and social profiles identical in the OnlineStore structured data,
  `/contact`, `/pages/about`, the footer and outside profiles. Trust pages (about, contact, shipping, returns,
  licenses, pharmacist) must be published and linked. Report unpublished ones as data issues.
- Health content gains trust from a named, qualified reviewer. Hutana has the pharmacists on `/pharmacist`; a
  visible "reviewed by" on health products is a phase 2 code feature. Report it; don't fake it in text.

## 11. Page experience

- Core Web Vitals (LCP ≤ 2.5 s, INP ≤ 200 ms, CLS ≤ 0.1), HTTPS, mobile-friendly, no intrusive interstitials. These
  are code issues. Report them; content can't fix them.
- Very long descriptions above products hurt the experience. On Hutana they sit below the products, folded.

## 12. Measuring

- Judge changes by Search Console clicks, impressions, CTR and position per page after 2–4 weeks, not by guesses.
  Until phase 3 is built, ask the user to check Search Console.
- Average position is an average over all searches, users and locations, not a fixed rank. CTR shows where the title
  and snippet can do better; don't treat it as a ranking factor by itself.
- **Core updates:** don't judge or roll back during a core update rollout (see the Search Status Dashboard). Wait at
  least a week after it completes, then compare equal date ranges before and after.
- **Business value over rank:** success is organic revenue, conversion rate, non-brand clicks, and the number of
  valuable pages indexed, plus the growth of top category and product pages. Not average position alone.
