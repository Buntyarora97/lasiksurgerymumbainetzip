<?php
declare(strict_types=1);

final class AdminController
{
    private array $statuses = ['New','Contact Attempted','Consultation Requested','Appointment Confirmed','Not Eligible','Closed','Spam'];

    public function login(): void
    {
        if (Auth::user()) redirect('/admin');
        $meta = ['title' => 'Administrator Login | Sentra LASIK', 'noindex' => true];
        require APP_PATH . '/views/admin/login.php';
    }
    public function authenticate(): void
    {
        Csrf::requireValid();
        $identity = Validator::text($_POST['identity'] ?? '', 190); $password = (string)($_POST['password'] ?? '');
        if ($identity === '' || strlen($password) < 8 || !Auth::attempt($identity, $password)) {
            Flash::set('error', 'Login failed or too many attempts. Check your details and try again later.'); redirect('/admin/login');
        }
        Flash::set('success', 'Welcome back.'); redirect('/admin');
    }
    public function logout(): void { Csrf::requireValid(); Auth::logout(); Flash::set('success', 'You have been logged out.'); redirect('/admin/login'); }

    public function dashboard(): void
    {
        $user = Auth::require();
        $counts = Database::fetch("SELECT COUNT(*) AS total, SUM(created_at >= DATE_FORMAT(NOW(),'%Y-%m-01')) AS this_month, SUM(status = 'New') AS new, SUM(status = 'Contact Attempted') AS contacted, SUM(status = 'Consultation Requested') AS requested, SUM(status = 'Appointment Confirmed') AS confirmed, SUM(status = 'Closed') AS closed FROM leads") ?: [];
        $week = Database::all("SELECT DATE(created_at) AS day, COUNT(*) AS total FROM leads WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at) ORDER BY day");
        $recent = Database::all('SELECT id,name,phone,interest,status,created_at FROM leads ORDER BY created_at DESC LIMIT 8');
        $this->view('dashboard', ['user' => $user, 'title' => 'Dashboard', 'counts' => $counts, 'week' => $week, 'recent' => $recent]);
    }
    public function leads(): void
    {
        $user = Auth::require(); $status = Validator::text($_GET['status'] ?? '', 60); $q = Validator::text($_GET['q'] ?? '', 100); $page = max(1, (int)($_GET['page'] ?? 1));
        $where = '1=1'; $params = [];
        if (in_array($status, $this->statuses, true)) { $where .= ' AND status = :status'; $params['status'] = $status; }
        if ($q !== '') { $where .= ' AND (name LIKE :q_name OR phone LIKE :q_phone OR email LIKE :q_email)'; $params['q_name'] = '%' . $q . '%'; $params['q_phone'] = '%' . $q . '%'; $params['q_email'] = '%' . $q . '%'; }
        $total = (int)(Database::fetch("SELECT COUNT(*) AS n FROM leads WHERE $where", $params)['n'] ?? 0); $per = 25; $pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages); $offset = ($page - 1) * $per;
        $rows = Database::all("SELECT * FROM leads WHERE $where ORDER BY created_at DESC LIMIT $per OFFSET $offset", $params);
        $this->view('leads', ['user' => $user, 'title' => 'Enquiries', 'rows' => $rows, 'statuses' => $this->statuses, 'status' => $status, 'q' => $q, 'page' => $page, 'pages' => $pages, 'total' => $total]);
    }
    public function leadStatus(int $id): void
    {
        $user = Auth::require(); Csrf::requireValid(); $new = Validator::text($_POST['status'] ?? '', 60);
        if (!in_array($new, $this->statuses, true)) { Flash::set('error', 'Choose a valid status.'); redirect('/admin/leads'); }
        $lead = Database::fetch('SELECT * FROM leads WHERE id = :id', ['id' => $id]); if (!$lead) { Flash::set('error', 'Lead not found.'); redirect('/admin/leads'); }
        $note = Validator::text($_POST['note'] ?? '', 500); $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            Database::execute('UPDATE leads SET status = :status, internal_notes = :notes, assigned_admin = :admin WHERE id = :id', ['status' => $new, 'notes' => $note ?: $lead['internal_notes'], 'admin' => $user['id'], 'id' => $id]);
            Database::insert('INSERT INTO lead_activity (lead_id,admin_id,action_type,status_from,status_to,note) VALUES (:lead,:admin,:action,:from,:to,:note)', ['lead' => $id, 'admin' => $user['id'], 'action' => 'status_update', 'from' => $lead['status'], 'to' => $new, 'note' => $note ?: null]);
            $pdo->commit(); Flash::set('success', 'Lead status and activity history updated.');
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log($e->getMessage()); Flash::set('error', 'The status could not be updated.'); }
        redirect('/admin/leads');
    }
    public function exportLeads(): void
    {
        Auth::require();
        $rows = Database::all('SELECT id,lead_type,name,phone,email,interest,preferred_callback,message,status,referral_page,campaign_source,campaign_medium,created_at FROM leads ORDER BY created_at DESC LIMIT 5000');
        header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="sentra-leads-' . date('Y-m-d') . '.csv"'); header('Cache-Control: no-store');
        $out = fopen('php://output', 'wb'); fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['ID','Type','Name','Phone','Email','Interest','Callback','Message','Status','Referral','Source','Medium','Created']);
        foreach ($rows as $row) { $safe = array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, array_values($row)); fputcsv($out, $safe); }
        fclose($out); exit;
    }
    public function pages(): void
    {
        $user = Auth::require(); $this->view('pages', ['user' => $user, 'title' => 'Pages & SEO', 'rows' => Page::allAdmin()]);
    }
    public function editPage(int $id): void
    {
        $user = Auth::require(); $row = Database::fetch('SELECT * FROM pages WHERE id = :id', ['id' => $id]); if (!$row) { $this->notFound(); return; }
        $this->view('page-edit', ['user' => $user, 'title' => 'Edit Page', 'row' => $row]);
    }
    public function savePage(int $id): void
    {
        Auth::require(); Csrf::requireValid(); $existing = Database::fetch('SELECT * FROM pages WHERE id = :id', ['id' => $id]); if (!$existing) { $this->notFound(); return; }
        $slug = Validator::slug($_POST['slug'] ?? ''); $h1 = Validator::text($_POST['h1'] ?? '', 255); $title = Validator::text($_POST['seo_title'] ?? '', 255); $desc = Validator::text($_POST['meta_description'] ?? '', 320); $status = ($_POST['status'] ?? '') === 'draft' ? 'draft' : 'published';
        if (!$slug || strlen($h1) < 3 || strlen($title) < 3 || strlen($desc) < 30) { Flash::set('error', 'Slug, H1, SEO title and a useful meta description are required.'); redirect('/admin/pages/' . $id); }
        if (in_array($slug, ['admin','blog','actions','api','uploads','assets'], true)) { Flash::set('error', 'This slug is reserved by the application.'); redirect('/admin/pages/' . $id); }
        try { $reviewed = $this->dateValue(Validator::text($_POST['last_reviewed_at'] ?? '', 10)); } catch (InvalidArgumentException $e) { Flash::set('error', $e->getMessage()); redirect('/admin/pages/' . $id); }
        $collision = Database::fetch('SELECT id FROM pages WHERE slug = :slug AND id != :id', ['slug' => $slug, 'id' => $id]);
        if ($collision) { Flash::set('error', 'Another page already uses this slug.'); redirect('/admin/pages/' . $id); }
        Database::execute('UPDATE pages SET slug=:slug,h1=:h1,hero_subtitle=:subtitle,intro=:intro,body=:body,status=:status,canonical_url=:canonical,last_reviewed_at=:reviewed,seo_title=:title,meta_description=:description WHERE id=:id', [
            'slug' => $slug, 'h1' => $h1, 'subtitle' => Validator::text($_POST['hero_subtitle'] ?? '', 2000), 'intro' => Validator::text($_POST['intro'] ?? '', 3000), 'body' => Validator::text($_POST['body'] ?? '', 50000) ?: null,
            'status' => $status, 'canonical' => Seo::canonical($slug), 'reviewed' => $reviewed, 'title' => $title, 'description' => $desc, 'id' => $id
        ]);
        Database::execute('UPDATE redirects SET active = 0 WHERE old_path = :current', ['current' => '/' . $slug]);
        if ($slug !== $existing['slug']) Database::insert('INSERT INTO redirects (old_path,new_path,response_code,active) VALUES (:old,:new,301,1) ON DUPLICATE KEY UPDATE new_path = VALUES(new_path), active = 1', ['old' => '/' . $existing['slug'], 'new' => '/' . $slug]);
        Flash::set('success', 'Page, publication status and SEO saved.'); redirect('/admin/pages/' . $id);
    }

    public function records(string $type): void
    {
        $user = Auth::require(); $this->assertType($type); $rows = Database::all("SELECT * FROM " . $this->table($type) . " ORDER BY id DESC");
        $this->view('records', ['user' => $user, 'title' => $this->label($type), 'type' => $type, 'rows' => $rows, 'record' => null]);
    }
    public function editRecord(string $type, int $id): void
    {
        $user = Auth::require(); $this->assertType($type); $record = Database::fetch('SELECT * FROM ' . $this->table($type) . ' WHERE id = :id', ['id' => $id]); if (!$record) { $this->notFound(); return; }
        $this->view('records', ['user' => $user, 'title' => 'Edit ' . $this->label($type), 'type' => $type, 'rows' => Database::all('SELECT * FROM ' . $this->table($type) . ' ORDER BY id DESC'), 'record' => $record]);
    }
    public function saveRecord(string $type, int $id): void
    {
        Auth::require(); Csrf::requireValid(); $this->assertType($type);
        try {
            [$sql,$params] = $this->recordStatement($type, $id); Database::execute($sql, $params); Flash::set('success', $this->label($type) . ' record saved.'); redirect('/admin/' . $type);
        } catch (InvalidArgumentException $e) { Flash::set('error', $e->getMessage()); redirect('/admin/' . $type . ($id ? '/' . $id : '')); }
        catch (Throwable $e) { error_log($e->getMessage()); Flash::set('error', 'Could not save. Check required fields and duplicate slugs.'); redirect('/admin/' . $type . ($id ? '/' . $id : '')); }
    }
    private function recordStatement(string $type, int $id): array
    {
        $post = fn(string $k, int $max = 10000) => Validator::text($_POST[$k] ?? '', $max);
        if ($type === 'articles') {
            $status = in_array($post('status',20), ['draft','published','archived'], true) ? $post('status',20) : 'draft';
            $data = ['slug' => Validator::slug($post('slug',180)), 'title' => $post('title',255), 'excerpt' => $post('excerpt',2000), 'body' => $post('body',80000), 'category' => $post('category',100), 'author' => $post('author',160), 'reviewed_by' => $post('reviewed_by',160) ?: null, 'reviewed_at' => $this->dateValue($post('reviewed_at',20)), 'published_at' => $this->dateTimeValue($post('published_at',30)), 'status' => $status, 'seo_title' => $post('seo_title',255), 'seo_description' => $post('seo_description',320), 'seo_keywords' => $post('seo_keywords',1200), 'cover_image_id' => (int)$post('cover_image_id',10) ?: null];
            foreach (['slug','title','excerpt','body','seo_title','seo_description'] as $f) if ($data[$f] === '') throw new InvalidArgumentException('Complete all required article fields.');
            if ($status === 'published') {
                if (Article::wordCount($data['body']) < 1000) throw new InvalidArgumentException('Complete the article with at least 1,000 words before publishing.');
                if ($data['seo_keywords'] === '') throw new InvalidArgumentException('Add the primary and supporting SEO keywords before publishing.');
                $data['published_at'] ??= date('Y-m-d H:i:s');
            }
            $fields = 'slug=:slug,title=:title,excerpt=:excerpt,body=:body,category=:category,author=:author,reviewed_by=:reviewed_by,reviewed_at=:reviewed_at,published_at=:published_at,status=:status,seo_title=:seo_title,seo_description=:seo_description,seo_keywords=:seo_keywords,cover_image_id=:cover_image_id';
        } elseif ($type === 'faqs') {
            $status = in_array($post('status',20), ['draft','published'], true) ? $post('status',20) : 'draft';
            $data = ['question' => $post('question',500), 'answer' => $post('answer',5000), 'grouping' => $post('grouping',100), 'page_slug' => Validator::slug($post('page_slug',160)) ?: null, 'sort_order' => (int)$post('sort_order',10), 'status' => $status, 'reviewed_by' => $post('reviewed_by',160) ?: null, 'reviewed_at' => $this->dateValue($post('reviewed_at',20))];
            if (!$data['question'] || !$data['answer']) throw new InvalidArgumentException('Question and answer are required.');
            $fields = 'question=:question,answer=:answer,grouping=:grouping,page_slug=:page_slug,sort_order=:sort_order,status=:status,reviewed_by=:reviewed_by,reviewed_at=:reviewed_at';
        } elseif ($type === 'doctors') {
            $data = ['slug' => Validator::slug($post('slug',160)), 'name' => $post('name',160), 'specialty' => $post('specialty',255), 'credentials_text' => $post('credentials_text',5000), 'description' => $post('description',12000), 'source_reference' => $post('source_reference',255), 'status' => $post('status',20) === 'draft' ? 'draft' : 'published', 'review_date' => $this->dateValue($post('review_date',20)), 'portrait_media_id' => (int)$post('portrait_media_id',10) ?: null];
            if (!$data['slug'] || !$data['name'] || !$data['specialty']) throw new InvalidArgumentException('Doctor slug, name and specialty are required.'); $fields = 'slug=:slug,name=:name,specialty=:specialty,credentials_text=:credentials_text,description=:description,source_reference=:source_reference,status=:status,review_date=:review_date,portrait_media_id=:portrait_media_id';
        } elseif ($type === 'prices') {
            $data = ['technique' => $post('technique',160), 'price_min' => $post('price_min',20) !== '' ? (float)$post('price_min',20) : null, 'price_max' => $post('price_max',20) !== '' ? (float)$post('price_max',20) : null, 'currency' => 'INR', 'billing_unit' => in_array($post('billing_unit',20),['per_eye','both_eyes','package'],true) ? $post('billing_unit',20) : 'per_eye', 'included_services' => $post('included_services',3000), 'excluded_services' => $post('excluded_services',3000), 'last_verified_at' => $this->dateValue($post('last_verified_at',20)), 'verified_by' => $post('verified_by',160), 'visible' => !empty($_POST['visible']) ? 1 : 0];
            if (!$data['technique']) throw new InvalidArgumentException('Technique is required.'); if (($data['price_min'] !== null && $data['price_min'] < 0) || ($data['price_max'] !== null && ($data['price_min'] === null || $data['price_max'] < $data['price_min']))) throw new InvalidArgumentException('Enter non-negative prices and a maximum not below the starting price.'); if ($data['visible'] && (!$data['last_verified_at'] || !$data['verified_by'] || $data['price_min'] === null)) throw new InvalidArgumentException('A visible price needs an amount, verification date and verifier.'); $fields = 'technique=:technique,price_min=:price_min,price_max=:price_max,currency=:currency,billing_unit=:billing_unit,included_services=:included_services,excluded_services=:excluded_services,last_verified_at=:last_verified_at,verified_by=:verified_by,visible=:visible';
        } else {
            $data = ['source' => $post('source',160), 'display_name' => $post('display_name',160), 'testimonial_text' => $post('testimonial_text',5000), 'consent_confirmed' => isset($_POST['consent_confirmed']) ? 1 : 0, 'consent_record' => $post('consent_record',255), 'status' => $post('status',20) === 'published' ? 'published' : 'draft', 'source_url' => $post('source_url',255), 'published_at' => $this->dateValue($post('published_at',20))];
            if (!$data['source'] || !$data['testimonial_text']) throw new InvalidArgumentException('Source and testimonial text are required.'); if ($data['source_url'] !== '' && (!filter_var($data['source_url'], FILTER_VALIDATE_URL) || !str_starts_with($data['source_url'], 'https://'))) throw new InvalidArgumentException('Source URL must be a valid HTTPS address.'); if ($data['status'] === 'published' && (!$data['consent_confirmed'] || !$data['consent_record'])) throw new InvalidArgumentException('Publishing requires documented consent and a consent-record reference.'); $fields = 'source=:source,display_name=:display_name,testimonial_text=:testimonial_text,consent_confirmed=:consent_confirmed,consent_record=:consent_record,status=:status,source_url=:source_url,published_at=:published_at';
        }
        if ($id) { $data['id'] = $id; return ['UPDATE ' . $this->table($type) . " SET $fields WHERE id=:id", $data]; }
        $columns = implode(',', array_keys($data)); $values = ':' . implode(',:', array_keys($data)); return ['INSERT INTO ' . $this->table($type) . " ($columns) VALUES ($values)", $data];
    }

    public function media(): void { $user = Auth::require(); $this->view('media', ['user' => $user, 'title' => 'Gallery & Media', 'rows' => Database::all('SELECT * FROM media_assets ORDER BY id DESC LIMIT 100')]); }
    public function uploadMedia(): void
    {
        Auth::require(); Csrf::requireValid();
        try {
            $alt = Validator::text($_POST['alt_text'] ?? '', 255); if (strlen($alt) < 5) throw new RuntimeException('Descriptive alt text is required.');
            $info = ImageManager::upload($_FILES['image'] ?? []);
            $source = in_array($_POST['source_class'] ?? '', ['official','licensed','generated_illustrative'], true) ? $_POST['source_class'] : 'generated_illustrative';
            $approval = ($_POST['approval_status'] ?? '') === 'approved' ? 'approved' : 'pending';
            Database::insert('INSERT INTO media_assets (filename,original_filename,mime,width,height,file_size,alt_text,caption,source_class,approval_status) VALUES (:filename,:original,:mime,:width,:height,:size,:alt,:caption,:source,:approval)', ['filename' => $info['filename'], 'original' => Validator::text($_FILES['image']['name'] ?? '',255), 'mime' => $info['mime'], 'width' => $info['width'], 'height' => $info['height'], 'size' => $info['size'], 'alt' => $alt, 'caption' => Validator::text($_POST['caption'] ?? '',255), 'source' => $source, 'approval' => $approval]);
            Flash::set('success', 'Image validated, uploaded and added to media.');
        } catch (Throwable $e) { Flash::set('error', $e->getMessage()); }
        redirect('/admin/media');
    }
    public function settings(): void { $user = Auth::require(); $this->view('settings', ['user' => $user, 'title' => 'General & SEO Settings', 'rows' => Setting::all()]); }
    public function saveSettings(): void
    {
        Auth::require(); Csrf::requireValid();
        $allowed = ['clinic_name','phone_primary','phone_secondary','email','address','parent_website','default_seo_title','default_seo_description','verification_notes','contact_details_verified'];
        $email = Validator::email(Validator::text($_POST['email'] ?? '', 190));
        $primary = Validator::phone(Validator::text($_POST['phone_primary'] ?? '', 30));
        $secondary = Validator::text($_POST['phone_secondary'] ?? '', 30);
        $parent = Validator::text($_POST['parent_website'] ?? '', 255);
        if (!$email || !$primary || !preg_match('/^\+?[\d\s().-]{8,30}$/', $secondary) || !filter_var($parent, FILTER_VALIDATE_URL) || !str_starts_with($parent, 'https://')) {
            Flash::set('error', 'Enter a valid email, Indian primary mobile, landline and HTTPS parent website.'); redirect('/admin/settings');
        }
        $_POST['email'] = $email; $_POST['phone_primary'] = $primary;
        $_POST['contact_details_verified'] = ($_POST['contact_details_verified'] ?? '0') === '1' ? '1' : '0';
        foreach ($allowed as $key) if (array_key_exists($key, $_POST)) Database::execute('INSERT INTO settings (setting_key,setting_value,setting_type,verification_note) VALUES (:key,:value,:type,:note) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_type = VALUES(setting_type), verification_note = VALUES(verification_note)', ['key' => $key, 'value' => Validator::text($_POST[$key], 5000), 'type' => $key === 'email' ? 'email' : ($key === 'parent_website' ? 'url' : 'text'), 'note' => Validator::text($_POST['verification_note'] ?? '',255)]);
        Flash::set('success', 'Settings saved. Please verify clinical and contact changes before launch.'); redirect('/admin/settings');
    }
    public function account(): void { $user = Auth::require(); $row = Database::fetch('SELECT id,username,email,role,last_login_at FROM admins WHERE id = :id', ['id' => $user['id']]); $this->view('account', ['user' => $user, 'title' => 'Account', 'row' => $row]); }
    public function saveAccount(): void
    {
        $user = Auth::require(); Csrf::requireValid(); $row = Database::fetch('SELECT * FROM admins WHERE id = :id', ['id' => $user['id']]);
        if (!$row || !password_verify((string)($_POST['current_password'] ?? ''), $row['password_hash'])) { Flash::set('error', 'Current password is incorrect.'); redirect('/admin/account'); }
        $email = Validator::email(Validator::text($_POST['email'] ?? '',190)); if (!$email) { Flash::set('error', 'Enter a valid email.'); redirect('/admin/account'); }
        $new = (string)($_POST['new_password'] ?? ''); if ($new !== '' && (strlen($new) < 12 || $new !== ($_POST['confirm_password'] ?? ''))) { Flash::set('error', 'New password must be at least 12 characters and match confirmation.'); redirect('/admin/account'); }
        Database::execute('UPDATE admins SET email=:email' . ($new !== '' ? ',password_hash=:hash' : '') . ' WHERE id=:id', array_filter(['email' => $email, 'hash' => $new !== '' ? password_hash($new,PASSWORD_DEFAULT) : null, 'id' => $user['id']], fn($v) => $v !== null));
        Flash::set('success', 'Account updated.'); redirect('/admin/account');
    }

    private function dateValue(string $value): ?string
    {
        if ($value === '') return null;
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) throw new InvalidArgumentException('Enter a valid calendar date.');
        return $value;
    }
    private function dateTimeValue(string $value): ?string
    {
        if ($value === '') return null;
        $value = str_replace('T', ' ', $value);
        foreach (['Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
            $date = DateTime::createFromFormat('!' . $format, $value);
            if ($date && $date->format($format) === $value) return $date->format('Y-m-d H:i:s');
        }
        throw new InvalidArgumentException('Enter a valid publication date and time.');
    }
    private function view(string $view, array $data): void { extract($data, EXTR_SKIP); require APP_PATH . '/views/admin/layout-head.php'; require APP_PATH . '/views/admin/' . $view . '.php'; require APP_PATH . '/views/admin/layout-foot.php'; }
    private function notFound(): void { http_response_code(404); exit('Admin record not found.'); }
    private function assertType(string $type): void { if (!in_array($type,['articles','faqs','doctors','prices','testimonials'],true)) { http_response_code(404); exit; } }
    private function table(string $type): string { return $type === 'prices' ? 'procedure_prices' : $type; }
    private function label(string $type): string { return ['articles' => 'Blog','faqs' => 'FAQs','doctors' => 'Doctors','prices' => 'Price Verification','testimonials' => 'Testimonials'][$type]; }
}
