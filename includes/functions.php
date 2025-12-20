<?php
/**
 * Helper Functions
 * Smart Disaster Response and Alert Management System
 */

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Redirect if not logged in
function requireLogin($redirectPage = 'index.php') {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . $redirectPage);
        exit();
    }
}

// Get current user data
function getCurrentUser($pdo) {
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

// Format date
function formatDate($date, $format = 'd M Y, h:i A') {
    return date($format, strtotime($date));
}

// Time ago function
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('d M Y', $time);
}

// Get severity badge class
function getSeverityBadge($severity) {
    $badges = [
        'advisory' => 'bg-info text-white',
        'watch' => 'bg-warning text-dark',
        'warning' => 'bg-warning text-dark border border-warning', // Bootstrap 5 "Orange-ish" look
        'emergency' => 'bg-danger text-white'
    ];
    return $badges[$severity] ?? 'bg-secondary text-white';
}

// Get status badge class
function getStatusBadge($status) {
    $badges = [
        'active' => 'bg-success text-white',
        'expired' => 'bg-secondary text-white',
        'cancelled' => 'bg-dark text-white',
        'resolved' => 'bg-primary text-white',
        'online' => 'bg-success text-white',
        'offline' => 'bg-danger text-white',
        'maintenance' => 'bg-warning text-dark',
        'error' => 'bg-danger text-white'
    ];
    return $badges[$status] ?? 'bg-secondary text-white';
}

// Get risk level badge
function getRiskBadge($risk) {
    $badges = [
        'low' => 'bg-success text-white',
        'moderate' => 'bg-primary text-white',
        'high' => 'bg-warning text-dark',
        'critical' => 'bg-danger text-white'
    ];
    return $badges[$risk] ?? 'bg-secondary text-white';
}

// Get sensor type icon
function getSensorIcon($type) {
    $icons = [
        'water_level' => 'fa-water',
        'rainfall' => 'fa-cloud-rain',
        'seismic' => 'fa-house-crack',
        'temperature' => 'fa-temperature-high',
        'humidity' => 'fa-droplet',
        'wind_speed' => 'fa-wind'
    ];
    return $icons[$type] ?? 'fa-microchip';
}

// Generate alert code
function generateAlertCode() {
    return 'ALT-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

// Log activity
function logActivity($pdo, $userId, $action, $module, $description) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, module, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $action, $module, $description, $ip, $userAgent]);
}

// Get dashboard statistics
function getDashboardStats($pdo) {
    $stats = [];
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM alerts WHERE status = 'active'");
    $stats['active_alerts'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM sensors WHERE status = 'online'");
    $stats['online_sensors'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM sensors");
    $stats['total_sensors'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM zones WHERE risk_level = 'critical'");
    $stats['critical_zones'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM zones");
    $stats['total_zones'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM alerts WHERE DATE(issued_at) = CURDATE()");
    $stats['alerts_today'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM alerts WHERE severity = 'emergency' AND status = 'active'");
    $stats['emergency_alerts'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(affected_population), 0) FROM alerts WHERE status = 'active'");
    $stats['affected_population'] = $stmt->fetchColumn();
    
    return $stats;
}

// Get recent alerts
function getRecentAlerts($pdo, $limit = 5) {
    $stmt = $pdo->prepare("
        SELECT a.*, dt.name as disaster_type, dt.icon as disaster_icon, z.name as zone_name 
        FROM alerts a 
        LEFT JOIN disaster_types dt ON a.disaster_type_id = dt.id 
        LEFT JOIN zones z ON a.zone_id = z.id 
        ORDER BY a.issued_at DESC 
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

// Get sensor readings for chart
function getSensorReadings($pdo, $sensorId, $hours = 24) {
    $stmt = $pdo->prepare("
        SELECT value, recorded_at 
        FROM sensor_readings 
        WHERE sensor_id = ? AND recorded_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)
        ORDER BY recorded_at ASC
    ");
    $stmt->execute([$sensorId, $hours]);
    return $stmt->fetchAll();
}

// Get all sensors with latest reading
function getSensorsWithReadings($pdo) {
    $stmt = $pdo->query("
        SELECT s.*, z.name as zone_name,
            (SELECT value FROM sensor_readings WHERE sensor_id = s.id ORDER BY recorded_at DESC LIMIT 1) as latest_value,
            (SELECT recorded_at FROM sensor_readings WHERE sensor_id = s.id ORDER BY recorded_at DESC LIMIT 1) as latest_reading_time
        FROM sensors s
        LEFT JOIN zones z ON s.zone_id = z.id
        ORDER BY s.status DESC, s.name ASC
    ");
    return $stmt->fetchAll();
}

// Check if value exceeds threshold
function checkThreshold($value, $warning, $danger, $critical) {
    if ($value >= $critical) return 'critical';
    if ($value >= $danger) return 'danger';
    if ($value >= $warning) return 'warning';
    return 'normal';
}

// Format number with suffix
function formatNumber($num) {
    if ($num >= 1000000) return round($num / 1000000, 1) . 'M';
    if ($num >= 1000) return round($num / 1000, 1) . 'K';
    return number_format($num);
}
?>