<?php
declare(strict_types=1);

// Copy to config.php or configure the equivalent environment variables.
return [
    'app_env' => getenv('APP_ENV') ?: 'production',
    'base_url' => rtrim(getenv('BASE_URL') ?: 'https://lasiksurgerymumbai.net', '/'),
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int)(getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'lasik_website',
        'user' => getenv('DB_USER') ?: '',
        'pass' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'session_name' => 'sentra_admin_session',
    'admin_idle_seconds' => 1800,
    'mail_to' => getenv('MAIL_TO') ?: '',
    // Set a private 40+ character key in the host file manager for one-time web setup.
    'admin_setup_key' => getenv('ADMIN_SETUP_KEY') ?: '',
    'force_https' => filter_var(getenv('FORCE_HTTPS') ?: 'true', FILTER_VALIDATE_BOOL),
];
