#!/usr/bin/env python3
"""Build a private/public Hostinger distribution without active credentials or records."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "generated-artifacts/Sentra-Hostinger-No-SSH-Upload.zip"
FRESH_SQL = ROOT / "generated-artifacts/Sentra-Hostinger-Fresh-Install.sql"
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
with ZipFile(OUT, "w", ZIP_DEFLATED) as archive:
    for directory in ("app", "public", "database", "bin", "docs"):
        for path in sorted((ROOT / directory).rglob("*")):
            if not path.is_file() or "__pycache__" in path.parts or path.suffix == ".pyc":
                continue
            relative = path.relative_to(ROOT).as_posix()
            if any(part in {"logs", "cache", "sessions", "__pycache__"} for part in path.parts) or path.name.startswith(".env") or path.suffix in {".log", ".db", ".sqlite"}:
                continue
            if relative == "app/app/config/config.php":
                continue
            destination = "public_html/" + str(path.relative_to(ROOT / "public")) if directory == "public" else "private/" + relative
            if relative == "public/index.php":
                content = path.read_text().replace("dirname(__DIR__) . '/app/app/core/bootstrap.php'", "dirname(__DIR__) . '/private/app/app/core/bootstrap.php'")
                archive.writestr(destination, content)
            elif relative == "app/app/core/bootstrap.php":
                content = path.read_text().replace("dirname(ROOT_PATH) . '/public_html'", "dirname(realpath(ROOT_PATH)) . '/public_html'")
                archive.writestr(destination, content)
            else:
                archive.write(path, destination)
    archive.write(ROOT / "app/app/config/config.example.php", "private/app/app/config/config.php")
    archive.writestr("private/database/hostinger-existing-db.sql", existing)
    archive.writestr("private/database/hostinger-fresh-db.sql", fresh)
    archive.writestr("private/database/README.txt", "For a new, empty Hostinger database, import hostinger-fresh-db.sql exactly once. For an existing database of this same application, back it up and use hostinger-existing-db.sql. Never import both files.\n")
    archive.write(ROOT / "docs/HOSTINGER-SETUP.md", "HOSTINGER-SETUP.md")
    archive.writestr("START-HERE.txt", "1. Read HOSTINGER-SETUP.md. 2. Upload this ZIP and extract it in the domain folder so public_html/ and private/ are siblings. 3. Import private/database/hostinger-fresh-db.sql into a NEW empty database. 4. Edit private/app/app/config/config.php. 5. After HTTPS works, visit /admin/first-run to create your own owner username and password. No SSH is required and no preset admin credentials are included. Never put private/ under public_html/. Educational pages remain noindex until actual clinician review. This archive has not been deployed.\n")
FRESH_SQL.write_text(fresh)
print(f"Built {OUT.relative_to(ROOT)} ({OUT.stat().st_size:,} bytes).")
print(f"Built {FRESH_SQL.relative_to(ROOT)} ({FRESH_SQL.stat().st_size:,} bytes).")
print("Active credentials, admin records and lead records were not exported.")
