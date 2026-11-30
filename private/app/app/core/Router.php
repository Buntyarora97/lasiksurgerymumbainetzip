<?php
declare(strict_types=1);

final class Router
{
    private array $routes = [];
    public function get(string $path, callable $handler): void { $this->routes['GET'][$path] = $handler; }
    public function post(string $path, callable $handler): void { $this->routes['POST'][$path] = $handler; }
    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim(rawurldecode(parse_url($path, PHP_URL_PATH) ?: '/'), '/');
        if ($path === '//') $path = '/';
        if ($path !== '/' && str_ends_with($path, '/')) { redirect(rtrim($path, '/'), 301); }
        if ($method === 'GET') {
            $preferred = Seo::preferredRedirect($path);
            if ($preferred !== null) redirect($preferred, 301);
            $redirect = Seo::isPreferredPath($path) ? null : Database::fetch('SELECT new_path, response_code FROM redirects WHERE old_path = :path AND active = 1 LIMIT 1', ['path' => $path]);
            if ($redirect && in_array((int)$redirect['response_code'], [301, 302, 307, 308], true)) redirect($redirect['new_path'], (int)$redirect['response_code']);
        }
        if (isset($this->routes[$method][$path])) { ($this->routes[$method][$path])(); return; }
        if ($method === 'GET' && preg_match('#^/blog/([a-z0-9-]+)$#', $path, $m)) { (new BlogController())->show($m[1]); return; }
        if ($method === 'GET' && preg_match('#^/admin/pages/(\d+)$#', $path, $m)) { (new AdminController())->editPage((int)$m[1]); return; }
        if ($method === 'POST' && preg_match('#^/admin/pages/(\d+)$#', $path, $m)) { (new AdminController())->savePage((int)$m[1]); return; }
        if ($method === 'GET' && preg_match('#^/admin/(articles|faqs|doctors|prices|testimonials)/(\d+)$#', $path, $m)) { (new AdminController())->editRecord($m[1], (int)$m[2]); return; }
        if ($method === 'POST' && preg_match('#^/admin/(articles|faqs|doctors|prices|testimonials)/(\d+)$#', $path, $m)) { (new AdminController())->saveRecord($m[1], (int)$m[2]); return; }
        if ($method === 'POST' && preg_match('#^/admin/leads/(\d+)/status$#', $path, $m)) { (new AdminController())->leadStatus((int)$m[1]); return; }
        if ($method === 'GET' && preg_match('#^/([a-z0-9-]+(?:/[a-z0-9-]+)*)$#', $path, $m)) { (new PageController())->show($m[1]); return; }
        (new PageController())->notFound();
    }
}
