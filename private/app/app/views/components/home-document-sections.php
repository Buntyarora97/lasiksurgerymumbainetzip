<?php
$documentCopy = $documentCopy ?? [];
$sourceBlocks = array_merge(
    is_array($documentCopy['blocks'] ?? null) ? $documentCopy['blocks'] : [],
    is_array($documentCopy['supplementary_blocks'] ?? null) ? $documentCopy['supplementary_blocks'] : []
);
$introBlocks = [];
$sections = [];
$currentSection = null;
$flushSection = static function () use (&$sections, &$currentSection): void {
    if ($currentSection !== null && $currentSection['blocks'] !== []) {
        $sections[] = $currentSection;
    }
    $currentSection = null;
};
$sectionType = static function (string $heading): string {
    $heading = mb_strtolower($heading, 'UTF-8');
    return match (true) {
        str_contains($heading, 'why mumbai patients') => 'proof',
        str_contains($heading, 'which lasik') => 'treatments',
        str_contains($heading, 'meet your lasik surgeon') => 'doctor',
        str_contains($heading, 'two-surgeon') => 'team',
        str_contains($heading, 'eligib') => 'eligibility',
        str_contains($heading, 'cost') => 'cost',
        str_contains($heading, 'journey') => 'journey',
        str_contains($heading, 'recovery timeline') => 'recovery',
        str_contains($heading, 'patient stories') => 'stories',
        str_contains($heading, 'lasik vs glasses') => 'comparison',
        str_contains($heading, 'serving') => 'locality',
        str_contains($heading, 'faq') => 'faq',
        str_contains($heading, 'final cta') => 'final',
        default => 'narrative',
    };
};
$sectionIds = [
    'proof' => 'why-choose-sentra',
    'treatments' => 'treatment-options',
    'doctor' => 'meet-your-surgeon',
    'team' => 'two-surgeon-check',
    'eligibility' => 'home-eligibility',
    'cost' => 'home-cost',
    'journey' => 'home-journey',
    'recovery' => 'home-recovery-timeline',
    'stories' => 'patient-stories',
    'comparison' => 'lasik-vs-glasses',
    'locality' => 'service-area',
    'faq' => 'home-faqs',
    'final' => 'home-final-cta',
];

foreach ($sourceBlocks as $block) {
    if (($block['type'] ?? '') === 'heading' && (int)($block['level'] ?? 2) === 2) {
        $flushSection();
        $heading = trim((string)($block['text'] ?? ''));
        $currentSection = [
            'heading' => $heading,
            'type' => $sectionType($heading),
            'blocks' => [],
        ];
    } elseif ($currentSection !== null) {
        $currentSection['blocks'][] = $block;
    } else {
        $introBlocks[] = $block;
    }
}
$flushSection();

