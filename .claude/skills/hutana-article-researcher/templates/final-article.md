# C. مقالهٔ نهایی: {H1}

| فیلد | مقدار فعلی | مقدار پیشنهادی (تعداد نویسه) |
|---|---|---|
| عنوان (H1) | {current or «صفحه هنوز ساخته نشده»} | {H1} ({n}) |
| اسلاگ | {current or —} | {slug} ({n}) |
| عنوان سئو | {current or —} | {seo title} ({n}) |
| توضیحات متا | {current or —} | {meta} ({n}) |

Title and slug are suggestions for the admin in «صفحه‌های ثابت»; a slug change on a live page starts a 301.
Dates, author and reviewer are not written in the text: the page shows «به‌روزرسانی» and, when the admin sets a real
reviewer, «بازبینی‌شده توسط …» (`references/article-standards.md` § 4). Reviewer on the page: {name or «تعیین نشده»}.

## محتوای جدید
{The full article (the draft, or the edited one after the user's yes to the editor), rendered as Markdown: opening, H2/H3, «محصولات مناسب
در هوتانا» with `[[products]]` alone in its paragraph, «پرسش‌های رایج», the caution line. No citation numbers,
«منابع» or named sources (they are in A and the source map). Path: research-{slug}/article.html (article.edited.html after the editor)}

## تغییرات ویرایش (only after the editor ran)
{From the editor: main edits, a few before → after, anything cut. Confirm no fact, number or link changed.}

## بررسی سئو
| Rule | Result | Note |
|---|---|---|
| {from check_article.py and the reading checks} | PASS / WARN / FAIL | {why a WARN is kept} |

## پیشنهاد تصویر
| Concept | Alt text (Persian, ≤125 characters) |
|---|---|
| {diagram / table / how-to} | {alt} |

# D. پیوندهای داخلی

| Anchor (Persian) | Target path | Page type | Why it fits | Status |
|---|---|---|---|---|
| {anchor} | /t/{slug} | tag (hub) | {evidence it ties to} | in body · verified live |
| {anchor} | /products/{slug} | product, in stock | {its record says …} | in body · verified live |
| {anchor} | {expected path} | {type} | {…} | پیشنهاد، نیازمند بررسی آدرس |

Links into this article after it is live (for `hutana-seo-optimize`): {hub description, product descriptions, related
guides}.
