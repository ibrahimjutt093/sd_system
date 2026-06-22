<?php
/**
 * returns/view_return.php – View and manage a Return/Complaint case.
 */
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Case Details';
$rootPath  = '../';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header("Location: list_returns.php");
    exit;
}

// Fetch case details
$stmt = $pdo->prepare("SELECT r.*, c.company_name, c.email, c.phone, so.order_number, so.order_date
                       FROM returns_complaints r
                       JOIN customers c ON r.customer_id = c.customer_id
                       JOIN sales_orders so ON r.order_id = so.order_id
                       WHERE r.case_id = ?");
$stmt->execute([$id]);
$case = $stmt->fetch();

if (!$case) {
    die("Case not found.");
}

// Fetch returned items
$stmt = $pdo->prepare("SELECT ri.*, p.product_name, p.product_code, oi.unit_price, oi.quantity as original_qty
                       FROM return_items ri
                       JOIN products p ON ri.product_id = p.product_id
                       JOIN order_items oi ON ri.order_item_id = oi.item_id
                       WHERE ri.case_id = ?");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

// Handle Status/Action Update (Admin/Manager only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $new_status = $_POST['status'];
    $new_action = $_POST['action_taken'];
    $manager_notes = $_POST['manager_notes'];

    $stmt = $pdo->prepare("UPDATE returns_complaints SET status = ?, action_taken = ?, notes = CONCAT(notes, '\n--- Manager Update ---\n', ?) WHERE case_id = ?");
    $stmt->execute([$new_status, $new_action, $manager_notes, $id]);
    header("Location: view_return.php?id=$id&msg=updated");
    exit;
}

require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0 fw-bold"><i class="bi bi-info-circle me-2 text-info"></i>Case #<?= htmlspecialchars($case['case_number']) ?></h4>
    <a href="list_returns.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
<div class="alert alert-success py-2 px-3 small shadow-sm mb-4">
    <i class="bi bi-check-circle me-1"></i> Case status updated successfully.
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Case Overview -->
    <div class="col-md-8">
        <div class="form-card mb-4 p-4 shadow-sm">
            <div class="d-flex justify-content-between border-bottom pb-2 mb-3">
                <h6 class="fw-bold mb-0">Case Information</h6>
                <span class="badge border border-info text-info px-2"><?= $case['case_type'] ?></span>
            </div>
            
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="text-muted small fw-bold">Customer</label>
                    <div class="fw-bold text-dark"><?= htmlspecialchars($case['company_name']) ?></div>
                    <div class="small text-muted"><?= htmlspecialchars($case['email'] ?? 'No Email') ?> | <?= htmlspecialchars($case['phone'] ?? 'No Phone') ?></div>
                </div>
                <div class="col-sm-6">
                    <label class="text-muted small fw-bold">Related Order</label>
                    <div class="fw-bold text-primary"><i class="bi bi-receipt me-1"></i><?= htmlspecialchars($case['order_number']) ?></div>
                    <div class="small text-muted">Ordered On: <?= htmlspecialchars($case['order_date']) ?></div>
                </div>
                <div class="col-sm-6">
                    <label class="text-muted small fw-bold">Logged Date</label>
                    <div class="fw-bold"><?= htmlspecialchars($case['case_date']) ?></div>
                </div>
                <div class="col-sm-6">
                    <label class="text-muted small fw-bold">Primary Reason</label>
                    <div class="fw-bold card bg-light px-2 py-1 small"><?= htmlspecialchars($case['reason'] ?: 'None Specified') ?></div>
                </div>
            </div>

            <div class="mt-4">
                <h6 class="fw-bold mb-2">Detailed Notes</h6>
                <div class="p-3 bg-light rounded text-muted small" style="white-space: pre-wrap;"><?= htmlspecialchars($case['notes'] ?: 'No additional notes.') ?></div>
            </div>
        </div>

        <!-- Returned Items -->
        <div class="form-card p-4 shadow-sm">
            <h6 class="fw-bold mb-3 border-bottom pb-2">Line Items Affected</h6>
            <div class="table-responsive">
                <table class="table table-sm table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Product Name</th>
                            <th class="text-center">Orig. Qty</th>
                            <th class="text-center">Ret. Qty</th>
                            <th class="text-end">Unit Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($item['product_name']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($item['product_code']) ?></small>
                            </td>
                            <td class="text-center"><?= number_format($item['original_qty'], 3) ?></td>
                            <td class="text-center fw-bold text-danger"><?= number_format($item['quantity_returned'], 3) ?></td>
                            <td class="text-end">$<?= number_format($item['unit_price'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Management Console -->
    <div class="col-md-4">
        <div class="form-card p-4 shadow-sm sticky-top" style="top: 1.5rem;">
            <h6 class="fw-bold mb-3 border-bottom pb-2 text-primary"><i class="bi bi-shield-check me-2"></i>Status Manager</h6>
            
            <div class="mb-3 d-flex justify-content-between align-items-center">
                <span>Current Status:</span>
                <?php 
                 $statusClass = [
                    'Open'         => 'bg-primary border-0',
                    'Under Review' => 'bg-warning text-dark border-0',
                    'Resolved'     => 'bg-success border-0',
                    'Closed'       => 'bg-secondary border-0'
                 ][$case['status']] ?? 'bg-light text-dark';
                ?>
                <span class="badge <?= $statusClass ?>"><?= $case['status'] ?></span>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                
                <div class="mb-3">
                    <label class="form-label small fw-bold">Resolution Decision</label>
                    <select name="status" class="form-select form-select-sm shadow-sm border-info" required>
                        <option value="Open" <?= $case['status'] === 'Open' ? 'selected' : '' ?>>Keep Open</option>
                        <option value="Under Review" <?= $case['status'] === 'Under Review' ? 'selected' : '' ?>>Under Review</option>
                        <option value="Resolved" <?= $case['status'] === 'Resolved' ? 'selected' : '' ?>>Mark Resolved</option>
                        <option value="Closed" <?= $case['status'] === 'Closed' ? 'selected' : '' ?>>Mark Closed</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Action Taken</label>
                    <select name="action_taken" class="form-select form-select-sm shadow-sm border-info" required>
                        <option value="None" <?= $case['action_taken'] === 'None' ? 'selected' : '' ?>>No Action Yet</option>
                        <option value="Refund" <?= $case['action_taken'] === 'Refund' ? 'selected' : '' ?>>Full Refund Issued</option>
                        <option value="Replacement" <?= $case['action_taken'] === 'Replacement' ? 'selected' : '' ?>>Replacement Shipped</option>
                        <option value="Repair" <?= $case['action_taken'] === 'Repair' ? 'selected' : '' ?>>Item Repaired</option>
                        <option value="Credit Note" <?= $case['action_taken'] === 'Credit Note' ? 'selected' : '' ?>>Credit Note Issued</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold">Append Resolution Notes</label>
                    <textarea name="manager_notes" class="form-control form-control-sm" rows="3" placeholder="Explain the decision..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100 shadow-sm fw-bold border-0" style="background: linear-gradient(to right, #0d6efd, #0b5ed7);">
                    <i class="bi bi-check2-circle me-1"></i> Update Record
                </button>
            </form>
            
            <div class="mt-4 p-3 bg-light rounded small text-muted border-start border-info border-4">
                <strong>Internal Note:</strong> Updates here will be appended to the history for traceability.
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
