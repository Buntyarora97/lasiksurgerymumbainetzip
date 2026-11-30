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

        $priceSummary = 'Sentra’s published price list (November 2026) shows Standard LASIK at ₹30,000 per eye and ₹60,000 for both eyes, Contoura Vision at ₹35,000 per eye and ₹70,000 for both eyes, and ICL at up to ₹1,00,000 per eye and up to ₹2,00,000 for both eyes. Other clinic-specific procedure prices are not listed. Ask the clinic for a written estimate showing the current inclusions.';
        $contactSummary = clinic_public_name() . ' is at ' . clinic_public_address() . '. Call or WhatsApp +91 93729 47075, or call 022 4605 7489. The official site lists ' . clinic_public_email() . '.';
        $homePriceUpdated = false;
        $contactUpdated = false;
        $heading = '';

        foreach ($blocks as &$block) {
            $type = $block['type'] ?? '';
            if (!in_array($type, ['heading', 'paragraph'], true) || !is_string($block['text'] ?? null)) continue;
            $text = $block['text'];
            if ($type === 'heading') $heading = $text;
            if ($slug === '' && str_starts_with($text, 'Real outcomes from patients')) {
                $block['text'] = 'Explore the questions other patients bring to a LASIK consultation and how to share your own experience.';
                continue;
            }
            $original = $block['source_text'] ?? $text;
            if ($slug === 'lasik-types' && $type === 'paragraph' && str_starts_with($text, 'Exact eligibility for each is confirmed only after corneal mapping.')) {
                $block['text'] = 'Eligibility is assessed after corneal mapping. Any general procedure comparison is educational, not a personal recommendation. Power limits, recovery and dry-eye risk vary; the examining clinician assesses suitability, eye-surface health and available options.';
                continue;
            }
            if ($slug === '' && $type === 'paragraph' && str_starts_with($text, 'Prices are Sentra Eye Hospital’s published package bands')) {
                $block['text'] = $priceSummary . ' Recovery times vary; the examining clinician assesses suitability and explains the recommended procedure.';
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
                $block['text'] = $contactSummary . ' The clinic publishes doctor-specific OPD schedules on its doctor profiles.';
                continue;
            }
            if ($slug === 'pre-lasik-evaluation' && $heading === 'Cost of evaluation' && $type === 'paragraph') {
                $block['text'] = 'Sentra’s published pricing page says the eligibility-scan consultation fee is adjusted against surgery cost if treatment proceeds. It does not list the fee amount.';
                continue;
            }
            if ($slug === 'contoura-vision' && str_contains($original, '[CONFIRM/replace:')) {
                $block['text'] = 'Sentra’s official page describes topography-guided planning and says the platform maps up to 22,000 corneal points.';
                continue;
            }
            if (in_array($slug, ['dr-shraddha-sureka-modi', 'dr-rohit-modi'], true) && $type === 'paragraph') {
                if ($heading === 'Profile summary') {
                    $block['text'] = str_replace(' Confirm', '', $text);
                    continue;
                }
                if ($slug === 'dr-shraddha-sureka-modi' && $heading === 'Qualifications and fellowships') {
                    $block['text'] = 'Sentra’s official profile lists MBBS and MS Ophthalmology from Seth GS Medical College/KEM Hospital, a cornea fellowship at LV Prasad Eye Institute and an Honorary Surgeon role at JJ Hospital.';
                    continue;
                }
                if ($slug === 'dr-shraddha-sureka-modi' && $heading === 'Experience') {
                    $block['text'] = 'Sentra’s official profile states more than 10 years of experience.';
                    continue;
                }
                if ($slug === 'dr-rohit-modi' && $heading === 'Qualifications') {
                    $block['text'] = 'Sentra’s official profile lists MBBS from Sir JJ Group of Hospitals & Grant Medical College, MS Ophthalmology from Gauhati Medical College, FRCS Glasgow and an ICO Fellowship.';
                    continue;
                }
                if ($slug === 'dr-shraddha-sureka-modi' && $heading === 'Clinic timings') {
                    $schedules = require APP_PATH . '/data/official-opd-schedules.php';
                    $block = ['type' => 'table', 'rows' => array_merge([['Day', 'Doctor-specific OPD hours']], $schedules[1]['days'])];
                    continue;
                }
            }
            if ($type === 'paragraph' && (str_starts_with($text, 'Most LASIK packages, including at Sentra') || str_starts_with($text, 'Contoura Vision packages can be paid'))) {
                $block['text'] = 'Sentra’s published cost page names Bajaj Finserv EMI. Review the lender’s written terms for eligibility, tenure, interest and charges before deciding.';
                continue;
            }
            if ($type === 'paragraph' && preg_match('/^(6\. Can I pay LASIK cost in EMI\?|4\. Can I pay in instalments\?)/u', $text, $question)) {
                $block['text'] = $question[0] . ' Sentra’s published cost page names Bajaj Finserv EMI. Review the lender’s written terms for eligibility, tenure, interest and charges.';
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
                    $block['text'] = 'Accreditation and equipment servicing are general factors to discuss when comparing clinics; this page does not make an accreditation claim about Sentra.';
                    continue;
                }
                if ($type === 'paragraph' && str_starts_with($text, 'Prices are Sentra Eye Hospital’s published package bands')) {
                    $block['text'] = $priceSummary . ' Suitability and the final recommendation are assessed after corneal mapping.';
                    continue;
                }
                if ($type === 'paragraph' && str_starts_with($text, '1. How much does LASIK cost in Mumbai?')) {
                    $block['text'] = '1. How much does LASIK cost in Mumbai? ' . $priceSummary;
                    continue;
                }
                if ($type === 'paragraph' && str_starts_with($text, '8. How much more does Contoura Vision cost over standard LASIK?')) {
                    $block['text'] = '8. How much more does Contoura Vision cost over Standard LASIK? Sentra lists ₹35,000 per eye for Contoura Vision and ₹30,000 per eye for Standard LASIK. Both-eye prices are ₹70,000 and ₹60,000 respectively; package inclusions may differ.';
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
                $block['text'] = 'Sentra lists Contoura Vision at ₹35,000 per eye and ₹70,000 for both eyes. The written estimate should state its package inclusions.';
                continue;
            }
            if ($slug === 'contoura-vision' && str_starts_with($text, '3. How much more does Contoura cost than Femto-LASIK?')) {
                $block['text'] = '3. How much more does Contoura cost than Femto-LASIK? Sentra lists Contoura Vision at ₹35,000 per eye and ₹70,000 for both eyes. Its published price list does not show a Femto-LASIK tariff.';
                continue;
            }
            if ($slug === 'contoura-vision' && $type === 'paragraph' && $heading === 'Contoura cost in Mumbai') {
                $block['text'] = 'Sentra lists Contoura Vision at ₹35,000 per eye and ₹70,000 for both eyes. Its published price list does not show a Femto-LASIK tariff for a like-for-like comparison.';
                continue;
            }
            if ($slug === 'icl-surgery' && $type === 'paragraph' && str_starts_with($text, 'At Sentra Eye Hospital, ICL costs')) {
                $block['text'] = str_replace(
                    ['₹1,00,000-₹2,05,000', '(one lens per eye, so bilateral treatment is typically ₹2,00,000-₹4,10,000 total)'],
                    ['up to ₹1,00,000', '(up to ₹2,00,000 for both eyes)'],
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
                $block['text'] = $question . ' ' . $priceSummary . ' See the full cost breakdown →';
                continue;
            }
            if ($slug === 'icl-surgery' && str_starts_with($text, 'At Sentra Eye Hospital, ICL costs')) {
                $block['text'] = 'Sentra lists ICL at up to ₹1,00,000 per eye and up to ₹2,00,000 for both eyes. The published page does not name a lens model.';
                continue;
            }
            if ($slug === 'faq' && str_starts_with($text, '1. How much does LASIK cost in Mumbai?')) {
                $block['text'] = '1. How much does LASIK cost in Mumbai? ' . $priceSummary;
                continue;
            }

            if ($slug === 'dr-shraddha-sureka-modi' && preg_match('/\[CONFIRM: years in practice, surgical volume, fellowship\/training institutions, registration number.*?\]/u', $original)) {
                $block['text'] = preg_replace(
                    '/Confirm|\[CONFIRM: years in practice, surgical volume, fellowship\/training institutions, registration number.*?\]/u',
                    'Sentra’s official profile lists MBBS and MS Ophthalmology from Seth GS Medical College/KEM Hospital, a cornea fellowship at LV Prasad Eye Institute, an Honorary Surgeon role at JJ Hospital, and more than 10 years of experience.',
                    $text, 1
                ) ?? $text;
                continue;
            }
            if ($slug === 'dr-rohit-modi' && preg_match('/\[CONFIRM: years in practice and approximate surgical volume.*?\]/u', $text)) {
                $block['text'] = 'Sentra’s official profile describes Dr. Rohit Modi as having more than 13 years of experience and more than 10,000 eye surgeries.';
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
                $block['rows'][0] = ['Procedure', 'Best for', 'Recovery', 'Sentra price per eye', 'Sentra total for both eyes'];
                foreach ($block['rows'] as $i => &$row) {
                    if ($i === 0) continue;
                    $label = mb_strtolower((string)($row[0] ?? ''), 'UTF-8');
                    if (str_contains($label, 'contoura')) {
                        $row[3] = '₹35,000'; $row[4] = '₹70,000';
                    } elseif (str_contains($label, 'icl')) {
                        $row[3] = 'Up to ₹1,00,000'; $row[4] = 'Up to ₹2,00,000';
                    } elseif (str_contains($label, 'standard')) {
                        $row[3] = '₹30,000'; $row[4] = '₹60,000';
                    } else {
                        $row[3] = 'Not listed by Sentra'; $row[4] = 'Not listed by Sentra';
                    }
                }
                unset($row);
                continue;
            }
            if ($slug === 'lasik-types' && str_contains($header, 'Power range (approx.)') && str_contains($header, 'Cost per eye (Sentra)')) {
                $block['rows'][0][count($block['rows'][0]) - 1] = 'Sentra published price per eye';
            }
            if (str_contains($header, 'Starting price per eye') || str_contains($header, 'Cost per eye (Sentra)')) {
                $priceIndex = count($block['rows'][0]) - 1;
                $block['rows'][0][$priceIndex] = 'Sentra published price per eye';
                foreach ($block['rows'] as $i => &$row) {
                    if ($i === 0) continue;
                    $label = mb_strtolower((string)($row[0] ?? ''), 'UTF-8');
                    $row[$priceIndex] = str_contains($label, 'contoura') ? '₹35,000' : (
                        str_contains($label, 'icl') ? 'Up to ₹1,00,000' : (
                            str_contains($label, 'standard') ? '₹30,000' : 'Not listed by Sentra'
                        )
                    );
                }
                unset($row);
            }
        }
        unset($block);
        if ($slug === 'lasik-surgery-cost-mumbai') {
            foreach ($blocks as &$block) {
                if (($block['type'] ?? '') !== 'table' || empty($block['rows'][0]) || !is_array($block['rows'][0])) continue;
                $header = implode(' ', array_map('strval', $block['rows'][0]));
                if (!str_contains($header, 'Approx. cost per eye')) continue;
                $block['rows'] = [
                    ['Procedure', 'Sentra published price per eye', 'Sentra total for both eyes'],
                    ['Standard LASIK', '₹30,000', '₹60,000'],
                    ['Contoura Vision', '₹35,000', '₹70,000'],
                    ['ICL', 'Up to ₹1,00,000', 'Up to ₹2,00,000'],
                ];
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
        $published = ['30000', '60000', '35000', '70000', '100000', '200000'];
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
        $digits = preg_replace('/\D+/', '', $number) ?? '';
        $normalise = static function (string $value): string {
            $value = preg_replace('/\D+/', '', $value) ?? '';
            return str_starts_with($value, '91') && strlen($value) === 12 ? substr($value, 2) : $value;
        };
        return in_array($digits, [
            preg_replace('/\D+/', '', clinic_public_primary_phone()),
            preg_replace('/\D+/', '', clinic_public_secondary_phone()),
            $normalise(clinic_public_primary_phone()),
            $normalise(clinic_public_secondary_phone()),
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
            return preg_replace_callback($phonePattern, static fn(array $match): string => self::officialPhoneNumber($match[0]) ? $match[0] : clinic_public_primary_phone(), $text) ?? $text;
        };
        if (is_string($copy['hero_intro'] ?? null) && preg_match($moneyPattern, $copy['hero_intro']) && !self::pricesAreOfficial($slug, $copy['hero_intro'], $moneyPattern)) {
            $copy['hero_intro'] = 'Sentra’s published price list does not show a clinic-specific tariff for this procedure. Request a written estimate with the billing unit and inclusions.';
        }
        if ($slug === 'lasik-surgery-cost-mumbai' && is_string($copy['hero_intro'] ?? null)) {
            $copy['hero_intro'] = 'Sentra’s published price list shows Standard LASIK at ₹30,000 per eye and ₹60,000 for both eyes, Contoura Vision at ₹35,000 per eye and ₹70,000 for both eyes, and ICL at up to ₹1,00,000 per eye and up to ₹2,00,000 for both eyes.';
        }
        if ($slug === 'contoura-vision-cost-mumbai') {
            $copy['hero_intro'] = 'Sentra lists Contoura Vision at ₹35,000 per eye and ₹70,000 for both eyes. The written estimate should state its package inclusions.';
        }
        if (is_string($copy['hero_intro'] ?? null)) {
            $copy['hero_intro'] = preg_replace('/\[(?:WhatsApp|Call)\s*:\s*[^\]]+\]/iu', '[WhatsApp: +91 93729 47075]', $copy['hero_intro']) ?? $copy['hero_intro'];
            $copy['hero_intro'] = $sanitizePhones($copy['hero_intro']);
        }
        if ($slug === 'icl-surgery' && is_string($copy['hero_intro'] ?? null) && preg_match('/\bEVO\b|Visian/i', $copy['hero_intro'])) {
            $copy['hero_intro'] = 'EVO and Visian are lens-design names; Sentra’s published page does not name a specific lens model.';
        }
        foreach ($blocks as &$block) {
            $type = $block['type'] ?? '';
            if (!empty($block['illustrative_costs'])) continue;
            if ($type === 'table' && !empty($block['rows']) && is_array($block['rows'])) {
                foreach ($block['rows'] as $rowIndex => &$row) {
                    foreach ($row as $cellIndex => &$cell) {
                        if (is_string($cell) && preg_match($moneyPattern, $cell) && !self::pricesAreOfficial($slug, $cell, $moneyPattern)) {
                            $cell = 'Not listed by Sentra';
                        }
                    }
                    unset($cell);
                }
                unset($row);
            }
            if (!in_array($type, ['heading', 'paragraph'], true) || !is_string($block['text'] ?? null)) continue;
            $text = $block['text'];
            $text = preg_replace('/\[(?:WhatsApp|Call)\s*:\s*[^\]]+\]/iu', '[WhatsApp: +91 93729 47075]', $text) ?? $text;
            $text = $sanitizePhones($text);
            $block['text'] = $text;
            if ($slug === 'icl-surgery' && preg_match('/\bEVO\b|Visian/i', $text)) {
                $block['text'] = $type === 'heading' ? 'EVO ICL explained — general lens-design information' : $text . ' This explains lens-design terminology and does not name a model used by Sentra.';
                continue;
            }
            if (!preg_match($moneyPattern, $text) || self::pricesAreOfficial($slug, $text, $moneyPattern)) continue;
            $sentences = preg_split('/(?<=[.!?])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];
            foreach ($sentences as &$sentence) {
                if (preg_match($moneyPattern, $sentence) && !self::pricesAreOfficial($slug, $sentence, $moneyPattern)) {
                    $sentence = 'Sentra’s published price list does not show a clinic-specific tariff for this procedure.';
                }
            }
            unset($sentence);
            $block['text'] = implode(' ', $sentences);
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
            // The public copy uses published clinic facts and omits details not
            // listed by Sentra; no confirmation-status panel is rendered.
            $clientCopy = self::sanitizeUnconfirmedClaims($slug, $clientCopy);
            $supplements = self::supplements();
            $supplementaryBlocks = $supplements['pages'][$slug] ?? [];
            if (is_array($supplementaryBlocks) && $supplementaryBlocks !== []) {
                $clientCopy['supplementary_blocks'] = self::sanitizeUnconfirmedClaims($slug, ['blocks' => $supplementaryBlocks, '_skipOfficialSourceOverrides' => true])['blocks'];
            }
            $clientCopy['confirmation_fields'] = [];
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
            $unusedSections = [
                'about' => ['Team', 'Facility and sterilisation', 'Accreditations', 'Community work'],
                'dr-shraddha-sureka-modi' => ['Publications / talks / memberships', 'Video: 60-second introduction', 'Patient reviews'],
                'patient-stories' => ['Video stories', 'Written stories by procedure', 'Google reviews widget', 'Stories by profession'],
            ];
            if (isset($unusedSections[$slug])) {
                $skip = false;
                $clientCopy['blocks'] = array_values(array_filter($clientCopy['blocks'], static function ($block) use ($unusedSections, $slug, &$skip) {
                    if (($block['type'] ?? '') === 'heading' && ($block['level'] ?? 2) === 2) {
                        $skip = in_array($block['text'], $unusedSections[$slug], true);
                    }
                    return !$skip;
                }));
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
