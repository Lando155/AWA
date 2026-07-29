<?php
/**
 * index.php - Main Portal Landing Page
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

// Auto-redirect if already logged in
if (member_logged_in()) {
    redirect('member/dashboard.php');
}
if (staff_logged_in()) {
    redirect('staff/dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Survey Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">

    <style>
        :root {
            --emerald-primary: #047857;
            --emerald-dark: #064e3b;
            --emerald-light: #ecfdf5;
            --slate-primary: #3b82f6;
            --slate-dark: #2563eb;
            --slate-light: #eff6ff;
            --bg-canvas: #f8fafc;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-canvas);
            color: var(--text-dark);
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        /* Top navigation bar — matches member/staff dashboards */
        .navbar {
            background-color: var(--emerald-dark);
            color: #ffffff;
            padding: 0 32px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .navbar-brand {
            font-size: 1.25rem;
            font-weight: 700;
            color: #ffffff;
            text-decoration: none;
        }

        .navbar-links {
            display: flex;
            gap: 20px;
        }

        .navbar-links a {
            color: #d1fae5;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .navbar-links a:hover {
            color: #ffffff;
        }

        .container {
            max-width: 900px;
            margin: 64px auto;
            padding: 0 24px;
        }

        .card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 18px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            padding: 44px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 36px;
        }

        .page-header h1 {
            font-size: 1.875rem;
            font-weight: 700;
            margin: 0 0 8px 0;
        }

        .page-header p {
            color: var(--text-muted);
            margin: 0;
            font-size: 0.95rem;
        }

        .portal-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .portal-option {
            border: 1px solid var(--border-color);
            border-radius: 14px;
            padding: 26px 24px;
            text-align: center;
        }

        .portal-option h2 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0 0 8px 0;
        }

        .portal-option p {
            font-size: 0.875rem;
            color: var(--text-muted);
            line-height: 1.5;
            margin: 0 0 20px 0;
        }

        .btn {
            display: inline-block;
            width: 100%;
            color: #ffffff;
            border: none;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            box-sizing: border-box;
            transition: background-color 0.2s ease;
        }

        .btn-emerald { background-color: var(--emerald-primary); }
        .btn-emerald:hover { background-color: var(--emerald-dark); }

        .btn-slate { background-color: var(--slate-primary); }
        .btn-slate:hover { background-color: var(--slate-dark); }

        .footer-note {
            text-align: center;
            font-size: 0.8125rem;
            color: var(--text-muted);
            margin-top: 32px;
        }

        @media (max-width: 620px) {
            .portal-grid { grid-template-columns: 1fr; }
            .card { padding: 28px 22px; }
            .navbar { padding: 0 20px; }
        }
    </style>
</head>
<body>

<header class="navbar">
    <a href="index.php" class="navbar-brand">Survey Hub</a>
    <nav class="navbar-links">
        <a href="member/login.php">Member Login</a>
        <a href="staff/login.php">Staff Login</a>
    </nav>
</header>

<div class="container">
    <div class="card">
        <div class="page-header">
            <h1>Welcome to Survey Hub</h1>
            <p>Select your portal to continue.</p>
        </div>

        <div class="portal-grid">
            <div class="portal-option">
                <h2>Member Portal</h2>
                <p>Answer surveys and manage your account.</p>
                <a href="member/login.php" class="btn btn-emerald">Continue as Member</a>
            </div>

            <div class="portal-option">
                <h2>Staff / Admin</h2>
                <p>Manage surveys, members, and reports.</p>
                <a href="staff/login.php" class="btn btn-slate">Continue as Staff</a>
            </div>
        </div>

        <p class="footer-note">&copy; <?= date('Y') ?> Survey Hub System. All rights reserved.</p>
    </div>
</div>

</body>
</html>
