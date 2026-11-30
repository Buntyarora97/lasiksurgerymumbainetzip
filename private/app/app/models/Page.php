<?php
declare(strict_types=1);

final class Page
{
    public static function content(string $slug): ?array
    {
        $content = require APP_PATH . '/content.php';
        $base = $content['pages'][$slug] ?? null;
        $record = Database::fetch('SELECT * FROM pages WHERE slug = :slug LIMIT 1', ['slug' => $slug]);
        if ($record && $record['status'] !== 'published') return null;
        if ($record) {
            if (!$base) $base = ['sections' => []];
            $base['h1'] = $record['h1']; $base['intro'] = $record['intro'] ?: ($record['hero_subtitle'] ?: ($base['intro'] ?? ''));
            $base['title'] = $record['seo_title']; $base['meta'] = $record['meta_description'];
            if (!empty($record['body'])) $base['admin_body'] = $record['body'];
            if (!empty($record['last_reviewed_at'])) $base['reviewed'] = $record['last_reviewed_at'];
            return $base;
        }
        // During a database outage, only bundled published editorial fallbacks are exposed.
        return $base;
    }
    public static function allAdmin(): array { return Database::all('SELECT * FROM pages ORDER BY slug'); }
}
