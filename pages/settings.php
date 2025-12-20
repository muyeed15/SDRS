<?php
/**
 * Settings Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$pageTitle = 'Settings';
$currentPage = 'settings';
$currentUser = getCurrentUser($pdo);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle checkboxes that might not be in POST
    $_POST['settings']['sms_gateway_enabled'] = $_POST['settings']['sms_gateway_enabled'] ?? 'false';
    $_POST['settings']['maintenance_mode'] = $_POST['settings']['maintenance_mode'] ?? 'false';

    foreach ($_POST['settings'] as $key => $value) {
        $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
        $stmt->execute([$value, $key]);
    }
    logActivity($pdo, $_SESSION['user_id'], 'UPDATE', 'settings', 'Updated system settings');
    header('Location: settings.php?success=1');
    exit();
}

// Get all settings
$settings = $pdo->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">System Settings</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active">Settings</li>
                </ol>
            </nav>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i>Settings saved successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <form method="POST">
        <div class="row">
            <!-- General Settings -->
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-cog me-2"></i>General Settings</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">System Name</label>
                            <input type="text" class="form-control" name="settings[site_name]" 
                                value="<?php echo sanitize($settings['site_name'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">System Tagline</label>
                            <input type="text" class="form-control" name="settings[site_tagline]" 
                                value="<?php echo sanitize($settings['site_tagline'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Emergency Contact Number</label>
                            <input type="text" class="form-control" name="settings[emergency_contact_number]" 
                                value="<?php echo sanitize($settings['emergency_contact_number'] ?? ''); ?>">
                        </div>
                    </div>
                </div>

                <!-- Alert Settings -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-bell me-2"></i>Alert Settings</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Alert Auto-Expire (hours)</label>
                            <input type="number" class="form-control" name="settings[alert_auto_expire_hours]" 
                                value="<?php echo sanitize($settings['alert_auto_expire_hours'] ?? '72'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">SMS Gateway</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="settings[sms_gateway_enabled]" 
                                    value="true" <?php echo ($settings['sms_gateway_enabled'] ?? '') === 'true' ? 'checked' : ''; ?>>
                                <label class="form-check-label">Enable SMS Notifications</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Map Settings -->
            <div class="col-lg-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-map me-2"></i>Map Settings</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Default Latitude</label>
                            <input type="text" class="form-control" name="settings[map_default_lat]" 
                                value="<?php echo sanitize($settings['map_default_lat'] ?? '23.8103'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Default Longitude</label>
                            <input type="text" class="form-control" name="settings[map_default_lng]" 
                                value="<?php echo sanitize($settings['map_default_lng'] ?? '90.4125'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Default Zoom Level</label>
                            <input type="number" class="form-control" name="settings[map_default_zoom]" 
                                value="<?php echo sanitize($settings['map_default_zoom'] ?? '7'); ?>" min="1" max="18">
                        </div>
                    </div>
                </div>

                <!-- Sensor Settings -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-microchip me-2"></i>Sensor Settings</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Reading Interval (seconds)</label>
                            <input type="number" class="form-control" name="settings[sensor_reading_interval]" 
                                value="<?php echo sanitize($settings['sensor_reading_interval'] ?? '300'); ?>">
                            <small class="text-muted">How often sensors send data</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Maintenance Mode</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="settings[maintenance_mode]" 
                                    value="true" <?php echo ($settings['maintenance_mode'] ?? '') === 'true' ? 'checked' : ''; ?>>
                                <label class="form-check-label">Enable Maintenance Mode</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Save Settings
                </button>
                <button type="reset" class="btn btn-outline-secondary">Reset</button>
            </div>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
