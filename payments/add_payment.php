<?php
/**
 * payments/add_payment.php – Log a new customer payment
 */
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Record Payment';
$rootPath  = '../';
$errors    = [];

$newCode = generateNumber($pdo, 'payments', 'payment_code', 'PAY-');
$customers = $pdo->query("SELECT customer_id, company_name FROM customers WHERE status='Active' ORDER BY company_name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code   = trim($_POST['payment_code'] ?? '');
    $date   = trim($_POST['payment_date'] ?? date('Y-m-d'));
    $cid    = (int)($_POST['customer_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $method = trim($_POST['payment_method'] ?? 'Bank Transfer');
    $notes  = trim($_POST['notes'] ?? '');
    
    if (empty($code))   $errors[] = "Receipt/Payment Code required.";
    if (empty($date))   $errors[] = "Date required.";
    if (!$cid)          $errors[] = "You must select a legitimate Customer from the CRM.";
    if ($amount <= 0)   $errors[] = "Amount must be greater than exactly zero.";
    
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM payments WHERE payment_code = ?");
        $chk->execute([$code]);
        if ($chk->fetchColumn()) $errors[] = 'Payment Code is already in use permanently.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO payments (payment_code, payment_date, customer_id, amount, payment_method, notes) VALUES (?,?,?,?,?,?)");
        $stmt->execute([$code, $date, $cid, $amount, $method, $notes]);
        header('Location: list_payments.php?msg=added');
        exit;
    }
}

require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-plus-circle-fill text-primary me-2"></i>Log Incoming Payment</h5>
    <a href="list_payments.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to Ledger</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger shadow-sm border-0"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="form-card mx-auto" style="max-width: 650px;">
    <form method="POST">
        <h6 class="fw-bold mb-3 border-bottom pb-2">Receipt Core Details</h6>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label text-muted small fw-bold">Receipt/Payment Code <span class="text-danger">*</span></label>
                <input type="text" name="payment_code" class="form-control bg-light" value="<?= htmlspecialchars($_POST['payment_code'] ?? $newCode) ?>" required readonly>
            </div>
            
            <div class="col-md-6">
                <label class="form-label text-muted small fw-bold">Date Received <span class="text-danger">*</span></label>
                <input type="date" name="payment_date" class="form-control fw-medium" value="<?= htmlspecialchars($_POST['payment_date'] ?? date('Y-m-d')) ?>" required>
            </div>
            
            <div class="col-12 mt-4">
                <label class="form-label text-muted small fw-bold">Select Valid Customer <span class="text-danger">*</span></label>
                <select name="customer_id" class="form-select form-select-lg shadow-sm" required>
                    <option value="">-- Choose Account --</option>
                    <?php foreach ($customers as $c): ?>
                    <option value="<?= $c['customer_id'] ?>" <?= (($_POST['customer_id'] ?? '') == $c['customer_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['company_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-6 mt-4">
                <label class="form-label text-muted small fw-bold">Exact Payment Amount <span class="text-danger">*</span></label>
                <div class="input-group input-group-lg shadow-sm">
                    <span class="input-group-text bg-success text-white border-success">$</span>
                    <input type="number" step="0.01" name="amount" class="form-control border-success text-success fw-bold fs-5" required placeholder="0.00" value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>">
                </div>
            </div>
            
            <div class="col-md-6 mt-4">
                <label class="form-label text-muted small fw-bold">Method of Transference <span class="text-danger">*</span></label>
                <select name="payment_method" class="form-select border-0 shadow-sm" style="background-color: #f1f3f5; font-size:1.1rem; height:48px;" required>
                    <?php 
                    $mth = ['Bank Transfer', 'Credit Card', 'Check', 'Cash', 'Other'];
                    foreach ($mth as $m): 
                    ?>
                        <option value="<?= $m ?>" <?= (($_POST['payment_method'] ?? 'Bank Transfer') === $m) ? 'selected' : '' ?>><?= $m ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-12 mt-4">
                <label class="form-label text-muted small fw-bold">Internal Ledger Notes</label>
                <textarea name="notes" class="form-control bg-light" rows="3" placeholder="Reference Tracking ID"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
            </div>
            
            <div class="col-12 text-end mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-success btn-lg px-5 shadow-sm rounded-pill fw-bold"><i class="bi bi-send-check me-2"></i>Lock Transaction</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
