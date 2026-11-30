<?php
$quizQuestions = $quizQuestions ?? [];
?>
<?php if ($quizQuestions): ?>
<div class="eligibility-quiz" data-eligibility-quiz data-whatsapp-url="<?= e(whatsapp_url()) ?>">
  <span class="eyebrow">2-MINUTE CHECK</span>
  <h2>The 8 questions</h2>
  <p class="quiz-intro">This gives general guidance only, not a diagnosis or a decision about surgery. Your answers stay in this browser and are not sent to the clinic.</p>
  <form class="quiz-form" method="post" action="<?= url('actions/leads') ?>" novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="lead_type" value="appointment">
    <input type="hidden" name="quiz_submission" value="1">
    <input type="hidden" name="referral_page" value="<?= e(request_path()) ?>">
    <input type="hidden" name="interest" value="Unsure">
    <input type="hidden" name="message" value="Eligibility check completed; the visitor requested contact and a WhatsApp summary. Quiz answers are not stored.">
    <input type="hidden" name="utm_source" value="<?= old($_GET, 'utm_source') ?>">
    <input type="hidden" name="utm_medium" value="<?= old($_GET, 'utm_medium') ?>">
    <div class="quiz-question-grid">
      <?php foreach ($quizQuestions as $question): ?>
        <div class="field">
          <label for="eligibility-<?= e($question['id']) ?>"><?= e($question['label']) ?></label>
          <select id="eligibility-<?= e($question['id']) ?>" name="<?= e($question['id']) ?>" required>
            <option value="">Choose an answer</option>
            <?php foreach ($question['options'] as $option): ?><option value="<?= e($option) ?>"><?= e($option) ?></option><?php endforeach; ?>
          </select>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="quiz-contact">
      <h3>Get your general result</h3>
      <p>To reveal the result, share contact details and consent to the clinic following up. Your eight answers are not included in the enquiry.</p>
      <div class="form-grid">
        <div class="field"><label for="eligibility-name">Full name <span aria-hidden="true">*</span></label><input id="eligibility-name" name="name" type="text" required maxlength="120" autocomplete="name"></div>
        <div class="field"><label for="eligibility-phone">Mobile number <span aria-hidden="true">*</span></label><input id="eligibility-phone" name="phone" type="tel" required maxlength="30" autocomplete="tel" inputmode="tel" placeholder="e.g. 98765 43210"></div>
      </div>
      <div class="consent"><input id="eligibility-contact-consent" type="checkbox" name="consent" value="1" required><label for="eligibility-contact-consent">I consent to Sentra Eye Hospital contacting me about this enquiry, as explained in the <a href="<?= url('privacy-policy') ?>">Privacy Policy</a>. <span aria-hidden="true">*</span></label></div>
      <div class="consent"><input id="eligibility-whatsapp-consent" type="checkbox" name="whatsapp_opt_in" value="1" required><label for="eligibility-whatsapp-consent">I agree to open WhatsApp with my general result summary. I will review and send the message myself. <span aria-hidden="true">*</span></label></div>
    </div>
    <p class="quiz-error" role="alert" data-quiz-error hidden></p>
    <button class="button" type="submit" data-quiz-submit>Show my general result <span aria-hidden="true">→</span></button>
    <p class="form-note">For urgent symptoms, seek prompt medical assessment. This check cannot determine whether a procedure is safe for you.</p>
  </form>
  <section class="quiz-result" data-quiz-result aria-live="polite" hidden>
    <span class="eyebrow">GENERAL GUIDANCE ONLY</span>
    <h3 data-quiz-result-title></h3>
    <p data-quiz-result-message></p>
    <p class="form-note">This is not a diagnosis or a guarantee of eligibility. A full eye evaluation is needed to confirm suitability.</p>
    <a class="button" data-quiz-whatsapp target="_blank" rel="noopener">Open WhatsApp summary</a>
  </section>
</div>
<script defer src="<?= asset('js/eligibility-quiz.js') ?>"></script>
<?php endif; ?>
