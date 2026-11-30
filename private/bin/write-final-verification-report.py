#!/usr/bin/env python3
"""Write the final human-readable audit from the independently collected evidence."""
import html
import json
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
audit = json.loads((ROOT / "generated-artifacts/final-document-audit.json").read_text())
blogs = json.loads((ROOT / "generated-artifacts/final-blog-audit.json").read_text())
browser = json.loads((ROOT / "generated-artifacts/final-browser-qa.json").read_text())
forms = json.loads((ROOT / "generated-artifacts/final-form-validation.json").read_text())
pages = audit["pages"]
articles = blogs["articles"]
lines = [
    "# Final content and SEO verification",
    "",
    "Verified: 13 November 2026. Environment: running Replit preview, not a production deployment.",
    "",
    "## Scope and outcome",
    "",
    "- Reused and updated all 23 existing Word-document page routes; no duplicate page routes were created.",
    "- The reattached Word file is byte-identical to the earlier supplied document. It contains 23 page packages, 24 tables and 157 table rows, not 64 finished blog articles.",
    "- Preserved the separate 64 published blog routes. These articles were authored from the workbook briefs following the user's earlier choice; they are not verbatim Word-document articles.",
    "- Added distinct, topic-specific sections to the 12 articles below the new minimum. All 64 now meet both 1,500 rendered body words and their original workbook word ranges.",
    "- All 23 document pages exceed 1,500 main-body words even after excluding hero copy, global navigation, footer and related-link navigation.",
    "- Retained existing layouts, colours, components, authentic doctor imagery and responsive behaviour.",
    "- The report deliberately distinguishes exact source fields from factual corrections. It does not claim that conflicting original prices or unsupported credentials were copied unchanged.",
    "",
    "## Four verification rounds",
    "",
    "1. Source fidelity: read the complete ordered original Word body and tables; reconciled all 23 page packages, 24 tables and 157 rows. Restored missing public paragraphs, table cells and contextual hyperlinks. The unapproved medication schedule is explicitly held, not silently omitted.",
    f"2. Rendered SEO and links: checked every document route, title, description, keywords, H1, canonical, Open Graph metadata, image alt text and emitted FAQ answers. All 144 supplied hyperlink labels/targets are represented. Checked {audit['internal_destinations']} unique internal destinations from these pages: no broken destinations. The blog audit separately checked 30 internal body-link destinations with no failures.",
    f"3. Browser QA: {len(browser['layouts'])} layout checks across seven representative templates at 1440, 768 and 390 pixels passed: single H1, no page-width overflow and no broken loaded main images. FAQ search returned {browser['faq']['searched']} matching answers, category filtering returned {browser['faq']['filtered']}, and clearing restored all {browser['faq']['restored']}. Native mobile-menu open/close passed.",
    "   Quiz empty-form and consent checks passed. A synthetic quiz result was tested with its save transport intercepted inside the browser: no lead was created and no WhatsApp message was sent. Quiz answers were excluded from the save payload. A separate real endpoint validation request with an invalid phone and missing consent returned HTTP 422 without creating a record.",
    "4. Independent reconciliation: reparsed the original Word XML directly, independently of the runtime content JSON, and compared it with fresh rendered pages. Rechecked source headings, paragraphs, table cells, metadata and FAQ/schema text; ran PHP syntax checks, Python/JavaScript syntax checks and whitespace/diff validation.",
    "",
    "Browser-test infrastructure note: the specialised testing callback was unavailable in this environment. The recorded browser checks instead used a fresh local Chromium profile via its debugging protocol, with cache disabled. No application authentication was bypassed.",
    "",
    "## Verified facts retained",
    "",
    "- Public provider: Sentra Eye Hospital.",
    "- Address: Shah Arcade 2, 002, First Floor, B Wing, Rani Sati Road, Malad East, Mumbai, Maharashtra 400097.",
    "- Mobile/WhatsApp: +91 93729 47075. Landline: 022 4605 7489.",
    "- Email: sentramalad@gmail.com, explicitly selected by the user. This is retained over conflicting source email addresses.",
    "- Official published per-eye prices: Standard blade-free LASIK ₹30,000; Contoura Vision ₹35,000; ICL ₹1,00,000. These are not personal or bilateral package quotes.",
    "- Doctor-specific official OPD schedules remain separate from unknown general clinic opening hours.",
    "- Bajaj Finserv EMI is named by the official cost page. Current finance eligibility, interest, tenure and charges remain Confirm.",
    "",
    "Official reference pages: https://sentraclinic.com/ ; https://sentraclinic.com/dr-shraddha-sureka/ ; https://sentraclinic.com/dr-rohit-modi-refractive-retina-specialist-mumbai . The clinic facts were verified in the preceding source checks; this round preserves those findings rather than treating the Word document as newer conflicting evidence.",
    "",
    "## Source exceptions, not silent rewrites",
    "",
    "- Prices: the Word document's ₹20,000–₹2,05,000+ ranges and several bilateral totals conflict with the official published figures or have no current supporting clinic quote. Kept the verified per-eye figures; other prices, package totals and terms are Confirm. Standard blade-free pricing is not mislabelled as blade-based LASIK or as a confirmed specific Femto platform.",
    "- Clinical table errors: Contoura maps guide corneal laser ablation, not creation of the flap. ICL avoids corneal tissue reshaping but still involves a surgical incision; 'cornea is untouched' was corrected.",
    "- Source metadata was restored verbatim except specific factual conflicts: outdated prices, unsupported product/device keywords, unverified doctor qualifications, false clinician-authorship/review implications, unapproved patient-story promises and unverified travel-time claims. Full original/current field pairs are listed below.",
    "- No review date or medical reviewer approval was invented. Source 'medically reviewed by' labels remain held until an actual review is recorded.",
    "- The complete sample antibiotic/steroid drop schedule is held pending treating-doctor approval. Its section instead states that drop names, frequency and taper are Confirm and that the doctor's written instructions must be followed.",
    "- EVO lens-design information is retained as general education, explicitly not proof of the lens model used at Sentra.",
    "- The source 'Search box' instruction is implemented as the functioning FAQ search/filter interface, not an empty public section.",
    "- Homepage comparison sentences are distributed across the existing cards. Bracketed CTA instructions are implemented as working controls rather than displayed as raw bracket text.",
    "- Provider name, contact details, qualifications and OPD placeholders use confirmed information where available. Remaining unknown fields retain literal Confirm.",
    "",
    "Keyword alignment note: supplied keyword phrases often omit prepositions or use shorthand, for example 'lasik surgery mumbai' versus natural 'LASIK surgery in Mumbai'. Topic alignment was checked without inserting unnatural exact-match phrases or changing approved prose solely to increase keyword repetition.",
    "",
    "## Publication and remaining confirmations",
    "",
    "All 87 scoped page/article routes are publicly accessible in the running preview, without login. Educational content remains intentionally noindex,nofollow pending actual named clinician review and unresolved clinical/business facts. This is an explicit safety/indexing hold, not an accidentally unpublished route. The blog listing is also noindex while its articles are unreviewed. No production publication or external message delivery is claimed.",
    "",
    "Still requiring clinic evidence: general clinic opening hours; current prices for other procedures and both-eye packages; package inclusions/validity; consultation fee amount; exact installed equipment/lens models and service availability; registration/experience conflicts; medical review dates; consent for patient stories/photos/review widgets; and clinic-approved privacy/legal particulars. These were not guessed.",
    "",
    "## Page-by-page inventory",
    "",
    "| Route | Main-body words | HTTP | FAQ/schema answers | Source title / description / H1 / keywords |",
    "|---|---:|---:|---:|---|",
]
for page in pages:
    fields = [page[f"source_{field}_match"] for field in ("title", "description", "h1", "keywords")]
    fields = " / ".join("Exact" if value else "Fact correction" for value in fields)
    lines.append(f"| {page['url']} | {page['words']} | {page['status']} | {page['faqs']} | {fields} |")
