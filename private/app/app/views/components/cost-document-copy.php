<?php
$documentCopy = $documentCopy ?? [];
$blocks = array_merge(
    is_array($documentCopy['blocks'] ?? null) ? $documentCopy['blocks'] : [],
    is_array($documentCopy['supplementary_blocks'] ?? null) ? $documentCopy['supplementary_blocks'] : []
);
$currentSlug = trim((string)($documentCopy['slug'] ?? ''), '/');
$sectionOpen = false;
$sectionKind = 'narrative';

$costSectionKind = static function (string $heading): string {
    $heading = mb_strtolower($heading, 'UTF-8');
    return match (true) {
        str_contains($heading, 'faq') || str_contains($heading, 'question') => 'faq',
        str_contains($heading, 'red flag') || str_contains($heading, 'avoid') || str_contains($heading, 'warning') => 'caution',
        str_contains($heading, 'compare') || str_contains($heading, 'comparison') || str_contains($heading, ' vs ') => 'comparison',
        str_contains($heading, 'package') || str_contains($heading, 'inclusion') => 'package-inclusions',
        str_contains($heading, 'procedure cost') || str_contains($heading, 'price by') || str_contains($heading, 'cost table') => 'procedure-costs',
        str_contains($heading, 'cost') || str_contains($heading, 'price') || str_contains($heading, 'estimate') || str_contains($heading, 'quote') => 'cost-overview',
        str_contains($heading, 'insurance') || str_contains($heading, 'emi') || str_contains($heading, 'payment') => 'payment-guidance',
        default => 'narrative',
    };
};

