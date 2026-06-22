<?php
/**
 * products/list_products.php – Product / Material list
 */
require_once __DIR__ . '/../config/db.php';

// Delete handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $chk = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = ?");
    $chk->execute([$_POST['delete_id']]);
    if ($chk->fetchColumn() > 0) {
        $errorMsg = "Cannot delete: product is referenced in order items.";
    } else {
        $pdo->prepare("DELETE FROM products WHERE product_id = ?")->execute([$_POST['delete_id']]);
        $successMsg = "Product deleted.";
    }
}

$search   = trim($_GET['q'] ?? '');
$category = trim($_GET['cat'] ?? '');

$sql = "SELECT * FROM products WHERE 1=1";
$params = [];
if ($search) {
    $sql .= " AND (product_name LIKE ? OR product_code LIKE ?)";
    $params = ["%$search%", "%$search%"];
}
if ($category) {
    $sql .= " AND category = ?";
    $params[] = $category;
}
$sql .= " ORDER BY product_name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Distinct categories for filter
$categories = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

$rootPath  = '../';
$pageTitle = 'Product Management';
require_once __DIR__ . '/../includes/layout.php';
?>

<?php if (!empty($successMsg)): ?>
<div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($successMsg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($errorMsg)): ?>
<div class="alert alert-danger alert-dismissible fade show"><?= htmlspecialchars($errorMsg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-box-seam-fill text-primary me-2"></i>Products / Materials</h5>
    <a href="add_product.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Product</a>
</div>

<div class="table-card">
    <div class="card-header">
        <form class="row g-2" method="GET">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Search by name or code…" value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="cat" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= $category===$cat?'selected':'' ?>><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-sm btn-primary flex-fill"><i class="bi bi-search me-1"></i>Search</button>
                <a href="list_products.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th><th class="text-center">Image</th><th>Code</th><th>Product Name</th><th>Category</th>
                    <th>Unit Price</th><th>Stock Qty</th><th>UOM</th><th>Tax %</th><th>Status</th><th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($products)): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">No products found.</td></tr>
            <?php else: ?>
            <?php foreach ($products as $i => $p): ?>
                <tr>
                    <td class="text-muted small align-middle"><?= $i+1 ?></td>
                    <td class="text-center align-middle">
                        <?php if(!empty($p['image_path']) && file_exists(__DIR__ . '/../' . $p['image_path'])): ?>
                            <img src="<?= htmlspecialchars($rootPath . $p['image_path']) ?>" class="rounded border shadow-sm" style="width: 45px; height: 45px; object-fit: cover;">
                        <?php else: ?>
                            <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted mx-auto" style="width: 45px; height: 45px;">
                                <i class="bi bi-image" style="font-size: 1.2rem;"></i>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="align-middle"><span class="badge bg-light text-dark border"><?= htmlspecialchars($p['product_code']) ?></span></td>
                    <td class="fw-semibold align-middle"><?= htmlspecialchars($p['product_name']) ?></td>
                    <td><span class="badge bg-info text-dark small"><?= htmlspecialchars($p['category']) ?></span></td>
                    <td>$<?= number_format($p['unit_price'],2) ?></td>
                    <td>
                        <?php
                        $sqty  = (float)$p['stock_qty'];
                        $color = $sqty <= 10 ? 'text-danger fw-bold' : ($sqty <= 50 ? 'text-warning' : 'text-success');
                        ?>
                        <span class="<?= $color ?>"><?= number_format($sqty,3) ?></span>
                    </td>
                    <td class="text-muted"><?= htmlspecialchars($p['unit_of_measure']) ?></td>
                    <td><?= $p['tax_rate'] ?>%</td>
                    <td>
                        <?php
                        $sc = ['Active'=>'success','Inactive'=>'secondary','Discontinued'=>'danger'][$p['status']] ?? 'secondary';
                        ?>
                        <span class="badge bg-<?= $sc ?> badge-status"><?= $p['status'] ?></span>
                    </td>
                    <td class="text-center">
                        <a href="edit_product.php?id=<?= $p['product_id'] ?>"
                           class="btn btn-sm btn-outline-warning" title="Edit"><i class="bi bi-pencil"></i></a>
                        <button class="btn btn-sm btn-outline-danger" title="Delete"
                                onclick="confirmDelete(<?= $p['product_id'] ?>, '<?= htmlspecialchars($p['product_name'],ENT_QUOTES) ?>')">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer text-muted small">Showing <?= count($products) ?> record(s)</div>
</div>

<form method="POST" id="deleteForm">
    <input type="hidden" name="delete_id" id="deleteId">
</form>
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Confirm Delete</h6></div>
            <div class="modal-body small">Delete product: <strong id="deleteName"></strong>?</div>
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
