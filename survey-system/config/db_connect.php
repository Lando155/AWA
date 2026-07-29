<?php
/**
 * db_connect.php
 * Creates a single PDO database connection ($pdo) used by every page.
 */

$db_host = 'localhost';
$db_name = 'survey_system';
$db_user = 'root';
$db_pass = '';
$port    = 3307;

try {
    // Port must be part of the DSN connection string
    $dsn = "mysql:host={$db_host};port={$port};dbname={$db_name};charset=utf8mb4";

    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // In production, avoid leaking $e->getMessage() directly to users
    die('Database connection failed: ' . $e->getMessage());
}