<?php
/**
 * inventory/adjust_stock.php – Process inline stock adjustments
 */
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'] ?? 0;
    $adjustment = (float)($_POST['adjustment'] ?? 0);
    
    // Auth Check
    $role = $_SESSION['role'] ?? '';
    if (!in_array($role, ['Manager', 'Admin', 'Assistant Manager'])) {
        die("Access Denied. You do not have permission to adjust inventory.");
    }

    if ($product_id && $adjustment != 0) {
        $stmt = $pdo->prepare("UPDATE products SET stock_qty = stock_qty + ?, updated_at = CURRENT_TIMESTAMP WHERE product_id = ?");
        $stmt->execute([$adjustment, $product_id]);
    }
}
header('Location: inventory_list.php?msg=updated');
exit;
