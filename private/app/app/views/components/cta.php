<section class="cta-band">
  <div class="container cta-inner">
    <div><span class="eyebrow light">PERSONALISED GUIDANCE</span><h2><?= e($heading ?? 'Discuss the right option for your eyes') ?></h2><p><?= e($text ?? 'Request an evaluation at Sentra Clinic & Hospital, Malad East. Suitability and results vary from person to person.') ?></p></div>
    <div class="cta-actions"><a class="button button-white" href="<?= url('book-lasik-evaluation') ?>">Book a LASIK Evaluation <span aria-hidden="true">→</span></a><a class="button button-ghost" href="tel:<?= e(preg_replace('/[^+\d]/', '', clinic_public_primary_phone())) ?>">Call the clinic</a></div>
  </div>
</section>