$inlineTargets = [
    'Contoura Vision cost' => url('contoura-vision-cost-mumbai'),
    'Contoura cost' => url('contoura-vision-cost-mumbai'),
    'Contoura Vision' => url('contoura-vision-cost-mumbai'),
    'Femto LASIK cost' => url('femto-lasik-cost-mumbai'),
    'Femto LASIK price' => url('femto-lasik-cost-mumbai'),
    'Femto LASIK' => url('femto-lasik-cost-mumbai'),
    'Femto' => url('femto-lasik-cost-mumbai'),
    'SMILE surgery cost' => url('smile-eye-surgery-cost-mumbai'),
    'SMILE cost' => url('smile-eye-surgery-cost-mumbai'),
    'SMILE surgery' => url('smile-eye-surgery-cost-mumbai'),
    'SMILE' => url('smile-eye-surgery-cost-mumbai'),
    'ICL surgery cost' => url('icl-surgery-cost-mumbai'),
    'ICL cost' => url('icl-surgery-cost-mumbai'),
    'ICL surgery' => url('icl-surgery-cost-mumbai'),
    'ICL' => url('icl-surgery-cost-mumbai'),
    'LASIK cost calculator' => url('lasik-cost-calculator'),
    'cost calculator' => url('lasik-cost-calculator'),
    'EMI and insurance' => url('lasik-emi-insurance'),
    'EMI / insurance' => url('lasik-emi-insurance'),
    'EMI options' => url('lasik-emi-insurance'),
    'EMI' => url('lasik-emi-insurance'),
    'insurance and payment' => url('lasik-emi-insurance'),
    'frequently asked questions' => '#cost-faqs',
    'FAQs' => '#cost-faqs',
    'FAQ' => '#cost-faqs',
];
uksort($inlineTargets, static fn(string $a, string $b): int => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'));
$inlinePattern = '/(?<![\p{L}\p{N}])(' . implode('|', array_map(static fn(string $phrase): string => preg_quote($phrase, '/'), array_keys($inlineTargets))) . ')(?![\p{L}\p{N}])/iu';

$renderLinkedText = static function (string $text) use ($inlineTargets, $inlinePattern, $currentSlug): string {
    if ($text === 'See all FAQs →') {
        return '<a href="' . e(url('faq')) . '">' . e($text) . '</a>';
    }
    if (str_starts_with($text, 'Insurance: ')) {
        $label = 'Full breakdown →';
        return e(substr($text, 0, -strlen($label))) . '<a href="' . e(url('lasik-emi-insurance')) . '">' . e($label) . '</a>';
    }
    $text = str_replace('See full Contoura cost breakdown →', '[See full Contoura cost breakdown →]', $text);
    $parts = preg_split('/(\[[^\]]+\])/', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
    $rendered = '';
    foreach ($parts as $part) {
        if (preg_match('/^\[([^\]]+)\]$/u', trim($part), $match)) {
            $label = trim($match[1]);
            $lower = mb_strtolower($label, 'UTF-8');
            if (str_contains($lower, 'whatsapp')) {
                $href = whatsapp_url(str_contains($lower, 'quote') || str_contains($lower, 'cost') ? 'LASIK cost quote' : 'LASIK evaluation');
            } elseif (str_contains($lower, 'eligibility')) {
                $href = url('am-i-eligible-for-lasik');
            } elseif (str_contains($lower, 'pre-lasik')) {
                $href = url('pre-lasik-evaluation');
            } elseif (str_contains($lower, 'contoura cost breakdown')) {
                $href = url('contoura-vision-cost-mumbai');
            } elseif (str_contains($lower, 'quote') || str_contains($lower, 'cost')) {
                $href = url('book-lasik-evaluation');
            } else {
                $href = url('book-lasik-evaluation');
            }
            $rendered .= '<a class="cost-inline-action" href="' . e($href) . '">' . e($label) . '</a>';
            continue;
        }
        $sourceHtml = FinalDocument::html($currentSlug, $part);
        if ($sourceHtml !== e($part)) {
            $rendered .= $sourceHtml;
            continue;
        }
        $escaped = e($part);
        $rendered .= preg_replace_callback($inlinePattern, static function (array $match) use ($inlineTargets): string {
            $visible = $match[1];
            $href = '';
            foreach ($inlineTargets as $phrase => $target) {
                if (mb_strtolower($phrase, 'UTF-8') === mb_strtolower($visible, 'UTF-8')) {
                    $href = $target;
                    break;
                }
            }
            return '<a href="' . e($href) . '">' . e($visible) . '</a>';
        }, $escaped) ?? $escaped;
    }
    return $rendered;
};

$renderParagraph = static function (string $text) use ($renderLinkedText): void {
    echo '<p>' . nl2br($renderLinkedText($text), false) . '</p>';
};

$listMarker = static function (string $text): ?array {
    if (preg_match('/^\s*(\d+)[.)]\s+(.+)$/us', $text, $match)) {
        return ['ol', $match[2]];
    }
    if (preg_match('/^\s*[-–—•]\s+(.+)$/us', $text, $match)) {
        return ['ul', $match[1]];
    }
    return null;
};

$closeSection = static function () use (&$sectionOpen): void {
    if ($sectionOpen) {
        echo '</section>';
        $sectionOpen = false;
    }
};
?>
<div class="cost-document-copy">
  <?php for ($index = 0; $index < count($blocks); $index++): ?>
    <?php
    $block = $blocks[$index];
    $type = (string)($block['type'] ?? '');
    $text = (string)($block['text'] ?? '');
    ?>
    <?php if ($type === 'heading' && (int)($block['level'] ?? 2) === 2): ?>
      <?php $closeSection(); $sectionKind = $costSectionKind($text); ?>
      <section class="cost-section cost-section--<?= e($sectionKind) ?>"<?= $sectionKind === 'faq' ? ' id="cost-faqs"' : '' ?>>
        <h2><?= e($text) ?></h2>
      <?php $sectionOpen = true; ?>
    <?php elseif ($type === 'heading'): ?>
      <h3><?= e($text) ?></h3>
    <?php elseif ($type === 'paragraph' && $sectionKind === 'faq' && preg_match('/^\s*(\d+)[.)]\s+(.+)$/us', $text, $questionMatch)): ?>
      <?php
      $number = $questionMatch[1];
      $faqText = $questionMatch[2];
      $question = $faqText;
      $answer = '';
      if (preg_match('/^(.*?\?)(?:\s*)(.*)$/us', $faqText, $qaMatch)) {
          $question = trim($qaMatch[1]);
          $answer = trim($qaMatch[2]);
      }
      if ($answer === '' && isset($blocks[$index + 1]) && ($blocks[$index + 1]['type'] ?? '') === 'paragraph') {
          $nextText = (string)($blocks[$index + 1]['text'] ?? '');
          if (!preg_match('/^\s*\d+[.)]\s+/', $nextText) && trim($nextText) !== '') {
              $answer = $nextText;
              $index++;
          }
      }
      ?>
      <details class="cost-faq-item">
        <summary><span class="cost-faq-number" aria-hidden="true"><?= e($number) ?></span><span><?= $renderLinkedText($question) ?></span></summary>
        <?php if ($answer !== ''): ?><div class="cost-faq-answer"><p><?= nl2br($renderLinkedText($answer), false) ?></p></div><?php endif; ?>
      </details>
    <?php elseif ($type === 'paragraph' && $sectionKind !== 'faq' && $listMarker($text) !== null): ?>
      <?php
      $marker = $listMarker($text);
      $listType = $marker[0];
      $items = [$marker[1]];
      while (isset($blocks[$index + 1]) && ($blocks[$index + 1]['type'] ?? '') === 'paragraph') {
          $nextMarker = $listMarker((string)($blocks[$index + 1]['text'] ?? ''));
          if ($nextMarker === null || $nextMarker[0] !== $listType) break;
          $items[] = $nextMarker[1];
          $index++;
      }
      ?>
      <<?= $listType ?> class="cost-list"><?php foreach ($items as $item): ?><li><?= $renderLinkedText($item) ?></li><?php endforeach; ?></<?= $listType ?>>
    <?php elseif ($type === 'paragraph' && ($block['style'] ?? '') === 'Compact'): ?>
      <?php
      $items = [$text];
      while (isset($blocks[$index + 1]) && ($blocks[$index + 1]['type'] ?? '') === 'paragraph' && ($blocks[$index + 1]['style'] ?? '') === 'Compact') {
          $items[] = (string)$blocks[++$index]['text'];
      }
      ?>
      <ul class="cost-list"><?php foreach ($items as $item): ?><li><?= $renderLinkedText($item) ?></li><?php endforeach; ?></ul>
    <?php elseif ($type === 'paragraph'): ?>
      <?php $renderParagraph($text); ?>
    <?php elseif ($type === 'external_link'): ?>
      <?php
      $referenceUrl = (string)($block['url'] ?? '');
      if (filter_var($referenceUrl, FILTER_VALIDATE_URL) && str_starts_with($referenceUrl, 'https://')):
      ?>
        <p class="cost-reference"><a href="<?= e($referenceUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e($text !== '' ? $text : 'Further reading') ?></a></p>
      <?php endif; ?>
    <?php elseif ($type === 'table' && !empty($block['rows']) && is_array($block['rows'])): ?>
      <?php $rows = $block['rows']; ?>
      <div class="cost-table-wrap" tabindex="0" role="region" aria-label="Scrollable cost information table">
        <table>
          <?php if (!empty($rows[0]) && is_array($rows[0])): ?>
            <thead><tr><?php foreach ($rows[0] as $cell): ?><th scope="col"><?= e((string)$cell) ?></th><?php endforeach; ?></tr></thead>
          <?php endif; ?>
          <?php if (count($rows) > 1): ?>
            <tbody>
              <?php foreach (array_slice($rows, 1) as $rowIndex => $row): ?>
                <?php if (is_array($row)): ?><tr class="<?= $rowIndex % 2 === 1 ? 'cost-table-row--alternate' : '' ?>"><?php foreach ($row as $cellIndex => $cell): ?><?= (int)$cellIndex === 0 ? '<th scope="row">' . e((string)$cell) . '</th>' : '<td>' . e((string)$cell) . '</td>' ?><?php endforeach; ?></tr><?php endif; ?>
              <?php endforeach; ?>
            </tbody>
          <?php endif; ?>
        </table>
      </div>
    <?php endif; ?>
  <?php endfor; ?>
  <?php $closeSection(); ?>
  <?php if (!empty($documentCopy['related_links'])): ?>
    <nav class="cost-section cost-related" aria-label="Related pages">
      <h2>Related pages</h2>
      <ul class="cost-list"><?php foreach ($documentCopy['related_links'] as $target): ?><li><a href="<?= e(url($target['slug'])) ?>"><?= e($target['label']) ?></a></li><?php endforeach; ?></ul>
    </nav>
  <?php endif; ?>
  <?php render('components/confirmation-fields', ['fields' => $documentCopy['confirmation_fields'] ?? []]); ?>
</div>
