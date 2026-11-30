<?php
$slug = $canonicalSlug ?? ($slug ?? '');
$isLasikGuide = ($slug ?? '') === 'lasik-surgery-mumbai';
$treatmentSlugs = [
  'lasik-types',
  'femto-lasik', 'blade-free-lasik-mumbai',
  'contoura-vision', 'contoura-vision-mumbai',
  'icl-surgery', 'icl-surgery-mumbai',
  'prk-trans-prk', 'prk-eye-surgery-mumbai',
  'smile-eye-surgery', 'smile-eye-surgery-mumbai',
  'refractive-lens-exchange',
  'presbyopia-treatment',
];
$isTreatmentPage = in_array($slug ?? '', $treatmentSlugs, true);
$isTreatmentComparison = ($slug ?? '') === 'lasik-types';
$patientGuideSlugs = [
  'am-i-eligible-for-lasik', 'pre-lasik-evaluation', 'lasik-surgery-procedure', 'lasik-recovery-aftercare',
  'lasik-side-effects-risks', 'after-lasik-symptoms', 'lasik-age-and-eye-power-limit',
  'lasik-vs-contoura-vs-icl', 'lasik-vs-smile', 'lasik-vs-icl', 'lasik-vs-prk', 'contoura-vs-smile',
  'lasik-vs-glasses-vs-contact-lenses', 'femto-lasik-vs-contoura-vision', 'conditions/myopia',
  'conditions/hyperopia', 'conditions/astigmatism', 'conditions/high-myopia', 'conditions/thin-cornea',
  'dry-eye-treatment', 'lasik-surgery-malad', 'lasik-for-outstation-patients',
  'lasik-surgery-andheri', 'lasik-surgery-borivali', 'lasik-surgery-goregaon',
  'lasik-surgery-jogeshwari', 'lasik-surgery-kandivali', 'lasik-surgery-mira-road-vasai-virar',
  'lasik-in-malad-west',
  // Legacy records remain renderable while canonical redirects are applied.
  'pre-lasik-eye-tests', 'lasik-recovery-and-aftercare', 'lasik-risks-and-side-effects', 'lasik-in-malad-east'
];
$isPatientGuidePage = in_array($slug ?? '', $patientGuideSlugs, true);
$isPatientGuideComparison = in_array($slug ?? '', [
  'lasik-vs-contoura-vs-icl', 'lasik-vs-smile', 'lasik-vs-icl', 'lasik-vs-prk',
  'contoura-vs-smile', 'lasik-vs-glasses-vs-contact-lenses', 'femto-lasik-vs-contoura-vision'
], true);
$isPatientGuidePlace = in_array($slug ?? '', [
  'lasik-surgery-malad', 'lasik-in-malad-east', 'lasik-for-outstation-patients',
  'lasik-surgery-andheri', 'lasik-surgery-borivali', 'lasik-surgery-goregaon',
  'lasik-surgery-jogeshwari', 'lasik-surgery-kandivali', 'lasik-surgery-mira-road-vasai-virar',
  'lasik-in-malad-west',
], true);
$isPatientGuideCondition = str_starts_with($slug ?? '', 'conditions/');
$patientGuideClass = 'patient-guide--' . str_replace('/', '-', $slug ?? '');
$patientGuideVariant = $isPatientGuideComparison ? 'patient-guide-comparison' : ($isPatientGuideCondition || $isPatientGuidePlace ? 'patient-guide-context' : 'patient-guide-article');
$officialImage = str_starts_with($page['image'] ?? '', 'dr-') || str_starts_with($page['image'] ?? '', 'sentra-');
$imageCaption = $page['image_caption'] ?? ($officialImage ? 'Official Sentra source image' : 'Representative illustrative visual—not a treatment result');
?>
<?php if ($isTreatmentPage): ?><link rel="stylesheet" href="<?= e(asset('css/treatment-guide.css')) ?>"><?php endif; ?>
<?php if ($isPatientGuidePage): ?><link rel="stylesheet" href="<?= e(asset('css/patient-guide.css')) ?>"><?php endif; ?>
<?php render('components/breadcrumb', ['current' => $page['h1']]); ?>
<?php if ($isPatientGuidePage): ?>
<section class="inner-hero patient-guide-hero <?= e($patientGuideVariant . ' ' . $patientGuideClass) ?>">
  <div class="container patient-guide-hero-inner">
    <div class="patient-guide-hero-copy">
      <span class="eyebrow"><?= e($page['eyebrow'] ?? 'PATIENT GUIDE') ?></span>
      <h1><?= e($page['h1']) ?></h1>
      <p class="hero-lead"><?= e($page['intro']) ?></p>
      <div class="hero-actions">
        <?php if (!empty($page['document_copy']['quiz_questions'])): ?>
        <a class="button" href="#eligibility-quiz">Start the 2-minute check <span aria-hidden="true">→</span></a>
        <?php else: ?>
        <a class="button" href="<?= url('book-lasik-evaluation') ?>">Book a LASIK Evaluation <span aria-hidden="true">→</span></a>
        <?php endif; ?>
        <a class="button button-outline" href="tel:<?= e(preg_replace('/[^+\d]/', '', clinic_public_primary_phone())) ?>">Talk to Our Team</a>
      </div>
    </div>
    <figure class="patient-guide-hero-image">
      <img src="<?= asset('images/' . ($page['image'] ?? 'lasik-consultation-papers.webp')) ?>" width="1024" height="768" alt="<?= e($page['image_alt'] ?? ($page['h1'] . ' — illustrative patient education visual')) ?>">
      <figcaption><?= e($imageCaption) ?></figcaption>
    </figure>
  </div>
