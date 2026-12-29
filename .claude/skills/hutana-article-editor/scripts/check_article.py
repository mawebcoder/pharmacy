#!/usr/bin/env python3
"""Check a Hutana text (HTML body or description) against the SEO, Persian and YMYL rules.

Prints one line per rule (PASS, WARN or FAIL) and exits 1 when anything fails.
--proofread keeps only the typography, writing and structure checks (hutana-article-editor, owner, 2026-12-28):
no SEO, keyword, link, source or claim checks.
Standard library only.
"""

import argparse
import html
import re
import sys
from html.parser import HTMLParser

ZWNJ = "‌"
PERSIAN_LETTER = "[؀-ۿ‌]"

REFUSED_WORDS = ["درمان", "علاج", "معجزه", "تضمین", "قطعی", "صددرصد", "صد درصد", "۱۰۰٪", "100%", "بدون عارضه", "شفا"]

AI_PHRASES = [
    "در دنیای امروز", "همان‌طور که می‌دانید", "همانطور که می‌دانید", "در این مقاله قصد داریم", "امروزه بسیاری",
    "آیا تا به حال", "در نهایت می‌توان گفت", "به طور کلی", "به‌طور کلی", "در پایان", "نتیجه‌گیری",
    "فوق‌العاده", "بی‌نظیر", "شگفت‌انگیز", "انقلابی", "جادویی", "به ارمغان", "نهایت لذت", "نقش کلیدی",
    "این مهم است که", "توجه به این نکته ضروری", "بسیار مهم است",
]

# Published text names no source (owner, 2026-12-24): sources stay in the research report, never in the body.
SOURCE_NAMES = [
    "AAD", "NHS", "FDA", "WHO", "NIH", "EFSA", "NICE", "PubMed", "Cochrane", "کاکرین", "آکادمی درماتولوژی",
    "سازمان غذا و دارو", "سازمان جهانی بهداشت", "انجمن", "مجلهٔ", "مجله‌ی", "به گفتهٔ", "طبق گزارش", "پژوهشگران",
]

# Guide and page bodies are خودمانی (owner, 2026-12-24): written-only forms that colloquial Persian replaces.
FORMAL_FORMS = ["اگر", "بگذارید", "این‌گونه", "بسیاری از", "می‌توانید", "نمی‌توانید", "هستید", "بزنید", "کنید",
                "می‌کنید", "می‌شود", "نمی‌شود", "آن‌ها", "یک "]

BUREAUCRATIC = ["می‌باشد", "نمی‌باشد", "میباشد", "جهت", "می‌گردد", "می‌نماید", "نمودن", "فلذا", "لذا", "مذکور"]

MISSING_ZWNJ = [
    r"(?<!\S)ن?می (?=" + PERSIAN_LETTER + ")", r"ضد آفتاب", r"مرطوب کننده", r"پاک کننده", r"روشن کننده",
    r"به خصوص", r"آسیب دیده", r"\S+ ها(?!" + PERSIAN_LETTER + ")", r"\S+ های(?!" + PERSIAN_LETTER + ")",
]

GENERIC_ANCHORS = ["اینجا", "کلیک کنید", "این لینک", "لینک", "بیشتر بخوانید", "ادامه"]

# Hutana has no pharmacist on staff (owner, 2026-12-24): the caution line names only «پزشک».
CAUTION = "جای مشورت با پزشک را نمی‌گیرد"
CAUTION_LINE = ("این راهنما برای آگاهی عمومی است و جای مشورت با پزشک را نمی‌گیرد. پیش از مصرف، برگهٔ راهنمای محصول را "
                "بخوانید و اگر حساسیت یا بیماری پوستی دارید با پزشک مشورت کنید.")

WORD_RANGE = {"guide": (900, 1800), "page": (150, 1800)}
LINK_RANGE = {"guide": (4, 10)}


