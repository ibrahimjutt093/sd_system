<?php
/**
 * delivery/delivery.php – Delivery / Shipping management
 */
require_once __DIR__ . '/../config/db.php';

$action = $_GET['action'] ?? 'list';
$editId = (int)($_GET['id'] ?? 0);

// ── Create delivery ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_delivery'])) {
    $orderId     = (int)$_POST['order_id'];
    $delivDate   = trim($_POST['delivery_date']);
    $carrier     = trim($_POST['carrier']);
    $trackNum    = trim($_POST['tracking_number']);
    $shipAddr    = trim($_POST['shipping_address']);
    $status      = $_POST['status'];
    $notes       = trim($_POST['notes']);
    $delivId     = (int)($_POST['delivery_id'] ?? 0);

    if ($delivId) {
        $pdo->prepare("UPDATE deliveries SET delivery_date=?,carrier=?,tracking_number=?,
            shipping_address=?,status=?,notes=? WHERE delivery_id=?")
            ->execute([$delivDate,$carrier,$trackNum,$shipAddr,$status,$notes,$delivId]);
        // Sync order status if delivered
        if ($status === 'Delivered') {
            $pdo->prepare("UPDATE sales_orders SET status='Delivered' WHERE order_id=?")
                ->execute([$orderId]);
        }
        $successMsg = "Delivery updated.";
    } else {
        // Check if delivery already exists for this order
        $chk = $pdo->prepare("SELECT COUNT(*) FROM deliveries WHERE order_id=?");
        $chk->execute([$orderId]);
        if ($chk->fetchColumn()) {
            $errorMsg = "A delivery record already exists for this order.";
        } else {
            $delNum = 'DEL-' . date('Y') . '-' . str_pad(
                $pdo->query("SELECT COUNT(*)+1 FROM deliveries")->fetchColumn(), 4, '0', STR_PAD_LEFT
            );
            $pdo->prepare("INSERT INTO deliveries
                (delivery_number,order_id,delivery_date,carrier,tracking_number,shipping_address,status,notes)
                VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$delNum,$orderId,$delivDate ?: null,$carrier,$trackNum,$shipAddr,$status,$notes]);
            // Update order status to Shipped
            $pdo->prepare("UPDATE sales_orders SET status='Shipped' WHERE order_id=?")
                ->execute([$orderId]);
            $successMsg = "Delivery record created.";
        }
    }
    $action = 'list';
}

