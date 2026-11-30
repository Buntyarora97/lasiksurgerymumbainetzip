<?php
declare(strict_types=1);

final class PatientGuideDocument
{
    public const SLUGS = [
        'am-i-eligible-for-lasik', 'pre-lasik-evaluation', 'lasik-surgery-procedure',
        'lasik-recovery-aftercare', 'lasik-side-effects-risks', 'after-lasik-symptoms',
        'lasik-age-and-eye-power-limit', 'lasik-vs-contoura-vs-icl', 'lasik-vs-smile',
        'lasik-vs-icl', 'lasik-vs-prk', 'contoura-vs-smile',
        'lasik-vs-glasses-vs-contact-lenses', 'femto-lasik-vs-contoura-vision',
        'conditions/myopia', 'conditions/hyperopia', 'conditions/astigmatism',
        'conditions/high-myopia', 'conditions/thin-cornea', 'dry-eye-treatment',
        'lasik-surgery-malad', 'lasik-for-outstation-patients',
    ];

    public static function restore(string $slug, ?array $copy, array $copies, array $metadata): ?array
    {
        if (!in_array($slug, self::SLUGS, true)) return $copy;
        $data = json_decode(file_get_contents(APP_PATH . '/data/patient-guide-document-tables.json'), true, 512, JSON_THROW_ON_ERROR);
        if ($copy === null) return self::excerptPage($slug, $copies, $metadata);
        $heroSection = [
            'pre-lasik-evaluation' => 'Why the evaluation matters more than the laser',
            'lasik-recovery-aftercare' => 'First 4 hours',
            'lasik-side-effects-risks' => 'Common temporary effects',
            'lasik-vs-smile' => 'Quick verdict by patient type',
            'contoura-vs-smile' => 'Quick verdict',
            'lasik-surgery-malad' => 'How to reach us',
        ][$slug] ?? null;
        $originalIntro = $copy['hero_intro'] ?? '';
        $blocks = [];
        $skip = false;
        foreach ($copy['blocks'] as $block) {
            if (($block['type'] ?? '') === 'heading' && ($block['level'] ?? 2) === 2) {
                // The document explicitly requires the treating doctor's approval
                // before publishing a sample drop schedule. Never present a dose plan.
                $skip = $block['text'] === 'Eye drops schedule (sample)';
            }
            if ($skip) continue;
            $blocks[] = $block;
            if (($block['type'] ?? '') !== 'heading' || ($block['level'] ?? 2) !== 2) continue;
            $heading = $block['text'];
            if ($heading === $heroSection && $originalIntro !== '') {
                $style = in_array($slug, ['lasik-vs-smile', 'contoura-vs-smile'], true) ? 'Compact' : 'FirstParagraph';
                $blocks[] = ['type' => 'paragraph', 'style' => $style, 'text' => $originalIntro];
            }
            if (isset($data['tables'][$slug][$heading])) {
                $blocks[] = ['type' => 'table', 'rows' => $data['tables'][$slug][$heading]];
            }
            foreach ($data['section_paragraphs'][$slug][$heading] ?? [] as $text) {
                $blocks[] = ['type' => 'paragraph', 'style' => 'BodyText', 'text' => $text];
            }
        }
        $copy['blocks'] = $blocks;
        if ($slug !== 'am-i-eligible-for-lasik') {
            $intro = $data['section_paragraphs'][$slug]['Our Malad East clinic'][0]
                ?? $data['section_paragraphs'][$slug]['Is LASIK safe?'][0]
                ?? $originalIntro;
            if (in_array($slug, ['lasik-vs-smile', 'contoura-vs-smile', 'lasik-recovery-aftercare'], true)) {
                $intro = $metadata['description'];
            }
            $copy['hero_intro'] = preg_split('/(?<=\.)\s+/u', $intro, 2)[0] ?? $intro;
        }
        return $copy;
    }

    private static function section(array $copy, string $heading): array
    {
        $found = false;
        $blocks = [];
        foreach ($copy['blocks'] as $block) {
            if (($block['type'] ?? '') === 'heading' && ($block['level'] ?? 2) === 2) {
                if ($found) break;
                $found = $block['text'] === $heading;
            }
            if ($found) $blocks[] = $block;
        }
        return $blocks;
    }

