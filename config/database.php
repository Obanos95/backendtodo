<?php
declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $localConfig = [];
        $localConfigPath = __DIR__ . '/local.php';
        if (is_file($localConfigPath)) {
            $loaded = require $localConfigPath;
            if (is_array($loaded)) {
                $localConfig = $loaded;
            }
        }

        $host = $localConfig['host'] ?? (getenv('DB_HOST') ?: '127.0.0.1');
        $port = (string) ($localConfig['port'] ?? (getenv('DB_PORT') ?: '3306'));
        $dbname = $localConfig['dbname'] ?? (getenv('DB_NAME') ?: 'todo_manager');
        $username = $localConfig['username'] ?? (getenv('DB_USER') ?: 'root');
        $password = $localConfig['password'] ?? (getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');
        $charset = $localConfig['charset'] ?? 'utf8mb4';

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $dbname, $charset);

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            self::$instance = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            throw new RuntimeException('Unable to connect to the database. Please check config/local.php or environment variables.');
        }

        return self::$instance;
    }
}