class Body(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.stack = []
        self.headings = []  # (level, text)
        self.paragraphs = []
        self.list_items = []
        self.links = []  # (href, text)
        self.text_parts = []
        self._href = None
        self._buf = []

    def handle_starttag(self, tag, attrs):
        self.stack.append(tag)
        if tag in ("h1", "h2", "h3", "h4", "p", "li"):
            self._buf = []
        if tag == "a":
            self._href = dict(attrs).get("href", "")
            self._anchor = []

    def handle_endtag(self, tag):
        if tag in ("h1", "h2", "h3", "h4"):
            self.headings.append((int(tag[1]), "".join(self._buf).strip()))
        if tag == "p":
            self.paragraphs.append("".join(self._buf).strip())
        if tag == "li":
            self.list_items.append("".join(self._buf).strip())
        if tag == "a" and self._href is not None:
            self.links.append((self._href, "".join(self._anchor).strip()))
            self._href = None
        if self.stack and self.stack[-1] == tag:
            self.stack.pop()

    def handle_data(self, data):
        self._buf.append(data)
        self.text_parts.append(data)
        if self._href is not None:
            self._anchor.append(data)

    def text(self):
        return " ".join(self.text_parts)


def normalize(value):
    return re.sub(r"\s+", " ", value.replace(ZWNJ, " ").replace("ي", "ی").replace("ك", "ک")).strip()


def has_keyword(text, keyword):
    if not keyword:
        return False
    text, keyword = normalize(text), normalize(keyword)
    if keyword in text:
        return True
    tokens = [t for t in keyword.split() if len(t) > 1]
    return all(t in text for t in tokens)


def word_pattern(word):
    return re.compile("(?<!" + PERSIAN_LETTER + ")" + re.escape(word) + "(?!" + PERSIAN_LETTER + ")")


class Report:
    def __init__(self):
        self.lines = []
        self.failed = False

    def add(self, status, rule, note=""):
        self.lines.append(f"{status:4} {rule}" + (f": {note}" if note else ""))
        if status == "FAIL":
            self.failed = True

    def check(self, ok, rule, note_fail, note_pass="", warn=False):
        self.add("PASS" if ok else ("WARN" if warn else "FAIL"), rule, note_pass if ok else note_fail)


def check_short_field(report, name, value, low, high):
    if value is None:
        return
    length = len(value)
    report.check(low <= length <= high, f"{name} length", f"{length} (needs {low}–{high})", f"{length}")
    if name != "title":
        report.check("هوتانا" not in value, f"{name} without «هوتانا»", "contains «هوتانا»")
    found = [w for w in REFUSED_WORDS if word_pattern(w).search(value)]
    report.check(not found, f"{name} refused words", "، ".join(found))


def inline_text(source):
    """The text with inline tags (links, bold, italics) removed in place, so «چرب</a>.» stays «چرب.»."""
    flat = re.sub(r"</?(?:a|strong|b|em|i|u|s|span)\b[^>]*>", "", source)
    return html.unescape(re.sub(r"<[^>]+>", " ", flat))


def check_typography(report, text, body, source):
    persian = PERSIAN_LETTER
    text = inline_text(source)
    latin_marks = sorted({m.group(0).strip() for m in re.finditer(persian + r"\s*[,;?](?=\s|$)", text)})
    report.check(not latin_marks, "Persian punctuation", "Latin marks after Persian text: " + " ".join(latin_marks[:8]),
                 warn=True)
    before = re.findall(persian + r"\s+[،؛؟.:]", text)
    report.check(not before, "no space before punctuation", f"{len(before)} found", warn=True)
    after = re.findall(r"[،؛؟](?=" + persian + ")", text)
    report.check(not after, "space after punctuation", f"{len(after)} marks with no space after", warn=True)
    doubled = sum(1 for p in body.paragraphs + body.list_items if "  " in p)
    report.check(not doubled, "no double spaces", f"{doubled} paragraphs with double spaces", warn=True)
    report.check('"' not in text, "«» quotes", 'straight quotes "…" found; use «…»', warn=True)
    report.check("..." not in text, "ellipsis", "«...» found; use «…»", warn=True)
    repeated = sorted({m.group(0) for m in re.finditer(r"(?<!" + persian + r")(" + persian + r"+) \1(?!" + persian + ")",
                                                       text)})
    report.check(not repeated, "repeated words", "، ".join(repeated[:8]), warn=True)


def check_structure(report, source, body, record_type):
    # Pasted text often fakes the structure: bold lines for headings, «*» for bullets, «***» for a divider.
    fake_headings = re.findall(r"<p[^>]*>\s*<(?:strong|b)>([^<]{3,90})</(?:strong|b)>\s*</p>", source)
    report.check(not fake_headings or body.headings, "real headings",
                 f"no H2/H3, {len(fake_headings)} bold paragraphs look like headings; the site builds «فهرست مطالب» "
                 "only from H2/H3")
    text_bullets = sum(1 for p in body.paragraphs if re.match(r"^\s*[*•\-–]\s", p))
    report.check(not text_bullets, "real lists", f"{text_bullets} paragraphs start with «*», «•» or «-»; use <ul>")
    report.check(not any(re.fullmatch(r"\s*(\*{3,}|-{3,}|_{3,})\s*", p) for p in body.paragraphs), "real divider",
                 "a «***» paragraph; use <hr> or remove it", warn=True)
    padded = re.findall(r"<(?:strong|b|em|h[2-3])[^>]*>\s+\S", source)
    report.check(not padded, "no space inside bold or headings", f"{len(padded)} start with a space", warn=True)
    levels = [level for level, _ in body.headings]
    report.check(1 not in levels, "no H1 in body", "body has an <h1>; the page title is the H1")
    skipped = any(b - a > 1 for a, b in zip([1] + levels, levels))
    report.check(not skipped, "heading order", "a heading level is skipped (e.g. H3 before any H2)")
    report.check(not body.headings or source.lstrip().lower().startswith("<p"), "opening paragraph",
                 "the body starts with a heading; open with a paragraph", warn=True)
    texts = [t for _, t in body.headings]
    report.check(all(texts), "no empty headings", "an empty heading found")
    dupes = sorted({t for t in texts if t and texts.count(t) > 1})
    report.check(not dupes, "unique headings", "، ".join(dupes), warn=True)
    # The site lists every H2 and H3 in the article's «فهرست مطالب» (owner, 2026-12-28).
    toc_bad = [t for t in texts if len(t.split()) > 9 or re.search(r"[.:：]$", t)]
    report.check(not toc_bad, "headings read well in «فهرست مطالب»",
                 "too long or ending in «.»/«:»: " + " | ".join(toc_bad[:5]), warn=True)
    long_paragraphs = [p for p in body.paragraphs if len([s for s in re.split(r"[.؟?!]\s", p) if s.strip()]) > 5]
    report.check(not long_paragraphs, "paragraph length", f"{len(long_paragraphs)} paragraphs over 5 sentences",
                 warn=True)
    sentences = [s for p in body.paragraphs + body.list_items for s in re.split(r"[.؟?؛]", p) if s.strip()]
    long_ones = [s for s in sentences if len(s.split()) > 35]
    report.check(not long_ones, "sentence length", f"{len(long_ones)} sentences over 35 words", warn=True)
    stiff = [p for p in BUREAUCRATIC if word_pattern(p).search(" ".join(body.paragraphs))]
    report.check(not stiff, "bureaucratic words", "، ".join(stiff), warn=True)
    report.check("!" not in body.text(), "no exclamation marks", "found «!»", warn=True)
    if record_type == "guide":
        markers = source.count("[[products]]")
        alone = any(p.strip() == "[[products]]" for p in body.paragraphs)
        report.check(markers <= 1 and (markers == 0 or alone), "[[products]] placement",
                     f"{markers} found; at most one, alone in its paragraph")
        report.check(markers == 1, "[[products]] present",
                     "no [[products]]: the featured products show only after the whole text", warn=True)
    if CAUTION in body.text():
        last = body.paragraphs[-1] if body.paragraphs else ""
        report.check(CAUTION in last, "caution line at the end", "the caution line is not the last paragraph",
                     warn=True)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("file")
    parser.add_argument("--keyword", default="")
    parser.add_argument("--type", default="guide",
                        choices=["guide", "page", "category", "subcategory", "brand", "tag", "product"])
    parser.add_argument("--title")
    parser.add_argument("--seo-title")
    parser.add_argument("--meta")
    parser.add_argument("--ymyl", action="store_true")
    parser.add_argument("--proofread", action="store_true")
    args = parser.parse_args()

    with open(args.file, encoding="utf-8") as handle:
        source = handle.read()

    body = Body()
    body.feed(source)
    text = html.unescape(body.text())
    words = len(re.findall(r"\S+", text))
    report = Report()

    if not args.proofread:
        found = sorted({w for w in REFUSED_WORDS if word_pattern(w).search(text)})
        report.check(not found, "refused words", "، ".join(found))

    report.check("ي" not in text and "ك" not in text, "ی and ک", "Arabic ي or ك found")

    latin_digits = [m.group(0) for m in re.finditer(r"(?<![A-Za-z0-9])[0-9]+(?:[.,][0-9]+)?%?(?![A-Za-z0-9])", text)]
    report.check(not latin_digits, "Persian digits", "Latin digits in text: " + "، ".join(latin_digits[:8]), warn=True)

    zwnj = sorted({m.group(0) for p in MISSING_ZWNJ for m in re.finditer(p, text)})
    report.check(not zwnj, "نیم‌فاصله", "، ".join(zwnj[:10]), warn=True)

    check_typography(report, text, body, source)
    if args.proofread:
        check_structure(report, source, body, args.type)
        print("\n".join(report.lines))
        sys.exit(1 if report.failed else 0)

    # No sources in published text (owner, 2026-12-24): no «منابع» list, no [۱] citations, no named source.
    report.check(not re.search(r"<h[2-6][^>]*>\s*(منابع|منبع|References)\s*</h[2-6]>", source),
                 "no «منابع» section", "remove the reference list; sources stay in the research report")
    citations = re.findall(r"\[\s*[۰-۹0-9]+(?:\s*[،,]\s*[۰-۹0-9]+)*\s*\]", text)
    report.check(not citations, "no citation numbers", "، ".join(citations[:6]))
    named = [n for n in SOURCE_NAMES if (re.search(r"\b" + n + r"\b", text) if n.isascii() else n in text)]
    report.check(not named, "no named sources", "، ".join(named), warn=True)
    labelled = sum(1 for item in body.list_items if re.match(r"^\s*[^:：]{1,40}[:：]", item))
    report.check(labelled <= 6, "varied shape", f"{labelled} list items start with «label:»; mix prose and lists",
                 warn=True)

    if args.type in ("guide", "page"):
        spoken = text.replace(CAUTION_LINE, " ")
        formal = sum(len(word_pattern(f.strip()).findall(spoken)) for f in FORMAL_FORMS)
        report.check(formal <= 5, "خودمانی voice", f"{formal} written-only forms (اگر، می‌کنید، می‌شود…); "
                                                     "write the body in colloquial Persian", warn=True)

    report.check("!" not in text and "！" not in text, "no exclamation marks", "found «!»")

    ai = [p for p in AI_PHRASES if word_pattern(p).search(text)]
    report.check(not ai, "AI phrases", "، ".join(ai), warn=True)
    stiff = [p for p in BUREAUCRATIC if word_pattern(p).search(text)]
    report.check(not stiff, "bureaucratic words", "، ".join(stiff), warn=True)

    sentences = [s for s in re.split(r"[.؟?؛\n]", text) if s.strip()]
    long_ones = [s for s in sentences if len(s.split()) > 35]
    report.check(not long_ones, "sentence length", f"{len(long_ones)} sentences over 35 words", warn=True)

    levels = [level for level, _ in body.headings]
    report.check(1 not in levels, "no H1 in body", "body has an <h1>")
    skipped = any(b - a > 1 for a, b in zip([1] + levels, levels))
    report.check(not skipped, "heading order", "a heading level is skipped (e.g. H3 before any H2)", warn=True)

    external = [h for h, _ in body.links if re.match(r"^(https?:)?//", h)]
    report.check(not external, "links are site paths", "، ".join(external))
    bad_anchor = [a or "(empty)" for _, a in body.links if not a or a in GENERIC_ANCHORS]
    report.check(not bad_anchor, "descriptive anchors", "، ".join(bad_anchor))
    hrefs = [h for h, _ in body.links]
    dupes = sorted({h for h in hrefs if hrefs.count(h) > 1})
    report.check(not dupes, "each link once", "، ".join(dupes), warn=True)
    if args.type in LINK_RANGE:
        low, high = LINK_RANGE[args.type]
        count = len(hrefs)
        report.check(low <= count <= high, "internal links", f"{count} (needs {low}–{high})", f"{count}", warn=True)
    # Hutana has no pharmacist on staff (owner, 2026-12-22): /pharmacist is never linked from content.
    report.check("/pharmacist" not in hrefs, "no /pharmacist link", "remove the /pharmacist link")

    markers = source.count("[[products]]")
    if args.type == "guide":
        alone = any(p.strip() == "[[products]]" for p in body.paragraphs)
        report.check(markers == 1 and alone, "[[products]]", f"{markers} found; needs one, alone in its paragraph")
        prices = [w for w in ["تومان", "ریال", "تخفیف", "پرفروش"] if w in text]
        report.check(not prices, "no prices or ratings", "، ".join(prices))
    else:
        report.check(markers == 0, "no [[products]]", "only guides use it")

    if args.ymyl:
        report.check(CAUTION in text, "caution line", "missing the caution line of guide-writing.md")

    if args.type in WORD_RANGE:
        low, high = WORD_RANGE[args.type]
        report.check(low <= words <= high, "length", f"{words} words (usually {low}–{high})", f"{words} words", warn=True)
    else:
        report.add("INFO", "length", f"{words} words")

    if args.keyword:
        opening = body.paragraphs[0] if body.paragraphs else ""
        report.check(has_keyword(opening, args.keyword), "keyword in opening", "first paragraph lacks it")
        h2s = [t for level, t in body.headings if level == 2]
        report.check(any(has_keyword(h, args.keyword) for h in h2s), "keyword in an H2", "no H2 has it")
        if args.title is not None:
            report.check(has_keyword(args.title, args.keyword), "keyword in H1", "the title lacks it")
        if args.seo_title is not None:
            first = normalize(args.seo_title).startswith(normalize(args.keyword).split()[0])
            report.check(first, "keyword first in SEO title", "the SEO title does not start with it", warn=True)
        uses = normalize(text).count(normalize(args.keyword))
        limit = max(3, words // 150)
        report.check(uses <= limit, "no keyword stuffing", f"{uses} exact uses in {words} words (max {limit})",
                     f"{uses} exact uses")

    check_short_field(report, "title", args.title, 3, 90)
    check_short_field(report, "seo_title", args.seo_title, 10, 51)
    check_short_field(report, "meta", args.meta, 70, 155)

    print("\n".join(report.lines))
    sys.exit(1 if report.failed else 0)


if __name__ == "__main__":
    main()
