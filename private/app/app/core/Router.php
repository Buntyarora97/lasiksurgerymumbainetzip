<?php
declare(strict_types=1);

final class Router
{
    private array $routes = [];
    public function get(string $path, callable $handler): void { $this->routes['GET'][$path] = $handler; }
    public function post(string $path, callable $handler): void { $this->routes['POST'][$path] = $handler; }
    public function dispatch(string $method, string $path): void
    {
        $parts = parse_url($path);
        $requestedPath = rawurldecode(is_array($parts) ? (string)($parts['path'] ?? '/') : '/');
        $query = is_array($parts) && isset($parts['query']) ? '?' . $parts['query'] : '';
        if ($method === 'GET') {
            $preferred = Seo::preferredRedirect($requestedPath);
            if ($preferred !== null) redirect($preferred . $query, 301);

            $isStaticFile = preg_match('/(?:^|\\/)[^\\/]+\\.[a-z0-9]{1,8}$/i', $requestedPath) === 1;
            $isPrivateRoute = preg_match('#^/(?:admin|actions)(?:/|$)#', $requestedPath) === 1;
            if (
                $requestedPath !== '/'
                && !str_ends_with($requestedPath, '/')
                && !$isStaticFile
                && !$isPrivateRoute
                && $requestedPath !== '/404'
            ) {
                redirect($requestedPath . '/' . $query, 301);
            }
        }
        $path = '/' . trim($requestedPath, '/');
        if ($path === '//') $path = '/';
        if ($method === 'GET') {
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
