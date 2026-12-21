<?php
/**
 * HOLY CROSS GIRLS SCHOOL CMS - PDO connection factory (Stage 8)
 * One shared PDO instance per request; prepared statements only.
 */
declare(strict_types=1);
require_once __DIR__ . '/app.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $host = env('HCG_DB_HOST', 'localhost');
    $name = env('HCG_DB_NAME', 'holycross_cms');
    $user = env('HCG_DB_USER', '');
    $pass = env('HCG_DB_PASS', '');
    $dsn  = "mysql:host={$host};dbname={$name};charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real server-side prepares
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
        /* Keep SQL NOW()/CURDATE() in the application timezone (Asia/Kolkata)
           so date-boundary comparisons (notice expiry, event ordering,
           sitemap visibility) agree with PHP-generated timestamps. */
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    } catch (PDOException $e) {
        // Never leak DSN/credentials: PDOException message contains none here.
        app_fail($e, 'db-connect');
    }
    return $pdo;
}