</section>
<?php else: ?>
<section class="inner-hero<?= $isLasikGuide ? ' lasik-guide-hero' : '' ?><?= $isTreatmentPage ? ' treatment-hero' . ($isTreatmentComparison ? ' treatment-comparison-hero' : ' treatment-guide-hero') : '' ?><?= $isPatientGuidePage ? ' patient-guide-hero ' . $patientGuideVariant . ' ' . $patientGuideClass : '' ?>">
  <div class="container inner-hero-grid">
    <div>
      <span class="eyebrow"><?= e($page['eyebrow'] ?? 'PATIENT GUIDE') ?></span>
      <h1><?= e($page['h1']) ?></h1>
      <p class="hero-lead"><?= e($page['intro']) ?></p>
      <div class="hero-actions">
        <a class="button" href="<?= url('book-lasik-evaluation') ?>">Book a LASIK Evaluation <span aria-hidden="true">→</span></a>
        <a class="button button-outline" href="tel:<?= e(preg_replace('/[^+\d]/', '', clinic_public_primary_phone())) ?>">Talk to Our Team</a>
      </div>
      <?php if (!empty($page['note'])): ?><p class="verification-note"><?= e($page['note']) ?></p><?php endif; ?>
      <?php if (!empty($page['review_status'])): ?><p class="verification-note"><?= e($page['review_status']) ?></p><?php endif; ?>
      <?php if ($isLasikGuide): ?>
        <nav class="guide-topic-links" aria-label="In this guide">
          <span>IN THIS GUIDE</span>
          <a href="#how-lasik-works">How it works</a>
          <a href="#suitability-assessment">Suitability</a>
          <a href="#risks-and-limitations">Risks &amp; limits</a>
          <a href="#consultation-checklist">Questions to ask</a>
        </nav>
      <?php endif; ?>
    </div>
    <figure class="inner-hero-image<?= $isLasikGuide ? ' lasik-guide-image' : '' ?>">
      <img src="<?= asset('images/' . ($page['image'] ?? 'lasik-consultation-papers.webp')) ?>" width="1024" height="768" alt="<?= e($page['image_alt'] ?? ($page['h1'] . ' — illustrative patient education visual')) ?>">
      <?php if ($isLasikGuide): ?><div class="guide-image-note" aria-hidden="true"><span>THE FIRST STEP</span><strong>Careful eye evaluation</strong></div><?php endif; ?>
      <figcaption><?= e($imageCaption) ?></figcaption>
    </figure>
  </div>
