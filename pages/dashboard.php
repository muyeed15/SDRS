<?php
/**
 * Dashboard Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
$currentUser = getCurrentUser($pdo);

// --- 1. DATE HANDLING ---
$selectedDate = $_GET['date'] ?? date('Y-m-d');
$isToday = ($selectedDate === date('Y-m-d'));

// --- 2. WEATHER API (Only fetch if Today) ---
$weatherData = null;
$weatherIcon = 'fa-cloud';
$weatherDesc = 'Unavailable';

if ($isToday) {
    try {
        $ctx = stream_context_create(['http' => ['timeout' => 2]]);
        $apiUrl = "https://api.open-meteo.com/v1/forecast?latitude=23.8103&longitude=90.4125&current=temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m&timezone=auto";
        
        $json = @file_get_contents($apiUrl, false, $ctx);
        if ($json) {
            $apiData = json_decode($json, true);
            if (isset($apiData['current'])) {
                $weatherData = $apiData['current'];
                $code = $weatherData['weather_code'];
                if ($code === 0) { $weatherIcon = 'fa-sun'; $weatherDesc = 'Clear Sky'; }
                elseif ($code <= 3) { $weatherIcon = 'fa-cloud-sun'; $weatherDesc = 'Partly Cloudy'; }
                elseif ($code <= 48) { $weatherIcon = 'fa-smog'; $weatherDesc = 'Foggy'; }
                elseif ($code <= 67) { $weatherIcon = 'fa-cloud-rain'; $weatherDesc = 'Rain'; }
                elseif ($code <= 99) { $weatherIcon = 'fa-bolt'; $weatherDesc = 'Thunderstorm'; }
            }
        }
    } catch (Exception $e) { /* Silent fail */ }
}

// --- 3. DYNAMIC DATA FETCHING ---

// A. Stats (Custom logic for date filtering)
$stats = [];

// Active Alerts (Active on the selected date)
if ($isToday) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM alerts WHERE status = 'active'");
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM alerts WHERE DATE(issued_at) <= ? AND (status = 'active' OR DATE(resolved_at) >= ?)");
    $stmt->execute([$selectedDate, $selectedDate]);
}
$stats['active_alerts'] = $stmt->fetchColumn();

// Emergency Alerts (On selected date)
if ($isToday) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM alerts WHERE severity = 'emergency' AND status = 'active'");
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM alerts WHERE severity = 'emergency' AND DATE(issued_at) <= ? AND (status = 'active' OR DATE(resolved_at) >= ?)");
    $stmt->execute([$selectedDate, $selectedDate]);
}
$stats['emergency_alerts'] = $stmt->fetchColumn();

// Affected Pop (On selected date)
$stmt = $pdo->prepare("SELECT COALESCE(SUM(affected_population), 0) FROM alerts WHERE DATE(issued_at) <= ? AND (status = 'active' OR DATE(resolved_at) >= ?)");
$stmt->execute([$selectedDate, $selectedDate]);
$stats['affected_population'] = $stmt->fetchColumn();

// Sensors (Current status)
$currentSensorStats = getDashboardStats($pdo);
$stats['online_sensors'] = $currentSensorStats['online_sensors'];
$stats['total_sensors'] = $currentSensorStats['total_sensors'];
$stats['critical_zones'] = $currentSensorStats['critical_zones'];

