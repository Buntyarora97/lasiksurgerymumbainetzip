<?php
declare(strict_types=1);

final class Seo
{
    /**
     * Keep the blueprint's preferred URLs canonical while older published
     * content slugs continue to resolve through permanent redirects.
     */
    public static function canonicalPagePaths(): array
    {
        return [
            'lasik-surgery-mumbai' => 'lasik-eye-surgery',
            'blade-free-lasik-mumbai' => 'femto-lasik',
            'contoura-vision-mumbai' => 'contoura-vision',
            'smile-eye-surgery-mumbai' => 'smile-eye-surgery',
            'prk-eye-surgery-mumbai' => 'prk-trans-prk',
            'icl-surgery-mumbai' => 'icl-surgery',
            'pre-lasik-eye-tests' => 'pre-lasik-evaluation',
            'lasik-recovery-and-aftercare' => 'lasik-recovery-aftercare',
            'lasik-risks-and-side-effects' => 'lasik-side-effects-risks',
            'dr-shraddha-sureka' => 'dr-shraddha-sureka-modi',
            'about-sentra-lasik' => 'about',
            'our-technology' => 'technology',
            'patient-experiences' => 'patient-stories',
            'lasik-in-malad-east' => 'lasik-surgery-malad',
            'lasik-for-goregaon-patients' => 'lasik-surgery-goregaon',
            'lasik-for-kandivali-patients' => 'lasik-surgery-kandivali',
            'lasik-for-borivali-patients' => 'lasik-surgery-borivali',
            'lasik-insurance-and-payment-mumbai' => 'lasik-emi-insurance',
        ];
    }

    public static function canonicalPageSlug(string $slug): string
    {
        return self::canonicalPagePaths()[$slug] ?? $slug;
    }

    public static function retiredPageRedirects(): array
    {
        return [
            'lasik-surgery-dahisar' => 'lasik-surgery-borivali',
            'lasik-surgery-mira-road-bhayandar' => 'lasik-surgery-mira-road-vasai-virar',
            'lasik-surgery-vasai-virar' => 'lasik-surgery-mira-road-vasai-virar',
        ];
    }

    public static function preferredRedirect(string $path): ?string
    {
        $slug = trim($path, '/');
        $retired = self::retiredPageRedirects();
        if (isset($retired[$slug])) return '/' . $retired[$slug] . '/';
        $pagePath = self::canonicalPagePaths()[$slug] ?? null;
        if ($pagePath !== null) return '/' . $pagePath . '/';

        $aliases = [
            'lasik-faqs' => 'faq',
            'contact-us' => 'contact',
            'book-lasik-evaluation' => 'book-appointment',
            'terms-and-disclaimer' => 'medical-disclaimer',
        ];
        return isset($aliases[$slug]) ? '/' . $aliases[$slug] . '/' : null;
    }

    public static function isPreferredPath(string $path): bool
    {
        $slug = trim($path, '/');
        $preferred = array_merge(array_values(self::canonicalPagePaths()), [
            'faq', 'contact', 'book-appointment', 'terms', 'medical-disclaimer',
            'privacy-policy', 'blog', 'sitemap', 'sitemap.xml', 'sitemap_index.xml',
            'llms.txt', 'robots.txt', 'thank-you', '404', 'lasik-vs-smile',
        ]);
        return in_array($slug, $preferred, true);
    }

    public static function title(string $title): string
    {
        $length = mb_strlen($title, 'UTF-8');
        if ($length < 50) {
            $lower = mb_strtolower($title, 'UTF-8');
            if (str_contains($lower, 'privacy') || str_contains($lower, 'terms') || str_contains($lower, 'sitemap')) {
                $suffixes = [' | Website Info', ' | Site Information', ' | Care'];
            } elseif (str_contains($lower, 'borivali') || str_contains($lower, 'goregaon') || str_contains($lower, 'kandivali')) {
                $suffixes = [' | Mumbai Guide', ' | Sentra Clinic', ' | Care'];
            } elseif (str_contains($lower, 'blog') || str_contains($lower, 'guide') || str_contains($lower, 'eligibility')) {
                $suffixes = [' | Sentra LASIK Guide', ' | LASIK Patient Guide', ' | Patient Guide', ' | Care'];
            } else {
                $suffixes = [' | Sentra LASIK Guide', ' | LASIK Patient Guide', ' | Sentra Clinic', ' | Mumbai Guide', ' | Patient Guide', ' | Care'];
            }
            foreach ($suffixes as $suffix) {
                $candidateLength = mb_strlen($title . $suffix, 'UTF-8');
                if ($candidateLength >= 50 && $candidateLength <= 60) {
                    $title .= $suffix;
                    break;
                }
            }
        }
        return $title;
    }

