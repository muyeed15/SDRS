<?php
/**
 * Database Configuration
 * Smart Disaster Response and Alert Management System
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'developer');
define('DB_PASS', '12345678');
define('DB_NAME', 'disaster_response_db');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8mb4");

// PDO Connection (alternative)
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL
define('BASE_URL', str_replace($_SERVER['DOCUMENT_ROOT'], '', realpath(__DIR__ . '/..')) . '/');

// Timezone
date_default_timezone_set('Asia/Dhaka');
?>
