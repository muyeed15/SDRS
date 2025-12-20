<?php
/**
 * Activity Log Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$pageTitle = 'Activity Log';
$currentPage = 'activity';
$currentUser = getCurrentUser($pdo);

// Pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

// Filter
$filterModule = $_GET['module'] ?? '';
$filterUser = $_GET['user'] ?? '';
$searchTerm = $_GET['search'] ?? '';

$whereClause = "WHERE 1=1";
$params = [];

if ($filterModule) {
    $whereClause .= " AND al.module = ?";
    $params[] = $filterModule;
}
if ($filterUser) {
    $whereClause .= " AND al.user_id = ?";
    $params[] = (int)$filterUser;
}
if ($searchTerm) {
    $whereClause .= " AND al.description LIKE ?";
    $params[] = "%{$searchTerm}%";
}

// Get total count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs al $whereClause");
$countStmt->execute($params);
$totalLogs = $countStmt->fetchColumn();
$totalPages = ceil($totalLogs / $perPage);

// Get logs
$query = "SELECT al.*, u.full_name, u.username 
    FROM activity_logs al 
    LEFT JOIN users u ON al.user_id = u.id 
    $whereClause 
    ORDER BY al.created_at DESC 
    LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Get users for filter
$users = $pdo->query("SELECT id, full_name FROM users ORDER BY full_name")->fetchAll();

// Get modules
$modules = $pdo->query("SELECT DISTINCT module FROM activity_logs WHERE module IS NOT NULL ORDER BY module")->fetchAll(PDO::FETCH_COLUMN);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Activity Log</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active">Activity</li>
                </ol>
            </nav>
        </div>
        <span class="text-muted">Total: <?php echo number_format($totalLogs); ?> activities</span>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Search in description..." value="<?php echo htmlspecialchars($searchTerm); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Module</label>
                    <select name="module" class="form-select">
                        <option value="">All Modules</option>
                        <?php foreach ($modules as $mod): ?>
                        <option value="<?php echo $mod; ?>" <?php echo $filterModule === $mod ? 'selected' : ''; ?>>
                            <?php echo ucfirst($mod); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">User</label>
                    <select name="user" class="form-select">
                        <option value="">All Users</option>
                        <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>" <?php echo $filterUser == $user['id'] ? 'selected' : ''; ?>>
                            <?php echo sanitize($user['full_name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2"><i class="fas fa-filter me-1"></i>Filter</button>
                    <a href="activity.php" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Activity List -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Module</th>
                            <th>Description</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td>
                                <small>
                                    <?php echo formatDate($log['created_at'], 'd M Y'); ?><br>
                                    <span class="text-muted"><?php echo formatDate($log['created_at'], 'h:i:s A'); ?></span>
                                </small>
                            </td>
                            <td>
                                <?php if ($log['full_name']): ?>
                                <strong><?php echo sanitize($log['full_name']); ?></strong>
                                <br><small class="text-muted">@<?php echo sanitize($log['username']); ?></small>
                                <?php else: ?>
                                <span class="text-muted">System</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $actionColors = [
                                    'LOGIN' => 'success', 'LOGOUT' => 'secondary', 
                                    'CREATE' => 'primary', 'UPDATE' => 'info', 
                                    'DELETE' => 'danger', 'RESOLVE' => 'success',
                                    'CANCEL' => 'warning'
                                ];
                                ?>
                                <span class="badge bg-<?php echo $actionColors[$log['action']] ?? 'secondary'; ?>">
                                    <?php echo sanitize($log['action']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark">
                                    <?php echo ucfirst(sanitize($log['module'] ?? 'system')); ?>
                                </span>
                            </td>
                            <td><?php echo sanitize($log['description']); ?></td>
                            <td><code><?php echo sanitize($log['ip_address']); ?></code></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="card-footer">
            <nav>
                <ul class="pagination justify-content-center mb-0">
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page - 1; ?>&module=<?php echo $filterModule; ?>&user=<?php echo $filterUser; ?>">Previous</a>
                    </li>
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $i; ?>&module=<?php echo $filterModule; ?>&user=<?php echo $filterUser; ?>"><?php echo $i; ?></a>
                    </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo $page + 1; ?>&module=<?php echo $filterModule; ?>&user=<?php echo $filterUser; ?>">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
