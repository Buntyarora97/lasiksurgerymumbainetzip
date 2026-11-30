<?php
declare(strict_types=1);

final class Validator
{
    public static function text(mixed $value, int $max = 255): string
    {
        $value = trim((string)$value);
        return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
    }
    public static function phone(string $phone): ?string
    {
        $phone = preg_replace('/[\s().-]+/', '', trim($phone)) ?? '';
        if (preg_match('/^\+91([6-9]\d{9})$/', $phone, $m)) return '+91' . $m[1];
        if (preg_match('/^91([6-9]\d{9})$/', $phone, $m)) return '+91' . $m[1];
        if (preg_match('/^0?([6-9]\d{9})$/', $phone, $m)) return '+91' . $m[1];
        return null;
    }
    public static function email(string $email): string|false|null
    {
        if ($email === '') return null;
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? strtolower($email) : false;
    }
    public static function slug(string $slug): string
    {
        $slug = strtolower(trim($slug));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        return trim($slug, '-');
    }
}
