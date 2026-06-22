<?php
/**
 * reports/sales_report.php – Sales, customer, and product reports
 */
require_once __DIR__ . '/../config/db.php';

$reportType = $_GET['type']     ?? 'sales';
$dateFrom   = $_GET['date_from'] ?? date('Y-01-01');
$dateTo     = $_GET['date_to']   ?? date('Y-12-31');

// ── Total Sales Report ─────────────────────────────────────────────────────
$salesData = [];
if ($reportType === 'sales') {
    $stmt = $pdo->prepare(
        "SELECT so.order_number, so.order_date, c.company_name,
                so.subtotal, so.tax_amount, so.discount_amount, so.total_amount, so.status
         FROM sales_orders so
         JOIN customers c ON c.customer_id = so.customer_id
         WHERE so.order_date BETWEEN ? AND ? AND so.status != 'Cancelled'
         ORDER BY so.order_date DESC"
    );
    $stmt->execute([$dateFrom, $dateTo]);
    $salesData = $stmt->fetchAll();

    // Monthly summary
    $monthlySummary = $pdo->prepare(
        "SELECT DATE_FORMAT(order_date,'%b %Y') AS month_label,
                COUNT(*) AS order_count,
                SUM(total_amount) AS revenue
         FROM sales_orders
         WHERE order_date BETWEEN ? AND ? AND status != 'Cancelled'
         GROUP BY YEAR(order_date), MONTH(order_date)
         ORDER BY YEAR(order_date), MONTH(order_date)"
    );
    $monthlySummary->execute([$dateFrom, $dateTo]);
    $monthlySummary = $monthlySummary->fetchAll();
}

// ── Customer Purchase Report ───────────────────────────────────────────────
$customerData = [];
if ($reportType === 'customer') {
    $stmt = $pdo->prepare(
        "SELECT c.customer_code, c.company_name, c.email,
                COUNT(so.order_id) AS total_orders,
                SUM(so.total_amount) AS total_purchased,
                MAX(so.order_date) AS last_order_date
         FROM customers c
         LEFT JOIN sales_orders so ON so.customer_id = c.customer_id
             AND so.order_date BETWEEN ? AND ? AND so.status != 'Cancelled'
         GROUP BY c.customer_id
         ORDER BY total_purchased DESC"
    );
    $stmt->execute([$dateFrom, $dateTo]);
    $customerData = $stmt->fetchAll();
}

// ── Product Sales Report ───────────────────────────────────────────────────
$productData = [];
if ($reportType === 'product') {
    $stmt = $pdo->prepare(
        "SELECT p.product_code, p.product_name, p.category,
                SUM(oi.quantity) AS qty_sold,
                SUM(oi.line_total) AS revenue,
                COUNT(DISTINCT oi.order_id) AS order_count
         FROM order_items oi
         JOIN products p ON p.product_id = oi.product_id
         JOIN sales_orders so ON so.order_id = oi.order_id
         WHERE so.order_date BETWEEN ? AND ? AND so.status != 'Cancelled'
         GROUP BY oi.product_id
         ORDER BY revenue DESC"
    );
        $stmt->execute([$dateFrom, $dateTo]);
        $productData = $stmt->fetchAll();
    }
    
    // ── Profit Report ──────────────────────────────────────────────────────────
    $profitData = [];
    if ($reportType === 'profit') {
        $stmt = $pdo->prepare(
            "SELECT DATE_FORMAT(so.order_date,'%b %Y') AS month_label,
                    COUNT(DISTINCT so.order_id) AS total_orders,
                    SUM(oi.quantity * p.cost_price) AS total_cost,
                    SUM(oi.line_total) AS revenue
             FROM sales_orders so
             JOIN order_items oi ON oi.order_id = so.order_id
             JOIN products p ON p.product_id = oi.product_id
             WHERE so.order_date BETWEEN ? AND ? AND so.status != 'Cancelled'
             GROUP BY YEAR(so.order_date), MONTH(so.order_date)
             ORDER BY YEAR(so.order_date), MONTH(so.order_date)"
        );
        $stmt->execute([$dateFrom, $dateTo]);
        $profitData = $stmt->fetchAll();
    }

// ── Grand totals ───────────────────────────────────────────────────────────
$grandTotals = $pdo->prepare(
    "SELECT COUNT(*) AS orders, SUM(total_amount) AS revenue, SUM(tax_amount) AS taxes
     FROM sales_orders WHERE order_date BETWEEN ? AND ? AND status != 'Cancelled'"
);
$grandTotals->execute([$dateFrom, $dateTo]);
$totals = $grandTotals->fetch();

$rootPath  = '../';
$pageTitle = 'Reports';
require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Reports &amp; Analytics</h5>
    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print</button>
</div>

