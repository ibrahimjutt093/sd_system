<?php
/**
 * Database Configuration
 * Update the credentials below to match your MySQL setup.
 */
require_once __DIR__ . '/../includes/auth.php';

define('DB_HOST',     'localhost');
define('DB_USER',     'root');        // Your MySQL username
define('DB_PASS',     '');            // Your MySQL password
define('DB_NAME',     'sd_management');
define('DB_CHARSET',  'utf8mb4');

// Create PDO connection
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}

// ── Helper: generate sequential reference numbers ──────────────────────────
function generateNumber(PDO $pdo, string $table, string $column, string $prefix): string {
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING_INDEX($column, '-', -1) AS UNSIGNED)) AS max_n FROM $table");
    $row  = $stmt->fetch();
    $next = ($row['max_n'] ?? 0) + 1;
    return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
}
