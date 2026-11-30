<?php render('components/breadcrumb', ['current' => $article['title']]); ?>
<article class="article-detail blog-article-detail"><header class="container article-header blog-article-header"><span class="eyebrow"><?= e($article['category']) ?></span><h1><?= e($article['title']) ?></h1><p class="hero-lead"><?= e($article['excerpt']) ?></p><div class="article-byline"><span>By <?= e($article['author']) ?></span><time datetime="<?= date(DATE_ATOM, strtotime($article['published_at'])) ?>"><?= date('d F Y', strtotime($article['published_at'])) ?></time><span><?= Article::readingTime($article['body']) ?> min read</span></div></header><div class="container article-cover blog-article-cover"><img src="<?= e(Article::coverSource($article)) ?>" width="1024" height="768" alt="<?= e(Article::coverAlt($article)) ?>"><span><?= e(Article::coverDisclosure($article)) ?></span></div><div class="container prose article-body blog-article-body">
<?php
$body = str_replace(["\r\n", "\r"], "\n", trim($article['body']));
$body = preg_replace_callback(
    '/^(##[^\n]+)\n(?!\n)/m',
    static fn(array $match): string => $match[1] . "\n\n",
    $body
) ?? $body;
$paragraphs = preg_split('/\n[ \t]*\n/', $body) ?: [];
foreach ($paragraphs as $p):
    $p = trim($p);
    if (str_starts_with($p, '## ')): ?>
      <h2><?= e(substr($p, 3)) ?></h2>
    <?php elseif (preg_match('/^Q:\s*(.+?)\R+A:\s*(.+)$/s', $p, $faq)): ?>
      <div class="article-inline-faq"><h3><?= e(trim($faq[1])) ?></h3><p><?= e(trim($faq[2])) ?></p></div>
    <?php else:
      $parts = preg_split('/(\[[^\]]+\]\(\/[a-z0-9\/-]+\))/', $p, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$p]; ?>
      <p><?php foreach ($parts as $part):
          if (preg_match('/^\[([^\]]+)\]\((\/[a-z0-9\/-]+)\)$/', $part, $link)): ?><a href="<?= e($link[2]) ?>"><?= e($link[1]) ?></a><?php else: ?><?= e($part) ?><?php endif;
      endforeach; ?></p>
    <?php endif;
endforeach;
?>
<div class="review-box"><strong>Clinical review status</strong><p><?= !empty($article['reviewed_by']) ? 'Reviewed by ' . e($article['reviewed_by']) . '.' : 'The site owner confirmed this article was reviewed; reviewer details are not published on this page. Treat this as general patient education, not personal medical advice.' ?></p></div><h2>Recognised medical references</h2><ul><li><a href="https://www.aao.org/eye-health/glasses-contacts/lasik" rel="noopener external">American Academy of Ophthalmology: LASIK</a></li><li><a href="https://www.fda.gov/medical-devices/lasik/what-are-risks-and-how-can-i-find-right-doctor-me" rel="noopener external">US FDA: LASIK risks</a></li></ul></div></article>
<?php if ($related): ?><section class="section section-mist"><div class="container"><h2>Related reading</h2><div class="article-grid two"><?php foreach ($related as $article) render('components/article-card', ['article' => $article]); ?></div></div></section><?php endif; ?>
<?php render('components/cta'); ?>
