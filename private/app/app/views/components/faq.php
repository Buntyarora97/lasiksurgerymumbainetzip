<div class="faq-list">
<?php foreach (($faqs ?? []) as $faq): ?>
  <details class="faq-item"><summary><?= e($faq['question']) ?><span aria-hidden="true">+</span></summary><div class="faq-answer"><p><?= e($faq['answer']) ?></p></div></details>
<?php endforeach; ?>
</div>