<!-- Filter Bar -->
<div class="form-card mb-3">
    <form class="row g-2" method="GET">
        <div class="col-md-3">
            <label class="form-label small text-muted">Report Type</label>
            <select name="type" class="form-select form-select-sm">
                <option value="sales"    <?= $reportType==='sales'    ?'selected':'' ?>>Monthly sales report</option>
                <option value="product"  <?= $reportType==='product'  ?'selected':'' ?>>Product-wise sales</option>
                <option value="customer" <?= $reportType==='customer' ?'selected':'' ?>>Customer history</option>
                <option value="profit"   <?= $reportType==='profit'   ?'selected':'' ?>>Profit report</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted">Date From</label>
            <input type="date" name="date_from" class="form-control form-control-sm" value="<?= $dateFrom ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted">Date To</label>
            <input type="date" name="date_to" class="form-control form-control-sm" value="<?= $dateTo ?>">
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button class="btn btn-primary btn-sm flex-fill"><i class="bi bi-filter me-1"></i>Generate Report</button>
        </div>
    </form>
</div>

<!-- Summary KPIs -->
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card stat-card border-0">
            <div class="card-body text-center">
                <div class="fs-3 fw-bold text-primary"><?= number_format($totals['orders']) ?></div>
                <div class="text-muted small">Total Orders (Period)</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card border-0">
            <div class="card-body text-center">
                <div class="fs-3 fw-bold text-success">$<?= number_format($totals['revenue'],2) ?></div>
                <div class="text-muted small">Total Revenue (Period)</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card border-0">
            <div class="card-body text-center">
                <div class="fs-3 fw-bold text-warning">$<?= number_format($totals['taxes'],2) ?></div>
                <div class="text-muted small">Total Tax Collected</div>
            </div>
        </div>
    </div>
</div>

<!-- ── SALES REPORT ──────────────────────────────────────────────────────── -->
<?php if ($reportType === 'sales'): ?>

<?php if (!empty($monthlySummary)): ?>
<div class="form-card mb-3">
    <h6 class="fw-bold mb-3">Monthly Revenue Breakdown</h6>
    <canvas id="monthlyChart" height="80"></canvas>
</div>
<?php endif; ?>

<div class="table-card">
    <div class="card-header fw-bold"><i class="bi bi-table me-2 text-primary"></i>Sales Order Details</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0" id="reportTable">
            <thead><tr><th>Order #</th><th>Date</th><th>Customer</th><th class="text-end">Subtotal</th><th class="text-end">Tax</th><th class="text-end">Discount</th><th class="text-end">Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($salesData)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No data for selected period.</td></tr>
            <?php else: ?>
            <?php
            $grandSub = 0; $grandTax = 0; $grandDisc = 0; $grandTotal = 0;
            foreach ($salesData as $r):
                $grandSub  += $r['subtotal'];
                $grandTax  += $r['tax_amount'];
                $grandDisc += $r['discount_amount'];
                $grandTotal+= $r['total_amount'];
            ?>
            <tr>
                <td class="fw-semibold"><?= htmlspecialchars($r['order_number']) ?></td>
                <td><?= $r['order_date'] ?></td>
                <td><?= htmlspecialchars($r['company_name']) ?></td>
                <td class="text-end">$<?= number_format($r['subtotal'],2) ?></td>
                <td class="text-end">$<?= number_format($r['tax_amount'],2) ?></td>
                <td class="text-end text-danger">-$<?= number_format($r['discount_amount'],2) ?></td>
                <td class="text-end fw-bold">$<?= number_format($r['total_amount'],2) ?></td>
                <td>
                    <?php $sc = ['Draft'=>'secondary','Confirmed'=>'info','Processing'=>'primary','Shipped'=>'warning','Delivered'=>'success','Cancelled'=>'danger'][$r['status']] ?? 'secondary'; ?>
                    <span class="badge bg-<?= $sc ?> badge-status"><?= $r['status'] ?></span>
                </td>
            </tr>
            <?php endforeach; ?>
            <tr class="table-light fw-bold">
                <td colspan="3">TOTAL</td>
                <td class="text-end">$<?= number_format($grandSub,2) ?></td>
                <td class="text-end">$<?= number_format($grandTax,2) ?></td>
                <td class="text-end text-danger">-$<?= number_format($grandDisc,2) ?></td>
                <td class="text-end text-primary">$<?= number_format($grandTotal,2) ?></td>
                <td></td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('monthlyChart')?.getContext('2d');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($monthlySummary,'month_label')) ?>,
            datasets: [{
                label: 'Revenue ($)',
                data: <?= json_encode(array_column($monthlySummary,'revenue')) ?>,
                backgroundColor: 'rgba(41,121,255,0.7)',
                borderRadius: 6
            }]
        },
        options: { plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
    });
}
</script>

