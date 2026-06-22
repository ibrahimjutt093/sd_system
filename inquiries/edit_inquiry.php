<?php
/*
 * inquiries/edit_inquiry.php - Edit inquiry details (code/date/sender/subject/message) + optional status
 */
require_once __DIR__ . '/../config/db.php';


$pageTitle = 'Edit Inquiry';
$rootPath  = '../';
$errors    = [];

// ── Identify Inquiry ───────────────────────────────────────────────────────
$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: list_inquiries.php');
    exit;
}

// Load inquiry for defaults
$stmt = $pdo->prepare(
    "SELECT i.*, c.company_name AS linked_customer
     FROM inquiries i 
     LEFT JOIN customers c ON c.customer_id = i.customer_id 
     WHERE i.inquiry_id = ?"
);
$stmt->execute([$id]);
$inquiry = $stmt->fetch();

if (!$inquiry) {
    die("<div style='padding:50px;font-family:sans-serif;'><h3>Record 404</h3><p>Could not locate inquiry reference.</p></div>");
}

// Customers list for dropdown
$customers = $pdo->query(
    "SELECT customer_id, company_name 
     FROM customers 
     WHERE status='Active' 
     ORDER BY company_name ASC"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect & sanitize POST data
    $code  = trim($_POST['inquiry_code'] ?? '');
    $date  = trim($_POST['inquiry_date'] ?? '');
    $sub   = trim($_POST['subject'] ?? '');
    $msg   = trim($_POST['message'] ?? '');

    // Sender: either link to existing customer or standalone prospect name
    $cid   = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
    $cname = trim($_POST['customer_name'] ?? '');

    // Optional: allow editing status too
    $newStatus = $_POST['status'] ?? $inquiry['status'];
    $validStatuses = ['New', 'In Progress', 'Resolved', 'Closed'];

    // Basic validations
    if (empty($code)) $errors[] = "Inquiry Code is strictly required.";
    if (empty($date)) $errors[] = "Inquiry Date is required.";
    if (empty($sub))  $errors[] = "Subject is required.";
    if (empty($cid) && empty($cname)) $errors[] = "Provide either an existing Customer or a Lead Name.";

    // Unique inquiry code check (exclude current inquiry id)
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM inquiries WHERE inquiry_code = ? AND inquiry_id != ?");
        $chk->execute([$code, $id]);
        if ($chk->fetchColumn()) $errors[] = 'Inquiry code already exists in the database.';
    }

    // Status bounds protection
    if (!in_array($newStatus, $validStatuses, true)) {
        $errors[] = "Invalid status selected.";
    }

    if (empty($errors)) {
        $update = $pdo->prepare(
            "UPDATE inquiries
             SET inquiry_code = ?,
                 inquiry_date = ?,
                 customer_id = ?,
                 customer_name = ?,
                 subject = ?,
                 message = ?,
                 status = ?
             WHERE inquiry_id = ?"
        );
        $update->execute([
            $code,
            $date,
            $cid,
            $cname,
            $sub,
            $msg,
            $newStatus,
            $id
        ]);

        header('Location: view_inquiry.php?id=' . $id . '&msg=updated');
        exit;
    }
}

// Values to repopulate on validation errors
$val = function ($key, $default = '') use ($inquiry) {
    return htmlspecialchars($_POST[$key] ?? ($inquiry[$key] ?? $default));
};

require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold">
        <i class="bi bi-pencil-square text-primary me-2"></i>Edit Inquiry
    </h5>
    <a href="view_inquiry.php?id=<?= (int)$id ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger shadow-sm border-0">
    <ul class="mb-0">
        <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="form-card">
    <form method="POST">
        <div class="row g-3">

            <div class="col-md-4">
                <label class="form-label text-muted small">
                    Inquiry Code <span class="text-danger">*</span>
                </label>
                <input type="text" name="inquiry_code" class="form-control"
                       value="<?= $val('inquiry_code') ?>" required>
            </div>

            <div class="col-md-4">
                <label class="form-label text-muted small">
                    Inquiry Date <span class="text-danger">*</span>
                </label>
                <input type="date" name="inquiry_date" class="form-control"
                       value="<?= $val('inquiry_date') ?>" required>
            </div>

            <div class="col-md-4">
                <label class="form-label text-muted small">Status</label>
                <select name="status" class="form-select">
                    <?php
                    $validStatuses = ['New', 'In Progress', 'Resolved', 'Closed'];
                    $currentStatus = $_POST['status'] ?? $inquiry['status'];
                    foreach ($validStatuses as $s):
                    ?>
                        <option value="<?= htmlspecialchars($s) ?>" <?= ($currentStatus === $s) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12"><div class="section-divider"></div></div>

            <h6 class="fw-bold mb-1">Sender Information</h6>

            <div class="col-md-6">
                <label class="form-label text-muted small">Link to Existing Customer</label>
                <select name="customer_id" class="form-select">
                    <option value="">-- Standalone Prospect / Not Listed --</option>
                    <?php
                    $selectedCid = $_POST['customer_id'] ?? ($inquiry['customer_id'] ?? '');
                    foreach ($customers as $c):
                    ?>
                        <option value="<?= (int)$c['customer_id'] ?>"
                            <?= ((string)$selectedCid === (string)$c['customer_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['company_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label text-muted small">OR Prospect Name</label>
                <input type="text" name="customer_name" class="form-control"
                       placeholder="If not an existing customer..."
                       value="<?= $val('customer_name') ?>">
            </div>

            <div class="col-12"><div class="section-divider"></div></div>

            <h6 class="fw-bold mb-1">Inquiry Details</h6>

            <div class="col-12">
                <label class="form-label text-muted small">
                    Subject <span class="text-danger">*</span>
                </label>
                <input type="text" name="subject" class="form-control" required
                       value="<?= $val('subject') ?>" placeholder="Question about pricing...">
            </div>

            <div class="col-12">
                <label class="form-label text-muted small">Full Message Payload</label>
                <textarea name="message" class="form-control" rows="6"
                          placeholder="Customer asked..."><?= $val('message') ?></textarea>
            </div>

            <div class="col-12 text-end mt-4">
                <a href="view_inquiry.php?id=<?= (int)$id ?>" class="btn btn-outline-secondary me-2">
                    Cancel
                </a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save2 me-1"></i>Save Changes
                </button>
            </div>

        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>

