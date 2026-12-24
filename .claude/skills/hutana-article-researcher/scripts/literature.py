#!/usr/bin/env python3
"""Search and verify scientific literature for hutana-article-researcher (read-only, standard library only).

Uses NCBI E-utilities (PubMed), Europe PMC and Crossref, all public and free. Every command prints JSON.

  search    PubMed search, strongest study types first, with metadata (PMID, DOI, PMCID, types, retraction flag).
  abstract  The abstract of one or more PMIDs, as PubMed holds it.
  fulltext  The open-access full text of a PMCID from Europe PMC, saved as plain text (or "not available").
  verify    Checks PMIDs and DOIs exist and returns their real title, journal, year and retraction status.

Examples:
  python3 literature.py search "niacinamide topical" --types sr,ma,rct --years 10 --max 15
  python3 literature.py abstract 24993939 31789212
  python3 literature.py fulltext PMC6458975 --out /tmp/paper.txt
  python3 literature.py verify --pmid 24993939 --doi 10.1111/jocd.12114
  python3 literature.py verify --ledger research-<slug>/sources.json
"""

import argparse
import json
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET
from datetime import date

EUTILS = "https://eutils.ncbi.nlm.nih.gov/entrez/eutils/"
EUROPE_PMC = "https://www.ebi.ac.uk/europepmc/webservices/rest/"
CROSSREF = "https://api.crossref.org/works/"
USER_AGENT = "hutana-article-researcher/1.0 (mailto:info@hutana.ir)"

# PubMed publication-type filters, strongest evidence first.
TYPES = {
    "sr": '"systematic review"[pt]',
    "ma": '"meta-analysis"[pt]',
    "rct": '"randomized controlled trial"[pt]',
    "ct": '"clinical trial"[pt]',
    "guideline": '("guideline"[pt] OR "practice guideline"[pt])',
    "review": '"review"[pt]',
    "obs": '("observational study"[pt] NOT ("review"[pt] OR "clinical trial"[pt]))',
}
RANK = ["Meta-Analysis", "Systematic Review", "Practice Guideline", "Guideline", "Consensus Statement",
        "Randomized Controlled Trial",
        "Clinical Trial", "Observational Study", "Review"]

_last_call = [0.0]


def get(url, accept="application/json"):
    """GET with NCBI's 3 requests a second limit and one retry."""
    for attempt in range(2):
        wait = 0.4 - (time.time() - _last_call[0])
        if wait > 0:
            time.sleep(wait)
        _last_call[0] = time.time()
        request = urllib.request.Request(url, headers={"User-Agent": USER_AGENT, "Accept": accept})
        try:
            with urllib.request.urlopen(request, timeout=20) as response:
                return response.status, response.read().decode("utf-8", "replace")
        except urllib.error.HTTPError as error:
            if error.code in (429, 500, 502, 503) and attempt == 0:
                time.sleep(2)
                continue
            return error.code, ""
        except (urllib.error.URLError, TimeoutError, OSError) as error:
            if attempt == 0:
                time.sleep(2)
                continue
            return 0, str(getattr(error, "reason", error))
    return 0, ""


def summaries(pmids):
    """esummary for PMIDs → list of normalized records."""
    if not pmids:
        return []
    status, body = get(EUTILS + "esummary.fcgi?" + urllib.parse.urlencode(
        {"db": "pubmed", "id": ",".join(pmids), "retmode": "json"}))
    if status != 200:
        return [{"pmid": p, "status": f"error {status}"} for p in pmids]
    result = json.loads(body).get("result", {})
    records = []
    for pmid in pmids:
        item = result.get(pmid)
        if not item or "error" in item:
            records.append({"pmid": pmid, "status": "not_found"})
            continue
        ids = {a["idtype"]: a["value"] for a in item.get("articleids", [])}
        types = item.get("pubtype", [])
        authors = [a["name"] for a in item.get("authors", [])]
        records.append({
            "pmid": pmid,
            "status": "ok",
            "title": item.get("title", "").rstrip("."),
            "authors": authors[:3] + (["et al."] if len(authors) > 3 else []),
            "journal": item.get("fulljournalname") or item.get("source", ""),
            "year": (item.get("pubdate") or "")[:4],
            "pubdate": item.get("pubdate", ""),
            "types": types,
            "evidence_rank": next((i for i, t in enumerate(RANK) if t in types), len(RANK)),
            "doi": ids.get("doi", ""),
            "pmcid": ids.get("pmc", ""),
            "retracted": "Retracted Publication" in types,
            "has_retraction_notice": "Retraction of Publication" in types,
            "url": f"https://pubmed.ncbi.nlm.nih.gov/{pmid}/",
        })
    return records


