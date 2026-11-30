# Hostinger deployment — no SSH required

The ZIP is arranged so public files live in `public_html/` and PHP source,
database scripts and private configuration live in the sibling `private/`
directory. **Keep `private/` outside `public_html/`.** The package includes a
one-time web page to create the first owner account; no SSH or fixed password
is needed.

## 1. Upload the files

1. In Hostinger hPanel, open **Websites → Manage → Files → File Manager**.
2. Open the domain's folder, usually `domains/your-domain.com/` (the folder
   that contains `public_html/`).
3. Upload and extract the deployment ZIP there. It contains `public_html/`,
   `private/` and this setup guide at the archive root. Do not upload/extract
   the archive inside `public_html/`.
4. If the domain folder already contains a website, make a backup before
   replacing any files. Keep the `public_html/uploads/.htaccess` file.

The domain's website directory/document root must be `public_html`. If hPanel
uses a different folder for the domain, put the package's public files in that
folder and update `private/app/app/core/bootstrap.php` so `PUBLIC_PATH` points
to it. Keep `private/` outside the public document root.

## 2. Create or repair the database

1. In hPanel, open **Databases → MySQL Databases**, create a new database and
   database user, and grant that user access to the database.
2. In phpMyAdmin, select the empty database and import exactly one file:
   `private/database/hostinger-fresh-db.sql`. Download this file from the ZIP
   on your computer and choose it in phpMyAdmin. It includes the schema,
   initial content and migrations. Never import both SQL files.
3. For an existing database belonging to this same application, back it up and
   use `private/database/hostinger-existing-db.sql` instead. It preserves admin
   and lead records but refreshes mapped page blocks. Do not use it for an
   unrelated WordPress or clinic-site database.
4. In File Manager, edit `private/app/app/config/config.php`. Set `base_url`
   to the final `https://` domain. Set database host, name, username and
   password exactly as hPanel displays. Hostinger documents `localhost` as
   the PHP database host. Keep this config file outside `public_html/`.

## 3. Create the owner login without SSH

1. After the domain points to Hostinger and HTTPS is active, open the private
   `config.php` in File Manager and set `admin_setup_key` to a private random
   string of at least 40 characters. Use letters and numbers only. Do not send
   this key or your database password in chat.
2. Visit `https://your-domain.example/admin/first-run`. Enter that setup key,
   choose the owner username, email and a unique password of at least 12
   characters, then submit.
3. The page creates missing static page records and the first owner account.
   It is available only while no administrator exists and will return 404
   after account creation.
4. Immediately remove the `admin_setup_key` value from `config.php` using
   File Manager. Sign in at `https://your-domain.example/admin/login`.

There is no preset admin ID or password in the ZIP. You choose them on the
one-time HTTPS setup page, so they are not shared or stored in the package.

## 4. Check the live site

- Confirm HTTPS is active and the homepage, treatment pages, `/faq`, `/blog`
  and `/sitemap.xml` load.
- Submit a clearly marked test enquiry and confirm it appears in the admin
  area; then remove or close the test record.
- Check mobile layout, images and both videos.
- Set `public_html/uploads/` to writable only if image uploads need it; use
  `755` first and `775` only if Hostinger requires it.
- Arrange backups for the database and `public_html/uploads/`.
- Public content pages and published articles are indexable in this version;
  the admin area, thank-you page and 404 page remain excluded from search.
  After uploading the updated files, submit `https://your-domain.example/sitemap.xml`
  in Google Search Console. A sitemap helps discovery but does not guarantee
  that Google will index every URL.

For official Hostinger steps, see the File Manager, MySQL Databases, domain
connection and SSL guides in Hostinger's help centre. Unverified prices and
service details remain visibly marked for confirmation and must not be
presented as confirmed clinic claims.
