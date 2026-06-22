<?php
/**
 * invoices/invoice.php – Invoice / Billing management
 */
require_once __DIR__ . '/../config/db.php';

$action = $_GET['action'] ?? 'list';
$viewId = (int)($_GET['view'] ?? 0);
$createFromOrder = (int)($_GET['create'] ?? 0);

// ── Create invoice from order ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_invoice'])) {
    $orderId     = (int)$_POST['order_id'];
    $invoiceType = $_POST['invoice_type'];
    $invoiceDate = trim($_POST['invoice_date']);
    $dueDate     = trim($_POST['due_date']);
    $notes       = trim($_POST['notes']);

    // Load order totals
    $orderRow = $pdo->prepare("SELECT * FROM sales_orders WHERE order_id=?");
    $orderRow->execute([$orderId]);
    $ord = $orderRow->fetch();

    if ($ord) {
        $invNum = ($invoiceType === 'Invoice' ? 'INV' : ($invoiceType === 'Credit Note' ? 'CN' : 'DN'))
                  . '-' . date('Y') . '-'
                  . str_pad($pdo->query("SELECT COUNT(*)+1 FROM invoices")->fetchColumn(), 4, '0', STR_PAD_LEFT);

        $pdo->prepare("INSERT INTO invoices
            (invoice_number,order_id,customer_id,invoice_date,due_date,subtotal,tax_amount,
             discount_amount,total_amount,paid_amount,payment_status,invoice_type,notes)
            VALUES (?,?,?,?,?,?,?,?,?,0,'Unpaid',?,?)")
            ->execute([
                $invNum, $orderId, $ord['customer_id'], $invoiceDate, $dueDate ?: null,
                $ord['subtotal'], $ord['tax_amount'], $ord['discount_amount'],
                $ord['total_amount'], $invoiceType, $notes
            ]);
        $newInvId = $pdo->lastInsertId();
        $successMsg = "Invoice $invNum created.";
        $viewId = (int)$newInvId;
        $action = 'view';
    }
}

// ── Record payment ─────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_payment'])) {
    $invId  = (int)$_POST['invoice_id'];
    $amount = (float)$_POST['payment_amount'];
    $method = $_POST['payment_method'];
    $refNum = trim($_POST['reference']);
    $payDate= trim($_POST['payment_date']);

    // Insert payment
    $pdo->prepare("INSERT INTO payments (invoice_id,payment_date,amount,payment_method,reference)
                   VALUES (?,?,?,?,?)")->execute([$invId,$payDate,$amount,$method,$refNum]);

    // Update paid_amount and payment_status on invoice
    $invRow = $pdo->prepare("SELECT total_amount,paid_amount FROM invoices WHERE invoice_id=?");
    $invRow->execute([$invId]);
    $inv = $invRow->fetch();
    $newPaid = $inv['paid_amount'] + $amount;
    $pStatus = 'Partial';
    if ($newPaid >= $inv['total_amount']) $pStatus = 'Paid';

    $pdo->prepare("UPDATE invoices SET paid_amount=?,payment_status=? WHERE invoice_id=?")
        ->execute([$newPaid, $pStatus, $invId]);

    $successMsg = "Payment of $" . number_format($amount,2) . " recorded.";
    $viewId = $invId;
    $action = 'view';
}

// ── Load invoice for viewing ───────────────────────────────────────────────
$invoice = null; $invoiceItems = []; $invoicePayments = [];
if ($action === 'view' && $viewId) {
    $stmt = $pdo->prepare(
        "SELECT inv.*, so.order_number, c.company_name, c.address, c.city, c.state, c.country, c.postal_code
         FROM invoices inv
         JOIN sales_orders so ON so.order_id = inv.order_id
         JOIN customers c ON c.customer_id = inv.customer_id
         WHERE inv.invoice_id = ?"
    );
    $stmt->execute([$viewId]);
    $invoice = $stmt->fetch();

    if ($invoice) {
        $iStmt = $pdo->prepare(
            "SELECT oi.*, p.product_code, p.product_name, p.unit_of_measure
             FROM order_items oi JOIN products p ON p.product_id = oi.product_id
             WHERE oi.order_id = ?"
        );
        $iStmt->execute([$invoice['order_id']]);
        $invoiceItems = $iStmt->fetchAll();

        $pStmt = $pdo->prepare("SELECT * FROM payments WHERE invoice_id=? ORDER BY payment_date");
        $pStmt->execute([$viewId]);
        $invoicePayments = $pStmt->fetchAll();
    }
}

