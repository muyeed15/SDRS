<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin('pages/client-login.php');

$pageTitle = 'SDRS Client Panel';

// Fetch data
$stats = [
    'active_alerts' => $pdo->query("SELECT COUNT(*) FROM alerts WHERE status = 'active'")->fetchColumn(),
    'emergency_alerts' => $pdo->query("SELECT COUNT(*) FROM alerts WHERE status = 'active' AND severity = 'emergency'")->fetchColumn(),
    'affected_population' => $pdo->query("SELECT COALESCE(SUM(affected_population), 0) FROM alerts WHERE status = 'active'")->fetchColumn(),
    'online_sensors' => $pdo->query("SELECT COUNT(*) FROM sensors WHERE status = 'online'")->fetchColumn(),
];

$alerts = $pdo->query("SELECT a.*, z.name as zone_name, dt.name as disaster_type FROM alerts a LEFT JOIN zones z ON a.zone_id = z.id LEFT JOIN disaster_types dt ON a.disaster_type_id = dt.id WHERE a.status = 'active' ORDER BY a.issued_at DESC LIMIT 5")->fetchAll();

$zones = $pdo->query("SELECT * FROM zones WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
$sensors = $pdo->query("SELECT s.*, z.name as zone_name FROM sensors s LEFT JOIN zones z ON s.zone_id = z.id")->fetchAll(PDO::FETCH_ASSOC);

$latitude = 23.8103;
$longitude = 90.4125;
$weatherData = null;
try {
    $apiUrl = "https://api.open-meteo.com/v1/forecast?latitude={$latitude}&longitude={$longitude}&current=temperature_2m,relative_humidity_2m,apparent_temperature,is_day,precipitation,weather_code,wind_speed_10m";
    $json = @file_get_contents($apiUrl);
    if ($json) {
        $weatherData = json_decode($json, true);
    }
} catch (Exception $e) {}

function getWeatherIcon($code, $isDay) {
    switch ($code) {
        case 0: return $isDay ? 'fas fa-sun' : 'fas fa-moon';
        case 1: return $isDay ? 'fas fa-cloud-sun' : 'fas fa-cloud-moon';
        case 2: return 'fas fa-cloud';
        case 3: return 'fas fa-smog';
        default: return 'fas fa-cloud';
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/client.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-shield-alt"></i>
                SDRS Client Panel
            </a>
            <ul class="navbar-nav ms-auto">
                <?php if (isset($_SESSION['admin_id'])): ?>
                <li class="nav-item">
                    <a class="nav-link" href="stop-impersonating.php">
                        <i class="fas fa-user-secret me-1"></i> Stop Impersonating
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo BASE_URL; ?>pages/logout.php">Logout</a>
                </li>
            </ul>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row g-4">
            <div class="col-lg-3">
                <div class="card mb-4">
                    <div class="card-body text-center">
                        <?php if($weatherData): ?>
                        <h5 class="card-title">Dhaka</h5>
                        <i class="<?php echo getWeatherIcon($weatherData['current']['weather_code'], $weatherData['current']['is_day']); ?> fa-4x text-primary mb-3"></i>
                        <h2 class="display-5"><?php echo round($weatherData['current']['temperature_2m']); ?>&deg;C</h2>
                        <p class="text-muted">Feels like <?php echo round($weatherData['current']['apparent_temperature']); ?>&deg;C</p>
                        <div class="d-flex justify-content-around text-center mt-4">
                            <div>
                                <i class="fas fa-wind fa-2x"></i>
                                <p><?php echo $weatherData['current']['wind_speed_10m']; ?> km/h</p>
                            </div>
                            <div>
                                <i class="fas fa-tint fa-2x"></i>
                                <p><?php echo $weatherData['current']['relative_humidity_2m']; ?>%</p>
                            </div>
                            <div>
                                <i class="fas fa-cloud-showers-heavy fa-2x"></i>
                                <p><?php echo $weatherData['current']['precipitation']; ?> mm</p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-chart-bar me-2"></i>Statistics</h5>
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Active Alerts
                            <span class="badge bg-danger rounded-pill"><?php echo $stats['active_alerts']; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Emergency Alerts
                            <span class="badge bg-danger rounded-pill"><?php echo $stats['emergency_alerts']; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Affected Population
                            <span class="badge bg-warning rounded-pill"><?php echo formatNumber($stats['affected_population']); ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Online Sensors
                            <span class="badge bg-success rounded-pill"><?php echo $stats['online_sensors']; ?></span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-map-marker-alt me-2"></i>Live Disaster Map</h5>
                    </div>
                    <div class="card-body">
                        <div id="map" style="height: 100%;"></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-bell me-2"></i>Recent Alerts</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <?php foreach($alerts as $alert): ?>
                            <div class="list-group-item list-group-item-action">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1"><?php echo $alert['title']; ?></h6>
                                    <small><?php echo timeAgo($alert['issued_at']); ?></small>
                                </div>
                                <p class="mb-1"><small><?php echo $alert['description']; ?></small></p>
                                <small>Severity: <span class="badge bg-<?php echo getSeverityBadge($alert['severity']); ?>"><?php echo ucfirst($alert['severity']); ?></span></small>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const map = L.map('map').setView([23.8103, 90.4125], 7);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const zones = <?php echo json_encode($zones); ?>;
        zones.forEach(zone => {
            let color;
            switch(zone.risk_level) {
                case 'critical': color = '#dc3545'; break;
                case 'high':     color = '#fd7e14'; break;
                case 'moderate': color = '#0d6efd'; break;
                default:         color = '#198754';
            }
            L.circle([zone.latitude, zone.longitude], {
                color: color,
                fillColor: color,
                fillOpacity: 0.5,
                radius: zone.radius_km * 1000
            }).addTo(map).bindPopup('<b>'+zone.name+'</b><br>Risk: '+zone.risk_level);
        });


    </script>
</body>
</html>
