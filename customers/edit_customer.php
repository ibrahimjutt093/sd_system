<?php
/**
 * customers/edit_customer.php – Edit an existing customer
 */
require_once __DIR__ . '/../config/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: list_customers.php'); exit; }

// Load existing record
$customer = $pdo->prepare("SELECT * FROM customers WHERE customer_id = ?");
$customer->execute([$id]);
$data = $customer->fetch();
if (!$data) { header('Location: list_customers.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);

    if (empty($data['company_name']))  $errors[] = 'Company name is required.';
    if (empty($data['customer_code'])) $errors[] = 'Customer code is required.';
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL))
        $errors[] = 'Invalid email address.';

    // Unique code check (exclude self)
    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE customer_code = ? AND customer_id != ?");
        $chk->execute([$data['customer_code'], $id]);
        if ($chk->fetchColumn()) $errors[] = 'Customer code already used by another customer.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE customers SET
            customer_code=?,company_name=?,contact_person=?,email=?,phone=?,
            address=?,city=?,state=?,country=?,postal_code=?,credit_limit=?,status=?
            WHERE customer_id=?");
        $stmt->execute([
            $data['customer_code'], $data['company_name'], $data['contact_person'],
            $data['email'],         $data['phone'],         $data['address'],
            $data['city'],          $data['state'],          $data['country'],
            $data['postal_code'],   $data['credit_limit'],   $data['status'], $id
        ]);
        header('Location: list_customers.php?updated=1');
        exit;
    }
}

$rootPath  = '../';
$pageTitle = 'Edit Customer';
require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Customer</h5>
    <a href="list_customers.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="form-card">
    <form method="POST">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Customer Code <span class="text-danger">*</span></label>
                <input type="text" name="customer_code" class="form-control" required
                       value="<?= htmlspecialchars($data['customer_code']) ?>">
            </div>
            <div class="col-md-8">
                <label class="form-label">Company Name <span class="text-danger">*</span></label>
                <input type="text" name="company_name" class="form-control" required
                       value="<?= htmlspecialchars($data['company_name']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Contact Person</label>
                <input type="text" name="contact_person" class="form-control"
                       value="<?= htmlspecialchars($data['contact_person']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control"
                       value="<?= htmlspecialchars($data['email']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control"
                       value="<?= htmlspecialchars($data['phone']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Credit Limit ($)</label>
                <input type="number" name="credit_limit" class="form-control" min="0" step="0.01"
                       value="<?= htmlspecialchars($data['credit_limit']) ?>">
            </div>
            <div class="col-12"><div class="section-divider"></div></div>
            <div class="col-12">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($data['address']) ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">City</label>
                <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($data['city']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">State</label>
                <input type="text" name="state" class="form-control" value="<?= htmlspecialchars($data['state']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Country</label>
                <input type="text" name="country" class="form-control" value="<?= htmlspecialchars($data['country']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Postal Code</label>
                <input type="text" name="postal_code" class="form-control" value="<?= htmlspecialchars($data['postal_code']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="Active"   <?= $data['status']==='Active'   ?'selected':'' ?>>Active</option>
                    <option value="Inactive" <?= $data['status']==='Inactive' ?'selected':'' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-12 text-end">
                <a href="list_customers.php" class="btn btn-outline-secondary me-2">Cancel</a>
                <button type="submit" class="btn btn-warning px-4"><i class="bi bi-save me-1"></i>Update Customer</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
