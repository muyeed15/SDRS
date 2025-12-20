<?php
/**
 * Add Sensor Handler
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: sensors.php');
    exit();
}

$stmt = $pdo->prepare("
    INSERT INTO sensors (sensor_code, name, type, zone_id, latitude, longitude, installation_date, threshold_warning, threshold_danger, threshold_critical, unit, battery_level, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 100, 'online')
");

$stmt->execute([
    sanitize($_POST['sensor_code']),
    sanitize($_POST['name']),
    sanitize($_POST['type']),
    (int)$_POST['zone_id'] ?: null,
    (float)$_POST['latitude'],
    (float)$_POST['longitude'],
    $_POST['installation_date'] ?: null,
    (float)$_POST['threshold_warning'] ?: null,
    (float)$_POST['threshold_danger'] ?: null,
    (float)$_POST['threshold_critical'] ?: null,
    sanitize($_POST['unit'])
]);

logActivity($pdo, $_SESSION['user_id'], 'CREATE', 'sensors', 'Added sensor: ' . sanitize($_POST['sensor_code']));

header('Location: sensors.php?success=1');
exit();
?>
