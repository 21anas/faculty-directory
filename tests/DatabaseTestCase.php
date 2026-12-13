<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Database;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Rebuilds the test database from database/schema.sql and database/seed.sql
 * before every test, so each test starts from the same known data.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected PDO $pdo;

    protected function setUp(): void
    {
        $config = require BASE_PATH . '/config/config.php';
        $db = $config['db'];
        $server = new PDO(sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $db['host'], $db['port']), $db['user'], $db['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        foreach (['schema.sql', 'seed.sql'] as $file) {
            $sql = str_replace('faculty_directory', $db['name'], (string) file_get_contents(BASE_PATH . '/database/' . $file));
            $server->exec($sql);
        }
        Database::setConnection(null);
        $this->pdo = Database::connection();
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        Database::setConnection(null);
    }

    protected function rowCount(string $sql, array $params = []): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
