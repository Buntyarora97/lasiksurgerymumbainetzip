<?php
$documentCopy = $documentCopy ?? [];
$blocks = array_merge(
    is_array($documentCopy['blocks'] ?? null) ? $documentCopy['blocks'] : [],
    is_array($documentCopy['supplementary_blocks'] ?? null) ? $documentCopy['supplementary_blocks'] : []
);
$splitInlineLists = $splitInlineLists ?? false;
// Do not display headings whose sole source content is a held CONFIRM note.
$groups = [];
$group = [];
foreach ($blocks as $block) {
    if (($block['type'] ?? '') === 'heading' && ($block['level'] ?? 2) === 2) {
        if ($group) $groups[] = $group;
        $group = [];
    }
    $group[] = $block;
}
if ($group) $groups[] = $group;
$blocks = [];
foreach ($groups as $group) {
    if (count($group) === 1 && ($group[0]['type'] ?? '') === 'heading') continue;
    array_push($blocks, ...$group);
}
$currentSlug = (string)($documentCopy['slug'] ?? '');
$currentSlug = [
    'blade-free-lasik-mumbai' => 'femto-lasik',
    'contoura-vision-mumbai' => 'contoura-vision',
    'icl-surgery-mumbai' => 'icl-surgery',
    'prk-eye-surgery-mumbai' => 'prk-trans-prk',
    'smile-eye-surgery-mumbai' => 'smile-eye-surgery',
][$currentSlug] ?? $currentSlug;

$treatmentTargets = [
    'Full details' => 'pre-lasik-evaluation',
    'Goregaon' => 'lasik-surgery-goregaon',
    'Kandivali' => 'lasik-surgery-kandivali',
    'Borivali' => 'lasik-surgery-borivali',
    'Andheri' => 'lasik-surgery-andheri',
    'More on Dr. Rohit Modi' => 'dr-rohit-modi',
    'Possible symptoms after LASIK, explained' => 'after-lasik-symptoms',
    'Full pre-LASIK evaluation' => 'pre-lasik-evaluation',
    'Full recovery and warning-signs guide' => 'lasik-recovery-aftercare',
    'Book Your Pre-LASIK Evaluation' => 'book-appointment',
    'Full LASIK guide' => 'lasik-eye-surgery',
    'Full cost breakdown' => 'lasik-surgery-cost-mumbai',
    'take the 2-minute eligibility check' => 'am-i-eligible-for-lasik',
    'Compare all treatment types' => 'lasik-types',
    'More' => 'lasik-for-defence-police-pilots',
    'Full procedure-by-procedure cost breakdown' => 'lasik-surgery-cost-mumbai',
    'Full Femto LASIK page' => 'femto-lasik',
    'Full Contoura Vision page' => 'contoura-vision',
    'Full SMILE page' => 'smile-eye-surgery',
    'Full ICL page' => 'icl-surgery',
    'LASIK vs ICL compared' => 'lasik-vs-icl',
    'More on RLE' => 'refractive-lens-exchange',
    'More on presbyopia' => 'presbyopia-treatment',
    'Full cost comparison' => 'lasik-surgery-cost-mumbai',
    'Compare all types' => 'lasik-types',
    'Compare all LASIK types' => 'lasik-types',
    'Full recovery and aftercare guide' => 'lasik-recovery-aftercare',
    'Full risks and side effects page' => 'lasik-side-effects-risks',
    'Full Femto LASIK cost breakdown' => 'femto-lasik-cost-mumbai',
    'Full Contoura Vision cost breakdown' => 'contoura-vision-cost-mumbai',
    'Full SMILE cost breakdown' => 'smile-eye-surgery-cost-mumbai',
    'Full ICL cost breakdown' => 'icl-surgery-cost-mumbai',
    'More about Dr. Shraddha Sureka Modi' => 'dr-shraddha-sureka-modi',
    'Full Contoura vs SMILE comparison' => 'contoura-vs-smile',
    'Full LASIK vs ICL comparison' => 'lasik-vs-icl',
    'See all FAQs' => 'faq',
    'Femto LASIK' => 'femto-lasik',
    'Contoura Vision' => 'contoura-vision',
    'ICL surgery' => 'icl-surgery',
    'PRK / Trans-PRK' => 'prk-trans-prk',
    'SMILE eye surgery' => 'smile-eye-surgery',
    'SMILE' => 'smile-eye-surgery',
    'Refractive Lens Exchange' => 'refractive-lens-exchange',
    'Presbyopia treatment' => 'presbyopia-treatment',
    'Types of LASIK' => 'lasik-types',
    'LASIK vs Contoura vs ICL' => 'lasik-vs-contoura-vs-icl',
    'LASIK vs glasses vs contact lenses' => 'lasik-vs-glasses-vs-contact-lenses',
    'Femto LASIK vs Contoura Vision' => 'femto-lasik-vs-contoura-vision',
    'Contoura vs SMILE' => 'contoura-vs-smile',
    'LASIK vs SMILE' => 'lasik-vs-smile',
    'LASIK vs ICL' => 'lasik-vs-icl',
    'LASIK vs PRK' => 'lasik-vs-prk',
    'LASIK Eye Surgery Guide' => 'lasik-eye-surgery',
    'Eligibility Check' => 'am-i-eligible-for-lasik',
    'Pre-LASIK Evaluation' => 'pre-lasik-evaluation',
    'Recovery and Aftercare' => 'lasik-recovery-aftercare',
    'Cost Guide' => 'lasik-surgery-cost-mumbai',
    'Contact the Clinic' => 'contact',
    'Book an Appointment' => 'book-appointment',
    'ICL' => 'icl-surgery',
    'PRK' => 'prk-trans-prk',
];

