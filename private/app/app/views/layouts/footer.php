</main>
<?php $contactVerified = clinic_contact_is_verified(); $primaryPhone = clinic_public_primary_phone(); $primaryTel = preg_replace('/[^+\d]/', '', $primaryPhone); $secondaryPhone = clinic_public_secondary_phone(); $secondaryTel = preg_replace('/[^+\d]/', '', $secondaryPhone); ?>
<footer class="site-footer" id="site-footer">
  <div class="container footer-cta">
    <div class="footer-cta-copy">
      <span class="eyebrow light">PERSONALISED EYE EVALUATION</span>
      <h2>Start with a conversation.</h2>
      <p>Bring your questions and discuss suitable vision-correction options with the Sentra Eye Hospital team.</p>
    </div>
    <div class="footer-cta-actions">
      <a class="button button-white" href="<?= url('book-lasik-evaluation') ?>">Book an evaluation <span aria-hidden="true">→</span></a>
      <a class="footer-call-link" href="tel:<?= e($primaryTel) ?>">Call <?= e($primaryPhone) ?></a>
    </div>
  </div>
  <div class="container footer-grid">
    <div class="footer-brand">
      <a class="brand brand-footer" href="/"><img src="<?= asset('images/sentra-logo.png') ?>" width="62" height="53" alt="Sentra Eyecare"><span><strong>LASIK Surgery</strong><small>Mumbai</small></span></a>
      <p>A LASIK information and appointment website for <strong><?= e(setting('clinic_name', 'Sentra Eye Hospital')) ?></strong>.</p>
      <a class="text-link light" href="<?= e(setting('parent_website', 'https://sentraclinic.com/')) ?>" rel="noopener">Visit the main Sentra website <span aria-hidden="true">↗</span></a>
    </div>
    <div class="footer-nav-group"><h2>Treatments</h2><ul>
      <li><a href="<?= url('lasik-surgery-mumbai') ?>">LASIK overview</a></li><li><a href="<?= url('blade-free-lasik-mumbai') ?>">Blade-Free LASIK</a></li><li><a href="<?= url('contoura-vision-mumbai') ?>">Contoura Vision</a></li><li><a href="<?= url('icl-surgery-mumbai') ?>">ICL Surgery</a></li><li><a href="<?= url('prk-eye-surgery-mumbai') ?>">PRK</a></li><li><a href="<?= url('lasik-surgery-cost-mumbai') ?>">Cost guide</a></li>
    </ul></div>
    <div class="footer-nav-group"><h2>Patient guide</h2><ul>
      <li><a href="<?= url('am-i-eligible-for-lasik') ?>">Eligibility</a></li><li><a href="<?= url('pre-lasik-eye-tests') ?>">Pre-LASIK tests</a></li><li><a href="<?= url('lasik-types') ?>">Compare procedure types</a></li><li><a href="<?= url('specs-removal-surgery') ?>">Specs removal guide</a></li><li><a href="<?= url('lasik-surgery-procedure') ?>">Procedure</a></li><li><a href="<?= url('lasik-recovery-and-aftercare') ?>">Recovery</a></li><li><a href="<?= url('lasik-risks-and-side-effects') ?>">Risks</a></li><li><a href="<?= url('lasik-faqs') ?>">FAQs</a></li><li><a href="<?= url('blog') ?>">Education blog</a></li>
    </ul></div>
    <div class="footer-contact"><h2><?= e(setting('clinic_name', 'Sentra Eye Hospital')) ?></h2>
      <address><?= $contactVerified ? e(setting('address', 'Confirm')) : 'Full address: Confirm' ?></address>
      <a class="footer-phone" href="tel:<?= e($primaryTel) ?>"><?= e($primaryPhone) ?></a><a href="tel:<?= e($secondaryTel) ?>"><?= e($secondaryPhone) ?></a><?php if ($contactVerified): ?><a href="mailto:<?= e(setting('email', 'sentramalad@gmail.com')) ?>"><?= e(setting('email', 'sentramalad@gmail.com')) ?></a><?php else: ?><span>Email: Confirm</span><?php endif; ?><a class="footer-directions" href="<?= url('contact-us') ?>">Directions &amp; contact <span aria-hidden="true">→</span></a>
    </div>
  </div>
  <div class="container footer-bottom"><span>© <?= date('Y') ?> Sentra Eye Hospital. General education only; not a diagnosis or treatment promise.</span><div><a href="<?= url('editorial-policy') ?>">Editorial policy</a><a href="<?= url('privacy-policy') ?>">Privacy</a><a href="<?= url('terms') ?>">Terms of use</a><a href="<?= url('medical-disclaimer') ?>">Medical disclaimer</a><a href="<?= url('sitemap') ?>">HTML sitemap</a></div></div>
</footer>
<nav class="mobile-action-bar" aria-label="Quick contact"><a href="tel:<?= e($primaryTel) ?>">Call</a><a href="<?= e(whatsapp_url()) ?>" rel="noopener">WhatsApp</a><a href="<?= url('book-lasik-evaluation') ?>">Book Evaluation</a></nav>
</body></html>
