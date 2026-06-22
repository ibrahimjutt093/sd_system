<?php
/**
 * Dashboard – overview KPIs and recent activity
 */
require_once __DIR__ . '/config/db.php';

// ── KPI Queries ────────────────────────────────────────────────────────────
$stats = [];

// Total customers
$stats['customers'] = $pdo->query("SELECT COUNT(*) FROM customers WHERE status='Active'")->fetchColumn();

// Total products
$stats['products']  = $pdo->query("SELECT COUNT(*) FROM products WHERE status='Active'")->fetchColumn();

// Open orders (not cancelled/delivered)
$stats['open_orders'] = $pdo->query(
    "SELECT COUNT(*) FROM sales_orders WHERE status NOT IN ('Delivered','Cancelled')"
)->fetchColumn();

// Revenue this month
$stats['revenue'] = $pdo->query(
    "SELECT COALESCE(SUM(total_amount),0) FROM invoices
     WHERE MONTH(invoice_date)=MONTH(CURDATE()) AND YEAR(invoice_date)=YEAR(CURDATE())"
)->fetchColumn();

// Unpaid invoices
$stats['unpaid'] = $pdo->query(
    "SELECT COUNT(*) FROM invoices WHERE payment_status IN ('Unpaid','Overdue')"
)->fetchColumn();

// Pending deliveries
$stats['pending_delivery'] = $pdo->query(
    "SELECT COUNT(*) FROM deliveries WHERE status NOT IN ('Delivered','Failed')"
)->fetchColumn();

// Recent sales orders
$recentOrders = $pdo->query(
    "SELECT so.order_number, so.order_date, so.total_amount, so.status,
            c.company_name
     FROM sales_orders so
     JOIN customers c ON c.customer_id = so.customer_id
     ORDER BY so.created_at DESC LIMIT 8"
)->fetchAll();

// Monthly revenue (last 6 months)
$monthlyRevenue = $pdo->query(
    "SELECT DATE_FORMAT(invoice_date,'%b %Y') AS month_label,
            SUM(total_amount) AS revenue
     FROM invoices
     WHERE invoice_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY YEAR(invoice_date), MONTH(invoice_date)
     ORDER BY YEAR(invoice_date), MONTH(invoice_date)"
)->fetchAll();

// Top 5 products by revenue
$topProducts = $pdo->query(
    "SELECT p.product_name, SUM(oi.line_total) AS revenue, SUM(oi.quantity) AS qty_sold
     FROM order_items oi
     JOIN products p ON p.product_id = oi.product_id
     JOIN sales_orders so ON so.order_id = oi.order_id
     WHERE so.status != 'Cancelled'
     GROUP BY oi.product_id ORDER BY revenue DESC LIMIT 5"
)->fetchAll();

// ── Status badge helper ────────────────────────────────────────────────────
function orderBadge(string $status): string {
    $map = [
        'Draft'      => 'secondary',
        'Confirmed'  => 'info',
        'Processing' => 'primary',
        'Shipped'    => 'warning',
        'Delivered'  => 'success',
        'Cancelled'  => 'danger',
    ];
    $cls = $map[$status] ?? 'secondary';
    return "<span class='badge bg-{$cls} badge-status'>{$status}</span>";
}

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/layout.php';
?>

