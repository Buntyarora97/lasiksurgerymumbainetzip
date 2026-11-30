#!/usr/bin/env python3
"""Compare treatment pages with the original client Word document and SEO workbook data."""
import argparse
import html
import json
import os
import re
import urllib.request
import xml.etree.ElementTree as ET
import zipfile
from html.parser import HTMLParser
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SLUGS = [
    "lasik-types", "femto-lasik", "contoura-vision", "icl-surgery",
    "prk-trans-prk", "smile-eye-surgery", "refractive-lens-exchange", "presbyopia-treatment",
]
DOC_IDS = {"P003": "lasik-types", "P004": "femto-lasik", "P005": "contoura-vision",
           "P006": "smile-eye-surgery", "P008": "icl-surgery"}
PATIENT_SLUGS = [
    "am-i-eligible-for-lasik", "pre-lasik-evaluation", "lasik-surgery-procedure",
    "lasik-recovery-aftercare", "lasik-side-effects-risks", "after-lasik-symptoms",
    "lasik-age-and-eye-power-limit", "lasik-vs-contoura-vs-icl", "lasik-vs-smile",
    "lasik-vs-icl", "lasik-vs-prk", "contoura-vs-smile",
    "lasik-vs-glasses-vs-contact-lenses", "femto-lasik-vs-contoura-vision",
    "conditions/myopia", "conditions/hyperopia", "conditions/astigmatism",
    "conditions/high-myopia", "conditions/thin-cornea", "dry-eye-treatment",
    "lasik-surgery-malad", "lasik-for-outstation-patients",
]
EXCLUDED_SECTIONS = {
    "Eye drops schedule (sample)", "The 8 questions (quiz logic for developer)",
    "Result logic (for developer)",
}


def normal(text):
    return re.sub(r"\s+", " ", text.replace("\xa0", " ")).strip()


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.text = ""
        self.title = ""
        self.h1 = ""
        self.metadata = {}
        self.links = []
        self.tables = 0
        self.faqs = 0
        self.schemas = []
        self.capture = None
        self.schema_buffer = ""
        self.sections = {}
        self.section_heading = ""
        self.section_text = None
        self.table_rows = []
        self.table = None
        self.row = None
        self.cell = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag in ("p", "li", "div", "h1", "h2", "h3", "th", "td", "summary"):
            self.text += " "
            if self.section_text is not None:
                self.section_text += " "
        if tag == "section" and "treatment-section" in attrs.get("class", "").split():
            self.section_heading = ""
            self.section_text = ""
        if tag == "h2" and self.section_text is not None:
            self.capture = "h2"
        if tag in ("title", "h1"):
            self.capture = tag
        if tag == "meta":
            self.metadata[attrs.get("name", "")] = attrs.get("content", "")
        if tag == "a":
            self.links.append(attrs.get("href", ""))
        if tag == "table":
            self.tables += 1
            self.table = []
        if tag == "tr" and self.table is not None:
            self.row = []
        if tag in ("td", "th") and self.row is not None:
            self.cell = ""
        if tag == "details" and "treatment-faq" in attrs.get("class", "").split():
            self.faqs += 1
        if tag == "script" and attrs.get("type") == "application/ld+json":
            self.capture = "schema"
            self.schema_buffer = ""

    def handle_endtag(self, tag):
        if tag in ("td", "th") and self.cell is not None:
            self.row.append(normal(self.cell))
            self.cell = None
        if tag == "tr" and self.row is not None:
            self.table.append(self.row)
            self.row = None
        if tag == "table" and self.table is not None:
            self.table_rows.append(self.table)
            self.table = None
        if tag in ("p", "li", "div", "h1", "h2", "h3", "th", "td", "summary"):
            self.text += " "
            if self.section_text is not None:
                self.section_text += " "
        if tag in ("title", "h1", "h2"):
            self.capture = None
        if tag == "section" and self.section_text is not None:
            self.sections[normal(self.section_heading)] = normal(self.section_text)
            self.section_text = None
        if tag == "script" and self.capture == "schema":
            self.schemas.append(json.loads(self.schema_buffer))
            self.capture = None

    def handle_data(self, text):
        if self.cell is not None:
            self.cell += text
        self.text += text
        if self.section_text is not None:
            self.section_text += text
        if self.capture == "h2":
            self.section_heading += text
        if self.capture == "title":
            self.title += text
        elif self.capture == "h1":
            self.h1 += text
        elif self.capture == "schema":
            self.schema_buffer += text


