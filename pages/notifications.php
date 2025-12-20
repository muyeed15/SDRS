<?php
/**
 * Notifications Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$pageTitle = 'Notifications';
$currentPage = 'notifications';
$currentUser = getCurrentUser($pdo);

// Get all notifications with alert info
$notifications = $pdo->query("
    SELECT an.*, a.alert_code, a.title as alert_title, a.severity
    FROM alert_notifications an
    JOIN alerts a ON an.alert_id = a.id
    ORDER BY an.created_at DESC
    LIMIT 100
")->fetchAll();

// Get statistics
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM alert_notifications")->fetchColumn(),
    'sent' => $pdo->query("SELECT COUNT(*) FROM alert_notifications WHERE status = 'sent'")->fetchColumn(),
    'pending' => $pdo->query("SELECT COUNT(*) FROM alert_notifications WHERE status = 'pending'")->fetchColumn(),
    'failed' => $pdo->query("SELECT COUNT(*) FROM alert_notifications WHERE status = 'failed'")->fetchColumn(),
];

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Notification History</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active">Notifications</li>
                </ol>
            </nav>
        </div>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="card bg-primary text-white">
                <div class="card-body py-3">
                    <h3 class="mb-0"><?php echo number_format($stats['total']); ?></h3>
                    <small>Total Notifications</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card bg-success text-white">
                <div class="card-body py-3">
                    <h3 class="mb-0"><?php echo number_format($stats['sent']); ?></h3>
                    <small>Sent</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card bg-warning text-dark">
                <div class="card-body py-3">
                    <h3 class="mb-0"><?php echo number_format($stats['pending']); ?></h3>
                    <small>Pending</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="card bg-danger text-white">
                <div class="card-body py-3">
                    <h3 class="mb-0"><?php echo number_format($stats['failed']); ?></h3>
                    <small>Failed</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-bell me-2"></i>Notification Log</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Alert</th>
                            <th>Severity</th>
                            <th>Channel</th>
                            <th>Recipients</th>
                            <th>Status</th>
                            <th>Sent At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notifications as $notif): ?>
                        <tr>
                            <td>
                                <code><?php echo sanitize($notif['alert_code']); ?></code>
                                <br><small><?php echo sanitize($notif['alert_title']); ?></small>
                            </td>
                            <td>
                                <span class="badge <?php echo getSeverityBadge($notif['severity']); ?>">
                                    <?php echo ucfirst($notif['severity']); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $channelIcons = [
                                    'sms' => 'fa-sms', 'email' => 'fa-envelope', 
                                    'push' => 'fa-mobile-alt', 'siren' => 'fa-volume-up',
                                    'broadcast' => 'fa-broadcast-tower'
                                ];
                                ?>
                                <i class="fas <?php echo $channelIcons[$notif['channel']] ?? 'fa-bell'; ?> me-1"></i>
                                <?php echo ucfirst($notif['channel']); ?>
                            </td>
                            <td><?php echo number_format($notif['recipients_count']); ?></td>
                            <td>
                                <?php
                                $statusColors = ['sent' => 'success', 'pending' => 'warning', 'failed' => 'danger', 'partial' => 'info'];
                                ?>
                                <span class="badge bg-<?php echo $statusColors[$notif['status']] ?? 'secondary'; ?>">
                                    <?php echo ucfirst($notif['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $notif['sent_at'] ? formatDate($notif['sent_at']) : '-'; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
