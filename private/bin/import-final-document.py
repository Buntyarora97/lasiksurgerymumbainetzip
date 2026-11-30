#!/usr/bin/env python3
"""Import the complete ordered Word source, including tables and hyperlink contexts."""
import hashlib
import json
import re
from pathlib import Path
from xml.etree import ElementTree as ET
from zipfile import ZipFile

ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / "attached_assets/LASIK_FINAL_Developer_Content_SEO_1794552395637.docx"
OUTPUT = ROOT / "app/app/data/final-document-source.json"
NS = {"w": "http://schemas.openxmlformats.org/wordprocessingml/2006/main"}
RID = "{http://schemas.openxmlformats.org/officeDocument/2006/relationships}id"
DEVELOPER_SECTIONS = {"The 8 questions (quiz logic for developer)", "Result logic (for developer)"}


def text(element):
    return re.sub(r"\s+", " ", "".join(t.text or "" for t in element.findall(".//w:t", NS))).strip()


def public(value):
    if value.startswith("[CONFIRM") or value.startswith("[Embed") or value.startswith("[Search-as"):
        return "Confirm"
    return re.sub(r"\[(?:CONFIRM)[^\]]*\]", "Confirm", value, flags=re.I)


def main():
    pages = {}
    current = None
    publishing = False
    heading = ""
    skip_review = False
    table_count = row_count = 0
    with ZipFile(SOURCE) as archive:
        relationships = {
            item.attrib["Id"]: item.attrib.get("Target", "")
            for item in ET.fromstring(archive.read("word/_rels/document.xml.rels"))
        }
        for part in ("word/footnotes.xml", "word/endnotes.xml"):
            if text(ET.fromstring(archive.read(part))):
                raise ValueError(f"New source text in {part} requires explicit mapping.")
        for index, element in enumerate(ET.fromstring(archive.read("word/document.xml")).find("w:body", NS)):
            value = text(element)
            if value.startswith("PAGE P"):
                current = {"source_reference": value.split(":")[0].split()[-1], "blocks": [], "link_contexts": [], "instructions": []}
                publishing = False
                heading = ""
                skip_review = False
                continue
            if current is None:
                continue
            if value.startswith("Meta URL / Slug: "):
                slug = value.split(": ", 1)[1].strip("/")
                current["slug"] = slug
                pages[slug] = current
            if not publishing:
                for prefix, key in (("Meta Title: ", "title"), ("Meta Description: ", "description"),
                                    ("Primary Keyword: ", "primary_keyword"), ("Secondary / Meta Keywords: ", "secondary_keywords")):
                    if value.startswith(prefix):
                        current[key] = value[len(prefix):]
                if value == "PAGE CONTENT (publish below the H1 on the live page)":
                    publishing = True
                continue
            if value.startswith("H1: "):
                current["h1"] = value[4:]
                continue
            if value.startswith(("H2: ", "H3: ")) or value in {"Final CTA", "Disclaimer", "Related reading", "Related areas"}:
                heading = value[4:] if value.startswith(("H2: ", "H3: ")) else value
                skip_review = False
                if heading in DEVELOPER_SECTIONS:
                    current["instructions"].append({"location": index, "heading": heading, "text": value})
                    continue
                current["blocks"].append({"type": "heading", "level": 3 if value.startswith("H3: ") else 2, "text": heading})
                if heading == "Eye drops schedule (sample)":
                    current["blocks"].append({"type": "paragraph", "text": "Drop names, frequency and taper schedule: Confirm. Use only the treating doctor’s written instructions."})
                continue
            if not value:
                continue
            if heading in DEVELOPER_SECTIONS or heading == "Eye drops schedule (sample)":
                current["instructions"].append({"location": index, "heading": heading, "text": value})
                # Still account for the held medication table in source coverage.
                if element.tag.endswith("tbl"):
                    table_count += 1
                    row_count += len(element.findall("w:tr", NS))
                continue
            if value == "Medically reviewed by":
                skip_review = True
            if skip_review:
                current["instructions"].append({"location": index, "heading": "Unrecorded clinical review", "text": value})
                if "[CONFIRM" in value:
                    skip_review = False
                continue
            if element.tag.endswith("tbl"):
                rows = [[text(cell) for cell in row.findall("w:tc", NS)] for row in element.findall("w:tr", NS)]
                table_count += 1
                row_count += len(rows)
                current["blocks"].append({"type": "table", "rows": rows, "source_location": index})
                for cell in element.findall(".//w:tc", NS):
                    links = []
                    for link in cell.findall(".//w:hyperlink", NS):
                        href = relationships.get(link.attrib.get(RID, ""), "")
                        if href.startswith(("/", "https://")):
                            links.append({"label": text(link), "url": href})
                    if links:
                        current["link_contexts"].append({"text": text(cell), "links": links, "location": index})
            else:
                rendered = public(value)
                # A search UI is already implemented on the FAQ route.
                if value.startswith("[Search-as"):
                    current["instructions"].append({"location": index, "heading": heading, "text": value})
                    continue
                current["blocks"].append({"type": "paragraph", "text": rendered, "source_text": value, "source_location": index})
                if rendered != value:
                    current["instructions"].append({"location": index, "heading": heading, "text": value})
                links = []
                for link in element.findall(".//w:hyperlink", NS):
                    href = relationships.get(link.attrib.get(RID, ""), "")
                    if href.startswith(("/", "https://")):
                        links.append({"label": text(link), "url": href})
                if links:
                    current["link_contexts"].append({"text": rendered, "links": links, "location": index})
    if len(pages) != 23 or table_count != 24 or row_count != 157:
        raise ValueError(f"Unexpected source coverage: {len(pages)} pages, {table_count} tables, {row_count} rows")
    result = {"source": str(SOURCE.relative_to(ROOT)), "sha256": hashlib.sha256(SOURCE.read_bytes()).hexdigest(),
              "table_count": table_count, "row_count": row_count, "pages": pages}
    OUTPUT.write_text(json.dumps(result, ensure_ascii=False, indent=2) + "\n")
    print(f"Imported {len(pages)} pages; {table_count} source tables / {row_count} rows; medication table held explicitly.")


if __name__ == "__main__":
    main()
