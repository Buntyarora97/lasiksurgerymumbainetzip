<?php
declare(strict_types=1);

final class Article
{
    private static function fallback(): array { $c = require APP_PATH . '/content.php'; return $c['articles']; }

    public static function coverSource(array $article): string
    {
        if (!empty($article['cover_filename'])) return '/uploads/' . rawurlencode((string)$article['cover_filename']);
        $slug = (string)($article['slug'] ?? 'patient-guide');
        $title = (string)($article['title'] ?? 'LASIK Patient Guide');
        return url('blog-cover.php?slug=' . rawurlencode($slug) . '&title=' . rawurlencode($title));
    }

    public static function coverAlt(array $article): string
    {
        if (!empty($article['cover_filename'])) return 'Article cover image for ' . (string)($article['title'] ?? 'patient education');
        return 'Custom editorial illustration for ' . (string)($article['title'] ?? 'this patient guide') . '; not a real clinic photo or treatment result';
    }

    public static function coverBadge(array $article): string
    {
        if (!empty($article['cover_filename'])) return 'Cover image';
        return 'Custom illustration';
    }

    public static function coverDisclosure(array $article): string
    {
        if (!empty($article['cover_filename'])) return 'Article cover image';
        return 'Custom editorial illustration; it does not depict an actual Sentra patient, doctor, procedure or treatment result.';
    }

    private static function hasNoStoredArticles(): bool
    {
        return (int)(Database::fetch('SELECT COUNT(*) AS n FROM articles')['n'] ?? 0) === 0;
    }

    public static function latest(int $limit = 3): array
    {
        if (Database::connection()) {
            $rows = Database::all("SELECT a.*, m.filename AS cover_filename FROM articles a LEFT JOIN media_assets m ON m.id = a.cover_image_id AND m.approval_status = 'approved' WHERE a.status = 'published' AND a.published_at <= NOW() ORDER BY a.published_at DESC, a.id DESC LIMIT " . max(1, min(12, $limit)));
            if ($rows || !self::hasNoStoredArticles()) return $rows;
        }
        return array_slice(self::fallback(), 0, $limit);
    }
    public static function allPublished(): array
    {
        if (Database::connection()) {
            $rows = Database::all("SELECT slug, title, published_at FROM articles WHERE status = 'published' AND published_at <= NOW() ORDER BY published_at DESC, id DESC");
            if ($rows || !self::hasNoStoredArticles()) return $rows;
        }
        return array_values(array_filter(self::fallback(), fn($article) => ($article['status'] ?? 'published') === 'published'));
    }
    public static function indexablePublished(): array
    {
        if (Database::connection()) {
            return Database::all("SELECT a.slug, a.title, a.published_at, m.filename AS cover_filename
                FROM articles a
                LEFT JOIN media_assets m ON m.id = a.cover_image_id AND m.approval_status = 'approved'
                WHERE a.status = 'published' AND a.published_at <= NOW()
                  AND a.reviewed_by IS NOT NULL AND a.reviewed_at IS NOT NULL
                ORDER BY a.published_at DESC, a.id DESC");
        }
        return array_values(array_filter(self::fallback(), fn($article) =>
            ($article['status'] ?? 'published') === 'published'
            && !empty($article['reviewed_by'])
            && !empty($article['reviewed_at'])
        ));
    }
    public static function hasUnreviewedPublished(): bool
    {
        if (Database::connection()) {
            return (int)(Database::fetch("SELECT COUNT(*) AS n FROM articles WHERE status='published' AND published_at<=NOW() AND (reviewed_by IS NULL OR reviewed_at IS NULL)")['n'] ?? 0) > 0;
        }
        foreach (self::fallback() as $article) {
            if (($article['status'] ?? 'published') === 'published' && (empty($article['reviewed_by']) || empty($article['reviewed_at']))) return true;
        }
        return false;
    }
    public static function paginate(int $page, int $perPage = 9, string $search = ''): array
    {
        $page = max(1, $page); $offset = ($page - 1) * $perPage;
        if (Database::connection()) {
            $where = "a.status = 'published' AND a.published_at <= NOW()"; $params = [];
            if ($search !== '') { $where .= ' AND (a.title LIKE :search_title OR a.excerpt LIKE :search_excerpt)'; $params['search_title'] = '%' . $search . '%'; $params['search_excerpt'] = '%' . $search . '%'; }
            $total = (int)(Database::fetch("SELECT COUNT(*) AS n FROM articles a WHERE $where", $params)['n'] ?? 0);
            if ($total === 0 && self::hasNoStoredArticles()) {
                $all = self::fallback();
                if ($search !== '') $all = array_values(array_filter($all, fn($a) => stripos($a['title'] . ' ' . $a['excerpt'], $search) !== false));
                return ['rows' => array_slice($all, $offset, $perPage), 'total' => count($all), 'pages' => max(1, (int)ceil(count($all) / $perPage)), 'page' => $page];
            }
            $rows = Database::all("SELECT a.*, m.filename AS cover_filename FROM articles a LEFT JOIN media_assets m ON m.id = a.cover_image_id AND m.approval_status = 'approved' WHERE $where ORDER BY a.published_at DESC, a.id DESC LIMIT $perPage OFFSET $offset", $params);
            return ['rows' => $rows, 'total' => $total, 'pages' => max(1, (int)ceil($total / $perPage)), 'page' => $page];
        }
        $all = self::fallback();
        if ($search !== '') $all = array_values(array_filter($all, fn($a) => stripos($a['title'] . ' ' . $a['excerpt'], $search) !== false));
        return ['rows' => array_slice($all, $offset, $perPage), 'total' => count($all), 'pages' => max(1, (int)ceil(count($all) / $perPage)), 'page' => $page];
    }
    public static function find(string $slug): ?array
    {
        $row = Database::fetch("SELECT a.*, m.filename AS cover_filename FROM articles a LEFT JOIN media_assets m ON m.id = a.cover_image_id AND m.approval_status = 'approved' WHERE a.slug = :slug AND a.status = 'published' AND a.published_at <= NOW() LIMIT 1", ['slug' => $slug]);
        if ($row) return $row;
        if (Database::connection() && !self::hasNoStoredArticles()) return null;
        foreach (self::fallback() as $article) if ($article['slug'] === $slug) return $article;
        return null;
    }
    public static function related(string $slug, int $limit = 2): array
    {
        return array_slice(array_values(array_filter(self::latest(6), fn($a) => $a['slug'] !== $slug)), 0, $limit);
    }
    public static function wordCount(string $body): int
    {
        return preg_match_all('/[\p{L}\p{N}]+/u', strip_tags($body)) ?: 0;
    }
    public static function faqPairs(string $body): array
    {
        $pairs = [];
        foreach (preg_split('/\R\R/', trim($body)) ?: [] as $paragraph) {
            if (preg_match('/^Q:\s*(.+?)\R+A:\s*(.+)$/s', trim($paragraph), $match)) {
                $pairs[] = ['question' => trim($match[1]), 'answer' => trim($match[2])];
            }
        }
        return $pairs;
    }
    public static function readingTime(string $body): int { return max(1, (int)ceil(self::wordCount($body) / 220)); }
}
