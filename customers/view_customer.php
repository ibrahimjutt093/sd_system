<?php
/**
 * customers/view_customer.php – View customer details and their order history
 */
require_once __DIR__ . '/../config/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: list_customers.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM customers WHERE customer_id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch();
if (!$customer) { header('Location: list_customers.php'); exit; }

// Order history
$orders = $pdo->prepare(
    "SELECT order_number, order_date, total_amount, status FROM sales_orders
     WHERE customer_id = ? ORDER BY order_date DESC"
);
$orders->execute([$id]);
$orderHistory = $orders->fetchAll();

// Total purchased
$totalPurchased = array_sum(array_column($orderHistory, 'total_amount'));

$rootPath  = '../';
$pageTitle = 'Customer Details';
require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-person-circle text-info me-2"></i>Customer Details</h5>
    <div class="d-flex gap-2">
        <a href="edit_customer.php?id=<?= $id ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="list_customers.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-5">
        <div class="form-card h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-info-circle me-2 text-primary"></i>Basic Information</h6>
            <table class="table table-sm table-borderless mb-0">
                <tr><th class="text-muted w-40">Code</th><td><span class="badge bg-light text-dark border"><?= htmlspecialchars($customer['customer_code']) ?></span></td></tr>
                <tr><th class="text-muted">Company</th><td class="fw-semibold"><?= htmlspecialchars($customer['company_name']) ?></td></tr>
                <tr><th class="text-muted">Contact</th><td><?= htmlspecialchars($customer['contact_person']) ?></td></tr>
                <tr><th class="text-muted">Email</th><td><?= htmlspecialchars($customer['email']) ?></td></tr>
                <tr><th class="text-muted">Phone</th><td><?= htmlspecialchars($customer['phone']) ?></td></tr>
                <tr><th class="text-muted">Status</th><td>
                    <span class="badge <?= $customer['status']==='Active'?'bg-success':'bg-secondary' ?>">
                        <?= $customer['status'] ?>
                    </span>
                </td></tr>
            </table>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-card h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-geo-alt me-2 text-primary"></i>Address</h6>
            <p class="mb-1"><?= nl2br(htmlspecialchars($customer['address'])) ?></p>
            <p class="mb-1"><?= htmlspecialchars($customer['city']) ?><?= $customer['state'] ? ', '.$customer['state'] : '' ?> <?= htmlspecialchars($customer['postal_code']) ?></p>
            <p class="mb-0"><?= htmlspecialchars($customer['country']) ?></p>
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-card h-100">
            <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-bar-chart me-2 text-primary"></i>Summary</h6>
            <div class="text-center">
                <div class="fs-4 fw-bold text-primary">$<?= number_format($totalPurchased, 2) ?></div>
                <div class="text-muted small">Total Purchased</div>
                <hr>
                <div class="fs-5 fw-bold"><?= count($orderHistory) ?></div>
                <div class="text-muted small">Total Orders</div>
                <hr>
                <div class="fs-6 fw-bold text-success">$<?= number_format($customer['credit_limit'], 2) ?></div>
                <div class="text-muted small">Credit Limit</div>
            </div>
        </div>
    </div>
</div>

<div class="table-card mt-3">
    <div class="card-header fw-bold"><i class="bi bi-cart-check me-2 text-primary"></i>Order History</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Order #</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($orderHistory)): ?>
                <tr><td colspan="4" class="text-muted text-center py-3">No orders yet.</td></tr>
            <?php else: ?>
            <?php foreach ($orderHistory as $o): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($o['order_number']) ?></td>
                    <td><?= $o['order_date'] ?></td>
                    <td>$<?= number_format($o['total_amount'],2) ?></td>
                    <td>
                        <?php
                        $statusColors = ['Draft'=>'secondary','Confirmed'=>'info','Processing'=>'primary',
                            'Shipped'=>'warning','Delivered'=>'success','Cancelled'=>'danger'];
                        $sc = $statusColors[$o['status']] ?? 'secondary';
                        ?>
                        <span class="badge bg-<?= $sc ?> badge-status"><?= $o['status'] ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
