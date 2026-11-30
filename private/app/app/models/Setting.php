<?php
declare(strict_types=1);

final class Setting
{
    public static function all(): array { return Database::all('SELECT * FROM settings ORDER BY setting_key'); }
    public static function faqs(?string $page = null): array
    {
        $sanitize = static function (array $rows): array {
            $phonePattern = '/\+?91[\s().-]*\d{5}[\s().-]*\d{5}/u';
            foreach ($rows as &$row) {
                $answer = (string)($row['answer'] ?? '');
                if (preg_match('/Shah\s+Arcade|Rani\s+Sati|Balaji\s+Hospital|400097/iu', $answer)) {
                    $answer = 'Full address and map pin: Confirm. The clinic locality is Malad East, Mumbai.';
                }
                if (preg_match('/(?:₹|Rs\.?|INR)\s*\d[\d,]*/iu', $answer)) {
                    $answer = 'Current clinic pricing and package terms: Confirm. Ask the clinic for a written, procedure-specific estimate with the billing unit and inclusions.';
                }
                $row['answer'] = preg_replace($phonePattern, 'Confirm', $answer) ?? $answer;
            }
            unset($row);
            return $rows;
        };
        if (Database::connection()) {
            $rows = $page
                ? Database::all("SELECT * FROM faqs WHERE status = 'published' AND (page_slug = :page OR page_slug IS NULL) ORDER BY grouping, sort_order, id", ['page' => $page])
                : Database::all("SELECT * FROM faqs WHERE status = 'published' ORDER BY grouping, sort_order, id");
            if ($rows) return $sanitize($rows);
            $stored = (int)(Database::fetch('SELECT COUNT(*) AS n FROM faqs')['n'] ?? 0);
            if ($stored > 0) return [];
        }
        $c = require APP_PATH . '/content.php';
        $faqs = array_map(fn($f) => ['grouping' => $f[0], 'question' => $f[1], 'answer' => $f[2]], $c['faqs']);
        return $sanitize($page ? array_values(array_filter($faqs, fn($faq) => empty($faq['page_slug']) || $faq['page_slug'] === $page)) : $faqs);
    }
    public static function prices(): array { return Database::all('SELECT * FROM procedure_prices WHERE visible = 1 ORDER BY technique'); }
    public static function testimonials(): array { return Database::all("SELECT * FROM testimonials WHERE status = 'published' AND consent_confirmed = 1 ORDER BY published_at DESC"); }
}
