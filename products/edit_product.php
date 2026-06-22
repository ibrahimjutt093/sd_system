<?php
/**
 * products/edit_product.php – Edit an existing product/material
 */
require_once __DIR__ . '/../config/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: list_products.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
$stmt->execute([$id]);
$data = $stmt->fetch();
if (!$data) { header('Location: list_products.php'); exit; }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);
    if (empty($data['product_code'])) $errors[] = 'Product code is required.';
    if (empty($data['product_name'])) $errors[] = 'Product name is required.';
    if (!is_numeric($data['unit_price']) || $data['unit_price'] < 0) $errors[] = 'Valid unit price required.';

    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM products WHERE product_code = ? AND product_id != ?");
        $chk->execute([$data['product_code'], $id]);
        if ($chk->fetchColumn()) $errors[] = 'Product code already used.';
    }

    if (empty($errors)) {
        // IMAGE OVERWRITE LOGIC
        $uploadedImagePath = $data['image_path'] ?? null;
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['product_image']['tmp_name'];
            $fileExt = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
            $validExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            
            if (!in_array($fileExt, $validExts)) {
                $errors[] = "Invalid image format. Allowed: JPG, PNG, WEBP, GIF.";
            } else {
                $newFileName = strtolower($data['product_code']) . '_' . time() . '.' . $fileExt;
                $targetDir = __DIR__ . '/../uploads/products/';
                if (move_uploaded_file($tmpName, $targetDir . $newFileName)) {
                    // Try to delete old image to save space
                    if (!empty($uploadedImagePath) && file_exists(__DIR__ . '/../' . $uploadedImagePath)) {
                        @unlink(__DIR__ . '/../' . $uploadedImagePath);
                    }
                    $uploadedImagePath = 'uploads/products/' . $newFileName;
                } else {
                    $errors[] = "Failed to secure the image upload to disk.";
                }
            }
        }
    }

    if (empty($errors)) {
        $pdo->prepare("UPDATE products SET
            product_code=?,product_name=?,description=?,category=?,unit_price=?,
            stock_qty=?,unit_of_measure=?,tax_rate=?,status=?,image_path=?
            WHERE product_id=?")->execute([
            $data['product_code'], $data['product_name'], $data['description'],
            $data['category'],     $data['unit_price'],   $data['stock_qty'],
            $data['unit_of_measure'], $data['tax_rate'],  $data['status'], $uploadedImagePath, $id
        ]);
        header('Location: list_products.php?updated=1');
        exit;
    }
}

$rootPath  = '../';
$pageTitle = 'Edit Product';
require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-pencil-square text-warning me-2"></i>Edit Product</h5>
    <a href="list_products.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="form-card">
    <form method="POST" enctype="multipart/form-data">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Product Code <span class="text-danger">*</span></label>
                <input type="text" name="product_code" class="form-control" required
                       value="<?= htmlspecialchars($data['product_code']) ?>">
            </div>
            <div class="col-md-8">
                <label class="form-label">Product Name <span class="text-danger">*</span></label>
                <input type="text" name="product_name" class="form-control" required
                       value="<?= htmlspecialchars($data['product_name']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($data['description']) ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">Category</label>
                <input type="text" name="category" class="form-control" list="catList"
                       value="<?= htmlspecialchars($data['category']) ?>">
                <datalist id="catList">
                    <option>Machinery</option><option>Materials</option>
                    <option>Parts</option><option>Instruments</option><option>Chemicals</option>
                </datalist>
            </div>
            <div class="col-md-3">
                <label class="form-label">Unit Price ($) <span class="text-danger">*</span></label>
                <input type="number" name="unit_price" class="form-control" min="0" step="0.01"
                       value="<?= htmlspecialchars($data['unit_price']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Stock Qty</label>
                <input type="number" name="stock_qty" class="form-control" min="0" step="0.001"
                       value="<?= htmlspecialchars($data['stock_qty']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Unit of Measure</label>
                <select name="unit_of_measure" class="form-select">
                    <?php foreach (['EA','KG','MT','LT','PC','BOX','SET'] as $uom): ?>
                    <option value="<?= $uom ?>" <?= $data['unit_of_measure']===$uom?'selected':'' ?>><?= $uom ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Tax Rate (%)</label>
                <input type="number" name="tax_rate" class="form-control" min="0" step="0.01"
                       value="<?= htmlspecialchars($data['tax_rate']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="Active"       <?= $data['status']==='Active'      ?'selected':'' ?>>Active</option>
                    <option value="Inactive"     <?= $data['status']==='Inactive'    ?'selected':'' ?>>Inactive</option>
                    <option value="Discontinued" <?= $data['status']==='Discontinued'?'selected':'' ?>>Discontinued</option>
                </select>
            </div>
            
            <div class="12 mt-4 pt-3 border-top">
                <label class="form-label fw-bold text-primary"><i class="bi bi-image me-2"></i>Product Thumbnail Image</label>
                
                <?php if (!empty($data['image_path']) && file_exists(__DIR__ . '/../' . $data['image_path'])): ?>
                    <div class="mb-3 d-flex align-items-center p-2 border rounded bg-light" style="max-width:300px;">
                        <img src="<?= htmlspecialchars($rootPath . $data['image_path']) ?>" class="rounded shadow-sm me-3" style="width:60px; height:60px; object-fit:cover;">
                        <span class="text-muted small">Current Photo Active</span>
                    </div>
                <?php endif; ?>
                
                <div class="text-muted small mb-2">Upload a replacement picture (JPG, PNG, WEBP). Leave empty to keep the current image!</div>
                <input type="file" name="product_image" class="form-control" accept="image/jpeg, image/png, image/webp, image/gif">
            </div>
            <div class="col-12 text-end">
                <a href="list_products.php" class="btn btn-outline-secondary me-2">Cancel</a>
                <button type="submit" class="btn btn-warning px-4"><i class="bi bi-save me-1"></i>Update Product</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
