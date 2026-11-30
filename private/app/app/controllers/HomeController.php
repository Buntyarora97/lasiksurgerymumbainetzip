<?php
declare(strict_types=1);

final class HomeController
{
    public function index(): void
    {
        $blueprint = SeoBlueprint::page('/');
        $faqs = $this->visibleHomeFaqs($blueprint['document_copy']['blocks'] ?? []);
        $description = $blueprint['description'] ?? setting('default_seo_description', '');
        $title = $blueprint['title'] ?? setting('default_seo_title', 'LASIK Surgery Mumbai');
        $schema = [
            Seo::webPage(['title' => $title, 'description' => $description, 'exact_blueprint' => $blueprint !== null], '/'),
            Seo::physicianSchema(
                'dr-shraddha-sureka-modi',
                'Dr. Shraddha Sureka',
                'Cornea & Refractive Surgery Specialist',
                'dr-shraddha-sureka.webp'
            ),
        ];
        // The homepage renders its FAQ from the supplied page copy, not the
        // clinic-wide FAQ list. Keep structured data aligned with that visible
        // question-and-answer set.
        $faqSchema = Seo::faqSchema($faqs, '/');
        if ($faqSchema) $schema[] = $faqSchema;
        page_view('pages/home', [
            'meta' => [
                'title' => $title,
                'description' => $description,
                'keywords' => $blueprint['keywords'] ?? '',
                'noindex' => !empty($blueprint['noindex']) || !empty($blueprint['document_copy']['requires_confirmation']),
                'exact_blueprint' => $blueprint !== null,
                'hreflang' => $blueprint['hreflang'] ?? [],
                'canonical' => Seo::canonical('/'), 'og_type' => 'website',
                'og_image_alt' => 'LASIK Surgery Mumbai social banner for Sentra Eye Hospital in Malad East',
                'schema' => $schema
            ],
            'pageBlueprint' => $blueprint,
            'articles' => Article::latest(3), 'faqs' => $faqs, 'doctors' => Doctor::all()
        ]);
    }

    private function visibleHomeFaqs(array $blocks): array
    {
        $inFaqSection = false;
        $faqs = [];
        foreach ($blocks as $block) {
            $type = (string)($block['type'] ?? '');
            $text = trim((string)($block['text'] ?? ''));
            if ($type === 'heading') {
                $inFaqSection = str_contains(mb_strtolower($text, 'UTF-8'), 'faq');
                continue;
            }
            if (!$inFaqSection || $type !== 'paragraph' || !preg_match('/^\d+\.\s*/u', $text)) continue;
            $text = preg_replace('/^\d+\.\s*/u', '', $text, 1) ?? $text;
            $questionEnd = mb_strpos($text, '?', 0, 'UTF-8');
            if ($questionEnd === false) continue;
            $question = trim(mb_substr($text, 0, $questionEnd + 1, 'UTF-8'));
            $answer = trim(mb_substr($text, $questionEnd + 1, null, 'UTF-8'));
            if ($question !== '' && $answer !== '') $faqs[] = ['question' => $question, 'answer' => $answer];
        }
        return $faqs;
    }
}
