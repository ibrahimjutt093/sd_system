<?php
if (php_sapi_name() === 'cli') {
    return;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_file = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

// Unrestricted files
$unrestricted = ['login.php', 'logout.php', 'setup_users.php'];

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id']) && !in_array($current_file, $unrestricted)) {
    header("Location: /sd_system/login.php");
    exit;
}

if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? '';
    
    // Assistant Manager cannot add/edit customers or products
    if ($role === 'Assistant Manager') {
        $restricted = ['add_customer.php', 'edit_customer.php', 'add_product.php', 'edit_product.php'];
        if (in_array($current_file, $restricted)) {
            die("<div style='padding:20px; font-family:sans-serif;'><h3>Access Denied</h3><p>Assistant Managers cannot manage customers or products.</p><a href='/sd_system/dashboard.php'>Return to Dashboard</a></div>");
        }
    }
}
