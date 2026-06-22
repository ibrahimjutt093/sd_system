<?php
/**
 * payments/accounts_receivable.php – Live track outstanding customer balances
 */
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Accounts Receivable';
$rootPath  = '../';

// Financial Engine Query:
// Gathers sum of all explicitly confirmed/delivered non-cancelled orders
// and dynamically subtracts the aggregate sum of all logged payments
$stmt = $pdo->query(
    "SELECT c.customer_id, c.customer_code, c.company_name, c.email, c.phone,
            COALESCE(SUM(so.total_amount), 0) AS lifetime_billed,
            COALESCE(p.total_paid, 0) AS lifetime_paid,
            (COALESCE(SUM(so.total_amount), 0) - COALESCE(p.total_paid, 0)) AS balance_stratum
     FROM customers c
     LEFT JOIN sales_orders so ON so.customer_id = c.customer_id AND so.status != 'Cancelled'
     LEFT JOIN (
         SELECT so2.customer_id, SUM(pay.amount) AS total_paid
         FROM payments pay
         JOIN invoices inv ON pay.invoice_id = inv.invoice_id
         JOIN sales_orders so2 ON inv.order_id = so2.order_id
         GROUP BY so2.customer_id
     ) p ON p.customer_id = c.customer_id
     GROUP BY c.customer_id
     ORDER BY balance_stratum DESC"
);
$arData = $stmt->fetchAll();

// KPI Aggregation 
$totalAR = 0; $totalPaid = 0; $totalBilled = 0;
foreach ($arData as $r) {
    if ($r['balance_stratum'] > 0) $totalAR += $r['balance_stratum'];
    $totalPaid += $r['lifetime_paid'];
    $totalBilled += $r['lifetime_billed'];
}

require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 fw-bold"><i class="bi bi-bank text-danger me-2"></i>Accounts Receivable (A/R)</h4>
        <div class="text-muted small mt-1">Live snapshot of outstanding capital owed by your clients.</div>
    </div>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm shadow-sm"><i class="bi bi-printer me-1"></i>Print A/R Report</button>
</div>

<!-- Macro KPI Bar -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card shadow-sm border-0 border-start border-primary border-4">
            <div class="card-body">
                <div class="text-muted small fw-bold text-uppercase">Total Lifetime Billed</div>
                <div class="fs-4 fw-bold text-primary">$<?= number_format($totalBilled, 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card shadow-sm border-0 border-start border-success border-4">
            <div class="card-body">
                <div class="text-muted small fw-bold text-uppercase">Total Capital Received</div>
                <div class="fs-4 fw-bold text-success">$<?= number_format($totalPaid, 2) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card shadow-sm border-0 border-start border-danger border-4" style="background-color: #fff5f5;">
            <div class="card-body">
                <div class="text-danger small fw-bold text-uppercase">Total Outstanding A/R</div>
                <div class="fs-3 fw-bold text-danger">$<?= number_format($totalAR, 2) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="table-card table-responsive shadow-sm">
    <div class="card-header bg-white border-bottom py-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-person-lines-fill me-2 text-primary"></i>Client Ledger Balances</h6>
    </div>
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light text-muted small">
            <tr>
                <th>Customer Name</th>
                <th>Contact</th>
                <th class="text-end" style="width: 15%">Total Billed</th>
                <th class="text-end" style="width: 15%">Total Paid</th>
                <th class="text-end" style="width: 20%">Outstanding Balance</th>
                <th class="text-center" style="width: 15%">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($arData as $row): 
                $bal = (float)$row['balance_stratum'];
                if ($bal > 0) {
                    $badge = '<span class="badge bg-danger">Owes Money</span>';
                    $textClass = 'text-danger fw-bold';
                } elseif ($bal < 0) {
                    $badge = '<span class="badge bg-info">Account Credited</span>';
                    $textClass = 'text-info';
                } else {
                    $badge = '<span class="badge bg-success">Paid in Full</span>';
                    $textClass = 'text-success';
                }
            ?>
            <tr>
                <td>
                    <div class="fw-bold text-dark d-flex align-items-center">
                        <?php if($bal > 0): ?><i class="bi bi-exclamation-circle-fill text-danger me-2 small"></i><?php endif; ?>
                        <?= htmlspecialchars($row['company_name']) ?>
                    </div>
                    <div class="small text-muted border d-inline-block px-1 rounded mt-1"><?= htmlspecialchars($row['customer_code']) ?></div>
                </td>
                <td>
                    <div class="small text-muted"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($row['email'] ?: '—') ?></div>
                    <div class="small text-muted mt-1"><i class="bi bi-telephone text-primary me-1"></i><?= htmlspecialchars($row['phone'] ?: '—') ?></div>
                </td>
                <td class="text-end fw-medium text-secondary">$<?= number_format($row['lifetime_billed'], 2) ?></td>
                <td class="text-end text-success fw-medium">$<?= number_format($row['lifetime_paid'], 2) ?></td>
                <td class="text-end fs-5 <?= $textClass ?>">$<?= number_format($bal, 2) ?></td>
                <td class="text-center"><?= $badge ?></td>
            </tr>
            <?php endforeach; ?>
            
            <?php if (empty($arData)): ?>
            <tr><td colspan="6" class="text-center py-5 text-muted">No financial records found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
@media print {
    #sidebar, #topbar, .btn { display: none !important; }
    #main-content { margin: 0 !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
