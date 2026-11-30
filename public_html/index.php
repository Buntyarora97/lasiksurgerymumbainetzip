<?php
declare(strict_types=1);
require dirname(__DIR__) . '/private/app/app/core/bootstrap.php';

$router = new Router();
$router->get('/', fn() => (new HomeController())->index());
$router->get('/blog', fn() => (new BlogController())->index());
$router->get('/book-appointment', fn() => (new PageController())->booking('book-appointment'));
$router->get('/book-lasik-evaluation', fn() => redirect('/book-appointment/', 301));
$router->get('/contact', fn() => (new PageController())->contact('contact'));
$router->get('/contact-us', fn() => redirect('/contact/', 301));
$router->get('/thank-you', fn() => (new PageController())->thankYou());
$router->get('/privacy-policy', fn() => (new PageController())->privacy());
$router->get('/terms', fn() => (new PageController())->terms());
$router->get('/medical-disclaimer', fn() => (new PageController())->medicalDisclaimer());
$router->get('/terms-and-disclaimer', fn() => redirect('/medical-disclaimer/', 301));
$router->get('/sitemap.xml', fn() => (new PageController())->sitemap());
$router->get('/sitemap_index.xml', fn() => (new PageController())->sitemapIndex());
$router->get('/sitemap', fn() => (new PageController())->htmlSitemap());
$router->get('/llms.txt', fn() => (new PageController())->llms());
$router->get('/robots.txt', fn() => (new PageController())->robots());
$router->get('/404', fn() => (new PageController())->notFound());
$router->post('/actions/leads', fn() => (new LeadController())->submit());

$content = require APP_PATH . '/content.php';
foreach (array_keys($content['pages']) as $slug) {
    $canonical = Seo::canonicalPageSlug($slug);
    if ($canonical !== $slug) {
        $router->get('/' . $slug, fn() => redirect('/' . $canonical . '/', 301));
    } else {
        $router->get('/' . $slug, fn() => (new PageController())->show($slug));
    }
}
foreach (Seo::canonicalPagePaths() as $legacySlug => $canonicalSlug) {
    $router->get('/' . $canonicalSlug, fn() => (new PageController())->show($legacySlug, $canonicalSlug));
}
$router->get('/faq', fn() => (new PageController())->show('lasik-faqs', 'faq'));
$router->get('/lasik-faqs', fn() => redirect('/faq/', 301));

$router->get('/admin', fn() => (new AdminController())->dashboard());
$router->get('/admin/first-run', fn() => (new AdminSetupController())->show());
$router->post('/admin/first-run', fn() => (new AdminSetupController())->create());
$router->get('/admin/login', fn() => (new AdminController())->login());
$router->post('/admin/login', fn() => (new AdminController())->authenticate());
$router->post('/admin/logout', fn() => (new AdminController())->logout());
$router->get('/admin/leads', fn() => (new AdminController())->leads());
$router->get('/admin/leads/export', fn() => (new AdminController())->exportLeads());
$router->get('/admin/pages', fn() => (new AdminController())->pages());
$router->get('/admin/articles', fn() => (new AdminController())->records('articles'));
$router->post('/admin/articles', fn() => (new AdminController())->saveRecord('articles', 0));
$router->get('/admin/faqs', fn() => (new AdminController())->records('faqs'));
$router->post('/admin/faqs', fn() => (new AdminController())->saveRecord('faqs', 0));
$router->get('/admin/doctors', fn() => (new AdminController())->records('doctors'));
$router->post('/admin/doctors', fn() => (new AdminController())->saveRecord('doctors', 0));
$router->get('/admin/prices', fn() => (new AdminController())->records('prices'));
$router->post('/admin/prices', fn() => (new AdminController())->saveRecord('prices', 0));
$router->get('/admin/testimonials', fn() => (new AdminController())->records('testimonials'));
$router->post('/admin/testimonials', fn() => (new AdminController())->saveRecord('testimonials', 0));
$router->get('/admin/media', fn() => (new AdminController())->media());
$router->post('/admin/media', fn() => (new AdminController())->uploadMedia());
$router->get('/admin/settings', fn() => (new AdminController())->settings());
$router->post('/admin/settings', fn() => (new AdminController())->saveSettings());
$router->get('/admin/account', fn() => (new AdminController())->account());
$router->post('/admin/account', fn() => (new AdminController())->saveAccount());

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
