#!/usr/bin/env python3
"""Verify workbook-brief drafts, SEO values, early links and review safeguards."""
import argparse
import html
import json
import os
import re
import urllib.error
import urllib.parse
import urllib.request
import zipfile
from html.parser import HTMLParser
from pathlib import Path
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parents[1]
WORKBOOK = ROOT / "attached_assets/LASIK_Surgery_Mumbai_SEO_Blueprint_1793789172339.xlsx"
DOCUMENT = ROOT / "attached_assets/LASIK_FINAL_Developer_Content_SEO_1794028937796.docx"


def norm(value):
    return re.sub(r"\s+", " ", value).strip()


class Blog(HTMLParser):
    def __init__(self):
        super().__init__()
        self.title = self.h1 = self.body = ""
        self.meta = {}
        self.canonical = ""
        self.capture = None
        self.depth = 0
        self.body_links = []
        self.first_link_words = {}
        self.headings = []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag in ("title", "h1"):
            self.capture = tag
        if tag == "meta":
            self.meta[a.get("name", "")] = a.get("content", "")
        if tag == "link" and a.get("rel") == "canonical":
            self.canonical = a.get("href", "")
        if tag == "div":
            if "article-body" in a.get("class", "").split():
                self.depth = 1
            elif self.depth:
                self.depth += 1
        if self.depth:
            if tag in ("h2", "h3", "p", "li", "td"):
                self.body += " "
            if tag == "h2":
                self.headings.append("")
            if tag == "a":
                href = a.get("href", "")
                self.body_links.append(href)
                self.first_link_words.setdefault(href.rstrip("/"), len(self.body.split()))

    def handle_endtag(self, tag):
        if tag in ("title", "h1"):
            self.capture = None
        if tag == "div" and self.depth:
            self.depth -= 1
        if self.depth and tag in ("h2", "h3", "p", "li"):
            self.body += " "

    def handle_data(self, data):
        if self.capture == "title":
            self.title += data
        if self.capture == "h1":
            self.h1 += data
        if self.depth:
            self.body += data


def workbook_rows():
    ns = {"s": "http://schemas.openxmlformats.org/spreadsheetml/2006/main"}
    with zipfile.ZipFile(WORKBOOK) as z:
        strings = ["".join(e.itertext()) for e in ET.fromstring(z.read("xl/sharedStrings.xml"))]
        result = []
        for row in ET.fromstring(z.read("xl/worksheets/sheet7.xml")).findall(".//s:row", ns):
            values = {}
            for c in row.findall("s:c", ns):
                value = c.find("s:v", ns)
                if value is None:
                    continue
                values[re.sub(r"\d", "", c.attrib["r"])] = strings[int(value.text)] if c.attrib.get("t") == "s" else value.text
            if re.fullmatch(r"B\d{3}", values.get("A", "")):
                result.append(values)
    return result


