<?php
declare(strict_types=1);

final class SeoBlueprint
{
    private static ?array $data = null;
    private static ?array $clientCopy = null;
    private static ?array $supplements = null;

    private static function sourceMetadata(array $page, array $source): array
    {
        foreach (['title', 'description', 'h1', 'primary_keyword', 'secondary_keywords'] as $key) {
            if (isset($source[$key])) $page[$key] = $source[$key];
        }
        $page['keywords'] = $source['primary_keyword'] . ', ' . $source['secondary_keywords'];
        $slug = $source['slug'];
        // Only concrete source conflicts are corrected; no character-count rewrites.
        $exceptions = [
            'contoura-vision' => ['description' => str_replace('maps 22,000', 'maps up to 22,000', $source['description'])],
            'icl-surgery' => ['description' => str_replace('ICL (EVO)', 'ICL', $source['description'])],
            'dr-shraddha-sureka-modi' => ['description' => str_replace(' (MS, DNB, FRCS Glasgow)', '', $source['description'])],
            'about' => ['description' => str_replace('Sentra Clinic & Hospital', 'Sentra Eye Hospital', $source['description'])],
        ];
        foreach ($exceptions[$slug] ?? [] as $key => $value) $page[$key] = $value;
        foreach (['smile pro mumbai', 'relex smile mumbai', 'evo icl mumbai', 'pentacam test mumbai', 'best lasik doctor in mumbai', 'lasik malad west', 'lasik near malad station'] as $unsupported) {
            $page['keywords'] = implode(', ', array_filter(explode(', ', $page['keywords']), static fn(string $word): bool => $word !== $unsupported));
        }
        return $page;
    }