// Load for edit
$editData = null;
if ($action === 'edit' && $editId) {
    $stmt = $pdo->prepare("SELECT d.*, so.order_number, c.company_name
        FROM deliveries d
        JOIN sales_orders so ON so.order_id = d.order_id
        JOIN customers c ON c.customer_id = so.customer_id
        WHERE d.delivery_id = ?");
    $stmt->execute([$editId]);
    $editData = $stmt->fetch();
}

// Orders eligible for delivery (Confirmed/Processing, not yet shipped)
$eligibleOrders = $pdo->query(
    "SELECT so.order_id, so.order_number, so.shipping_address, c.company_name
     FROM sales_orders so JOIN customers c ON c.customer_id = so.customer_id
     WHERE so.status IN ('Confirmed','Processing')
       AND so.order_id NOT IN (SELECT order_id FROM deliveries)
     ORDER BY so.order_date"
)->fetchAll();

// Delivery list
$deliveries = $pdo->query(
    "SELECT d.*, so.order_number, c.company_name
     FROM deliveries d
     JOIN sales_orders so ON so.order_id = d.order_id
     JOIN customers c ON c.customer_id = so.customer_id
     ORDER BY d.created_at DESC"
)->fetchAll();

$statusList   = ['Pending','Packed','Shipped','In Transit','Delivered','Failed'];
$statusColors = ['Pending'=>'secondary','Packed'=>'info','Shipped'=>'primary','In Transit'=>'warning','Delivered'=>'success','Failed'=>'danger'];

$rootPath  = '../';
$pageTitle = 'Delivery / Shipping';
require_once __DIR__ . '/../includes/layout.php';
?>

<?php if (!empty($successMsg)): ?>
<div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($successMsg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($errorMsg)): ?>
<div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($errorMsg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-truck text-primary me-2"></i>Delivery / Shipping</h5>
    <?php if ($action !== 'create' && $action !== 'edit'): ?>
    <a href="?action=create" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New Delivery</a>
    <?php endif; ?>
</div>

<!-- Create / Edit Form -->
<?php if ($action === 'create' || $action === 'edit'): ?>
<div class="form-card mb-3">
    <h6 class="fw-bold border-bottom pb-2 mb-3"><?= $editData ? 'Edit Delivery' : 'Create Delivery Record' ?></h6>
    <form method="POST">
        <input type="hidden" name="save_delivery" value="1">
        <?php if ($editData): ?>
        <input type="hidden" name="delivery_id" value="<?= $editData['delivery_id'] ?>">
        <input type="hidden" name="order_id" value="<?= $editData['order_id'] ?>">
        <?php endif; ?>
        <div class="row g-3">
            <?php if (!$editData): ?>
            <div class="col-md-5">
                <label class="form-label">Sales Order <span class="text-danger">*</span></label>
                <select name="order_id" class="form-select" id="orderSelect" required
                        onchange="fillAddr(this)">
                    <option value="">-- Select Confirmed Order --</option>
                    <?php foreach ($eligibleOrders as $o): ?>
                    <option value="<?= $o['order_id'] ?>"
                            data-addr="<?= htmlspecialchars($o['shipping_address'],ENT_QUOTES) ?>">
                        <?= htmlspecialchars($o['order_number'] . ' – ' . $o['company_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php else: ?>
            <div class="col-md-5">
                <label class="form-label">Order</label>
                <input type="text" class="form-control bg-light" readonly
                       value="<?= htmlspecialchars($editData['order_number'] . ' – ' . $editData['company_name']) ?>">
            </div>
            <?php endif; ?>
            <div class="col-md-3">
                <label class="form-label">Delivery Date</label>
                <input type="date" name="delivery_date" class="form-control"
                       value="<?= htmlspecialchars($editData['delivery_date'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <?php foreach ($statusList as $s): ?>
                    <option value="<?= $s ?>" <?= ($editData['status'] ?? 'Pending')===$s?'selected':'' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Carrier / Courier</label>
                <input type="text" name="carrier" class="form-control"
                       value="<?= htmlspecialchars($editData['carrier'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Tracking Number</label>
                <input type="text" name="tracking_number" class="form-control"
                       value="<?= htmlspecialchars($editData['tracking_number'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Shipping Address</label>
                <input type="text" name="shipping_address" id="shipAddr" class="form-control"
                       value="<?= htmlspecialchars($editData['shipping_address'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($editData['notes'] ?? '') ?></textarea>
            </div>
            <div class="col-12 text-end">
                <a href="delivery.php" class="btn btn-outline-secondary me-2">Cancel</a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Save Delivery</button>
            </div>
        </div>
    </form>
</div>
<script>
function fillAddr(sel) {
    const addr = sel.options[sel.selectedIndex].dataset.addr;
    if (addr) document.getElementById('shipAddr').value = addr;
}
</script>
<?php endif; ?>

<!-- Deliveries List -->
<div class="table-card">
    <div class="card-header fw-bold"><i class="bi bi-list-ul me-2 text-primary"></i>Delivery Records</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Delivery #</th><th>Order #</th><th>Customer</th><th>Delivery Date</th><th>Carrier</th><th>Tracking #</th><th>Status</th><th class="text-center">Action</th></tr>
            </thead>
            <tbody>
            <?php if (empty($deliveries)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No delivery records.</td></tr>
            <?php else: ?>
            <?php foreach ($deliveries as $d): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($d['delivery_number']) ?></td>
                    <td><?= htmlspecialchars($d['order_number']) ?></td>
                    <td><?= htmlspecialchars($d['company_name']) ?></td>
                    <td><?= $d['delivery_date'] ?? '–' ?></td>
                    <td><?= htmlspecialchars($d['carrier'] ?? '–') ?></td>
                    <td><?= htmlspecialchars($d['tracking_number'] ?? '–') ?></td>
                    <td><span class="badge bg-<?= $statusColors[$d['status']] ?? 'secondary' ?> badge-status"><?= $d['status'] ?></span></td>
                    <td class="text-center">
                        <a href="?action=edit&id=<?= $d['delivery_id'] ?>" class="btn btn-sm btn-outline-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
