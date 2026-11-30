<?php render('components/breadcrumb', ['current' => $page['h1']]); ?>
<section class="inner-hero"><div class="container inner-hero-grid"><div><span class="eyebrow"><?= e($page['eyebrow']) ?></span><h1><?= e($page['h1']) ?></h1><p class="hero-lead"><?= e($page['intro']) ?></p><a class="button" href="<?= url('book-lasik-evaluation') ?>">Request a written estimate <span aria-hidden="true">→</span></a></div><figure class="inner-hero-image"><img src="<?= asset('images/' . ($page['image'] ?? 'cost-discussion-indian-patient.webp')) ?>" width="1024" height="768" alt="Illustrative discussion of a written eye-care estimate"><figcaption>Illustrative comparison—no clinic price is built into this tool</figcaption></figure></div></section>
<section class="section section-ice"><div class="container form-page-grid"><div class="form-page-copy"><span class="eyebrow">YOUR NUMBERS ONLY</span><h2>Compare a quote with your own annual spending.</h2><p>Enter a written quote for the planned treatment and your current yearly spending on glasses or contact lenses. The result is a simple arithmetic comparison, not a price estimate.</p><ul class="check-list"><li>No clinic price or treatment recommendation is assumed.</li><li>Future glasses, medicines, follow-up and inflation are not included.</li><li>Not having surgery remains a valid choice.</li></ul></div><div class="form-card standalone"><h2>Enter your figures</h2><form method="get" action="<?= url('lasik-cost-calculator') ?>" class="calculator-form">
  <label for="annual_spend">Your annual glasses and contact-lens spend (₹)</label>
  <input id="annual_spend" name="annual_spend" type="number" min="0" max="10000000" step="100" required value="<?= $calculator['annual_spend'] !== null ? e(number_format($calculator['annual_spend'], 0, '.', '')) : '' ?>">
  <label for="quoted_amount">Written quote for planned treatment (₹)</label>
  <input id="quoted_amount" name="quoted_amount" type="number" min="0" max="100000000" step="100" required value="<?= $calculator['quoted_amount'] !== null ? e(number_format($calculator['quoted_amount'], 0, '.', '')) : '' ?>">
  <label for="years">Comparison period (years)</label>
  <input id="years" name="years" type="number" min="1" max="30" step="1" value="<?= e((string)$calculator['years']) ?>">
  <button class="button" type="submit">Calculate my comparison</button>
</form>
<?php if ($calculator['submitted']): ?>
  <?php if ($calculator['valid']): ?>
    <?php $breakEven = $calculator['break_even']; $years = $calculator['years']; $periodSpend = $calculator['annual_spend'] * $years; ?>
    <div class="calculator-result" role="status" aria-live="polite"><h3>Your entered figures</h3><p>At ₹<?= number_format($calculator['annual_spend'], 0) ?> per year, your entered spending totals ₹<?= number_format($periodSpend, 0) ?> over <?= e((string)$years) ?> years.</p><p>Dividing your written quote by that annual amount gives an arithmetic break-even point of <strong><?= number_format($breakEven, 1) ?> years</strong>, before other costs or changes.</p></div>
  <?php else: ?>
    <p class="urgent-note" role="status">Enter valid amounts from ₹0 to the displayed limits; annual spending must be above ₹0 to calculate a break-even point.</p>
  <?php endif; ?>
<?php endif; ?>
</div></div></section>
<section class="section"><div class="container narrow"><h2>What this calculation leaves out</h2><p>It does not account for future price changes, investment returns, replacement glasses, lens solution, eye examinations, medicines, recovery, complications or any continuing need for spectacles. A clinic quote may cover different services, so compare its written inclusions and exclusions.</p><p>The calculator cannot assess whether LASIK or another procedure is appropriate. Discuss the risks, alternatives and follow-up with an ophthalmologist before deciding.</p><p><a class="text-link" href="<?= url('lasik-surgery-cost-mumbai') ?>">Read the cost and written-estimate guide <span aria-hidden="true">→</span></a></p></div></section>
<?php render('components/seo-related-links', ['relatedLinks' => $relatedLinks ?? [], 'currentSlug' => $canonicalSlug ?? 'lasik-cost-calculator']); ?>
<?php render('components/cta', ['heading' => 'Need a current written quote?', 'text' => 'Request an evaluation and ask the clinic to list the procedure, billing unit, inclusions and exclusions.']); ?>
