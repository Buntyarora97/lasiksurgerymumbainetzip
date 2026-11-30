<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;
    private static bool $unavailable = false;

    public static function connection(): ?PDO
    {
        if (self::$connection instanceof PDO) return self::$connection;
        if (self::$unavailable) return null;
        $db = config('db');
        if ($db['user'] === '') { self::$unavailable = true; return null; }
        try {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);
            self::$connection = new PDO($dsn, $db['user'], $db['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
            return self::$connection;
        } catch (Throwable $e) {
            error_log('Database connection unavailable: ' . $e->getMessage());
            self::$unavailable = true;
            return null;
        }
    }

    public static function fetch(string $sql, array $params = []): ?array
    {
        $pdo = self::connection(); if (!$pdo) return null;
        $stmt = $pdo->prepare($sql); $stmt->execute($params);
        $row = $stmt->fetch(); return $row === false ? null : $row;
    }

    public static function all(string $sql, array $params = []): array
    {
        $pdo = self::connection(); if (!$pdo) return [];
        $stmt = $pdo->prepare($sql); $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function execute(string $sql, array $params = []): int
    {
        $pdo = self::connection(); if (!$pdo) throw new RuntimeException('Database is not configured.');
        $stmt = $pdo->prepare($sql); $stmt->execute($params); return $stmt->rowCount();
    }

    public static function insert(string $sql, array $params = []): int
    {
        $pdo = self::connection(); if (!$pdo) throw new RuntimeException('Database is not configured.');
        $stmt = $pdo->prepare($sql); $stmt->execute($params); return (int)$pdo->lastInsertId();
    }
}
