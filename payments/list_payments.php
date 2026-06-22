<?php
/**
 * payments/list_payments.php – Historical Payments Ledger
 */
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Payments Ledger';
$rootPath  = '../';

$stmt = $pdo->query(
    "SELECT p.*, c.company_name 
     FROM payments p 
     JOIN invoices i ON p.invoice_id = i.invoice_id
     JOIN sales_orders so ON i.order_id = so.order_id
     JOIN customers c ON so.customer_id = c.customer_id
     ORDER BY p.payment_date DESC, p.created_at DESC"
);
$payments = $stmt->fetchAll();

require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-cash-stack text-success me-2"></i>Payments Vault</h5>
    <a href="add_payment.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Log Payment</a>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'added'): ?>
<div class="alert alert-success alert-dismissible fade show shadow-sm border-0" role="alert">
    <strong>Success!</strong> A new financial payment has been permanently recorded in the ledger.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="table-card table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Receipt No</th>
                <th>Date Paid</th>
                <th>Customer</th>
                <th>Method</th>
                <th>Remarks</th>
                <th class="text-end">Amount Logged</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $row): ?>
            <tr>
                <td><span class="badge bg-light text-dark shadow-sm border"><i class="bi bi-receipt me-1 text-muted"></i><?= htmlspecialchars($row['payment_code']) ?></span></td>
                <td><?= htmlspecialchars($row['payment_date']) ?></td>
                <td><span class="fw-semibold text-primary"><?= htmlspecialchars($row['company_name']) ?></span></td>
                <td>
                    <span class="badge bg-secondary px-2"><i class="bi bi-wallet2 me-1"></i><?= htmlspecialchars($row['payment_method']) ?></span>
                </td>
                <td><span class="text-muted small fst-italic" style="max-width:200px; display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars($row['notes'] ?: '—') ?></span></td>
                <td class="text-end">
                    <h6 class="mb-0 text-success fw-bold">+$<?= number_format($row['amount'], 2) ?></h6>
                </td>
            </tr>
            <?php endforeach; ?>
            
            <?php if (empty($payments)): ?>
            <tr>
                <td colspan="6" class="text-center text-muted py-5">
                    <i class="bi bi-piggy-bank align-middle mb-2 text-secondary" style="font-size:3rem; display:block"></i>
                    No payments have been logged yet.
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
