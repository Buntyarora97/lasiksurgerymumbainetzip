<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/app/core/bootstrap.php';

$pdo = Database::connection();
if (!$pdo instanceof PDO) {
    fwrite(STDERR, "Database connection is unavailable.\n");
    exit(1);
}

$content = require APP_PATH . '/content.php';
$insert = $pdo->prepare(
    "INSERT IGNORE INTO pages
      (slug, h1, hero_subtitle, intro, body, page_template, status, canonical_url, seo_title, meta_description)
     VALUES
      (:slug, :h1, :hero_subtitle, :intro, NULL, :page_template, 'published', :canonical_url, :seo_title, :meta_description)"
);

$added = 0;
foreach ($content['pages'] as $slug => $page) {
    $insert->execute([
        'slug' => $slug,
        'h1' => $page['h1'] ?? $page['title'],
        'hero_subtitle' => $page['intro'] ?? null,
        'intro' => $page['intro'] ?? null,
        'page_template' => $page['page_template'] ?? 'clinical-page',
        'canonical_url' => Seo::canonical($slug),
        'seo_title' => $page['title'],
        'meta_description' => $page['meta'],
    ]);
    $added += $insert->rowCount();
}

fwrite(STDOUT, "Inserted $added missing static page record(s); existing page edits were left unchanged.\n");
