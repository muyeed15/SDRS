<?php
/**
 * Alerts Management Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$pageTitle = 'Alerts';
$currentPage = 'alerts';
$currentUser = getCurrentUser($pdo);

// Handle alert status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $alertId = (int)$_POST['alert_id'];
    
    if ($_POST['action'] === 'resolve') {
        $stmt = $pdo->prepare("UPDATE alerts SET status = 'resolved', resolved_at = NOW() WHERE id = ?");
        $stmt->execute([$alertId]);
        logActivity($pdo, $_SESSION['user_id'], 'RESOLVE', 'alerts', "Resolved alert ID: $alertId");
    } elseif ($_POST['action'] === 'cancel') {
        $stmt = $pdo->prepare("UPDATE alerts SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$alertId]);
        logActivity($pdo, $_SESSION['user_id'], 'CANCEL', 'alerts', "Cancelled alert ID: $alertId");
    }
    
    header('Location: alerts.php?success=1');
    exit();
}

// Get filter parameters and search term
$filterSeverity = $_GET['severity'] ?? '';
$filterStatus = $_GET['status'] ?? '';
$filterZone = $_GET['zone'] ?? '';
$filterType = $_GET['type'] ?? '';
$searchTerm = $_GET['search'] ?? '';

// Pagination
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$results_per_page = 10;
$offset = ($page - 1) * $results_per_page;

// Build query
$baseQuery = "FROM alerts a 
    LEFT JOIN disaster_types dt ON a.disaster_type_id = dt.id 
    LEFT JOIN zones z ON a.zone_id = z.id 
    LEFT JOIN users u ON a.issued_by = u.id
    WHERE 1=1";
$params = [];

if ($filterSeverity) {
    $baseQuery .= " AND a.severity = ?";
    $params[] = $filterSeverity;
}
if ($filterStatus) {
    $baseQuery .= " AND a.status = ?";
    $params[] = $filterStatus;
}
if ($filterZone) {
    $baseQuery .= " AND a.zone_id = ?";
    $params[] = $filterZone;
}
if ($filterType) {
    $baseQuery .= " AND a.disaster_type_id = ?";
    $params[] = $filterType;
}
if ($searchTerm) {
    $baseQuery .= " AND (a.title LIKE ? OR a.alert_code LIKE ?)";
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
$query = "SELECT a.*, dt.name as disaster_type, dt.icon as disaster_icon, dt.color as disaster_color,
    z.name as zone_name, u.full_name as issued_by_name
    " . $baseQuery . " ORDER BY 
    CASE a.status WHEN 'active' THEN 1 ELSE 2 END,
    CASE a.severity WHEN 'emergency' THEN 1 WHEN 'warning' THEN 2 WHEN 'watch' THEN 3 ELSE 4 END,
    a.issued_at DESC LIMIT ?, ?";

$stmt = $pdo->prepare($query);
// Bind parameters dynamically
for ($i = 0; $i < count($params); $i++) {
    $stmt->bindValue($i + 1, $params[$i]);
}
$stmt->bindValue(count($params) + 1, $offset, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $results_per_page, PDO::PARAM_INT);
$stmt->execute();
$alerts = $stmt->fetchAll();

// Get zones for filter
$zones = $pdo->query("SELECT id, name FROM zones WHERE status = 'active' ORDER BY name")->fetchAll();

// Get disaster types for filter
$disasterTypes = $pdo->query("SELECT id, name FROM disaster_types WHERE status = 'active' ORDER BY name")->fetchAll();

// Get alert counts
$alertCounts = [
    'active' => $pdo->query("SELECT COUNT(*) FROM alerts WHERE status = 'active'")->fetchColumn(),
    'emergency' => $pdo->query("SELECT COUNT(*) FROM alerts WHERE status = 'active' AND severity = 'emergency'")->fetchColumn(),
    'warning' => $pdo->query("SELECT COUNT(*) FROM alerts WHERE status = 'active' AND severity = 'warning'")->fetchColumn(),
    'resolved' => $pdo->query("SELECT COUNT(*) FROM alerts WHERE status = 'resolved'")->fetchColumn(),
];

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Alert Management</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active">Alerts</li>
                </ol>
            </nav>
        </div>
        <a href="alert-create.php" class="btn btn-danger">
            <i class="fas fa-plus me-2"></i>Create Alert
        </a>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i>Alert updated successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3 class="mb-0"><?php echo $alertCounts['emergency']; ?></h3>
                            <span>Emergency</span>
                        </div>
                        <i class="fas fa-exclamation-circle fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card text-white" style="background-color: #fd7e14;">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3 class="mb-0"><?php echo $alertCounts['warning']; ?></h3>
                            <span>Warning</span>
                        </div>
                        <i class="fas fa-exclamation-triangle fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3 class="mb-0"><?php echo $alertCounts['active']; ?></h3>
                            <span>Active Alerts</span>
                        </div>
                        <i class="fas fa-bell fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h3 class="mb-0"><?php echo $alertCounts['resolved']; ?></h3>
                            <span>Resolved</span>
                        </div>
                        <i class="fas fa-check-circle fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-2">
                    <label class="form-label">Severity</label>
                    <select name="severity" class="form-select">
                        <option value="">All</option>
                        <option value="emergency" <?php echo $filterSeverity === 'emergency' ? 'selected' : ''; ?>>Emergency</option>
                        <option value="warning" <?php echo $filterSeverity === 'warning' ? 'selected' : ''; ?>>Warning</option>
                        <option value="watch" <?php echo $filterSeverity === 'watch' ? 'selected' : ''; ?>>Watch</option>
                        <option value="advisory" <?php echo $filterSeverity === 'advisory' ? 'selected' : ''; ?>>Advisory</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="active" <?php echo $filterStatus === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="resolved" <?php echo $filterStatus === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="expired" <?php echo $filterStatus === 'expired' ? 'selected' : ''; ?>>Expired</option>
                        <option value="cancelled" <?php echo $filterStatus === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Zone</label>
                    <select name="zone" class="form-select">
                        <option value="">All Zones</option>
                        <?php foreach ($zones as $zone): ?>
                        <option value="<?php echo $zone['id']; ?>" <?php echo $filterZone == $zone['id'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($zone['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Disaster Type</label>
                    <select name="type" class="form-select">
                        <option value="">All Types</option>
                        <?php foreach ($disasterTypes as $type): ?>
                        <option value="<?php echo $type['id']; ?>" <?php echo $filterType == $type['id'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($type['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-filter me-1"></i>Filter
                    </button>
                    <a href="alerts.php" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Alerts List -->
    <div class="card">
        <div class="card-body p-0">
            <?php if (empty($alerts)): ?>
            <div class="text-center py-5">
                <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                <h5>No alerts found</h5>
                <p class="text-muted">There are no alerts matching your criteria.</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Alert</th>
                            <th>Type</th>
                            <th>Zone</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Affected</th>
                            <th>Issued</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($alerts as $alert): ?>
                        <tr class="<?php echo $alert['severity'] === 'emergency' && $alert['status'] === 'active' ? 'table-danger' : ''; ?>">
                            <td>
                                <div>
                                    <code class="text-muted"><?php echo sanitize($alert['alert_code']); ?></code>
                                    <h6 class="mb-0 mt-1"><?php echo sanitize($alert['title']); ?></h6>
                                </div>
                            </td>
                            <td>
                                <?php if ($alert['disaster_type']): ?>
                                <span class="badge" style="background-color: <?php echo $alert['disaster_color']; ?>">
                                    <i class="fas <?php echo $alert['disaster_icon']; ?> me-1"></i>
                                    <?php echo sanitize($alert['disaster_type']); ?>
                                </span>
                                <?php else: ?>
                                <span class="text-muted">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo sanitize($alert['zone_name'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="badge <?php echo getSeverityBadge($alert['severity']); ?>">
                                    <?php echo ucfirst($alert['severity']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php echo getStatusBadge($alert['status']); ?>">
                                    <?php echo ucfirst($alert['status']); ?>
                                </span>
                            </td>
                            <td><?php echo formatNumber($alert['affected_population'] ?? 0); ?></td>
                            <td>
                                <small>
                                    <?php echo formatDate($alert['issued_at'], 'd M Y'); ?><br>
                                    <span class="text-muted"><?php echo formatDate($alert['issued_at'], 'h:i A'); ?></span>
                                </small>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#viewAlertModal<?php echo $alert['id']; ?>">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($alert['status'] === 'active'): ?>
                                    <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#resolveModal<?php echo $alert['id']; ?>">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal<?php echo $alert['id']; ?>">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        
                        <!-- View Alert Modal -->
                        <div class="modal fade" id="viewAlertModal<?php echo $alert['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header bg-<?php echo $alert['severity'] === 'emergency' ? 'danger' : ($alert['severity'] === 'warning' ? 'warning' : 'primary'); ?> text-white">
                                        <h5 class="modal-title">
                                            <i class="fas fa-exclamation-triangle me-2"></i>
                                            <?php echo sanitize($alert['title']); ?>
                                        </h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <strong>Alert Code:</strong> <?php echo sanitize($alert['alert_code']); ?>
                                            </div>
                                            <div class="col-md-6">
                                                <strong>Status:</strong> 
                                                <span class="badge <?php echo getStatusBadge($alert['status']); ?>"><?php echo ucfirst($alert['status']); ?></span>
                                            </div>
                                        </div>
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <strong>Severity:</strong> 
                                                <span class="badge <?php echo getSeverityBadge($alert['severity']); ?>"><?php echo ucfirst($alert['severity']); ?></span>
                                            </div>
                                            <div class="col-md-6">
                                                <strong>Source:</strong> <?php echo ucfirst(str_replace('_', ' ', $alert['source'])); ?>
                                            </div>
                                        </div>
                                        
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <strong>Zone:</strong> <?php echo sanitize($alert['zone_name'] ?? 'N/A'); ?>
                                            </div>
                                            <div class="col-md-6">
                                                <strong>Affected Population:</strong> <?php echo formatNumber($alert['affected_population'] ?? 0); ?>
                                            </div>
                                        </div>
                                        
                                        <hr>
                                        
                                        <h6>Description</h6>
                                        <p><?php echo nl2br(sanitize($alert['description'])); ?></p>
                                        
                                        <?php if ($alert['instructions']): ?>
                                        <h6>Instructions</h6>
                                        <div class="alert alert-info">
                                            <?php echo nl2br(sanitize($alert['instructions'])); ?>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <hr>
                                        
                                        <div class="row">
                                            <div class="col-md-4">
                                                <small class="text-muted">Issued By</small><br>
                                                <?php echo sanitize($alert['issued_by_name'] ?? 'System'); ?>
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted">Issued At</small><br>
                                                <?php echo formatDate($alert['issued_at']); ?>
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted">Expires At</small><br>
                                                <?php echo $alert['expires_at'] ? formatDate($alert['expires_at']) : 'N/A'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Resolve Modal -->
                        <div class="modal fade" id="resolveModal<?php echo $alert['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Resolve Alert</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Are you sure you want to mark this alert as resolved?</p>
                                        <p class="fw-bold"><?php echo sanitize($alert['title']); ?></p>
                                    </div>
                                    <div class="modal-footer">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="resolve">
                                            <input type="hidden" name="alert_id" value="<?php echo $alert['id']; ?>">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-success">Resolve Alert</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Cancel Modal -->
                        <div class="modal fade" id="cancelModal<?php echo $alert['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Cancel Alert</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <p>Are you sure you want to cancel this alert?</p>
                                        <p class="fw-bold text-danger"><?php echo sanitize($alert['title']); ?></p>
                                    </div>
                                    <div class="modal-footer">
                                        <form method="POST">
                                            <input type="hidden" name="action" value="cancel">
                                            <input type="hidden" name="alert_id" value="<?php echo $alert['id']; ?>">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            <button type="submit" class="btn btn-danger">Cancel Alert</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
