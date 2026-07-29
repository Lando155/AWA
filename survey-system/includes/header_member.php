<?php
/**
 * includes/header_member.php
 * Member layout header with emerald design system.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// MUST be member login guard, NOT staff
require_member_login();

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Portal | Survey Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <style>
        :root {
            --emerald-primary: #047857;
            --emerald-dark: #064e3b;
            --emerald-light: #ecfdf5;
            --bg-canvas: #f8fafc;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-canvas);
            color: var(--text-dark);
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        .member-navbar {
            background-color: var(--emerald-dark);
            color: #ffffff;
            padding: 0 32px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .member-navbar .brand {
            font-size: 1.25rem;
            font-weight: 700;
            color: #ffffff;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .member-navbar .brand span {
            font-size: 0.75rem;
            background: rgba(255, 255, 255, 0.18);
            padding: 2px 8px;
            border-radius: 6px;
            font-weight: 500;
        }

        .member-nav-links {
            display: flex;
            gap: 20px;
            list-style: none;
            margin: 0;
            padding: 0;
            align-items: center;
        }

        .member-nav-links a {
            color: #d1fae5;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .member-nav-links a:hover {
            color: #ffffff;
        }

        .member-nav-links a.btn-logout {
            color: #fca5a5;
        }

        .member-nav-links a.btn-logout:hover {
            color: #f87171;
        }

        .container {
            max-width: 1000px;
            margin: 36px auto;
            padding: 0 24px;
        }

        .alert-flash {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 0.9rem;
        }

        .alert-flash.success {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
        }

        .alert-flash.error, .alert-flash.danger {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }

        .alert-flash.warning {
            background-color: #fffbe0;
            border: 1px solid #fef08a;
            color: #b45309;
        }

        /* ---------- Shared component overrides (match staff/member dashboard style) ---------- */
        h1 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
            margin: 0 0 20px 0;
        }

        .card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 24px 28px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }

        .grid {
            display: grid;
            gap: 20px;
        }

        .grid-2 { grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
        .grid-3 { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }

        label {
            display: block;
            font-weight: 600;
            font-size: 0.875rem;
            color: var(--text-dark);
            margin: 14px 0 6px;
        }

        input[type=text], input[type=password], input[type=email], input[type=tel],
        input[type=date], input[type=datetime-local], input[type=number],
        textarea, select {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid var(--border-color);
            border-radius: 10px;
            font-size: 0.95rem;
            font-family: inherit;
            box-sizing: border-box;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: var(--emerald-primary);
            box-shadow: 0 0 0 3px rgba(4, 120, 87, 0.15);
        }

        .btn {
            display: inline-block;
            background-color: var(--emerald-primary);
            color: #ffffff;
            border: none;
            padding: 12px 22px;
            border-radius: 10px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 14px;
            text-decoration: none;
            transition: background-color 0.2s ease, box-shadow 0.2s ease;
        }

        .btn:hover {
            background-color: var(--emerald-dark);
            box-shadow: 0 8px 16px -4px rgba(4, 120, 87, 0.3);
            text-decoration: none;
        }

        .btn-secondary { background-color: #64748b; }
        .btn-secondary:hover { background-color: #475569; box-shadow: none; }
        .btn-danger { background-color: #dc2626; }
        .btn-danger:hover { background-color: #b91c1c; box-shadow: none; }
        .btn-block { width: 100%; text-align: center; }

        .badge {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 9999px;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .badge-active   { background: var(--emerald-light); color: var(--emerald-primary); }
        .badge-inactive { background: #f1f5f9; color: var(--text-muted); }
        .badge-closed   { background: #fef2f2; color: #dc2626; }

        .field-hint {
            color: var(--text-muted);
            font-size: 0.85rem;
            margin-top: 4px;
        }

        .form-error {
            color: #dc2626;
            font-size: 0.85rem;
            margin-top: 6px;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 0.9rem;
            border: 1px solid transparent;
        }

        .alert-success { background: var(--emerald-light); border-color: #a7f3d0; color: var(--emerald-primary); }
        .alert-error   { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
        .alert-warning { background: #fffbe0; border-color: #fef08a; color: #b45309; }

        .modal-content {
            border-radius: 16px;
        }
    </style>
</head>
<body>

<header class="member-navbar">
    <a href="<?= BASE_URL ?>member/dashboard.php" class="brand">
        Survey Hub <span>Member</span>
    </a>
    <nav>
        <ul class="member-nav-links">
            <li><a href="<?= BASE_URL ?>member/dashboard.php">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>member/surveys.php">Surveys</a></li>
            <li><a href="<?= BASE_URL ?>member/profile.php">Profile</a></li>
            <li><a href="<?= BASE_URL ?>member/change_password.php">Change Password</a></li>
            <li><a href="<?= BASE_URL ?>member/logout.php" class="btn-logout" id="memberLogoutLink" onclick="return openMemberLogoutModal();">Logout</a></li>
        </ul>
    </nav>
</header>

<!-- Logout Confirmation Modal -->
<div id="memberLogoutOverlay" class="member-modal-overlay" style="display:none;">
    <div class="member-modal-box">
        <h2 style="margin-top:0;">Log Out</h2>
        <p>Are you sure you want to log out?</p>
        <div style="margin-top:16px; display:flex; gap:8px; justify-content:center;">
            <button type="button" class="btn-secondary" onclick="closeMemberLogoutModal()">Cancel</button>
            <a href="<?= BASE_URL ?>member/logout.php" class="btn-logout" style="text-decoration:none; display:inline-flex; align-items:center;">Log Out</a>
        </div>
    </div>
</div>

<style>
.member-modal-overlay {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}
.member-modal-box {
    width: 100%;
    max-width: 360px;
    margin: 0 16px;
    text-align: center;
    background: #fff;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}
.member-modal-box .btn-secondary {
    padding: 8px 16px;
    border-radius: 8px;
    border: 1px solid #d1d5db;
    background: #fff;
    color: #374151;
    cursor: pointer;
}
.member-modal-box .btn-secondary:hover {
    background: #f3f4f6;
}
</style>

<script>
function openMemberLogoutModal() {
    document.getElementById('memberLogoutOverlay').style.display = 'flex';
    return false;
}
function closeMemberLogoutModal() {
    document.getElementById('memberLogoutOverlay').style.display = 'none';
}
</script>

<main class="container">

<?php if ($flash): ?>
    <div class="alert-flash <?= clean($flash['type']) ?>">
        <?= clean($flash['message']) ?>
    </div>
<?php endif; ?>