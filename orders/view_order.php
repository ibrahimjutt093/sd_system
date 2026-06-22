<?php
/**
 * orders/view_order.php – Order details with line items
 */
require_once __DIR__ . '/../config/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: order_list.php'); exit; }

$stmt = $pdo->prepare(
    "SELECT so.*, c.company_name, c.contact_person, c.email, c.phone
     FROM sales_orders so JOIN customers c ON c.customer_id = so.customer_id
     WHERE so.order_id = ?"
);
$stmt->execute([$id]);
$order = $stmt->fetch();
if (!$order) { header('Location: order_list.php'); exit; }

$iStmt = $pdo->prepare(
    "SELECT oi.*, p.product_code, p.product_name, p.unit_of_measure
     FROM order_items oi JOIN products p ON p.product_id = oi.product_id
     WHERE oi.order_id = ?"
);
$iStmt->execute([$id]);
$items = $iStmt->fetchAll();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_status'])) {
    $pdo->prepare("UPDATE sales_orders SET status=? WHERE order_id=?")
        ->execute([$_POST['new_status'], $id]);
    header("Location: view_order.php?id=$id");
    exit;
}

$statusColors = ['Draft'=>'secondary','Confirmed'=>'info','Processing'=>'primary','Shipped'=>'warning','Delivered'=>'success','Cancelled'=>'danger'];
$nextStatus   = ['Draft'=>'Confirmed','Confirmed'=>'Processing','Processing'=>'Shipped','Shipped'=>'Delivered'];

$rootPath  = '../';
$pageTitle = 'Order ' . $order['order_number'];
require_once __DIR__ . '/../includes/layout.php';
?>

<?php if (isset($_GET['saved'])): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i>Order saved successfully.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-file-earmark-text-fill text-primary me-2"></i><?= htmlspecialchars($order['order_number']) ?></h5>
    <div class="d-flex gap-2">
        <?php if (isset($nextStatus[$order['status']])): ?>
        <form method="POST" class="d-inline">
            <input type="hidden" name="new_status" value="<?= $nextStatus[$order['status']] ?>">
            <button class="btn btn-sm btn-success">
                <i class="bi bi-arrow-right-circle me-1"></i>Mark as <?= $nextStatus[$order['status']] ?>
            </button>
        </form>
        <?php endif; ?>
        <?php if ($order['status'] === 'Draft'): ?>
        <a href="create_order.php?edit=<?= $id ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil me-1"></i>Edit</a>
        <?php endif; ?>
        <?php if (in_array($order['status'], ['Confirmed','Processing','Shipped','Delivered'])): ?>
        <a href="../invoices/invoice.php?create=<?= $id ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-receipt me-1"></i>Create Invoice</a>
        <?php endif; ?>
        <a href="order_list.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="form-card h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Customer</h6>
            <p class="mb-1 fw-semibold"><?= htmlspecialchars($order['company_name']) ?></p>
            <p class="mb-1 text-muted small"><?= htmlspecialchars($order['contact_person']) ?></p>
            <p class="mb-1 text-muted small"><?= htmlspecialchars($order['email']) ?></p>
            <p class="mb-0 text-muted small"><?= htmlspecialchars($order['phone']) ?></p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-card h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Order Info</h6>
            <table class="table table-sm table-borderless mb-0 small">
                <tr><td class="text-muted">Order Date</td><td><?= $order['order_date'] ?></td></tr>
                <tr><td class="text-muted">Delivery Date</td><td><?= $order['delivery_date'] ?? '–' ?></td></tr>
                <tr><td class="text-muted">Status</td><td>
                    <span class="badge bg-<?= $statusColors[$order['status']] ?>">
                        <?= $order['status'] ?>
                    </span>
                </td></tr>
            </table>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-card h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3">Shipping Address</h6>
            <p class="small text-muted mb-1"><?= nl2br(htmlspecialchars($order['shipping_address'] ?? '–')) ?></p>
            <?php if ($order['notes']): ?>
            <p class="small mt-2 mb-0"><strong>Notes:</strong> <?= htmlspecialchars($order['notes']) ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Line Items -->
<div class="table-card mb-3">
    <div class="card-header fw-bold"><i class="bi bi-list-ul me-2 text-primary"></i>Order Lines</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th><th>Code</th><th>Product</th><th>UOM</th>
                    <th class="text-end">Qty</th><th class="text-end">Unit Price</th>
                    <th class="text-end">Disc %</th><th class="text-end">Tax %</th>
                    <th class="text-end">Tax Amt</th><th class="text-end">Line Total</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $i => $li): ?>
            <tr>
                <td class="text-muted"><?= $i+1 ?></td>
                <td><span class="badge bg-light text-dark border small"><?= htmlspecialchars($li['product_code']) ?></span></td>
                <td><?= htmlspecialchars($li['product_name']) ?></td>
                <td class="text-muted"><?= htmlspecialchars($li['unit_of_measure']) ?></td>
                <td class="text-end"><?= number_format($li['quantity'],3) ?></td>
                <td class="text-end">$<?= number_format($li['unit_price'],2) ?></td>
                <td class="text-end"><?= number_format($li['discount_pct'],2) ?>%</td>
                <td class="text-end"><?= number_format($li['tax_rate'],2) ?>%</td>
                <td class="text-end">$<?= number_format($li['tax_amount'],2) ?></td>
                <td class="text-end fw-semibold">$<?= number_format($li['line_total'],2) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light">
                <tr>
                    <td colspan="8" class="text-end text-muted">Subtotal</td>
                    <td class="text-end fw-semibold" colspan="2">$<?= number_format($order['subtotal'],2) ?></td>
                </tr>
                <tr>
                    <td colspan="8" class="text-end text-muted">Tax</td>
                    <td class="text-end" colspan="2">$<?= number_format($order['tax_amount'],2) ?></td>
                </tr>
                <?php if ($order['discount_amount'] > 0): ?>
                <tr>
                    <td colspan="8" class="text-end text-muted">Discount</td>
                    <td class="text-end text-danger" colspan="2">-$<?= number_format($order['discount_amount'],2) ?></td>
                </tr>
                <?php endif; ?>
                <tr>
                    <td colspan="8" class="text-end fw-bold fs-6">Grand Total</td>
                    <td class="text-end fw-bold text-primary fs-6" colspan="2">$<?= number_format($order['total_amount'],2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
