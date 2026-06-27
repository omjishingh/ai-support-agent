<?php

declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function connect(array $config): ?PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $db = $config['db'] ?? [];
        if (empty($db['name']) || ($db['name'] ?? '') === 'YOUR_DB_NAME') {
            return null;
        }

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $db['host'] ?? 'localhost',
            $db['name'],
            $db['charset'] ?? 'utf8mb4'
        );

        try {
            self::$pdo = new PDO($dsn, $db['user'] ?? '', $db['pass'] ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            return null;
        }

        return self::$pdo;
    }
}