def command_search(args):
    term = args.query
    if args.types:
        filters = [TYPES[t] for t in args.types.split(",") if t in TYPES]
        if filters:
            term = f"({term}) AND ({' OR '.join(filters)})"
    if args.years:
        start = date.today().year - args.years
        term += f' AND ("{start}"[dp] : "3000"[dp])'
    if not args.any_language:
        term += " AND english[la]"
    term += " NOT retracted publication[pt]"
    status, body = get(EUTILS + "esearch.fcgi?" + urllib.parse.urlencode(
        {"db": "pubmed", "term": term, "retmode": "json", "retmax": args.max, "sort": args.sort}))
    if status != 200:
        print(json.dumps({"error": f"PubMed esearch failed ({status})", "term": term}))
        return 1
    found = json.loads(body)["esearchresult"]
    records = summaries(found.get("idlist", []))
    if args.by_evidence:
        records.sort(key=lambda r: (r.get("evidence_rank", 99), -int(r.get("year") or 0)))
    print(json.dumps({"term": term, "count": int(found.get("count", 0)), "records": records},
                     ensure_ascii=False, indent=1))
    return 0


def command_abstract(args):
    status, body = get(EUTILS + "efetch.fcgi?" + urllib.parse.urlencode(
        {"db": "pubmed", "id": ",".join(args.pmids), "retmode": "xml"}), accept="application/xml")
    if status != 200:
        print(json.dumps({"error": f"PubMed efetch failed ({status})"}))
        return 1
    out = []
    root = ET.fromstring(body)
    for article in root.findall(".//PubmedArticle") + root.findall(".//PubmedBookArticle"):
        pmid = article.findtext(".//PMID")
        parts = []
        for node in article.findall(".//Abstract/AbstractText"):
            label = node.get("Label")
            text = "".join(node.itertext()).strip()
            parts.append(f"{label}: {text}" if label else text)
        out.append({
            "pmid": pmid,
            "title": "".join(next((n for n in (article.find(".//ArticleTitle"), article.find(".//BookTitle"))
                                   if n is not None), ET.Element("x")).itertext()).strip(),
            "abstract": "\n".join(parts) or "(no abstract in PubMed)",
            "source": "abstract",
        })
    print(json.dumps(out, ensure_ascii=False, indent=1))
    return 0


def command_fulltext(args):
    pmcid = args.pmcid if args.pmcid.upper().startswith("PMC") else "PMC" + args.pmcid
    # PMC first (open-access subset; answers fast), then Europe PMC, which can be slow.
    status, body = get(EUTILS + "efetch.fcgi?" + urllib.parse.urlencode(
        {"db": "pmc", "id": pmcid[3:], "retmode": "xml"}), accept="application/xml")
    if status != 200 or "<sec" not in body:
        status, body = get(EUROPE_PMC + f"{pmcid}/fullTextXML", accept="application/xml")
    if status != 200 or "<sec" not in body:
        print(json.dumps({"pmcid": pmcid, "status": "not_available",
                          "note": "No open-access full text in PMC or Europe PMC; use the abstract and say so."}))
        return 0
    root = ET.fromstring(body)
    sections = []
    for sec in root.iter("sec"):
        title = sec.findtext("title") or ""
        paragraphs = [" ".join("".join(p.itertext()).split()) for p in sec.findall("p")]
        if paragraphs:
            sections.append((title, paragraphs))
    # Funding, conflicts and acknowledgements, for the bias check in source-evaluation.md.
    disclosures = []
    for tag in ("funding-group", "ack", "fn-group", "notes"):
        for node in root.iter(tag):
            line = " ".join("".join(node.itertext()).split())
            if line:
                disclosures.append(line)
    if disclosures:
        sections.append(("Funding, conflicts and acknowledgements", disclosures))
    text = "\n\n".join(f"## {t}\n" + "\n".join(ps) for t, ps in sections)
    with open(args.out, "w", encoding="utf-8") as handle:
        handle.write(text)
    words = len(text.split()) - sum(len(d.split()) for d in disclosures)
    # A record with only abstract-like sections (e.g. some Cochrane reviews) is not a full paper.
    source = "full_text" if words >= 1500 else "abstract_only"
    print(json.dumps({"pmcid": pmcid, "status": "ok", "source": source, "out": args.out,
                      "sections": [t for t, _ in sections], "words": words}, ensure_ascii=False))
    return 0


