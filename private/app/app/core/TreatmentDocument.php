<?php
declare(strict_types=1);

/**
 * Restores Word tables and public educational passages omitted by the original
 * extraction. Clinic-specific CONFIRM notes stay out of the public content.
 */
final class TreatmentDocument
{
    public const SLUGS = [
        'lasik-types', 'femto-lasik', 'contoura-vision', 'smile-eye-surgery',
        'icl-surgery', 'prk-trans-prk', 'refractive-lens-exchange', 'presbyopia-treatment',
    ];

    public static function restore(string $slug, ?array $copy, array $allCopies, array $metadata): ?array
    {
        if (!in_array($slug, self::SLUGS, true)) return $copy;
        $data = json_decode(file_get_contents(APP_PATH . '/data/treatment-document-tables.json'), true, 512, JSON_THROW_ON_ERROR);
        if ($copy === null) return self::excerptPage($slug, $allCopies, $metadata);
        $heroSection = [
            'lasik-types' => 'Quick answer: there is no single “best” LASIK',
            'femto-lasik' => 'What is Femto LASIK?',
            'contoura-vision' => 'How topography mapping works',
            'smile-eye-surgery' => 'What is SMILE?',
            'icl-surgery' => 'What is ICL?',
        ][$slug] ?? null;
        $originalIntro = $copy['hero_intro'] ?? '';
        $blocks = [];
        foreach ($copy['blocks'] as $block) {
            $blocks[] = $block;
            if (($block['type'] ?? '') !== 'heading' || ($block['level'] ?? 2) !== 2) continue;
            $heading = $block['text'];
            if ($heading === $heroSection && $originalIntro !== '') {
                $blocks[] = ['type' => 'paragraph', 'style' => 'FirstParagraph', 'text' => $originalIntro];
            }
            if (isset($data['tables'][$slug][$heading])) {
                $blocks[] = ['type' => 'table', 'rows' => $data['tables'][$slug][$heading]];
            }
            foreach ($data['section_paragraphs'][$slug][$heading] ?? [] as $text) {
                $blocks[] = ['type' => 'paragraph', 'style' => 'BodyText', 'text' => $text];
            }
        }
        $copy['blocks'] = $blocks;
        // The old extraction moved a section paragraph into the hero. Restore it
        // to its original section; the hero repeats only a short supplied sentence.
        $summary = $slug === 'contoura-vision'
            ? $data['section_paragraphs'][$slug]['What is Contoura Vision?'][0]
            : $originalIntro;
        $copy['hero_intro'] = preg_split('/(?<=\.)\s+/u', $summary, 2)[0] ?? $summary;
        return $copy;
    }

    private static function section(array $page, string $heading): array
    {
        $found = false;
        $result = [];
        foreach ($page['blocks'] as $block) {
            if (($block['type'] ?? '') === 'heading' && ($block['level'] ?? 2) === 2) {
                if ($found) break;
                $found = ($block['text'] ?? '') === $heading;
            }
            if ($found) $result[] = $block;
        }
        return $result;
    }

    private static function excerptPage(string $slug, array $copies, array $metadata): array
    {
        $types = $copies['lasik-types'];
        $rle = self::section($types, 'RLE (Refractive Lens Exchange) — after 45');
        $blocks = $slug === 'prk-trans-prk' ? self::section($types, 'PRK / Trans-PRK') : $rle;
        if ($slug === 'presbyopia-treatment' || $slug === 'refractive-lens-exchange') {
            foreach ($copies['specs-removal-surgery']['blocks'] as $block) {
                if (str_starts_with($block['text'] ?? '', '40+ years:')) {
                    $blocks[] = ['type' => 'heading', 'level' => 2, 'text' => 'Options by age'];
                    $blocks[] = $block;
                    break;
                }
            }
        }
        if ($slug === 'presbyopia-treatment') {
            foreach ($copies['lasik-eye-surgery']['blocks'] as $block) {
                if (str_starts_with($block['text'] ?? '', '6. Will I need glasses again later?')) {
                    $blocks[] = ['type' => 'heading', 'level' => 2, 'text' => 'FAQs'];
                    $blocks[] = $block;
                    break;
                }
            }
        }
        $related = match ($slug) {
            'prk-trans-prk' => [['Thin Cornea Guide', 'conditions/thin-cornea'], ['LASIK vs PRK', 'lasik-vs-prk'], ['LASIK for Defence and Police', 'lasik-for-defence-police-pilots'], ['LASIK Cost Guide', 'lasik-surgery-cost-mumbai']],
            'refractive-lens-exchange' => [['Presbyopia Treatment', 'presbyopia-treatment'], ['Dr. Rohit Modi', 'dr-rohit-modi'], ['LASIK Cost Guide', 'lasik-surgery-cost-mumbai']],
            default => [['Refractive Lens Exchange', 'refractive-lens-exchange'], ['LASIK Eligibility Check', 'am-i-eligible-for-lasik']],
        };
        return [
            'slug' => $slug,
            'h1' => $metadata['h1'],
            'hero_intro' => $metadata['description'],
            'blocks' => $blocks,
            'source_excerpt_only' => true,
            'requires_confirmation' => true,
            'related_links' => array_map(static fn($link) => ['label' => $link[0], 'slug' => $link[1]], $related),
        ];
    }
}