    private static function excerptPage(string $slug, array $copies, array $metadata): array
    {
        $sections = match ($slug) {
            'lasik-surgery-procedure' => [['lasik-eye-surgery', 'Step-by-step: what happens on surgery day'], ['lasik-recovery-aftercare', 'First 4 hours']],
            'after-lasik-symptoms' => [['lasik-side-effects-risks', 'Common temporary effects'], ['lasik-side-effects-risks', 'What to do if something feels wrong after LASIK'], ['lasik-recovery-aftercare', 'Warning signs — contact your surgeon immediately if you notice']],
            'lasik-age-and-eye-power-limit' => [['specs-removal-surgery', 'Options by age'], ['specs-removal-surgery', 'Options by power'], ['am-i-eligible-for-lasik', 'What disqualifies people from LASIK']],
            'lasik-vs-contoura-vs-icl' => [['lasik-types', 'Standard LASIK (Blade-based)'], ['lasik-types', 'Contoura Vision (Topography-guided)'], ['lasik-types', 'ICL (when laser surgery is not possible)']],
            'lasik-vs-icl' => [['icl-surgery', 'LASIK vs ICL'], ['icl-surgery', 'Who needs ICL instead of LASIK'], ['icl-surgery', 'Is ICL reversible?']],
            'lasik-vs-prk' => [['lasik-types', 'PRK / Trans-PRK'], ['lasik-types', 'Femto LASIK (Bladeless)']],
            'lasik-vs-glasses-vs-contact-lenses' => [['', 'LASIK vs glasses vs contact lenses'], ['lasik-surgery-cost-mumbai', 'LASIK vs 10 years of glasses and contact lenses: the real math']],
            'femto-lasik-vs-contoura-vision' => [['femto-lasik', 'What is Femto LASIK?'], ['contoura-vision', 'What is Contoura Vision?'], ['contoura-vision', 'Contoura vs standard LASIK']],
            'conditions/myopia', 'conditions/hyperopia', 'conditions/astigmatism' => [['lasik-eye-surgery', 'How LASIK corrects myopia, hyperopia and astigmatism'], ['specs-removal-surgery', 'Options by power']],
            'conditions/high-myopia' => [['icl-surgery', 'Who needs ICL instead of LASIK'], ['dr-rohit-modi', 'Why high-power eyes need a retina check before LASIK']],
            'conditions/thin-cornea' => [['lasik-types', 'PRK / Trans-PRK'], ['icl-surgery', 'Who needs ICL instead of LASIK'], ['pre-lasik-evaluation', 'What results mean']],
            'dry-eye-treatment' => [['pre-lasik-evaluation', 'What results mean'], ['lasik-vs-smile', 'Dry eye'], ['lasik-side-effects-risks', 'Who is at higher risk']],
            'lasik-for-outstation-patients' => [['pre-lasik-evaluation', 'How long it takes and how to prepare'], ['lasik-recovery-aftercare', 'Day 1 check-up'], ['lasik-recovery-aftercare', 'Gym, swimming, makeup, travel']],
            default => [],
        };
        $restored = $copies;
        foreach (['lasik-types', 'femto-lasik', 'contoura-vision', 'icl-surgery'] as $sourceSlug) {
            $restored[$sourceSlug] = TreatmentDocument::restore($sourceSlug, $copies[$sourceSlug], $copies, []);
        }
        foreach (['pre-lasik-evaluation', 'lasik-recovery-aftercare', 'lasik-side-effects-risks'] as $sourceSlug) {
            $restored[$sourceSlug] = self::restore($sourceSlug, $copies[$sourceSlug], $copies, ['description' => $copies[$sourceSlug]['hero_intro']]);
        }
        $blocks = [];
        foreach ($sections as [$sourceSlug, $heading]) {
            array_push($blocks, ...self::section($restored[$sourceSlug], $heading));
        }
        $related = [
            ['label' => 'LASIK Eye Surgery Guide', 'slug' => 'lasik-eye-surgery'],
            ['label' => 'Types of LASIK', 'slug' => 'lasik-types'],
            ['label' => 'Pre-LASIK Evaluation', 'slug' => 'pre-lasik-evaluation'],
            ['label' => 'LASIK Cost Guide', 'slug' => 'lasik-surgery-cost-mumbai'],
        ];
        if ($slug === 'conditions/high-myopia') $related[] = ['label' => 'Dr. Rohit Modi', 'slug' => 'dr-rohit-modi'];
        return [
            'slug' => $slug, 'h1' => $metadata['h1'], 'hero_intro' => $metadata['description'],
            'blocks' => $blocks, 'source_excerpt_only' => true, 'requires_confirmation' => true,
            'related_links' => $related,
        ];
    }
}