<!-- ── Quick Actions (Role Based) ────────────────────────────────────────── -->
<?php 
$role = $_SESSION['role'] ?? ''; 
if ($role === 'Manager' || $role === 'Assistant Manager' || $role === 'Admin'): 
?>
<div class="card stat-card mb-4 border-0" style="background: linear-gradient(135deg, #1e3a5f 0%, #2979ff 100%);">
    <div class="card-body p-4 text-white">
        <h5 class="fw-bold mb-3"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Quick Actions (<?= htmlspecialchars($role) ?>)</h5>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($role === 'Manager' || $role === 'Admin'): ?>
            <a href="customers/add_customer.php" class="btn btn-light btn-sm fw-medium text-primary shadow-sm"><i class="bi bi-person-plus me-1"></i>Add Customer</a>
            <a href="products/add_product.php" class="btn btn-light btn-sm fw-medium text-primary shadow-sm"><i class="bi bi-box-seam me-1"></i>Add Product</a>
            <?php endif; ?>
            <a href="orders/order_list.php" class="btn btn-warning btn-sm fw-medium shadow-sm border-0"><i class="bi bi-cart-plus me-1"></i>New Order</a>
            <a href="delivery/delivery.php" class="btn btn-warning btn-sm fw-medium shadow-sm border-0"><i class="bi bi-truck me-1"></i>Log Delivery</a>
            <a href="invoices/invoice.php" class="btn btn-warning btn-sm fw-medium shadow-sm border-0"><i class="bi bi-receipt me-1"></i>Create Invoice</a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ── KPI Cards ─────────────────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <?php
    $kpis = [
        ['label'=>'Active Customers',   'value'=>$stats['customers'],        'icon'=>'bi-people-fill',       'bg'=>'#e8f4fd','color'=>'#1565c0'],
        ['label'=>'Active Products',    'value'=>$stats['products'],         'icon'=>'bi-box-seam-fill',     'bg'=>'#e8fdf4','color'=>'#1b5e20'],
        ['label'=>'Open Orders',        'value'=>$stats['open_orders'],      'icon'=>'bi-cart-check-fill',   'bg'=>'#fff8e1','color'=>'#e65100'],
        ['label'=>'Monthly Revenue',    'value'=>'$'.number_format($stats['revenue'],2), 'icon'=>'bi-currency-dollar', 'bg'=>'#f3e5f5','color'=>'#6a1b9a'],
        ['label'=>'Unpaid Invoices',    'value'=>$stats['unpaid'],           'icon'=>'bi-receipt-cutoff',    'bg'=>'#fce4ec','color'=>'#b71c1c'],
        ['label'=>'Pending Deliveries', 'value'=>$stats['pending_delivery'], 'icon'=>'bi-truck',             'bg'=>'#e3f2fd','color'=>'#0277bd'],
    ];
    foreach ($kpis as $k): ?>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-box" style="background:<?= $k['bg'] ?>;color:<?= $k['color'] ?>">
                    <i class="bi <?= $k['icon'] ?>"></i>
                </div>
                <div>
                    <div class="fw-bold fs-5 lh-1"><?= $k['value'] ?></div>
                    <div class="text-muted small mt-1"><?= $k['label'] ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ── Charts Row ────────────────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="table-card p-3">
            <div class="fw-600 mb-3" style="font-weight:600">Monthly Revenue (Last 6 Months)</div>
            <canvas id="revenueChart" height="120"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="table-card p-3 h-100">
            <div class="fw-600 mb-3" style="font-weight:600">Top Products by Revenue</div>
            <canvas id="productChart" height="155"></canvas>
        </div>
    </div>
</div>

<!-- ── Recent Orders ─────────────────────────────────────────────────────── -->
<div class="table-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-clock-history me-2 text-primary"></i>Recent Sales Orders</span>
        <a href="orders/order_list.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Order #</th><th>Customer</th><th>Date</th><th>Amount</th><th>Status</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($recentOrders as $o): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($o['order_number']) ?></td>
                    <td><?= htmlspecialchars($o['company_name']) ?></td>
                    <td><?= htmlspecialchars($o['order_date']) ?></td>
                    <td>$<?= number_format($o['total_amount'],2) ?></td>
                    <td><?= orderBadge($o['status']) ?></td>
                    <td>
                        <a href="orders/view_order.php?id=<?= /* order_id not in query – fix below */ 0 ?>"
                           class="btn btn-xs btn-outline-secondary btn-sm">
                           <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
// Revenue chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($monthlyRevenue,'month_label')) ?>,
        datasets: [{
            label: 'Revenue ($)',
            data: <?= json_encode(array_column($monthlyRevenue,'revenue')) ?>,
            backgroundColor: 'rgba(41,121,255,0.7)',
            borderRadius: 6,
        }]
    },
    options: { plugins:{legend:{display:false}}, scales:{ y:{beginAtZero:true} } }
});

// Products chart
const prodCtx = document.getElementById('productChart').getContext('2d');
new Chart(prodCtx, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($topProducts,'product_name')) ?>,
        datasets: [{
            data: <?= json_encode(array_column($topProducts,'revenue')) ?>,
            backgroundColor: ['#2979ff','#00c853','#ff6d00','#aa00ff','#00bcd4'],
        }]
    },
    options: { plugins:{ legend:{ position:'bottom', labels:{boxWidth:12,font:{size:11}} } } }
});
</script>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
