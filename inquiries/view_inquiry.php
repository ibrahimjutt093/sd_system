<?php
/**
 * inquiries/view_inquiry.php – Review detailed payloads & update CRM pipeline tracking status.
 */
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Review Inquiry Payload';
$rootPath  = '../';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: list_inquiries.php');
    exit;
}

// ── Process Manager Status Updates ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus = $_POST['status'] ?? 'New';
    
    // Protect status bounds strictly
    $valid = ['New', 'In Progress', 'Resolved', 'Closed'];
    if (in_array($newStatus, $valid)) {
        $stmt = $pdo->prepare("UPDATE inquiries SET status = ? WHERE inquiry_id = ?");
        $stmt->execute([$newStatus, $id]);
        header("Location: view_inquiry.php?id={$id}&msg=updated");
        exit;
    }
}

// ── Fetch the Exact Inquiry Payload ─────────────────────────────────────────
$stmt = $pdo->prepare(
    "SELECT i.*, c.company_name AS linked_customer, c.email AS linked_email
     FROM inquiries i 
     LEFT JOIN customers c ON c.customer_id = i.customer_id 
     WHERE i.inquiry_id = ?"
);
$stmt->execute([$id]);
$inquiry = $stmt->fetch();

if (!$inquiry) {
    die("<div style='padding:50px;font-family:sans-serif;'><h3>Record 404</h3><p>Could not locate inquiry reference.</p></div>");
}

require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="mb-0 fw-bold">
            <i class="bi bi-ticket-detailed text-primary me-2"></i>Inquiry Reference: <?= htmlspecialchars($inquiry['inquiry_code']) ?>
        </h5>
        <div class="text-muted small mt-1">
            <i class="bi bi-clock me-1"></i>Logged System Time: <?= htmlspecialchars($inquiry['created_at']) ?>
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="edit_inquiry.php?id=<?= (int)$inquiry['inquiry_id'] ?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a href="list_inquiries.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
    </div>
</div>


<?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <strong>Success!</strong> The pipeline status tracker has been updated.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <!-- ── SENDER DEMOGRAPHICS ───────────────────────────────────────────── -->
    <div class="col-md-5">
        <div class="card form-card h-100">
            <h6 class="fw-bold mb-3 border-bottom pb-2">Sender Architecture</h6>
            
            <div class="mb-3">
                <span class="text-muted small fw-bold d-block">Origin Label:</span>
                <?php if ($inquiry['customer_id']): ?>
                    <span class="fs-5 text-primary fw-bold"><i class="bi bi-building me-2"></i><?= htmlspecialchars($inquiry['linked_customer']) ?></span>
                    <span class="badge bg-light text-dark border ms-2">Registered Customer CRM</span>
                    <?php if ($inquiry['linked_email']): ?>
                        <div class="text-muted small mt-1"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($inquiry['linked_email']) ?></div>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="fs-5 text-dark fw-bold"><i class="bi bi-person-bounding-box me-2"></i><?= htmlspecialchars($inquiry['customer_name'] ?: 'Unknown Lead') ?></span>
                    <span class="badge bg-warning text-dark ms-2">Standalone Prospect</span>
                    <div class="text-muted small mt-1 fst-italic">This user lacks a registered CRM ID.</div>
                <?php endif; ?>
            </div>
            
            <div>
                <span class="text-muted small fw-bold d-block">Initial Request Date:</span>
                <span class="fw-medium text-dark"><i class="bi bi-calendar3 me-2 text-primary"></i><?= htmlspecialchars($inquiry['inquiry_date']) ?></span>
            </div>
        </div>
    </div>

    <!-- ── RAW MESSAGE PAYLOAD ───────────────────────────────────────────── -->
    <div class="col-md-7">
        <div class="card form-card shadow-sm border-primary h-100" style="border-width: 2px;">
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                <h6 class="fw-bold mb-0 text-primary">Raw Request Payload</h6>
                <span class="badge bg-primary">Read-Only Preservation Mode</span>
            </div>
            
            <div class="mb-3">
                <span class="text-muted small fw-bold">SUBJECT LINE</span>
                <div class="fs-5 fw-bold text-dark mt-1"><?= htmlspecialchars($inquiry['subject']) ?></div>
            </div>
            
            <div class="bg-light p-3 rounded" style="white-space: pre-wrap; font-size: 0.95rem; min-height: 120px; color: #444;">
                 <?= htmlspecialchars($inquiry['message']) ?>
            </div>
        </div>
    </div>
</div>

<!-- ── PIPELINE TRACKING MUTATIONS ───────────────────────────────────────── -->
<div class="card form-card bg-light border-0">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h6 class="fw-bold mb-1">CRM Status Manager</h6>
            <div class="text-muted small">Shift the pipeline state of this inquiry so your team knows if action is required.</div>
        </div>
        
        <form method="POST" class="d-flex align-items-center m-0">
            <select name="status" class="form-select form-select-sm fw-bold me-2" style="width: 150px;">
                <option class="text-primary fw-bold" value="New" <?= ($inquiry['status'] === 'New') ? 'selected' : '' ?>>New</option>
                <option class="text-warning fw-bold" value="In Progress" <?= ($inquiry['status'] === 'In Progress') ? 'selected' : '' ?>>In Progress</option>
                <option class="text-success fw-bold" value="Resolved" <?= ($inquiry['status'] === 'Resolved') ? 'selected' : '' ?>>Resolved</option>
                <option class="text-secondary fw-bold" value="Closed" <?= ($inquiry['status'] === 'Closed') ? 'selected' : '' ?>>Closed ✖</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm"><i class="bi bi-save2 me-1"></i>Mutate Status</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
