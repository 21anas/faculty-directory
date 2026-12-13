<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Database connection.
 * Design pattern: SINGLETON. The whole request shares one PDO connection,
 * so a transaction started by a repository covers every query in that save.
 */
final class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    public static function connection(): PDO
    {
        if (self::$instance === null) {
            $config = require BASE_PATH . '/config/config.php';
            $db = $config['db'];
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['name']);
            self::$instance = new PDO($dsn, $db['user'], $db['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // real parameterized queries (NFR-4)
            ]);
        }
        return self::$instance;
    }

    /** Lets tests inject their own connection. */
    public static function setConnection(?PDO $pdo): void
    {
        self::$instance = $pdo;
    }
}
