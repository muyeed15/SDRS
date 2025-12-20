<?php
/**
 * Sensors Management Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$pageTitle = 'Sensors';
$currentPage = 'sensors';
$currentUser = getCurrentUser($pdo);

// Handle sensor status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $sensorId = (int)$_POST['sensor_id'];
        $newStatus = sanitize($_POST['status']);
        
        $stmt = $pdo->prepare("UPDATE sensors SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $sensorId]);
        
        logActivity($pdo, $_SESSION['user_id'], 'UPDATE', 'sensors', "Updated sensor status to $newStatus");
        header('Location: sensors.php?success=1');
        exit();
    }
}

// Get filter parameters and search term
$filterType = $_GET['type'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$filterZone = $_GET['zone'] ?? '';
$searchTerm = $_GET['search'] ?? '';

// Pagination
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$results_per_page = 10;
$offset = ($page - 1) * $results_per_page;

// Build query
$baseQuery = "FROM sensors s LEFT JOIN zones z ON s.zone_id = z.id WHERE 1=1";
$params = [];

if ($filterType) {
    $baseQuery .= " AND s.type = ?";
    $params[] = $filterType;
}
if ($filterStatus) {
    $baseQuery .= " AND s.status = ?";
    $params[] = $filterStatus;
}
if ($filterZone) {
    $baseQuery .= " AND s.zone_id = ?";
    $params[] = $filterZone;
}
if ($searchTerm) {
    $baseQuery .= " AND (s.name LIKE ? OR s.sensor_code LIKE ?)";
    $searchParam = "%{$searchTerm}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

// Get total number of records for pagination
$totalResult = $pdo->prepare("SELECT COUNT(*) " . $baseQuery);
$totalResult->execute($params);
$total_records = $totalResult->fetchColumn();
$total_pages = ceil($total_records / $results_per_page);

// Get records for the current page
$query = "SELECT s.*, z.name as zone_name,
    (SELECT value FROM sensor_readings WHERE sensor_id = s.id ORDER BY recorded_at DESC LIMIT 1) as latest_value,
    (SELECT recorded_at FROM sensor_readings WHERE sensor_id = s.id ORDER BY recorded_at DESC LIMIT 1) as latest_reading_time
    " . $baseQuery . " ORDER BY s.status DESC, s.name ASC LIMIT ?, ?";

$stmt = $pdo->prepare($query);
// Bind parameters dynamically
for ($i = 0; $i < count($params); $i++) {
    $stmt->bindValue($i + 1, $params[$i]);
}
$stmt->bindValue(count($params) + 1, $offset, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $results_per_page, PDO::PARAM_INT);
$stmt->execute();
$sensors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get zones for filter
$zones = $pdo->query("SELECT id, name FROM zones WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Get sensor counts by status
$sensorCounts = $pdo->query("SELECT status, COUNT(*) as count FROM sensors GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4 bg-light">
    
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="h3 fw-bold text-dark mb-0">Sensor Network</h2>
            <p class="text-secondary mb-0 small">Device Configuration & Status Monitoring</p>
        </div>
        <button class="btn btn-success shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addSensorModal">
            <i class="fas fa-plus-circle me-2"></i>Deploy New Sensor
        </button>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success shadow-sm border-0 d-flex align-items-center mb-4" role="alert">
        <i class="fas fa-check-circle fa-lg me-3"></i>
        <div>
            <strong>Success:</strong> Sensor configuration updated successfully.
        </div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card bg-success text-white shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-white-50 text-uppercase fw-bold small">Online</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo $sensorCounts['online'] ?? 0; ?></h2>
                        </div>
                        <div class="bg-white bg-opacity-25 p-2 rounded">
                            <i class="fas fa-signal fa-lg text-white"></i>
                        </div>
                    </div>
                    <small class="text-white-50">Fully Operational</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-danger text-white shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-white-50 text-uppercase fw-bold small">Offline</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo $sensorCounts['offline'] ?? 0; ?></h2>
                        </div>
                        <div class="bg-white bg-opacity-25 p-2 rounded">
                            <i class="fas fa-power-off fa-lg text-white"></i>
                        </div>
                    </div>
                    <small class="text-white-50">Requires Attention</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-warning text-dark shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-dark text-opacity-75 text-uppercase fw-bold small">Maintenance</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo $sensorCounts['maintenance'] ?? 0; ?></h2>
                        </div>
                        <div class="bg-dark bg-opacity-10 p-2 rounded">
                            <i class="fas fa-tools fa-lg text-dark"></i>
                        </div>
                    </div>
                    <small class="text-dark text-opacity-75">Service Mode</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card bg-primary text-white shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-white-50 text-uppercase fw-bold small">Total Fleet</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo array_sum($sensorCounts); ?></h2>
                        </div>
                        <div class="bg-white bg-opacity-25 p-2 rounded">
                            <i class="fas fa-microchip fa-lg text-white"></i>
                        </div>
                    </div>
                    <small class="text-white-50">Deployed Devices</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-header bg-white border-bottom py-3 px-4">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary">Sensor Type</label>
                    <select name="type" class="form-select form-select-sm bg-light border-0 fw-bold" onchange="this.form.submit()">
                        <option value="">All Types</option>
                        <option value="water_level" <?php echo $filterType === 'water_level' ? 'selected' : ''; ?>>Water Level</option>
                        <option value="rainfall" <?php echo $filterType === 'rainfall' ? 'selected' : ''; ?>>Rainfall</option>
                        <option value="seismic" <?php echo $filterType === 'seismic' ? 'selected' : ''; ?>>Seismic</option>
                        <option value="temperature" <?php echo $filterType === 'temperature' ? 'selected' : ''; ?>>Temperature</option>
                        <option value="humidity" <?php echo $filterType === 'humidity' ? 'selected' : ''; ?>>Humidity</option>
                        <option value="wind_speed" <?php echo $filterType === 'wind_speed' ? 'selected' : ''; ?>>Wind Speed</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary">Status</label>
                    <select name="status" class="form-select form-select-sm bg-light border-0 fw-bold" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        <option value="online" <?php echo $filterStatus === 'online' ? 'selected' : ''; ?>>Online</option>
                        <option value="offline" <?php echo $filterStatus === 'offline' ? 'selected' : ''; ?>>Offline</option>
                        <option value="maintenance" <?php echo $filterStatus === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                        <option value="error" <?php echo $filterStatus === 'error' ? 'selected' : ''; ?>>Error</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold text-secondary">Geographic Zone</label>
                    <select name="zone" class="form-select form-select-sm bg-light border-0 fw-bold" onchange="this.form.submit()">
                        <option value="">All Zones</option>
                        <?php foreach ($zones as $zone): ?>
                        <option value="<?php echo $zone['id']; ?>" <?php echo $filterZone == $zone['id'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($zone['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <a href="sensors.php" class="btn btn-sm btn-outline-secondary w-100 fw-bold">
                        <i class="fas fa-undo me-2"></i>Reset Filters
                    </a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 text-uppercase text-secondary small fw-bold py-3">Device Details</th>
                        <th class="text-uppercase text-secondary small fw-bold py-3">Zone</th>
                        <th class="text-uppercase text-secondary small fw-bold py-3">Status</th>
                        <th class="text-uppercase text-secondary small fw-bold py-3">Reading</th>
                        <th class="text-uppercase text-secondary small fw-bold py-3">Battery</th>
                        <th class="text-uppercase text-secondary small fw-bold py-3">Last Sync</th>
                        <th class="text-end pe-4 text-uppercase text-secondary small fw-bold py-3">Manage</th>
                    </tr>
                </thead>
                <tbody class="border-top-0">
                    <?php if (empty($sensors)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fas fa-search fa-2x mb-3 opacity-25"></i>
                            <p class="mb-0 fw-bold">No sensors found</p>
                            <small>Try adjusting your filters.</small>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($sensors as $sensor): ?>
                        <?php 
                        $thresholdStatus = 'normal';
                        if ($sensor['latest_value']) {
                            $thresholdStatus = checkThreshold(
                                $sensor['latest_value'], 
                                $sensor['threshold_warning'], 
                                $sensor['threshold_danger'], 
                                $sensor['threshold_critical']
                            );
                        }
                        
                        $statusBadge = match($sensor['status']) {
                            'online' => 'bg-success',
                            'offline' => 'bg-danger',
                            'maintenance' => 'bg-warning text-dark',
                            'error' => 'bg-dark',
                            default => 'bg-secondary'
                        };
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="bg-light rounded p-2 me-3 text-secondary border">
                                        <i class="fas <?php echo getSensorIcon($sensor['type']); ?>"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark"><?php echo sanitize($sensor['name']); ?></div>
                                        <div class="small text-muted font-monospace"><?php echo sanitize($sensor['sensor_code']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border fw-normal">
                                    <?php echo sanitize($sensor['zone_name'] ?? 'Unassigned'); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php echo $statusBadge; ?> rounded-pill px-3 fw-normal">
                                    <?php echo ucfirst($sensor['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($sensor['latest_value']): ?>
                                    <?php
                                    $valClass = match($thresholdStatus) {
                                        'critical' => 'text-danger fw-bold',
                                        'danger' => 'text-danger fw-bold',
                                        'warning' => 'text-warning fw-bold',
                                        default => 'text-dark'
                                    };
                                    ?>
                                    <div class="<?php echo $valClass; ?>">
                                        <?php echo $sensor['latest_value']; ?> <span class="small text-muted fw-normal"><?php echo $sensor['unit']; ?></span>
                                        <?php if($thresholdStatus !== 'normal'): ?>
                                            <i class="fas fa-exclamation-triangle ms-1 small"></i>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="small text-muted">--</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center" style="width: 100px;">
                                    <div class="progress flex-grow-1" style="height: 5px;">
                                        <div class="progress-bar bg-<?php 
                                            echo $sensor['battery_level'] > 50 ? 'success' : 
                                                ($sensor['battery_level'] > 20 ? 'warning' : 'danger'); 
                                        ?>" style="width: <?php echo $sensor['battery_level']; ?>%"></div>
                                    </div>
                                    <span class="ms-2 small fw-bold text-muted"><?php echo $sensor['battery_level']; ?>%</span>
                                </div>
                            </td>
                            <td>
                                <?php if($sensor['latest_reading_time']): ?>
                                    <div class="small text-dark fw-bold"><?php echo timeAgo($sensor['latest_reading_time']); ?></div>
                                <?php else: ?>
                                    <span class="small text-muted">Never</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-v text-muted"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                        <li><h6 class="dropdown-header small text-uppercase">Actions</h6></li>
                                        <li><a class="dropdown-item" href="sensor-details.php?id=<?php echo $sensor['id']; ?>"><i class="fas fa-chart-line me-2 text-primary"></i>Analytics</a></li>
                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#viewSensorModal<?php echo $sensor['id']; ?>"><i class="fas fa-eye me-2 text-info"></i>Quick View</button></li>
                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editSensorModal<?php echo $sensor['id']; ?>"><i class="fas fa-edit me-2 text-secondary"></i>Edit Config</button></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="sensor_id" value="<?php echo $sensor['id']; ?>">
                                                <?php if($sensor['status'] !== 'maintenance'): ?>
                                                <input type="hidden" name="status" value="maintenance">
                                                <button type="submit" class="dropdown-item text-warning"><i class="fas fa-tools me-2"></i>Maintenance Mode</button>
                                                <?php else: ?>
                                                <input type="hidden" name="status" value="online">
                                                <button type="submit" class="dropdown-item text-success"><i class="fas fa-check me-2"></i>Set Online</button>
                                                <?php endif; ?>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        
                        <div class="modal fade" id="viewSensorModal<?php echo $sensor['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <div class="modal-header border-bottom-0">
                                        <h5 class="modal-title fw-bold">Sensor Details</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body p-4 pt-0">
                                        <div class="d-flex align-items-center mb-4">
                                            <div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3">
                                                <i class="fas <?php echo getSensorIcon($sensor['type']); ?> fa-2x text-primary"></i>
                                            </div>
                                            <div>
                                                <h5 class="fw-bold mb-0"><?php echo sanitize($sensor['name']); ?></h5>
                                                <span class="text-muted small font-monospace"><?php echo sanitize($sensor['sensor_code']); ?></span>
                                            </div>
                                            <div class="ms-auto">
                                                <span class="badge <?php echo $statusBadge; ?> rounded-pill px-3"><?php echo ucfirst($sensor['status']); ?></span>
                                            </div>
                                        </div>

                                        <div class="row g-3">
                                            <div class="col-6">
                                                <div class="p-3 bg-light rounded border-0 h-100">
                                                    <small class="text-muted text-uppercase fw-bold">Zone</small>
                                                    <div class="fw-bold text-dark"><?php echo sanitize($sensor['zone_name'] ?? 'N/A'); ?></div>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="p-3 bg-light rounded border-0 h-100">
                                                    <small class="text-muted text-uppercase fw-bold">Type</small>
                                                    <div class="fw-bold text-dark"><?php echo ucwords(str_replace('_', ' ', $sensor['type'])); ?></div>
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="p-3 bg-light rounded border-0">
                                                    <small class="text-muted text-uppercase fw-bold d-block mb-2">Thresholds</small>
                                                    <div class="d-flex justify-content-between text-center">
                                                        <div>
                                                            <div class="text-warning fw-bold"><?php echo $sensor['threshold_warning']; ?></div>
                                                            <small class="text-muted" style="font-size: 0.7rem">Warning</small>
                                                        </div>
                                                        <div>
                                                            <div class="text-danger fw-bold"><?php echo $sensor['threshold_danger']; ?></div>
                                                            <small class="text-muted" style="font-size: 0.7rem">Danger</small>
                                                        </div>
                                                        <div>
                                                            <div class="text-danger fw-bold text-decoration-underline"><?php echo $sensor['threshold_critical']; ?></div>
                                                            <small class="text-muted" style="font-size: 0.7rem">Critical</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0 bg-light">
                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                                        <a href="sensor-details.php?id=<?php echo $sensor['id']; ?>" class="btn btn-primary">View Analytics</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addSensorModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-success text-white border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i>Deploy New Sensor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="sensor-add.php">
                <div class="modal-body p-4">
                    <h6 class="text-success fw-bold text-uppercase small border-bottom pb-2 mb-3">Configuration</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Sensor Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required placeholder="e.g., River Gauge 01">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Device Code <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace" name="sensor_code" required placeholder="Unique ID">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Type <span class="text-danger">*</span></label>
                            <select class="form-select" name="type" required>
                                <option value="">Select Type</option>
                                <option value="water_level">Water Level</option>
                                <option value="rainfall">Rainfall</option>
                                <option value="seismic">Seismic</option>
                                <option value="temperature">Temperature</option>
                                <option value="humidity">Humidity</option>
                                <option value="wind_speed">Wind Speed</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Unit</label>
                            <input type="text" class="form-control" name="unit" placeholder="e.g., meters">
                        </div>
                    </div>

                    <h6 class="text-success fw-bold text-uppercase small border-bottom pb-2 mb-3">Location & Zone</h6>
                    <div id="sensorMap" style="height: 300px; margin-bottom: 20px;"></div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Assigned Zone</label>
                            <select class="form-select" name="zone_id">
                                <option value="">Select Zone</option>
                                <?php foreach ($zones as $zone): ?>
                                <option value="<?php echo $zone['id']; ?>"><?php echo sanitize($zone['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Latitude <span class="text-danger">*</span></label>
                            <input type="number" step="any" class="form-control" id="sensor_latitude" name="latitude" required placeholder="0.0000">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Longitude <span class="text-danger">*</span></label>
                            <input type="number" step="any" class="form-control" id="sensor_longitude" name="longitude" required placeholder="0.0000">
                        </div>
                    </div>

                    <h6 class="text-success fw-bold text-uppercase small border-bottom pb-2 mb-3">Safety Thresholds</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-warning">Warning</label>
                            <input type="number" step="any" class="form-control border-warning" name="threshold_warning">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-danger">Danger</label>
                            <input type="number" step="any" class="form-control border-danger" name="threshold_danger">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-danger">Critical</label>
                            <input type="number" step="any" class="form-control border-danger" name="threshold_critical">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4 fw-bold">Save Device</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraJS = <<<JS
<script>
document.addEventListener('DOMContentLoaded', function() {
    var addSensorModal = document.getElementById('addSensorModal');
    var map;
    var marker;

    addSensorModal.addEventListener('shown.bs.modal', function () {
        if (!map) {
            map = L.map('sensorMap').setView([23.8103, 90.4125], 7);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
        }

        map.invalidateSize();

        map.on('click', function(e) {
            var lat = e.latlng.lat.toFixed(4);
            var lng = e.latlng.lng.toFixed(4);

            document.getElementById('sensor_latitude').value = lat;
            document.getElementById('sensor_longitude').value = lng;

            if (marker) {
                map.removeLayer(marker);
            }
            marker = L.marker([lat, lng]).addTo(map);
        });
    });
});
</script>
JS;
include '../includes/footer.php'; 
?>