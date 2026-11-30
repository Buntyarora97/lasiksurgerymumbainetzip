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
                    $answer = clinic_public_address();
                }
                if (preg_match('/(?:₹|Rs\.?|INR)\s*\d[\d,]*/iu', $answer)) {
                    $question = mb_strtolower((string)($row['question'] ?? ''), 'UTF-8');
                    if (str_contains($question, 'contoura')) {
                        $answer = 'Sentra lists Contoura Vision at ₹35,000 per eye and ₹70,000 for both eyes.';
                    } elseif (str_contains($question, 'icl')) {
                        $answer = 'Sentra lists ICL at up to ₹1,00,000 per eye and up to ₹2,00,000 for both eyes.';
                    } elseif (str_contains($question, 'standard') || str_contains($question, 'blade-free')) {
                        $answer = 'Sentra lists Standard LASIK at ₹30,000 per eye and ₹60,000 for both eyes.';
                    } else {
                        $answer = 'Sentra’s published price list shows Standard LASIK at ₹30,000 per eye and ₹60,000 for both eyes, Contoura Vision at ₹35,000 per eye and ₹70,000 for both eyes, and ICL at up to ₹1,00,000 per eye and up to ₹2,00,000 for both eyes. Other clinic-specific procedure prices are not listed.';
                    }
                }
                $row['answer'] = preg_replace_callback($phonePattern, static function (array $match): string {
                    $digits = preg_replace('/\D+/', '', $match[0]) ?? '';
                    $official = [preg_replace('/\D+/', '', clinic_public_primary_phone()), preg_replace('/\D+/', '', clinic_public_secondary_phone())];
                    return in_array($digits, $official, true) ? $match[0] : clinic_public_primary_phone();
                }, $answer) ?? $answer;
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
