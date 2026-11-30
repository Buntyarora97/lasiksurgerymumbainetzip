<?php render('components/breadcrumb', ['current' => 'HTML Sitemap']); ?>
<section class="inner-hero simple">
  <div class="container narrow">
    <span class="eyebrow">SITE DIRECTORY</span>
    <h1><?= e($pageHeading ?? 'LASIK Surgery Mumbai Site Map') ?></h1>
    <p class="hero-lead">Browse patient information, clinic pages and published LASIK guides. Appointment availability and procedure options should be confirmed with the clinic.</p>
  </div>
</section>
<section class="section">
  <div class="container content-layout">
    <div class="prose">
      <h2>Website pages</h2>
      <ul class="site-map-list">
        <?php foreach ($pages as $item): ?>
          <li><a href="<?= e(url($item['path'])) ?>"><?= e($item['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <?php if (!empty($articles)): ?>
        <h2>Published guides</h2>
        <ul class="site-map-list">
          <?php foreach ($articles as $article): ?>
            <li><a href="<?= e(url('blog/' . $article['slug'])) ?>"><?= e($article['title']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</section>
