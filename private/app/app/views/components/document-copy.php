<?php
$documentCopy = $documentCopy ?? [];
$blocks = $blocks ?? $documentCopy['blocks'] ?? [];
$supplementaryBlocks = $documentCopy['supplementary_blocks'] ?? [];
if (is_array($supplementaryBlocks) && $supplementaryBlocks !== []) {
    $blocks = array_merge($blocks, $supplementaryBlocks);
}
$currentSlug = $documentCopy['slug'] ?? '';
$displayBlocks = [];
$pendingSection = null;
$pendingContent = [];
$flushSection = static function () use (&$displayBlocks, &$pendingSection, &$pendingContent): void {
    if ($pendingSection !== null && $pendingContent !== []) {
        $displayBlocks[] = $pendingSection;
        array_push($displayBlocks, ...$pendingContent);
    }
    $pendingSection = null;
    $pendingContent = [];
};
foreach ($blocks as $block) {
    if (($block['type'] ?? '') === 'paragraph' && public_copy_text((string)($block['text'] ?? '')) === '') continue;
    if (in_array($block['type'] ?? '', ['editorial_note', 'editorial-note'], true)) continue;
    if (($block['type'] ?? '') === 'heading' && (int)($block['level'] ?? 2) === 2) {
        $flushSection();
        $pendingSection = $block;
    } elseif ($pendingSection !== null) {
        $pendingContent[] = $block;
    } else {
        $displayBlocks[] = $block;
    }
}
$flushSection();
$listBlocks = [];
for ($index = 0; $index < count($displayBlocks); $index++) {
    $block = $displayBlocks[$index];
    if (($block['type'] ?? '') === 'paragraph' && preg_match('/^\\s*\\d+[.)]\\s+/', (string)($block['text'] ?? ''))) {
        $items = [];
        while ($index < count($displayBlocks)) {
            $candidate = $displayBlocks[$index];
            if (($candidate['type'] ?? '') !== 'paragraph' || !preg_match('/^\\s*\\d+[.)]\\s+/', (string)($candidate['text'] ?? ''))) break;
            $items[] = preg_replace('/^\\s*\\d+[.)]\\s+/', '', $candidate['text']);
            $index++;
        }
        $index--;
        $listBlocks[] = ['type' => 'ordered_list', 'items' => $items];
    } else {
        $listBlocks[] = $block;
    }
}
$displayBlocks = $listBlocks;
$linkTargets = [];
$addLinks = static function (array $items) use (&$linkTargets, $currentSlug): void {
    foreach ($items as [$label, $slug]) {
        $route = $slug === '/' ? '' : trim($slug, '/');
        if ($route === $currentSlug) continue;
        $href = $slug === '/' ? url('/') : url($slug);
        $key = rtrim($href, '/') ?: '/';
        $linkTargets[$key] = ['label' => $label, 'url' => $href];
    }
};
if (!empty($documentCopy['related_links'])) {
    foreach ($documentCopy['related_links'] as $target) {
        $slug = $target['slug'] ?? '';
        if ($slug === '' || $slug === $currentSlug) continue;
        $href = $slug === '/' ? url('/') : url($slug);
        $key = rtrim($href, '/') ?: '/';
        $linkTargets[$key] = [
            'label' => $target['label'] ?? trim($slug, '/'),
            'url' => $href,
        ];
    }
} else {
$requiredLinks = mb_strtolower((string)($documentCopy['interlinking'] ?? ''), 'UTF-8');
$coreTreatments = [
    ['Femto LASIK', 'femto-lasik'],
    ['Contoura Vision', 'contoura-vision'],
    ['SMILE', 'smile-eye-surgery'],
    ['ICL surgery', 'icl-surgery'],
];
if (str_contains($requiredLinks, 'core treatment') || str_contains($requiredLinks, 'treatment page')) {
    $addLinks($coreTreatments);
}
if (str_contains($requiredLinks, 'all treatment pages')) {
    $addLinks([
        ['PRK / Trans-PRK', 'prk-trans-prk'],
        ['Refractive Lens Exchange', 'refractive-lens-exchange'],
        ['SILK surgery', 'silk-eye-surgery'],
    ]);
}
$linkRules = [
    'home' => [['Home', '/']],
    'lasik guide' => [['LASIK Eye Surgery Guide', 'lasik-eye-surgery']],
    'types of lasik' => [['Types of LASIK', 'lasik-types']],
    'cost hub' => [['LASIK Cost Guide', 'lasik-surgery-cost-mumbai']],
    'all 5 cost sub-pages' => [
        ['Contoura Cost', 'contoura-vision-cost-mumbai'],
        ['Femto LASIK Cost', 'femto-lasik-cost-mumbai'],
        ['SMILE Cost', 'smile-eye-surgery-cost-mumbai'],
        ['ICL Cost', 'icl-surgery-cost-mumbai'],
        ['Cost Calculator', 'lasik-cost-calculator'],
    ],
    'emi page' => [['EMI and Insurance', 'lasik-emi-insurance']],
    'calculator' => [['Cost Calculator', 'lasik-cost-calculator']],
    'doctor page' => [['Dr. Shraddha Sureka Modi', 'dr-shraddha-sureka-modi']],
    'doctors' => [['Our Doctors', 'our-doctors']],
    'dr. rohit modi' => [['Dr. Rohit Modi', 'dr-rohit-modi']],
    'eligibility quiz' => [['LASIK Eligibility Check', 'am-i-eligible-for-lasik']],
    'eligibility' => [['LASIK Eligibility Check', 'am-i-eligible-for-lasik']],
    'malad location' => [['LASIK in Malad', 'lasik-surgery-malad']],
    'patient stories' => [['Patient Stories', 'patient-stories']],
    'contoura cost' => [['Contoura Vision Cost', 'contoura-vision-cost-mumbai']],
    'contoura vs smile' => [['Contoura vs SMILE', 'contoura-vs-smile']],
    'femto vs contoura' => [['Femto LASIK vs Contoura', 'femto-lasik-vs-contoura-vision']],
    'astigmatism page' => [['Astigmatism Guide', 'conditions/astigmatism']],
    'smile cost' => [['SMILE Cost', 'smile-eye-surgery-cost-mumbai']],
    'lasik vs smile' => [['LASIK vs SMILE', 'lasik-vs-smile']],
    'defence page' => [['LASIK for Defence and Police', 'lasik-for-defence-police-pilots']],
    'dry eye page' => [['Dry Eye Treatment', 'dry-eye-treatment']],
    'icl cost' => [['ICL Surgery Cost', 'icl-surgery-cost-mumbai']],
    'lasik vs icl' => [['LASIK vs ICL', 'lasik-vs-icl']],
    'high myopia' => [['High Myopia Guide', 'conditions/high-myopia']],
    'thin cornea' => [['Thin Cornea Guide', 'conditions/thin-cornea']],
    'pre-lasik evaluation' => [['Pre-LASIK Evaluation', 'pre-lasik-evaluation']],
    'contact lens blog' => [['LASIK Education Blog', 'blog']],
    'recovery blogs' => [['LASIK Education Blog', 'blog']],
    'after-lasik symptoms' => [['Symptoms After LASIK', 'after-lasik-symptoms']],
    'recovery' => [['Recovery and Aftercare', 'lasik-recovery-aftercare']],
    'contact' => [['Contact the Clinic', 'contact']],
    'book appointment' => [['Book an Appointment', 'book-appointment']],
    'rle' => [['Refractive Lens Exchange', 'refractive-lens-exchange']],
    'hindi page' => [['Hindi LASIK Guide', 'hi/lasik-surgery-mumbai']],
    'technology' => [['Technology', 'technology']],
    'icl' => [['ICL Surgery', 'icl-surgery']],
    'smile' => [['SMILE Surgery', 'smile-eye-surgery']],
    'contoura' => [['Contoura Vision', 'contoura-vision']],
    'femto' => [['Femto LASIK', 'femto-lasik']],
    'prk' => [['PRK / Trans-PRK', 'prk-trans-prk']],
];
foreach ($linkRules as $phrase => $links) {
    if (str_contains($requiredLinks, $phrase)) $addLinks($links);
}
if (str_contains($requiredLinks, 'every page via category links')) {
    $addLinks([
        ['Home', '/'], ['LASIK Eye Surgery Guide', 'lasik-eye-surgery'],
        ['Types of LASIK', 'lasik-types'], ['LASIK Cost Guide', 'lasik-surgery-cost-mumbai'],
        ['Pre-LASIK Evaluation', 'pre-lasik-evaluation'], ['Eligibility Check', 'am-i-eligible-for-lasik'],
        ['Recovery Guide', 'lasik-recovery-aftercare'], ['Side Effects and Risks', 'lasik-side-effects-risks'],
        ['Our Doctors', 'our-doctors'], ['Patient Stories', 'patient-stories'],
        ['Contact', 'contact'],
    ]);
}
}
$actionHref = static function (string $label): string {
    $lower = mb_strtolower($label, 'UTF-8');
    if (str_contains($lower, 'whatsapp')) return whatsapp_url(str_contains($lower, 'quote') ? 'LASIK cost quote' : 'LASIK evaluation');
    if (str_contains($lower, 'eligibility')) return url('am-i-eligible-for-lasik');
    if (str_contains($lower, 'pre-lasik')) return url('pre-lasik-evaluation');
    if (str_contains($lower, 'cornea evaluation')) return url('book-lasik-evaluation');
    if (str_contains($lower, 'direction')) return url('contact-us');
    if (str_contains($lower, 'story')) return url('contact-us');
    if (str_contains($lower, 'quote') || str_contains($lower, 'cost')) return url('lasik-surgery-cost-mumbai');
    if (str_contains($lower, 'start the 2-minute')) return '#eligibility-quiz';
    return url('book-lasik-evaluation');
};
$renderParagraph = static function (string $text) use ($actionHref, $currentSlug): void {
    $parts = preg_split('/(\\[[^\\]]+\\])/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
    $hasOnlyActions = trim($text) !== '' && count(array_filter($parts, static fn($part) => trim($part) !== '' && !preg_match('/^\\[[^\\]]+\\]$/', trim($part)))) === 0;
    echo '<p' . ($hasOnlyActions ? ' class="doc-copy-actions"' : '') . '>';
    foreach ($parts as $part) {
        if (preg_match('/^\\[([^\\]]+)\\]$/', trim($part), $match)) {
            $label = trim($match[1]);
            echo '<a class="text-link" href="' . e($actionHref($label)) . '">' . e($label) . '</a> ';
        } else {
            echo nl2br(FinalDocument::html($currentSlug, $part), false);
        }
    }
    echo '</p>';
};
$sectionOpen = false;
$sectionVariant = static function (string $heading): string {
    $heading = mb_strtolower($heading, 'UTF-8');
    return match (true) {
        str_contains($heading, 'faq') || str_contains($heading, 'questions') => 'questions',
        str_contains($heading, 'compare') || str_contains($heading, 'comparison') || str_contains($heading, ' vs ') || str_contains($heading, 'at a glance') || str_contains($heading, 'by procedure') => 'comparison',
        str_contains($heading, 'cost') || str_contains($heading, 'price') || str_contains($heading, 'quote') || str_contains($heading, 'emi') || str_contains($heading, 'insurance') || str_contains($heading, 'package') => 'cost',
        str_contains($heading, 'risk') || str_contains($heading, 'side effect') || str_contains($heading, 'complication') || str_contains($heading, 'red flag') || str_contains($heading, 'avoid') || str_contains($heading, 'disqualif') || str_contains($heading, 'not suitable') => 'caution',
        str_contains($heading, 'step') || str_contains($heading, 'procedure') || str_contains($heading, 'timeline') || str_contains($heading, 'recovery') || str_contains($heading, 'aftercare') || str_contains($heading, 'how ') || str_contains($heading, 'day ') => 'process',
        str_contains($heading, 'eligib') || str_contains($heading, 'candidate') || str_contains($heading, 'screen') || str_contains($heading, 'test') || str_contains($heading, 'evaluation') || str_contains($heading, 'checklist') || str_contains($heading, 'who ') => 'screening',
        str_contains($heading, 'doctor') || str_contains($heading, 'surgeon') || str_contains($heading, 'profile') || str_contains($heading, 'qualification') || str_contains($heading, 'experience') || str_contains($heading, 'team') || str_contains($heading, 'approach') => 'people',
        str_starts_with($heading, 'what is') || str_contains($heading, 'explained') => 'feature',
        str_contains($heading, 'standard lasik') || str_contains($heading, 'femto') || str_contains($heading, 'contoura') || str_contains($heading, 'smile') || str_contains($heading, 'prk') || str_contains($heading, 'icl') || str_contains($heading, 'silk') || str_contains($heading, 'rle') || str_contains($heading, 'blade-based') || str_contains($heading, 'blade-free') => 'procedure',
        default => 'narrative',
    };
};
$extraSectionClass = trim((string)($sectionClass ?? ''));
?>
<?php foreach ($displayBlocks as $block): ?>
  <?php if (($block['type'] ?? '') === 'heading' && (int)($block['level'] ?? 2) === 2): ?>
    <?php if ($sectionOpen): ?></section><?php endif; ?>
    <?php $kind = $sectionVariant((string)($block['text'] ?? '')); $classes = 'doc-copy-section doc-copy-section--' . $kind . ($extraSectionClass !== '' ? ' ' . $extraSectionClass : ''); ?>
    <section class="<?= e($classes) ?>"><h2><?= e($block['text'] ?? '') ?></h2>
    <?php $sectionOpen = true; ?>
  <?php elseif (($block['type'] ?? '') === 'heading'): ?>
    <h3><?= e($block['text'] ?? '') ?></h3>
  <?php elseif (($block['type'] ?? '') === 'ordered_list'): ?>
    <ol><?php foreach ($block['items'] as $item): ?><li><?= FinalDocument::html($currentSlug, $item) ?></li><?php endforeach; ?></ol>
  <?php elseif (($block['type'] ?? '') === 'paragraph'): ?>
    <?php if (!empty($block['literal_source_note'])): ?>
      <p><?= FinalDocument::html($currentSlug, (string)($block['text'] ?? '')) ?></p>
    <?php else: ?>
      <?php $renderParagraph((string)($block['text'] ?? '')); ?>
    <?php endif; ?>
  <?php elseif (($block['type'] ?? '') === 'external_link' && filter_var($block['url'] ?? null, FILTER_VALIDATE_URL) && str_starts_with((string)$block['url'], 'https://')): ?>
    <p class="doc-copy-reference"><a href="<?= e($block['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($block['text'] ?? 'Further reading') ?></a></p>
  <?php elseif (($block['type'] ?? '') === 'table' && !empty($block['rows'])): ?>
    <?php $rows = $block['rows']; ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable information table">
      <table>
        <?php if (!empty($rows[0])): ?><thead><tr><?php foreach ($rows[0] as $cell): ?><th scope="col"><?= e($cell) ?></th><?php endforeach; ?></tr></thead><?php endif; ?>
        <?php if (count($rows) > 1): ?><tbody><?php foreach (array_slice($rows, 1) as $row): ?><tr><?php foreach ($row as $index => $cell): ?><?= $index === 0 ? '<th scope="row">' . FinalDocument::html($currentSlug, $cell) . '</th>' : '<td>' . FinalDocument::html($currentSlug, $cell) . '</td>' ?><?php endforeach; ?></tr><?php endforeach; ?></tbody><?php endif; ?>
      </table>
    </div>
  <?php endif; ?>
<?php endforeach; ?>
<?php if ($sectionOpen): ?></section><?php endif; ?>
<?php if ($linkTargets): ?>
  <nav class="doc-copy-related" id="related-pages" aria-label="Related pages">
    <h2>Related pages</h2>
    <div class="doc-copy-related-window">
      <div class="doc-copy-related-track">
        <ul class="doc-copy-related-list"><?php foreach ($linkTargets as $target): ?><li><a href="<?= e($target['url']) ?>"><?= e($target['label']) ?></a></li><?php endforeach; ?></ul>
        <?php for ($duplicate = 0; $duplicate < 3; $duplicate++): ?>
          <ul class="doc-copy-related-list doc-copy-related-list--duplicate" aria-hidden="true" inert><?php foreach ($linkTargets as $target): ?><li><span><?= e($target['label']) ?></span></li><?php endforeach; ?></ul>
        <?php endfor; ?>
      </div>
    </div>
  </nav>
<?php endif; ?>
