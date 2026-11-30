<?php
declare(strict_types=1);

final class PageController
{
    private static ?array $uploadPackLinks = null;

    public function show(string $slug, ?string $canonicalSlug = null): void
    {
        if ($slug === 'lasik-faqs') {
            $page = ['title' => 'LASIK FAQs in Mumbai | Common Questions', 'meta' => 'Clear answers to common questions about LASIK suitability, tests, costs, procedure, recovery and risks at Sentra Clinic & Hospital, Malad East, Mumbai.', 'h1' => 'Frequently Asked Questions About LASIK', 'eyebrow' => 'PATIENT QUESTIONS', 'intro' => 'Clear, cautious answers to common questions. These are general educational answers; your ophthalmologist’s personal advice takes priority.'];
        } else {
            $page = Page::content($slug);
        }
        if (!$page) { $this->notFound(); return; }
        $canonicalSlug ??= Seo::canonicalPageSlug($slug);
        $blueprint = SeoBlueprint::page($canonicalSlug);
        if ($blueprint) {
            $page['title'] = $blueprint['title'];
            $page['meta'] = $blueprint['description'];
            $page['h1'] = $blueprint['h1'];
            $page['lang'] = $blueprint['lang'];
            $page['exact_blueprint'] = true;
        }
        if (!empty($blueprint['document_copy'])) {
            $page['document_copy'] = $blueprint['document_copy'];
            $page['intro'] = $blueprint['document_copy']['hero_intro'] ?? ($page['intro'] ?? '');
        }
        if (empty($page['document_copy']) && in_array($canonicalSlug, PatientGuideDocument::SLUGS, true)) {
            // Three legacy dropdown URLs have no workbook SEO row. Keep their
            // existing metadata; replace only unsourced body copy with supplied excerpts.
            $copies = json_decode(file_get_contents(APP_PATH . '/data/client-final-copy.json'), true, 512, JSON_THROW_ON_ERROR)['pages'];
            $page['document_copy'] = PatientGuideDocument::restore($canonicalSlug, null, $copies, [
                'h1' => $page['h1'], 'description' => $page['meta'],
            ]);
            $page['intro'] = $page['document_copy']['hero_intro'];
        }
        $visitGuides = json_decode(file_get_contents(APP_PATH . '/data/patient-visit-guides.json'), true, 512, JSON_THROW_ON_ERROR);
        $visitGuide = $visitGuides[$canonicalSlug] ?? [];
        if (isset($visitGuide['title'])) $page['title'] = $visitGuide['title'];
        if (isset($visitGuide['h1'])) $page['h1'] = $visitGuide['h1'];
        $faqs = $slug === 'editorial-policy' ? [] : ($slug === 'lasik-faqs' ? Setting::faqs() : Setting::faqs($slug));
        $schema = [Seo::webPage($page, $canonicalSlug)];
        if ($canonicalSlug === 'am-i-eligible-for-lasik' && !empty($page['document_copy']['quiz_questions'])) {
            $schema[] = [
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => $page['h1'],
                'description' => $page['intro'],
                'url' => Seo::canonical($canonicalSlug),
                'applicationCategory' => 'HealthApplication',
                'operatingSystem' => 'Any',
                'isAccessibleForFree' => true,
            ];
        }
        $physicians = [
            'dr-shraddha-sureka-modi' => [
                'Dr. Shraddha Sureka',
                'Cornea & Refractive Surgery Specialist',
                'dr-shraddha-sureka.webp',
            ],
            'dr-rohit-modi' => [
                'Dr. Rohit Modi',
                'Ophthalmologist · Retina & Comprehensive Eye Care',
                'dr-rohit-modi.webp',
            ],
        ];
        if (isset($physicians[$canonicalSlug])) {
            $schema[] = Seo::physicianSchema($canonicalSlug, ...$physicians[$canonicalSlug]);
        }
        $medicalProcedures = [
            'lasik-eye-surgery' => ['LASIK eye surgery', 'General information about laser vision correction. Individual suitability requires an ophthalmic evaluation.'],
            'femto-lasik' => ['Femto LASIK', 'Laser vision-correction procedure information. Individual suitability requires an ophthalmic evaluation.'],
            'contoura-vision' => ['Contoura Vision', 'Topography-guided laser vision-correction procedure information. Individual suitability requires an ophthalmic evaluation.'],
            'smile-eye-surgery' => ['SMILE eye surgery', 'Small-incision lenticule-extraction procedure information. Individual suitability requires an ophthalmic evaluation.'],
            'prk-trans-prk' => ['PRK and Trans-PRK', 'Surface laser vision-correction procedure information. Individual suitability requires an ophthalmic evaluation.'],
            'icl-surgery' => ['ICL surgery', 'Implantable collamer lens procedure information. Individual suitability requires an ophthalmic evaluation.'],
            'refractive-lens-exchange' => ['Refractive lens exchange', 'Lens-based refractive procedure information. Individual suitability requires an ophthalmic evaluation.'],
            'keratoconus-c3r-treatment' => ['Corneal cross-linking for keratoconus', 'Corneal cross-linking procedure information. Diagnosis and treatment planning require an ophthalmic evaluation.'],
            'lasik-surgery-cost-mumbai' => ['LASIK refractive surgery', 'Sentra’s published LASIK, Contoura Vision and ICL prices, with per-eye and both-eye amounts.'],
            'femto-lasik-cost-mumbai' => ['Femto LASIK', 'General information about Femto LASIK costs. Sentra’s published price list does not show a Femto-LASIK tariff.'],
            'contoura-vision-cost-mumbai' => ['Contoura Vision', 'Sentra lists Contoura Vision at ₹35,000 per eye and ₹70,000 for both eyes.'],
            'smile-eye-surgery-cost-mumbai' => ['SMILE eye surgery', 'General information about SMILE costs. Sentra’s published price list does not show a SMILE tariff.'],
            'icl-surgery-cost-mumbai' => ['ICL surgery', 'Sentra lists ICL at up to ₹1,00,000 per eye and up to ₹2,00,000 for both eyes.'],
        ];
        if (isset($medicalProcedures[$canonicalSlug])) {
            $schema[] = Seo::medicalProcedureSchema($canonicalSlug, ...$medicalProcedures[$canonicalSlug]);
        }
        if ($canonicalSlug === 'lasik-types') {
            $schema[] = Seo::procedureItemList([
                ['name' => 'Femto LASIK', 'url' => 'femto-lasik'],
                ['name' => 'Contoura Vision', 'url' => 'contoura-vision'],
                ['name' => 'SMILE eye surgery', 'url' => 'smile-eye-surgery'],
                ['name' => 'PRK and Trans-PRK', 'url' => 'prk-trans-prk'],
                ['name' => 'ICL surgery', 'url' => 'icl-surgery'],
                ['name' => 'Refractive lens exchange', 'url' => 'refractive-lens-exchange'],
            ], $canonicalSlug);
        }
        $visibleFaqs = $canonicalSlug === 'faq' ? $faqs : array_slice($faqs, 0, 3);
        $reviewedFaqs = array_values(array_filter($visibleFaqs, fn($faq) => !empty($faq['reviewed_by']) && !empty($faq['reviewed_at'])));
        $faqSchema = Seo::faqSchema($canonicalSlug === 'faq' ? $visibleFaqs : $reviewedFaqs, $canonicalSlug);
        if (!empty($page['document_copy']['blocks'])) {
            // Describe only the answers actually displayed by the document,
            // without claiming a clinician review or including pending EMI terms.
            $documentFaqs = [];
            $inDocumentFaqs = false;
            foreach ($page['document_copy']['blocks'] as $block) {
                if (($block['type'] ?? '') === 'heading' && (int)($block['level'] ?? 2) === 2) {
                    $inDocumentFaqs = (bool)preg_match('/faq/i', $block['text']);
                } elseif ($inDocumentFaqs && ($block['type'] ?? '') === 'paragraph'
                    && preg_match('/^\s*\d+[.)]\s+(.*?\?)\s+(.+)$/us', $block['text'] ?? '', $match)) {
                    $documentFaqs[] = ['question' => $match[1], 'answer' => $match[2]];
                }
            }
            if ($documentFaqs !== []) {
                $faqSchema = Seo::faqSchema($documentFaqs, $canonicalSlug);
            }
        }
        if (!empty($visitGuide['faqs'])) {
            $guideSchema = Seo::faqSchema($visitGuide['faqs'], $canonicalSlug);
            if ($faqSchema) $guideSchema['mainEntity'] = array_merge($guideSchema['mainEntity'], $faqSchema['mainEntity']);
            $faqSchema = $guideSchema;
        }
        if ($faqSchema) $schema[] = $faqSchema;
        if ($canonicalSlug === 'about') {
            $schema[] = [
                '@context' => 'https://schema.org',
                '@type' => 'AboutPage',
                '@id' => Seo::canonical($canonicalSlug) . '#about',
                'url' => Seo::canonical($canonicalSlug),
                'name' => $page['title'],
                'description' => $page['meta'],
                'about' => ['@id' => config('base_url') . '#clinic'],
                'mainEntity' => ['@id' => config('base_url') . '#clinic'],
            ];
        }
        if ($canonicalSlug === 'patient-stories') {
            $schema[] = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                '@id' => Seo::canonical($canonicalSlug) . '#collection',
                'url' => Seo::canonical($canonicalSlug),
                'name' => $page['title'],
                'description' => $page['meta'],
                'isPartOf' => ['@id' => config('base_url') . '#website'],
            ];
        }
        $view = match ($slug) {
            'lasik-surgery-cost-mumbai' => 'pages/cost',
            'lasik-cost-calculator' => 'pages/cost-calculator',
            'our-doctors' => 'pages/doctors',
            'lasik-faqs' => 'pages/faqs',
            'photo-gallery' => 'pages/gallery',
            'patient-experiences' => 'pages/patient-experiences',
            'editorial-policy' => 'pages/editorial-policy',
            default => 'pages/clinical-page'
        };
        $relatedLinks = $this->uploadPackRelatedLinks($canonicalSlug);
        if (!empty($page['document_copy']) && in_array($view, ['pages/clinical-page', 'pages/cost'], true)) {
            $page['document_copy']['related_links'] = $this->mergeRelatedLinks(
                $page['document_copy']['related_links'] ?? [],
                $relatedLinks,
                $canonicalSlug
            );
            $relatedLinks = [];
        }
        $meta = [
            'title' => $page['title'],
            'description' => $page['meta'],
            'keywords' => $blueprint['keywords'] ?? '',
            'exact_blueprint' => $blueprint !== null,
            'hreflang' => $blueprint['hreflang'] ?? [],
            'canonical' => Seo::canonical($canonicalSlug),
            'lang' => $page['lang'] ?? 'en-IN',
            'schema' => $schema,
            'breadcrumbs' => [['name' => 'Home', 'url' => config('base_url') . '/'], ['name' => $page['h1'], 'url' => Seo::canonical($canonicalSlug)]],
        ];
        $calculator = $slug === 'lasik-cost-calculator' ? $this->calculatorInputs() : [];
        page_view($view, ['meta' => $meta, 'page' => $page, 'visitGuide' => $visitGuide, 'slug' => $slug, 'canonicalSlug' => $canonicalSlug, 'relatedLinks' => $relatedLinks, 'prices' => Setting::prices(), 'doctors' => Doctor::all(), 'faqs' => $faqs, 'testimonials' => Setting::testimonials(), 'calculator' => $calculator]);
    }

    private function uploadPackRelatedLinks(string $slug): array
    {
        if (self::$uploadPackLinks === null) {
            self::$uploadPackLinks = require APP_PATH . '/data/upload-pack-related-links.php';
        }
        $result = [];
        foreach (self::$uploadPackLinks[$slug] ?? [] as $link) {
            if (!is_array($link) || count($link) < 2) continue;
            $target = Seo::canonicalPageSlug(trim((string)$link[0], '/'));
            if ($target === '' || $target === $slug) continue;
            $result[] = ['slug' => $target, 'label' => trim((string)$link[1])];
        }
        return $result;
    }

    private function mergeRelatedLinks(array $existing, array $additional, string $currentSlug): array
    {
        $merged = [];
        foreach (array_merge($existing, $additional) as $link) {
            if (!is_array($link)) continue;
            $target = Seo::canonicalPageSlug(trim((string)($link['slug'] ?? ''), '/'));
            $label = trim((string)($link['label'] ?? ''));
            if ($target === '' || $target === $currentSlug || $label === '' || isset($merged[$target])) continue;
            $merged[$target] = ['slug' => $target, 'label' => $label];
        }
        return array_values($merged);
    }

    private function calculatorInputs(): array
    {
        $read = static function (string $key, float $maximum): ?float {
            $value = $_GET[$key] ?? null;
            if (!is_string($value) || $value === '' || !is_numeric($value)) return null;
            $number = (float)$value;
            return is_finite($number) && $number >= 0 && $number <= $maximum ? $number : null;
        };
        $annual = $read('annual_spend', 10000000);
        $quote = $read('quoted_amount', 100000000);
        $yearsRaw = $_GET['years'] ?? '10';
        $years = is_string($yearsRaw) && ctype_digit($yearsRaw) ? min(30, max(1, (int)$yearsRaw)) : 10;
        return [
            'annual_spend' => $annual,
            'quoted_amount' => $quote,
            'years' => $years,
            'submitted' => array_key_exists('annual_spend', $_GET) || array_key_exists('quoted_amount', $_GET),
            'valid' => $annual !== null && $quote !== null && $annual > 0,
            'break_even' => $annual !== null && $quote !== null && $annual > 0 ? $quote / $annual : null,
        ];
    }
    public function booking(string $canonicalSlug = 'book-appointment'): void
    {
        $blueprint = SeoBlueprint::page($canonicalSlug);
        $meta = $this->blueprintMeta(
            $canonicalSlug,
            'Request an Eye Evaluation | Sentra Eye Hospital',
            'Request an eye evaluation at Sentra Clinic & Hospital, Malad East. The team will contact you with available consultation times.'
        );
        $meta['schema'] = [Seo::webPage(['title' => $meta['title'], 'description' => $meta['description'], 'exact_blueprint' => $blueprint !== null], $canonicalSlug)];
        page_view('pages/booking', ['meta' => $meta, 'pageHeading' => $blueprint['h1'] ?? 'Book a LASIK Suitability Evaluation', 'canonicalSlug' => $canonicalSlug, 'relatedLinks' => $this->uploadPackRelatedLinks($canonicalSlug), 'form' => $_SESSION['_form_old'] ?? [], 'errors' => $_SESSION['_form_errors'] ?? []]);
        unset($_SESSION['_form_old'], $_SESSION['_form_errors']);
    }
    public function contact(string $canonicalSlug = 'contact'): void
    {
        $blueprint = SeoBlueprint::page($canonicalSlug);
        $meta = $this->blueprintMeta(
            $canonicalSlug,
            'Contact Sentra Eye Hospital in Malad East | Phone & OPD',
            'Call Sentra Clinic & Hospital at +91 93729 47075 or view doctor-wise OPD timings. Contact the clinic to ask about a visit; an enquiry is not a booked appointment.'
        );
        $meta['schema'] = [Seo::webPage(['title' => $meta['title'], 'description' => $meta['description'], 'exact_blueprint' => $blueprint !== null], $canonicalSlug)];
        page_view('pages/contact', ['meta' => $meta, 'pageHeading' => $blueprint['h1'] ?? 'Contact Sentra Eye Hospital', 'canonicalSlug' => $canonicalSlug, 'relatedLinks' => $this->uploadPackRelatedLinks($canonicalSlug), 'form' => $_SESSION['_form_old'] ?? [], 'errors' => $_SESSION['_form_errors'] ?? []]);
        unset($_SESSION['_form_old'], $_SESSION['_form_errors']);
    }
    public function thankYou(): void
    {
        if (empty($_SESSION['_submitted'])) { redirect('/book-lasik-evaluation'); }
        unset($_SESSION['_submitted']);
        $blueprint = SeoBlueprint::page('thank-you');
        $meta = $this->blueprintMeta('thank-you', 'Enquiry Received | Sentra LASIK', 'Your enquiry has been received.');
        $meta['noindex'] = true;
        page_view('pages/thank-you', ['meta' => $meta, 'pageHeading' => $blueprint['h1'] ?? 'Thank You for Contacting Sentra']);
    }
    public function privacy(): void { $this->policy('privacy'); }
    public function terms(): void { $this->policy('terms'); }
    public function medicalDisclaimer(): void { $this->policy('medical-disclaimer'); }
    private function policy(string $type): void
    {
        $privacy = $type === 'privacy';
        $medicalDisclaimer = $type === 'medical-disclaimer';
        $path = $privacy ? 'privacy-policy' : ($medicalDisclaimer ? 'medical-disclaimer' : 'terms');
        $title = $privacy ? 'Privacy Policy | LASIK Surgery Mumbai' : ($medicalDisclaimer ? 'Medical Disclaimer for LASIK Surgery Mumbai' : 'Terms of Use | LASIK Surgery Mumbai');
        $description = $privacy
            ? 'Learn what enquiry data this site collects, how it is used, how to request access or correction, and which personal or medical details not to submit online.'
            : ($medicalDisclaimer
                ? 'Read the medical disclaimer for this LASIK education website, including limits on online guidance, individual suitability, treatment outcomes and urgent symptoms.'
                : 'Read the terms for using this LASIK information website, including content limits, appointment requests, external links and responsible site use.');
        $blueprint = SeoBlueprint::page($path);
        page_view('pages/policy', ['meta' => $this->blueprintMeta($path, $title, $description), 'pageHeading' => $blueprint['h1'] ?? $title, 'type' => $type]);
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=UTF-8');
        $paths = $this->publishedPagePaths();
        $modified = [];
        if (Database::connection()) {
            foreach (Database::all("SELECT slug, updated_at FROM pages WHERE status = 'published'") as $row) {
                $modified[Seo::canonicalPageSlug($row['slug'])] = date('Y-m-d', strtotime($row['updated_at']));
            }
        }
        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\">\n";
        foreach ($paths as $path) {
            $contentSlug = array_search($path, Seo::canonicalPagePaths(), true) ?: $path;
            $page = Page::content($contentSlug);
            $image = !empty($page['image']) ? config('base_url') . asset('images/' . $page['image']) : '';
            echo '  <url><loc>' . e(Seo::canonical($path)) . '</loc>' . (isset($modified[$path]) ? '<lastmod>' . $modified[$path] . '</lastmod>' : '');
            if ($image !== '') echo '<image:image><image:loc>' . e($image) . '</image:loc></image:image>';
            echo "</url>\n";
        }
        foreach (Article::indexablePublished() as $article) {
            echo '  <url><loc>' . e(Seo::canonical('blog/' . $article['slug'])) . '</loc>' . (!empty($article['published_at']) ? '<lastmod>' . date('Y-m-d', strtotime($article['published_at'])) . '</lastmod>' : '');
            if (!empty($article['cover_filename'])) echo '<image:image><image:loc>' . e(config('base_url') . '/uploads/' . rawurlencode($article['cover_filename'])) . '</image:loc></image:image>';
            echo "</url>\n";
        }
        echo '</urlset>';
    }

    public function sitemapIndex(): void
    {
        header('Content-Type: application/xml; charset=UTF-8');
        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>' . e(Seo::canonical('sitemap.xml')) . '</loc></sitemap></sitemapindex>';
    }

    public function htmlSitemap(): void
    {
        $paths = $this->publishedPagePaths();
        $clientCopy = json_decode(file_get_contents(APP_PATH . '/data/client-final-copy.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach (array_keys($clientCopy['pages'] ?? []) as $slug) {
            $paths[] = Seo::canonicalPageSlug((string)$slug);
        }
        $paths = array_values(array_unique($paths));
        $pages = [];
        foreach ($paths as $path) {
            $legacySlug = array_search($path, Seo::canonicalPagePaths(), true);
            $page = Page::content($legacySlug !== false ? $legacySlug : $path) ?? Page::content($path);
            $blueprint = SeoBlueprint::page($path);
            $label = $blueprint['h1'] ?? $page['h1'] ?? match ($path) {
                '' => 'Home',
                'faq' => 'LASIK FAQs',
                'contact' => 'Contact and directions',
                'book-appointment' => 'Book an appointment',
                'medical-disclaimer' => 'Medical disclaimer',
                'terms' => 'Terms of use',
                'privacy-policy' => 'Privacy policy',
                'blog' => 'LASIK guides and articles',
                'sitemap' => 'HTML sitemap',
                default => ucwords(str_replace('-', ' ', $path)),
            };
            $pages[] = ['path' => $path, 'label' => $label];
        }
        $blueprint = SeoBlueprint::page('sitemap');
        page_view('pages/html-sitemap', [
            'meta' => $this->blueprintMeta('sitemap', 'HTML Sitemap | LASIK Surgery Mumbai', 'Browse LASIK treatment information, clinic pages, patient guides and published articles from Sentra Clinic & Hospital in Malad East, Mumbai.'),
            'pageHeading' => $blueprint['h1'] ?? 'LASIK Surgery Mumbai Site Map',
            'pages' => $pages,
            'articles' => Article::allPublished(),
        ]);
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=UTF-8');
        if (config('app_env') !== 'production') {
            echo "User-agent: *\nDisallow: /\n";
            return;
        }
        echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /thank-you\nDisallow: /actions/\n\n";
        foreach (['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'PerplexityBot', 'ClaudeBot', 'Claude-SearchBot', 'Google-Extended', 'Bingbot', 'Applebot-Extended'] as $agent) {
            echo "User-agent: $agent\nAllow: /\nDisallow: /admin\nDisallow: /thank-you\nDisallow: /actions/\n\n";
        }
        echo 'Sitemap: ' . Seo::canonical('sitemap.xml') . "\n";
    }

    public function llms(): void
    {
        header('Content-Type: text/plain; charset=UTF-8');
        $base = rtrim((string)config('base_url'), '/');
        echo "# LASIK Surgery Mumbai\n\n";
        echo "> Patient education and appointment information for Sentra Eye Hospital, Malad East, Mumbai. Suitability and treatment decisions require an in-person ophthalmologist assessment.\n\n";
        echo "## Key pages\n";
        foreach ([
            'Home' => '',
            'LASIK eye surgery guide' => 'lasik-eye-surgery',
            'Treatment types' => 'lasik-types',
            'LASIK cost in Mumbai' => 'lasik-surgery-cost-mumbai',
            'Eligibility questions' => 'am-i-eligible-for-lasik',
            'Pre-LASIK eye tests' => 'pre-lasik-evaluation',
            'Risks and side effects' => 'lasik-side-effects-risks',
            'Recovery and aftercare' => 'lasik-recovery-aftercare',
            'LASIK FAQs' => 'faq',
            'Published patient guides' => 'blog',
            'Contact and directions' => 'contact',
            'Medical disclaimer' => 'medical-disclaimer',
        ] as $label => $path) {
            echo '- [' . $label . '](' . $base . '/' . ltrim($path, '/') . ")\n";
        }
        echo "\n## Important\n- This website is general education, not a diagnosis or personal treatment recommendation.\n- Do not infer that every listed procedure or technology is available at the clinic; contact the clinic for current service details.\n- Do not use website forms for urgent symptoms.\n";
    }

    private function publishedPagePaths(): array
    {
        $content = require APP_PATH . '/content.php';
        $contentSlugs = array_keys($content['pages']);
        $paths = [];
        if (Database::connection()) {
            $rows = Database::all('SELECT slug, status FROM pages ORDER BY slug');
            $managedSlugs = array_column($rows, 'slug');
            foreach ($rows as $row) {
                if ($row['status'] === 'published') $paths[] = Seo::canonicalPageSlug($row['slug']);
            }
            foreach (array_diff($contentSlugs, $managedSlugs) as $slug) $paths[] = Seo::canonicalPageSlug($slug);
        } else {
            foreach ($contentSlugs as $slug) $paths[] = Seo::canonicalPageSlug($slug);
        }
        $paths = array_merge($paths, [
            '',
            'faq',
            'book-appointment',
            'contact',
            'privacy-policy',
            'terms',
            'medical-disclaimer',
            'sitemap',
            'blog',
        ]);
        $excluded = ['thank-you', '404', 'llms.txt'];
        $paths = array_values(array_unique(array_filter($paths, fn($path) => !in_array($path, $excluded, true))));
        $retiredPaths = array_keys(Seo::retiredPageRedirects());
        $paths = array_values(array_filter($paths, fn($path) => !in_array($path, $retiredPaths, true)));
        return $paths;
    }
    public function notFound(): void
    {
        http_response_code(404);
        $blueprint = SeoBlueprint::page('404');
        $meta = $this->blueprintMeta('404', 'Page Not Found | LASIK Surgery Mumbai', 'The requested page could not be found.');
        $meta['noindex'] = true;
        page_view('pages/not-found', ['meta' => $meta, 'pageHeading' => $blueprint['h1'] ?? 'This Page Is Out of Sight.']);
    }

    private function blueprintMeta(string $path, string $fallbackTitle, string $fallbackDescription): array
    {
        $blueprint = SeoBlueprint::page($path);
        return [
            'title' => $blueprint['title'] ?? $fallbackTitle,
            'description' => $blueprint['description'] ?? $fallbackDescription,
            'keywords' => $blueprint['keywords'] ?? '',
            'exact_blueprint' => $blueprint !== null,
            'hreflang' => $blueprint['hreflang'] ?? [],
            'canonical' => Seo::canonical($path),
        ];
    }
}