$actionHref = static function (string $label) use ($currentSlug): string {
    $lower = mb_strtolower($label, 'UTF-8');
    if (str_contains($lower, 'start the 2-minute')) return '#eligibility-quiz';
    if (str_contains($lower, 'whatsapp')) return whatsapp_url('LASIK evaluation');
    if (str_contains($lower, 'direction')) return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode('Sentra Eye Hospital Malad East Mumbai');
    if (str_contains($lower, 'eligibility')) return $currentSlug === 'am-i-eligible-for-lasik' ? '#eligibility-quiz' : url('am-i-eligible-for-lasik');
    if (str_contains($lower, 'book')) return url('book-appointment');
    if (str_contains($lower, 'pre-lasik') || str_contains($lower, 'evaluation')) return url('pre-lasik-evaluation');
    if (str_contains($lower, 'cost') || str_contains($lower, 'quote')) return url('lasik-surgery-cost-mumbai');
    if (str_contains($lower, 'contact') || str_contains($lower, 'call') || str_contains($lower, 'talk')) return url('contact');
    if (str_contains($lower, 'appointment') || str_contains($lower, 'book')) return url('book-appointment');
    return url('book-lasik-evaluation');
};

$renderInline = static function (string $text) use ($treatmentTargets, $currentSlug, $actionHref): string {
    $parts = preg_split('/(\[[^\]]+\])/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
    $html = '';
    foreach ($parts as $part) {
        if (preg_match('/^(\s*)\[([^\]]+)\](\s*)$/u', $part, $match)) {
            $label = trim($match[2]);
            $html .= e($match[1]) . '<a class="treatment-inline-action" href="' . e($actionHref($label)) . '">' . e($label) . '</a>' . e($match[3]);
            continue;
        }

        $sourceHtml = FinalDocument::html($currentSlug, $part);
        if ($sourceHtml !== e($part)) {
            $html .= $sourceHtml;
            continue;
        }
        $names = array_keys($treatmentTargets);
        usort($names, static fn(string $a, string $b): int => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'));
        $targetPattern = '(?:' . implode('|', array_map(static fn(string $name): string => preg_quote($name, '/'), $names)) . ')';
        $pattern = '/(→\s*' . $targetPattern . '|' . $targetPattern . '\s*→)/iu';
        $segments = preg_split($pattern, $part, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if ($segments === false) {
            $html .= e($part);
            continue;
        }
        foreach ($segments as $segment) {
            $targetName = null;
            foreach ($names as $name) {
                if (preg_match('/' . preg_quote($name, '/') . '/iu', $segment)) {
                    $targetName = $name;
                    break;
                }
            }
            if ($targetName === null || !str_contains($segment, '→')) {
                $html .= e($segment);
                continue;
            }
            $slug = $treatmentTargets[$targetName];
            if ($slug === $currentSlug) {
                $html .= e($segment);
                continue;
            }
            $label = trim(str_replace('→', '', $segment));
            $arrowBefore = preg_match('/^\s*→/u', $segment) === 1;
            $arrowAfter = preg_match('/→\s*$/u', $segment) === 1;
            $link = '<a href="' . e(url($slug)) . '">' . e($label) . '</a>';
            $html .= $arrowBefore ? '→ ' . $link : ($arrowAfter ? $link . ' →' : e($segment));
        }
    }
    return $html;
};

$renderListItems = static function ($items) use ($renderInline): void {
    if (!is_array($items) || $items === []) return;
    echo '<ul class="treatment-list">';
    foreach ($items as $item) {
        $text = is_array($item) ? (string)($item['text'] ?? $item['value'] ?? '') : (string)$item;
        echo '<li>' . $renderInline($text) . '</li>';
    }
    echo '</ul>';
};

$headingId = static function (string $heading): string {
    $id = strtolower(trim($heading));
    $id = preg_replace('/[^a-z0-9]+/', '-', $id) ?? '';
    return trim($id, '-') ?: 'treatment-section';
};
$sectionKind = static function (string $heading): string {
    $heading = mb_strtolower($heading, 'UTF-8');
    return match (true) {
        str_contains($heading, 'faq') || str_contains($heading, 'question') => 'faq',
        str_contains($heading, 'compare') || str_contains($heading, 'comparison') || str_contains($heading, ' vs ') || str_contains($heading, 'at a glance') => 'compare',
        str_contains($heading, 'risk') || str_contains($heading, 'side effect') || str_contains($heading, 'not suitable') || str_contains($heading, 'limitation') => 'caution',
        str_contains($heading, 'cost') || str_contains($heading, 'price') || str_contains($heading, 'insurance') || str_contains($heading, 'payment') => 'practical',
        str_contains($heading, 'step') || str_contains($heading, 'procedure') || str_contains($heading, 'recovery') || str_contains($heading, 'aftercare') || str_contains($heading, 'timeline') => 'process',
        str_contains($heading, 'eligib') || str_contains($heading, 'candidate') || str_contains($heading, 'screen') || str_contains($heading, 'evaluation') || str_contains($heading, 'test') => 'screening',
        default => 'narrative',
    };
};

$sectionOpen = false;
$inFaqSection = false;
$faqOpen = false;
$faqIndex = 0;
$count = count($blocks);
for ($index = 0; $index < $count; $index++):
    $block = $blocks[$index];
    $type = (string)($block['type'] ?? '');
    $text = (string)($block['text'] ?? '');

    if ($type === 'heading') {
        if ($faqOpen) {
            echo '</div></details>';
            $faqOpen = false;
        }
        $level = (int)($block['level'] ?? 2);
        if ($level === 2) {
            if ($sectionOpen) echo '</section>';
            $sectionOpen = true;
            $inFaqSection = preg_match('/faq|frequently asked|common questions/i', $text) === 1;
            $id = (string)($block['id'] ?? $headingId($text));
            echo '<section class="treatment-section treatment-section--' . e($sectionKind($text)) . '" id="' . e($id) . '"><h2>' . e($text) . '</h2>';
        } elseif ($inFaqSection && $level >= 3) {
            $faqIndex++;
            echo '<details class="treatment-faq"><summary><span class="treatment-faq-count">' . e((string)$faqIndex) . '</span><span>' . e($text) . '</span></summary><div class="treatment-faq-answer">';
            $faqOpen = true;
        } else {
            echo '<h3>' . e($text) . '</h3>';
        }
        continue;
    }

    if (in_array($type, ['faq', 'faq_item', 'faq-item'], true)) {
        $question = (string)($block['question'] ?? $block['text'] ?? '');
        $answer = (string)($block['answer'] ?? '');
        if ($question !== '' && $answer !== '') {
            $faqIndex++;
            echo '<details class="treatment-faq"><summary><span class="treatment-faq-count">' . e((string)$faqIndex) . '</span><span>' . e($question) . '</span></summary><div class="treatment-faq-answer"><p>' . $renderInline($answer) . '</p></div></details>';
        }
        continue;
    }

    if ($type === 'external_link') {
        $referenceUrl = (string)($block['url'] ?? '');
        if (filter_var($referenceUrl, FILTER_VALIDATE_URL) && str_starts_with($referenceUrl, 'https://')) {
            echo '<p class="treatment-reference"><a href="' . e($referenceUrl) . '" target="_blank" rel="noopener noreferrer">' . e($text !== '' ? $text : 'Further reading') . '</a></p>';
        }
        continue;
    }

    if (in_array($type, ['unordered_list', 'bullet_list', 'bullets', 'list'], true)) {
        $items = $block['items'] ?? $block['values'] ?? [];
        if (($block['style'] ?? '') === 'ordered' || ($block['ordered'] ?? false)) {
            echo '<ol class="treatment-list treatment-list--ordered">';
            foreach ((array)$items as $item) {
                $itemText = is_array($item) ? (string)($item['text'] ?? $item['value'] ?? '') : (string)$item;
                echo '<li>' . $renderInline($itemText) . '</li>';
            }
            echo '</ol>';
        } else {
            $renderListItems($items);
        }
        continue;
    }

    if ($type === 'ordered_list') {
        echo '<ol class="treatment-list treatment-list--ordered">';
        foreach ((array)($block['items'] ?? []) as $item) {
            $itemText = is_array($item) ? (string)($item['text'] ?? $item['value'] ?? '') : (string)$item;
            echo '<li>' . $renderInline($itemText) . '</li>';
        }
        echo '</ol>';
        continue;
    }

    if ($type === 'paragraph') {
        if ($splitInlineLists && substr_count($text, ' - ') >= 2) {
            $items = explode(' - ', $text);
            echo '<p>' . $renderInline(array_shift($items)) . '</p>';
            $renderListItems($items);
            continue;
        }
        if ($inFaqSection && preg_match('/^\s*(\d+)[.)]\s+(.*?\?)\s+(.+)$/us', $text, $match)) {
            echo '<details class="treatment-faq"><summary><span class="treatment-faq-count" aria-hidden="true">' . e($match[1]) . '</span><span>' . e($match[2]) . '</span></summary><div class="treatment-faq-answer"><p>' . $renderInline($match[3]) . '</p></div></details>';
            continue;
        }
        if (($block['style'] ?? '') === 'Compact' && !preg_match('/^\s*\d+[.)]\s+/u', $text)) {
            $items = [$text];
            while ($index + 1 < $count && ($blocks[$index + 1]['type'] ?? '') === 'paragraph' && ($blocks[$index + 1]['style'] ?? '') === 'Compact' && !preg_match('/^\s*\d+[.)]\s+/u', $blocks[$index + 1]['text'])) {
                $items[] = $blocks[++$index]['text'];
            }
            $renderListItems($items);
            continue;
        }
        // Keep source-ordered numbered and bullet paragraphs as real HTML lists.
        if (preg_match('/^\s*(\d+)[.)]\s+(.*)$/us', $text, $match)) {
            echo '<ol class="treatment-list treatment-list--ordered"><li>' . $renderInline($match[2]) . '</li>';
            while ($index + 1 < $count && ($blocks[$index + 1]['type'] ?? '') === 'paragraph' && preg_match('/^\s*\d+[.)]\s+/u', (string)($blocks[$index + 1]['text'] ?? ''))) {
                $index++;
                $itemText = preg_replace('/^\s*\d+[.)]\s+/u', '', (string)$blocks[$index]['text']) ?? (string)$blocks[$index]['text'];
                echo '<li>' . $renderInline($itemText) . '</li>';
            }
            echo '</ol>';
            continue;
        }
        if (preg_match('/^\s*[-•*]\s+(.*)$/us', $text, $match)) {
            echo '<ul class="treatment-list"><li>' . $renderInline($match[1]) . '</li>';
            while ($index + 1 < $count && ($blocks[$index + 1]['type'] ?? '') === 'paragraph' && preg_match('/^\s*[-•*]\s+/u', (string)($blocks[$index + 1]['text'] ?? ''))) {
                $index++;
                $itemText = preg_replace('/^\s*[-•*]\s+/u', '', (string)$blocks[$index]['text']) ?? (string)$blocks[$index]['text'];
                echo '<li>' . $renderInline($itemText) . '</li>';
            }
            echo '</ul>';
            continue;
        }
        if ($inFaqSection && preg_match('/^\s*Q(?:uestion)?\s*:\s*(.+)$/iu', $text, $questionMatch) && isset($blocks[$index + 1]) && ($blocks[$index + 1]['type'] ?? '') === 'paragraph') {
            $answerText = (string)($blocks[$index + 1]['text'] ?? '');
            if (preg_match('/^\s*A(?:nswer)?\s*:\s*(.*)$/isu', $answerText, $answerMatch)) {
                $index++;
                $faqIndex++;
                echo '<details class="treatment-faq"><summary><span class="treatment-faq-count">' . e((string)$faqIndex) . '</span><span>' . e($questionMatch[1]) . '</span></summary><div class="treatment-faq-answer"><p>' . $renderInline($answerMatch[1]) . '</p></div></details>';
                continue;
            }
        }
        echo '<p>' . $renderInline($text) . '</p>';
        continue;
    }

    if ($type === 'table' && !empty($block['rows']) && is_array($block['rows'])) {
        $rows = $block['rows'];
        echo '<div class="treatment-table-wrap" tabindex="0" role="region" aria-label="Scrollable treatment information table"><table>';
        if (!empty($rows[0])) {
            echo '<thead><tr>';
            foreach ($rows[0] as $cell) echo '<th scope="col">' . e((string)$cell) . '</th>';
            echo '</tr></thead>';
        }
        if (count($rows) > 1) {
            echo '<tbody>';
            foreach (array_slice($rows, 1) as $row) {
                echo '<tr>';
                foreach ($row as $cellIndex => $cell) {
                    echo $cellIndex === 0 ? '<th scope="row">' . $renderInline((string)$cell) . '</th>' : '<td>' . $renderInline((string)$cell) . '</td>';
                }
                echo '</tr>';
            }
            echo '</tbody>';
        }
        echo '</table></div>';
        continue;
    }
endfor;
if ($faqOpen) echo '</div></details>';
if ($sectionOpen) echo '</section>';

$related = $documentCopy['related_links'] ?? [];
if (is_array($related) && $related !== []):
    $relatedItems = [];
    foreach ($related as $target) {
        $targetSlug = trim((string)($target['slug'] ?? ''), '/');
        if ($targetSlug === '' || $targetSlug === $currentSlug) continue;
        $relatedItems[] = ['label' => (string)($target['label'] ?? str_replace('-', ' ', $targetSlug)), 'slug' => $targetSlug];
    }
    if ($relatedItems !== []):
?>
<nav class="treatment-related" aria-label="Related treatment guides">
  <h2>Related treatment guides</h2>
  <ul><?php foreach ($relatedItems as $item): ?><li><a href="<?= e(url($item['slug'])) ?>"><?= e($item['label']) ?><span aria-hidden="true">→</span></a></li><?php endforeach; ?></ul>
</nav>
<?php
    endif;
endif;
render('components/confirmation-fields', ['fields' => $documentCopy['confirmation_fields'] ?? []]);
?>
