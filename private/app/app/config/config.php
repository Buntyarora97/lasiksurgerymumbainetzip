<?php
declare(strict_types=1);

// Copy to config.php or configure the equivalent environment variables.
return [
    'app_env' => getenv('APP_ENV') ?: 'production',
    'base_url' => rtrim(getenv('BASE_URL') ?: 'https://lasiksurgerymumbai.net', '/'),
    'db' => [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => (int)(getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'u723922431_lasiksurgery',
        'user' => getenv('DB_USER') ?: 'u723922431_lasiksurgery',
        'pass' => getenv('DB_PASS') ?: 'Bunty@#000#@',
        'charset' => 'utf8mb4',
    ],
    'session_name' => 'sentra_admin_session',
    'admin_idle_seconds' => 1800,
    'mail_to' => getenv('MAIL_TO') ?: '',
    // Set a private 40+ character key in the host file manager for one-time web setup.
    'admin_setup_key' => getenv('ADMIN_SETUP_KEY') ?: '7637cce4aa4ace8047ab3e57334a078a4629e39d1c71b2ad9d67f75cd88000f4',
    'force_https' => filter_var(getenv('FORCE_HTTPS') ?: 'true', FILTER_VALIDATE_BOOL),
];
