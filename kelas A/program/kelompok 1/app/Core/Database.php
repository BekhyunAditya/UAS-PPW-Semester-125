<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;

final class Database
{
    public static function connect(): PDO
    {
        $dir = dirname(__DIR__, 2) . '/config/';
        $config = require $dir . 'database.example.php';
        if (is_file($dir . 'database.php')) {
            $config = array_replace($config, require $dir . 'database.php');
        }
        if (PHP_INT_SIZE !== 8) {
            throw new RuntimeException('PHP 64-bit diperlukan.');
        }
        $pdo = new PDO($config['dsn'], $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
        return $pdo;
    }
}