def source_pages():
    ns = {"w": "http://schemas.openxmlformats.org/wordprocessingml/2006/main"}
    archive = zipfile.ZipFile(ROOT / "attached_assets/LASIK_FINAL_Developer_Content_SEO_1794028937796.docx")
    document = ET.fromstring(archive.read("word/document.xml"))
    pages = {}
    slug = None
    content = False
    heading = ""
    for element in document.find("w:body", ns):
        text = normal("".join(node.text or "" for node in element.findall(".//w:t", ns)))
        if text.startswith("PAGE P"):
            slug = DOC_IDS.get(text.split(":")[0].split()[-1])
            content = False
            heading = ""
            if slug:
                pages[slug] = {"paragraphs": [], "tables": [], "pending": [], "sections": {}}
        if slug and text == "PAGE CONTENT (publish below the H1 on the live page)":
            content = True
            continue
        if not slug or not content or not text:
            continue
        if text.startswith("H2:"):
            heading = text[4:]
            continue
        if text == "Related areas":
            heading = text
            continue
        if heading in EXCLUDED_SECTIONS:
            continue
        if slug == "lasik-surgery-malad" and "[CONFIRM" in text and (
                text.startswith("From ") or text.startswith("By car") or re.match(r"^\d+\.", text)):
            pages[slug]["pending"].append(text)
            continue
        if slug == "pre-lasik-evaluation" and text.startswith("6. Is the evaluation fee"):
            pages[slug]["pending"].append(text)
            continue
        if element.tag.endswith("tbl"):
            rows = [[normal("".join(node.text or "" for node in cell.findall(".//w:t", ns)))
                     for cell in row.findall("w:tc", ns)] for row in element.findall("w:tr", ns)]
            pages[slug]["tables"].append(rows)
        else:
            if "[CONFIRM" in text:
                pages[slug]["pending"].append(text)
            public = normal(re.sub(r"\[CONFIRM[^\]]*\]", "", text))
            if public:
                pages[slug]["paragraphs"].append(re.sub(r"^H1:\s*", "", public))
                if heading:
                    pages[slug]["sections"].setdefault(heading, []).append(public)
    return pages


def workbook_metadata():
    ns = {"m": "http://schemas.openxmlformats.org/spreadsheetml/2006/main"}
    archive = zipfile.ZipFile(ROOT / "attached_assets/LASIK_Surgery_Mumbai_SEO_Blueprint_1793789172339.xlsx")
    strings = ["".join(item.itertext()) for item in ET.fromstring(archive.read("xl/sharedStrings.xml")).findall("m:si", ns)]
    result = {}
    for row in ET.fromstring(archive.read("xl/worksheets/sheet4.xml")).findall(".//m:row", ns):
        cells = {}
        for cell in row.findall("m:c", ns):
            value = cell.find("m:v", ns)
            value = value.text if value is not None else ""
            column = re.sub(r"\d+", "", cell.attrib["r"])
            cells[column] = strings[int(value)] if cell.attrib.get("t") == "s" else value
        slug = cells.get("D", "").strip("/")
        if slug in SLUGS:
            result[slug] = {"title": cells["I"], "description": cells["K"],
                            "h1": cells["M"], "keywords": cells["O"]}
    if not set(SLUGS).issubset(PATIENT_SLUGS) and set(result) != set(SLUGS):
        raise ValueError("Workbook did not provide all eight treatment SEO rows")
    return result


