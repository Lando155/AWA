<?php
/**
 * staff/change_password.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_staff_login();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM staff WHERE staff_id = ?");
    $stmt->execute([$_SESSION['staff_id']]);
    $staff = $stmt->fetch();

    $stored_hash = $staff['password_hash'] ?? $staff['password'] ?? '';

    if (!$staff || !password_verify($current_password, $stored_hash)) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new_password) < 8) {
        $error = 'New password must be at least 8 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New password and confirmation do not match.';
    } elseif (password_verify($new_password, $stored_hash)) {
        $error = 'New password must be different from your current password.';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE staff SET password = ? WHERE staff_id = ?");
        $update->execute([$hashed, $_SESSION['staff_id']]);
        set_flash('success', 'Password changed successfully.');
        redirect('dashboard.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password | Survey Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">

    <style>
        :root {
            --primary-green: #0f766e;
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

        .navbar {
            background-color: #064e3b;
            color: #ffffff;
            padding: 0 32px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar-brand { font-size: 1.25rem; font-weight: 700; color: #ffffff; text-decoration: none; }
        .navbar-brand span { font-weight: 400; font-size: 0.85rem; background: rgba(255, 255, 255, 0.15); padding: 2px 8px; border-radius: 6px; }

        .navbar-nav { display: flex; gap: 24px; list-style: none; margin: 0; padding: 0; }
        .navbar-nav a { color: #d1fae5; text-decoration: none; font-size: 0.9rem; font-weight: 500; }

        .container { max-width: 560px; margin: 48px auto; padding: 0 24px; }

        .card { background: #ffffff; border-radius: 18px; border: 1px solid var(--border-color); padding: 32px; box-shadow: 0 1px 3px rgba(0,0,0,0.02); }
        .card h1 { font-size: 1.5rem; font-weight: 700; margin: 0 0 8px 0; }
        .card p { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 24px; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; }
        .form-control { width: 100%; padding: 10px 14px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 0.9rem; box-sizing: border-box; }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background-color: #047857;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-submit:hover { background-color: #065f46; }

        .alert-error { background-color: #fef2f2; border: 1px solid #fecaca; color: #dc2626; padding: 12px 16px; border-radius: 10px; font-size: 0.875rem; margin-bottom: 20px; }
    </style>
</head>
<body>

<header class="navbar">
    <a href="dashboard.php" class="navbar-brand">Survey Hub <span>Staff</span></a>
    <nav>
        <ul class="navbar-nav">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="survey_list.php">Survey Management</a></li>
            <li><a href="members.php">Member Management</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>
</header>

<div class="container">
    <div class="card">
        <h1>Change Password</h1>
        <p>Update your account access credentials.</p>

        <?php if ($error): ?>
            <div class="alert-error"><?= clean($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="change_password.php">
            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8">
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8">
            </div>

            <button type="submit" class="btn-submit">Update Password</button>
        </form>
    </div>
</div>

</body>
</html>