// B. Recent Alerts (Filtered by Date)
$stmt = $pdo->prepare("
    SELECT a.*, z.name as zone_name 
    FROM alerts a 
    LEFT JOIN zones z ON a.zone_id = z.id 
    WHERE DATE(a.issued_at) = ? 
    ORDER BY a.issued_at DESC
");
$stmt->execute([$selectedDate]);
$dailyAlerts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// C. Charts Data (Filtered by Date)
$stmt = $pdo->prepare("
    SELECT sr.value, sr.recorded_at, s.name 
    FROM sensor_readings sr 
    JOIN sensors s ON sr.sensor_id = s.id 
    WHERE s.type = 'water_level' 
    AND DATE(sr.recorded_at) = ?
    ORDER BY sr.recorded_at ASC
");
$stmt->execute([$selectedDate]);
$waterLevelReadings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Map Data
$sensors = $pdo->query("SELECT s.*, z.name as zone_name FROM sensors s LEFT JOIN zones z ON s.zone_id = z.id")->fetchAll(PDO::FETCH_ASSOC);
$zones = $pdo->query("SELECT * FROM zones WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
$sensorStatusData = $pdo->query("SELECT status, COUNT(*) as count FROM sensors GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);

// JSON Encoding
$sensorsJson = json_encode($sensors);
$zonesJson = json_encode($zones);
$waterLevelJson = json_encode($waterLevelReadings);
$sensorStatusJson = json_encode($sensorStatusData);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4 bg-light">
    
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="h3 fw-bold text-dark mb-0">National Dashboard</h2>
            <p class="text-secondary mb-0 small">Disaster Response Monitoring System</p>
        </div>
        
        <div class="d-flex align-items-center gap-2">
            <form action="" method="GET" class="d-flex align-items-center shadow-sm bg-white rounded border">
                <div class="px-3 py-2 border-end bg-light text-secondary">
                    <i class="far fa-calendar-alt"></i>
                </div>
                <input type="date" name="date" 
                       class="form-control border-0 shadow-none fw-bold" 
                       style="width: 160px;"
                       value="<?php echo htmlspecialchars($selectedDate); ?>" 
                       max="<?php echo date('Y-m-d'); ?>"
                       onchange="this.form.submit()">
            </form>
            
            <?php if(!$isToday): ?>
            <a href="dashboard.php" class="btn btn-outline-secondary shadow-sm" title="Reset to Today">
                <i class="fas fa-history"></i>
            </a>
            <?php endif; ?>

            <button class="btn btn-success shadow-sm fw-bold" onclick="location.reload()">
                <i class="fas fa-sync-alt me-2"></i>Update
            </button>
        </div>
    </div>

    <?php if ($stats['emergency_alerts'] > 0): ?>
    <div class="alert alert-danger shadow-sm border-0 border-start border-5 border-danger d-flex align-items-center mb-4 bg-white" role="alert">
        <div class="bg-danger text-white rounded-circle p-3 me-3">
            <i class="fas fa-exclamation-triangle fa-lg"></i>
        </div>
        <div class="flex-grow-1">
            <h5 class="alert-heading fw-bold mb-0 text-danger">Emergency Declaration</h5>
            <p class="mb-0 text-dark">
                <strong><?php echo $stats['emergency_alerts']; ?></strong> critical alerts recorded on <?php echo date('M d, Y', strtotime($selectedDate)); ?>.
            </p>
        </div>
        <?php if($isToday): ?>
        <a href="alerts.php?severity=emergency" class="btn btn-danger fw-bold shadow-sm">View Active</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card shadow-sm border-0 h-100" style="z-index: 0;">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="h6 fw-bold mb-0 text-dark">Geospatial Monitoring</h5>

                </div>
                <div class="card-body p-0">
                    <div id="dashboardMap" style="height: 500px; width: 100%;"></div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="h6 fw-bold mb-0 text-dark">Alerts Log (<?php echo date('M d', strtotime($selectedDate)); ?>)</h5>
                    <?php if($isToday): ?>
                    <a href="alerts.php" class="small text-decoration-none text-success fw-bold">View All</a>
                    <?php endif; ?>
                </div>
                <div class="list-group list-group-flush overflow-auto" style="max-height: 500px;">
                    <?php if (empty($dailyAlerts)): ?>
                        <div class="p-5 text-center text-muted">
                            <i class="fas fa-clipboard-check fa-3x mb-3 text-success opacity-50"></i>
                            <p class="mb-0">No alerts recorded on this date.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($dailyAlerts as $alert): 
                            $badgeClass = match($alert['severity']) {
                                'emergency' => 'bg-danger',
                                'warning' => 'bg-warning text-dark',
                                'watch' => 'bg-info text-white',
                                default => 'bg-secondary'
                            };
                        ?>
                        <div class="list-group-item py-3 px-4 border-bottom">
                            <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                <span class="badge <?php echo $badgeClass; ?> rounded-pill text-uppercase small"><?php echo ucfirst($alert['severity']); ?></span>
                                <small class="text-muted" style="font-size: 0.75rem"><?php echo date('H:i', strtotime($alert['issued_at'])); ?></small>
                            </div>
                            <h6 class="mb-1 fw-bold text-dark text-truncate"><?php echo htmlspecialchars($alert['title']); ?></h6>
                            <small class="text-muted d-block">
                                <i class="fas fa-map-marker-alt me-1 text-secondary"></i> <?php echo htmlspecialchars($alert['zone_name'] ?? 'Unknown'); ?>
                            </small>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($isToday): ?>
    <div class="row g-4 mb-4">
        <div class="col-md-12 col-xl-6">
            <div class="card bg-primary text-white shadow-sm h-100 border-0">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold mb-0 text-white"><i class="fas fa-map-marker-alt me-2"></i>Dhaka HQ</h5>
                            <small class="text-white-50">Live Conditions</small>
                            
                            <div class="d-flex align-items-center mt-3">
                                <i class="fas <?php echo $weatherIcon; ?> fa-3x me-3 text-white-50"></i>
                                <div>
                                    <h1 class="display-5 fw-bold mb-0"><?php echo $weatherData ? round($weatherData['temperature_2m']) : '--'; ?>&deg;C</h1>
                                    <div class="fw-bold"><?php echo $weatherDesc; ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="text-end border-start border-white border-opacity-25 ps-4">
                            <div class="mb-2">
                                <small class="text-white-50 text-uppercase fw-bold">Feels Like</small>
                                <div class="h5 fw-bold mb-0"><?php echo $weatherData ? round($weatherData['apparent_temperature']) : '--'; ?>&deg;</div>
                            </div>
                            <div class="mb-2">
                                <small class="text-white-50 text-uppercase fw-bold">Humidity</small>
                                <div class="h5 fw-bold mb-0"><?php echo $weatherData ? $weatherData['relative_humidity_2m'] : '--'; ?>%</div>
                            </div>
                            <div>
                                <small class="text-white-50 text-uppercase fw-bold">Wind</small>
                                <div class="h5 fw-bold mb-0"><?php echo $weatherData ? $weatherData['wind_speed_10m'] : '--'; ?> kph</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card bg-danger text-white shadow-sm h-100 border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="text-white-50 text-uppercase fw-bold small">Alerts Today</div>
                        <i class="fas fa-bullhorn fa-lg opacity-50"></i>
                    </div>
                    <h2 class="display-5 fw-bold mb-0"><?php echo $stats['active_alerts']; ?></h2>
                    <small class="text-white-50">Active Incidents</small>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card bg-success text-white shadow-sm h-100 border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div class="text-white-50 text-uppercase fw-bold small">Network</div>
                        <i class="fas fa-signal fa-lg opacity-50"></i>
                    </div>
                    <h2 class="display-5 fw-bold mb-0"><?php echo $stats['online_sensors']; ?></h2>
                    <div class="progress mt-2" style="height: 4px; background: rgba(255,255,255,0.2);">
                        <div class="progress-bar bg-white" style="width: <?php echo ($stats['total_sensors'] > 0) ? ($stats['online_sensors'] / $stats['total_sensors']) * 100 : 0; ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="alert alert-secondary shadow-sm border-0 d-flex align-items-center mb-4 bg-white">
        <i class="fas fa-history fa-2x me-3 text-secondary"></i>
        <div>
            <h5 class="fw-bold mb-0 text-dark">Historical Archive Mode</h5>
            <p class="mb-0 text-secondary">Viewing data for <strong><?php echo date('F j, Y', strtotime($selectedDate)); ?></strong>. Real-time weather and live status hidden.</p>
        </div>
    </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-danger text-white shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-white-50 text-uppercase fw-bold small">Total Alerts</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo $stats['active_alerts']; ?></h2>
                        </div>
                        <div class="bg-white bg-opacity-25 p-2 rounded">
                            <i class="fas fa-bell fa-lg text-white"></i>
                        </div>
                    </div>
                    <small class="text-white-50">On selected date</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-success text-white shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-white-50 text-uppercase fw-bold small">Sensor Nodes</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo $stats['online_sensors']; ?></h2>
                        </div>
                        <div class="bg-white bg-opacity-25 p-2 rounded">
                            <i class="fas fa-satellite-dish fa-lg text-white"></i>
                        </div>
                    </div>
                    <small class="text-white-50"><?php echo $isToday ? 'Currently Online' : 'Active Nodes'; ?></small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-warning text-dark shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-dark text-opacity-75 text-uppercase fw-bold small">Risk Zones</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo $stats['critical_zones']; ?></h2>
                        </div>
                        <div class="bg-dark bg-opacity-10 p-2 rounded">
                            <i class="fas fa-exclamation fa-lg text-dark"></i>
                        </div>
                    </div>
                    <small class="text-dark text-opacity-75 fw-bold">Critical Level Regions</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-primary text-white shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-white-50 text-uppercase fw-bold small">Affected Pop.</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo formatNumber($stats['affected_population']); ?></h2>
                        </div>
                        <div class="bg-white bg-opacity-25 p-2 rounded">
                            <i class="fas fa-user-injured fa-lg text-white"></i>
                        </div>
                    </div>
                    <small class="text-white-50">Estimated Impact</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="h6 fw-bold mb-0 text-dark">Hydrological Data (<?php echo date('M d', strtotime($selectedDate)); ?>)</h5>
                </div>
                <div class="card-body">
                    <div style="height: 300px; width: 100%;">
                        <canvas id="waterLevelChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h5 class="h6 fw-bold mb-0 text-dark">Network Distribution</h5>
                </div>
                <div class="card-body d-flex flex-column align-items-center justify-content-center">
                    <div style="height: 250px; width: 100%;">
                        <canvas id="sensorStatusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php
// Initialize Javascript
$extraJS = <<<JAVASCRIPT
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // --- 1. Map Configuration ---
    if(typeof L !== 'undefined') {
        const map = L.map('dashboardMap', { zoomControl: false }).setView([23.8103, 90.4125], 7);
        L.control.zoom({ position: 'bottomright' }).addTo(map);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);
        
        const zones = {$zonesJson};
        zones.forEach(zone => {
            let color, fillColor;
            switch(zone.risk_level) {
                case 'critical': color = '#dc3545'; fillColor = '#dc3545'; break;
                case 'high':     color = '#fd7e14'; fillColor = '#fd7e14'; break;
                case 'moderate': color = '#0d6efd'; fillColor = '#0d6efd'; break;
                default:         color = '#198754'; fillColor = '#198754';
            }
            
            L.circle([zone.latitude, zone.longitude], {
                color: color,
                weight: 2,
                fillColor: fillColor,
                fillOpacity: 0.6,
                radius: zone.radius_km * 1000
            }).addTo(map).bindPopup('<b>'+zone.name+'</b><br>Risk: '+zone.risk_level);
        });
        
        setTimeout(() => { map.invalidateSize(); }, 200);
    }

    // --- 2. Charts ---
    const waterCtx = document.getElementById('waterLevelChart');
    if (waterCtx) {
        const waterData = {$waterLevelJson};
        new Chart(waterCtx, {
            type: 'line',
            data: {
                labels: waterData.map(d => new Date(d.recorded_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})),
                datasets: [{
                    label: 'Water Level (m)',
                    data: waterData.map(d => d.value),
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: false }
                }
            }
        });
    }
    
    const statusCtx = document.getElementById('sensorStatusChart');
    if (statusCtx) {
        const statusData = {$sensorStatusJson};
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusData.map(d => d.status.charAt(0).toUpperCase() + d.status.slice(1)),
                datasets: [{
                    data: statusData.map(d => d.count),
                    backgroundColor: ['#198754', '#dc3545', '#ffc107', '#343a40'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
});
</script>
JAVASCRIPT;

include '../includes/footer.php';
?>