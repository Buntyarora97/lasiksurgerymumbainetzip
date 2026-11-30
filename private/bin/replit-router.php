<?php
declare(strict_types=1);

$publicRoot = realpath(dirname(__DIR__, 2) . '/public_html');
if ($publicRoot === false) {
    http_response_code(500);
    echo 'Public web directory is missing.';
    return;
}
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$requestedFile = realpath($publicRoot . $requestPath);

if (
    $requestedFile !== false
    && str_starts_with($requestedFile, $publicRoot . DIRECTORY_SEPARATOR)
    && is_file($requestedFile)
) {
    return false;
}

require $publicRoot . '/index.php';
