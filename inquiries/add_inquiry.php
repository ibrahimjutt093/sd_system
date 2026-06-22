<?php
/**
 * inquiries/add_inquiry.php – Log a new inquiry
 */
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Log Inquiry';
$rootPath  = '../';
$errors    = [];

// Generate automated Inquiry Code
$newCode = generateNumber($pdo, 'inquiries', 'inquiry_code', 'INQ-');
$customers = $pdo->query("SELECT customer_id, company_name FROM customers WHERE status='Active' ORDER BY company_name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect & sanitize POST data
    $code  = trim($_POST['inquiry_code'] ?? '');
    $date  = trim($_POST['inquiry_date'] ?? date('Y-m-d'));
    
    // Distinguish between linked CRM customer vs standalone prospect 
    $cid   = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
    $cname = trim($_POST['customer_name'] ?? '');
    
    $sub   = trim($_POST['subject'] ?? '');
    $msg   = trim($_POST['message'] ?? '');
    
    if (empty($code)) $errors[] = "Inquiry Code is strictly required.";
    if (empty($date)) $errors[] = "Inquiry Date is required.";
    if (empty($sub))  $errors[] = "Subject is required.";
    if (empty($cid) && empty($cname)) {
        $errors[] = "You must provide either an existing Customer or a Lead Name.";
    }
    
    // Unique code check
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM inquiries WHERE inquiry_code = ?");
        $chk->execute([$code]);
        if ($chk->fetchColumn()) $errors[] = 'Inquiry code already exists in the database.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO inquiries (inquiry_code, inquiry_date, customer_id, customer_name, subject, message, status) VALUES (?,?,?,?,?,?,'New')");
        $stmt->execute([$code, $date, $cid, $cname, $sub, $msg]);
        
        header('Location: list_inquiries.php?msg=added');
        exit;
    }
}

require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5  class="mb-0 fw-bold"><i class="bi bi-chat-dots-fill text-primary me-2"></i>Log New Inquiry</h5>
    <a href="list_inquiries.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>

</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger shadow-sm border-0"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="form-card">
    <form method="POST">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label text-muted small">Inquiry Code <span class="text-danger">*</span></label>
                <input type="text" name="inquiry_code" class="form-control"
                       value="<?= htmlspecialchars($_POST['inquiry_code'] ?? $newCode) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label text-muted small">Inquiry Date <span class="text-danger">*</span></label>
                <input type="date" name="inquiry_date" class="form-control"
                       value="<?= htmlspecialchars($_POST['inquiry_date'] ?? date('Y-m-d')) ?>" required>
            </div>
            
            <div class="col-12"><div class="section-divider"></div></div>
            <h6 class="fw-bold mb-1">Sender Information</h6>
            
            <div class="col-md-6">
                <label class="form-label text-muted small">Link to Existing Customer</label>
                <select name="customer_id" class="form-select">
                    <option value="">-- Standalone Prospect / Not Listed --</option>
                    <?php foreach ($customers as $c): ?>
                    <option value="<?= $c['customer_id'] ?>" <?= (($_POST['customer_id'] ?? '') == $c['customer_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['company_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label text-muted small">OR Prospect Name</label>
                <input type="text" name="customer_name" class="form-control" placeholder="If not an existing customer..."
                       value="<?= htmlspecialchars($_POST['customer_name'] ?? '') ?>">
            </div>

            <div class="col-12"><div class="section-divider"></div></div>
            <h6 class="fw-bold mb-1">Inquiry Details</h6>

            <div class="col-12">
                <label class="form-label text-muted small">Subject <span class="text-danger">*</span></label>
                <input type="text" name="subject" class="form-control" required placeholder="Question about pricing..."
                       value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>">
            </div>
            
            <div class="col-12">
                <label class="form-label text-muted small">Full Message Payload</label>
                <textarea name="message" class="form-control" rows="5" placeholder="Customer asked..."><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
            </div>
            
            <div class="col-12 text-end mt-4">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Log Inquiry</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
