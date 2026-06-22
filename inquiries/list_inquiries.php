<?php
/**
 * inquiries/list_inquiries.php – Overview of business inquiries
 */
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Inquiries CRM';
$rootPath  = '../';

// Fetch all inquiries
$stmt = $pdo->query(
    "SELECT i.*, c.company_name AS linked_customer 
     FROM inquiries i 
     LEFT JOIN customers c ON i.customer_id = c.customer_id 
     ORDER BY i.inquiry_date DESC, i.created_at DESC"
);
$inquiries = $stmt->fetchAll();

require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5  class="mb-0 fw-bold"><i class="bi bi-chat-left-text-fill text-primary me-2"></i>Inquiries Management</h5> <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"></h5>
    <a href="add_inquiry.php" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Add Inquiry
    </a>
</div>
    <?php if (($_SESSION['role'] ?? '') !== 'Admin'): ?>
    <a href="add_inquiry.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Log Inquiry</a>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'added'): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <strong>Success!</strong> New inquiry has been officially logged in the system.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="table-card table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th>Code</th>
                <th>Date</th>
                <th>Sender / Customer</th>
                <th>Subject</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inquiries as $row): ?>
            <tr>
                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['inquiry_code']) ?></span></td>
                <td><?= htmlspecialchars($row['inquiry_date']) ?></td>
                <td>
                    <?php if ($row['customer_id']): ?>
                        <span class="fw-medium text-primary"><i class="bi bi-link-45deg me-1"></i><?= htmlspecialchars($row['linked_customer']) ?></span>
                    <?php else: ?>
                        <span class="fw-medium text-dark"><?= htmlspecialchars($row['customer_name'] ?: 'Unknown Lead') ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="fw-semibold text-truncate" style="max-width: 250px;">
                        <?= htmlspecialchars($row['subject']) ?>
                    </div>
                    <div class="small text-muted text-truncate" style="max-width: 250px;">
                        <?= htmlspecialchars($row['message']) ?>
                    </div>
                </td>
                <td>
                    <?php 
                    $color = match($row['status']) {
                        'New'         => 'primary',
                        'In Progress' => 'warning',
                        'Resolved'    => 'success',
                        'Closed'      => 'secondary',
                        default       => 'light'
                    };
                    ?>
                    <span class="badge bg-<?= $color ?> badge-status px-2 py-1"><?= htmlspecialchars($row['status']) ?></span>
                </td>
                <td>
                    <a href="view_inquiry.php?id=<?= $row['inquiry_id'] ?>" class="btn btn-sm btn-outline-secondary shadow-sm" title="Manage Inquiry"><i class="bi bi-eye me-1"></i>View/Edit</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($inquiries)): ?>
            <tr>
                <td colspan="6" class="text-center text-muted py-5">
                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                    No inquiries have been logged yet.
                </td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
