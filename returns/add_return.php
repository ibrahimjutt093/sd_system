<?php
/**
 * returns/add_return.php – Log a new return or refusal.
 */
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Log Return/Complaint';
$rootPath  = '../';

$so_id = isset($_GET['so_id']) ? (int)$_GET['so_id'] : 0;
$order_items = [];
$sales_order = null;

// If an order is selected, fetch its details and items
if ($so_id) {
    $stmt = $pdo->prepare("SELECT so.*, c.company_name FROM sales_orders so JOIN customers c ON so.customer_id = c.customer_id WHERE so.order_id = ?");
    $stmt->execute([$so_id]);
    $sales_order = $stmt->fetch();
    
    if ($sales_order) {
        $stmt = $pdo->prepare("SELECT oi.*, p.product_name, p.product_code FROM order_items oi JOIN products p ON oi.product_id = p.product_id WHERE oi.order_id = ?");
        $stmt->execute([$so_id]);
        $order_items = $stmt->fetchAll();
    } else {
        $so_id = 0; // Reset if not found
    }
}

// Handle Form Submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_return') {
    $so_id      = (int)$_POST['order_id'];
    $case_date  = $_POST['case_date'];
    $case_type  = $_POST['case_type'];
    $reason     = $_POST['reason'];
    $notes      = $_POST['notes'];
    $items      = $_POST['items'] ?? []; // Array of product_id => quantity_returned

    // Data Validation
    if (empty($case_date)) $errors[] = "Case date is required.";
    if (empty($case_type)) $errors[] = "Case type is required.";
    
    $anyItemReturned = false;
    foreach ($items as $item_id => $qty) {
        if ($qty > 0) {
            $anyItemReturned = true;
            break;
        }
    }
    if (!$anyItemReturned) $errors[] = "At least one item must be returned.";

    if (empty($errors)) {
        try {
            // Generate Case Number
            $prefix = ($case_type === 'Refusal') ? 'REF-' : 'RET-';
            $case_number = $prefix . date('Ymd-His');
            
            $pdo->beginTransaction();

            // Insert Header
            $stmt = $pdo->prepare("INSERT INTO returns_complaints (case_number, order_id, customer_id, case_date, case_type, reason, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$case_number, $so_id, $sales_order['customer_id'], $case_date, $case_type, $reason, $notes]);
            $case_id = $pdo->lastInsertId();

            // Insert Items
            foreach ($items as $item_id => $qty) {
                if ($qty <= 0) continue;
                
                // Get product_id from order_item_id
                $stmt = $pdo->prepare("SELECT product_id FROM order_items WHERE item_id = ?");
                $stmt->execute([$item_id]);
                $product_id = $stmt->fetchColumn();

                $stmt = $pdo->prepare("INSERT INTO return_items (case_id, order_item_id, product_id, quantity_returned) VALUES (?, ?, ?, ?)");
                $stmt->execute([$case_id, $item_id, $product_id, $qty]);
            }

            $pdo->commit();
            header("Location: list_returns.php?msg=success");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Transaction failed: " . $e->getMessage();
        }
    }
}

// If no order is selected, fetch a list of eligible orders
$eligible_orders = [];
if (!$so_id) {
    $stmt = $pdo->query("SELECT so.order_id, so.order_number, c.company_name, so.order_date, so.status FROM sales_orders so JOIN customers c ON so.customer_id = c.customer_id WHERE so.status IN ('Shipped', 'Delivered') ORDER BY so.order_date DESC");
    $eligible_orders = $stmt->fetchAll();
}

require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold"><i class="bi bi-file-earmark-plus me-2 text-primary"></i>Log Return or Complaint</h4>
    <a href="list_returns.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger px-3 py-2 small mb-4">
    <ul class="mb-0">
        <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="form-card p-4 shadow-sm">
    <?php if (!$so_id): ?>
        <!-- Step 1: Select Order -->
        <h6 class="mb-3 text-muted fw-bold">Step 1: Select the Sales Order</h6>
        <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead class="table-light">
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($eligible_orders as $o): ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($o['order_number']) ?></td>
                        <td><?= htmlspecialchars($o['company_name']) ?></td>
                        <td><?= htmlspecialchars($o['order_date']) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= $o['status'] ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="?so_id=<?= $o['order_id'] ?>" class="btn btn-xs btn-primary py-0">Select</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <!-- Step 2: Fill Details -->
        <form method="POST">
            <input type="hidden" name="action" value="save_return">
            <input type="hidden" name="order_id" value="<?= $so_id ?>">
            
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded border border-info h-100">
                        <small class="text-muted d-block fw-bold mb-1">Related Document</small>
                        <h6 class="mb-1 fw-bold text-primary"><?= htmlspecialchars($sales_order['order_number']) ?></h6>
                        <div class="small"><?= htmlspecialchars($sales_order['company_name']) ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Case Date</label>
                            <input type="date" name="case_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Type</label>
                            <select name="case_type" class="form-select form-select-sm">
                                <option value="Return">Product Return</option>
                                <option value="Refusal">Delivery Refusal</option>
                                <option value="Complaint">Customer Complaint</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-12 mt-3">
                    <label class="form-label small fw-bold">Primary Reason</label>
                    <input type="text" name="reason" class="form-control" placeholder="e.g., Damaged item, Incorrect size, Quality issue...">
                </div>
            </div>

            <h6 class="mb-3 text-muted fw-bold">Line Items</h6>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th class="text-center">Shipped Qty</th>
                            <th class="text-center" style="width: 15%">Return Qty</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($item['product_name']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($item['product_code']) ?></small>
                            </td>
                            <td class="text-center"><?= number_format($item['quantity'], 3) ?></td>
                            <td>
                                <input type="number" name="items[<?= $item['item_id'] ?>]" 
                                       class="form-control form-control-sm text-center" 
                                       step="0.001" min="0" max="<?= $item['quantity'] ?>" 
                                       placeholder="0.000">
                            </td>
                            <td>
                                <input type="text" class="form-control form-control-sm" placeholder="Optional notes for this item...">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold">Management Notes (Internal)</label>
                <textarea name="notes" class="form-control" rows="3" placeholder="Provide extra context here..."></textarea>
            </div>

            <div class="text-end">
                <a href="add_return.php" class="btn btn-outline-secondary me-2">Clear / Back</a>
                <button type="submit" class="btn btn-primary px-5 shadow-sm">
                    <i class="bi bi-save2 me-2"></i> Save Case
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<style>
.btn-xs { padding: 4px 8px; font-size: 0.75rem; border-radius: 4px; }
</style>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
