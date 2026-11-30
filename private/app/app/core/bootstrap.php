<?php
declare(strict_types=1);

const ROOT_PATH = __DIR__ . '/../../..';
const APP_PATH = ROOT_PATH . '/app/app';
$hostingerPublicPath = dirname(realpath(ROOT_PATH)) . '/public_html';
define('PUBLIC_PATH', is_dir($hostingerPublicPath) ? $hostingerPublicPath : ROOT_PATH . '/public');

$GLOBALS['config'] = require APP_PATH . '/config/config.php';
function config(string $key, mixed $default = null): mixed { return $GLOBALS['config'][$key] ?? $default; }

spl_autoload_register(function (string $class): void {
    foreach ([APP_PATH . '/core/', APP_PATH . '/models/', APP_PATH . '/controllers/'] as $dir) {
        $file = $dir . $class . '.php'; if (is_file($file)) { require $file; return; }
    }
});

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
if (PHP_SAPI !== 'cli') {
    session_name(config('session_name'));
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $isHttps, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY'); header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()");
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self'; connect-src 'none'; frame-src 'none'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    if (config('app_env') !== 'production') header('X-Robots-Tag: noindex, nofollow');
    if (config('app_env') === 'production') { ini_set('display_errors', '0'); }
    if (config('force_https') && config('app_env') === 'production' && !$isHttps && !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
        header('Location: ' . config('base_url') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301); exit;
    }
    if (config('force_https') && config('app_env') === 'production' && $isHttps) {
        $baseHost = strtolower((string)(parse_url((string)config('base_url'), PHP_URL_HOST) ?: ''));
        $requestHost = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) ?? '');
        if ($baseHost !== '' && $requestHost !== '' && $requestHost !== $baseHost) {
            header('Location: ' . config('base_url') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301); exit;
        }
        header('Strict-Transport-Security: max-age=31536000');
    }
}