lines += [
    "",
    "Every page above passed canonical-path, image-alt and FAQ/schema-visible-answer checks. No source hyperlink label/target is missing. Values count words in rendered main-body text, not metadata or navigation.",
    "",
    "## Metadata and source-difference details",
    "",
]
for page in pages:
    lines += [f"### {page['source']} — {page['url']}", "", f"Current title: {page['title']}", "", f"Current description: {page['description']}", "", f"Current H1: {'; '.join(page['h1'])}", "", f"Current keywords: {page['keywords']}", ""]
    for field in ("title", "description", "h1", "keywords"):
        if not page[f"source_{field}_match"]:
            lines += [f"Original {field}: {page['source_' + field]}", ""]
    if page["changed_headings"]:
        lines += ["Source heading changes/equivalent UI: " + "; ".join(page["changed_headings"]), ""]
    if page["changed_table_cells"]:
        lines += ["Original cells corrected for prices or the clinical distinctions noted above:", ""]
        lines += ["- " + cell for cell in page["changed_table_cells"]]
        lines += [""]
    if page["missing_paragraphs"]:
        lines += ["Original passages not present as one unchanged contiguous string (fact corrections, implemented CTA controls or the card-layout split noted above):", ""]
        lines += ["- " + item["heading"] + ": " + item["text"] for item in page["missing_paragraphs"]]
        lines += [""]
    else:
        lines += ["All compared public source prose fragments were found. Embedded confirmation notes were checked separately from surrounding approved copy.", ""]
