<?php
/**
 * MySQL PDO Database Connection
 * Uses prepared statements, real error modes, and UTF-8mb4 encoding.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function getDatabaseConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $exception) {
        http_response_code(500);
        $safeMsg = htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Connection Error</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#0b1d3a;color:#f8fafc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}';
        echo '.box{max-width:580px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.16);border-radius:14px;padding:32px;}';
        echo 'h1{margin:0 0 12px;font-size:1.35rem;color:#fbbf24;}p{line-height:1.6;color:#cbd5e1;margin:0 0 12px;}code{background:rgba(0,0,0,0.35);padding:2px 6px;border-radius:4px;color:#fff;}</style></head><body>';
        echo '<div class="box"><h1>Database Connection Unavailable</h1>';
        echo '<p>Unable to connect to the MySQL database <code>' . e(DB_NAME) . '</code>.</p>';
        echo '<p>Verify that MySQL is running in the XAMPP Control Panel and that you have imported <code>sql/acropolis_registration.sql</code> via phpMyAdmin.</p>';
        echo '<p style="font-size:0.85rem;color:#94a3b8;">Technical detail: ' . $safeMsg . '</p></div></body></html>';
        exit;
    }
}

$pdo = getDatabaseConnection();
