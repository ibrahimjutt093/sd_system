<?php
/**
 * layout.php  –  shared HTML shell (header + sidebar + footer).
 * Include at the top of every page BEFORE output:
 *   $pageTitle = 'Page Title';
 *   require_once __DIR__ . '/includes/layout.php';
 *
 * Close the main content area at the bottom with:
 *   require_once __DIR__ . '/includes/layout_end.php';
 */

// Determine active menu item from the calling script
$currentFile = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'SD Management') ?> | SD System</title>
    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --sidebar-w: 260px;
            --brand-blue: #1e3a5f;
            --brand-accent: #2979ff;
            --sidebar-bg: #0f2340;
            --sidebar-text: #c8d8f0;
            --sidebar-hover: #1e3a5f;
            --sidebar-active: #2979ff;
        }
        body { background: #f0f4f8; font-family: 'Segoe UI', sans-serif; }

        /* ── Sidebar ──────────────────────────── */
        #sidebar {
            width: var(--sidebar-w);
            height: 100vh;
            background: var(--sidebar-bg);
            position: fixed;
            top: 0; left: 0;
            z-index: 1000;
            transition: transform .3s ease;
            display: flex;
            flex-direction: column;
        }
        #sidebar .nav-menu-scroll {
            flex-grow: 1;
            overflow-y: auto;
        }
        #sidebar .nav-menu-scroll::-webkit-scrollbar { width: 6px; }
        #sidebar .nav-menu-scroll::-webkit-scrollbar-track { background: transparent; }
        #sidebar .nav-menu-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 10px; }
        #sidebar .nav-menu-scroll::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.25); }
        #sidebar .brand {
            padding: 1.2rem 1.5rem;
            background: var(--brand-blue);
            border-bottom: 1px solid rgba(255,255,255,.08);
        }
        #sidebar .brand h5 { color: #fff; margin: 0; font-weight: 700; letter-spacing: .5px; }
        #sidebar .brand small { color: #90b4e0; font-size: .72rem; }
        #sidebar .nav-section {
            padding: .6rem 1rem .2rem;
            font-size: .65rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #5a7da0;
        }
        #sidebar .nav-link {
            color: var(--sidebar-text);
            padding: .55rem 1.4rem;
            font-size: .875rem;
            border-radius: 6px;
            margin: 2px 8px;
            display: flex;
            align-items: center;
            gap: .65rem;
            transition: background .2s, color .2s;
        }
        #sidebar .nav-link:hover { background: var(--sidebar-hover); color: #fff; }
        #sidebar .nav-link.active { background: var(--sidebar-active); color: #fff; font-weight: 600; }
        #sidebar .nav-link i { font-size: 1rem; width: 1.1rem; text-align: center; }

        /* ── Top Navbar ───────────────────────── */
        #topbar {
            margin-left: var(--sidebar-w);
            background: #fff;
            border-bottom: 1px solid #dde3ea;
            padding: .65rem 1.5rem;
            position: sticky; top: 0;
            z-index: 999;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        #topbar .page-title { font-weight: 600; font-size: 1.05rem; color: var(--brand-blue); }
        #topbar .topbar-right { display: flex; align-items: center; gap: 1rem; }
        #topbar .avatar {
            width: 34px; height: 34px; border-radius: 50%;
            background: var(--brand-accent);
            color: #fff; display: flex; align-items: center; justify-content: center;
            font-size: .85rem; font-weight: 700;
        }

        /* ── Main Content ─────────────────────── */
        #main-content {
            margin-left: var(--sidebar-w);
            padding: 1.5rem;
            min-height: 100vh;
        }

        /* ── Cards & Tables ───────────────────── */
        .stat-card { border: none; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,.07); }
        .stat-card .icon-box {
            width: 52px; height: 52px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
        }
        .table-card { background: #fff; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,.07); overflow: hidden; }
        .table-card .card-header {
            background: #fff; border-bottom: 1px solid #eef0f4;
            padding: 1rem 1.25rem; font-weight: 600;
        }
        .table thead th { background: #f8f9fb; font-size: .78rem; text-transform: uppercase; letter-spacing: .5px; border-bottom: 2px solid #e8eaf0; }
        .table tbody tr:hover { background: #f5f8ff; }
        .badge-status { font-size: .72rem; padding: .3em .7em; border-radius: 20px; }
        .btn-sm { font-size: .78rem; }

        /* ── Form styles ──────────────────────── */
        .form-card { background: #fff; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,.07); padding: 1.5rem; }
        .form-label { font-weight: 500; font-size: .875rem; }
        .section-divider { border-top: 2px solid #f0f4f8; margin: 1.25rem 0; }

        /* ── Responsive collapse ──────────────── */
        @media (max-width: 991px) {
            #sidebar { transform: translateX(-100%); }
            #sidebar.show { transform: translateX(0); }
            #topbar, #main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

<!-- ══ SIDEBAR ══════════════════════════════════════════ -->
<nav id="sidebar">
    <div class="brand">
        <h5><i class="bi bi-diagram-3-fill me-2"></i>SD System</h5>
        <small>Sales &amp; Distribution</small>
    </div>

    <div class="pt-2 pb-3 nav-menu-scroll">
        <div class="nav-section">Main</div>
        <a href="<?= $rootPath ?? '' ?>dashboard.php"
           class="nav-link <?= ($currentFile==='dashboard.php') ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i> Dashboard
        </a>

        <?php if (($_SESSION['role'] ?? '') !== 'Assistant Manager'): ?>
        <div class="nav-section">Master Data</div>
        <a href="<?= $rootPath ?? '' ?>customers/list_customers.php"
           class="nav-link <?= ($currentDir==='customers') ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i> Customers
        </a>
        <a href="<?= $rootPath ?? '' ?>products/list_products.php"
           class="nav-link <?= ($currentDir==='products') ? 'active' : '' ?>">
            <i class="bi bi-box-seam-fill"></i> Products
        </a>
        <a href="<?= $rootPath ?? '' ?>inquiries/list_inquiries.php"
           class="nav-link <?= ($currentDir==='inquiries') ? 'active' : '' ?>">
            <i class="bi bi-chat-left-text-fill"></i> Inquiries
        </a>
        <?php endif; ?>

        <div class="nav-section">Transactions</div>
        <a href="<?= $rootPath ?? '' ?>inventory/inventory_list.php"
           class="nav-link <?= ($currentDir==='inventory') ? 'active' : '' ?>">
            <i class="bi bi-boxes"></i> Inventory
        </a>
        <a href="<?= $rootPath ?? '' ?>orders/order_list.php"
           class="nav-link <?= ($currentDir==='orders') ? 'active' : '' ?>">
            <i class="bi bi-cart-check-fill"></i> Sales Orders
        </a>
        <a href="<?= $rootPath ?? '' ?>payments/list_payments.php"
           class="nav-link <?= ($currentDir==='payments' && basename($_SERVER['PHP_SELF']) !== 'accounts_receivable.php') ? 'active' : '' ?>">
            <i class="bi bi-cash-stack"></i> Payments
        </a>
        <a href="<?= $rootPath ?? '' ?>payments/accounts_receivable.php"
           class="nav-link <?= (basename($_SERVER['PHP_SELF']) === 'accounts_receivable.php') ? 'active' : '' ?>">
            <i class="bi bi-bank text-danger"></i> Accounts Receivable
        </a>
        <a href="<?= $rootPath ?? '' ?>delivery/delivery.php"
           class="nav-link <?= ($currentDir==='delivery') ? 'active' : '' ?>">
            <i class="bi bi-truck"></i> Delivery / Shipping
        </a>
        <a href="<?= $rootPath ?? '' ?>invoices/invoice.php"
           class="nav-link <?= ($currentDir==='invoices') ? 'active' : '' ?>">
            <i class="bi bi-receipt-cutoff"></i> Billing / Invoices
        </a>
        <a href="<?= $rootPath ?? '' ?>returns/list_returns.php"
           class="nav-link <?= ($currentDir==='returns') ? 'active' : '' ?>">
            <i class="bi bi-arrow-return-left text-warning"></i> Returns / Complaints
        </a>

        <div class="nav-section">Analytics</div>
        <a href="<?= $rootPath ?? '' ?>reports/sales_report.php"
           class="nav-link <?= ($currentDir==='reports') ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-fill"></i> Reports
        </a>
    </div>
</nav>

<!-- ══ TOP BAR ══════════════════════════════════════════ -->
<div id="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-light d-lg-none" id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>
        <span class="page-title"><?= htmlspecialchars($pageTitle ?? '') ?></span>
    </div>
    <div class="topbar-right">
        <?php 
           $role = $_SESSION['role'] ?? 'Guest';
           $fullName = $_SESSION['full_name'] ?? 'User';
           $words = explode(' ', $fullName);
           $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
        ?>
        <div class="d-none d-md-block text-end">
            <div class="fw-bold" style="font-size:.85rem; color:var(--brand-blue);"><?= htmlspecialchars($fullName) ?></div>
            <div class="text-muted" style="font-size:.7rem; line-height: 1;"><?= htmlspecialchars($role) ?></div>
        </div>
        <div class="avatar"><?= $initials ?></div>
        <a href="<?= $rootPath ?? '' ?>logout.php" class="btn btn-sm btn-outline-danger ms-2" title="Logout"><i class="bi bi-box-arrow-right"></i></a>
    </div>
</div>

<!-- ══ MAIN CONTENT ═════════════════════════════════════ -->
<div id="main-content">
