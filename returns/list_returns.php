<?php
/**
 * returns/list_returns.php – Dashboard for Returns, Complaints and Refusals.
 */
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Returns & Complaints';
$rootPath  = '../';

// Fetch all returns with customer and order info
$query = "SELECT r.*, c.company_name, so.order_number 
          FROM returns_complaints r
          JOIN customers c ON r.customer_id = c.customer_id
          JOIN sales_orders so ON r.order_id = so.order_id
          ORDER BY r.created_at DESC";

$stmt = $pdo->query($query);
$returns = $stmt->fetchAll();

require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 fw-bold"><i class="bi bi-arrow-return-left text-warning me-2"></i>Returns & Complaints</h4>
        <div class="text-muted small mt-1">Manage product returns, customer complaints, and delivery refusals.</div>
    </div>
    <a href="add_return.php" class="btn btn-primary shadow-sm">
        <i class="bi bi-plus-circle me-1"></i> Log New Case
    </a>
</div>

<div class="table-card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light text-muted small">
                <tr>
                    <th>Case #</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Related Order</th>
                    <th>Type</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($returns as $row): 
                    // Status Badge Mapping
                    $statusClass = [
                        'Open'         => 'bg-primary',
                        'Under Review' => 'bg-warning text-dark',
                        'Resolved'     => 'bg-success',
                        'Closed'       => 'bg-secondary'
                    ][$row['status']] ?? 'bg-light text-dark';

                    // Type Badge Mapping
                    $typeClass = [
                        'Return'   => 'border-info text-info',
                        'Complaint' => 'border-danger text-danger',
                        'Refusal'   => 'border-warning text-warning'
                    ][$row['case_type']] ?? 'border-secondary text-secondary';
                ?>
                <tr>
                    <td><span class="fw-bold"><?= htmlspecialchars($row['case_number']) ?></span></td>
                    <td><?= htmlspecialchars($row['case_date']) ?></td>
                    <td class="fw-semibold text-dark"><?= htmlspecialchars($row['company_name']) ?></td>
                    <td>
                        <a href="../orders/view_order.php?id=<?= $row['order_id'] ?>" class="text-decoration-none small">
                            <i class="bi bi-receipt me-1"></i><?= htmlspecialchars($row['order_number']) ?>
                        </a>
                    </td>
                    <td><span class="badge border <?= $typeClass ?> px-2 py-1"><?= $row['case_type'] ?></span></td>
                    <td><span class="text-muted small"><?= htmlspecialchars($row['reason']) ?></span></td>
                    <td><span class="badge <?= $statusClass ?>"><?= $row['status'] ?></span></td>
                    <td class="text-center">
                        <a href="view_return.php?id=<?= $row['case_id'] ?>" class="btn btn-sm btn-outline-secondary" title="View Details">
                            <i class="bi bi-eye"></i>
                        </a>
                        <a href="view_return.php?id=<?= $row['case_id'] ?>" class="btn btn-sm btn-outline-primary" title="Update Status">
                            <i class="bi bi-gear"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($returns)): ?>
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                        No returns or complaints logged yet.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
