<?php
/**
 * Emergency Contacts Page
 * Smart Disaster Response and Alert Management System
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$pageTitle = 'Emergency Contacts';
$currentPage = 'contacts';
$currentUser = getCurrentUser($pdo);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'add') {
        $stmt = $pdo->prepare("INSERT INTO emergency_contacts (name, organization, designation, phone, email, zone_id, contact_type, priority) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            sanitize($_POST['name']),
            sanitize($_POST['organization']),
            sanitize($_POST['designation']),
            sanitize($_POST['phone']),
            sanitize($_POST['email']),
            (int)$_POST['zone_id'] ?: null,
            sanitize($_POST['contact_type']),
            (int)$_POST['priority']
        ]);
        logActivity($pdo, $_SESSION['user_id'], 'CREATE', 'contacts', 'Added emergency contact: ' . sanitize($_POST['name']));
        header('Location: contacts.php?success=1');
        exit();
    } elseif ($_POST['action'] === 'delete') {
        $stmt = $pdo->prepare("UPDATE emergency_contacts SET status = 'inactive' WHERE id = ?");
        $stmt->execute([(int)$_POST['contact_id']]);
        header('Location: contacts.php?deleted=1');
        exit();
    }
}

// Get filter and search term
$filterType = $_GET['type'] ?? '';
$searchTerm = $_GET['search'] ?? '';

// Pagination
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$results_per_page = 10;
$offset = ($page - 1) * $results_per_page;

$baseQuery = "FROM emergency_contacts ec LEFT JOIN zones z ON ec.zone_id = z.id WHERE ec.status = 'active'";
$params = [];

if ($filterType) {
    $baseQuery .= " AND ec.contact_type = ?";
    $params[] = $filterType;
}
if ($searchTerm) {
    $baseQuery .= " AND (ec.name LIKE ? OR ec.phone LIKE ? OR ec.email LIKE ?)";
    $searchParam = "%{$searchTerm}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

// Get total number of records
$totalResult = $pdo->prepare("SELECT COUNT(*) " . $baseQuery);
$totalResult->execute($params);
$total_records = $totalResult->fetchColumn();
$total_pages = ceil($total_records / $results_per_page);

// Get records for current page
$query = "SELECT ec.*, z.name as zone_name " . $baseQuery . " ORDER BY ec.priority ASC, ec.name ASC LIMIT ?, ?";
$stmt = $pdo->prepare($query);
// Bind parameters dynamically
for ($i = 0; $i < count($params); $i++) {
    $stmt->bindValue($i + 1, $params[$i]);
}
$stmt->bindValue(count($params) + 1, $offset, PDO::PARAM_INT);
$stmt->bindValue(count($params) + 2, $results_per_page, PDO::PARAM_INT);
$stmt->execute();
$contacts = $stmt->fetchAll();

$zones = $pdo->query("SELECT id, name FROM zones WHERE status = 'active' ORDER BY name")->fetchAll();

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1">Emergency Contacts</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                    <li class="breadcrumb-item active">Contacts</li>
                </ol>
            </nav>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addContactModal">
            <i class="fas fa-plus me-2"></i>Add Contact
        </button>
    </div>

    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i>Contact added successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body py-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span>Filter:</span>
                <a href="contacts.php" class="btn btn-sm <?php echo !$filterType ? 'btn-primary' : 'btn-outline-primary'; ?>">All</a>
                <a href="contacts.php?type=first_responder" class="btn btn-sm <?php echo $filterType === 'first_responder' ? 'btn-danger' : 'btn-outline-danger'; ?>">First Responders</a>
                <a href="contacts.php?type=medical" class="btn btn-sm <?php echo $filterType === 'medical' ? 'btn-success' : 'btn-outline-success'; ?>">Medical</a>
                <a href="contacts.php?type=government" class="btn btn-sm <?php echo $filterType === 'government' ? 'btn-info' : 'btn-outline-info'; ?>">Government</a>
                <a href="contacts.php?type=volunteer" class="btn btn-sm <?php echo $filterType === 'volunteer' ? 'btn-warning' : 'btn-outline-warning'; ?>">Volunteers</a>
            </div>
        </div>
    </div>

    <!-- Contacts Table -->
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Priority</th>
                            <th>Name</th>
                            <th>Organization</th>
                            <th>Type</th>
                            <th>Zone</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contacts as $contact): ?>
                        <tr>
                            <td>
                                <span class="badge bg-<?php echo $contact['priority'] <= 2 ? 'danger' : ($contact['priority'] <= 4 ? 'warning' : 'secondary'); ?>">
                                    P<?php echo $contact['priority']; ?>
                                </span>
                            </td>
                            <td>
                                <strong><?php echo sanitize($contact['name']); ?></strong>
                                <?php if ($contact['designation']): ?>
                                <br><small class="text-muted"><?php echo sanitize($contact['designation']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo sanitize($contact['organization']); ?></td>
                            <td>
                                <?php
                                $typeColors = ['first_responder' => 'danger', 'medical' => 'success', 'government' => 'info', 'volunteer' => 'warning', 'other' => 'secondary'];
                                ?>
                                <span class="badge bg-<?php echo $typeColors[$contact['contact_type']] ?? 'secondary'; ?>">
                                    <?php echo ucwords(str_replace('_', ' ', $contact['contact_type'])); ?>
                                </span>
                            </td>
                            <td><?php echo sanitize($contact['zone_name'] ?? 'All Zones'); ?></td>
                            <td>
                                <a href="tel:<?php echo $contact['phone']; ?>" class="text-decoration-none">
                                    <i class="fas fa-phone me-1"></i><?php echo sanitize($contact['phone']); ?>
                                </a>
                            </td>
                            <td>
                                <?php if ($contact['email']): ?>
                                <a href="mailto:<?php echo $contact['email']; ?>"><?php echo sanitize($contact['email']); ?></a>
                                <?php else: ?>
                                <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this contact?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Contact Modal -->
<div class="modal fade" id="addContactModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add Emergency Contact</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Full Name *</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Organization</label>
                            <input type="text" class="form-control" name="organization">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Designation</label>
                            <input type="text" class="form-control" name="designation">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone *</label>
                            <input type="text" class="form-control" name="phone" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contact Type *</label>
                            <select class="form-select" name="contact_type" required>
                                <option value="first_responder">First Responder</option>
                                <option value="medical">Medical</option>
                                <option value="government">Government</option>
                                <option value="volunteer">Volunteer</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Priority (1-10)</label>
                            <input type="number" class="form-control" name="priority" min="1" max="10" value="5">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Assigned Zone</label>
                            <select class="form-select" name="zone_id">
                                <option value="">All Zones</option>
                                <?php foreach ($zones as $zone): ?>
                                <option value="<?php echo $zone['id']; ?>"><?php echo sanitize($zone['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Contact</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
