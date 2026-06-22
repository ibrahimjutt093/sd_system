<?php
require_once __DIR__ . '/config/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pwd   = $_POST['password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'Active'");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($pwd, $user['password'])) {
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid email or password. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SD Management System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --navy:        #0f2340;
            --brand-blue:  #1e3a5f;
            --accent:      #2979ff;
            --accent-glow: rgba(41,121,255,.18);
            --light-bg:    #f0f4f8;
            --text-muted:  #7a93b0;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            display: flex;
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: var(--light-bg);
        }

        /* ── Left panel ─────────────────────────── */
        .left-panel {
            display: none;
            width: 46%;
            background: var(--navy);
            flex-direction: column;
            justify-content: space-between;
            padding: 3rem 3.5rem;
            position: relative;
            overflow: hidden;
        }
        .left-panel::before,
        .left-panel::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            border: 1.5px solid rgba(41,121,255,.18);
        }
        .left-panel::before { width: 420px; height: 420px; top: -120px; right: -160px; }
        .left-panel::after  { width: 280px; height: 280px; bottom: -80px; left: -100px; }

        .left-brand { display: flex; align-items: center; gap: .75rem; z-index: 1; }
        .left-brand .icon-wrap {
            width: 42px; height: 42px;
            background: var(--accent);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
        }
        .left-brand .icon-wrap i { color: #fff; font-size: 1.2rem; }
        .left-brand .name { color: #fff; font-size: 1.1rem; font-weight: 700; letter-spacing: .3px; }
        .left-brand .sub  { color: var(--text-muted); font-size: .72rem; letter-spacing: .5px; text-transform: uppercase; }

        .left-hero { z-index: 1; }
        .left-hero h1 { color: #fff; font-size: 2rem; font-weight: 700; line-height: 1.3; margin-bottom: 1rem; }
        .left-hero h1 span { color: var(--accent); }
        .left-hero p { color: #90b4e0; font-size: .92rem; line-height: 1.65; max-width: 340px; }

        .left-features { z-index: 1; }
        .feature-item { display: flex; align-items: center; gap: .75rem; margin-bottom: .9rem; color: #90b4e0; font-size: .88rem; }
        .feature-item i {
            width: 30px; height: 30px;
            background: rgba(41,121,255,.15);
            border-radius: 7px;
            display: flex; align-items: center; justify-content: center;
            color: var(--accent); font-size: .9rem; flex-shrink: 0;
        }

        .left-stats { display: flex; gap: 2rem; z-index: 1; }
        .stat-item .val { color: #fff; font-size: 1.5rem; font-weight: 700; }
        .stat-item .lbl { color: var(--text-muted); font-size: .72rem; text-transform: uppercase; letter-spacing: .8px; margin-top: 2px; }

        /* ── Right panel ────────────────────────── */
        .right-panel {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.5rem;
        }

        .login-box { width: 100%; max-width: 420px; }

        .mobile-brand { display: flex; align-items: center; gap: .65rem; margin-bottom: 2.5rem; }
        .mobile-brand .icon-wrap {
            width: 38px; height: 38px; background: var(--accent);
            border-radius: 9px; display: flex; align-items: center; justify-content: center;
        }
        .mobile-brand .icon-wrap i { color: #fff; font-size: 1.1rem; }
        .mobile-brand .name { color: var(--navy); font-size: 1rem; font-weight: 700; }

        .login-heading { margin-bottom: 2rem; }
        .login-heading h2 { color: var(--navy); font-size: 1.6rem; font-weight: 700; margin-bottom: .3rem; }
        .login-heading p  { color: var(--text-muted); font-size: .9rem; }

        .field-group { margin-bottom: 1.25rem; }
        .field-group label { display: block; font-size: .82rem; font-weight: 600; color: #3d5a7a; margin-bottom: .4rem; letter-spacing: .2px; }

        .input-wrap { position: relative; }
        .input-wrap i.field-icon {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
            color: var(--text-muted); font-size: 1rem; pointer-events: none; transition: color .2s;
        }
        .input-wrap input {
            width: 100%; padding: .72rem 1rem .72rem 2.6rem;
            border: 1.5px solid #d3dde8; border-radius: 9px;
            font-size: .93rem; color: #1a2e45; background: #fff;
            transition: border-color .2s, box-shadow .2s; outline: none;
        }
        .input-wrap input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }
        .input-wrap:focus-within i.field-icon { color: var(--accent); }

        .toggle-pw {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: var(--text-muted); cursor: pointer;
            padding: 4px; font-size: 1rem; transition: color .2s;
        }
        .toggle-pw:hover { color: var(--accent); }

        .error-alert {
            display: flex; align-items: center; gap: .65rem;
            padding: .75rem 1rem;
            background: #fff1f1; border: 1.5px solid #f5c6c6;
            border-radius: 9px; color: #c0392b; font-size: .875rem;
            margin-bottom: 1.4rem;
        }
        .error-alert i { font-size: 1.1rem; flex-shrink: 0; }

        .btn-login {
            width: 100%; padding: .78rem; background: var(--accent);
            color: #fff; border: none; border-radius: 9px;
            font-size: .95rem; font-weight: 600; cursor: pointer;
            transition: background .2s, transform .1s, box-shadow .2s;
            display: flex; align-items: center; justify-content: center; gap: .5rem;
            margin-top: .5rem;
        }
        .btn-login:hover { background: #1a65e8; box-shadow: 0 4px 16px rgba(41,121,255,.35); }
        .btn-login:active { transform: scale(.985); }

        .demo-box {
            margin-top: 1.75rem; padding: 1rem 1.1rem;
            background: #f5f8fc; border: 1px solid #dde6f0; border-radius: 10px;
        }
        .demo-box .demo-title {
            font-size: .75rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .8px; color: var(--text-muted); margin-bottom: .65rem;
            display: flex; align-items: center; gap: .4rem;
        }
        .demo-accounts { display: flex; flex-direction: column; gap: .4rem; }
        .demo-btn {
            display: flex; align-items: center; gap: .6rem;
            padding: .45rem .7rem; background: #fff;
            border: 1px solid #d3dde8; border-radius: 7px;
            cursor: pointer; transition: border-color .15s, background .15s;
            text-align: left; font-family: inherit;
        }
        .demo-btn:hover { border-color: var(--accent); background: #f0f5ff; }
        .role-badge {
            font-size: .68rem; font-weight: 700; padding: 2px 7px;
            border-radius: 4px; text-transform: uppercase; letter-spacing: .4px; flex-shrink: 0;
        }
        .badge-admin   { background: #e8f0fe; color: #1a65e8; }
        .badge-manager { background: #e6f4ea; color: #1e7e34; }
        .badge-asst    { background: #fff3e0; color: #e65c00; }
        .demo-email { font-size: .82rem; color: #3d5a7a; }

        .login-footer { margin-top: 1.5rem; text-align: center; font-size: .78rem; color: var(--text-muted); }

        @media (min-width: 900px) {
            .left-panel { display: flex; }
            .mobile-brand { display: none; }
        }
    </style>
</head>
<body>

<!-- Left decorative panel -->
<div class="left-panel">
    <div class="left-brand">
        <div class="icon-wrap"><i class="bi bi-box-seam-fill"></i></div>
        <div>
            <div class="name">SD Management</div>
            <div class="sub">Sales &amp; Distribution</div>
        </div>
    </div>

    <div class="left-hero">
        <h1>Manage your <span>sales cycle</span> end-to-end</h1>
        <p>From inquiries and quotations to delivery and invoicing — everything in one place.</p>
    </div>

    <div class="left-features">
        <div class="feature-item"><i class="bi bi-cart-check"></i><span>Sales orders, invoices &amp; deliveries</span></div>
        <div class="feature-item"><i class="bi bi-people"></i><span>Customer &amp; product master data</span></div>
        <div class="feature-item"><i class="bi bi-bar-chart-line"></i><span>Real-time dashboard &amp; reports</span></div>
        <div class="feature-item"><i class="bi bi-arrow-return-left"></i><span>Returns &amp; accounts receivable</span></div>
    </div>

    <div class="left-stats">
        <div class="stat-item"><div class="val">8+</div><div class="lbl">Modules</div></div>
        <div class="stat-item"><div class="val">SAP SD</div><div class="lbl">Based on</div></div>
        <div class="stat-item"><div class="val">v1.0</div><div class="lbl">Version</div></div>
    </div>
</div>

<!-- Right login form -->
<div class="right-panel">
    <div class="login-box">

        <!-- Mobile only brand -->
        <div class="mobile-brand">
            <div class="icon-wrap"><i class="bi bi-box-seam-fill"></i></div>
            <div class="name">SD Management System</div>
        </div>

        <div class="login-heading">
            <h2>Welcome back</h2>
            <p>Sign in to your account to continue</p>
        </div>

        <?php if ($error): ?>
        <div class="error-alert">
            <i class="bi bi-exclamation-circle-fill"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" autocomplete="on">

            <div class="field-group">
                <label for="email">Email address</label>
                <div class="input-wrap">
                    <input type="email" id="email" name="email"
                           placeholder="you@example.com"
                           value="<?= htmlspecialchars($_POST['email'] ?? 'admin@example.com') ?>"
                           required autofocus autocomplete="email">
                    <i class="bi bi-envelope field-icon"></i>
                </div>
            </div>

            <div class="field-group">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <input type="password" id="password" name="password"
                           placeholder="••••••••"
                           value="password"
                           required autocomplete="current-password">
                    <i class="bi bi-lock field-icon"></i>
                    <button type="button" class="toggle-pw" id="togglePw" title="Show / hide password">
                        <i class="bi bi-eye" id="toggleIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="bi bi-box-arrow-in-right"></i> Sign in
            </button>
        </form>

        <div class="demo-box">
            <div class="demo-title">
                <i class="bi bi-info-circle"></i> Demo accounts — click to fill
            </div>
            <div class="demo-accounts">
                <button class="demo-btn" onclick="fillDemo('admin@example.com')">
                    <span class="role-badge badge-admin">Admin</span>
                    <span class="demo-email">admin@example.com</span>
                </button>
                <button class="demo-btn" onclick="fillDemo('manager@example.com')">
                    <span class="role-badge badge-manager">Manager</span>
                    <span class="demo-email">manager@example.com</span>
                </button>
                <button class="demo-btn" onclick="fillDemo('assistant@example.com')">
                    <span class="role-badge badge-asst">Assistant</span>
                    <span class="demo-email">assistant@example.com</span>
                </button>
            </div>
        </div>

        <div class="login-footer">
            SAP Sales &amp; Distribution System &nbsp;·&nbsp; Final Year Project
        </div>
    </div>
</div>

<script>
document.getElementById('togglePw').addEventListener('click', function () {
    const pwd  = document.getElementById('password');
    const icon = document.getElementById('toggleIcon');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        pwd.type = 'password';
        icon.className = 'bi bi-eye';
    }
});

function fillDemo(email) {
    document.getElementById('email').value    = email;
    document.getElementById('password').value = 'password';
}
</script>

</body>
</html>