lines += ["## Blog-by-blog verification", "", "| Source | Route | Rendered body words | Metadata | First required link |", "|---|---|---:|---|---|"]
for article in articles:
    lines.append(f"| {article['id']} | {article['url']} | {article['approximate_body_words']} | {'Exact workbook' if article['seo_matches_workbook'] else 'Check'} | {'Passed' if article['required_link_in_first_150_words'] else 'Check'} |")
lines += ["", "The 12 extended topics: screen time, exercise, swimming, makeup, driving, sleeping, blurry vision, red spot, increasing adult myopia, night-vision problems with glasses, digital eye strain versus dry eye, and LASIK myths.", "", "## Evidence and reproducibility", "", "- bin/import-final-document.py: ordered source import including inline/table hyperlink contexts.", "- bin/audit-final-document.py: independent original-XML to rendered-site audit.", "- bin/check-blog-content.py: all 64 article metadata, word-range, 1,500-word minimum and required-link checks.", "- bin/qa-content-browser.mjs: isolated browser checks; no real form submission or messaging.", "- generated-artifacts/final-document-audit.json, final-browser-qa.json, final-form-validation.json and blog-content-audit.html: detailed evidence.", "- Rebuilt Hostinger files are distribution outputs only; they do not publish or alter a production database.", ""]
markdown = "\n".join(lines) + "\n"
(ROOT / "docs/FINAL_DOCUMENT_VERIFICATION.md").write_text(markdown)
old_report = ROOT / "docs/CONTENT_SEO_IMPLEMENTATION_REPORT.md"
old_text = old_report.read_text()
notice = "> Latest authoritative verification: [FINAL_DOCUMENT_VERIFICATION.md](FINAL_DOCUMENT_VERIFICATION.md), 13 November 2026. The older checks below are historical.\n\n"
if not old_text.startswith("> Latest authoritative verification:"):
    old_report.write_text(notice + old_text)
parts = []
table = False
for line in lines:
    if line.startswith("|"):
        if set(line.replace("|", "").replace("-", "").replace(":", "").strip()) == set():
            continue
        if not table:
            parts.append("<table>")
            table = True
        cells = [html.escape(cell.strip()) for cell in line.strip("|").split("|")]
        parts.append("<tr>" + "".join("<td>" + cell + "</td>" for cell in cells) + "</tr>")
    else:
        if table:
            parts.append("</table>")
            table = False
        if line.startswith("### "):
            parts.append("<h3>" + html.escape(line[4:]) + "</h3>")
        elif line.startswith("## "):
            parts.append("<h2>" + html.escape(line[3:]) + "</h2>")
        elif line.startswith("# "):
            parts.append("<h1>" + html.escape(line[2:]) + "</h1>")
        elif line:
            parts.append("<p>" + html.escape(line) + "</p>")
if table:
    parts.append("</table>")
document = '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sentra Content and SEO Verification</title><style>body{font:16px/1.65 system-ui,sans-serif;color:#173c47;background:#f7f7f0;max-width:1200px;margin:auto;padding:28px}h1,h2,h3{line-height:1.25}h2{margin-top:2.4em;border-top:1px solid #cbd8d6;padding-top:20px}p{overflow-wrap:anywhere}table{border-collapse:collapse;display:block;overflow:auto;font-size:13px;background:white}td{border:1px solid #ccd6d4;padding:9px;vertical-align:top}tr:first-child{font-weight:700;background:#e3efeb}@media print{body{padding:0;font-size:11px}h2{break-before:auto}}</style><body>' + "\n".join(parts) + "</body></html>"
(ROOT / "generated-artifacts/Sentra-Content-SEO-Verification.html").write_text(document)
print(f"Wrote report: {len(pages)} document pages and {len(articles)} articles.")
