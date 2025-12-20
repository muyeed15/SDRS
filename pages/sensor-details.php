<?php
/**
 * Sensor Details Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$sensorId = (int)($_GET['id'] ?? 0);

if (!$sensorId) {
    header('Location: sensors.php');
    exit();
}

// Get sensor info
$stmt = $pdo->prepare("SELECT s.*, z.name as zone_name FROM sensors s LEFT JOIN zones z ON s.zone_id = z.id WHERE s.id = ?");
$stmt->execute([$sensorId]);
$sensor = $stmt->fetch();

if (!$sensor) {
    header('Location: sensors.php');
    exit();
}

$pageTitle = $sensor['name'];
$currentPage = 'sensors';
$currentUser = getCurrentUser($pdo);

// Get readings for chart
$stmt = $pdo->prepare("SELECT value, recorded_at FROM sensor_readings WHERE sensor_id = ? ORDER BY recorded_at DESC LIMIT 50");
$stmt->execute([$sensorId]);
$readings = array_reverse($stmt->fetchAll());

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">
                <i class="fas <?php echo getSensorIcon($sensor['type']); ?> me-2"></i>
                <?php echo sanitize($sensor['name']); ?>
            </h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="sensors.php">Sensors</a></li>
                    <li class="breadcrumb-item active"><?php echo sanitize($sensor['sensor_code']); ?></li>
                </ol>
            </nav>
        </div>
        <span class="sensor-status fs-5">
            <span class="status-dot <?php echo $sensor['status']; ?>"></span>
            <?php echo ucfirst($sensor['status']); ?>
        </span>
    </div>

    <div class="row">
        <!-- Sensor Info -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Sensor Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tr>
                            <td class="text-muted">Code</td>
                            <td><code><?php echo sanitize($sensor['sensor_code']); ?></code></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Type</td>
                            <td><?php echo ucwords(str_replace('_', ' ', $sensor['type'])); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Zone</td>
                            <td><?php echo sanitize($sensor['zone_name'] ?? 'Unassigned'); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Coordinates</td>
                            <td><?php echo $sensor['latitude']; ?>, <?php echo $sensor['longitude']; ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Unit</td>
                            <td><?php echo sanitize($sensor['unit']); ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Battery</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="progress flex-grow-1" style="height: 10px;">
                                        <div class="progress-bar bg-<?php echo $sensor['battery_level'] > 50 ? 'success' : ($sensor['battery_level'] > 20 ? 'warning' : 'danger'); ?>" style="width: <?php echo $sensor['battery_level']; ?>%"></div>
                                    </div>
                                    <span class="ms-2"><?php echo $sensor['battery_level']; ?>%</span>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Installed</td>
                            <td><?php echo $sensor['installation_date'] ? formatDate($sensor['installation_date'], 'd M Y') : 'N/A'; ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Thresholds -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Alert Thresholds</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-warning"><i class="fas fa-exclamation-triangle me-1"></i>Warning</span>
                        <strong><?php echo $sensor['threshold_warning']; ?> <?php echo $sensor['unit']; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-orange"><i class="fas fa-exclamation-circle me-1"></i>Danger</span>
                        <strong><?php echo $sensor['threshold_danger']; ?> <?php echo $sensor['unit']; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-danger"><i class="fas fa-radiation me-1"></i>Critical</span>
                        <strong><?php echo $sensor['threshold_critical']; ?> <?php echo $sensor['unit']; ?></strong>
                    </div>
                </div>
            </div>

            <!-- Map -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Location</h5>
                </div>
                <div class="card-body p-0">
                    <div id="sensorMap" style="height: 250px;"></div>
                </div>
            </div>
        </div>

        <!-- Chart and Readings -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Sensor Readings</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="height: 350px;">
                        <canvas id="readingsChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between">
                    <h5 class="mb-0">Recent Data</h5>
                    <span class="text-muted">Last 50 readings</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 300px;">
                        <table class="table table-hover mb-0">
                            <thead class="sticky-top bg-light">
                                <tr>
                                    <th>Time</th>
                                    <th>Value</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_reverse($readings) as $reading): 
                                    $status = checkThreshold($reading['value'], $sensor['threshold_warning'], $sensor['threshold_danger'], $sensor['threshold_critical']);
                                ?>
                                <tr>
                                    <td><?php echo formatDate($reading['recorded_at']); ?></td>
                                    <td><strong><?php echo $reading['value']; ?></strong> <?php echo $sensor['unit']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $status === 'critical' ? 'danger' : ($status === 'danger' ? 'orange' : ($status === 'warning' ? 'warning text-dark' : 'success')); ?>">
                                            <?php echo ucfirst($status); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$readingsJson = json_encode($readings);
$extraJS = <<<JAVASCRIPT
<script>
// Initialize Map
const sensorMap = L.map('sensorMap').setView([{$sensor['latitude']}, {$sensor['longitude']}], 13);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(sensorMap);
L.marker([{$sensor['latitude']}, {$sensor['longitude']}]).addTo(sensorMap)
    .bindPopup('{$sensor['name']}').openPopup();

// Chart
const readings = $readingsJson;
new Chart(document.getElementById('readingsChart'), {
    type: 'line',
    data: {
        labels: readings.map(r => new Date(r.recorded_at).toLocaleTimeString()),
        datasets: [{
            label: 'Reading ({$sensor['unit']})',
            data: readings.map(r => r.value),
            borderColor: '#3498db',
            backgroundColor: 'rgba(52, 152, 219, 0.1)',
            fill: true,
            tension: 0.4
        }, {
            label: 'Warning',
            data: readings.map(() => {$sensor['threshold_warning']}),
            borderColor: '#f39c12',
            borderDash: [5, 5],
            pointRadius: 0,
            fill: false
        }, {
            label: 'Danger',
            data: readings.map(() => {$sensor['threshold_danger']}),
            borderColor: '#fd7e14',
            borderDash: [5, 5],
            pointRadius: 0,
            fill: false
        }, {
            label: 'Critical',
            data: readings.map(() => {$sensor['threshold_critical']}),
            borderColor: '#e74c3c',
            borderDash: [5, 5],
            pointRadius: 0,
            fill: false
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'top' }
        },
        scales: {
            y: { beginAtZero: false }
        }
    }
});
</script>
JAVASCRIPT;

include '../includes/footer.php';
?>
