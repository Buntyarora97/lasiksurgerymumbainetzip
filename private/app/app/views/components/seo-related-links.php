<?php
$relatedLinks = $relatedLinks ?? [];
$currentSlug = Seo::canonicalPageSlug(trim((string)($currentSlug ?? ''), '/'));
$items = [];
foreach ($relatedLinks as $target) {
    if (!is_array($target)) continue;
    $slug = Seo::canonicalPageSlug(trim((string)($target['slug'] ?? ''), '/'));
    $label = trim((string)($target['label'] ?? ''));
    if ($slug === '' || $slug === $currentSlug || $label === '') continue;
    $items[$slug] = ['slug' => $slug, 'label' => $label];
}
?>
<?php if ($items !== []): ?>
<section class="section">
  <div class="container">
    <nav class="doc-copy-related" aria-label="Related patient guides">
      <h2>Related patient guides</h2>
      <ul class="doc-copy-related-list">
        <?php foreach ($items as $item): ?>
          <li><a href="<?= e(url($item['slug'])) ?>"><?= e($item['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
  </div>
</section>
<?php endif; ?>
