<?php
declare(strict_types=1);

final class AdminSetupController
{
    public function show(): void
    {
        if (!$this->enabled()) $this->notFound();

        try {
            $pdo = Database::connection();
            if (!$pdo) {
                $this->render('Database connection unavailable. Check the private database configuration and import the setup SQL file.');
            }
            if ($pdo->query('SELECT id FROM admins LIMIT 1')->fetchColumn() !== false) $this->notFound();
        } catch (Throwable) {
            $this->render('The database tables are missing. Import the fresh-install SQL file, then try again.');
        }

        $this->render();
    }

    public function create(): void
    {
        Csrf::requireValid();
        if (!$this->enabled()) $this->notFound();

        $setupKey = (string)config('admin_setup_key', '');
        $providedKey = (string)($_POST['setup_key'] ?? '');
        if (strlen($setupKey) < 40 || !hash_equals($setupKey, $providedKey)) {
            $this->render('The setup key is incorrect. Check the private config file and try again.');
        }

        $username = Validator::text($_POST['username'] ?? '', 80);
        $email = Validator::email(Validator::text($_POST['email'] ?? '', 190));
        $password = (string)($_POST['password'] ?? '');
        $confirmation = (string)($_POST['password_confirmation'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.-]{3,80}$/', $username) || !$email) {
            $this->render('Enter a username with 3–80 letters, numbers, dots, dashes or underscores, and a valid email address.');
        }
        if (strlen($password) < 12 || strlen($password) > 1024 || !hash_equals($password, $confirmation)) {
            $this->render('Passwords must match and contain at least 12 characters.');
        }

        try {
            $pdo = Database::connection();
            if (!$pdo) $this->render('Database connection unavailable. Check the private database configuration.');
            $pdo->beginTransaction();

            // Serialize first-admin setup attempts, then re-check the admin table.
            $pdo->exec("INSERT IGNORE INTO settings (setting_key, setting_value, setting_type) VALUES ('first_admin_setup_lock', '1', 'boolean')");
            $lock = $pdo->query("SELECT setting_key FROM settings WHERE setting_key = 'first_admin_setup_lock' FOR UPDATE");
            $lock->fetchColumn();
            if ($pdo->query('SELECT id FROM admins LIMIT 1')->fetchColumn() !== false) {
                $pdo->rollBack();
                $this->notFound();
            }

            // Add any static page rows omitted by the seed without overwriting edits.
            $content = require APP_PATH . '/content.php';
            $pageInsert = $pdo->prepare(
                "INSERT IGNORE INTO pages
                  (slug, h1, hero_subtitle, intro, body, page_template, status, canonical_url, seo_title, meta_description)
                 VALUES
                  (:slug, :h1, :hero_subtitle, :intro, NULL, :page_template, 'published', :canonical_url, :seo_title, :meta_description)"
            );
            foreach ($content['pages'] as $slug => $page) {
                $pageInsert->execute([
                    'slug' => $slug,
                    'h1' => $page['h1'] ?? $page['title'],
                    'hero_subtitle' => $page['intro'] ?? null,
                    'intro' => $page['intro'] ?? null,
                    'page_template' => $page['page_template'] ?? 'clinical-page',
                    'canonical_url' => Seo::canonical($slug),
                    'seo_title' => $page['title'],
                    'meta_description' => $page['meta'],
                ]);
            }

            $adminInsert = $pdo->prepare(
                "INSERT INTO admins (username, email, password_hash, role, active)
                 VALUES (:username, :email, :password_hash, 'owner', 1)"
            );
            $adminInsert->execute([
                'username' => $username,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $pdo->commit();
            Flash::set('success', 'Owner account created. Remove the setup key from the private config file, then log in.');
            redirect('/admin/login');
        } catch (Throwable $exception) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
            error_log('First administrator setup failed: ' . $exception->getMessage());
            $this->render('Setup could not be completed. Confirm the SQL import, config and username/email are correct, then try again.');
        }
    }

    private function enabled(): bool
    {
        return config('app_env') === 'production'
            && is_string(config('admin_setup_key', ''))
            && strlen((string)config('admin_setup_key', '')) >= 40;
    }

    private function render(string $error = ''): never
    {
        http_response_code(200);
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        $title = 'First-time administrator setup';
        require APP_PATH . '/views/admin/first-run-setup.php';
        exit;
    }

    private function notFound(): never
    {
        http_response_code(404);
        header('Cache-Control: no-store, private');
        exit('Not found.');
    }
}