    public static function description(string $description): string
    {
        $description = trim(preg_replace('/\s+/u', ' ', strip_tags($description)) ?? '');
        $length = mb_strlen($description, 'UTF-8');
        if ($length > 158) {
            $description = mb_substr($description, 0, 158, 'UTF-8');
            $space = mb_strrpos($description, ' ', 0, 'UTF-8');
            if ($space !== false && $space >= 140) $description = mb_substr($description, 0, $space, 'UTF-8');
        } elseif ($length < 140) {
            foreach ([' Learn more.', ' Read more.', ' See the guide.', ' Ask the clinic.'] as $suffix) {
                $candidateLength = mb_strlen($description . $suffix, 'UTF-8');
                if ($candidateLength >= 140 && $candidateLength <= 158) {
                    $description .= $suffix;
                    break;
                }
            }
        }
        return $description;
    }
    public static function canonical(string $path): string
    {
        $parts = parse_url($path);
        $route = is_array($parts) ? (string)($parts['path'] ?? '/') : $path;
        if ($route === '' || $route === '/') {
            $route = '/';
        } else {
            $route = '/' . trim($route, '/');
            if ($route !== '/404' && !preg_match('/\.[a-z0-9]{1,8}$/i', $route)) $route .= '/';
        }
        $query = is_array($parts) && !empty($parts['query']) ? '?' . $parts['query'] : '';
        return rtrim((string)config('base_url'), '/') . $route . $query;
    }
    public static function json(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '{}';
    }
    public static function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => config('base_url') . '#website',
            'name' => 'LASIK Surgery Mumbai',
            'url' => config('base_url'),
            'inLanguage' => 'en-IN',
            'publisher' => ['@id' => config('base_url') . '#organization'],
        ];
    }
    public static function entityGraph(): array
    {
        $parent = setting('parent_website', 'https://sentraclinic.com/');
        $clinic = self::clinic();
        $website = self::website();
        unset($clinic['@context'], $website['@context']);
        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => config('base_url') . '#organization',
                    'name' => setting('clinic_name', 'Sentra Eye Hospital'),
                    'url' => $parent,
                    'logo' => config('base_url') . asset('images/sentra-logo.png'),
                    'sameAs' => [$parent],
                ],
                $clinic,
                $website,
            ],
        ];
    }
    public static function webPage(array $page, string $path): array
    {
        $url = self::canonical($path);
        $name = (string)($page['title'] ?? $page['h1'] ?? 'LASIK Surgery Mumbai');
        $description = (string)($page['description'] ?? $page['meta'] ?? '');
        if (empty($page['exact_blueprint'])) {
            $name = self::title($name);
            $description = self::description($description);
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'MedicalWebPage',
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => $name,
            'description' => $description,
            'inLanguage' => $page['lang'] ?? 'en-IN',
            'isPartOf' => ['@id' => config('base_url') . '#website'],
            'about' => ['@id' => config('base_url') . '#clinic'],
            'primaryImageOfPage' => [
                '@type' => 'ImageObject',
                'url' => config('base_url') . asset('images/lasik-mumbai-social-banner.jpg'),
                'width' => 1200,
                'height' => 630,
            ],
        ];
    }
    public static function faqSchema(array $faqs, string $path = ''): ?array
    {
        $entities = [];
        foreach ($faqs as $faq) {
            $question = trim((string)($faq['question'] ?? ''));
            $answer = trim((string)($faq['answer'] ?? ''));
            if ($question === '' || $answer === '') continue;
            $entities[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
            ];
        }
        if ($entities === []) return null;
        $schema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities];
        if ($path !== '') $schema['@id'] = self::canonical($path) . '#faq';
        return $schema;
    }
    public static function physicianSchema(string $slug, string $name, string $jobTitle, string $image): array
    {
        $url = self::canonical($slug);
        return [
            '@context' => 'https://schema.org',
            '@type' => ['Physician', 'Person'],
            '@id' => $url . '#physician',
            'name' => $name,
            'url' => $url,
            'image' => config('base_url') . asset('images/' . ltrim($image, '/')),
            'jobTitle' => $jobTitle,
            'medicalSpecialty' => 'Ophthalmology',
            'worksFor' => ['@id' => config('base_url') . '#clinic'],
        ];
    }
    public static function medicalProcedureSchema(string $slug, string $name, string $description): array
    {
        $url = self::canonical($slug);
        return [
            '@context' => 'https://schema.org',
            '@type' => 'MedicalProcedure',
            '@id' => $url . '#procedure',
            'name' => $name,
            'url' => $url,
            'description' => $description,
            'bodyLocation' => 'Eye',
            'procedureType' => 'Surgical procedure',
        ];
    }
    public static function procedureItemList(array $items, string $path): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            '@id' => self::canonical($path) . '#procedures',
            'itemListElement' => array_map(
                static fn(array $item, int $index): array => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $item['name'],
                    'url' => self::canonical($item['url']),
                ],
                $items,
                array_keys($items)
            ),
        ];
    }
    public static function clinic(): array
    {
        return [
            '@context' => 'https://schema.org', '@type' => ['MedicalClinic', 'MedicalBusiness'],
            '@id' => config('base_url') . '#clinic',
            'name' => setting('clinic_name', 'Sentra Eye Hospital'), 'url' => config('base_url'),
            'logo' => config('base_url') . asset('images/sentra-logo.png'),
            'image' => config('base_url') . asset('images/lasik-mumbai-social-banner.jpg'),
            'sameAs' => [setting('parent_website', 'https://sentraclinic.com/')],
            'parentOrganization' => ['@id' => config('base_url') . '#organization'],
        ];
    }
}
