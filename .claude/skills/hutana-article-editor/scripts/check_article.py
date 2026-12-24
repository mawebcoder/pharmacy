#!/usr/bin/env python3
"""Check a Hutana text (HTML body or description) against the SEO, Persian and YMYL rules.

Prints one line per rule (PASS, WARN or FAIL) and exits 1 when anything fails.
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

BUREAUCRATIC = ["می‌باشد", "میباشد", "می‌گردد", "می‌نماید", "نمودن", "فلذا", "لذا", "مذکور"]

MISSING_ZWNJ = [
    r"(?<!\S)ن?می (?=" + PERSIAN_LETTER + ")", r"ضد آفتاب", r"مرطوب کننده", r"پاک کننده", r"روشن کننده",
    r"به خصوص", r"آسیب دیده", r"\S+ ها(?!" + PERSIAN_LETTER + ")", r"\S+ های(?!" + PERSIAN_LETTER + ")",
]

GENERIC_ANCHORS = ["اینجا", "کلیک کنید", "این لینک", "لینک", "بیشتر بخوانید", "ادامه"]

# Hutana has no pharmacist on staff (owner, 2026-12-24): the caution line names only «پزشک».
CAUTION = "جای مشورت با پزشک را نمی‌گیرد"

WORD_RANGE = {"guide": (900, 1800), "page": (150, 1800)}
LINK_RANGE = {"guide": (4, 10)}


class Body(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.stack = []
        self.headings = []  # (level, text)
        self.paragraphs = []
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
    args = parser.parse_args()

    with open(args.file, encoding="utf-8") as handle:
        source = handle.read()

    # A closing «منابع» section (hutana-article-researcher) is a Latin citation list: checked only for links.
    references = ""
    split = re.search(r"<h2[^>]*>\s*منابع\s*</h2>", source)
    if split:
        source, references = source[:split.start()], source[split.start():]

    body = Body()
    body.feed(source)
    text = html.unescape(body.text())
    words = len(re.findall(r"\S+", text))
    report = Report()

    found = sorted({w for w in REFUSED_WORDS if word_pattern(w).search(text)})
    report.check(not found, "refused words", "، ".join(found))

    report.check("ي" not in text and "ك" not in text, "ی and ک", "Arabic ي or ك found")

    latin_digits = [m.group(0) for m in re.finditer(r"(?<![A-Za-z0-9])[0-9]+(?:[.,][0-9]+)?%?(?![A-Za-z0-9])", text)]
    report.check(not latin_digits, "Persian digits", "Latin digits in text: " + "، ".join(latin_digits[:8]), warn=True)

    zwnj = sorted({m.group(0) for p in MISSING_ZWNJ for m in re.finditer(p, text)})
    report.check(not zwnj, "نیم‌فاصله", "، ".join(zwnj[:10]), warn=True)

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

    reference_links = []
    if references:
        cited = Body()
        cited.feed(references)
        reference_links = cited.links
        report.add("INFO", "references", f"«منابع» found: {len(cited.paragraphs) + references.count('<li')} entries, "
                                         "not counted in length or the text checks")
    external = [h for h, _ in body.links + reference_links if re.match(r"^(https?:)?//", h)]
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
