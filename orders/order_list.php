<?php
/**
 * orders/order_list.php – Sales order listing
 */
require_once __DIR__ . '/../config/db.php';

// Status update via POST (quick action)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $pdo->prepare("UPDATE sales_orders SET status=? WHERE order_id=?")
        ->execute([$_POST['new_status'], $_POST['order_id']]);
    $successMsg = "Order status updated.";
}

// Delete order (only Draft status)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $chk = $pdo->prepare("SELECT status FROM sales_orders WHERE order_id=?");
    $chk->execute([$_POST['delete_id']]);
    $row = $chk->fetch();
    if ($row && $row['status'] === 'Draft') {
        $pdo->prepare("DELETE FROM sales_orders WHERE order_id=?")->execute([$_POST['delete_id']]);
        $successMsg = "Order deleted.";
    } else {
        $errorMsg = "Only Draft orders can be deleted.";
    }
}

$search = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');

$sql = "SELECT so.*, c.company_name FROM sales_orders so
        JOIN customers c ON c.customer_id = so.customer_id WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (so.order_number LIKE ? OR c.company_name LIKE ?)";
    $params = ["%$search%","%$search%"];
}
if ($status) {
    $sql .= " AND so.status = ?";
    $params[] = $status;
}
$sql .= " ORDER BY so.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statusList = ['Draft','Confirmed','Processing','Shipped','Delivered','Cancelled'];
$statusColors = ['Draft'=>'secondary','Confirmed'=>'info','Processing'=>'primary','Shipped'=>'warning','Delivered'=>'success','Cancelled'=>'danger'];

$rootPath  = '../';
$pageTitle = 'Sales Orders';
require_once __DIR__ . '/../includes/layout.php';
?>

<?php if (!empty($successMsg)): ?>
<div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($successMsg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($errorMsg)): ?>
<div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($errorMsg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-cart-check-fill text-primary me-2"></i>Sales Orders</h5>
    <a href="create_order.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New Order</a>
</div>

<div class="table-card">
    <div class="card-header">
        <form class="row g-2" method="GET">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Search order # or customer…" value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <?php foreach ($statusList as $s): ?>
                    <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-sm btn-primary flex-fill"><i class="bi bi-search me-1"></i>Search</button>
                <a href="order_list.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Order #</th><th>Customer</th><th>Order Date</th><th>Delivery Date</th>
                    <th>Subtotal</th><th>Tax</th><th>Total</th><th>Status</th><th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($orders)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No orders found.</td></tr>
            <?php else: ?>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($o['order_number']) ?></td>
                    <td><?= htmlspecialchars($o['company_name']) ?></td>
                    <td><?= $o['order_date'] ?></td>
                    <td><?= $o['delivery_date'] ?? '-' ?></td>
                    <td>$<?= number_format($o['subtotal'],2) ?></td>
                    <td>$<?= number_format($o['tax_amount'],2) ?></td>
                    <td class="fw-bold">$<?= number_format($o['total_amount'],2) ?></td>
                    <td>
                        <span class="badge bg-<?= $statusColors[$o['status']] ?? 'secondary' ?> badge-status">
                            <?= $o['status'] ?>
                        </span>
                    </td>
                    <td class="text-center">
                        <a href="view_order.php?id=<?= $o['order_id'] ?>"
                           class="btn btn-sm btn-outline-info" title="View"><i class="bi bi-eye"></i></a>
                        <?php if ($o['status']==='Draft'): ?>
                        <a href="create_order.php?edit=<?= $o['order_id'] ?>"
                           class="btn btn-sm btn-outline-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                        <button class="btn btn-sm btn-outline-danger" title="Delete"
                                onclick="confirmDelete(<?= $o['order_id'] ?>, '<?= htmlspecialchars($o['order_number'],ENT_QUOTES) ?>')">
                            <i class="bi bi-trash"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer text-muted small">Showing <?= count($orders) ?> record(s)</div>
</div>

<form method="POST" id="deleteForm">
    <input type="hidden" name="delete_id" id="deleteId">
</form>
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title text-danger">Confirm Delete</h6></div>
            <div class="modal-body small">Delete order: <strong id="deleteName"></strong>?</div>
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