    private static function data(): array
    {
        if (self::$data !== null) return self::$data;
        $path = APP_PATH . '/data/onpage-blueprint.json';
        $json = file_get_contents($path);
        if ($json === false) throw new RuntimeException('The on-page SEO blueprint could not be read.');
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!isset($data['pages'], $data['articles'])) {
            throw new RuntimeException('The on-page SEO blueprint is missing page or article metadata.');
        }
        self::$data = $data;
        return self::$data;
    }

    private static function clientCopy(): array
    {
        if (self::$clientCopy !== null) return self::$clientCopy;
        $path = APP_PATH . '/data/client-final-copy.json';
        $json = file_get_contents($path);
        if ($json === false) throw new RuntimeException('The client final-copy document could not be read.');
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!isset($data['pages']) || !is_array($data['pages'])) {
            throw new RuntimeException('The client final-copy document is missing page content.');
        }
        self::$clientCopy = $data;
        return self::$clientCopy;
    }

    private static function supplements(): array
    {
        if (self::$supplements !== null) return self::$supplements;
        $path = APP_PATH . '/data/seo-supplements.json';
        $json = file_get_contents($path);
        if ($json === false) throw new RuntimeException('Supplementary patient education could not be read.');
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (!isset($data['pages']) || !is_array($data['pages'])) {
            throw new RuntimeException('Supplementary patient education is missing its page content.');
        }
        self::$supplements = $data;
        return self::$supplements;
    }

    private static function officialSourceOverrides(string $slug, array $copy): array
    {
        $blocks = $copy['blocks'] ?? [];
        if (!is_array($blocks)) return $copy;

        $priceSummary = 'Sentra’s official pricing page, checked 13 November 2026, lists ₹30,000 per eye for Standard blade-free LASIK, ₹35,000 per eye for Contoura Vision and ₹1,00,000 per eye for ICL. It does not publish prices for PRK, Femto-LASIK, SMILE or SILK, or bilateral package totals. These are published figures, not a personal quote; ask for current inclusions in writing.';
        $contactSummary = 'Sentra Eye Hospital is at Shah Arcade 2, 002, First Floor, B Wing, Rani Sati Road, Malad East, Mumbai, Maharashtra 400097. Call or WhatsApp +91 93729 47075, or call 022 4605 7489. The homepage and doctor profiles list sentramalad@gmail.com.';
        $homePriceUpdated = false;
        $contactUpdated = false;
        $heading = '';

        foreach ($blocks as &$block) {
            $type = $block['type'] ?? '';
            if (!in_array($type, ['heading', 'paragraph'], true) || !is_string($block['text'] ?? null)) continue;
            $text = $block['text'];
            if ($type === 'heading') $heading = $text;
            $original = $block['source_text'] ?? $text;
            if ($slug === 'lasik-types' && $type === 'paragraph' && str_starts_with($text, 'Exact eligibility for each is confirmed only after corneal mapping.')) {
                $block['text'] = $text . ' Prices are indicative ranges from the supplied comparison, not a current personalised quote, and may differ from the clinic’s official website. Power limits, recovery and relative dry-eye risk are approximate, not guarantees; your surgeon must assess suitability, eye-surface health and current procedure availability.';
                continue;
            }
            if ($slug === '' && $type === 'paragraph' && str_starts_with($text, 'Prices are Sentra Eye Hospital’s published package bands')) {
                $block['text'] = 'Indicative per-eye ranges from the supplied comparison, not a current personalised quote. These ranges may differ from prices on the clinic’s official website. *PRK pricing requires written clinic confirmation. Recovery times are approximate, not guaranteed; dry eye, corneal health and suitability for each procedure must be assessed by your surgeon. Confirm current availability, the exact procedure and package inclusions at consultation.';
                continue;
            }
            if ($type === 'paragraph' && str_starts_with($text, 'A single flat number with no procedure named.')) {
                $block['illustrative_costs'] = true;
            }

            if ($slug === '' && str_contains($text, 'LASIK pricing depends on the procedure')) {
                $block['text'] = $priceSummary;
                $homePriceUpdated = true;
                continue;
            }
            if ($slug === '' && str_contains($original, '[CONFIRM: clinic address, phone number')) {
                $block['text'] = $contactSummary;
                $contactUpdated = true;
                continue;
            }
            if ($slug === 'about' && str_contains($original, '[CONFIRM: full address, phone number')) {
                $block['text'] = $contactSummary . ' General clinic opening hours: Confirm.';
                continue;
            }
            if ($slug === 'pre-lasik-evaluation' && $heading === 'Cost of evaluation' && $type === 'paragraph') {
                $block['text'] = 'Evaluation fee amount: Confirm. Sentra’s official pricing page says the eligibility-scan consultation fee is adjusted against surgery cost if the patient proceeds.';
                continue;
            }
            if ($slug === 'contoura-vision' && str_contains($original, '[CONFIRM/replace:')) {
                $block['text'] = str_replace('Confirm', 'Sentra’s official page says the platform maps up to 22,000 corneal points', $text);
                continue;
            }
            if (in_array($slug, ['dr-shraddha-sureka-modi', 'dr-rohit-modi'], true) && $type === 'paragraph') {
                if ($heading === 'Profile summary') {
                    $block['text'] = str_replace(' Confirm', '', $text);
                    continue;
                }
                if ($slug === 'dr-shraddha-sureka-modi' && $heading === 'Qualifications and fellowships') {
                    $block['text'] = 'Sentra’s official profile lists MBBS and MS Ophthalmology from Seth GS Medical College/KEM Hospital, a cornea fellowship at LV Prasad Eye Institute and an Honorary Surgeon role at JJ Hospital. MMC registration number: Confirm.';
                    continue;
                }
                if ($slug === 'dr-shraddha-sureka-modi' && $heading === 'Experience') {
                    $block['text'] = 'Sentra’s official profile states 10+ years of experience. Approximate surgical volume: Confirm.';
                    continue;
                }
                if ($slug === 'dr-rohit-modi' && $heading === 'Qualifications') {
                    $block['text'] = 'Sentra’s public profile lists MBBS from Sir JJ Group of Hospitals & Grant Medical College (2009), MS Ophthalmology from Gauhati Medical College (2012), FRCS Glasgow and an ICO Fellowship. Registration number and one consistent experience figure: Confirm. Conflicting third-party qualifications remain for clinic verification.';
                    continue;
                }
                if ($slug === 'dr-shraddha-sureka-modi' && $heading === 'Clinic timings') {
                    $schedules = require APP_PATH . '/data/official-opd-schedules.php';
                    $block = ['type' => 'table', 'rows' => array_merge([['Day', 'Doctor-specific OPD hours — call to confirm']], $schedules[1]['days'])];
                    continue;
                }
            }
            if ($type === 'paragraph' && (str_starts_with($text, 'Most LASIK packages, including at Sentra') || str_starts_with($text, 'Contoura Vision packages can be paid'))) {
                $block['text'] = 'Sentra’s official cost page names Bajaj Finserv EMI. Current tenure, eligibility, interest and charges: Confirm. Read the written financing agreement before deciding.';
                continue;
            }
            if ($type === 'paragraph' && preg_match('/^(6\. Can I pay LASIK cost in EMI\?|4\. Can I pay in instalments\?)/u', $text, $question)) {
                $block['text'] = $question[0] . ' Sentra’s official cost page names Bajaj Finserv EMI. Current tenure, eligibility, interest and charges: Confirm.';
                continue;
            }
            if ($slug === 'lasik-surgery-cost-mumbai') {
                if ($type === 'paragraph' && str_starts_with($text, 'Short answer: At Sentra Eye Hospital')) {
                    $block['text'] = $priceSummary;
                    continue;
                }
                if ($type === 'heading' && str_starts_with($text, 'LASIK cost in Mumbai by procedure')) {
                    $block['text'] = 'LASIK cost in Mumbai by procedure (both eyes)';
                    continue;
                }
                if ($type === 'heading' && str_starts_with($text, 'Why LASIK prices in Mumbai range')) {
                    $block['text'] = 'How to compare a written LASIK estimate';
                    continue;
                }
                if ($type === 'paragraph' && str_starts_with($text, 'Ranges on this page are for planning.')) {
                    $block['text'] = $text;
                    continue;
                }
                if ($type === 'paragraph' && str_contains($text, 'NABH-accredited facilities and regularly serviced laser platforms')) {
                    $block['text'] = $text . ' This is a general cost factor, not a claim that Sentra holds a specific accreditation. Sentra accreditation: Confirm.';
                    continue;
                }
                if ($type === 'paragraph' && str_starts_with($text, 'Prices are Sentra Eye Hospital’s published package bands')) {
                    $block['text'] = 'These are indicative package bands from the supplied comparison, not a current personalised quote; they may differ from the clinic’s official website prices. Both-eye figures are approximate and package-dependent. *PRK band is an indicative Mumbai-market estimate pending written confirmation from the clinic. Your exact price is confirmed only after corneal mapping at consultation, since power, cornea thickness and chosen technology all affect it. Confirm current procedure availability and package inclusions with the clinic.';
                    continue;
                }
                if ($type === 'paragraph' && str_starts_with($text, '1. How much does LASIK cost in Mumbai?')) {
                    $block['text'] = '1. How much does LASIK cost in Mumbai? Sentra’s official page lists ₹30,000 per eye for Standard blade-free LASIK, ₹35,000 for Contoura Vision and ₹1,00,000 for ICL. Other procedure prices and bilateral package totals are not listed; request a written estimate.';
                    continue;
                }
                if ($type === 'paragraph' && str_starts_with($text, '8. How much more does Contoura Vision cost over standard LASIK?')) {
                    $block['text'] = '8. How much more does Contoura Vision cost over standard LASIK? Sentra publishes ₹35,000 per eye for Contoura Vision and ₹30,000 for Standard blade-free LASIK. A like-for-like comparison with blade-based LASIK or Femto-LASIK, package inclusions and bilateral totals: Confirm.';
                    continue;
                }
            }
            if ($slug === 'lasik-eye-surgery' && str_starts_with($text, 'LASIK in Mumbai typically ranges')) {
                $block['text'] = $priceSummary;
                continue;
            }
            if ($slug === 'contoura-vision-cost-mumbai' && str_starts_with($text, 'Contoura Vision requires detailed topography mapping')) {
                $block['text'] = 'Sentra’s official pricing page lists Contoura Vision at ₹35,000 per eye. It does not publish a Femto-LASIK comparison price, bilateral total or package inclusions; request a current written quote.';
                continue;
            }
            if ($slug === 'contoura-vision-cost-mumbai' && str_starts_with($text, 'At Sentra Eye Hospital, Contoura Vision costs')) {
                $block['text'] = 'At Sentra Eye Hospital, the official pricing page lists Contoura Vision at ₹35,000 per eye. Both-eye totals and package inclusions: Confirm.';
                continue;
            }
            if ($slug === 'contoura-vision' && str_starts_with($text, '3. How much more does Contoura cost than Femto-LASIK?')) {
                $block['text'] = '3. How much more does Contoura cost than Femto-LASIK? The official pricing page lists Contoura Vision at ₹35,000 per eye. The current Femto-LASIK price, comparison and bilateral package total: Confirm.';
                continue;
            }
            if ($slug === 'contoura-vision' && $type === 'paragraph' && $heading === 'Contoura cost in Mumbai') {
                $block['text'] = 'Contoura Vision uses additional topography imaging and customised treatment planning. Sentra’s published Contoura Vision price is ₹35,000 per eye. A current like-for-like price difference versus Femto-LASIK: Confirm.';
                continue;
            }
            if ($slug === 'icl-surgery' && $type === 'paragraph' && str_starts_with($text, 'At Sentra Eye Hospital, ICL costs')) {
                $block['text'] = str_replace(
                    ['₹1,00,000-₹2,05,000', '(one lens per eye, so bilateral treatment is typically ₹2,00,000-₹4,10,000 total)'],
                    ['₹1,00,000', '(one lens per eye; bilateral package total: Confirm)'],
                    $text
                );
                continue;
            }
            if ($type === 'paragraph' && (
                ($slug === '' && str_starts_with($text, '3. How much does LASIK cost in Mumbai?')) ||
                ($slug === 'faq' && str_starts_with($text, '1. How much does LASIK cost in Mumbai?')) ||
                ($slug === 'specs-removal-surgery' && str_starts_with($text, '7. How much does specs removal surgery cost in Mumbai?'))
            )) {
                $question = mb_substr($text, 0, mb_strpos($text, '?') + 1);
                $block['text'] = $question . ' Sentra publishes ₹30,000 per eye for Standard blade-free LASIK, ₹35,000 for Contoura Vision and ₹1,00,000 for ICL. Other procedure prices and package totals: Confirm. See the full cost breakdown →';
                continue;
            }
            if ($slug === 'icl-surgery' && str_starts_with($text, 'At Sentra Eye Hospital, ICL costs')) {
                $block['text'] = 'Sentra’s official pricing page lists ICL at ₹1,00,000 per eye. It does not identify the lens brand/model or publish a bilateral package total; confirm the exact lens and written quote with the clinic.';
                continue;
            }
            if ($slug === 'faq' && str_starts_with($text, '1. How much does LASIK cost in Mumbai?')) {
                $block['text'] = '1. How much does LASIK cost in Mumbai? Sentra’s official page lists ₹30,000 per eye for Standard blade-free LASIK, ₹35,000 for Contoura Vision and ₹1,00,000 for ICL. Other procedure prices and bilateral package totals are not listed; request a written estimate.';
                continue;
            }

            if (preg_match('/\[CONFIRM: years in practice, surgical volume, fellowship\/training institutions, registration number.*?\]/u', $original)) {
                $block['text'] = preg_replace(
                    '/Confirm|\[CONFIRM: years in practice, surgical volume, fellowship\/training institutions, registration number.*?\]/u',
                    'Sentra’s official profile lists MBBS and MS Ophthalmology from Seth GS Medical College/KEM Hospital, a cornea fellowship at LV Prasad Eye Institute, an Honorary Surgeon role at JJ Hospital, and 10+ years of experience. An MMC registration number is not published there.',
                    $text, 1
                ) ?? $text;
                continue;
            }
            if ($slug === 'dr-rohit-modi' && preg_match('/\[CONFIRM: years in practice and approximate surgical volume.*?\]/u', $text)) {
                $block['text'] = preg_replace(
                    '/\[CONFIRM: years in practice and approximate surgical volume.*?\]/u',
                    'Sentra’s official pages report different experience counts for Dr. Rohit Modi, so this page does not repeat a single number. His MMC registration number is not published on the profile.',
                    $text
                ) ?? $text;
            }
        }
        unset($block);

        foreach ($blocks as &$block) {
            if (($block['type'] ?? '') !== 'table' || empty($block['rows'][0])) continue;
            $header = implode(' ', $block['rows'][0]);
            if (str_contains($header, 'Annual cost')) {
                $block['illustrative_costs'] = true;
                continue;
            }
            if ($slug === '' && $block['rows'][0] === ['Procedure', 'Best for', 'Recovery', 'Starting price per eye']) {
                // The user explicitly requested these supplied comparison bands.
                // Keep them distinct from verified current clinic prices elsewhere.
                $block['supplied_comparison_ranges'] = true;
                $block['rows'][0][3] = 'Starting price per eye';
                continue;
            }
            if ($slug === 'lasik-types' && str_contains($header, 'Power range (approx.)') && str_contains($header, 'Cost per eye (Sentra)')) {
                $block['supplied_comparison_ranges'] = true;
                continue;
            }
            if ($slug === 'contoura-vision-cost-mumbai' && $block['rows'][0] === ['Procedure', 'Approx. cost per eye']) {
                // The owner explicitly confirmed these five package bands
                // with the doctor and requested the supplied table unchanged.
                $block['doctor_confirmed_comparison_ranges'] = true;
                continue;
            }
            if (str_contains($header, 'Starting price per eye') || str_contains($header, 'Cost per eye (Sentra)')) {
                $priceIndex = count($block['rows'][0]) - 1;
                $block['rows'][0][$priceIndex] = 'Published price per eye';
                foreach ($block['rows'] as $i => &$row) {
                    if ($i === 0) continue;
                    $row[$priceIndex] = str_contains($row[0], 'Contoura') ? '₹35,000' : (str_contains($row[0], 'ICL') ? '₹1,00,000' : 'Confirm');
                }
                unset($row);
            }
            if ($slug === 'contoura-vs-smile' && $block['rows'][0] === ['', 'Contoura Vision', 'SMILE']) {
                // Owner confirmed the complete supplied comparison with the doctor.
                $block['doctor_confirmed_comparison_ranges'] = true;
            }
        }
        unset($block);
        if ($slug === 'lasik-surgery-cost-mumbai') {
            foreach ($blocks as &$block) {
                if (($block['type'] ?? '') !== 'table' || empty($block['rows'][0]) || !is_array($block['rows'][0])) continue;
                $header = implode(' ', array_map('strval', $block['rows'][0]));
                if (!str_contains($header, 'Approx. cost per eye')) continue;
                // Explicitly requested supplied per-eye and bilateral comparison bands.
                $block['supplied_comparison_ranges'] = true;
                foreach ($block['rows'] as $i => &$row) {
                    if ($i === 0) continue;
                    if (str_contains($row[0], 'Contoura')) $row[1] = 'Topography-guided excimer laser reshapes the cornea after a flap is created';
                    if (str_contains($row[0], 'ICL')) $row[1] = 'A corrective lens is implanted inside the eye; no corneal tissue is removed for refractive reshaping';
                }
                unset($row);
                break;
            }
            unset($block);
            $blocks[] = ['type' => 'paragraph', 'text' => 'The official cost page also says the eligibility-scan consultation fee is adjusted against surgery cost if the patient proceeds, and names Bajaj Finserv EMI. It does not publish the fee amount, EMI tenure or charges.'];
        }

        if ($slug === '' && !$homePriceUpdated) {
            $blocks[] = ['type' => 'paragraph', 'text' => $priceSummary];
        }
        if ($slug === '' && !$contactUpdated) {
            $blocks[] = ['type' => 'paragraph', 'text' => $contactSummary];
        }
        if ($slug === 'contoura-vision') {
            $blocks[] = ['type' => 'paragraph', 'text' => 'Sentra’s official Contoura page says the procedure maps up to 22,000 corneal points and names an Alcon WaveLight topography-guided LASIK platform. The exact installed model or generation is not stated.'];
        }
        if ($slug === 'about') {
            $blocks[] = ['type' => 'paragraph', 'text' => 'Sentra’s official homepage lists OCT, corneal topography, fundus imaging and modern phacoemulsification platforms. Exact device models and a sterilisation protocol are not published there.'];
        }
        if ($slug === 'pre-lasik-evaluation') {
            $blocks[] = ['type' => 'paragraph', 'text' => 'The official pricing page says the eligibility-scan consultation fee is adjusted against surgery cost if the patient proceeds. The fee amount and a complete equipment inventory are not published.'];
        }
        if ($slug === 'dr-shraddha-sureka-modi' && !str_contains(implode(' ', array_column($blocks, 'text')), 'Sentra’s official profile lists')) {
            $blocks[] = ['type' => 'paragraph', 'text' => 'Sentra’s official profile lists MBBS and MS Ophthalmology from Seth GS Medical College/KEM Hospital, a cornea fellowship at LV Prasad Eye Institute, an Honorary Surgeon role at JJ Hospital, and 10+ years of experience. An MMC registration number is not published there.'];
        }
        if ($slug === 'dr-rohit-modi' && !str_contains(implode(' ', array_column($blocks, 'text')), 'Sentra’s public profile lists')) {
            $blocks[] = ['type' => 'paragraph', 'text' => 'Sentra’s public profile lists MBBS from Sir JJ Group of Hospitals & Grant Medical College (2009), MS Ophthalmology from Gauhati Medical College (2012), FRCS from the Royal College of Surgeons, Glasgow, and an ICO Fellowship. It does not give years for the FRCS or ICO Fellowship. Other public listings conflict on experience, so this page does not state a single count; the registration number reported by one listing remains unverified.'];
        }

        foreach ($blocks as &$block) {
            if (($block['type'] ?? '') !== 'paragraph') continue;
            foreach ($copy['link_contexts'] ?? [] as $context) {
                if (($block['source_location'] ?? null) !== ($context['location'] ?? -1)) continue;
                foreach ($context['links'] as $link) {
                    if (!str_contains($block['text'], $link['label'])) $block['text'] .= ' ' . $link['label'];
                }
            }
        }
        unset($block);
        $copy['blocks'] = $blocks;
        return $copy;
    }

    private static function officialPriceAmounts(string $slug): array
    {
        $published = ['30000', '35000', '100000'];
        return match ($slug) {
            '', 'lasik-surgery-cost-mumbai', 'lasik-eye-surgery', 'faq', 'lasik-types', 'specs-removal-surgery' => $published,
            'contoura-vs-smile' => ['35000'],
            'contoura-vision', 'contoura-vision-cost-mumbai' => ['30000', '35000'],
            'icl-surgery' => ['100000'],
            default => [],
        };
    }

    private static function pricesAreOfficial(string $slug, string $text, string $moneyPattern): bool
    {
        preg_match_all($moneyPattern, $text, $matches);
        if (empty($matches[0])) return false;
        $allowed = self::officialPriceAmounts($slug);
        if ($allowed === []) return false;
        foreach ($matches[0] as $match) {
            preg_match_all('/\d[\d,]*/', $match, $numbers);
            if (count($numbers[0]) !== 1) return false;
            preg_match('/\d[\d,]*/', $match, $number);
            $digits = isset($number[0]) ? preg_replace('/\D/', '', $number[0]) : '';
            if (!in_array($digits, $allowed, true)) return false;
        }
        return true;
    }

    private static function officialPhoneNumber(string $number): bool
    {
        if (!clinic_contact_is_verified()) return false;
        $digits = preg_replace('/\D+/', '', $number) ?? '';
        $normalise = static function (string $value): string {
            $value = preg_replace('/\D+/', '', $value) ?? '';
            return str_starts_with($value, '91') && strlen($value) === 12 ? substr($value, 2) : $value;
        };
        return in_array($digits, [
            preg_replace('/\D+/', '', setting('phone_primary', '')),
            preg_replace('/\D+/', '', setting('phone_secondary', '')),
            $normalise(setting('phone_primary', '')),
            $normalise(setting('phone_secondary', '')),
        ], true);
    }

    private static function sanitizeUnconfirmedClaims(string $slug, array $copy): array
    {
        if (empty($copy['_skipOfficialSourceOverrides'])) {
            $copy = self::officialSourceOverrides($slug, $copy);
        }
        $blocks = $copy['blocks'] ?? [];
        if (!is_array($blocks)) return $copy;
        $moneyPattern = '/(?:₹|Rs\.?|INR)\s*\d[\d,]*(?:\s*(?:[-–]|to(?:\s+over)?)\s*(?:(?:₹|Rs\.?|INR)\s*)?\d[\d,]*)?\+?/iu';
        $phonePattern = '/(?:\+?91[\s().-]*9\d{4}[\s().-]*\d{5}|\b9\d{4}[\s().-]*\d{5}\b|\b0?22[\s().-]*\d{4}[\s().-]*\d{4}\b)/u';
        $sanitizePhones = static function (string $text) use ($phonePattern): string {
            return preg_replace_callback($phonePattern, static fn(array $match): string => self::officialPhoneNumber($match[0]) ? $match[0] : 'Confirm', $text) ?? $text;
        };
        if (is_string($copy['hero_intro'] ?? null) && preg_match($moneyPattern, $copy['hero_intro']) && !self::pricesAreOfficial($slug, $copy['hero_intro'], $moneyPattern)) {
            $copy['hero_intro'] = 'Current clinic prices and package terms: Confirm. Request a written, procedure-specific estimate with the billing unit and inclusions.';
        }
        if ($slug === 'lasik-surgery-cost-mumbai' && is_string($copy['hero_intro'] ?? null)) {
            $copy['hero_intro'] = 'Sentra’s official page lists ₹30,000 per eye for Standard blade-free LASIK, ₹35,000 for Contoura Vision and ₹1,00,000 for ICL. Other prices and package terms: Confirm.';
        }
        if ($slug === 'contoura-vision-cost-mumbai') {
            $copy['hero_intro'] = 'Sentra’s official pricing page lists Contoura Vision at ₹35,000 per eye. Both-eye totals and package inclusions: Confirm.';
        }
        if (is_string($copy['hero_intro'] ?? null)) {
            $copy['hero_intro'] = preg_replace('/\[(?:WhatsApp|Call)\s*:\s*[^\]]+\]/iu', '[Contact details: Confirm]', $copy['hero_intro']) ?? $copy['hero_intro'];
            $copy['hero_intro'] = $sanitizePhones($copy['hero_intro']);
        }
        if ($slug === 'icl-surgery' && is_string($copy['hero_intro'] ?? null) && preg_match('/\bEVO\b|Visian/i', $copy['hero_intro'])) {
            $copy['hero_intro'] = 'The exact ICL lens model currently used by the clinic: Confirm.';
        }
        foreach ($blocks as &$block) {
            $type = $block['type'] ?? '';
            if (!empty($block['illustrative_costs'])) continue;
            if (in_array($slug, ['contoura-vision-cost-mumbai', 'contoura-vs-smile'], true) && $type === 'table' && !empty($block['doctor_confirmed_comparison_ranges'])) continue;
            if (in_array($slug, ['', 'lasik-surgery-cost-mumbai', 'lasik-types'], true) && $type === 'table' && !empty($block['supplied_comparison_ranges'])) continue;
            if ($type === 'table' && !empty($block['rows']) && is_array($block['rows'])) {
                foreach ($block['rows'] as $rowIndex => &$row) {
                    foreach ($row as $cellIndex => &$cell) {
                        if (is_string($cell) && preg_match($moneyPattern, $cell) && !self::pricesAreOfficial($slug, $cell, $moneyPattern)) {
                            $cell = 'Confirm';
                        }
                    }
                    unset($cell);
                }
                unset($row);
            }
            if (!in_array($type, ['heading', 'paragraph'], true) || !is_string($block['text'] ?? null)) continue;
            $text = $block['text'];
            $text = preg_replace('/\[(?:WhatsApp|Call)\s*:\s*[^\]]+\]/iu', '[Contact details: Confirm]', $text) ?? $text;
            $text = $sanitizePhones($text);
            $block['text'] = $text;
            if ($slug === 'icl-surgery' && preg_match('/\bEVO\b|Visian/i', $text)) {
                $block['text'] = $type === 'heading' ? 'EVO ICL explained — general lens-design information' : $text . ' This is general lens-design information, not confirmation of the model used by Sentra.';
                continue;
            }
            if (!preg_match($moneyPattern, $text) || self::pricesAreOfficial($slug, $text, $moneyPattern)) continue;
            $block['text'] = preg_replace_callback($moneyPattern, static fn(array $amount): string => self::pricesAreOfficial($slug, $amount[0], $moneyPattern) ? $amount[0] : 'Confirm', $text) ?? $text;
        }
        unset($block);
        $copy['blocks'] = $blocks;
        return $copy;
    }

    public static function page(string $path): ?array
    {
        require_once __DIR__ . '/FinalDocument.php';
        require_once __DIR__ . '/TreatmentDocument.php';
        require_once __DIR__ . '/PatientGuideDocument.php';
        $route = parse_url($path, PHP_URL_PATH);
        $slug = trim(is_string($route) ? $route : $path, '/');
        $page = self::data()['pages'][$slug] ?? null;
        $clientCopy = self::clientCopy()['pages'][$slug] ?? null;
        if ($page === null && $clientCopy === null) return null;
        $page ??= [];
        $finalSource = FinalDocument::page($slug);
        if ($finalSource !== null) {
            $clientCopy = array_replace($clientCopy ?? [], $finalSource);
            $page = self::sourceMetadata($page, $finalSource);
        } else {
            $clientCopy = TreatmentDocument::restore($slug, $clientCopy, self::clientCopy()['pages'], $page);
            $clientCopy = PatientGuideDocument::restore($slug, $clientCopy, self::clientCopy()['pages'], $page);
        }
        if ($clientCopy !== null) {
            // Keep supplied educational pages publicly accessible but out of
            // search until the clinic records the required clinical and
            // operational verification; this is not a draft or route gate.
            $page['noindex'] = true;
            $clientCopy = self::sanitizeUnconfirmedClaims($slug, $clientCopy);
            $supplements = self::supplements();
            $supplementaryBlocks = $supplements['pages'][$slug] ?? [];
            if (is_array($supplementaryBlocks) && $supplementaryBlocks !== []) {
                $clientCopy['supplementary_blocks'] = self::sanitizeUnconfirmedClaims($slug, ['blocks' => $supplementaryBlocks, '_skipOfficialSourceOverrides' => true])['blocks'];
            }
            $confirmationFields = $supplements['confirmation_fields'][$slug] ?? [];
            if (is_array($confirmationFields) && $confirmationFields !== []) {
                $clientCopy['confirmation_fields'] = $confirmationFields;
            }
            if ($slug === 'dr-shraddha-sureka-modi') {
                $sectionHeading = '';
                foreach ($clientCopy['blocks'] as &$block) {
                    if (($block['type'] ?? '') === 'heading') {
                        $sectionHeading = $block['text'] ?? '';
                    } elseif (($block['type'] ?? '') === 'paragraph' && in_array($sectionHeading, [
                        'Publications / talks / memberships',
                        'Video: 60-second introduction',
                        'Patient reviews',
                    ], true) && !empty($block['source_text'])) {
                        // The user requested the written brief only; no assets or
                        // actual credentials were supplied. Display it as text.
                        $block['text'] = $block['source_text'];
                        $block['literal_source_note'] = true;
                    }
                }
                unset($block);
            }
            if ($slug === 'am-i-eligible-for-lasik' && $finalSource !== null) {
                // This page now follows only the user's supplied quiz brief,
                // rather than the previous long-form educational supplements.
                $clientCopy['hero_intro'] = $finalSource['blocks'][0]['text'];
                $clientCopy['blocks'] = array_slice($finalSource['blocks'], 2);
                $alternatives = [];
                foreach ($clientCopy['blocks'] as $index => $block) {
                    if (($block['source_location'] ?? 0) >= 770 && ($block['source_location'] ?? 0) <= 773) {
                        $alternatives[] = $block['text'];
                        unset($clientCopy['blocks'][$index]);
                    }
                }
                foreach ($clientCopy['blocks'] as $index => $block) {
                    if (($block['text'] ?? '') === 'Alternatives if you’re not LASIK-eligible right now') {
                        $clientCopy['blocks'] = array_values($clientCopy['blocks']);
                        array_splice($clientCopy['blocks'], array_search($block, $clientCopy['blocks'], true) + 1, 0, [
                            ['type' => 'unordered_list', 'items' => $alternatives],
                        ]);
                        break;
                    }
                }
                $clientCopy['supplementary_blocks'] = [];
                $clientCopy['confirmation_fields'] = [];
                $clientCopy['related_links'] = [];
            }
            $page['document_copy'] = $clientCopy;
        }
        return $page;
    }

    public static function article(string $slug): ?array
    {
        return self::data()['articles'][$slug] ?? null;
    }
}
