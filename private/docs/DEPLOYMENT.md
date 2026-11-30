# cPanel / Apache production deployment

## 1. Requirements

- PHP **8.2 or newer** with `pdo_mysql`, `mbstring`, `fileinfo`, `json`, `session` and `openssl`.
- MySQL **8+** (or a current compatible MariaDB), InnoDB and UTF8MB4.
- Apache with `mod_rewrite`, `.htaccess` enabled and HTTPS.
- A hosting document root that can point to the project’s `public/` directory.

Do not place the entire project under a publicly browsable directory. Only `public/` is the document root; `app/`, `database/`, `bin/` and `docs/` must remain outside it.

## 2. Upload and permissions

Upload the extracted project to a private hosting directory such as `/home/USER/lasik-site/`. Point the domain document root to `/home/USER/lasik-site/public`. If cPanel only permits `public_html`, put `public/` contents in `public_html` and keep every other project directory one level above it; update the relative bootstrap path only if the layout changes.

Permissions: directories `755`, files `644`, and `public/uploads/` writable by PHP (usually `755`, or `775` only if required by the host). Keep `public/uploads/.htaccess` in place. Never make the whole project `777`.

## 3. Create MySQL database

In cPanel → MySQL Databases:

1. Create a database, for example `account_lasik`.
2. Create a long, random database password and a dedicated user.
3. Grant that user privileges on this database only.
4. In phpMyAdmin select the database, import `database/schema.sql`, then import `database/seed.sql` **once on the new database**. Reseeding FAQs/content can overwrite editorial work.
After configuring the database, run `php bin/seed-static-pages.php` from the project root. It adds missing pages only and does not replace existing editorial changes. Import `database/migrate-seo-metadata.sql`, `database/migrate-review-controls.sql`, and `database/migrate-article-seo-keywords.sql`, then import `database/seed-blueprint-drafts.sql`. The seed makes 64 complete 1,000+ word articles and 104 FAQ source rows visible; exact question duplicates already present are skipped. Published public pages, articles and FAQs are indexable. Reviewer names and dates are shown only when recorded; do not invent attribution.

No database is created by the SQL files themselves because shared hosts prefix database names.

## 4. Configure secrets

Set these in the hosting environment, or copy `app/config/config.example.php` to `app/config/config.php` and enter values in the private configuration file:

```text
APP_ENV=production
BASE_URL=https://lasiksurgerymumbai.net
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=account_lasik
DB_USER=account_lasikapp
DB_PASS=<long random secret>
MAIL_TO=sentramalad@gmail.com
FORCE_HTTPS=true
```

If editing `config.php`, mirror the example structure and do not upload it to a public repository. `MAIL_TO` is optional; enquiry storage does not depend on email delivery.

## 5. Create the first administrator

Over SSH from the project root:

```sh
php bin/create-admin.php owner sentramalad@gmail.com
```

Use a unique 12+ character password. If SSH is unavailable, ask the host to run this command; do not create a public installer or put a password hash in seed.sql. Delete no CLI file is required—the script rejects web execution.

## 6. Apache and HTTPS

`public/.htaccess` sends unknown paths to `index.php`, disables indexes and caches static assets. Confirm `AllowOverride All` or the equivalent cPanel setting. Force HTTPS in cPanel as well as `FORCE_HTTPS=true`; then update WordPress-like alternate domains/parked domains to redirect to the canonical host. There is no WordPress installation.

## 7. Post-install checks

1. Open `/`, several treatment pages, `/lasik-faqs`, `/blog` and a deliberately invalid URL (must return HTTP 404).
2. Submit one marked test appointment and one contact enquiry. Confirm each appears in Admin → Enquiries before deleting/closing it according to clinic policy.
3. Change a test lead status and confirm activity is recorded. Export CSV and check spreadsheet cells beginning with `=`, `+`, `-` or `@` are neutralised.
4. Upload a small authorised raster image in Admin; confirm SVG/PHP/disguised files are rejected.
5. Confirm unverified prices and testimonials without documented consent cannot be published.
6. Test a draft page: it must disappear from both the public route and sitemap.
7. Check `/sitemap.xml`, `/robots.txt`, canonical URLs, phone/WhatsApp links and the mobile menu without JavaScript.
8. Review logs, configure automated database/upload backups and test restoration.

## 8. Updates and operations

Back up both MySQL and `public/uploads/` before updates. Keep the same document root. Never run `seed.sql` as an update mechanism. Use page drafts for editorial withdrawal. Prices require a verification date and verifier; testimonials require consent confirmation plus a consent-record reference. Lead CSV files contain personal data—store them securely, restrict access and delete them according to the clinic’s retention policy.
