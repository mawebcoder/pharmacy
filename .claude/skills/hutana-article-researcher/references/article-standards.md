# Hutana article standards

Every Hutana article is informative, scientifically reliable and written for the shopper, and helps them decide
better (owner, 2026-12-24). It walks the reader through four steps, in this order:

1. **Understand the need**: what their problem is and why it happens.
2. **Learn the solutions**: what exists, how each works and where it stops working.
3. **Evaluate the options**: which suits whom, what to look for, how they differ.
4. **Choose responsibly**: how to use it, what to avoid, when a doctor is the better step.

Hutana is a trusted guide for personal care decisions, not another online magazine: an article that only describes a
product or an ingredient is not finished.

These standards decide **what** an article covers. **How** it is written stays as the other references say: no
sources named in the body, خودمانی with روح, no human-expert voice, no pharmacist, the YMYL rules, the page shape of
`../../hutana-guide-content/references/guide-writing.md`.

## 1. Content type

Pick one in step 1 from the main question; it decides the outline's spine. A title that mixes two takes the main
intent's type and borrows sections from the other. The spine is an order, not one H2 per item: merge neighbours to
stay within 4–7 H2s before «محصولات مناسب در هوتانا» and «پرسش‌های رایج».

| Type | Main question looks like | Spine of the H2s |
|---|---|---|
| Problem | «علت ریزش مو چیست؟»، «پوست خشک زمستان» | symptoms and how it shows · causes and what makes it worse · what helps (and its limits) · how to choose a product · mistakes · when to see a doctor |
| Ingredient | «نیاسینامید برای جوش»، «رتینول چیست؟» | what it is and how it works · what the studies show, by outcome and evidence level · limits · who it suits and who should be careful · side effects · how to choose and use it |
| Product | «سرم ویتامین C چیست و چطور انتخاب کنیم؟»، a product type | what it does · key ingredients and what each adds · how to use it · who it suits and who it doesn't · how to choose |
| Comparison | «ضد آفتاب فلوئیدی یا کرمی؟»، «ویتامین D3 یا D2» | the short answer · a comparison table · how they differ (texture, action, evidence, safety) · pros and cons of each · which one for whom |
| How-to | «روتین پوست چرب»، «ترتیب استفاده از سرم‌ها» | what you need · the steps, numbered · common mistakes · safety and what not to combine |
| Supplement | «منیزیم برای خواب»، «کلاژن خوراکی» | its role in the body and food sources · what the evidence shows · amounts (study doses and official ceilings only, `medical-content-safety.md`) · interactions · who should not take it |

## 2. Coverage

Each line is answered in the article, or ruled out in the content strategy with a reason (no evidence, out of scope,
not for this type). Not every line needs its own H2: several can share one, and short ones go in the FAQ.

| # | Element | Where it usually goes |
|---|---|---|
| 1 | The reader's problem or need, in their words | opening |
| 2 | A clear explanation of the topic | opening, first H2 |
| 3 | Causes and contributing factors | problem, supplement |
| 4 | Scientific background: how it works, in plain words | an H2 |
| 5 | Available solutions and their limits | an H2; limits said plainly |
| 6 | Relevant ingredients and what each one does | an H2 or a table |
| 7 | How to choose a product: what to read on the label | an H2, as a checklist |
| 8 | How to use it properly | an H2, as steps |
| 9 | Side effects and safety warnings | an H2 |
| 10 | Common mistakes and misconceptions | an H2 |
| 11 | Frequently asked questions | «پرسش‌های رایج» |
| 12 | Practical recommendations the reader can act on today | across the body, and the end of the last H2 |

## 3. Usefulness

Use the ones the topic needs; a good article usually has at least four:

- **A real-life scenario** («اگه صبح‌ها پوستتون براق می‌شه ولی گونه‌هاتون پوسته می‌ده…»), never a made-up personal
  story or testimonial.
- **A comparison table** (texture, skin type, evidence, caution), as an HTML table in the body.
- **Numbered steps** for any routine or usage.
- **A choosing checklist**: what to check on the label (ingredient, form, concentration as written, skin type).
- **Who it suits and who it doesn't**, from the sources.
- **When to see a doctor**: concrete signs, not only the caution line.
- **How similar ingredients or products differ** (niacinamide vs azelaic acid, fluid vs cream).

Keep lists and prose mixed: the editor's script warns on too many «label:» items.

## 4. Credibility, kept within the current rules

| Standard | How Hutana meets it |
|---|---|
| Reliable references, links to the original sources | The source ledger, verified PMIDs and DOIs, and the reference list with links in the report (A and `citations.md`); none in the body |
| Evidence-based claims | Every claim traced in the source map; a claim without a source is cut |
| Proven vs limited evidence | Said in words in the body («شواهد محکمی داره»، «چند مطالعهٔ کوچک نشون داده…»، «هنوز معلوم نیست»), never with source names |
| Author information | The page names Hutana as author in its `Article` structured data; the text never claims a human expert |
| Medical expert review | Only a real reviewer the admin sets on the page («بازبینی‌شده توسط …»); never invented, never a pharmacist |
| Last reviewed or updated date | Shown by the page from its dates («به‌روزرسانی»); never written in the body |

## 5. SEO, already covered

Search intent, keywords and related questions, H1/H2/H3, title and meta, internal and product links, image ideas with
alt text, the FAQ: `seo-guidelines.md`. `Article` and `BreadcrumbList` structured data come from the page template.
