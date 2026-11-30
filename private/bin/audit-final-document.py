#!/usr/bin/env python3
"""Fresh Word-to-rendered audit, independent of the runtime source importer."""
import html
import json
import os
import re
import urllib.parse
import urllib.request
from html.parser import HTMLParser
from pathlib import Path
from xml.etree import ElementTree as ET
from zipfile import ZipFile

ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / "attached_assets/LASIK_FINAL_Developer_Content_SEO_1794552395637.docx"
BASE = "https://" + os.environ["REPLIT_DEV_DOMAIN"]
NS = {"w": "http://schemas.openxmlformats.org/wordprocessingml/2006/main"}
SKIP = {"The 8 questions (quiz logic for developer)", "Result logic (for developer)", "Eye drops schedule (sample)"}


def norm(value):
    return re.sub(r"\s+", " ", html.unescape(value)).strip()


def comparable(value):
    return norm(re.sub(r"^\d+[.)]\s*", "", value).replace("[", "").replace("]", "").replace(" - ", " ").replace("→", ""))


class Page(HTMLParser):
    def __init__(self):
        super().__init__()
        self.stack = []
        self.text = ""
        self.body_text = ""
        self.title = ""
        self.meta = {}
        self.canonical = ""
        self.headings = []
        self.anchors = []
        self.schemas = []
        self.alt_errors = []
        self.anchor = None
        self.schema = None
        self.heading = None
        self.in_title = False

    def handle_starttag(self, tag, attributes):
        a = dict(attributes)
        main = tag == "main" or bool(self.stack and self.stack[-1][1])
        classes = a.get("class", "").split()
        hero = bool(self.stack and self.stack[-1][3]) or any(c in classes for c in {"hero", "inner-hero", "home-hero"})
        skip = bool(self.stack and self.stack[-1][2]) or tag in {"nav", "script", "style", "header", "footer"} or a.get("aria-hidden") == "true"
        if tag not in {"meta", "link", "img", "input", "br", "hr", "source", "wbr"}:
            self.stack.append((tag, main, skip, hero))
        if tag == "title":
            self.in_title = True
        if tag == "meta":
            self.meta[a.get("name", a.get("property", ""))] = a.get("content", "")
        if tag == "link" and a.get("rel") == "canonical":
            self.canonical = a.get("href", "")
        if tag in {"h1", "h2", "h3"} and main:
            self.heading = [tag, ""]
        if tag == "a":
            self.anchor = [a.get("href", ""), ""]
        if tag == "script" and a.get("type") == "application/ld+json":
            self.schema = ""
        if tag == "img" and main and not a.get("alt", "").strip():
            self.alt_errors.append(a.get("src", ""))
        if main and not skip and tag in {"p", "h1", "h2", "h3", "li", "td", "th", "summary", "section", "div"}:
            self.text += " "
            self.body_text += " "

    def handle_endtag(self, tag):
        if tag == "title":
            self.in_title = False
        if self.heading is not None and tag == self.heading[0]:
            self.headings.append((tag, norm(self.heading[1])))
            self.heading = None
        if tag == "a" and self.anchor is not None:
            self.anchors.append((self.anchor[0], norm(self.anchor[1])))
            self.anchor = None
        if tag == "script" and self.schema is not None:
            self.schemas.append(json.loads(self.schema))
            self.schema = None
        for i in range(len(self.stack) - 1, -1, -1):
            if self.stack[i][0] == tag:
                del self.stack[i:]
                break
        if tag in {"p", "div", "li", "section", "h1", "h2", "h3", "td", "th", "summary", "details", "tr", "br"}:
            self.text += " "
            self.body_text += " "

    def handle_data(self, data):
        if self.in_title:
            self.title += data
        if self.schema is not None:
            self.schema += data
        if self.heading is not None:
            self.heading[1] += data
        if self.anchor is not None:
            self.anchor[1] += data
        if self.stack and self.stack[-1][1] and not self.stack[-1][2]:
            self.text += data
            if not self.stack[-1][3]:
                self.body_text += data


def original():
    pages = {}
    current = None
    active = False
    heading = ""
    review = False
    with ZipFile(SOURCE) as z:
        relations = {r.attrib["Id"]: r.attrib.get("Target", "") for r in ET.fromstring(z.read("word/_rels/document.xml.rels"))}
        for index, el in enumerate(ET.fromstring(z.read("word/document.xml")).find("w:body", NS)):
            value = norm("".join(t.text or "" for t in el.findall(".//w:t", NS)))
            if value.startswith("PAGE P"):
                current = {"ref": value.split(":")[0].split()[-1], "paragraphs": [], "headings": [], "cells": [], "links": []}
                active = False
                review = False
                heading = ""
            if current is None:
                continue
            if value.startswith("Meta URL / Slug: "):
                slug = value.split(": ", 1)[1].strip("/")
                pages[slug] = current
            for prefix, key in [("Meta Title: ", "title"), ("Meta Description: ", "description"), ("Primary Keyword: ", "primary_keyword"), ("Secondary / Meta Keywords: ", "secondary_keywords"), ("H1: ", "h1")]:
                if value.startswith(prefix):
                    current[key] = value[len(prefix):]
            if value == "PAGE CONTENT (publish below the H1 on the live page)":
                active = True
                continue
            if not active or not value or value.startswith("H1: "):
                continue
            if value.startswith(("H2: ", "H3: ")):
                heading = value[4:]
                review = False
                if heading not in SKIP:
                    current["headings"].append(heading)
                continue
            if heading in SKIP:
                continue
            if value == "Medically reviewed by":
                review = True
            if review:
                if "[CONFIRM" in value:
                    review = False
                continue
            if el.tag.endswith("tbl"):
                for cell in el.findall(".//w:tc", NS):
                    cell_text = norm("".join(t.text or "" for t in cell.findall(".//w:t", NS)))
                    if cell_text:
                        current["cells"].append(cell_text)
            else:
                if not value.startswith(("[CONFIRM", "[Embed", "[Search-as")):
                    for fragment in re.split(r"\[CONFIRM[^\]]*\]", value):
                        public = norm(fragment)
                        if public:
                            current["paragraphs"].append({"heading": heading, "text": public, "location": index})
            for link in el.findall(".//w:hyperlink", NS):
                href = relations.get(link.attrib.get("{http://schemas.openxmlformats.org/officeDocument/2006/relationships}id", ""), "")
                if href.startswith(("/", "https://")):
                    current["links"].append((href, norm("".join(t.text or "" for t in link.findall(".//w:t", NS)))))
    return pages