$renderDocumentBlocks = static function (array $blocks, string $slug): void {
    render('components/document-copy', [
        'documentCopy' => ['slug' => $slug, 'blocks' => []],
        'blocks' => $blocks,
    ]);
};
$renderHomeBlocks = static function (array $blocks, string $slug) use ($renderDocumentBlocks): void {
    $actions = [
        'Read Dr. Shraddha Sureka Modi’s full profile →' => [
            'label' => 'Read Dr. Shraddha Sureka Modi’s full profile',
            'path' => 'dr-shraddha-sureka-modi',
        ],
        'More on Dr. Rohit Modi’s retina expertise →' => [
            'label' => 'More on Dr. Rohit Modi’s retina expertise',
            'path' => 'https://drrohitmodieyesurgeon.com/',
        ],
        'Take the full 2-minute eligibility check →' => [
            'label' => 'Take the full 2-minute eligibility check',
            'path' => 'am-i-eligible-for-lasik',
        ],
        'See the full LASIK Cost in Mumbai breakdown →' => [
            'label' => 'See the full LASIK Cost in Mumbai breakdown',
            'path' => 'lasik-surgery-cost-mumbai',
        ],
        'Read patient stories →' => [
            'label' => 'Read patient stories',
            'path' => 'patient-stories',
        ],
        'See all FAQs →' => [
            'label' => 'See all FAQs',
            'path' => 'lasik-faqs',
        ],
    ];
    $pending = [];
    $flushPending = static function () use (&$pending, $renderDocumentBlocks, $slug): void {
        if ($pending !== []) {
            $renderDocumentBlocks($pending, $slug);
            $pending = [];
        }
    };
    $renderAction = static function (array $action): void {
        $href = str_starts_with($action['path'], 'https://') ? $action['path'] : url($action['path']);
        echo '<p class="home-copy-cta-row"><a class="button button-small" href="' . e($href) . '">' .
            e($action['label']) . ' <span aria-hidden="true">→</span></a></p>';
    };

    foreach ($blocks as $block) {
        $text = trim((string)($block['text'] ?? ''));
        if (($block['type'] ?? '') === 'paragraph' && isset($actions[$text])) {
            $flushPending();
            $renderAction($actions[$text]);
            continue;
        }
        $recoverySuffix = ' Recovery & Aftercare →';
        if (($block['type'] ?? '') === 'paragraph' && str_ends_with($text, $recoverySuffix)) {
            $prose = trim(substr($text, 0, -strlen($recoverySuffix)));
            if ($prose !== '') $pending[] = ['type' => 'paragraph', 'text' => $prose];
            $flushPending();
            $renderAction(['label' => 'Recovery & Aftercare', 'path' => 'lasik-recovery-and-aftercare']);
            continue;
        }
        $comparisonSuffix = ' Full comparison →';
        if (($block['type'] ?? '') === 'paragraph' && str_ends_with($text, $comparisonSuffix)) {
            $prose = trim(substr($text, 0, -strlen($comparisonSuffix)));
            if ($prose !== '') $pending[] = ['type' => 'paragraph', 'text' => $prose];
            $flushPending();
            $renderAction(['label' => 'Full comparison', 'path' => 'lasik-vs-glasses-vs-contact-lenses']);
            continue;
        }
        $pending[] = $block;
    }
    $flushPending();
};
$introPanels = null;
$introParagraphIndex = null;
$introCtaIndex = null;
foreach ($introBlocks as $index => $block) {
    if (($block['type'] ?? '') !== 'paragraph') continue;
    $text = trim((string)($block['text'] ?? ''));
    preg_match_all('/\[([^\]]+)\]/u', $text, $matches);
    $remainingText = trim((string)preg_replace('/\[[^\]]+\]/u', '', $text));
    if (count($matches[1] ?? []) === 3 && $remainingText === '') {
        $introCtaIndex = $index;
        continue;
    }
    if ($introParagraphIndex === null && preg_match('/[.!?]\s+\p{Lu}/u', $text)) {
        $introParagraphIndex = $index;
    }
}
if ($introParagraphIndex !== null && $introCtaIndex !== null) {
    $introText = trim((string)($introBlocks[$introParagraphIndex]['text'] ?? ''));
    $sentences = preg_split('/(?<!Dr\.)(?<=[.!?])\s+(?=\p{Lu})/u', $introText, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    preg_match_all('/\[([^\]]+)\]/u', (string)($introBlocks[$introCtaIndex]['text'] ?? ''), $ctaMatches);
    if (count($sentences) === 3 && count($ctaMatches[1] ?? []) === 3) {
        $panelImages = [
            ['images/home-vision-planning.webp', 'Illustrative image — a woman considering her vision with glasses.'],
            ['images/home-corneal-evaluation.webp', 'Illustrative image — an ophthalmic eye examination instrument.'],
            ['images/home-consultation-contact.webp', 'Illustrative image — a person using a phone in a consultation setting.'],
        ];
        $actionHref = static function (string $label): string {
            $lower = mb_strtolower($label, 'UTF-8');
    if (str_contains($lower, 'contact details')) return url('contact');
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
        $introPanels = [];
        foreach ($sentences as $index => $sentence) {
            $label = trim((string)$ctaMatches[1][$index]);
            $introPanels[] = [
                'sentence' => trim($sentence),
                'label' => $label,
                'href' => $actionHref($label),
                'image' => $panelImages[$index],
            ];
        }
    }
}
?>
<?php if ($introBlocks !== []): ?>
<section class="home-copy-lead" id="home-intro-panels">
  <div class="container home-copy-lead-inner">
    <?php if ($introPanels !== null): ?>
      <div class="home-intro-panels">
        <?php foreach ($introPanels as $index => $panel): ?>
          <article class="home-intro-panel home-intro-panel--<?= (int)$index + 1 ?>">
            <img class="home-intro-panel-image" src="<?= e(asset($panel['image'][0])) ?>" width="1024" height="1024" loading="<?= $index === 0 ? 'eager' : 'lazy' ?>" alt="<?= e($panel['image'][1]) ?>">
            <div class="home-intro-panel-content">
              <p><?= e($panel['sentence']) ?></p>
              <a class="home-intro-panel-action" href="<?= e($panel['href']) ?>"><?= e($panel['label']) ?></a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <?php $renderDocumentBlocks($introBlocks, (string)($documentCopy['slug'] ?? '')); ?>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php foreach ($sections as $section): ?>
  <?php
  $type = $section['type'];
  $contentBlocks = $section['blocks'];
  $journeyMilestones = [];
  $journeyRemainder = [];
  if ($type === 'journey') {
      foreach ($contentBlocks as $contentBlock) {
          $text = trim((string)($contentBlock['text'] ?? ''));
          if (($contentBlock['type'] ?? '') === 'paragraph' && $text !== '' && !str_starts_with(mb_strtolower($text, 'UTF-8'), 'full detail')) {
              $journeyMilestones[] = $text;
          } else {
              $journeyRemainder[] = $contentBlock;
          }
      }
  }
  $faqItems = [];
  $faqExtraBlocks = [];
  $comparisonSentences = [];
  $comparisonActionBlocks = [];
  if ($type === 'faq') {
      foreach ($contentBlocks as $contentBlock) {
          $text = trim((string)($contentBlock['text'] ?? ''));
          if (($contentBlock['type'] ?? '') === 'paragraph' && preg_match('/^\d+\.\s*/u', $text)) {
              $text = preg_replace('/^\d+\.\s*/u', '', $text, 1);
              $questionEnd = mb_strpos($text, '?', 0, 'UTF-8');
              if ($questionEnd !== false) {
                  $faqItems[] = [
                      'question' => trim(mb_substr($text, 0, $questionEnd + 1, 'UTF-8')),
                      'answer' => trim(mb_substr($text, $questionEnd + 1, null, 'UTF-8')),
                  ];
                  continue;
              }
          }
          $faqExtraBlocks[] = $contentBlock;
      }
  }
  if ($type === 'comparison') {
      foreach ($contentBlocks as $contentBlock) {
          $text = trim((string)($contentBlock['text'] ?? ''));
          if (($contentBlock['type'] ?? '') !== 'paragraph') continue;

          $comparisonSuffix = ' Full comparison →';
          if ($text === 'Full comparison →') {
              $comparisonActionBlocks[] = $contentBlock;
              continue;
          }
          if (str_ends_with($text, $comparisonSuffix)) {
              $comparisonActionBlocks[] = $contentBlock;
              $text = trim(substr($text, 0, -strlen($comparisonSuffix)));
          }
          if ($text === '') continue;

          $sentences = preg_split('/(?<!Dr\.)(?<=[.!?])\s+(?=\p{Lu})/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text];
          foreach ($sentences as $sentence) {
              $comparisonSentences[] = trim($sentence);
          }
      }
  }
  $image = match ($type) {
      'doctor' => ['images/dr-shraddha-sureka.webp', 'Official portrait of Dr. Shraddha Sureka Modi'],
      'team' => null,
      default => null,
  };
  $doctorDescription = '';
  $doctorCtaBlocks = [];
  $storyHeadings = [];
  if ($type === 'doctor') {
      $doctorProfile = SeoBlueprint::page('dr-shraddha-sureka-modi')['document_copy'] ?? [];
      $approachHeading = 'Her approach: why she sometimes says “no” to LASIK';
      $insideApproach = false;
      foreach (($doctorProfile['blocks'] ?? []) as $doctorBlock) {
          if (($doctorBlock['type'] ?? '') === 'heading') {
              if ($insideApproach) break;
              $insideApproach = trim((string)($doctorBlock['text'] ?? '')) === $approachHeading;
              continue;
          }
          if ($insideApproach && ($doctorBlock['type'] ?? '') === 'paragraph') {
              $doctorDescription = trim((string)($doctorBlock['text'] ?? ''));
              break;
          }
      }
      foreach ($contentBlocks as $doctorBlock) {
          if (($doctorBlock['type'] ?? '') === 'paragraph' &&
              trim((string)($doctorBlock['text'] ?? '')) === 'Read Dr. Shraddha Sureka Modi’s full profile →') {
              $doctorCtaBlocks[] = $doctorBlock;
          }
      }
  }
  if ($type === 'stories') {
      $storyCopy = SeoBlueprint::page('patient-stories')['document_copy'] ?? [];
      $storyCategories = [
          'Video stories' => 'video',
          'Written stories by procedure' => 'written',
          'Google reviews widget' => 'reviews',
          'Stories by profession' => 'profession',
      ];
      foreach (($storyCopy['blocks'] ?? []) as $storyBlock) {
          if (($storyBlock['type'] ?? '') !== 'heading') continue;
          $storyHeading = trim((string)($storyBlock['text'] ?? ''));
          if (isset($storyCategories[$storyHeading])) {
              $storyHeadings[] = [
                  'label' => $storyHeading,
                  'icon' => $storyCategories[$storyHeading],
              ];
          }
      }
  }
  ?>
<section class="home-copy-section home-copy-section--<?= e($type) ?>" id="<?= e($sectionIds[$type] ?? 'home-section') ?>">
  <div class="container home-copy-layout">
    <?php if ($type === 'treatments'): ?>
      <div class="home-copy-content home-copy-treatments-copy">
        <h2><?= e($section['heading']) ?></h2>
        <div class="home-copy-body">
          <?php
          $treatmentCopyBlocks = [];
          $treatmentAfterBlocks = [];
          $treatmentTable = null;
          foreach ($contentBlocks as $contentBlock) {
              if (($contentBlock['type'] ?? '') === 'table' && !empty($contentBlock['rows']) && $treatmentTable === null) {
                  $treatmentTable = $contentBlock;
              } elseif ($treatmentTable !== null) {
                  $treatmentAfterBlocks[] = $contentBlock;
              } else {
                  $treatmentCopyBlocks[] = $contentBlock;
              }
          }
          $renderHomeBlocks($treatmentCopyBlocks, (string)($documentCopy['slug'] ?? ''));
          ?>
        </div>
        <?php if ($treatmentTable !== null): ?>
          <?php
          $treatmentRows = array_values($treatmentTable['rows']);
          $treatmentHeadings = array_map(
              static fn($heading): string => trim((string)$heading),
              array_values($treatmentRows[0] ?? [])
          );
          ?>
          <?php if (count($treatmentHeadings) === 4): ?>
            <div class="home-treatment-table-wrap" role="region" aria-label="LASIK procedure comparison">
              <table class="home-treatment-table">
                <caption class="visually-hidden">Compare LASIK procedures by best fit, recovery time, and starting price per eye.</caption>
                <thead>
                  <tr><?php foreach ($treatmentHeadings as $heading): ?><th scope="col"><?= e($heading) ?></th><?php endforeach; ?></tr>
                </thead>
                <tbody>
                  <?php foreach (array_slice($treatmentRows, 1) as $row): ?>
                    <?php $cells = array_values($row); ?>
                    <tr>
                      <?php foreach ($treatmentHeadings as $index => $heading): ?>
                        <?php $cell = (string)($cells[$index] ?? ''); ?>
                        <?php if ($index === 0): ?>
                          <th scope="row"><?= FinalDocument::html((string)($documentCopy['slug'] ?? ''), $cell) ?></th>
                        <?php else: ?>
                          <td data-label="<?= e($heading) ?>"><?= FinalDocument::html((string)($documentCopy['slug'] ?? ''), $cell) ?></td>
                        <?php endif; ?>
                      <?php endforeach; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <?php $renderDocumentBlocks([$treatmentTable], (string)($documentCopy['slug'] ?? '')); ?>
          <?php endif; ?>
        <?php endif; ?>
      </div>
      <div class="home-treatment-footer">
      <div class="home-copy-body">
        <?php $renderHomeBlocks($treatmentAfterBlocks, (string)($documentCopy['slug'] ?? '')); ?>
      </div>
      <figure class="home-treatment-video">
        <video controls playsinline preload="metadata" poster="<?= e(asset('videos/lasik-explainer-poster.jpg')) ?>" width="960" height="540" aria-label="Illustrative animation explaining LASIK vision correction">
          <source src="<?= e(asset('videos/lasik-explainer.mp4')) ?>" type="video/mp4">
          Your browser does not support this video. Please use the written LASIK guide.
        </video>
        <figcaption>Illustrative animation—not a recording of a real procedure or a promise of treatment results.</figcaption>
      </figure>
      </div>
    <?php elseif ($type === 'doctor'): ?>
      <div class="home-copy-content home-copy-doctor-copy">
        <h2><?= e($section['heading']) ?></h2>
        <div class="home-copy-body">
          <?php $renderHomeBlocks($contentBlocks, (string)($documentCopy['slug'] ?? '')); ?>
        </div>
      </div>
      <?php if ($image): ?><figure class="home-copy-portrait home-copy-doctor-portrait"><img src="<?= e(asset($image[0])) ?>" width="1024" height="1024" loading="lazy" alt="<?= e($image[1]) ?>"></figure><?php endif; ?>
    <?php elseif ($type === 'journey'): ?>
      <div class="home-copy-content home-copy-journey-copy">
        <h2><?= e($section['heading']) ?></h2>
        <div class="home-copy-body">
          <?php if ($journeyMilestones !== []): ?>
            <ol class="home-journey-steps">
              <?php foreach ($journeyMilestones as $milestone): ?>
                <li><?= e($milestone) ?></li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
          <?php $renderHomeBlocks($journeyRemainder, (string)($documentCopy['slug'] ?? '')); ?>
        </div>
      </div>
      <figure class="home-journey-visual">
        <img src="<?= e(asset('images/ophthalmic-diagnostic-test.webp')) ?>" width="1024" height="768" loading="lazy" alt="Illustrative image of an eye examination with a patient at a slit-lamp instrument">
        <figcaption>Illustrative image</figcaption>
      </figure>
    <?php elseif ($type === 'stories'): ?>
      <div class="home-copy-content home-copy-stories-content">
        <h2><?= e($section['heading']) ?></h2>
        <div class="home-copy-body">
          <nav class="home-story-links" aria-label="Patient story categories">
            <?php foreach ($storyHeadings as $storyHeading): ?>
              <a class="home-story-link" href="<?= e(url('patient-stories')) ?>">
                <span class="home-story-link-icon" aria-hidden="true">
                  <?php if ($storyHeading['icon'] === 'video'): ?>
                    <svg viewBox="0 0 32 32" fill="none"><rect x="4.5" y="7" width="17" height="18" rx="2.5"></rect><path d="m21.5 13 6-3.5v13L21.5 19"></path><path d="m11 12 6 4-6 4v-8Z"></path></svg>
                  <?php elseif ($storyHeading['icon'] === 'written'): ?>
                    <svg viewBox="0 0 32 32" fill="none"><path d="M9 4.5h9l6 6V27a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 8 27V6a1.5 1.5 0 0 1 1-1.5Z"></path><path d="M18 4.5V11h6M12 16h8M12 20h8M12 24h5"></path></svg>
                  <?php elseif ($storyHeading['icon'] === 'reviews'): ?>
                    <svg viewBox="0 0 32 32" fill="none"><path d="M6 7.5h20A2.5 2.5 0 0 1 28.5 10v12a2.5 2.5 0 0 1-2.5 2.5H14l-7 4v-4H6A2.5 2.5 0 0 1 3.5 22V10A2.5 2.5 0 0 1 6 7.5Z"></path><path d="M10 14h12M10 18h8"></path></svg>
                  <?php else: ?>
                    <svg viewBox="0 0 32 32" fill="none"><circle cx="12" cy="10" r="4"></circle><path d="M4.5 27v-2.5a7.5 7.5 0 0 1 15 0V27M21 6.5a4 4 0 0 1 0 7.5M23 19a6 6 0 0 1 4.5 5.8V27"></path></svg>
                  <?php endif; ?>
                </span>
                <span class="home-story-link-label"><?= e($storyHeading['label']) ?></span>
                <span class="home-story-link-arrow" aria-hidden="true">→</span>
              </a>
            <?php endforeach; ?>
          </nav>
          <?php $renderHomeBlocks($contentBlocks, (string)($documentCopy['slug'] ?? '')); ?>
        </div>
      </div>
    <?php else: ?>
      <?php if ($image): ?><figure class="home-copy-portrait"><img src="<?= e(asset($image[0])) ?>" width="1024" height="1024" loading="lazy" alt="<?= e($image[1]) ?>"></figure><?php endif; ?>
      <?php if ($type === 'team'): ?><div class="home-copy-team-portraits" aria-label="Official Sentra ophthalmologist portraits"><img src="<?= e(asset('images/dr-shraddha-sureka.webp')) ?>" width="1024" height="1024" loading="lazy" alt="Official portrait of Dr. Shraddha Sureka Modi"><img src="<?= e(asset('images/dr-rohit-modi.webp')) ?>" width="1024" height="1024" loading="lazy" alt="Official portrait of Dr. Rohit Modi"></div><?php endif; ?>
      <div class="home-copy-content">
        <h2><?= e($section['heading']) ?></h2>
        <div class="home-copy-body">
          <?php if ($type === 'comparison' && count($comparisonSentences) === 3): ?>
            <?php
            $comparisonImages = [
                ['images/home-glasses-lifestyle.webp', 'Illustrative photo of a person wearing glasses while working at a laptop.'],
                ['images/ophthalmic-diagnostic-test.webp', 'Illustrative eye examination using a diagnostic instrument.'],
                ['images/home-vision-comparison.webp', 'Eyeglasses and contact lenses shown as vision-correction options.'],
            ];
            ?>
            <div class="home-comparison-cards">
              <?php foreach ($comparisonSentences as $index => $sentence): ?>
                <article class="home-comparison-card home-comparison-card--<?= (int)$index + 1 ?>">
                  <img class="home-comparison-card-image" src="<?= e(asset($comparisonImages[$index][0])) ?>" width="1024" height="768" loading="lazy" alt="<?= e($comparisonImages[$index][1]) ?>">
                  <span class="home-comparison-card-number" aria-hidden="true"><?= sprintf('%02d', $index + 1) ?></span>
                  <p><?= e($sentence) ?></p>
                  <span class="home-comparison-card-caption">Illustrative image</span>
                </article>
              <?php endforeach; ?>
            </div>
            <?php if ($comparisonActionBlocks !== []): ?>
              <p class="home-copy-cta-row"><a class="button button-small" href="<?= e(url('lasik-vs-glasses-vs-contact-lenses')) ?>">Full comparison <span aria-hidden="true">→</span></a></p>
            <?php endif; ?>
          <?php elseif ($type === 'faq' && $faqItems !== []): ?>
            <div class="home-copy-faq-list">
              <?php foreach ($faqItems as $faqItem): ?>
                <details>
                  <summary><?= e($faqItem['question']) ?></summary>
                  <div class="home-copy-faq-answer"><?php $renderDocumentBlocks([['type' => 'paragraph', 'text' => $faqItem['answer']]], (string)($documentCopy['slug'] ?? '')); ?></div>
                </details>
              <?php endforeach; ?>
            </div>
            <?php $renderHomeBlocks($faqExtraBlocks, (string)($documentCopy['slug'] ?? '')); ?>
          <?php else: ?>
            <?php $renderHomeBlocks($contentBlocks, (string)($documentCopy['slug'] ?? '')); ?>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($type === 'locality'): ?><figure class="home-locality-visual"><img src="<?= e(asset('images/sentra-clinic-official.webp')) ?>" width="1024" height="768" loading="lazy" alt="A patient consultation taking place at Sentra Eye Care Centre"></figure><?php endif; ?>
    <?php endif; ?>
    <?php if ($type === 'proof'): ?>
      <figure class="home-proof-visual">
        <img class="home-proof-clinic" src="<?= e(asset('images/sentra-clinic-official.webp')) ?>" width="1024" height="768" loading="lazy" alt="A patient consultation taking place at Sentra Eye Care Centre">
        <img class="home-proof-doctor" src="<?= e(asset('images/dr-shraddha-sureka.webp')) ?>" width="1024" height="1024" loading="lazy" alt="Official portrait of Dr. Shraddha Sureka Modi">
      </figure>
    <?php endif; ?>
  </div>
</section>
<?php endforeach; ?>

<?php if (!empty($documentCopy['related_links'])): ?>
<section class="home-copy-related-section"><div class="container">
  <?php render('components/document-copy', [
      'documentCopy' => [
          'slug' => $documentCopy['slug'] ?? '',
          'blocks' => [],
          'related_links' => $documentCopy['related_links'],
      ],
      'blocks' => [],
  ]); ?>
</div></section>
<?php endif; ?>
<?php render('components/confirmation-fields', ['fields' => $documentCopy['confirmation_fields'] ?? []]); ?>
