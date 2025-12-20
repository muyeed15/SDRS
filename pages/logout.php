<?php
/**
 * Logout Handler
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

// Log activity before destroying session
if (isLoggedIn()) {
    logActivity($pdo, $_SESSION['user_id'], 'LOGOUT', 'auth', 'User logged out');
}

// Get the referer URL
$referer = $_SERVER['HTTP_REFERER'] ?? '';

// Destroy session
session_unset();
session_destroy();

// Redirect to login based on referer
if (strpos($referer, 'client-dashboard.php') !== false || strpos($referer, 'client-login.php') !== false) {
    header('Location: ' . BASE_URL . 'pages/client-login.php');
} else {
    header('Location: ' . BASE_URL . 'index.php');
}
exit();
?>