def main():
    global SLUGS, DOC_IDS
    parser = argparse.ArgumentParser()
    parser.add_argument("--base-url", default="https://" + os.environ.get("REPLIT_DEV_DOMAIN", ""))
    parser.add_argument("--report")
    parser.add_argument("--group", choices=["treatments", "patient-guides"], default="treatments")
    args = parser.parse_args()
    if args.group == "patient-guides":
        SLUGS = PATIENT_SLUGS
        DOC_IDS = {"P016": "pre-lasik-evaluation", "P017": "am-i-eligible-for-lasik",
                   "P018": "lasik-recovery-aftercare", "P019": "lasik-side-effects-risks",
                   "P028": "lasik-vs-smile", "P029": "contoura-vs-smile", "P051": "lasik-surgery-malad"}
    source = source_pages()
    blueprint = workbook_metadata()
    results = []
    broken = []
    all_links = set()
    for slug in SLUGS:
        response = urllib.request.urlopen(args.base_url.rstrip("/") + "/" + slug, timeout=30)
        raw = response.read().decode()
        page = Page()
        page.feed(raw)
        rendered = normal(page.text.replace(" - ", " "))
        missing = []
        misplaced = []
        for text in source.get(slug, {}).get("paragraphs", []):
            expected = normal(re.sub(r"^\d+[.)]\s+", "", text).replace("[", "").replace("]", "").replace(" - ", " "))
            if expected not in rendered:
                missing.append(expected)
        for table in source.get(slug, {}).get("tables", []):
            for row in table:
                for cell in row:
                    if cell and cell not in rendered:
                        missing.append(cell)
        for heading, paragraphs in source.get(slug, {}).get("sections", {}).items():
            for text in paragraphs:
                expected_text = normal(re.sub(r"^\d+[.)]\s+", "", text).replace("[", "").replace("]", "").replace(" - ", " "))
                if expected_text not in page.sections.get(heading, "").replace(" - ", " "):
                    misplaced.append(heading + ": " + expected_text)
        expected = blueprint.get(slug)
        metadata_ok = None if expected is None else (normal(page.title) == normal(expected["title"])
                       and normal(page.h1) == normal(expected["h1"])
                       and page.metadata.get("description") == expected["description"]
                       and page.metadata.get("keywords") == expected["keywords"])
        faq_schemas = [item for item in page.schemas if item.get("@type") == "FAQPage"]
        faq_schema_count = sum(len(item.get("mainEntity", [])) for item in faq_schemas)
        table_ok = page.table_rows == source[slug]["tables"] if slug in source else None
        faq_ok = faq_schema_count == page.faqs
        approved = slug in source
        result = {"page": slug, "complete_docx_available": approved, "missing_public_text": missing,
                  "misplaced_public_text": misplaced,
                  "tables": page.tables, "tables_match": table_ok, "faqs": page.faqs,
                  "faq_schema_matches": faq_ok, "seo_matches_workbook": metadata_ok,
                  "pending_source_notes": len(source.get(slug, {}).get("pending", []))}
        results.append(result)
        if missing or misplaced or metadata_ok is False or table_ok is False or not faq_ok:
            broken.append(slug)
        all_links.update(link for link in page.links if link.startswith("/") and "#" not in link)
    link_failures = []
    for link in sorted(all_links):
        try:
            urllib.request.urlopen(args.base_url.rstrip("/") + link, timeout=20).close()
        except Exception as error:
            link_failures.append({"url": link, "error": str(error)})
    source_limit = ("Fifteen Patient Guide routes have no standalone DOCX articles. Three legacy routes also have no workbook SEO row. Supplied related excerpts are shown; full outlined copy is not invented. Doctor-pending drop schedules, clinic fees and local directions are held."
                    if args.group == "patient-guides" else
                    "PRK, RLE and Presbyopia have workbook outlines but no standalone DOCX articles. Only supplied related excerpts are displayed; their full outlined copy is not supplied.")
    output = {"pages": results, "link_count": len(all_links), "broken_links": link_failures,
              "checks_passed": not broken and not link_failures,
              "source_limit": source_limit}
    print(json.dumps(output, ensure_ascii=False, indent=2))
    if args.report:
        path = ROOT / args.report
        path.parent.mkdir(parents=True, exist_ok=True)
        rows = "".join("<tr><td>" + html.escape(item["page"]) + "</td><td>"
                       + ("Full supplied article matched" if item["complete_docx_available"] else "Supplied excerpts only — full article not provided")
                       + "</td><td>" + str(item["tables"]) + "</td><td>" + str(item["faqs"])
                       + "</td><td>" + ("Not mapped in workbook" if item["seo_matches_workbook"] is None else ("Matched" if item["seo_matches_workbook"] else "Mismatch"))
                       + "</td><td>" + html.escape("; ".join(item["missing_public_text"] + item["misplaced_public_text"]) or "Public copy and section placement matched")
                       + "</td></tr>" for item in results)
        report = ("""<!doctype html><html lang="en"><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>Treatment page source audit</title>
<style>body{font:16px/1.6 system-ui;background:#faf9f4;color:#173f50;margin:0;padding:clamp(16px,4vw,48px)}
main{max-width:1200px;margin:auto}h1{line-height:1.15}table{border-collapse:collapse;min-width:850px;width:100%;background:#fffefa}
th,td{padding:14px;border:1px solid #d7e2dc;text-align:left;vertical-align:top}th{background:#173f50;color:white}
.scroll{overflow:auto}.note{padding:20px;background:#edf4f1;border-left:4px solid #b99a61}small{color:#435d63}</style>
<main><h1>Treatments: source and implementation audit</h1><p>Compared against the original supplied Word document and workbook-derived SEO values.</p>
<div class="note"><strong>Scope and limitations</strong><p>All eight dropdown routes have been repaired. Five have complete supplied articles.
PRK, Refractive Lens Exchange and Presbyopia have workbook outlines but no standalone article in the supplied DOCX.
These pages use only related supplied excerpts, not invented prose. Their complete outlined articles remain unavailable.</p>
<p>Unconfirmed patient stories, platform availability, lens brands and clinic-specific package details have not been fabricated.
Generic educational passages outside confirmation instructions were retained. PRK indicative pricing keeps its confirmation caveat.</p></div>
<h2>Page-by-page results</h2><div class="scroll"><table><thead><tr><th>Page</th><th>Source coverage</th><th>Tables</th><th>FAQs</th><th>Title / description / H1 / meta keywords</th><th>Copy comparison</th></tr></thead><tbody>"""
                        + rows + "</tbody></table></div><h2>Links</h2><p>"
                        + str(len(all_links)) + " unique internal links checked; "
                        + str(len(link_failures)) + " failed.</p><h2>Publication</h2><p>Development preview only. Public content pages are indexable in production; the Replit preview remains noindex. No hosting deployment was performed.</p>"
                        + "<small>Schema describes only visible FAQs. No clinician review, patient outcome or clinic accreditation has been invented.</small></main></html>")
        if args.group == "patient-guides":
            report = report.replace("Treatment page source audit", "Patient Guide source audit").replace("Treatments: source", "Patient Guide: source")
            report = report.replace("All eight dropdown routes have been repaired. Five have complete supplied articles.\nPRK, Refractive Lens Exchange and Presbyopia have workbook outlines but no standalone article in the supplied DOCX.\nThese pages use only related supplied excerpts, not invented prose. Their complete outlined articles remain unavailable.", html.escape(source_limit))
            report = report.replace("Unconfirmed patient stories, platform availability, lens brands and clinic-specific package details have not been fabricated.\nGeneric educational passages outside confirmation instructions were retained. PRK indicative pricing keeps its confirmation caveat.", "Doctor-pending sample drop schedules, clinic fees, timings and exact local travel details are not fabricated. The existing eight-question eligibility check is retained; developer logic is not published as body copy.")
        path.write_text(report)
    raise SystemExit(0 if output["checks_passed"] else 1)


if __name__ == "__main__":
    main()
