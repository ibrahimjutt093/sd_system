<?php
/**
 * inventory/inventory_list.php – Track and adjust stock
 */
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Inventory Management';
$rootPath  = '../';

$role = $_SESSION['role'] ?? '';
$canAdjust = in_array($role, ['Manager', 'Admin', 'Assistant Manager']);

// Fetch all products
$stmt = $pdo->query("SELECT product_id, product_code, product_name, category, stock_qty, unit_of_measure, unit_price FROM products WHERE status != 'Discontinued' ORDER BY product_name ASC");
$products = $stmt->fetchAll();

require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-box-seam text-primary me-2"></i>Current Inventory</h5>
    <div class="text-muted small">Total Items: <?= count($products) ?></div>
</div>

<?php
$lowStock = array_filter($products, function($p) { return (float)$p['stock_qty'] <= 10; });
if (count($lowStock) > 0): 
?>
<div class="alert alert-danger shadow-sm border-0 d-flex align-items-center mb-4" role="alert">
    <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
    <div>
        <strong>Low Stock Alert!</strong><br>
        <span class="small">Danger: There are <?= count($lowStock) ?> product(s) with remarkably low inventory levels (10 items or fewer). Please re-stock immediately.</span>
    </div>
</div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <strong>Success!</strong> Inventory stock levels have been adjusted.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="table-card table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th>Code</th>
                <th>Product Name</th>
                <th>Category</th>
                <th class="text-end">Unit Price</th>
                <th class="text-center">UoM</th>
                <th class="text-end" style="width: 140px;">Current Stock</th>
                <?php if ($canAdjust): ?>
                <th class="text-end" style="width: 120px;">Action</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
            <tr>
                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($p['product_code']) ?></span></td>
                <td class="fw-medium text-primary"><?= htmlspecialchars($p['product_name']) ?></td>
                <td><?= htmlspecialchars($p['category']) ?></td>
                <td class="text-end">$<?= number_format($p['unit_price'], 2) ?></td>
                <td class="text-center text-muted"><?= htmlspecialchars($p['unit_of_measure']) ?></td>
                <td class="text-end">
                    <?php 
                    $qty = (float)$p['stock_qty']; 
                    $color = $qty <= 10 ? 'danger' : ($qty <= 50 ? 'warning' : 'success');
                    ?>
                    <h6 class="mb-0 text-<?= $color ?> fw-bold"><?= number_format($qty, 2) ?></h6>
                </td>
                <?php if ($canAdjust): ?>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-primary shadow-sm"
                            data-bs-toggle="modal" data-bs-target="#adjustModal"
                            data-id="<?= $p['product_id'] ?>"
                            data-name="<?= htmlspecialchars($p['product_name']) ?>"
                            data-qty="<?= (float)$p['stock_qty'] ?>">
                        <i class="bi bi-plus-slash-minus me-1"></i> Adjust
                    </button>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($products)): ?>
            <tr>
                <td colspan="7" class="text-center text-muted py-4">No active products found in the catalog.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add/Remove Stock Modal -->
<div class="modal fade" id="adjustModal" tabindex="-1" aria-labelledby="adjustModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <form action="adjust_stock.php" method="POST">
          <div class="modal-header bg-light">
            <h6 class="modal-title fw-bold" id="adjustModalLabel">Adjust Stock</h6>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="product_id" id="modalProductId">
            <div class="mb-3">
                <label class="form-label text-muted small">Product</label>
                <div id="modalProductName" class="fw-medium"></div>
            </div>
            <div class="mb-3">
                <label class="form-label text-muted small">Current Stock</label>
                <div id="modalCurrentQty" class="fs-5 fw-bold text-dark"></div>
            </div>
            <div class="mb-2">
                <label class="form-label">Adjustment Amount</label>
                <input type="number" name="adjustment" class="form-control" step="0.01" required 
                       placeholder="+5 or -2">
                <div class="form-text">Use negative numbers to reduce stock.</div>
            </div>
          </div>
          <div class="modal-footer pb-3 pt-2">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Update</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Modal Data Injection
const adjustModal = document.getElementById('adjustModal');
if (adjustModal) {
    adjustModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const id = button.getAttribute('data-id');
        const name = button.getAttribute('data-name');
        const qty = button.getAttribute('data-qty');
        
        document.getElementById('modalProductId').value = id;
        document.getElementById('modalProductName').textContent = name;
        document.getElementById('modalCurrentQty').textContent = parseFloat(qty).toLocaleString();
        
        adjustModal.querySelector('input[name="adjustment"]').value = ''; // reset on open
        adjustModal.querySelector('input[name="adjustment"]').focus();
    });
}
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
