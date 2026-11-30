<?php $contactVerified = clinic_contact_is_verified(); $primaryPhone = clinic_public_primary_phone(); $primaryTel = preg_replace('/[^+\d]/', '', $primaryPhone); ?>
<div class="utility">
  <div class="container utility-inner">
  <span><?= e(setting('clinic_name', 'Sentra Eye Hospital')) ?></span>
    <div class="utility-contact"><a href="tel:<?= e($primaryTel) ?>"><?= e($primaryPhone) ?></a><span class="utility-location">Malad East, Mumbai</span></div>
  </div>
</div>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="/" aria-label="LASIK Surgery Mumbai home">
      <img src="<?= asset('images/sentra-logo.png') ?>" width="54" height="46" alt="Sentra Eye Hospital">
      <span><strong>LASIK Surgery</strong><small>Sentra Eye Hospital · Mumbai</small></span>
    </a>
    <nav class="desktop-nav" aria-label="Primary navigation">
      <a href="/"<?= active_nav(['/']) ?>>Home</a>
      <a href="<?= url('lasik-surgery-mumbai') ?>"<?= active_nav(['/lasik-surgery-mumbai']) ?>>About LASIK</a>
       <details class="nav-details"><summary>Treatments <span class="nav-caret" aria-hidden="true">⌄</span></summary><div class="nav-popover">
         <a href="<?= url('lasik-types') ?>">Compare treatment types</a><a href="<?= url('blade-free-lasik-mumbai') ?>">Blade-Free LASIK</a><a href="<?= url('contoura-vision-mumbai') ?>">Contoura Vision</a><a href="<?= url('icl-surgery-mumbai') ?>">ICL</a><a href="<?= url('prk-eye-surgery-mumbai') ?>">PRK</a><a href="<?= url('smile-eye-surgery-mumbai') ?>">SMILE overview</a><a href="<?= url('refractive-lens-exchange') ?>">Refractive lens exchange</a><a href="<?= url('presbyopia-treatment') ?>">Near-vision options</a>
      </div></details>
      <a href="<?= url('lasik-surgery-cost-mumbai') ?>"<?= active_nav(['/lasik-surgery-cost-mumbai']) ?>>Cost</a>
      <a href="<?= url('our-doctors') ?>"<?= active_nav(['/our-doctors', '/dr-shraddha-sureka', '/dr-rohit-modi']) ?>>Doctors</a>
        <details class="nav-details"><summary>Patient Guide <span class="nav-caret" aria-hidden="true">⌄</span></summary><div class="nav-popover nav-popover-wide">
         <div class="nav-popover-group"><strong>Plan an evaluation</strong><a href="<?= url('am-i-eligible-for-lasik') ?>">Eligibility</a><a href="<?= url('pre-lasik-eye-tests') ?>">Eye tests</a><a href="<?= url('lasik-surgery-procedure') ?>">Procedure</a><a href="<?= url('lasik-recovery-and-aftercare') ?>">Recovery and aftercare</a><a href="<?= url('lasik-risks-and-side-effects') ?>">Risks and side effects</a><a href="<?= url('after-lasik-symptoms') ?>">After-LASIK symptoms</a><a href="<?= url('lasik-age-and-eye-power-limit') ?>">Age and eye power</a></div>
         <div class="nav-popover-group"><strong>Compare options</strong><a href="<?= url('lasik-vs-contoura-vs-icl') ?>">LASIK, Contoura and ICL</a><a href="<?= url('lasik-vs-smile') ?>">LASIK vs SMILE</a><a href="<?= url('lasik-vs-icl') ?>">LASIK vs ICL</a><a href="<?= url('lasik-vs-prk') ?>">LASIK vs PRK</a><a href="<?= url('contoura-vs-smile') ?>">Contoura vs SMILE</a><a href="<?= url('lasik-vs-glasses-vs-contact-lenses') ?>">Surgery vs glasses and contacts</a><a href="<?= url('femto-lasik-vs-contoura-vision') ?>">Femto vs Contoura</a></div>
         <div class="nav-popover-group"><strong>Conditions and locations</strong><a href="<?= url('conditions/myopia') ?>">Myopia</a><a href="<?= url('conditions/hyperopia') ?>">Hyperopia</a><a href="<?= url('conditions/astigmatism') ?>">Astigmatism</a><a href="<?= url('conditions/high-myopia') ?>">High myopia</a><a href="<?= url('conditions/thin-cornea') ?>">Thin cornea</a><a href="<?= url('dry-eye-treatment') ?>">Dry eye</a><a href="<?= url('lasik-surgery-malad') ?>">Malad clinic</a><a href="<?= url('lasik-for-outstation-patients') ?>">Outstation patients</a></div>
      </div></details>
      <a href="<?= url('lasik-faqs') ?>"<?= active_nav(['/lasik-faqs']) ?>>FAQs</a>
      <a href="<?= url('blog') ?>"<?= active_nav(['/blog']) ?>>Blog</a>
    </nav>
    <a class="button button-small header-cta" href="<?= url('book-lasik-evaluation') ?>">Book Evaluation <span aria-hidden="true">→</span></a>
    <details class="mobile-menu"><summary><span>Menu</span><span class="menu-lines" aria-hidden="true"></span></summary><nav aria-label="Mobile navigation">
       <a href="/">Home</a><a href="<?= url('about-sentra-lasik') ?>">About Sentra LASIK</a><a href="<?= url('lasik-surgery-mumbai') ?>">LASIK overview</a>
      <a href="<?= url('blade-free-lasik-mumbai') ?>">Blade-Free LASIK</a><a href="<?= url('contoura-vision-mumbai') ?>">Contoura Vision</a><a href="<?= url('icl-surgery-mumbai') ?>">ICL Surgery</a><a href="<?= url('prk-eye-surgery-mumbai') ?>">PRK</a><a href="<?= url('smile-eye-surgery-mumbai') ?>">SMILE overview</a>
       <a href="<?= url('lasik-surgery-cost-mumbai') ?>">Cost guide</a><a href="<?= url('lasik-emi-insurance') ?>">Insurance and payment</a><a href="<?= url('lasik-cost-calculator') ?>">Cost calculator</a>
       <a href="<?= url('am-i-eligible-for-lasik') ?>">Eligibility</a><a href="<?= url('pre-lasik-eye-tests') ?>">Pre-LASIK tests</a><a href="<?= url('lasik-recovery-and-aftercare') ?>">Recovery</a><a href="<?= url('lasik-risks-and-side-effects') ?>">Risks</a><a href="<?= url('lasik-vs-icl') ?>">Compare procedures</a>
       <a href="<?= url('conditions/myopia') ?>">Myopia</a><a href="<?= url('conditions/astigmatism') ?>">Astigmatism</a><a href="<?= url('conditions/thin-cornea') ?>">Thin cornea</a><a href="<?= url('lasik-surgery-malad') ?>">Malad East clinic</a><a href="<?= url('lasik-surgery-goregaon') ?>">Goregaon</a><a href="<?= url('lasik-surgery-kandivali') ?>">Kandivali</a><a href="<?= url('lasik-surgery-borivali') ?>">Borivali</a>
       <a href="<?= url('our-doctors') ?>">Our Doctors</a><a href="<?= url('lasik-faqs') ?>">FAQs</a><a href="<?= url('blog') ?>">Blog</a><a href="<?= url('photo-gallery') ?>">Gallery</a><a href="<?= url('contact-us') ?>">Contact</a><a href="<?= url('sitemap') ?>">All pages</a><a class="button" href="<?= url('book-lasik-evaluation') ?>">Book LASIK Evaluation</a>
    </nav></details>
  </div>
</header>
<main id="main-content">
<?php render('components/flash'); ?>
