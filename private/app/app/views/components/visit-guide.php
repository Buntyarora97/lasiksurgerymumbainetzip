<article class="section clinical-content"><div class="container prose narrow">
<?php foreach ($guide['sections'] as $section): ?>
  <section class="doc-copy-section">
    <h2><?= e($section['heading']) ?></h2>
    <p><?= e($section['body']) ?></p>
    <?php if (!empty($section['table'])): ?>
      <div class="table-wrap"><table>
        <thead><tr><?php foreach ($section['table'][0] as $cell): ?><th scope="col"><?= e($cell) ?></th><?php endforeach; ?></tr></thead>
        <tbody><?php foreach (array_slice($section['table'], 1) as $row): ?><tr><?php foreach ($row as $cell): ?><td><?= e($cell) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
      </table></div>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
<?php if (!empty($guide['faqs'])): ?>
  <section><h2>Questions patients ask</h2><?php render('components/faq', ['faqs' => $guide['faqs']]); ?></section>
<?php endif; ?>
<?php if (!empty($guide['links'])): ?>
  <nav class="doc-copy-related" aria-label="Related patient guides"><ul>
    <?php foreach ($guide['links'] as $link): ?><li><a href="<?= e(url($link['path'])) ?>"><?= e($link['label']) ?></a></li><?php endforeach; ?>
  </ul></nav>
<?php endif; ?>
<?php if (!empty($guide['reference'])): ?>
  <p><a href="https://www.rcophth.ac.uk/patients/refractive-surgery/">Patient information on refractive surgery from the Royal College of Ophthalmologists</a></p>
<?php endif; ?>
</div></article>
