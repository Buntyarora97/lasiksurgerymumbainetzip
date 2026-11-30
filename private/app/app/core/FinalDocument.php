<?php
declare(strict_types=1);

/** Ordered client source; unrelated routes keep their existing content pipeline. */
final class FinalDocument
{
    private static ?array $data = null;

    public static function page(string $slug): ?array
    {
        if (self::$data === null) {
            $raw = file_get_contents(APP_PATH . '/data/final-document-source.json');
            if ($raw === false) throw new RuntimeException('The final Word source import is missing.');
            self::$data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        }
        return self::$data['pages'][$slug] ?? null;
    }

    public static function html(string $slug, string $text): string
    {
        $source = self::page($slug);
        $text = preg_replace('/[\x{00a0}\x{202f}]/u', ' ', $text) ?? $text;
        $normal = static fn(string $v): string => trim(preg_replace('/\s+/u', ' ', preg_replace('/^\d+[.)]\s*/u', '', $v) ?? $v) ?? $v);
        $links = [];
        foreach ($source['link_contexts'] ?? [] as $context) {
            $contextText = $normal($context['text']);
            $candidate = $normal($text);
            $matches = $candidate !== '' && ($contextText === $candidate || (mb_strlen($candidate) > 20 && str_contains($contextText, $candidate)));
            foreach ($context['links'] as $link) {
                $label = $link['label'];
                if ($label !== '' && str_contains($text, $label) && ($matches || mb_strlen($label) >= 10)) {
                    $links[$label] = $link['url'];
                }
            }
        }
        if ($links === []) return e($text);
        uksort($links, static fn(string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        $pattern = '/(' . implode('|', array_map(static fn(string $label): string => preg_quote($label, '/'), array_keys($links))) . ')/u';
        $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        $html = '';
        foreach ($parts as $part) {
            if (isset($links[$part])) {
                $href = $links[$part];
                $external = str_starts_with($href, 'https://');
                $html .= '<a href="' . e($external ? $href : url($href)) . '"' . ($external ? ' rel="noopener noreferrer"' : '') . '>' . e($part) . '</a>';
            } else {
                $html .= e($part);
            }
        }
        return $html;
    }
}
