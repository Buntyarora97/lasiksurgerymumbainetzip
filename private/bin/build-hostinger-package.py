#!/usr/bin/env python3
"""Build a private/public Hostinger distribution without active credentials or records."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]
WORKSPACE = ROOT.parent
OUT = WORKSPACE / "generated-artifacts/Sentra-Hostinger-No-SSH-Upload.zip"
FRESH_SQL = WORKSPACE / "generated-artifacts/Sentra-Hostinger-Fresh-Install.sql"
migrations = [
    "migrate-seo-metadata.sql", "migrate-review-controls.sql",
    "migrate-article-seo-keywords.sql", "seed-blueprint-drafts.sql",
    "migrate-clinic-display-name.sql", "migrate-official-contact-source.sql",
]


def combined(names):
    return "\n\n".join("-- Included: " + name + "\n" + (ROOT / "database" / name).read_text() for name in names)


existing = combined(["schema.sql", *migrations])
fresh = combined(["schema.sql", "seed.sql", *migrations])
for unsafe in ("DROP TABLE", "TRUNCATE TABLE", "DELETE FROM leads", "INSERT INTO leads", "INSERT INTO admins"):
    if unsafe.lower() in (existing + fresh).lower():
        raise RuntimeError(f"Distribution SQL contains an unsafe statement: {unsafe}")
OUT.parent.mkdir(parents=True, exist_ok=True)
with ZipFile(OUT, "w", ZIP_DEFLATED) as archive:
    sources = [
        ("private", ROOT, "private"),
        ("public", WORKSPACE / "public_html", "public_html"),
    ]
    for directory, source_root, destination_root in sources:
        for path in sorted(source_root.rglob("*")):
            if not path.is_file() or "__pycache__" in path.parts or path.suffix == ".pyc":
                continue
            relative = path.relative_to(ROOT if directory == "private" else source_root).as_posix()
            if any(part in {"logs", "cache", "sessions", "__pycache__"} for part in path.parts) or path.name.startswith(".env") or path.suffix in {".log", ".db", ".sqlite"}:
                continue
            if directory == "private" and relative in {
                "database/hostinger-existing-db.sql",
                "database/hostinger-fresh-db.sql",
                "database/README.txt",
            }:
                continue
            if directory == "private" and relative == "app/app/config/config.php":
                continue
            destination = f"{destination_root}/{relative}"
            archive.write(path, destination)
    archive.write(ROOT / "app/app/config/config.example.php", "private/app/app/config/config.php")
    archive.writestr("private/database/hostinger-existing-db.sql", existing)
    archive.writestr("private/database/hostinger-fresh-db.sql", fresh)
    archive.writestr("private/database/README.txt", "For a new, empty Hostinger database, import hostinger-fresh-db.sql exactly once. For an existing database of this same application, back it up and use hostinger-existing-db.sql. Never import both files.\n")
    archive.write(WORKSPACE / "HOSTINGER-SETUP.md", "HOSTINGER-SETUP.md")
    archive.writestr("START-HERE.txt", "1. Read HOSTINGER-SETUP.md. 2. Upload this ZIP and extract it in the domain folder so public_html/ and private/ are siblings. 3. Import private/database/hostinger-fresh-db.sql into a NEW empty database. 4. Edit private/app/app/config/config.php. 5. After HTTPS works, visit /admin/first-run to create your own owner username and password. No SSH is required and no preset admin credentials are included. Never put private/ under public_html/. Public content pages are indexable; admin, thank-you and 404 pages remain excluded. Submit sitemap.xml in Google Search Console after deployment. This archive has not been deployed.\n")
FRESH_SQL.write_text(fresh)
print(f"Built {OUT.relative_to(WORKSPACE)} ({OUT.stat().st_size:,} bytes).")
print(f"Built {FRESH_SQL.relative_to(WORKSPACE)} ({FRESH_SQL.stat().st_size:,} bytes).")
print("Active credentials, admin records and lead records were not exported.")
