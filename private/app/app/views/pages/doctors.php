<?php render('components/breadcrumb', ['current' => 'Our Doctors']); ?>
<?php $doctorHeading = str_replace(['Sentra Clinic & Hospital', 'Sentra Clinic'], 'Sentra Eye Hospital', $page['h1']); ?>
<section class="inner-hero simple doctor-directory-hero">
  <div class="container doctor-directory-layout">
    <div class="doctor-directory-copy">
      <span class="eyebrow"><?= e($page['eyebrow']) ?></span>
      <h1><?= e($doctorHeading) ?></h1>
      <p class="hero-lead"><?= e($page['intro']) ?></p>
      <a class="button" href="<?= url('book-lasik-evaluation') ?>">Request an Eye Evaluation <span aria-hidden="true">→</span></a>
    </div>
  </div>
</section>
<section class="section section-mist doctor-directory-section"><div class="container doctors-grid"><?php foreach ($doctors as $doctor) render('components/doctor-card', ['doctor' => $doctor]); ?></div></section>
<section class="section doctor-consultation-section"><div class="container split"><div class="doctor-info-card"><span class="eyebrow">YOUR EVALUATION</span><h2>What to expect from the conversation</h2><p>Your consultation should cover the prescription and its stability, diagnostic findings, relevant eye conditions, treatment alternatives and realistic expectations. The recommended surgeon and follow-up arrangement should be clear.</p></div><div class="doctor-info-card"><span class="eyebrow">CREDENTIALS &amp; SOURCES</span><h2>Credentials without promotional exaggeration</h2><p>Official Sentra profiles provide the biographical source material. Final spelling, degrees, memberships, roles and service claims require hospital approval. No years, medals, surgery totals or best-doctor rankings are invented here.</p></div></div></section>
<?php render('components/seo-related-links', ['relatedLinks' => $relatedLinks ?? [], 'currentSlug' => $canonicalSlug ?? 'our-doctors']); ?>
<?php render('components/cta'); ?>
