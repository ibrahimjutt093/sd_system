<?php
/**
 * orders/create_order.php – Create or edit a sales order with multiple line items
 */
require_once __DIR__ . '/../config/db.php';

$editId = (int)($_GET['edit'] ?? 0);
$order  = null;
$items  = [];

// Load existing order for editing
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM sales_orders WHERE order_id = ? AND status='Draft'");
    $stmt->execute([$editId]);
    $order = $stmt->fetch();
    if ($order) {
        $iStmt = $pdo->prepare("SELECT oi.*, p.product_name, p.product_code FROM order_items oi
                                JOIN products p ON p.product_id = oi.product_id WHERE oi.order_id = ?");
        $iStmt->execute([$editId]);
        $items = $iStmt->fetchAll();
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerId      = (int)$_POST['customer_id'];
    $orderDate       = trim($_POST['order_date']);
    $deliveryDate    = trim($_POST['delivery_date']);
    $shippingAddress = trim($_POST['shipping_address']);
    $notes           = trim($_POST['notes']);
    $status          = $_POST['order_status'] ?? 'Draft';
    $productIds      = $_POST['product_id']   ?? [];
    $quantities      = $_POST['quantity']      ?? [];
    $unitPrices      = $_POST['unit_price']    ?? [];
    $taxRates        = $_POST['tax_rate']      ?? [];
    $discountPcts    = $_POST['discount_pct']  ?? [];

    if (!$customerId) $errors[] = 'Please select a customer.';
    if (!$orderDate)  $errors[] = 'Order date is required.';
    if (empty($productIds)) $errors[] = 'Add at least one product line.';

    if (empty($errors)) {
        // Calculate totals
        $subtotal  = 0; $taxTotal = 0; $discTotal = 0;
        $lineItems = [];
        foreach ($productIds as $idx => $pid) {
            $pid  = (int)$pid;
            $qty  = (float)($quantities[$idx]   ?? 0);
            $up   = (float)($unitPrices[$idx]   ?? 0);
            $tr   = (float)($taxRates[$idx]     ?? 0);
            $dp   = (float)($discountPcts[$idx]  ?? 0);
            if ($pid > 0 && $qty > 0) {
                $lineBase  = $qty * $up;
                $disc      = $lineBase * $dp / 100;
                $taxAmt    = ($lineBase - $disc) * $tr / 100;
                $lineTotal = $lineBase - $disc + $taxAmt;
                $subtotal += $lineBase - $disc;
                $taxTotal += $taxAmt;
                $discTotal+= $disc;
                $lineItems[] = [$pid, $qty, $up, $tr, $taxAmt, $dp, $lineTotal];
            }
        }
        $grandTotal = $subtotal + $taxTotal;

        $pdo->beginTransaction();
        try {
            if ($editId && $order) {
                // Update existing
                $pdo->prepare("UPDATE sales_orders SET customer_id=?,order_date=?,delivery_date=?,
                    shipping_address=?,subtotal=?,tax_amount=?,discount_amount=?,total_amount=?,status=?,notes=?
                    WHERE order_id=?")->execute([
                    $customerId,$orderDate,$deliveryDate ?: null,$shippingAddress,
                    $subtotal,$taxTotal,$discTotal,$grandTotal,$status,$notes,$editId
                ]);
                $pdo->prepare("DELETE FROM order_items WHERE order_id=?")->execute([$editId]);
                $orderId = $editId;
            } else {
                $orderNum = 'SO-' . date('Y') . '-' . str_pad(
                    ($pdo->query("SELECT COUNT(*)+1 FROM sales_orders")->fetchColumn()), 4, '0', STR_PAD_LEFT
                );
                $pdo->prepare("INSERT INTO sales_orders
                    (order_number,customer_id,order_date,delivery_date,shipping_address,
                     subtotal,tax_amount,discount_amount,total_amount,status,notes)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)")->execute([
                    $orderNum,$customerId,$orderDate,$deliveryDate ?: null,$shippingAddress,
                    $subtotal,$taxTotal,$discTotal,$grandTotal,$status,$notes
                ]);
                $orderId = (int)$pdo->lastInsertId();
            }
            // Insert line items
            $iStmt = $pdo->prepare("INSERT INTO order_items
                (order_id,product_id,quantity,unit_price,tax_rate,tax_amount,discount_pct,line_total)
                VALUES (?,?,?,?,?,?,?,?)");
            foreach ($lineItems as $li) {
                $iStmt->execute(array_merge([$orderId], $li));
            }
            $pdo->commit();
            header("Location: view_order.php?id={$orderId}&saved=1");
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

// Dropdown data
$customers = $pdo->query("SELECT customer_id, customer_code, company_name, address FROM customers WHERE status='Active' ORDER BY company_name")->fetchAll();
$products  = $pdo->query("SELECT product_id, product_code, product_name, unit_price, tax_rate FROM products WHERE status='Active' ORDER BY product_name")->fetchAll();

$rootPath  = '../';
$pageTitle = $editId ? 'Edit Sales Order' : 'Create Sales Order';
require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-cart-plus-fill text-primary me-2"></i><?= $pageTitle ?></h5>
    <a href="order_list.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="POST" id="orderForm">
<div class="form-card mb-3">
    <h6 class="fw-bold border-bottom pb-2 mb-3">Order Header</h6>
    <div class="row g-3">
        <div class="col-md-5">
            <label class="form-label">Customer <span class="text-danger">*</span></label>
            <select name="customer_id" class="form-select" id="customerSelect" required>
                <option value="">-- Select Customer --</option>
                <?php foreach ($customers as $c): ?>
                <option value="<?= $c['customer_id'] ?>"
                        data-address="<?= htmlspecialchars($c['address'],ENT_QUOTES) ?>"
                    <?= ($order['customer_id'] ?? (int)($_POST['customer_id'] ?? 0)) == $c['customer_id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['customer_code'] . ' – ' . $c['company_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Order Date <span class="text-danger">*</span></label>
            <input type="date" name="order_date" class="form-control" required
                   value="<?= htmlspecialchars($order['order_date'] ?? $_POST['order_date'] ?? date('Y-m-d')) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Delivery Date</label>
            <input type="date" name="delivery_date" class="form-control"
                   value="<?= htmlspecialchars($order['delivery_date'] ?? $_POST['delivery_date'] ?? '') ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select name="order_status" class="form-select">
                <?php foreach (['Draft','Confirmed','Processing'] as $s): ?>
                <option value="<?= $s ?>" <?= ($order['status'] ?? 'Draft')===$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-10">
            <label class="form-label">Shipping Address</label>
            <input type="text" name="shipping_address" id="shippingAddr" class="form-control"
                   value="<?= htmlspecialchars($order['shipping_address'] ?? $_POST['shipping_address'] ?? '') ?>">
        </div>
        <div class="col-12">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control" rows="2"><?= htmlspecialchars($order['notes'] ?? $_POST['notes'] ?? '') ?></textarea>
        </div>
    </div>
</div>

<!-- ── Line Items ─────────────────────────────────────────────────────────── -->
<div class="form-card mb-3">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
        <h6 class="fw-bold mb-0">Order Lines</h6>
        <button type="button" class="btn btn-sm btn-success" onclick="addLine()">
            <i class="bi bi-plus-lg me-1"></i>Add Line
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-sm" id="lineTable">
            <thead>
                <tr>
                    <th style="width:30%">Product</th>
                    <th style="width:10%">Qty</th>
                    <th style="width:12%">Unit Price</th>
                    <th style="width:8%">Tax %</th>
                    <th style="width:8%">Disc %</th>
                    <th style="width:12%">Tax Amt</th>
                    <th style="width:12%">Line Total</th>
                    <th style="width:8%" class="text-center">Del</th>
                </tr>
            </thead>
            <tbody id="lineBody">
                <!-- rows injected by JS -->
            </tbody>
        </table>
    </div>
    <!-- Totals -->
    <div class="row justify-content-end mt-2">
        <div class="col-md-4">
            <table class="table table-sm table-borderless mb-0">
                <tr><td class="text-muted">Subtotal:</td><td class="text-end fw-semibold" id="sumSubtotal">$0.00</td></tr>
                <tr><td class="text-muted">Tax:</td><td class="text-end" id="sumTax">$0.00</td></tr>
                <tr><td class="text-muted">Discount:</td><td class="text-end text-danger" id="sumDiscount">-$0.00</td></tr>
                <tr class="border-top"><td class="fw-bold">Grand Total:</td><td class="text-end fw-bold text-primary fs-6" id="sumTotal">$0.00</td></tr>
            </table>
        </div>
    </div>
</div>

<div class="text-end">
    <a href="order_list.php" class="btn btn-outline-secondary me-2">Cancel</a>
    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i><?= $editId ? 'Update Order' : 'Save Order' ?></button>
</div>
</form>

<!-- Product data for JS -->
<script>
const PRODUCTS = <?= json_encode(array_column($products, null, 'product_id')) ?>;
const EXISTING_LINES = <?= json_encode(array_map(function($it) {
    return [
        'product_id' => $it['product_id'],
        'quantity'   => $it['quantity'],
        'unit_price' => $it['unit_price'],
        'tax_rate'   => $it['tax_rate'],
        'discount_pct'=> $it['discount_pct'],
    ];
}, $items)) ?>;

let lineCount = 0;

function addLine(data = {}) {
    lineCount++;
    const row = document.createElement('tr');
    row.id = 'line-' + lineCount;
    row.innerHTML = `
        <td>
            <select name="product_id[]" class="form-select form-select-sm" onchange="productChanged(this, '${lineCount}')">
                <option value="">-- Select --</option>
                ${Object.values(PRODUCTS).map(p =>
                    `<option value="${p.product_id}"
                        data-price="${p.unit_price}" data-tax="${p.tax_rate}"
                        ${data.product_id == p.product_id ? 'selected' : ''}>
                     ${p.product_code} – ${p.product_name}
                     </option>`
                ).join('')}
            </select>
        </td>
        <td><input type="number" name="quantity[]" class="form-control form-control-sm" min="0.001" step="0.001"
             value="${data.quantity ?? 1}" onchange="calcLine('${lineCount}')"></td>
        <td><input type="number" name="unit_price[]" id="up-${lineCount}" class="form-control form-control-sm" min="0" step="0.01"
             value="${data.unit_price ?? ''}" onchange="calcLine('${lineCount}')"></td>
        <td><input type="number" name="tax_rate[]" id="tr-${lineCount}" class="form-control form-control-sm" min="0" step="0.01"
             value="${data.tax_rate ?? 0}" onchange="calcLine('${lineCount}')"></td>
        <td><input type="number" name="discount_pct[]" class="form-control form-control-sm" min="0" max="100" step="0.01"
             value="${data.discount_pct ?? 0}" onchange="calcLine('${lineCount}')"></td>
        <td><input type="text" id="taxamt-${lineCount}" class="form-control form-control-sm bg-light" readonly value="0.00"></td>
        <td><input type="text" id="lt-${lineCount}" class="form-control form-control-sm bg-light fw-bold" readonly value="0.00"></td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLine('${lineCount}')">
                <i class="bi bi-trash"></i>
            </button>
        </td>`;
    document.getElementById('lineBody').appendChild(row);
    if (data.product_id) calcLine(lineCount);
}

function productChanged(sel, lid) {
    const opt = sel.options[sel.selectedIndex];
    if (opt.value) {
        document.getElementById('up-' + lid).value = parseFloat(opt.dataset.price).toFixed(2);
        document.getElementById('tr-' + lid).value = parseFloat(opt.dataset.tax).toFixed(2);
    }
    calcLine(lid);
}

function calcLine(lid) {
    const row   = document.getElementById('line-' + lid);
    const qty   = parseFloat(row.querySelector('[name="quantity[]"]').value)  || 0;
    const up    = parseFloat(row.querySelector('[name="unit_price[]"]').value) || 0;
    const tr    = parseFloat(row.querySelector('[name="tax_rate[]"]').value)   || 0;
    const dp    = parseFloat(row.querySelector('[name="discount_pct[]"]').value)|| 0;
    const base  = qty * up;
    const disc  = base * dp / 100;
    const taxA  = (base - disc) * tr / 100;
    const total = base - disc + taxA;
    document.getElementById('taxamt-' + lid).value = taxA.toFixed(2);
    document.getElementById('lt-' + lid).value     = total.toFixed(2);
    updateTotals();
}

function removeLine(lid) {
    document.getElementById('line-' + lid).remove();
    updateTotals();
}

function updateTotals() {
    let sub = 0, tax = 0, disc = 0;
    document.querySelectorAll('#lineBody tr').forEach(row => {
        const qty  = parseFloat(row.querySelector('[name="quantity[]"]')?.value)   || 0;
        const up   = parseFloat(row.querySelector('[name="unit_price[]"]')?.value) || 0;
        const tr   = parseFloat(row.querySelector('[name="tax_rate[]"]')?.value)   || 0;
        const dp   = parseFloat(row.querySelector('[name="discount_pct[]"]')?.value)|| 0;
        const base = qty * up;
        const d    = base * dp / 100;
        const t    = (base - d) * tr / 100;
        sub  += base - d;
        tax  += t;
        disc += d;
    });
    document.getElementById('sumSubtotal').textContent = '$' + sub.toFixed(2);
    document.getElementById('sumTax').textContent      = '$' + tax.toFixed(2);
    document.getElementById('sumDiscount').textContent = '-$' + disc.toFixed(2);
    document.getElementById('sumTotal').textContent    = '$' + (sub + tax).toFixed(2);
}

// Auto-fill shipping address from customer
document.getElementById('customerSelect').addEventListener('change', function() {
    const addr = this.options[this.selectedIndex].dataset.address;
    if (addr) document.getElementById('shippingAddr').value = addr;
});

// Pre-populate existing lines on edit
window.addEventListener('DOMContentLoaded', () => {
    if (EXISTING_LINES.length > 0) {
        EXISTING_LINES.forEach(li => addLine(li));
    } else {
        addLine(); // start with one blank line
    }
});
</script>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
