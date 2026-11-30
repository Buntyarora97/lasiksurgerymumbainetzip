# LASIK Surgery Mumbai — PHP + MySQL website

Complete framework-free website for the LASIK/refractive microsite of **Sentra Eye Hospital, Malad East**. The application uses PHP 8.2+, MySQL 8+/MariaDB, PDO, semantic HTML and handcrafted CSS. It contains **no JavaScript**, framework, CMS, package manager, build step or CDN runtime dependency. JSON-LD blocks are inert SEO data.

## Included

- 68 editorial page entries, plus homepage, FAQs, blog, contact, booking, policies, sitemap, robots and branded 404.
- Responsive homepage with CSS-only entrances and native `<details>` menus/FAQs.
- Appointment and general-enquiry forms with CSRF, validation, honeypot, hourly rate limits, PDO inserts and PRG redirects.
- Protected admin: dashboard, lead filters/status history/CSV export, page SEO/content, articles, FAQs, doctors, media, verified prices, consented testimonials, settings and account security.
- MySQL schema, baseline editorial seed and blueprint staging data; no default password, fake lead, public price or testimonial.
- Local official and clearly labelled generated illustrative WebP imagery.
- Apache/cPanel deployment and a PHP + MariaDB preview container.

## Directory map

- `app/core` — bootstrap, PDO, router, authentication, CSRF, uploads, SEO and validation.
- `app/models` — public/admin data access and safe fallback content.
- `app/controllers` — public, lead and admin workflows.
- `app/views` — reusable PHP templates and components.
- `app/content.php` — original bundled editorial fallback.
- `public` — **the only web-accessible document root**.
- `database/schema.sql`, `database/seed.sql` — initial database installation.
- `database/seed-blueprint-drafts.sql` — 64 complete 1,000+ word articles and 104 FAQ source rows published as visible content; published public content is indexable, while reviewer details remain separately recorded when supplied.
- `bin/seed-static-pages.php` — safely inserts missing static pages without overwriting existing edits.
- `database/migrate-seo-metadata.sql`, `database/migrate-review-controls.sql`, `database/migrate-article-seo-keywords.sql` — safe metadata and editorial review migrations.
- `bin/create-admin.php` — interactive, CLI-only administrator creation/reset.
- `docs` — deployment, review and verification records.

## Quick local/preview run

Requirements: Docker with BuildKit. No Node or npm is used.

```sh
docker build -t sentra-lasik .
docker run --rm -p 3000:3000 \
  -e BASE_URL=http://localhost:3000 \
  -e ADMIN_USERNAME=owner \
  -e ADMIN_EMAIL=owner@example.com \
  -e ADMIN_PASSWORD='replace-with-a-long-unique-password' \
  sentra-lasik
```

Open `http://localhost:3000`. The container creates an ephemeral MariaDB database on first start and imports the schema/seed. Use a Docker volume for `/var/lib/mysql` and another for `/var/www/html/public/uploads` when persistence is required. Admin environment variables are optional; without them no administrator is created. Never reuse an example password in production.

For production shared hosting, follow `docs/DEPLOYMENT.md`; do not run Docker there.

## Configuration

Copy `app/config/config.example.php` to `app/config/config.php` only if local edits are needed. Prefer environment variables:

`APP_ENV`, `BASE_URL`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `MAIL_TO`, `FORCE_HTTPS`.

No real credentials are committed. `MAIL_TO` is optional; saved admin leads are authoritative even when PHP mail is unavailable.

## Administrator creation/reset

After importing the database and configuring credentials:

```sh
php bin/create-admin.php owner you@example.com
```

Enter and confirm a unique password of at least 12 characters. The script is CLI-only and cannot be invoked through the website. Use the same command to reset an existing username’s password.

## Editorial launch gate

Before accepting real patients, complete `docs/CONTENT_REVIEW.md`: named clinical review, doctor credentials, current services/device availability, prices/billing unit, business hours (not currently published), address/contact verification and legal/privacy approval. Educational copy deliberately avoids guaranteed outcomes, unverified ratings, surgery totals and fake testimonials.

## Verification

See `docs/VERIFICATION.md` for the checks performed and any environment limitations. A syntax-clean file is not treated as proof of a working workflow; route, form, admin and visual checks are recorded separately.
