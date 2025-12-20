<?php
/**
 * Reports Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$pageTitle = 'Reports';
$currentPage = 'reports';
$currentUser = getCurrentUser($pdo);

// Get statistics
$stats = [];

// Alerts by month
$stats['alerts_by_month'] = $pdo->query("
    SELECT DATE_FORMAT(issued_at, '%Y-%m') as month, COUNT(*) as count 
    FROM alerts 
    WHERE issued_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY month 
    ORDER BY month
")->fetchAll();

// Alerts by type
$stats['alerts_by_type'] = $pdo->query("
    SELECT dt.name, COUNT(a.id) as count 
    FROM alerts a 
    JOIN disaster_types dt ON a.disaster_type_id = dt.id 
    GROUP BY dt.id 
    ORDER BY count DESC
")->fetchAll();

// Alerts by severity
$stats['alerts_by_severity'] = $pdo->query("
    SELECT severity, COUNT(*) as count FROM alerts GROUP BY severity
")->fetchAll();

// Zone risk distribution
$stats['zone_risks'] = $pdo->query("
    SELECT risk_level, COUNT(*) as count FROM zones WHERE status = 'active' GROUP BY risk_level
")->fetchAll();

// Sensor statistics
$stats['sensor_types'] = $pdo->query("
    SELECT type, COUNT(*) as count FROM sensors GROUP BY type
")->fetchAll();

// Recent activity summary
$stats['recent_alerts'] = $pdo->query("
    SELECT COUNT(*) as count FROM alerts WHERE issued_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
")->fetchColumn();

$stats['total_population_affected'] = $pdo->query("
    SELECT COALESCE(SUM(affected_population), 0) FROM alerts WHERE status = 'active'
")->fetchColumn();

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Reports & Analytics</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active">Reports</li>
                </ol>
            </nav>
        </div>
        <button class="btn btn-primary" onclick="window.print()">
            <i class="fas fa-print me-2"></i>Print Report
        </button>
    </div>

    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h3><?php echo $stats['recent_alerts']; ?></h3>
                    <p class="mb-0">Alerts (Last 7 Days)</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <h3><?php echo formatNumber($stats['total_population_affected']); ?></h3>
                    <p class="mb-0">Population Affected</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h3><?php echo $pdo->query("SELECT COUNT(*) FROM sensors WHERE status = 'online'")->fetchColumn(); ?></h3>
                    <p class="mb-0">Active Sensors</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-dark">
                <div class="card-body">
                    <h3><?php echo $pdo->query("SELECT COUNT(*) FROM zones WHERE risk_level IN ('high', 'critical')")->fetchColumn(); ?></h3>
                    <p class="mb-0">High Risk Zones</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Alerts Over Time -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Alerts Over Time (Last 6 Months)</h5>
                </div>
                <div class="card-body">
                    <canvas id="alertsTimeChart" height="100"></canvas>
                </div>
            </div>
        </div>

        <!-- Alerts by Severity -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Alerts by Severity</h5>
                </div>
                <div class="card-body">
                    <canvas id="severityChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Alerts by Type -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Alerts by Disaster Type</h5>
                </div>
                <div class="card-body">
                    <canvas id="typeChart" height="150"></canvas>
                </div>
            </div>
        </div>

        <!-- Sensor Distribution -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-microchip me-2"></i>Sensor Distribution by Type</h5>
                </div>
                <div class="card-body">
                    <canvas id="sensorChart" height="150"></canvas>
                </div>
            </div>
        </div>

        <!-- Zone Risk Table -->
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Zone Risk Summary</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Zone</th>
                                    <th>Division</th>
                                    <th>Risk Level</th>
                                    <th>Population</th>
                                    <th>Sensors</th>
                                    <th>Active Alerts</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
                                $results_per_page = 5;
                                $offset = ($page - 1) * $results_per_page;

                                $totalResult = $pdo->query("SELECT COUNT(*) FROM zones WHERE status = 'active'");
                                $total_records = $totalResult->fetchColumn();
                                $total_pages = ceil($total_records / $results_per_page);

                                $zoneReport = $pdo->prepare("
                                    SELECT z.*, 
                                        (SELECT COUNT(*) FROM sensors WHERE zone_id = z.id) as sensors,
                                        (SELECT COUNT(*) FROM alerts WHERE zone_id = z.id AND status = 'active') as alerts
                                    FROM zones z WHERE z.status = 'active' 
                                    ORDER BY FIELD(z.risk_level, 'critical', 'high', 'moderate', 'low')
                                    LIMIT ?, ?
                                ");
                                $zoneReport->bindValue(1, $offset, PDO::PARAM_INT);
                                $zoneReport->bindValue(2, $results_per_page, PDO::PARAM_INT);
                                $zoneReport->execute();
                                while ($zone = $zoneReport->fetch()):
                                ?>
                                <tr>
                                    <td><strong><?php echo sanitize($zone['name']); ?></strong></td>
                                    <td><?php echo sanitize($zone['division']); ?></td>
                                    <td><span class="badge <?php echo getRiskBadge($zone['risk_level']); ?>"><?php echo ucfirst($zone['risk_level']); ?></span></td>
                                    <td><?php echo number_format($zone['population']); ?></td>
                                    <td><?php echo $zone['sensors']; ?></td>
                                    <td><span class="badge bg-<?php echo $zone['alerts'] > 0 ? 'danger' : 'success'; ?>"><?php echo $zone['alerts']; ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer">
                    <nav>
                        <ul class="pagination justify-content-center">
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php if ($page == $i) echo 'active'; ?>">
                                <a class="page-link" href="reports.php?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$alertsByMonth = json_encode($stats['alerts_by_month']);
$alertsBySeverity = json_encode($stats['alerts_by_severity']);
$alertsByType = json_encode($stats['alerts_by_type']);
$sensorTypes = json_encode($stats['sensor_types']);

$extraJS = <<<JAVASCRIPT
<script>
const alertsByMonth = $alertsByMonth;
const alertsBySeverity = $alertsBySeverity;
const alertsByType = $alertsByType;
const sensorTypes = $sensorTypes;

// Alerts Over Time Chart
new Chart(document.getElementById('alertsTimeChart'), {
    type: 'line',
    data: {
        labels: alertsByMonth.map(d => d.month),
        datasets: [{
            label: 'Alerts',
            data: alertsByMonth.map(d => d.count),
            borderColor: '#3498db',
            backgroundColor: 'rgba(52, 152, 219, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } }
    }
});

// Severity Chart
new Chart(document.getElementById('severityChart'), {
    type: 'doughnut',
    data: {
        labels: alertsBySeverity.map(d => d.severity.charAt(0).toUpperCase() + d.severity.slice(1)),
        datasets: [{
            data: alertsBySeverity.map(d => d.count),
            backgroundColor: ['#17a2b8', '#ffc107', '#fd7e14', '#dc3545']
        }]
    },
    options: { responsive: true, cutout: '60%' }
});

// Type Chart
new Chart(document.getElementById('typeChart'), {
    type: 'bar',
    data: {
        labels: alertsByType.map(d => d.name),
        datasets: [{
            label: 'Alerts',
            data: alertsByType.map(d => d.count),
            backgroundColor: ['#3498db', '#9b59b6', '#e74c3c', '#f39c12', '#27ae60', '#1abc9c']
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});

// Sensor Chart
new Chart(document.getElementById('sensorChart'), {
    type: 'bar',
    data: {
        labels: sensorTypes.map(d => d.type.replace('_', ' ')),
        datasets: [{
            label: 'Sensors',
            data: sensorTypes.map(d => d.count),
            backgroundColor: '#27ae60'
        }]
    },
    options: { responsive: true, indexAxis: 'y', plugins: { legend: { display: false } } }
});
</script>
JAVASCRIPT;

include '../includes/footer.php';
?>
