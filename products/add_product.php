<?php
/**
 * products/add_product.php – Create a new product/material
 */
require_once __DIR__ . '/../config/db.php';

$errors = [];
$data   = ['status' => 'Active', 'unit_of_measure' => 'EA', 'tax_rate' => '0', 'unit_price' => '', 'stock_qty' => '0'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);
    if (empty($data['product_code'])) $errors[] = 'Product code is required.';
    if (empty($data['product_name'])) $errors[] = 'Product name is required.';
    if (!is_numeric($data['unit_price']) || $data['unit_price'] < 0) $errors[] = 'Valid unit price required.';

    if (empty($errors)) {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM products WHERE product_code = ?");
        $chk->execute([$data['product_code']]);
        if ($chk->fetchColumn()) $errors[] = 'Product code already exists.';
    }

    if (empty($errors)) {
        // IMAGE UPLOAD LOGIC
        $uploadedImagePath = null;
        if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['product_image']['tmp_name'];
            $fileExt = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
            $validExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            
            if (!in_array($fileExt, $validExts)) {
                $errors[] = "Invalid image format. Allowed: JPG, PNG, WEBP, GIF.";
            } else {
                // Generate secure filename
                $newFileName = strtolower($data['product_code']) . '_' . time() . '.' . $fileExt;
                $targetDir = __DIR__ . '/../uploads/products/';
                if (move_uploaded_file($tmpName, $targetDir . $newFileName)) {
                    $uploadedImagePath = 'uploads/products/' . $newFileName;
                } else {
                    $errors[] = "Failed to permanently save the image file to the disk.";
                }
            }
        }
    }

    if (empty($errors)) {
        $pdo->prepare("INSERT INTO products
            (product_code,product_name,description,category,unit_price,stock_qty,unit_of_measure,tax_rate,status,image_path)
            VALUES (?,?,?,?,?,?,?,?,?,?)")->execute([
            $data['product_code'], $data['product_name'], $data['description'],
            $data['category'],     $data['unit_price'],   $data['stock_qty'],
            $data['unit_of_measure'], $data['tax_rate'],  $data['status'], $uploadedImagePath
        ]);
        header('Location: list_products.php?added=1');
        exit;
    }
}

$rootPath  = '../';
$pageTitle = 'Add Product';
require_once __DIR__ . '/../includes/layout.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-bold"><i class="bi bi-plus-square-fill text-primary me-2"></i>Add New Product</h5>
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
                       value="<?= htmlspecialchars($data['product_code'] ?? '') ?>">
            </div>
            <div class="col-md-8">
                <label class="form-label">Product Name <span class="text-danger">*</span></label>
                <input type="text" name="product_name" class="form-control" required
                       value="<?= htmlspecialchars($data['product_name'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($data['description'] ?? '') ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">Category</label>
                <input type="text" name="category" class="form-control" list="catList"
                       value="<?= htmlspecialchars($data['category'] ?? '') ?>">
                <datalist id="catList">
                    <option>Machinery</option><option>Materials</option>
                    <option>Parts</option><option>Instruments</option><option>Chemicals</option>
                </datalist>
            </div>
            <div class="col-md-3">
                <label class="form-label">Unit Price ($) <span class="text-danger">*</span></label>
                <input type="number" name="unit_price" class="form-control" min="0" step="0.01"
                       value="<?= htmlspecialchars($data['unit_price'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Stock Qty</label>
                <input type="number" name="stock_qty" class="form-control" min="0" step="0.001"
                       value="<?= htmlspecialchars($data['stock_qty'] ?? '0') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Unit of Measure</label>
                <select name="unit_of_measure" class="form-select">
                    <?php foreach (['EA','KG','MT','LT','PC','BOX','SET'] as $uom): ?>
                    <option value="<?= $uom ?>" <?= ($data['unit_of_measure'] ?? 'EA')===$uom?'selected':'' ?>><?= $uom ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Tax Rate (%)</label>
                <input type="number" name="tax_rate" class="form-control" min="0" step="0.01"
                       value="<?= htmlspecialchars($data['tax_rate'] ?? '0') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="Active"       <?= ($data['status'] ?? '')==='Active'       ?'selected':'' ?>>Active</option>
                    <option value="Inactive"     <?= ($data['status'] ?? '')==='Inactive'     ?'selected':'' ?>>Inactive</option>
                    <option value="Discontinued" <?= ($data['status'] ?? '')==='Discontinued' ?'selected':'' ?>>Discontinued</option>
                </select>
            </div>
            
            <div class="12 mt-4 pt-3 border-top">
                <label class="form-label fw-bold text-primary"><i class="bi bi-image me-2"></i>Product Thumbnail Image</label>
                <div class="text-muted small mb-2">Upload a picture of the product. Supported formats: JPG, PNG, WEBP (Max 2MB).</div>
                <input type="file" name="product_image" class="form-control" accept="image/jpeg, image/png, image/webp, image/gif">
            </div>
            <div class="col-12 text-end">
                <button type="reset" class="btn btn-outline-secondary me-2">Reset</button>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Save Product</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/layout_end.php'; ?>
