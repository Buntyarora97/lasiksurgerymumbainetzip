<?php render('components/breadcrumb', ['current' => 'LASIK FAQs']); ?>
<section class="inner-hero faq-guide-hero"><div class="container inner-hero-grid"><div><span class="eyebrow"><?= e($page['eyebrow']) ?></span><h1><?= e($page['h1']) ?></h1><p class="hero-lead"><?= e($page['intro']) ?></p><a class="button" href="<?= url('book-lasik-evaluation') ?>">Discuss Your Options <span aria-hidden="true">→</span></a><div class="faq-hero-topics"><span>SUITABILITY</span><span>TESTS</span><span>RECOVERY</span><span>RISKS</span></div></div><figure class="inner-hero-image faq-guide-image"><img src="<?= asset('images/sentra-clinic-official.webp') ?>" width="1024" height="768" alt="Sentra ophthalmologist discussing an eye evaluation with a patient"><span class="faq-image-note">Bring your questions to an in-person evaluation.</span><figcaption>Official Sentra consultation photo; answers here remain general education.</figcaption></figure></div></section>
<?php if ($hasUnreviewedFaqs): ?><section class="section faq-review-section"><div class="container narrow"><div class="review-box"><strong>General education notice</strong><p>These answers are general information and have not all been reviewed by a named ophthalmologist. They cannot assess your eyes or replace advice from your treating clinician.</p></div></div></section><?php endif; ?>
<?php $faqGroups = array_values(array_unique(array_map(static fn($faq) => $faq['grouping'], $faqs))); ?>
<section class="section faq-search-section"><div class="container faq-page">
  <div class="faq-tools">
    <label class="faq-search-label" for="faq-search">Search all FAQs
      <input id="faq-search" type="search" data-faq-search placeholder="Try cost, recovery or eligibility" autocomplete="off">
    </label>
    <div class="faq-filter-list" role="group" aria-label="Filter FAQs by topic">
      <button type="button" data-faq-filter="all" aria-pressed="true">All questions</button>
      <?php foreach ($faqGroups as $faqGroup): ?><button type="button" data-faq-filter="<?= e($faqGroup) ?>" aria-pressed="false"><?= e($faqGroup) ?></button><?php endforeach; ?>
    </div>
    <p class="faq-result-count" role="status" aria-live="polite" data-faq-count></p>
  </div>
</div></section>
<?php if (!empty($page['document_copy'])): ?><section class="section faq-copy-content"><div class="container prose"><?php render('components/document-copy', ['documentCopy' => $page['document_copy']]); ?></div></section><?php endif; ?>
<section class="section faq-guide-content"><div class="container faq-page">
  <?php $group = ''; foreach ($faqs as $faq): if ($group !== $faq['grouping']): if ($group !== '') echo '</div></section>'; $group = $faq['grouping']; ?><section class="faq-group" data-faq-group="<?= e($group) ?>"><h2><?= e($group) ?></h2><div class="faq-list"><?php endif; ?>
  <details class="faq-item" data-faq-item data-faq-category="<?= e($faq['grouping']) ?>" data-search-text="<?= e($faq['question'] . ' ' . $faq['answer']) ?>"><summary><?= e($faq['question']) ?><span aria-hidden="true">+</span></summary><div class="faq-answer"><p><?= e($faq['answer']) ?></p></div></details>
  <?php endforeach; if ($group !== '') echo '</div></section>'; ?>
</div></section>
<script defer src="<?= asset('js/faq-search.js') ?>"></script>
<?php if (empty($page['document_copy'])): ?>
<section class="section section-ice faq-followup-panel"><div class="container narrow"><span class="eyebrow">PERSONAL GUIDANCE</span><h2>Need an answer specific to your eyes?</h2><p>General FAQs cannot assess your cornea, tear film, eye pressure, retina or health history. Bring your questions to an in-person ophthalmic evaluation.</p><p>For urgent symptoms such as severe pain or sudden vision loss, seek prompt medical assessment rather than waiting for a website response.</p></div></section>
<?php render('components/cta'); ?>
<?php endif; ?>
