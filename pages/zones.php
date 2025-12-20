<?php
/**
 * Zones Management Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$pageTitle = 'Zones';
$currentPage = 'zones';
$currentUser = getCurrentUser($pdo);

// Handle zone actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $stmt = $pdo->prepare("INSERT INTO zones (name, division, district, upazila, latitude, longitude, radius_km, population, risk_level) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                sanitize($_POST['name']),
                sanitize($_POST['division']),
                sanitize($_POST['district']),
                sanitize($_POST['upazila']),
                (float)$_POST['latitude'],
                (float)$_POST['longitude'],
                (float)$_POST['radius_km'],
                (int)$_POST['population'],
                sanitize($_POST['risk_level'])
            ]);
            logActivity($pdo, $_SESSION['user_id'], 'CREATE', 'zones', 'Created new zone: ' . sanitize($_POST['name']));
        } elseif ($_POST['action'] === 'update_risk') {
            $stmt = $pdo->prepare("UPDATE zones SET risk_level = ? WHERE id = ?");
            $stmt->execute([sanitize($_POST['risk_level']), (int)$_POST['zone_id']]);
            logActivity($pdo, $_SESSION['user_id'], 'UPDATE', 'zones', 'Updated zone risk level');
        }
        header('Location: zones.php?success=1');
        exit();
    }
}

// Get filters and search term
$filterRisk = $_GET['risk'] ?? '';
$searchTerm = $_GET['search'] ?? '';

// Pagination
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$results_per_page = 12;
$offset = ($page - 1) * $results_per_page;

$baseQuery = "FROM zones z WHERE z.status = 'active'";
$params = [];

if ($filterRisk) {
    $baseQuery .= " AND z.risk_level = ?";
    $params[] = $filterRisk;
}

if ($searchTerm) {
    $baseQuery .= " AND (z.name LIKE ? OR z.district LIKE ? OR z.division LIKE ?)";
    $searchParam = "%{$searchTerm}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

// Get total number of records for pagination
$totalResult = $pdo->prepare("SELECT COUNT(*) " . $baseQuery);
$totalResult->execute($params);
$total_records = $totalResult->fetchColumn();
$total_pages = ceil($total_records / $results_per_page);

// Get records for the current page
$query = "SELECT z.*, 
    (SELECT COUNT(*) FROM sensors WHERE zone_id = z.id) as total_sensors,
    (SELECT COUNT(*) FROM sensors WHERE zone_id = z.id AND status = 'online') as online_sensors,
    (SELECT COUNT(*) FROM alerts WHERE zone_id = z.id AND status = 'active') as active_alerts
    " . $baseQuery . " ORDER BY FIELD(z.risk_level, 'critical', 'high', 'moderate', 'low'), z.name LIMIT ?, ?";

$stmt = $pdo->prepare($query);
// Bind parameters dynamically
for ($i = 0; $i < count($params); $i++) {
    $stmt->bindValue($i + 1, $params[$i]);
}
$stmt->bindValue(count($params) + 1, $offset, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $results_per_page, PDO::PARAM_INT);
$stmt->execute();
$zones = $stmt->fetchAll();

// Risk level counts
$riskCounts = $pdo->query("SELECT risk_level, COUNT(*) as count FROM zones WHERE status = 'active' GROUP BY risk_level")->fetchAll(PDO::FETCH_KEY_PAIR);


include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4 bg-light">
    
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="h3 fw-bold text-dark mb-0">Zone Management</h2>
            <p class="text-secondary mb-0 small">Geographic Region Configuration</p>
        </div>
        <button class="btn btn-success shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addZoneModal">
            <i class="fas fa-plus-circle me-2"></i>Add New Zone
        </button>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success shadow-sm border-0 d-flex align-items-center mb-4" role="alert">
        <i class="fas fa-check-circle fa-lg me-3"></i>
        <div>
            <strong>Success:</strong> Zone configuration updated successfully.
        </div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card bg-danger text-white shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-white-50 text-uppercase fw-bold small">Critical</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo $riskCounts['critical'] ?? 0; ?></h2>
                        </div>
                        <div class="bg-white bg-opacity-25 p-2 rounded">
                            <i class="fas fa-radiation fa-lg text-white"></i>
                        </div>
                    </div>
                    <small class="text-white-50">Highest Priority</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card bg-warning text-dark shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-dark text-opacity-75 text-uppercase fw-bold small">High Risk</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo $riskCounts['high'] ?? 0; ?></h2>
                        </div>
                        <div class="bg-dark bg-opacity-10 p-2 rounded">
                            <i class="fas fa-exclamation-triangle fa-lg text-dark"></i>
                        </div>
                    </div>
                    <small class="text-dark text-opacity-75">Monitoring Required</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card bg-primary text-white shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-white-50 text-uppercase fw-bold small">Moderate</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo $riskCounts['moderate'] ?? 0; ?></h2>
                        </div>
                        <div class="bg-white bg-opacity-25 p-2 rounded">
                            <i class="fas fa-info-circle fa-lg text-white"></i>
                        </div>
                    </div>
                    <small class="text-white-50">Standard Watch</small>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card bg-success text-white shadow-sm h-100 border-0 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <p class="mb-0 text-white-50 text-uppercase fw-bold small">Low Risk</p>
                            <h2 class="display-6 fw-bold mb-0"><?php echo $riskCounts['low'] ?? 0; ?></h2>
                        </div>
                        <div class="bg-white bg-opacity-25 p-2 rounded">
                            <i class="fas fa-shield-alt fa-lg text-white"></i>
                        </div>
                    </div>
                    <small class="text-white-50">Safe Regions</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body py-2">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <span class="small fw-bold text-secondary text-uppercase"><i class="fas fa-filter me-2"></i>Filter Zones</span>
                <div class="btn-group shadow-sm" role="group">
                    <a href="zones.php" class="btn btn-sm btn-outline-secondary <?php echo !$filterRisk ? 'active fw-bold' : ''; ?>">All Zones</a>
                    <a href="zones.php?risk=critical" class="btn btn-sm btn-outline-danger <?php echo $filterRisk === 'critical' ? 'active fw-bold' : ''; ?>">Critical</a>
                    <a href="zones.php?risk=high" class="btn btn-sm btn-outline-warning <?php echo $filterRisk === 'high' ? 'active fw-bold' : ''; ?>">High</a>
                    <a href="zones.php?risk=moderate" class="btn btn-sm btn-outline-primary <?php echo $filterRisk === 'moderate' ? 'active fw-bold' : ''; ?>">Moderate</a>
                    <a href="zones.php?risk=low" class="btn btn-sm btn-outline-success <?php echo $filterRisk === 'low' ? 'active fw-bold' : ''; ?>">Low</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <?php foreach ($zones as $zone): 
            $borderClass = match($zone['risk_level']) {
                'critical' => 'border-danger',
                'high' => 'border-warning',
                'moderate' => 'border-primary',
                default => 'border-success'
            };
            $textClass = match($zone['risk_level']) {
                'critical' => 'text-danger',
                'high' => 'text-warning',
                'moderate' => 'text-primary',
                default => 'text-success'
            };
        ?>
        <div class="col-xl-4 col-md-6">
            <div class="card h-100 border-0 shadow-sm border-start border-5 <?php echo $borderClass; ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="fw-bold text-dark mb-1"><?php echo sanitize($zone['name']); ?></h5>
                            <div class="small text-muted">
                                <i class="fas fa-map-marker-alt me-1"></i>
                                <?php echo sanitize($zone['district']); ?>, <?php echo sanitize($zone['division']); ?>
                            </div>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-light btn-sm rounded-circle" data-bs-toggle="dropdown">
                                <i class="fas fa-ellipsis-v text-muted"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#viewZoneModal<?php echo $zone['id']; ?>"><i class="fas fa-eye me-2 text-info"></i>Details</a></li>
                                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#riskModal<?php echo $zone['id']; ?>"><i class="fas fa-sliders-h me-2 text-warning"></i>Adjust Risk</a></li>
                                <li><a class="dropdown-item" href="map.php?zone=<?php echo $zone['id']; ?>"><i class="fas fa-map me-2 text-success"></i>Locate on Map</a></li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <div class="bg-light p-2 rounded text-center">
                                <div class="h6 fw-bold mb-0 text-dark"><?php echo formatNumber($zone['population']); ?></div>
                                <small class="text-muted" style="font-size: 0.7rem;">Population</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-light p-2 rounded text-center">
                                <div class="h6 fw-bold mb-0 <?php echo $zone['online_sensors'] < $zone['total_sensors'] ? 'text-warning' : 'text-success'; ?>">
                                    <?php echo $zone['online_sensors']; ?>/<?php echo $zone['total_sensors']; ?>
                                </div>
                                <small class="text-muted" style="font-size: 0.7rem;">Sensors</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="bg-light p-2 rounded text-center">
                                <div class="h6 fw-bold mb-0 <?php echo $zone['active_alerts'] > 0 ? 'text-danger' : 'text-muted'; ?>">
                                    <?php echo $zone['active_alerts']; ?>
                                </div>
                                <small class="text-muted" style="font-size: 0.7rem;">Alerts</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <span class="badge bg-white border <?php echo str_replace('text-', 'border-', $textClass); ?> <?php echo $textClass; ?>">
                            <?php echo ucfirst($zone['risk_level']); ?> Risk
                        </span>
                        <small class="text-muted font-monospace">
                            <?php echo $zone['radius_km']; ?>km Radius
                        </small>
                    </div>
                </div>
            </div>
            
            <div class="modal fade" id="viewZoneModal<?php echo $zone['id']; ?>" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header border-bottom-0">
                            <h5 class="modal-title fw-bold">Zone Details</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body pt-0">
                            <h4 class="fw-bold text-primary mb-3"><?php echo sanitize($zone['name']); ?></h4>
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless">
                                    <tbody>
                                        <tr><td class="text-muted">Division:</td><td class="fw-bold"><?php echo sanitize($zone['division']); ?></td></tr>
                                        <tr><td class="text-muted">District:</td><td class="fw-bold"><?php echo sanitize($zone['district']); ?></td></tr>
                                        <tr><td class="text-muted">Upazila:</td><td class="fw-bold"><?php echo sanitize($zone['upazila']); ?></td></tr>
                                        <tr><td class="text-muted">Coordinates:</td><td class="font-monospace"><?php echo $zone['latitude']; ?>, <?php echo $zone['longitude']; ?></td></tr>
                                        <tr><td class="text-muted">Radius:</td><td><?php echo $zone['radius_km']; ?> km</td></tr>
                                        <tr><td class="text-muted">Population:</td><td><?php echo number_format($zone['population']); ?></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer bg-light border-0">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal fade" id="riskModal<?php echo $zone['id']; ?>" tabindex="-1">
                <div class="modal-dialog modal-sm modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_risk">
                            <input type="hidden" name="zone_id" value="<?php echo $zone['id']; ?>">
                            <div class="modal-header bg-warning border-0">
                                <h6 class="modal-title fw-bold text-dark">Update Risk Level</h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <p class="small text-muted mb-2">Change current risk assessment for <strong><?php echo sanitize($zone['name']); ?></strong>:</p>
                                <select name="risk_level" class="form-select">
                                    <option value="low" <?php echo $zone['risk_level'] === 'low' ? 'selected' : ''; ?>>Low (Safe)</option>
                                    <option value="moderate" <?php echo $zone['risk_level'] === 'moderate' ? 'selected' : ''; ?>>Moderate</option>
                                    <option value="high" <?php echo $zone['risk_level'] === 'high' ? 'selected' : ''; ?>>High Risk</option>
                                    <option value="critical" <?php echo $zone['risk_level'] === 'critical' ? 'selected' : ''; ?>>Critical</option>
                                </select>
                            </div>
                            <div class="modal-footer border-0">
                                <button type="submit" class="btn btn-warning w-100 fw-bold">Update Status</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="modal fade" id="addZoneModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header bg-success text-white border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i>Configure New Zone</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-body p-4">
                    <div id="zoneMap" style="height: 300px; margin-bottom: 20px;"></div>
                    <h6 class="text-success fw-bold text-uppercase small border-bottom pb-2 mb-3">General Information</h6>
                    <div class="row g-3 mb-4">
                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Zone Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required placeholder="e.g. Dhaka Central">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Division <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="division" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">District <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="district" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Upazila</label>
                            <input type="text" class="form-control" name="upazila">
                        </div>
                    </div>

                    <h6 class="text-success fw-bold text-uppercase small border-bottom pb-2 mb-3">Geographic & Demographics</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Latitude <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-map-marker-alt"></i></span>
                                <input type="number" step="any" class="form-control" id="latitude" name="latitude" required placeholder="0.0000">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Longitude <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-map-marker-alt"></i></span>
                                <input type="number" step="any" class="form-control" id="longitude" name="longitude" required placeholder="0.0000">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Radius (km)</label>
                            <input type="number" step="0.01" class="form-control" name="radius_km" value="10">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Population</label>
                            <input type="number" class="form-control" name="population" value="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Initial Risk <span class="text-danger">*</span></label>
                            <select class="form-select" name="risk_level" required>
                                <option value="low">Low</option>
                                <option value="moderate" selected>Moderate</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top bg-light">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success px-4 fw-bold">Create Zone</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php 
$extraJS = <<<JS
<script>
document.addEventListener('DOMContentLoaded', function() {
    var addZoneModal = document.getElementById('addZoneModal');
    var map;
    var marker;

    addZoneModal.addEventListener('shown.bs.modal', function () {
        if (!map) {
            map = L.map('zoneMap').setView([23.8103, 90.4125], 7);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
        }

        map.invalidateSize();

        map.on('click', function(e) {
            var lat = e.latlng.lat.toFixed(4);
            var lng = e.latlng.lng.toFixed(4);

            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;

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