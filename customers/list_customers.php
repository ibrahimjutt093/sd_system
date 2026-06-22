<?php
/**
 * customers/list_customers.php – List, search, and manage customers
 */
require_once __DIR__ . '/../config/db.php';

// ── Handle delete ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    // Check for linked orders before deleting
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM sales_orders WHERE customer_id = ?");
    $checkStmt->execute([$_POST['delete_id']]);
    if ($checkStmt->fetchColumn() > 0) {
        $errorMsg = "Cannot delete: customer has associated sales orders.";
    } else {
        $pdo->prepare("DELETE FROM customers WHERE customer_id = ?")->execute([$_POST['delete_id']]);
        $successMsg = "Customer deleted successfully.";
    }
}

// ── Search/filter ──────────────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "SELECT * FROM customers WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (company_name LIKE ? OR customer_code LIKE ? OR email LIKE ?)";
    $params = array_merge($params, ["%$search%","%$search%","%$search%"]);
}
if ($status) {
    $sql .= " AND status = ?";
    $params[] = $status;
}
$sql .= " ORDER BY company_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$rootPath  = '../';
$pageTitle = 'Customer Management';
require_once __DIR__ . '/../includes/layout.php';
?>

<?php if (!empty($successMsg)): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($successMsg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($errorMsg)): ?>
<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-x-circle me-2"></i><?= htmlspecialchars($errorMsg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<!-- Page header -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-people-fill text-primary me-2"></i>Customers</h5>
    <a href="add_customer.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Customer</a>
</div>

<!-- Search bar -->
<div class="table-card mb-0">
    <div class="card-header">
        <form class="row g-2" method="GET">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Search by name, code, email…" value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="Active"   <?= $status==='Active'   ?'selected':'' ?>>Active</option>
                    <option value="Inactive" <?= $status==='Inactive' ?'selected':'' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-sm btn-primary flex-fill"><i class="bi bi-search me-1"></i>Search</button>
                <a href="list_customers.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Code</th>
                    <th>Company</th>
                    <th>Contact</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>City</th>
                    <th>Credit Limit</th>
                    <th>Status</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($customers)): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">No customers found.</td></tr>
            <?php else: ?>
            <?php foreach ($customers as $i => $c): ?>
                <tr>
                    <td class="text-muted small"><?= $i+1 ?></td>
                    <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($c['customer_code']) ?></span></td>
                    <td class="fw-semibold"><?= htmlspecialchars($c['company_name']) ?></td>
                    <td><?= htmlspecialchars($c['contact_person']) ?></td>
                    <td><?= htmlspecialchars($c['email']) ?></td>
                    <td><?= htmlspecialchars($c['phone']) ?></td>
                    <td><?= htmlspecialchars($c['city']) ?></td>
                    <td>$<?= number_format($c['credit_limit'],2) ?></td>
                    <td>
                        <span class="badge <?= $c['status']==='Active' ? 'bg-success' : 'bg-secondary' ?> badge-status">
                            <?= $c['status'] ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <a href="view_customer.php?id=<?= $c['customer_id'] ?>"
                           class="btn btn-sm btn-outline-info" title="View"><i class="bi bi-eye"></i></a>
                        <a href="edit_customer.php?id=<?= $c['customer_id'] ?>"
                           class="btn btn-sm btn-outline-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                        <button class="btn btn-sm btn-outline-danger" title="Delete"
                                onclick="confirmDelete(<?= $c['customer_id'] ?>, '<?= htmlspecialchars($c['company_name'],ENT_QUOTES) ?>')">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer text-muted small">
        Showing <?= count($customers) ?> record(s)
    </div>
</div>

<!-- Delete confirmation modal -->
<form method="POST" id="deleteForm">
    <input type="hidden" name="delete_id" id="deleteId">
</form>
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Confirm Delete</h6></div>
            <div class="modal-body small">Delete customer: <strong id="deleteName"></strong>?</div>
            <div class="modal-footer">
                <button class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-sm btn-danger" onclick="document.getElementById('deleteForm').submit()">Delete</button>
            </div>
        </div>
    </div>
</div>
<script>
function confirmDelete(id, name) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteName').textContent = name;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
