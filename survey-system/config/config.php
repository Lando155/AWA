<?php
/**
 * config.php
 * Global configuration: session start, base URL, timezone, error settings.
 * This file is included at the very top of every page.
 */

// Start the session (needed for login authentication on every page)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Show errors while developing (turn these OFF / set to 0 before final submission)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set timezone (adjust if needed)
date_default_timezone_set('Asia/Manila');

// Base URL - change this if you move the project to a different folder name
define('BASE_URL', 'http://localhost/survey-system/');

// Include the database connection
require_once __DIR__ . '/db_connect.php';