</section>
<?php endif; ?>
<?php if (!empty($page['document_copy']['quiz_questions'])): ?>
<section class="section eligibility-quiz-section" id="eligibility-quiz">
  <div class="container narrow">
    <?php render('components/eligibility-quiz', ['quizQuestions' => $page['document_copy']['quiz_questions']]); ?>
  </div>
</section>
<?php endif; ?>
<?php if (!empty($page['document_copy'])): ?>
<article class="section clinical-content<?= $isTreatmentPage ? ' treatment-content treatment-guide-body' : ($isPatientGuidePage ? '' : ' doc-copy-content') ?><?= $isPatientGuidePage ? ' patient-guide-body patient-guide-content ' . $patientGuideVariant . ' ' . $patientGuideClass : '' ?>">
  <div class="<?= $isTreatmentPage ? 'container treatment-document-copy' : ($isPatientGuidePage ? 'container patient-guide-document' : 'container prose') ?>">
    <?php if ($isTreatmentPage): ?>
      <?php render('components/treatment-document-copy', ['documentCopy' => $page['document_copy']]); ?>
    <?php elseif ($isPatientGuidePage): ?>
      <?php
        $patientDocumentCopy = $page['document_copy'];
        $patientDocumentCopy['slug'] = $patientDocumentCopy['slug'] ?? ($slug ?? '');
        if (!empty($patientDocumentCopy['blocks']) && is_array($patientDocumentCopy['blocks'])) {
          $patientDocumentCopy['blocks'] = array_values(array_filter(
            $patientDocumentCopy['blocks'],
            static function ($block): bool {
              $type = (string)($block['type'] ?? '');
              $text = (string)($block['text'] ?? '');
              $isEditorialNote = in_array($type, ['editorial_note', 'editorial-note'], true);
              $isConfirmNote = preg_match('/^\s*CONFIRM\b/u', $text) === 1;
              return !($isEditorialNote || $isConfirmNote);
            }
          ));
        }
        render('components/treatment-document-copy', ['documentCopy' => $patientDocumentCopy, 'splitInlineLists' => true]);
      ?>
    <?php else: ?>
      <?php render('components/document-copy', ['documentCopy' => $page['document_copy']]); ?>
    <?php endif; ?>
  </div>
</article>
<?php else: ?>
<article class="section clinical-content<?= $isLasikGuide ? ' lasik-guide-content' : '' ?><?= $isTreatmentPage ? ' treatment-content treatment-guide-body' . ($isTreatmentComparison ? ' treatment-comparison-content' : ' treatment-guide-content') : '' ?><?= $isPatientGuidePage ? ' patient-guide-body patient-guide-content ' . $patientGuideVariant . ' ' . $patientGuideClass : '' ?>">
<?php if ($isPatientGuidePage): ?>
<div class="container patient-guide-document">
  <?php if (!empty($page['admin_body'])): ?><?= safe_body($page['admin_body']) ?><?php else: ?>
    <?php foreach (($page['sections'] ?? []) as $section): ?><section<?= !empty($section['id']) ? ' id="' . e($section['id']) . '"' : '' ?>><h2><?= e($section['heading']) ?></h2><?= safe_body($section['body']) ?></section><?php endforeach; ?>
  <?php endif; ?>
