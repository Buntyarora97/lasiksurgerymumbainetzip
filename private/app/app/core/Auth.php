<?php
declare(strict_types=1);

final class Auth
{
    public static function user(): ?array
    {
        if (empty($_SESSION['admin_id'])) return null;
        $idle = (int)config('admin_idle_seconds', 1800);
        if (time() - (int)($_SESSION['last_activity'] ?? 0) > $idle) { self::logout(); return null; }
        $_SESSION['last_activity'] = time();
        return ['id' => (int)$_SESSION['admin_id'], 'name' => $_SESSION['admin_name'] ?? 'Administrator', 'role' => $_SESSION['admin_role'] ?? 'editor'];
    }
    public static function require(): array
    {
        $user = self::user();
        if (!$user) { Flash::set('error', 'Please log in to continue.'); redirect('/admin/login'); }
        return $user;
    }
    public static function attempt(string $identity, string $password): bool
    {
        $token = self::rateToken($identity);
        if (self::tooManyAttempts($token)) return false;
        $admin = Database::fetch('SELECT * FROM admins WHERE (username = :identity_username OR email = :identity_email) AND active = 1 LIMIT 1', ['identity_username' => $identity, 'identity_email' => $identity]);
        if (!$admin || !password_verify($password, $admin['password_hash'])) { self::recordAttempt($token); usleep(250000); return false; }
        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            Database::execute('UPDATE admins SET password_hash = :hash WHERE id = :id', ['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $admin['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$admin['id']; $_SESSION['admin_name'] = $admin['username']; $_SESSION['admin_role'] = $admin['role']; $_SESSION['last_activity'] = time();
        Database::execute('UPDATE admins SET last_login_at = NOW() WHERE id = :id', ['id' => $admin['id']]);
        Database::execute('DELETE FROM rate_limits WHERE endpoint = :endpoint', ['endpoint' => 'admin:' . $token]);
        return true;
    }
    public static function logout(): void
    {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role'], $_SESSION['last_activity']);
        session_regenerate_id(true);
    }
    private static function rateToken(string $identity): string { return hash('sha256', strtolower($identity) . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . config('base_url')); }
    private static function tooManyAttempts(string $token): bool
    {
        $row = Database::fetch('SELECT attempts, expires_at FROM rate_limits WHERE endpoint = :endpoint AND request_token = :token', ['endpoint' => 'admin:' . $token, 'token' => 'login']);
        return $row && (int)$row['attempts'] >= 6 && strtotime($row['expires_at']) > time();
    }
    private static function recordAttempt(string $token): void
    {
        $pdo = Database::connection(); if (!$pdo) return;
        Database::execute('INSERT INTO rate_limits (request_token, endpoint, attempts, window_started_at, expires_at) VALUES (:token, :endpoint, 1, NOW(), DATE_ADD(NOW(), INTERVAL 15 MINUTE)) ON DUPLICATE KEY UPDATE attempts = IF(expires_at > NOW(), attempts + 1, 1), window_started_at = IF(expires_at > NOW(), window_started_at, NOW()), expires_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE)', ['token' => 'login', 'endpoint' => 'admin:' . $token]);
    }
}
