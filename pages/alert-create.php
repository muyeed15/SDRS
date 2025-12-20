<?php
/**
 * Create Alert Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$pageTitle = 'Create Alert';
$currentPage = 'alert-create';
$currentUser = getCurrentUser($pdo);

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $disasterTypeId = (int)($_POST['disaster_type_id'] ?? 0);
    $zoneId = (int)($_POST['zone_id'] ?? 0);
    $severity = sanitize($_POST['severity'] ?? '');
    $source = sanitize($_POST['source'] ?? 'manual');
    $affectedPopulation = (int)($_POST['affected_population'] ?? 0);
    $instructions = sanitize($_POST['instructions'] ?? '');
    $expiresHours = (int)($_POST['expires_hours'] ?? 72);
    
    if (empty($title) || empty($severity)) {
        $error = 'Please fill in all required fields.';
    } else {
        $alertCode = generateAlertCode();
        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$expiresHours} hours"));
        
        $stmt = $pdo->prepare("
            INSERT INTO alerts (alert_code, title, description, disaster_type_id, zone_id, severity, source, affected_population, instructions, issued_by, expires_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $alertCode,
            $title,
            $description,
            $disasterTypeId ?: null,
            $zoneId ?: null,
            $severity,
            $source,
            $affectedPopulation,
            $instructions,
            $_SESSION['user_id'],
            $expiresAt
        ]);
        
        $alertId = $pdo->lastInsertId();
        
        // Log activity
        logActivity($pdo, $_SESSION['user_id'], 'CREATE', 'alerts', "Created alert: $alertCode");
        
        // Simulate notification sending
        if (isset($_POST['send_sms'])) {
            $stmt = $pdo->prepare("INSERT INTO alert_notifications (alert_id, channel, recipients_count, status, sent_at) VALUES (?, 'sms', ?, 'sent', NOW())");
            $stmt->execute([$alertId, rand(1000, 10000)]);
        }
        if (isset($_POST['send_siren'])) {
            $stmt = $pdo->prepare("INSERT INTO alert_notifications (alert_id, channel, recipients_count, status, sent_at) VALUES (?, 'siren', ?, 'sent', NOW())");
            $stmt->execute([$alertId, rand(5, 20)]);
        }
        
        header('Location: alerts.php?success=created');
        exit();
    }
}

// Get zones and disaster types for dropdowns
$zones = $pdo->query("SELECT id, name, population FROM zones WHERE status = 'active' ORDER BY name")->fetchAll();
$disasterTypes = $pdo->query("SELECT * FROM disaster_types WHERE status = 'active' ORDER BY name")->fetchAll();

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Create New Alert</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="alerts.php">Alerts</a></li>
                    <li class="breadcrumb-item active">Create Alert</li>
                </ol>
            </nav>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="row">
            <!-- Main Form -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2 text-danger"></i>Alert Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Alert Title *</label>
                                <input type="text" class="form-control form-control-lg" name="title" required 
                                    placeholder="e.g., Flash Flood Warning - Sylhet Region">
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Disaster Type</label>
                                <select class="form-select" name="disaster_type_id" id="disasterType">
                                    <option value="">Select Type</option>
                                    <?php foreach ($disasterTypes as $type): ?>
                                    <option value="<?php echo $type['id']; ?>" data-icon="<?php echo $type['icon']; ?>" data-color="<?php echo $type['color']; ?>">
                                        <?php echo sanitize($type['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Affected Zone</label>
                                <select class="form-select" name="zone_id" id="zoneSelect">
                                    <option value="">Select Zone</option>
                                    <?php foreach ($zones as $zone): ?>
                                    <option value="<?php echo $zone['id']; ?>" data-population="<?php echo $zone['population']; ?>">
                                        <?php echo sanitize($zone['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="4" 
                                    placeholder="Provide detailed information about the alert..."></textarea>
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label">Instructions for Public</label>
                                <textarea class="form-control" name="instructions" rows="3" 
                                    placeholder="What actions should the public take?"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Severity -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-exclamation me-2"></i>Severity Level *</h6>
                    </div>
                    <div class="card-body">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="severity" value="advisory" id="sevAdvisory">
                            <label class="form-check-label" for="sevAdvisory">
                                <span class="badge bg-info">Advisory</span>
                                <small class="d-block text-muted">Be aware of developing situation</small>
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="severity" value="watch" id="sevWatch">
                            <label class="form-check-label" for="sevWatch">
                                <span class="badge bg-warning text-dark">Watch</span>
                                <small class="d-block text-muted">Conditions favorable for hazard</small>
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="severity" value="warning" id="sevWarning" checked>
                            <label class="form-check-label" for="sevWarning">
                                <span class="badge bg-orange">Warning</span>
                                <small class="d-block text-muted">Hazard is imminent or occurring</small>
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="severity" value="emergency" id="sevEmergency">
                            <label class="form-check-label" for="sevEmergency">
                                <span class="badge bg-danger">Emergency</span>
                                <small class="d-block text-muted">Immediate action required</small>
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Additional Info -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Additional Information</h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Alert Source</label>
                            <select class="form-select" name="source">
                                <option value="manual">Manual Entry</option>
                                <option value="sensor">Sensor Triggered</option>
                                <option value="external">External Source</option>
                                <option value="ai_prediction">AI Prediction</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Affected Population (Est.)</label>
                            <input type="number" class="form-control" name="affected_population" id="affectedPop" value="0">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Expires In (Hours)</label>
                            <select class="form-select" name="expires_hours">
                                <option value="24">24 hours</option>
                                <option value="48">48 hours</option>
                                <option value="72" selected>72 hours</option>
                                <option value="168">1 week</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <!-- Notification Channels -->
                <div class="card mb-3">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-bell me-2"></i>Notification Channels</h6>
                    </div>
                    <div class="card-body">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="send_sms" id="sendSms" checked>
                            <label class="form-check-label" for="sendSms">
                                <i class="fas fa-sms me-1"></i>SMS Broadcast
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="send_siren" id="sendSiren">
                            <label class="form-check-label" for="sendSiren">
                                <i class="fas fa-volume-up me-1"></i>Activate Sirens
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="send_push" id="sendPush" checked>
                            <label class="form-check-label" for="sendPush">
                                <i class="fas fa-mobile-alt me-1"></i>Push Notification
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="send_email" id="sendEmail">
                            <label class="form-check-label" for="sendEmail">
                                <i class="fas fa-envelope me-1"></i>Email Alert
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Actions -->
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-danger btn-lg">
                        <i class="fas fa-broadcast-tower me-2"></i>Issue Alert
                    </button>
                    <a href="alerts.php" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </div>
        </div>
    </form>
</div>

<?php
$extraJS = <<<JAVASCRIPT
<script>
document.getElementById('zoneSelect').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    const population = selectedOption.dataset.population || 0;
    document.getElementById('affectedPop').value = population;
});
</script>
JAVASCRIPT;

include '../includes/footer.php';
?>