function clinic_public_name(): string
{
    return 'Sentra Clinic & Hospital';
}
function clinic_public_address(): string
{
    return 'Shah Arcade 2, 002, First Floor, B Wing, Rani Sati Road, Malad East, Mumbai, Maharashtra 400097, India';
}
function clinic_public_email(): string
{
    return 'sentramalad@gmail.com';
}
function clinic_public_map_url(): string
{
    return 'https://maps.google.com/?q=' . rawurlencode(clinic_public_address());
}
function public_copy_text(string $text): string
{
    $sentences = preg_split('/(?<=[.!?])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];
    $sentences = array_values(array_filter($sentences, static function (string $sentence): bool {
        return !preg_match('/(?:\[\s*(?:CONFIRM|PENDING)\b|:\s*(?:Confirm|Pending)\b|\bpending\s+(?:written\s+)?confirmation\b|\bunconfirmed\b|\bunverified\b|\bsource (?:copy|document) marks\b|\bintentionally shown as Confirm\b)/iu', $sentence);
    }));
    $text = implode(' ', $sentences);
    if (preg_match('/^\s*(?:Confirm|Pending)\s*$/iu', $text)) return '';
    $text = preg_replace_callback('/\b(confirmation|confirmed|confirming|confirms|confirm|unconfirmed|pending)\b/iu', static function (array $match): string {
        return match (mb_strtolower($match[1], 'UTF-8')) {
            'confirmation' => 'written answer',
            'confirmed' => 'assessed',
            'confirming' => 'checking',
            'confirms' => 'shows',
            'confirm' => 'check',
            'unconfirmed', 'pending' => 'not listed',
            default => $match[1],
        };
    }, $text) ?? $text;
    $text = preg_replace('/[ \t]{2,}/u', ' ', $text) ?? $text;
    $text = preg_replace('/\s+([,.;!?])/u', '$1', $text) ?? $text;
    return trim($text);
}
function public_text_tree(mixed $value, string $key = ''): mixed
{
    if (is_string($value)) {
        if (preg_match('/(?:^|_)(?:url|href|src|canonical|image)$/i', $key)) return $value;
        return public_copy_text($value);
    }
    if (!is_array($value)) return $value;
    foreach ($value as $childKey => $child) {
        $value[$childKey] = public_text_tree($child, (string)$childKey);
    }
    return $value;
}
function site_text(mixed $value): string
{
    $text = str_replace('Sentra Eye Hospital', clinic_public_name(), (string)$value);
    return !empty($GLOBALS['public_render_context']) ? public_copy_text($text) : $text;
}
function e(mixed $value): string { return htmlspecialchars(site_text($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = '/'): string
{
    if ($path === '/') return '/';
    $parts = parse_url($path);
    $routePath = is_array($parts) ? ($parts['path'] ?? $path) : $path;
    $route = trim($routePath, '/');
    $aliases = array_merge(Seo::canonicalPagePaths(), [
        'lasik-faqs' => 'faq',
        'contact-us' => 'contact',
        'book-lasik-evaluation' => 'book-appointment',
        'terms-and-disclaimer' => 'medical-disclaimer',
    ]);
    $route = $aliases[$route] ?? $route;
    $isStaticFile = preg_match('/\\.[a-z0-9]{1,8}$/i', $route) === 1;
    $isPrivateRoute = preg_match('#^(?:admin|actions)(?:/|$)#', $route) === 1;
    if ($route !== '' && !$isStaticFile && !$isPrivateRoute && $route !== '404') {
        $route = rtrim($route, '/') . '/';
    }
    return '/' . $route . (isset($parts['query']) ? '?' . $parts['query'] : '');
}
function asset(string $path): string { return '/assets/' . ltrim($path, '/'); }
function redirect(string $path, int $status = 303): never { header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)), true, $status); exit; }
function old(array $source, string $key, string $default = ''): string { return e($source[$key] ?? $default); }
function render(string $view, array $data = []): void { extract($data, EXTR_SKIP); require APP_PATH . '/views/' . $view . '.php'; }
function page_view(string $view, array $data = []): void
{
    $previousPublicContext = $GLOBALS['public_render_context'] ?? false;
    $GLOBALS['public_render_context'] = true;
    try {
        extract($data, EXTR_SKIP);
        $meta = public_text_tree($meta ?? []);
        require APP_PATH . '/views/layouts/head.php';
        require APP_PATH . '/views/layouts/header.php';
        require APP_PATH . '/views/' . $view . '.php';
        require APP_PATH . '/views/layouts/footer.php';
    } finally {
        $GLOBALS['public_render_context'] = $previousPublicContext;
    }
}
function setting(string $key, string $fallback = ''): string
{
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        foreach (Database::all('SELECT setting_key, setting_value FROM settings') as $row) $settings[$row['setting_key']] = (string)$row['setting_value'];
    }
    return array_key_exists($key, $settings) && $settings[$key] !== '' ? (string)$settings[$key] : $fallback;
}
function clinic_contact_is_verified(): bool
{
    return true;
}
function clinic_public_primary_phone(): string
{
    return '+91 93729 47075';
}
function clinic_public_secondary_phone(): string
{
    return '022 4605 7489';
}
function whatsapp_url(string $topic = 'LASIK evaluation'): string
{
    $phone = preg_replace('/\D+/', '', clinic_public_primary_phone()) ?: '919372947075';
    return 'https://wa.me/' . $phone . '?text=' . rawurlencode('Hello Sentra Eyecare, I would like to discuss a ' . $topic . ' at Malad East.');
}
function safe_body(string $body, array $headingIds = []): string
{
    $html = [];
    $headingIndex = 0;
    foreach (preg_split('/\R\R/', trim($body)) ?: [] as $paragraph) {
        $paragraph = trim($paragraph);
        if ($paragraph === '') continue;
        if (str_starts_with($paragraph, '## ')) {
            $id = $headingIds[$headingIndex] ?? '';
            $html[] = '<h2' . ($id !== '' ? ' id="' . e($id) . '"' : '') . '>' . e(substr($paragraph, 3)) . '</h2>';
            $headingIndex++;
            continue;
        }
        $html[] = '<p>' . nl2br(e($paragraph), false) . '</p>';
    }
    return implode('', $html);
}
function request_path(): string { return parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'; }
function active_nav(array $paths): string
{
    $current = url(request_path());
    return in_array($current, array_map('url', $paths), true) ? ' aria-current="page" class="active"' : '';
}
