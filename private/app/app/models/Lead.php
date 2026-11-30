<?php
declare(strict_types=1);

final class Lead
{
    public static function allowed(string $endpoint, int $max = 5): bool
    {
        $pdo = Database::connection(); if (!$pdo) return false;
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $token = hash('sha256', $ip . '|' . config('base_url') . '|' . date('Y-m-d'));
        $row = Database::fetch('SELECT * FROM rate_limits WHERE request_token = :token AND endpoint = :endpoint', ['token' => $token, 'endpoint' => $endpoint]);
        if ($row && strtotime($row['expires_at']) > time() && (int)$row['attempts'] >= $max) return false;
        Database::execute('INSERT INTO rate_limits (request_token, endpoint, attempts, window_started_at, expires_at) VALUES (:token, :endpoint, 1, NOW(), DATE_ADD(NOW(), INTERVAL 1 HOUR)) ON DUPLICATE KEY UPDATE attempts = IF(expires_at > NOW(), attempts + 1, 1), window_started_at = IF(expires_at > NOW(), window_started_at, NOW()), expires_at = IF(expires_at > NOW(), expires_at, DATE_ADD(NOW(), INTERVAL 1 HOUR))', ['token' => $token, 'endpoint' => $endpoint]);
        return true;
    }
    public static function create(array $data): int
    {
        return Database::insert('INSERT INTO leads (lead_type, name, phone, email, interest, preferred_callback, message, consent, referral_page, campaign_source, campaign_medium) VALUES (:lead_type, :name, :phone, :email, :interest, :preferred_callback, :message, :consent, :referral_page, :campaign_source, :campaign_medium)', $data);
    }
    public static function notify(int $id, array $data): void
    {
        $to = (string)config('mail_to', ''); if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return;
        $subject = 'New website enquiry #' . $id;
        $body = "A new {$data['lead_type']} enquiry was saved in the admin dashboard.\n\nName: {$data['name']}\nPhone: {$data['phone']}\nEmail: " . ($data['email'] ?: 'Not supplied') . "\nInterest: " . ($data['interest'] ?: 'Not supplied') . "\n\nOpen the protected admin panel for details.";
        $headers = "From: no-reply@lasiksurgerymumbai.net\r\nContent-Type: text/plain; charset=UTF-8";
        try { @mail($to, $subject, $body, $headers); } catch (Throwable $e) { error_log('Lead notification mail failed: ' . $e->getMessage()); }
    }
}
