<?php
/**
 * SHADIX ESPORTS — Shared Hosting & XAMPP Database Connection (PDO)
 *
 * For XAMPP (localhost): defaults work out of the box.
 * For InfinityFree: edit the 4 constants below using the values from
 * your InfinityFree Control Panel -> MySQL Databases.
 * Or set environment variables (DB_HOST, DB_NAME, DB_USER, DB_PASS).
 */
declare(strict_types=1);

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');     // InfinityFree: e.g. sqlXXX.infinityfree.com
define('DB_NAME', getenv('DB_NAME') ?: 'shadix_esports'); // InfinityFree: e.g. if0_12345678_shadix
define('DB_USER', getenv('DB_USER') ?: 'root');           // InfinityFree: e.g. if0_12345678
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : ''); // InfinityFree: your vPanel password

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Database connection failed. Please check config/database.php and confirm database.sql is imported.');
    }

    return $pdo;
}
