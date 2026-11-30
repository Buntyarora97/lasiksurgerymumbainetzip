<?php
declare(strict_types=1);

final class Flash
{
    public static function set(string $type, string $message): void { $_SESSION['_flash'] = [$type, $message]; }
    public static function pull(): ?array { $f = $_SESSION['_flash'] ?? null; unset($_SESSION['_flash']); return $f; }
}