</div></article>
<?php else: ?>
<div class="container content-layout"><div class="prose">
<?php if (!empty($page['admin_body'])): ?><?= safe_body($page['admin_body']) ?><?php else: ?>
<?php foreach (($page['sections'] ?? []) as $section): ?><section<?= !empty($section['id']) ? ' id="' . e($section['id']) . '"' : '' ?>><h2><?= e($section['heading']) ?></h2><?= safe_body($section['body']) ?></section><?php endforeach; ?>
<?php endif; ?>
<?php if (!empty($page['table'])): ?><div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable procedure comparison"><table><caption>Educational comparison—individual recommendations vary</caption><thead><tr><?php foreach ($page['table']['headers'] as $header): ?><th><?= e($header) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($page['table']['rows'] as $row): ?><tr><?php foreach ($row as $i => $cell): ?><?= $i === 0 ? '<th>' . e($cell) . '</th>' : '<td>' . e($cell) . '</td>' ?><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<div class="medical-note"><h2>Medical information &amp; sources</h2><p>This page provides general patient education and does not diagnose candidacy or replace an ophthalmologist’s examination. Clinical content requires final treating-doctor approval before launch.</p><ul><li><a href="https://www.aao.org/eye-health/glasses-contacts/lasik" rel="noopener external">American Academy of Ophthalmology: LASIK</a></li><li><a href="https://www.fda.gov/medical-devices/lasik/when-lasik-not-me" rel="noopener external">US FDA: When LASIK may not be appropriate</a></li><li><a href="https://www.fda.gov/medical-devices/lasik/what-are-risks-and-how-can-i-find-right-doctor-me" rel="noopener external">US FDA: LASIK risks and choosing a doctor</a></li></ul></div>
</div><aside class="content-aside"><div class="aside-card"><h2>Plan your evaluation</h2><p>Bring your glasses, recent prescriptions and previous eye reports.</p><a class="button" href="<?= url('book-lasik-evaluation') ?>">Request an Appointment</a><a href="tel:<?= e(preg_replace('/[^+\d]/', '', clinic_public_primary_phone())) ?>"><?= e(clinic_public_primary_phone()) ?></a></div><nav class="related-nav" aria-label="Related patient guides"><h2>Continue reading</h2><a href="<?= url('am-i-eligible-for-lasik') ?>">Eligibility questions</a><a href="<?= url('pre-lasik-evaluation') ?>">Pre-LASIK evaluation</a><a href="<?= url('after-lasik-symptoms') ?>">Symptoms after LASIK</a><a href="<?= url('lasik-enhancement') ?>">Power changes after LASIK</a><a href="<?= url('lasik-types') ?>">Compare procedure types</a><a href="<?= url('lasik-vs-icl') ?>">LASIK vs ICL</a><a href="<?= url('lasik-vs-prk') ?>">LASIK vs PRK</a><a href="<?= url('conditions/thin-cornea') ?>">Thin-cornea questions</a><a href="<?= url('conditions/high-myopia') ?>">High-myopia guide</a><a href="<?= url('lasik-surgery-cost-mumbai') ?>">Cost &amp; written estimates</a><a href="<?= url('smile-eye-surgery-cost-mumbai') ?>">SMILE quote guide</a><a href="<?= url('femto-lasik-cost-mumbai') ?>">Femto LASIK quote guide</a><a href="<?= url('icl-surgery-cost-mumbai') ?>">ICL quote guide</a><a href="<?= url('lasik-cost-calculator') ?>">Compare your own costs</a><a href="<?= url('lasik-for-outstation-patients') ?>">Outstation visit planning</a></nav></aside></div></article>
<?php endif; ?>
<?php if (!empty($relatedLinks)): ?>
  <?php render('components/seo-related-links', ['relatedLinks' => $relatedLinks, 'currentSlug' => $canonicalSlug ?? $slug ?? '']); ?>
<?php endif; ?>
<?php if (!empty($faqs)): ?><section class="section section-mist"><div class="container faq-layout"><div><span class="eyebrow">RELATED QUESTIONS</span><h2>Before Your Consultation</h2><a class="text-link" href="<?= url('lasik-faqs') ?>">Read all patient FAQs <span aria-hidden="true">→</span></a></div><?php render('components/faq', ['faqs' => array_slice($faqs, 0, 3)]); ?></div></section><?php endif; ?>
<?php render('components/cta'); ?>
<?php endif; ?>