def main():
    args = argparse.ArgumentParser()
    args.add_argument("--base", default="https://" + os.environ["REPLIT_DEV_DOMAIN"])
    args.add_argument("--report", default="generated-artifacts/blog-content-audit.html")
    options = args.parse_args()
    results = []
    links = set()
    for row in workbook_rows():
        with urllib.request.urlopen(options.base.rstrip("/") + row["D"]) as response:
            page = Blog()
            page.feed(response.read().decode())
        required = row["O"].rstrip("/")
        first_link = page.first_link_words.get(required)
        metadata = (
            norm(page.title) == norm(row["F"])
            and norm(page.h1) == norm(row["C"])
            and norm(page.meta.get("description", "")) == norm(row["H"])
            and norm(page.meta.get("keywords", "")) == norm(row["J"] + ", " + row["K"])
            and urllib.parse.urlparse(page.canonical).path.rstrip("/") == row["D"].rstrip("/")
        )
        links.update(h for h in page.body_links if h.startswith("/") and not h.startswith("//"))
        requested_min, requested_max = [
            int(part.replace(",", "").strip()) for part in row["N"].split("-")
        ]
        body_words = len(page.body.split())
        robots = page.meta.get("robots", "").lower()
        results.append({
            "id": row["A"], "url": row["D"], "title": row["C"],
            "seo_matches_workbook": metadata,
            "approximate_body_words": body_words,
            "requested_word_range": row["N"],
            "word_count_in_range": requested_min <= body_words <= requested_max,
            "meets_implementation_minimum": body_words >= 1500,
            "required_link": row["O"],
            "required_link_in_first_150_words": first_link is not None and first_link <= 150,
            "generic_template_detected": "What the question is really asking" in page.body,
            "noindex_for_clinician_review": "noindex" in robots,
        })
    failures = []
    for link in sorted(links):
        try:
            with urllib.request.urlopen(options.base.rstrip("/") + link) as response:
                if response.status != 200:
                    failures.append(link)
        except urllib.error.HTTPError:
            failures.append(link)
    ns = {"w": "http://schemas.openxmlformats.org/wordprocessingml/2006/main"}
    with zipfile.ZipFile(DOCUMENT) as z:
        body = ET.fromstring(z.read("word/document.xml")).find("w:body", ns)
        page_starts = ["".join(t.text or "" for t in e.findall(".//w:t", ns)) for e in body]
        source_pages = [t for t in page_starts if re.match(r"PAGE P\d{3}:", t)]
        blog_starts = [t for t in page_starts if re.match(r"(?:PAGE |BLOG |ARTICLE )B\d{3}", t)]
    if blog_starts:
        raise RuntimeError("Full blog source detected; audit must compare it before proceeding.")
    valid = (
        len(results) == 64
        and all(r["seo_matches_workbook"] for r in results)
        and all(r["word_count_in_range"] for r in results)
        and all(r["meets_implementation_minimum"] for r in results)
        and all(r["required_link_in_first_150_words"] for r in results)
        and not any(r["generic_template_detected"] for r in results)
        and all(r["noindex_for_clinician_review"] for r in results)
        and not failures
    )
    output = {
        "articles": results,
        "article_count": len(results), "docx_page_articles": len(source_pages),
        "full_blog_articles_in_docx": len(blog_starts),
        "unique_internal_body_links": len(links), "broken_links": failures,
        "metadata_matches": sum(r["seo_matches_workbook"] for r in results),
        "word_counts_in_range": sum(r["word_count_in_range"] for r in results),
        "minimum_1500_matches": sum(r["meets_implementation_minimum"] for r in results),
        "early_link_matches": sum(r["required_link_in_first_150_words"] for r in results),
        "generic_template_count": sum(r["generic_template_detected"] for r in results),
        "noindex_for_clinician_review": sum(r["noindex_for_clinician_review"] for r in results),
        "complete": valid,
        "source_note": "The workbook supplied briefs and SEO fields, not finished article text. These are new drafts based on those briefs; they are not source-exact transcriptions and still require named clinician review.",
    }
    print(json.dumps(output, ensure_ascii=False, indent=2))
    rows = "".join(
        "<tr><td>" + html.escape(r["id"] + " " + r["url"]) + "</td><td>"
        + ("Matched" if r["seo_matches_workbook"] else "Mismatch") + "</td><td>"
        + str(r["approximate_body_words"]) + " / " + html.escape(r["requested_word_range"])
        + "</td><td>" + ("Matched" if r["required_link_in_first_150_words"] else "Missing or too late")
        + "</td><td>" + ("Within range" if r["word_count_in_range"] else "Outside range")
        + "</td><td>" + ("Repeated template" if r["generic_template_detected"] else "Topic-specific draft")
        + "</td><td>" + ("Noindex; review pending" if r["noindex_for_clinician_review"] else "Review gate missing")
        + "</td></tr>" for r in results
    )
    report = """<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Blog content source audit</title><style>body{margin:0;padding:clamp(16px,4vw,48px);background:#faf9f4;color:#173f50;font:16px/1.6 system-ui}main{max-width:1250px;margin:auto}h1{line-height:1.2}.note{padding:20px;background:#edf4f1;border-left:4px solid #b99a61}.scroll{overflow:auto}table{border-collapse:collapse;min-width:1000px;background:#fffefa;width:100%}th,td{padding:12px;border:1px solid #d7e2dc;text-align:left;vertical-align:top}th{background:#173f50;color:white}</style>
<main><h1>Blog content: brief-based draft audit</h1><div class="note"><strong>Drafts are not clinician-reviewed.</strong><p>""" + html.escape(output["source_note"]) + """</p><p>The audit checks all 64 workbook briefs, page metadata, word ranges, required early links, internal-link responses and the noindex gate. The workbook's planned reviewer is not treated as evidence of an actual review.</p></div>
<h2>Results for all 64 blog URLs</h2><div class="scroll"><table><thead><tr><th>Article</th><th>SEO / H1 / URL</th><th>Approximate words / requested range</th><th>Required early link</th><th>Word range</th><th>Body finding</th><th>Indexing safeguard</th></tr></thead><tbody>""" + rows + """</tbody></table></div><h2>Internal links</h2><p>""" + str(len(links)) + " unique article-body links checked; " + str(len(failures)) + """ failed.</p><h2>Before indexing</h2><p>A named ophthalmologist must review the final copy, confirm medical accuracy and sources, and record the actual reviewer and date. Until then, these pages remain noindex. No production deployment was performed.</p></main></html>"""
    path = ROOT / options.report
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(report)


if __name__ == "__main__":
    main()
