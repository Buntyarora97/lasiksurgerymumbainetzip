<style>
/* Homepage-only art direction: a compact editorial rhythm with Sentra's deep
   marine blue, soft sea-glass surfaces and a restrained brass accent. */
body:has(main > .home-hero) {
  --home-ink: #103951;
  --home-teal: #337c7c;
  --home-brass: #c6a56a;
  --home-paper: #f8f8f3;
  --home-wash: #edf4f2;
}
body:has(main > .home-hero) main > .section {
  padding-block: clamp(2.5rem, 4vw, 3.75rem);
}
body:has(main > .home-hero) .section-ice { background: var(--home-wash); }
body:has(main > .home-hero) .section-mist { background: var(--home-paper); }
body:has(main > .home-hero) .home-hero {
  min-height: min(42rem, calc(100svh - 7.5rem));
  padding-block: clamp(2.5rem, 5vw, 4.25rem);
  background-color: #103951;
}
body:has(main > .home-hero) .hero-video-overlay {
  background: linear-gradient(90deg, rgb(7 36 54 / .88) 0%, rgb(12 48 65 / .75) 46%, rgb(12 48 65 / .34) 100%);
}
body:has(main > .home-hero) .hero-grid { gap: clamp(2rem, 4vw, 4rem); }
body:has(main > .home-hero) .home-hero h1 {
  max-width: 18ch;
  font-size: clamp(2.3rem, 3.6vw, 3.35rem);
  letter-spacing: -.045em;
  line-height: 1.06;
}
body:has(main > .home-hero) .hero-copy .eyebrow { color: #d6c293; }
body:has(main > .home-hero) .home-hero .hero-lead { max-width: 37rem; }
body:has(main > .home-hero) .hero-actions { margin-block: 1.1rem .65rem; }
body:has(main > .home-hero) .home-hero .button-glow {
  border-color: #c4a56c;
  background: #c4a56c;
  color: #142f40;
  box-shadow: 0 10px 24px rgb(5 26 39 / .22);
}
body:has(main > .home-hero) .home-hero .button-glow:hover { background: #d5bb89; }
body:has(main > .home-hero) .hero-doctor-gallery { gap: .7rem; }
body:has(main > .home-hero) .hero-doctor-portrait {
  aspect-ratio: .88 / 1;
  max-height: 24rem;
  border-color: rgb(255 255 255 / .65);
  border-radius: 1.1rem;
}
body:has(main > .home-hero) .hero-visual-card {
  padding: .85rem 1rem;
  border-radius: .8rem;
  box-shadow: 0 12px 30px rgb(5 26 39 / .2);
}
body:has(main > .home-hero) .hero-visual-card .eyebrow { color: var(--home-teal); }
body:has(main > .home-hero) .credibility { background: #f4f7f5; }
body:has(main > .home-hero) .credibility-grid span {
  min-height: 4.2rem;
  padding: .75rem 1rem;
  color: var(--home-ink);
  font-size: .83rem;
}
body:has(main > .home-hero) .section-heading { margin-bottom: 2rem; gap: 2rem; }
body:has(main > .home-hero) .section-heading .eyebrow,
body:has(main > .home-hero) .split .eyebrow,
body:has(main > .home-hero) .recovery-preview .eyebrow,
body:has(main > .home-hero) .patient-concerns .eyebrow { color: var(--home-teal); }
body:has(main > .home-hero) .split { gap: clamp(2rem, 4.5vw, 4.5rem); }
body:has(main > .home-hero) .image-frame { border-radius: 1rem; }
body:has(main > .home-hero) .hassle-row,
body:has(main > .home-hero) .condition-grid { margin-top: 2.5rem; }
body:has(main > .home-hero) .hassle-row { gap: 1.5rem; }
body:has(main > .home-hero) .hassle-row article {
  padding: 1rem 1.1rem 0;
  border-top: 2px solid #b9d2cd;
  background: linear-gradient(180deg, rgb(237 244 242 / .58), transparent);
}
body:has(main > .home-hero) .condition-grid article {
  padding: 1.4rem;
  border-color: #d6e2df;
  border-radius: .9rem;
}
body:has(main > .home-hero) .treatment-grid { gap: .8rem; }
body:has(main > .home-hero) .treatment-card {
  min-height: 18.5rem;
  padding: 1.35rem;
  border-radius: .9rem;
  box-shadow: 0 10px 25px rgb(8 38 52 / .12);
}
body:has(main > .home-hero) .treatment-index { margin-bottom: 2rem; color: #e0c991; }
body:has(main > .home-hero) .doctor-card {
  border: 1px solid #e0e7e4;
  border-radius: .95rem;
  box-shadow: 0 10px 26px rgb(16 57 81 / .06);
}
body:has(main > .home-hero) .journey-grid { margin-top: 2.2rem; }
body:has(main > .home-hero) .journey-grid article { padding: 1rem 1.25rem; }
body:has(main > .home-hero) .journey-grid article > span { margin-bottom: 1.5rem; color: #d6c293; }
body:has(main > .home-hero) .lifestyle-grid figure,
body:has(main > .home-hero) .gallery-strip a { border-radius: .85rem; }
body:has(main > .home-hero) .recovery-timeline { margin-block: 2rem 1.5rem; }
body:has(main > .home-hero) .recovery-timeline article { border-color: #d2e1dd; }
body:has(main > .home-hero) .table-wrap { border-radius: .85rem; }
body:has(main > .home-hero) .concern-grid { gap: 1.25rem; }
body:has(main > .home-hero) .concern-grid article {
  padding: 1rem 1.1rem 0;
  border-top: 2px solid #b9d2cd;
}
body:has(main > .home-hero) .locality-links a {
  padding: .8rem 1rem;
  border-color: #d6e2df;
  border-radius: .65rem;
}
body:has(main > .home-hero) .faq-layout { gap: 3rem; }
body:has(main > .home-hero) .quick-book .form-card { border: 1px solid rgb(255 255 255 / .55); border-top: 4px solid #c6a56a; }
/* Homepage rhythm: keep the editorial sections connected and visually occupied,
   without changing the approved copy or the shared styles on other routes. */
body:has(main > .home-hero) .home-hero {
  min-height: min(40rem, calc(100svh - 7.25rem));
  padding-block: clamp(2.25rem, 4vw, 3.5rem);
}
body:has(main > .home-hero) .hero-grid {
  grid-template-columns: minmax(0, 1.08fr) minmax(17rem, .82fr);
  gap: clamp(1.75rem, 3.25vw, 3.25rem);
}
body:has(main > .home-hero) .home-hero h1 {
  max-width: 17ch;
  margin-bottom: .85rem;
  font-size: clamp(2.25rem, 3.35vw, 3.15rem);
}
body:has(main > .home-hero) .hero-lead { line-height: 1.58; }
body:has(main > .home-hero) .hero-doctor-gallery { gap: .6rem; }
body:has(main > .home-hero) .hero-doctor-portrait { max-height: 21rem; }
body:has(main > .home-hero) .hero-visual { gap: .7rem; }
body:has(main > .home-hero) .home-copy-lead { padding-block: clamp(1.6rem, 2.8vw, 2.5rem); }
body:has(main > .home-hero) .home-copy-lead-inner {
  grid-template-columns: minmax(0, 1.55fr) minmax(13rem, .75fr);
  gap: clamp(1rem, 2.5vw, 2rem);
}
body:has(main > .home-hero) .home-copy-lead-inner > p:first-child {
  font-size: clamp(1rem, 1.4vw, 1.2rem);
  line-height: 1.55;
}
body:has(main > .home-hero) .home-copy-section {
  padding-block: clamp(2.5rem, 3.8vw, 3.6rem);
}
body:has(main > .home-hero) .home-copy-layout { gap: clamp(1.25rem, 3vw, 2.5rem); }
body:has(main > .home-hero) .home-copy-content > h2 {
  margin-bottom: .8rem;
  font-size: clamp(1.85rem, 3vw, 2.55rem);
  line-height: 1.08;
}
body:has(main > .home-hero) .home-copy-body p { margin-bottom: .8rem; line-height: 1.65; }
body:has(main > .home-hero) .home-copy-body > p:last-child { margin-bottom: 0; }
body:has(main > .home-hero) .home-copy-section--proof .home-copy-content > h2 {
  margin-bottom: .85rem;
  font-size: clamp(1.75rem, 2.8vw, 2.35rem);
  white-space: normal;
}
body:has(main > .home-hero) .home-copy-section--proof .home-copy-body ol { gap: .7rem; }
body:has(main > .home-hero) .home-copy-section--proof .home-copy-body li { padding-block: .9rem; }
body:has(main > .home-hero) .home-copy-section--treatments .home-copy-body { padding-left: clamp(.85rem, 2vw, 1.5rem); }
body:has(main > .home-hero) .home-copy-section--doctor .home-copy-portrait img { max-height: 22rem; }
body:has(main > .home-hero) .home-copy-section--journey .home-copy-body ol { margin-top: 1.4rem; }
body:has(main > .home-hero) .home-copy-section--journey .home-copy-body li {
  min-height: 8rem;
  padding: 2.8rem 1rem .8rem;
}
body:has(main > .home-hero) .home-copy-section--journey .home-copy-body li::before { top: .7rem; left: 1rem; }
body:has(main > .home-hero) .home-copy-related-section { padding-block: 1.5rem 2rem; }
@media (min-width: 62.01rem) {
  body:has(main > .home-hero) .home-copy-section--stories .home-copy-content,
  body:has(main > .home-hero) .home-copy-section--cost .home-copy-content,
  body:has(main > .home-hero) .home-copy-section--locality .home-copy-content,
  body:has(main > .home-hero) .home-copy-section--comparison .home-copy-content {
    display: grid;
    grid-template-columns: minmax(17rem, .86fr) minmax(0, 1.14fr);
    align-items: center;
    gap: clamp(1.5rem, 4vw, 3.5rem);
  }
  body:has(main > .home-hero) .home-copy-section--treatments .home-copy-content,
  body:has(main > .home-hero) .home-copy-section--eligibility .home-copy-content,
  body:has(main > .home-hero) .home-copy-section--final .home-copy-content {
    display: grid;
    grid-template-columns: minmax(17rem, .86fr) minmax(0, 1.14fr);
    align-items: center;
    gap: clamp(1.5rem, 4vw, 3.5rem);
  }
  body:has(main > .home-hero) .home-copy-section--stories .home-copy-content > h2,
  body:has(main > .home-hero) .home-copy-section--cost .home-copy-content > h2,
  body:has(main > .home-hero) .home-copy-section--locality .home-copy-content > h2,
  body:has(main > .home-hero) .home-copy-section--comparison .home-copy-content > h2,
  body:has(main > .home-hero) .home-copy-section--treatments .home-copy-content > h2,
  body:has(main > .home-hero) .home-copy-section--eligibility .home-copy-content > h2,
  body:has(main > .home-hero) .home-copy-section--final .home-copy-content > h2 {
    grid-column: 1;
    margin: 0;
    max-width: 18ch;
  }
  body:has(main > .home-hero) .home-copy-section--stories .home-copy-body,
  body:has(main > .home-hero) .home-copy-section--cost .home-copy-body,
  body:has(main > .home-hero) .home-copy-section--locality .home-copy-body,
  body:has(main > .home-hero) .home-copy-section--comparison .home-copy-body,
  body:has(main > .home-hero) .home-copy-section--treatments .home-copy-body,
  body:has(main > .home-hero) .home-copy-section--eligibility .home-copy-body,
  body:has(main > .home-hero) .home-copy-section--final .home-copy-body {
    grid-column: 2;
    padding-left: clamp(1.25rem, 3vw, 2.5rem);
    border-left: 1px solid #c8d9d5;
  }
  body:has(main > .home-hero) .home-copy-section--stories .home-copy-body { border-left-color: #c6a56a; }
  body:has(main > .home-hero) .home-copy-section--cost .home-copy-body { border-left-color: #9ab9b2; }
  body:has(main > .home-hero) .home-copy-section--locality .home-copy-body { border-left-color: #91b2ad; }
  body:has(main > .home-hero) .home-copy-section--comparison .home-copy-body { border-left-color: #7fa6a2; }
  body:has(main > .home-hero) .home-copy-section--treatments .home-copy-body {
    padding-left: clamp(1.25rem, 3vw, 2.5rem);
    border-left: 1px solid #c6a56a;
  }
  body:has(main > .home-hero) .home-copy-section--eligibility .home-copy-body {
    padding: clamp(1.1rem, 2.5vw, 1.8rem);
    border-left: 3px solid #b8975c;
  }
  body:has(main > .home-hero) .home-copy-section--final .home-copy-body { border-left-color: #c6a56a; }
}
@media (max-width: 62rem) {
  body:has(main > .home-hero) .home-hero { min-height: auto; }
  body:has(main > .home-hero) .hero-grid { grid-template-columns: minmax(0, 1fr); }
  body:has(main > .home-hero) .hero-visual { width: min(100%, 38rem); margin: .5rem auto 0; }
  body:has(main > .home-hero) .hero-doctor-portrait { max-height: 20rem; }
  body:has(main > .home-hero) .home-copy-lead-inner { grid-template-columns: 1fr; }
}
@media (max-width: 48rem) {
  body:has(main > .home-hero) main > .section { padding-block: 2rem; }
  body:has(main > .home-hero) .home-hero { padding-block: 1.75rem 2rem; }
  body:has(main > .home-hero) .home-hero h1 { max-width: 18ch; font-size: clamp(2rem, 8vw, 2.65rem); }
  body:has(main > .home-hero) .hero-visual { margin-top: .25rem; }
  body:has(main > .home-hero) .hero-doctor-portrait { max-height: 16rem; aspect-ratio: .92 / 1; }
  body:has(main > .home-hero) .credibility-grid span { min-height: 3.6rem; }
  body:has(main > .home-hero) .section-heading { margin-bottom: 1.2rem; }
  body:has(main > .home-hero) .hassle-row,
  body:has(main > .home-hero) .condition-grid { margin-top: 1.3rem; }
  body:has(main > .home-hero) .treatment-card { min-height: 0; padding: 1.1rem; }
  body:has(main > .home-hero) .everyday-section .hassle-row,
  body:has(main > .home-hero) .explainer-section .condition-grid,
  body:has(main > .home-hero) .journey-section .journey-grid,
  body:has(main > .home-hero) .recovery-preview .recovery-timeline,
  body:has(main > .home-hero) .patient-concerns .concern-grid,
  body:has(main > .home-hero) .service-area-section .locality-links { grid-template-columns: minmax(0, 1fr); }
  body:has(main > .home-hero) .hassle-row,
  body:has(main > .home-hero) .concern-grid { gap: .9rem; }
  body:has(main > .home-hero) .journey-section .journey-grid { gap: .45rem; }
  body:has(main > .home-hero) .journey-section .journey-grid article { padding: .9rem 0; }
  body:has(main > .home-hero) .journey-section .journey-grid article > span { margin-bottom: .65rem; }
  body:has(main > .home-hero) .recovery-preview .recovery-timeline { gap: .65rem; }
  body:has(main > .home-hero) .recovery-preview .recovery-timeline article { padding-top: .75rem; }
  body:has(main > .home-hero) .faq-layout { gap: 1.25rem; }
  body:has(main > .home-hero) .quick-book .quick-book-layout { gap: 1rem; }
  body:has(main > .home-hero) .split { gap: 1.35rem; }
  body:has(main > .home-hero) .home-copy-section { padding-block: 2rem; }
  body:has(main > .home-hero) .home-copy-lead { padding-block: 1.35rem; }
  body:has(main > .home-hero) .home-copy-layout { gap: 1rem; }
  body:has(main > .home-hero) .home-copy-section--proof .home-copy-body ol,
  body:has(main > .home-hero) .home-copy-section--journey .home-copy-body ol { grid-template-columns: minmax(0, 1fr); }
  body:has(main > .home-hero) .home-copy-section--journey .home-copy-body ol { margin-top: 1rem; }
  body:has(main > .home-hero) .home-copy-section--journey .home-copy-body li { padding-top: 2.2rem; }
  body:has(main > .home-hero) .home-copy-section--journey .home-copy-body li::before { top: .5rem; }
  body:has(main > .home-hero) .home-copy-content > h2 { font-size: clamp(1.7rem, 7vw, 2.25rem); }
  body:has(main > .home-hero) .home-copy-section--proof .home-copy-content > h2 { font-size: clamp(1.65rem, 6.5vw, 2.1rem); }
  body:has(main > .home-hero) .home-copy-section--journey .home-copy-body li { min-height: 0; padding: 2.6rem .8rem .8rem; }
  body:has(main > .home-hero) .home-copy-section--journey .home-copy-body li::before { left: .8rem; }
  body:has(main > .home-hero) .home-copy-related-section { padding-block: 1.25rem 1.5rem; }
}
@media (prefers-reduced-motion: reduce) {
  body:has(main > .home-hero) .hero-background-video { display: none; }
}
</style>
<link rel="stylesheet" href="<?= asset('css/home-refinement.css') ?>">
<section class="home-hero" style="--hero-poster: url('<?= e(asset('videos/eye-surgery-hero-poster.jpg')) ?>')">
  <video class="hero-background-video" autoplay muted loop playsinline preload="metadata" poster="<?= e(asset('videos/eye-surgery-hero-poster.jpg')) ?>" aria-hidden="true" tabindex="-1">
    <source src="<?= e(asset('videos/eye-surgery-hero.mp4')) ?>" type="video/mp4">
  </video>
  <div class="hero-video-overlay" aria-hidden="true"></div>
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="eyebrow light hero-enter">REFRACTIVE VISION CORRECTION • MUMBAI</span>
      <h1><span class="headline-line"><?= e($pageBlueprint['h1'] ?? 'LASIK Surgery in Mumbai') ?></span></h1>
      <p class="hero-lead hero-enter delay-2"><?= e($pageBlueprint['document_copy']['hero_intro'] ?? 'Start with a careful eye evaluation. Explore LASIK, Contoura Vision and other vision-correction options with the eye-care team at Sentra Eye Hospital, Malad East.') ?></p>
      <div class="hero-actions hero-enter delay-3"><a class="button button-glow" href="<?= url('book-lasik-evaluation') ?>">Book a Consultation <span aria-hidden="true">→</span></a><a class="button button-outline" href="<?= url('am-i-eligible-for-lasik') ?>">Check LASIK Eligibility</a></div>
      <p class="microcopy hero-enter delay-3">Suitability and results vary from person to person.</p>
    </div>
    <div class="hero-visual hero-enter delay-2">
       <div class="hero-doctor-gallery" aria-label="Sentra Eye Hospital ophthalmologists">
        <figure class="hero-doctor-portrait">
          <img src="<?= e(asset('images/dr-shraddha-sureka.webp')) ?>" width="1024" height="1024" fetchpriority="high" decoding="async" alt="Official portrait of Dr. Shraddha Sureka">
          <figcaption class="hero-doctor-caption"><span>Cornea &amp; refractive</span><strong>Dr. Shraddha Sureka</strong></figcaption>
        </figure>
        <figure class="hero-doctor-portrait">
          <img src="<?= e(asset('images/dr-rohit-modi.webp')) ?>" width="1024" height="1024" loading="eager" decoding="async" alt="Official portrait of Dr. Rohit Modi">
          <figcaption class="hero-doctor-caption"><span>Ophthalmology &amp; retina</span><strong>Dr. Rohit Modi</strong></figcaption>
        </figure>
      </div>
      <div class="hero-visual-card">
        <span class="eyebrow">MEET THE SENTRA EYE-CARE TEAM</span>
        <p>Start with a personalised eye evaluation and discuss options for your eye health.</p>
        <div class="hero-location"><strong>Sentra Eye Hospital</strong><span>Malad East, Mumbai</span></div>
      </div>
    </div>
  </div>
</section>
<?php if (!empty($pageBlueprint['document_copy'])): ?>
<?php render('components/home-document-sections', ['documentCopy' => $pageBlueprint['document_copy']]); ?>
<?php else: ?>

<section class="credibility" aria-label="Care principles"><div class="container credibility-grid">
  <span>Ophthalmologist-led guidance</span><span>Personalised suitability screening</span><span>Malad East, Mumbai</span><span>Transparent treatment discussions</span>
</div></section>

<section class="section everyday-section" id="daily-hassles">
  <div class="container split split-wide">
    <div class="split-image image-frame"><img src="<?= asset('images/home-glasses-lifestyle.webp') ?>" width="1200" height="900" loading="lazy" alt="Illustrative photo of an Indian professional wearing eyeglasses while working at a laptop"><span class="image-label">Illustrative lifestyle image</span></div>
    <div class="split-copy"><span class="eyebrow">THE EVERYDAY QUESTION</span><h2>The Small Daily Hassles of Glasses Add Up.</h2><p>Fogged lenses on a humid commute. Contact-lens cleaning at the end of a long day. Frames that interfere with a workout. These are common reasons people begin researching refractive correction.</p><p>For suitable patients, surgery may reduce dependence on corrective lenses. It does not guarantee that every person will stop using spectacles for every task.</p><a class="text-link" href="<?= url('lasik-for-myopia-astigmatism-hyperopia') ?>">Understand refractive errors <span aria-hidden="true">→</span></a></div>
  </div>
  <div class="container hassle-row">
    <article><span class="line-icon" aria-hidden="true"></span><h3>Fogged glasses</h3><p>Humidity, masks and temperature changes can interrupt an otherwise ordinary day.</p></article>
    <article><span class="line-icon" aria-hidden="true"></span><h3>Lens upkeep</h3><p>Contact lenses need consistent hygiene, storage and attention to dryness or discomfort.</p></article>
    <article><span class="line-icon" aria-hidden="true"></span><h3>Active routines</h3><p>Sport, travel and long workdays can make people curious about other correction options.</p></article>
  </div>
</section>

<section class="section section-ice explainer-section" id="lasik-explained">
  <div class="container split reverse-mobile">
    <div class="split-copy"><span class="eyebrow">LASIK, EXPLAINED</span><h2>What Is LASIK Eye Surgery?</h2><p>LASIK is laser eye surgery that reshapes the cornea—the clear front surface of the eye—to reduce certain prescriptions, including myopia, hyperopia and astigmatism. At a LASIK evaluation in Mumbai, an ophthalmologist checks prescription stability, corneal shape and thickness, tear film and overall eye health. These findings help determine whether LASIK, another option or no surgery is appropriate.</p><a class="text-link" href="<?= url('lasik-surgery-mumbai') ?>">Read the complete LASIK guide <span aria-hidden="true">→</span></a></div>
    <figure class="lasik-explainer-video">
      <video controls preload="none" poster="<?= e(asset('videos/lasik-explainer-poster.jpg')) ?>" width="960" height="540" aria-label="Illustrative animation explaining LASIK vision correction">
        <source src="<?= e(asset('videos/lasik-explainer.mp4')) ?>" type="video/mp4">
        Your browser does not support this video. Please use the written LASIK guide.
      </video>
      <figcaption>Illustrative animation—not a recording of a real procedure or a promise of treatment results.</figcaption>
    </figure>
  </div>
  <div class="container condition-grid">
    <article><span class="condition-symbol">−</span><h3>Myopia</h3><p>Nearsightedness can make distance objects blurred. A minus prescription compensates for the focusing pattern.</p></article>
    <article><span class="condition-symbol">+</span><h3>Hyperopia</h3><p>Farsightedness can contribute to near-work strain or blur, with symptoms varying by age and degree.</p></article>
    <article><span class="condition-symbol">∠</span><h3>Astigmatism</h3><p>Uneven focusing can cause distorted or shadowed vision and often occurs with myopia or hyperopia.</p></article>
  </div>
</section>

<section class="section" id="treatment-options">
  <div class="container section-heading"><div><span class="eyebrow">TREATMENT OPTIONS</span><h2>Different Eyes. Different Treatment Plans.</h2></div><p>The appropriate technique depends on the individual eye, not just a spectacle prescription or a preference for the newest-sounding technology. Illustrative images show eye checks and treatment planning—not procedures performed at Sentra.</p></div>
  <div class="container treatment-grid">
    <article class="treatment-card" style="--treatment-image:url('<?= e(asset('images/ophthalmic-diagnostic-test.webp')) ?>');--treatment-position:center 38%"><span class="treatment-index">LASER</span><h3>Blade-Free LASIK</h3><p>A femtosecond laser creates the flap before excimer-laser reshaping. Corneal structure, dry eye and eye health guide suitability.</p><a href="<?= url('blade-free-lasik-mumbai') ?>">How femtosecond LASIK works <span aria-hidden="true">→</span></a><small>Screening required · confirm current availability</small></article>
    <article class="treatment-card" style="--treatment-image:url('<?= e(asset('images/corneal-mapping-device.webp')) ?>');--treatment-position:center 45%"><span class="treatment-index">MAPPED</span><h3>Contoura Vision</h3><p>Topography information guides a personalised laser plan. Detailed mapping does not promise super-normal vision.</p><a href="<?= url('contoura-vision-mumbai') ?>">Explore topography-guided correction <span aria-hidden="true">→</span></a><small>Screening required</small></article>
    <article class="treatment-card" style="--treatment-image:url('<?= e(asset('images/lasik-consultation-papers.webp')) ?>');--treatment-position:center 42%"><span class="treatment-index">IMPLANT</span><h3>ICL</h3><p>A corrective lens is placed inside the eye without corneal reshaping. Intraocular measurements and follow-up are essential.</p><a href="<?= url('icl-surgery-mumbai') ?>">Understand implantable lenses <span aria-hidden="true">→</span></a><small>Screening required</small></article>
    <article class="treatment-card" style="--treatment-image:url('<?= e(asset('images/patient-speaking-with-ophthalmologist.webp')) ?>');--treatment-position:center 42%"><span class="treatment-index">SURFACE</span><h3>PRK</h3><p>Surface laser treatment avoids a LASIK flap but usually has a different early comfort and recovery pattern.</p><a href="<?= url('prk-eye-surgery-mumbai') ?>">Learn about surface treatment <span aria-hidden="true">→</span></a><small>Screening required · confirm availability</small></article>
    <article class="treatment-card" style="--treatment-image:url('<?= e(asset('images/indian-patient-eye-consultation.webp')) ?>');--treatment-position:center 42%"><span class="treatment-index">FLAPLESS</span><h3>SMILE</h3><p>SMILE removes a small lenticule through a small incision. Suitability and availability depend on the clinic and individual assessment.</p><a href="<?= url('smile-eye-surgery-mumbai') ?>">Read the educational SMILE guide <span aria-hidden="true">→</span></a><small>Availability requires clinic confirmation</small></article>
  </div>
</section>

<section class="section section-mist doctor-feature-section">
  <div class="container section-heading"><div><span class="eyebrow">DOCTOR-LED APPROACH</span><h2>Real Conversations With Eye Specialists.</h2></div><p>A consultation helps decide whether surgery is suitable, which alternatives matter and what realistic expectations look like.</p></div>
  <div class="container doctors-grid"><?php foreach ($doctors as $doctor) render('components/doctor-card', ['doctor' => $doctor]); ?></div>
</section>

<section class="section section-ice suitability-section" id="suitability-first">
  <div class="container split">
    <div><span class="eyebrow">SUITABILITY FIRST</span><h2>Not Every Eye Is Suitable for LASIK—That’s Why Screening Matters.</h2><p>The final recommendation follows an in-person examination. A website form or spectacle number cannot decide candidacy.</p><a class="button button-outline" href="<?= url('am-i-eligible-for-lasik') ?>">Review Eligibility Questions</a></div>
    <ol class="screening-list"><li><span>01</span><div><h3>Prescription &amp; stability</h3><p>Current refraction and how it has changed over time.</p></div></li><li><span>02</span><div><h3>Corneal shape &amp; thickness</h3><p>Mapping and measurements interpreted together.</p></div></li><li><span>03</span><div><h3>Ocular surface &amp; dry eye</h3><p>Symptoms, tear film and eyelid health.</p></div></li><li><span>04</span><div><h3>Retina &amp; overall eye health</h3><p>A comprehensive view beyond the cornea.</p></div></li><li><span>05</span><div><h3>Personal risk-benefit discussion</h3><p>Alternatives, uncertainties and your visual priorities.</p></div></li></ol>
  </div>
  <div class="container centered-link"><a class="text-link" href="<?= url('pre-lasik-eye-tests') ?>">See what each pre-LASIK test checks <span aria-hidden="true">→</span></a></div>
</section>

<section class="section section-navy journey-section" id="decision-journey">
  <div class="container"><span class="eyebrow light">YOUR DECISION JOURNEY</span><h2>A Careful Process, Not an Automatic Procedure.</h2><div class="journey-grid">
    <article><span>01</span><h3>Consultation</h3><p>Discuss your prescription, routine, concerns and expectations.</p></article><article><span>02</span><h3>Diagnostic Eye Testing</h3><p>Measure the cornea, ocular surface and overall eye health.</p></article><article><span>03</span><h3>Personalised Recommendation</h3><p>Understand suitable options—or why surgery may not be advised.</p></article><article><span>04</span><h3>Follow-up &amp; Recovery</h3><p>If treatment proceeds, follow individual aftercare and review guidance.</p></article>
  </div></div>
</section>

<section class="section section-mist lifestyle-section" id="lifestyle-possibilities">
  <div class="container section-heading"><div><span class="eyebrow">LIFESTYLE POSSIBILITIES</span><h2>What May Change After Vision Correction?</h2></div><p>Reduced dependence on lenses can make some routines feel simpler for suitable patients. Some people may still need spectacles for certain activities or with age.</p></div>
  <div class="container lifestyle-grid">
    <figure><img src="<?= asset('images/indian-young-adult-reading.webp') ?>" width="1024" height="768" loading="lazy" alt="Representative Indian young adult reading at home"><span class="lifestyle-photo-label" aria-hidden="true">Illustrative</span><figcaption>Reading &amp; quiet routines</figcaption></figure><figure><img src="<?= asset('images/indian-woman-city-commute.webp') ?>" width="1024" height="768" loading="lazy" alt="Representative Indian woman commuting in Mumbai"><span class="lifestyle-photo-label" aria-hidden="true">Illustrative</span><figcaption>Work &amp; city travel</figcaption></figure><figure><img src="<?= asset('images/indian-female-runner.webp') ?>" width="1024" height="768" loading="lazy" alt="Representative Indian woman running outdoors"><span class="lifestyle-photo-label" aria-hidden="true">Illustrative</span><figcaption>Sport &amp; activity</figcaption></figure><figure><img src="<?= asset('images/indian-man-clear-outdoors.webp') ?>" width="1024" height="768" loading="lazy" alt="Representative Indian man spending time outdoors"><span class="lifestyle-photo-label" aria-hidden="true">Illustrative</span><figcaption>Outdoor life</figcaption></figure>
  </div><p class="container image-disclaimer">Lifestyle photographs are illustrative and do not show treatment results.</p>
</section>

<section class="section section-ice cost-teaser" id="cost-transparency">
  <div class="container split"><div><span class="eyebrow">COST TRANSPARENCY</span><h2>What Does LASIK Surgery Cost in Mumbai?</h2><p>Cost varies by procedure type, evaluation, technology and case complexity. Ask whether a quote covers one or both eyes and which tests, medicines and follow-up visits are included.</p><p>A current written estimate follows assessment. No unverified tariffs or promotional offers are displayed here.</p><div class="button-row"><a class="button" href="<?= url('lasik-surgery-cost-mumbai') ?>">Read the Cost Guide</a><a class="button button-outline" href="<?= url('contact-us') ?>">Request an Estimate</a></div></div><div class="split-image image-frame"><img src="<?= asset('images/cost-discussion-indian-patient.webp') ?>" width="1024" height="768" loading="lazy" alt="Representative Indian couple discussing a healthcare estimate"><span class="image-label">Illustrative cost discussion</span></div></div>
</section>

<section class="section comparison-section" id="treatment-comparison">
  <div class="container section-heading"><div><span class="eyebrow">COMPARE CAREFULLY</span><h2>LASIK and Alternatives at a Glance.</h2></div><p>This summary supports a conversation; it does not rank procedures or replace an individual recommendation.</p></div>
  <div class="container table-wrap" tabindex="0" role="region" aria-label="Scrollable treatment comparison"><table><caption>General comparison of LASIK, Contoura Vision and ICL</caption><thead><tr><th>Question</th><th>LASIK</th><th>Contoura</th><th>ICL</th></tr></thead><tbody><tr><th>What changes?</th><td>Corneal shape</td><td>Corneal shape using topography guidance</td><td>A lens is placed inside the eye</td></tr><tr><th>Corneal flap?</th><td>Yes</td><td>Usually, as LASIK</td><td>No</td></tr><tr><th>Screening priorities</th><td>Cornea, tear film, eye health</td><td>Reliable maps plus LASIK workup</td><td>Chamber, endothelium, pressure, retina</td></tr><tr><th>Recovery</th><td>Individual and often faster than surface treatment</td><td>Similar LASIK considerations</td><td>Different intraocular aftercare</td></tr><tr><th>Ask the surgeon</th><td>Why laser?</td><td>Does mapping add benefit?</td><td>Why an implantable lens?</td></tr></tbody></table></div>
  <div class="container centered-link"><a class="text-link" href="<?= url('lasik-vs-contoura-vs-icl') ?>">Read the complete treatment comparison <span aria-hidden="true">→</span></a></div>
</section>

<section class="section section-blue honest-section" id="honest-expectations"><div class="container narrow"><span class="eyebrow light">HONEST EXPECTATIONS</span><h2>An Informed Decision Is a Better Decision.</h2><p>Dry eyes, glare, halos, fluctuating vision, under- or overcorrection and rarely serious complications are possible. Not every effect resolves on the same timetable, and some can persist.</p><p>Discuss alternatives and realistic expectations before consenting to elective treatment.</p><a class="button button-white" href="<?= url('lasik-risks-and-side-effects') ?>">Understand Risks &amp; Side Effects</a></div></section>

<section class="section section-mist recovery-preview" id="home-recovery"><div class="container"><span class="eyebrow">RECOVERY PREVIEW</span><h2>Healing Has Its Own Pace.</h2><div class="recovery-timeline"><article><span>First day</span><p>Arrange travel home and follow instructions on drops, rest and eye protection.</p></article><article><span>First week</span><p>Vision and comfort may fluctuate. Attend the planned review and avoid rubbing.</p></article><article><span>Following weeks</span><p>Return to activities only according to healing and surgeon-directed advice.</p></article><article><span>Ongoing</span><p>Follow-up monitors vision, symptoms and any longer-term concerns.</p></article></div><a class="text-link" href="<?= url('lasik-recovery-and-aftercare') ?>">Read recovery and urgent-warning guidance <span aria-hidden="true">→</span></a></div></section>

<section class="section section-mist visual-guide-section" id="visual-guide"><div class="container section-heading"><div><span class="eyebrow">VISUAL GUIDE</span><h2>Clear Labels. Honest Imagery.</h2></div><p>Official portraits and representative illustrative visuals are identified separately—never presented as patient results.</p></div><div class="container gallery-strip"><a href="<?= asset('images/ophthalmic-diagnostic-test.webp') ?>"><img src="<?= asset('images/ophthalmic-diagnostic-test.webp') ?>" width="1024" height="768" loading="lazy" alt="Illustrative diagnostic eye examination"><span>Illustrative diagnostic test</span></a><a href="<?= asset('images/premium-eye-clinic-reception-illustrative.webp') ?>"><img src="<?= asset('images/premium-eye-clinic-reception-illustrative.webp') ?>" width="1024" height="768" loading="lazy" alt="Illustrative non-branded eye clinic reception"><span>Illustrative clinic environment</span></a><a href="<?= asset('images/sentra-clinic-official.webp') ?>"><img src="<?= asset('images/sentra-clinic-official.webp') ?>" width="1280" height="960" loading="lazy" alt="Official Sentra clinic consultation room"><span>Official Sentra clinic image</span></a></div><div class="container centered-link"><a class="text-link" href="<?= url('photo-gallery') ?>">Open the complete gallery <span aria-hidden="true">→</span></a></div></section>

<section class="section section-ice patient-concerns" id="patient-concerns"><div class="container"><span class="eyebrow">WHAT PATIENTS COMMONLY ASK</span><h2>Concerns Deserve Straight Answers.</h2><div class="concern-grid"><article><h3>“What if LASIK is not right for me?”</h3><p>The surgeon can explain alternatives, postponement or remaining with glasses. Not operating is a valid recommendation.</p></article><article><h3>“Will I need reading glasses later?”</h3><p>Age-related near-vision changes can still occur after successful distance correction.</p></article><article><h3>“Can I compare costs before deciding?”</h3><p>Yes. Ask for a written estimate with the procedure, billing unit, inclusions and exclusions.</p></article></div><p class="image-disclaimer">No patient reviews are shown without documented consent and publication approval.</p></div></section>

<section class="section section-ice service-area-section" id="service-area"><div class="container split"><div class="service-area-copy"><span class="eyebrow">SERVICE GEOGRAPHY</span><h2>Malad East Clinic, Convenient for Mumbai’s Western Suburbs.</h2><p>The clinic locality is Malad East. <?php if (clinic_contact_is_verified()): ?>See the confirmed address and map details on the contact page.<?php else: ?>Exact street address, landmark and map pin: Confirm.<?php endif; ?> Nearby locality links describe service-area information—not additional branches.</p><a class="text-link" href="<?= url('contact') ?>"><?php if (clinic_contact_is_verified()): ?>Address and directions<?php else: ?>Address, directions and map: Confirm<?php endif; ?> <span aria-hidden="true">→</span></a></div><div class="locality-links"><a href="<?= url('lasik-in-malad-east') ?>">Malad East <small>Clinic locality</small></a><a href="<?= url('lasik-in-malad-west') ?>">Malad West <small>Service area</small></a><a href="<?= url('lasik-for-goregaon-patients') ?>">Goregaon <small>Service area</small></a><a href="<?= url('lasik-for-kandivali-patients') ?>">Kandivali <small>Service area</small></a><a href="<?= url('lasik-for-borivali-patients') ?>">Borivali <small>Service area</small></a></div></div></section>

<section class="section section-ice home-faq-section" id="home-faqs"><div class="container faq-layout"><div class="faq-intro"><span class="eyebrow">LASIK FAQs</span><h2>Start With the Questions That Matter.</h2><p>Short answers for early research, with more detail available throughout the patient guide.</p><a class="button button-outline" href="<?= url('lasik-faqs') ?>">View All FAQs</a></div><?php render('components/faq', ['faqs' => $faqs]); ?></div></section>

<section class="section section-mist"><div class="container section-heading"><div><span class="eyebrow">PATIENT EDUCATION</span><h2>Read Before You Decide.</h2></div><a class="text-link" href="<?= url('blog') ?>">Visit the education blog <span aria-hidden="true">→</span></a></div><div class="container article-grid"><?php foreach ($articles as $article) render('components/article-card', ['article' => $article]); ?></div></section>

<section class="section section-navy quick-book" id="book-evaluation"><div class="container split quick-book-layout"><div class="quick-book-info"><span class="eyebrow light">REQUEST AN EVALUATION</span><h2>Have Questions About LASIK?</h2><p>Share your details and the clinic team can respond about a possible eye evaluation at Sentra Eye Hospital, Malad East.</p><div class="quick-contact"><a class="quick-contact-card" href="tel:<?= e(preg_replace('/[^+\d]/', '', clinic_public_primary_phone())) ?>"><span class="quick-contact-label">Call the clinic</span><strong><?= e(clinic_public_primary_phone()) ?></strong><span class="quick-contact-arrow" aria-hidden="true">↗</span></a><a class="quick-contact-card" href="<?= e(whatsapp_url()) ?>" rel="noopener"><span class="quick-contact-label">WhatsApp</span><strong>Message our team</strong><span class="quick-contact-arrow" aria-hidden="true">↗</span></a></div><p class="microcopy">For urgent eye symptoms, seek direct prompt medical assessment rather than using this form.</p></div><div class="form-card quick-book-form"><span class="eyebrow">YOUR NEXT STEP</span><h3>Request an appointment</h3><?php render('components/lead-form', ['type' => 'appointment', 'compact' => true]); ?></div></div></section>
<?php endif; ?>