<!-- ── CUSTOMER PURCHASE REPORT ──────────────────────────────────────────── -->
<?php elseif ($reportType === 'customer'): ?>
<div class="table-card">
    <div class="card-header fw-bold"><i class="bi bi-people me-2 text-primary"></i>Customer Purchase Report</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Code</th><th>Company</th><th>Email</th><th class="text-end">Orders</th><th class="text-end">Total Purchased</th><th>Last Order</th></tr></thead>
            <tbody>
            <?php if (empty($customerData)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No data.</td></tr>
            <?php else: ?>
            <?php foreach ($customerData as $r): ?>
            <tr>
                <td><span class="badge bg-light text-dark border small"><?= htmlspecialchars($r['customer_code']) ?></span></td>
                <td class="fw-semibold"><?= htmlspecialchars($r['company_name']) ?></td>
                <td class="text-muted small"><?= htmlspecialchars($r['email']) ?></td>
                <td class="text-end"><?= $r['total_orders'] ?? 0 ?></td>
                <td class="text-end fw-bold <?= ($r['total_purchased']>0)?'text-success':'' ?>">$<?= number_format($r['total_purchased'] ?? 0,2) ?></td>
                <td><?= $r['last_order_date'] ?? '–' ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── PRODUCT SALES REPORT ──────────────────────────────────────────────── -->
<?php elseif ($reportType === 'product'): ?>
<div class="table-card">
    <div class="card-header fw-bold"><i class="bi bi-box-seam me-2 text-primary"></i>Product Sales Report</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Code</th><th>Product</th><th>Category</th><th class="text-end">Qty Sold</th><th class="text-end">Orders</th><th class="text-end">Revenue</th></tr></thead>
            <tbody>
            <?php if (empty($productData)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No data.</td></tr>
            <?php else: ?>
            <?php foreach ($productData as $r): ?>
            <tr>
                <td><span class="badge bg-light text-dark border small"><?= htmlspecialchars($r['product_code']) ?></span></td>
                <td class="fw-semibold"><?= htmlspecialchars($r['product_name']) ?></td>
                <td><span class="badge bg-info text-dark small"><?= htmlspecialchars($r['category']) ?></span></td>
                <td class="text-end"><?= number_format($r['qty_sold'],3) ?></td>
                <td class="text-end"><?= $r['order_count'] ?></td>
                <td class="text-end fw-bold text-success">$<?= number_format($r['revenue'],2) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── PROFIT REPORT ─────────────────────────────────────────────────────── -->
<?php elseif ($reportType === 'profit'): ?>
<div class="table-card">
    <div class="card-header fw-bold"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Profit Report</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Month</th>
                    <th class="text-end">Orders Completed</th>
                    <th class="text-end">Gross Revenue</th>
                    <th class="text-end text-danger">Total Cost of Goods</th>
                    <th class="text-end text-success">Net Profit</th>
                    <th class="text-end">Profit Margin</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($profitData)): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No complete data for selected period.</td></tr>
            <?php else: ?>
            <?php 
            $tOrders = 0; $tRev = 0; $tCost = 0;
            foreach ($profitData as $r): 
                $tOrders += $r['total_orders'];
                $tRev    += $r['revenue'];
                $tCost   += $r['total_cost'];
                $net     = $r['revenue'] - $r['total_cost'];
                $margin  = ($r['revenue'] > 0) ? ($net / $r['revenue']) * 100 : 0;
            ?>
            <tr>
                <td class="fw-semibold"><i class="bi bi-calendar-event me-2 text-muted"></i><?= htmlspecialchars($r['month_label']) ?></td>
                <td class="text-end"><?= $r['total_orders'] ?></td>
                <td class="text-end fw-medium">$<?= number_format($r['revenue'],2) ?></td>
                <td class="text-end text-danger fw-medium">-$<?= number_format($r['total_cost'],2) ?></td>
                <td class="text-end text-success fw-bold">$<?= number_format($net,2) ?></td>
                <td class="text-end"><span class="badge bg-<?= ($margin>20)?'success':(($margin>0)?'warning':'danger') ?>"><?= number_format($margin,1) ?>%</span></td>
            </tr>
            <?php endforeach; 
            
            // Grand Total Row
            $overallNet = $tRev - $tCost;
            $overallMargin = ($tRev > 0) ? ($overallNet / $tRev) * 100 : 0;
            ?>
            <tr class="table-light fw-bold border-top" style="border-top-width: 2px !important">
                <td>OVERALL TOTAL</td>
                <td class="text-end"><?= $tOrders ?></td>
                <td class="text-end text-primary">$<?= number_format($tRev,2) ?></td>
                <td class="text-end text-danger">-$<?= number_format($tCost,2) ?></td>
                <td class="text-end text-success fs-5">$<?= number_format($overallNet,2) ?></td>
                <td class="text-end"><span class="badge bg-success fs-6"><?= number_format($overallMargin,1) ?>% AVG</span></td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<style>
@media print {
    #sidebar, #topbar, form { display: none !important; }
    #main-content { margin: 0 !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
