<?php
/**
 * User Profile Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$pageTitle = 'Profile';
$currentPage = 'profile';
$currentUser = getCurrentUser($pdo);

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->execute([
            sanitize($_POST['full_name']),
            sanitize($_POST['email']),
            sanitize($_POST['phone']),
            $_SESSION['user_id']
        ]);
        logActivity($pdo, $_SESSION['user_id'], 'UPDATE', 'profile', 'Updated profile information');
        $success = 'Profile updated successfully!';
        $currentUser = getCurrentUser($pdo);
    } elseif (isset($_POST['change_password'])) {
        if (!password_verify($_POST['current_password'], $currentUser['password'])) {
            $error = 'Current password is incorrect.';
        } elseif ($_POST['new_password'] !== $_POST['confirm_password']) {
            $error = 'New passwords do not match.';
        } elseif (strlen($_POST['new_password']) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            $newPassword = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$newPassword, $_SESSION['user_id']]);
            logActivity($pdo, $_SESSION['user_id'], 'UPDATE', 'profile', 'Changed password');
            $success = 'Password changed successfully!';
        }
    }
}

// Get user activity
$activities = $pdo->prepare("SELECT * FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$activities->execute([$_SESSION['user_id']]);
$recentActivity = $activities->fetchAll();

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="mb-4">
        <h4 class="mb-1">My Profile</h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                <li class="breadcrumb-item active">Profile</li>
            </ol>
        </nav>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row">
        <!-- Profile Info -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-body text-center">
                    <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 100px; height: 100px; font-size: 2.5rem;">
                        <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
                    </div>
                    <h4><?php echo sanitize($currentUser['full_name']); ?></h4>
                    <p class="text-muted">@<?php echo sanitize($currentUser['username']); ?></p>
                    <span class="badge bg-<?php echo $currentUser['role'] === 'super_admin' ? 'danger' : ($currentUser['role'] === 'admin' ? 'primary' : 'info'); ?> mb-3">
                        <?php echo ucwords(str_replace('_', ' ', $currentUser['role'])); ?>
                    </span>
                    <hr>
                    <div class="text-start">
                        <p class="mb-2"><i class="fas fa-envelope me-2 text-muted"></i><?php echo sanitize($currentUser['email']); ?></p>
                        <p class="mb-2"><i class="fas fa-phone me-2 text-muted"></i><?php echo sanitize($currentUser['phone'] ?? 'Not set'); ?></p>
                        <p class="mb-0"><i class="fas fa-clock me-2 text-muted"></i>Last login: <?php echo $currentUser['last_login'] ? formatDate($currentUser['last_login']) : 'Never'; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Profile -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-user-edit me-2"></i>Edit Profile</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="update_profile" value="1">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="full_name" value="<?php echo sanitize($currentUser['full_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" value="<?php echo sanitize($currentUser['username']); ?>" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" value="<?php echo sanitize($currentUser['email']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" class="form-control" name="phone" value="<?php echo sanitize($currentUser['phone']); ?>">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Update Profile</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-lock me-2"></i>Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="change_password" value="1">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Current Password</label>
                                <input type="password" class="form-control" name="current_password" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">New Password</label>
                                <input type="password" class="form-control" name="new_password" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" class="form-control" name="confirm_password" required>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-warning"><i class="fas fa-key me-2"></i>Change Password</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Activity</h5>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentActivity as $activity): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <span class="badge bg-secondary me-2"><?php echo sanitize($activity['action']); ?></span>
                                    <?php echo sanitize($activity['description']); ?>
                                </div>
                                <small class="text-muted"><?php echo timeAgo($activity['created_at']); ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