// Pre-fill from order when creating
$preOrder = null;
if ($createFromOrder) {
    $stmt = $pdo->prepare("SELECT so.*, c.company_name FROM sales_orders so
                           JOIN customers c ON c.customer_id = so.customer_id
                           WHERE so.order_id = ?");
    $stmt->execute([$createFromOrder]);
    $preOrder = $stmt->fetch();
    $action = 'create';
}

// Invoice list
$invoices = $pdo->query(
    "SELECT inv.*, c.company_name, so.order_number
     FROM invoices inv
     JOIN customers c ON c.customer_id = inv.customer_id
     JOIN sales_orders so ON so.order_id = inv.order_id
     ORDER BY inv.created_at DESC"
)->fetchAll();

$payStatusColors = ['Unpaid'=>'danger','Partial'=>'warning','Paid'=>'success','Overdue'=>'dark'];

$rootPath  = '../';
$pageTitle = 'Billing / Invoices';
require_once __DIR__ . '/../includes/layout.php';
?>

<?php if (!empty($successMsg)): ?>
<div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($successMsg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Billing / Invoices</h5>
    <a href="?action=create" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New Invoice</a>
</div>

<!-- Create Invoice Form -->
<?php if ($action === 'create'): ?>
<div class="form-card mb-3">
    <h6 class="fw-bold border-bottom pb-2 mb-3">Create Invoice</h6>
    <form method="POST">
        <input type="hidden" name="save_invoice" value="1">
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Sales Order <span class="text-danger">*</span></label>
                <?php if ($preOrder): ?>
                    <input type="hidden" name="order_id" value="<?= $preOrder['order_id'] ?>">
                    <input type="text" class="form-control bg-light" readonly
                           value="<?= htmlspecialchars($preOrder['order_number'] . ' – ' . $preOrder['company_name']) ?>">
                <?php else: ?>
                <select name="order_id" class="form-select" required>
                    <option value="">-- Select Confirmed Order --</option>
                    <?php
                    $eligOrders = $pdo->query(
                        "SELECT so.order_id, so.order_number, c.company_name
                         FROM sales_orders so JOIN customers c ON c.customer_id = so.customer_id
                         WHERE so.status IN ('Confirmed','Processing','Shipped','Delivered')
                         ORDER BY so.order_date DESC"
                    )->fetchAll();
                    foreach ($eligOrders as $o):
                    ?>
                    <option value="<?= $o['order_id'] ?>"><?= htmlspecialchars($o['order_number'] . ' – ' . $o['company_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
            </div>
            <div class="col-md-3">
                <label class="form-label">Invoice Type</label>
                <select name="invoice_type" class="form-select">
                    <option>Invoice</option>
                    <option>Credit Note</option>
                    <option>Debit Note</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Invoice Date</label>
                <input type="date" name="invoice_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Due Date</label>
                <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="2"></textarea>
            </div>
            <div class="col-12 text-end">
                <a href="invoice.php" class="btn btn-outline-secondary me-2">Cancel</a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Generate Invoice</button>
            </div>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- View Invoice -->
<?php if ($action === 'view' && $invoice): ?>
<div class="form-card mb-3" id="invoicePrint">
    <div class="row mb-3">
        <div class="col-md-6">
            <h4 class="text-primary fw-bold"><?= htmlspecialchars($invoice['invoice_type']) ?></h4>
            <p class="mb-1"><strong>Number:</strong> <?= htmlspecialchars($invoice['invoice_number']) ?></p>
            <p class="mb-1"><strong>Date:</strong> <?= $invoice['invoice_date'] ?></p>
            <p class="mb-0"><strong>Due Date:</strong> <?= $invoice['due_date'] ?? '–' ?></p>
        </div>
        <div class="col-md-6 text-md-end">
            <h5 class="fw-bold"><?= htmlspecialchars($invoice['company_name']) ?></h5>
            <p class="text-muted small mb-0">
                <?= htmlspecialchars($invoice['address'] ?? '') ?><br>
                <?= htmlspecialchars($invoice['city'] ?? '') ?>
                <?php if ($invoice['state']): ?>, <?= htmlspecialchars($invoice['state']) ?><?php endif; ?>
                <?= htmlspecialchars($invoice['postal_code'] ?? '') ?><br>
                <?= htmlspecialchars($invoice['country'] ?? '') ?>
            </p>
        </div>
    </div>

    <div class="table-responsive mb-3">
        <table class="table table-sm">
            <thead>
                <tr><th>#</th><th>Product</th><th class="text-end">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Tax</th><th class="text-end">Total</th></tr>
            </thead>
            <tbody>
            <?php foreach ($invoiceItems as $i => $li): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= htmlspecialchars($li['product_name']) ?></td>
                <td class="text-end"><?= number_format($li['quantity'],3) ?> <?= $li['unit_of_measure'] ?></td>
                <td class="text-end">$<?= number_format($li['unit_price'],2) ?></td>
                <td class="text-end">$<?= number_format($li['tax_amount'],2) ?></td>
                <td class="text-end fw-semibold">$<?= number_format($li['line_total'],2) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light">
                <tr><td colspan="5" class="text-end">Subtotal</td><td class="text-end fw-semibold">$<?= number_format($invoice['subtotal'],2) ?></td></tr>
                <tr><td colspan="5" class="text-end">Tax</td><td class="text-end">$<?= number_format($invoice['tax_amount'],2) ?></td></tr>
                <tr><td colspan="5" class="text-end fw-bold">Total</td><td class="text-end fw-bold text-primary">$<?= number_format($invoice['total_amount'],2) ?></td></tr>
                <tr><td colspan="5" class="text-end">Paid</td><td class="text-end text-success">$<?= number_format($invoice['paid_amount'],2) ?></td></tr>
                <tr><td colspan="5" class="text-end fw-bold">Balance Due</td>
                    <td class="text-end fw-bold text-danger">$<?= number_format(max(0,$invoice['total_amount']-$invoice['paid_amount']),2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-2">
        <div>
            <span class="badge bg-<?= $payStatusColors[$invoice['payment_status']] ?? 'secondary' ?> fs-6 px-3 py-2">
                <?= $invoice['payment_status'] ?>
            </span>
        </div>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
    </div>
</div>

<!-- Payment History -->
<?php if (!empty($invoicePayments)): ?>
<div class="table-card mb-3">
    <div class="card-header fw-bold"><i class="bi bi-cash-stack me-2 text-success"></i>Payment History</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th></tr></thead>
            <tbody>
            <?php foreach ($invoicePayments as $p): ?>
                <tr>
                    <td><?= $p['payment_date'] ?></td>
                    <td class="text-success fw-semibold">$<?= number_format($p['amount'],2) ?></td>
                    <td><?= $p['payment_method'] ?></td>
                    <td><?= htmlspecialchars($p['reference'] ?? '–') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Record Payment -->
<?php if ($invoice['payment_status'] !== 'Paid'): ?>
<div class="form-card mb-3">
    <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="bi bi-plus-circle me-2 text-success"></i>Record Payment</h6>
    <form method="POST">
        <input type="hidden" name="record_payment" value="1">
        <input type="hidden" name="invoice_id" value="<?= $invoice['invoice_id'] ?>">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Payment Date</label>
                <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Amount ($)</label>
                <input type="number" name="payment_amount" class="form-control" min="0.01" step="0.01"
                       value="<?= number_format(max(0,$invoice['total_amount']-$invoice['paid_amount']),2) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Method</label>
                <select name="payment_method" class="form-select">
                    <option>Bank Transfer</option><option>Cash</option>
                    <option>Check</option><option>Credit Card</option><option>Other</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Reference</label>
                <input type="text" name="reference" class="form-control">
            </div>
            <div class="col-12 text-end">
                <button type="submit" class="btn btn-success px-4"><i class="bi bi-save me-1"></i>Record Payment</button>
            </div>
        </div>
    </form>
</div>
<?php endif; ?>
<a href="invoice.php" class="btn btn-outline-secondary btn-sm mb-3"><i class="bi bi-arrow-left me-1"></i>Back to Invoices</a>
<?php endif; ?>

<!-- Invoice List -->
<?php if ($action === 'list' || $action === 'create'): ?>
<div class="table-card">
    <div class="card-header fw-bold"><i class="bi bi-list-ul me-2 text-primary"></i>Invoice List</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Invoice #</th><th>Type</th><th>Order #</th><th>Customer</th><th>Date</th><th>Due Date</th><th>Total</th><th>Paid</th><th>Status</th><th class="text-center">View</th></tr>
            </thead>
            <tbody>
            <?php if (empty($invoices)): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">No invoices yet.</td></tr>
            <?php else: ?>
            <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($inv['invoice_number']) ?></td>
                    <td><span class="badge bg-secondary small"><?= $inv['invoice_type'] ?></span></td>
                    <td><?= htmlspecialchars($inv['order_number']) ?></td>
                    <td><?= htmlspecialchars($inv['company_name']) ?></td>
                    <td><?= $inv['invoice_date'] ?></td>
                    <td><?= $inv['due_date'] ?? '–' ?></td>
                    <td class="fw-semibold">$<?= number_format($inv['total_amount'],2) ?></td>
                    <td class="text-success">$<?= number_format($inv['paid_amount'],2) ?></td>
                    <td><span class="badge bg-<?= $payStatusColors[$inv['payment_status']] ?? 'secondary' ?> badge-status"><?= $inv['payment_status'] ?></span></td>
                    <td class="text-center">
                        <a href="?action=view&view=<?= $inv['invoice_id'] ?>" class="btn btn-sm btn-outline-info"><i class="bi bi-eye"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<style>
@media print {
    #sidebar, #topbar, .btn, .alert, form { display: none !important; }
    #main-content { margin: 0 !important; padding: 0 !important; }
    #invoicePrint { box-shadow: none !important; }
}
</style>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