def flatten_schema(value):
    if isinstance(value, list):
        for item in value:
            yield from flatten_schema(item)
    elif isinstance(value, dict):
        yield value
        yield from flatten_schema(value.get("@graph", []))


def main():
    results = []
    links = set()
    for slug, source in original().items():
        route = "/" + slug + ("/" if slug else "")
        with urllib.request.urlopen(BASE + route) as response:
            raw = response.read().decode()
            status = response.status
        page = Page()
        page.feed(raw)
        visible = comparable(page.text)
        missing = [p for p in source["paragraphs"] if comparable(p["text"]) not in visible]
        cells = [c for c in source["cells"] if comparable(c) not in visible]
        missing_headings = [h for h in source["headings"] if norm(h) not in [t for _, t in page.headings]]
        missing_anchors = [
            {"text": label, "url": href} for href, label in source["links"]
            if not any(norm(anchor) == label and urllib.parse.urlparse(target).path.rstrip("/") == urllib.parse.urlparse(href).path.rstrip("/") for target, anchor in page.anchors)
        ]
        for href, _ in page.anchors:
            if href.startswith("/") and not href.startswith("//"):
                links.add(href.split("#")[0])
        faq_items = [q for s in flatten_schema(page.schemas) if s.get("@type") == "FAQPage" for q in s.get("mainEntity", [])]
        schema_errors = [q.get("name", "") for q in faq_items if norm(q.get("name", "")) not in norm(page.text) or norm(q.get("acceptedAnswer", {}).get("text", "")) not in norm(page.text)]
        row = {
            "url": route, "source": source["ref"], "status": status,
            "words": len(norm(page.body_text).split()),
            "source_title_match": norm(page.title) == source["title"],
            "source_description_match": norm(page.meta.get("description", "")) == source["description"],
            "source_h1_match": [t for tag, t in page.headings if tag == "h1"] == [source["h1"]],
            "title": page.title, "description": page.meta.get("description", ""),
            "h1": [t for tag, t in page.headings if tag == "h1"],
            "keywords": page.meta.get("keywords", ""),
            "source_title": source["title"], "source_description": source["description"],
            "source_h1": source["h1"],
            "source_keywords": source["primary_keyword"] + ", " + source["secondary_keywords"],
            "source_keywords_match": page.meta.get("keywords", "") == source["primary_keyword"] + ", " + source["secondary_keywords"],
            "og_matches": page.meta.get("og:title") == page.title and page.meta.get("og:description") == page.meta.get("description"),
            "canonical_path_match": urllib.parse.urlparse(page.canonical).path.rstrip("/") == route.rstrip("/"),
            "robots": page.meta.get("robots", ""), "missing_paragraphs": missing, "changed_table_cells": cells,
            "changed_headings": missing_headings, "missing_source_anchors": missing_anchors,
            "faqs": len(faq_items), "faq_schema_errors": schema_errors, "image_alt_errors": page.alt_errors,
        }
        results.append(row)
    broken = []
    for path in sorted(links):
        if not path:
            continue
        try:
            with urllib.request.urlopen(BASE + path, timeout=20) as response:
                if response.status != 200:
                    broken.append(path)
        except Exception as error:
            broken.append({"url": path, "error": str(error)})
    linked_paths = {urllib.parse.urlparse(path).path.rstrip("/") for path in links}
    result = {
        "source_pages": len(results), "pages": results,
        "internal_destinations": len(links), "broken_links": broken,
        "orphaned_source_routes": [page["url"] for page in results if page["url"].rstrip("/") not in linked_paths],
    }
    output = ROOT / "generated-artifacts/final-document-audit.json"
    output.write_text(json.dumps(result, ensure_ascii=False, indent=2) + "\n")
    print(json.dumps({k: v for k, v in result.items() if k != "pages"}))
    for p in results:
        print(p["url"], p["words"], "words;", len(p["missing_paragraphs"]), "changed/missing passages;", len(p["missing_source_anchors"]), "missing exact source anchors;", "FAQ errors",len(p["faq_schema_errors"]))


if __name__ == "__main__":
    main()