def crossref(doi):
    status, body = get(CROSSREF + urllib.parse.quote(doi))
    if status != 200:
        return {"doi": doi, "status": "not_found" if status == 404 else f"error {status}"}
    message = json.loads(body)["message"]
    issued = message.get("issued", {}).get("date-parts", [[None]])[0]
    updates = [u.get("type", "") for u in message.get("update-to", [])] + \
              [r for r in message.get("relation", {}) if "retract" in r]
    return {
        "doi": doi,
        "status": "ok",
        "title": (message.get("title") or [""])[0],
        "journal": (message.get("container-title") or [""])[0],
        "year": str(issued[0]) if issued and issued[0] else "",
        "type": message.get("type", ""),
        "publisher": message.get("publisher", ""),
        "retraction_or_update": updates,
        "url": f"https://doi.org/{doi}",
    }


def same_title(a, b):
    """Loose title match: the shorter title's words are almost all in the longer one."""
    words = lambda t: set(re.findall(r"[a-z0-9]+", t.lower()))
    left, right = words(a), words(b)
    if not left or not right:
        return False
    small, large = sorted((left, right), key=len)
    return len(small & large) / len(small) >= 0.8


def command_verify(args):
    if args.ledger:
        return verify_ledger(args.ledger)
    results = []
    for record in summaries(args.pmid or []):
        results.append({"id": f"PMID {record['pmid']}", **record})
    for doi in args.doi or []:
        doi = re.sub(r"^(https?://(dx\.)?doi\.org/|doi:)", "", doi.strip(), flags=re.I)
        results.append({"id": f"DOI {doi}", **crossref(doi)})
    print(json.dumps(results, ensure_ascii=False, indent=1))
    return 0 if all(r.get("status") == "ok" for r in results) else 1


def verify_ledger(path):
    """Checks every PMID and DOI in sources.json and that its title and year match the ledger."""
    with open(path, encoding="utf-8") as handle:
        ledger = json.load(handle)
    rows, ok = [], True
    for entry in ledger:
        checks = []
        if entry.get("pmid"):
            checks.append(summaries([str(entry["pmid"])])[0])
        if entry.get("doi"):
            checks.append(crossref(entry["doi"]))
        for check in checks:
            problems = []
            if check.get("status") != "ok":
                problems.append(check.get("status"))
            else:
                if not same_title(entry.get("title", ""), check.get("title", "")):
                    problems.append(f"title differs: {check.get('title')}")
                if entry.get("year") and check.get("year") and str(entry["year"]) != check["year"]:
                    problems.append(f"year {check['year']} (PubMed's print year wins; note an online-first year)")
            ok = ok and not [p for p in problems if not p.startswith("year")]
            rows.append({"n": entry.get("n"), "id": f"PMID {check['pmid']}" if "pmid" in check else f"DOI {check.get('doi')}",
                         "result": "ok" if not problems else "; ".join(problems)})
        if not checks:
            rows.append({"n": entry.get("n"), "id": entry.get("url", ""), "result": "no PMID or DOI: page source, check the URL opens"})
    print(json.dumps(rows, ensure_ascii=False, indent=1))
    return 0 if ok else 1


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = parser.add_subparsers(dest="command", required=True)

    search = sub.add_parser("search")
    search.add_argument("query", help="PubMed query in English, e.g. 'niacinamide AND (acne OR sebum)'")
    search.add_argument("--types", default="", help="comma list of: " + ",".join(TYPES))
    search.add_argument("--years", type=int, default=0, help="only the last N years")
    search.add_argument("--max", type=int, default=20)
    search.add_argument("--sort", default="relevance", choices=["relevance", "pub_date"])
    search.add_argument("--any-language", action="store_true", help="drop the English-only filter")
    search.add_argument("--by-evidence", action="store_true",
                        help="order by study type instead of PubMed relevance (use with a focused query)")
    search.set_defaults(run=command_search)

    abstract = sub.add_parser("abstract")
    abstract.add_argument("pmids", nargs="+")
    abstract.set_defaults(run=command_abstract)

    fulltext = sub.add_parser("fulltext")
    fulltext.add_argument("pmcid")
    fulltext.add_argument("--out", required=True)
    fulltext.set_defaults(run=command_fulltext)

    verify = sub.add_parser("verify")
    verify.add_argument("--pmid", nargs="*")
    verify.add_argument("--doi", nargs="*")
    verify.add_argument("--ledger", help="sources.json: verify every entry and compare titles and years")
    verify.set_defaults(run=command_verify)

    args = parser.parse_args()
    sys.exit(args.run(args))


if __name__ == "__main__":
    main()
