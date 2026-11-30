<?php
$exactBlueprint = !empty($meta['exact_blueprint']);
$title = $exactBlueprint
    ? (string)($meta['title'] ?? '')
    : Seo::title($meta['title'] ?? setting('default_seo_title', 'LASIK Surgery Mumbai'));
$description = $exactBlueprint
    ? (string)($meta['description'] ?? '')
    : Seo::description($meta['description'] ?? setting('default_seo_description', ''));
$canonical = $meta['canonical'] ?? Seo::canonical(ltrim(request_path(), '/'));
$ogImage = $meta['og_image'] ?? config('base_url') . asset('images/lasik-mumbai-social-banner.jpg');
$ogImageAlt = $meta['og_image_alt'] ?? 'LASIK Surgery Mumbai at Sentra Clinic & Hospital, Malad East';
$previewHost = (string)(parse_url((string)config('base_url'), PHP_URL_HOST) ?: '');
$isPreview = config('app_env') !== 'production' || str_ends_with($previewHost, '.replit.dev');
?><!doctype html>
<html lang="<?= e($meta['lang'] ?? 'en-IN') ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <meta name="description" content="<?= e($description) ?>">
  <?php if (!empty($meta['keywords'])): ?><meta name="keywords" content="<?= e($meta['keywords']) ?>"><?php endif; ?>
  <link rel="canonical" href="<?= e($canonical) ?>">
  <?php foreach (($meta['hreflang'] ?? []) as $language => $path): ?><link rel="alternate" hreflang="<?= e($language) ?>" href="<?= e(Seo::canonical($path)) ?>"><?php endforeach; ?>
  <?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex,nofollow"><?php elseif ($isPreview): ?><meta name="robots" content="noindex,follow"><?php endif; ?>
  <meta name="theme-color" content="#092F4E">
  <meta property="og:site_name" content="LASIK Surgery Mumbai — Sentra Eye Hospital">
  <meta property="og:locale" content="<?= e(str_replace('-', '_', $meta['lang'] ?? 'en-IN')) ?>">
  <meta property="og:title" content="<?= e($title) ?>">
  <meta property="og:description" content="<?= e($description) ?>">
  <meta property="og:url" content="<?= e($canonical) ?>">
  <meta property="og:type" content="<?= e($meta['og_type'] ?? 'website') ?>">
  <meta property="og:image" content="<?= e($ogImage) ?>">
  <meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="<?= e($ogImageAlt) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($title) ?>">
  <meta name="twitter:description" content="<?= e($description) ?>">
  <meta name="twitter:image" content="<?= e($ogImage) ?>">
  <meta name="twitter:image:alt" content="<?= e($ogImageAlt) ?>">
  <link rel="icon" href="<?= asset('images/favicon.png') ?>" type="image/png">
  <?php if (request_path() === '/'): ?><link rel="preload" href="<?= asset('videos/eye-surgery-hero-poster.jpg') ?>" as="image" fetchpriority="high"><?php endif; ?>
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/sentra-refinement.css') ?>">
  <script type="application/ld+json"><?= Seo::json(Seo::entityGraph()) ?></script>
  <?php foreach (($meta['schema'] ?? []) as $schema): ?><script type="application/ld+json"><?= Seo::json($schema) ?></script><?php endforeach; ?>
  <?php if (!empty($meta['breadcrumbs'])): ?><script type="application/ld+json"><?= Seo::json(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn($b, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $b['name'], 'item' => $b['url']], $meta['breadcrumbs'], array_keys($meta['breadcrumbs']))]) ?></script><?php endif; ?>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
