<?php
/**
 * staff/members.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_staff_login();

$error = '';

// Add new member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_member') {
    $account_number   = trim($_POST['account_number'] ?? '');
    $full_name        = trim($_POST['full_name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($account_number === '' || $full_name === '') {
        $error = 'Account number and full name are required.';
    } elseif ($password === '') {
        $error = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Password and confirmation do not match.';
    } else {
        $check = $pdo->prepare("SELECT COUNT(*) AS c FROM members WHERE account_number = ?");
        $check->execute([$account_number]);
        if ($check->fetch()['c'] > 0) {
            $error = 'An account with that number already exists.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare("
                INSERT INTO members (account_number, password, full_name, email, is_first_login, status)
                VALUES (?, ?, ?, ?, 1, 'active')
            ");
            $insert->execute([$account_number, $hashedPassword, $full_name, $email ?: null]);
            set_flash('success', "Member added successfully.");
            redirect('members.php');
        }
    }
}

// Reset member password
$resetError = '';
$resetMemberId = 0;
$resetAccountNumber = '';
$resetFullName = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_member_password') {
    $resetMemberId    = (int)($_POST['member_id'] ?? 0);
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $force_change     = isset($_POST['force_change']) ? 1 : 0;

    $stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ?");
    $stmt->execute([$resetMemberId]);
    $target = $stmt->fetch();

    if ($target) {
        $resetAccountNumber = $target['account_number'];
        $resetFullName = $target['full_name'];
    }

    if (!$target) {
        $resetError = 'Member not found.';
    } elseif (strlen($new_password) < 8) {
        $resetError = 'New password must be at least 8 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $resetError = 'New password and confirmation do not match.';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE members SET password = ?, is_first_login = ? WHERE member_id = ?");
        $update->execute([$hashed, $force_change, $resetMemberId]);
        set_flash('success', "Password updated for {$target['account_number']}.");
        redirect('members.php');
    }
}

// Deactivate member
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'deactivate_member') {
    $id = (int)$_POST['member_id'];
    $reason = trim($_POST['deactivate_reason'] ?? '');

    $stmt = $pdo->prepare("SELECT status FROM members WHERE member_id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();

    if ($current && $current['status'] === 'active') {
        $update = $pdo->prepare("UPDATE members SET status = 'inactive' WHERE member_id = ?");
        $update->execute([$id]);
        set_flash('success', 'Member deactivated successfully.');
    }
    redirect('members.php');
}

// Toggle active status GET
if (isset($_GET['toggle_active'])) {
    $id = (int)$_GET['toggle_active'];
    $update = $pdo->prepare("UPDATE members SET status = 'active' WHERE member_id = ?");
    $update->execute([$id]);
    set_flash('success', 'Member activated successfully.');
    redirect('members.php');
}

$members = $pdo->query("SELECT * FROM members ORDER BY created_at DESC")->fetchAll();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Management | Survey Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">

    <style>
        :root {
            --primary-green: #047857;
            --primary-green-dark: #065f46;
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
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        .navbar-brand {
            font-size: 1.25rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #ffffff;
            text-decoration: none;
        }

        .navbar-brand span {
            font-weight: 400;
            font-size: 0.85rem;
            background: rgba(255, 255, 255, 0.15);
            padding: 2px 8px;
            border-radius: 6px;
        }

        .navbar-nav {
            display: flex;
            gap: 24px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .navbar-nav a {
            color: #d1fae5;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .navbar-nav a:hover,
        .navbar-nav a.active {
            color: #ffffff;
            font-weight: 600;
        }

        .container { max-width: 1140px; margin: 36px auto; padding: 0 24px; }

        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; }
        .page-header h1 { font-size: 1.875rem; font-weight: 700; margin: 0 0 6px 0; }
        .page-header p { color: var(--text-muted); margin: 0; font-size: 0.95rem; }

        .btn-primary {
            background: var(--primary-green);
            color: #ffffff;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: background 0.2s ease;
            font-size: 0.9rem;
        }
        .btn-primary:hover { background: var(--primary-green-dark); }

        .card { background: #ffffff; border-radius: 18px; border: 1px solid var(--border-color); box-shadow: 0 1px 3px rgba(0,0,0,0.02); padding: 24px; }
        .data-table { width: 100%; border-collapse: collapse; text-align: left; }
        .data-table th { background-color: #f8fafc; color: #475569; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; padding: 14px 18px; border-bottom: 1px solid var(--border-color); }
        .data-table td { padding: 16px 18px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; color: #334155; vertical-align: middle; }

        .status-pill { display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; text-transform: capitalize; }
        .status-pill.active { background-color: #dcfce7; color: #15803d; }
        .status-pill.inactive { background-color: #f1f5f9; color: #64748b; }

        /* Action Buttons Styling */
        .action-buttons {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 5px 11px;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            border-radius: 6px;
            border: 1px solid transparent;
            transition: all 0.15s ease-in-out;
            cursor: pointer;
            line-height: 1.2;
        }

        .btn-reset {
            background-color: #f1f5f9;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-reset:hover {
            background-color: #e2e8f0;
            color: #0f172a;
            text-decoration: none;
        }

        .btn-danger {
            background-color: #fef2f2;
            color: #dc2626;
            border-color: #fecaca;
        }
        .btn-danger:hover {
            background-color: #dc2626;
            color: #ffffff;
            text-decoration: none;
        }

        .btn-activate {
            background-color: #dcfce7;
            color: #15803d;
            border-color: #86efac;
        }
        .btn-activate:hover {
            background-color: #15803d;
            color: #ffffff;
            text-decoration: none;
        }

        .alert-success { background-color: #ecfdf5; border: 1px solid #a7f3d0; color: var(--primary-green); padding: 14px 18px; border-radius: 12px; margin-bottom: 24px; }

        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(4px); z-index: 1000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: #ffffff; width: 100%; max-width: 480px; border-radius: 20px; padding: 32px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); box-sizing: border-box; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-header h2 { font-size: 1.35rem; font-weight: 700; margin: 0; }
        .close-modal { background: transparent; border: none; font-size: 1.5rem; color: var(--text-muted); cursor: pointer; }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; }
        .form-control { width: 100%; padding: 10px 14px; border: 1.5px solid var(--border-color); border-radius: 10px; font-size: 0.9rem; box-sizing: border-box; outline: none; font-family: inherit; }
        .form-control:focus { border-color: var(--primary-green); }
        .form-actions { display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px; }
    </style>
</head>
<body>

<header class="navbar">
    <a href="dashboard.php" class="navbar-brand">Survey Hub <span>Staff</span></a>
    <nav>
        <ul class="navbar-nav">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="survey_list.php">Survey Management</a></li>
            <li><a href="members.php" class="active">Member Management</a></li>
            <li><a href="#" onclick="openLogoutModal(); return false;">Logout</a></li>
        </ul>
    </nav>
</header>

<div class="container">
    <div class="page-header">
        <div>
            <h1>Member Management</h1>
            <p>Manage member credentials and access status.</p>
        </div>
        <button type="button" class="btn-primary" onclick="openAddMemberModal()">+ Add Member</button>
    </div>

    <?php if ($flash): ?>
        <div class="alert-success"><?= clean($flash['message']) ?></div>
    <?php endif; ?>

    <div class="card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Account #</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $m): ?>
                    <tr>
                        <td><strong><?= clean($m['account_number']) ?></strong></td>
                        <td><?= clean($m['full_name']) ?></td>
                        <td><?= clean($m['email'] ?: 'N/A') ?></td>
                        <td><span class="status-pill <?= clean($m['status']) ?>"><?= ucfirst(clean($m['status'])) ?></span></td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($m['status'] === 'active'): ?>
                                    <a href="#" class="btn-action btn-danger" onclick="openDeactivateModal(<?= (int)$m['member_id'] ?>, '<?= clean(addslashes($m['full_name'])) ?>'); return false;">Deactivate</a>
                                <?php else: ?>
                                    <a href="members.php?toggle_active=<?= (int)$m['member_id'] ?>" class="btn-action btn-activate" onclick="return confirm('Activate this member?');">Activate</a>
                                <?php endif; ?>

                                <a href="#" class="btn-action btn-reset" data-member-id="<?= (int)$m['member_id'] ?>" data-account-number="<?= clean($m['account_number']) ?>" data-full-name="<?= clean($m['full_name']) ?>" onclick="openResetModal(this); return false;">Reset Password</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($members)): ?>
                    <tr><td colspan="5" style="text-align:center; padding: 32px; color: var(--text-muted);">No members found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Member Modal -->
<div id="addMemberOverlay" class="modal <?= !empty($error) ? 'active' : '' ?>">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add Member</h2>
            <button type="button" class="close-modal" onclick="closeAddMemberModal()">&times;</button>
        </div>
        <?php if ($error): ?><div style="background:#fef2f2; border:1px solid #fecaca; color:#dc2626; padding:12px; border-radius:10px; font-size:0.85rem; margin-bottom:16px;"><?= clean($error) ?></div><?php endif; ?>
        <form method="POST" action="members.php">
            <input type="hidden" name="action" value="add_member">
            <div class="form-group">
                <label for="account_number">Account Number *</label>
                <input type="text" id="account_number" name="account_number" class="form-control" required value="<?= clean($_POST['account_number'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= clean($_POST['full_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= clean($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" class="form-control" required minlength="8">
            </div>
            <div class="form-group">
                <label for="confirm_password_add">Confirm Password *</label>
                <input type="password" id="confirm_password_add" name="confirm_password" class="form-control" required minlength="8">
            </div>
            <div class="form-actions">
                <button type="button" class="btn-primary" style="background:transparent; color:var(--text-muted); border:1px solid var(--border-color);" onclick="closeAddMemberModal()">Cancel</button>
                <button type="submit" class="btn-primary">Add Member</button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div id="resetPwOverlay" class="modal <?= !empty($resetError) ? 'active' : '' ?>">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Reset Password</h2>
            <button type="button" class="close-modal" onclick="closeResetModal()">&times;</button>
        </div>
        <p style="color:var(--text-muted); font-size:0.85rem; margin-top: -10px; margin-bottom: 20px;">Member: <strong id="resetPwMemberLabel"></strong></p>
        <?php if ($resetError): ?><div style="background:#fef2f2; border:1px solid #fecaca; color:#dc2626; padding:12px; border-radius:10px; font-size:0.85rem; margin-bottom:16px;"><?= clean($resetError) ?></div><?php endif; ?>
        <form method="POST" action="members.php">
            <input type="hidden" name="action" value="reset_member_password">
            <input type="hidden" name="member_id" id="resetPwMemberId" value="<?= $resetMemberId ?: '' ?>">
            
            <div class="form-group">
                <label for="new_password">New Password *</label>
                <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8">
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8">
            </div>
            <div class="form-actions">
                <button type="button" class="btn-primary" style="background:transparent; color:var(--text-muted); border:1px solid var(--border-color);" onclick="closeResetModal()">Cancel</button>
                <button type="submit" class="btn-primary">Save New Password</button>
            </div>
        </form>
    </div>
</div>

<!-- Deactivate Reason Modal -->
<div id="deactivateMemberOverlay" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Deactivate Member</h2>
            <button type="button" class="close-modal" onclick="closeDeactivateModal()">&times;</button>
        </div>
        <p style="color:var(--text-muted); font-size:0.9rem; margin-top: -10px; margin-bottom: 20px;">Deactivating account for: <strong id="modalDeactivateName"></strong></p>
        <form method="POST" action="members.php">
            <input type="hidden" name="action" value="deactivate_member">
            <input type="hidden" name="member_id" id="modalDeactivateId" value="">
            <div class="form-group">
                <label for="deactivate_reason">Reason for Deactivation *</label>
                <textarea name="deactivate_reason" id="deactivate_reason" class="form-control" rows="3" required placeholder="State reason..."></textarea>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-primary" style="background:transparent; color:var(--text-muted); border:1px solid var(--border-color);" onclick="closeDeactivateModal()">Cancel</button>
                <button type="submit" class="btn-primary" style="background:#dc2626;">Confirm Deactivation</button>
            </div>
        </form>
    </div>
</div>

<!-- Logout Confirmation Modal -->
<div id="logoutModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Confirm Logout</h2>
            <button type="button" class="close-modal" onclick="closeLogoutModal()">&times;</button>
        </div>
        <p style="color:var(--text-muted); font-size:0.9rem; margin-top: -10px; margin-bottom: 20px;">
            Are you sure you want to log out of your session?
        </p>
        <div class="form-actions">
            <button type="button" class="btn-primary" style="background:transparent; color:var(--text-muted); border:1px solid var(--border-color);" onclick="closeLogoutModal()">Cancel</button>
            <a href="logout.php" class="btn-primary" style="background:#dc2626; text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Log Out</a>
        </div>
    </div>
</div>

<script>
function openAddMemberModal() { document.getElementById('addMemberOverlay').classList.add('active'); }
function closeAddMemberModal() { document.getElementById('addMemberOverlay').classList.remove('active'); }

function openResetModal(linkEl) {
    document.getElementById('resetPwMemberId').value = linkEl.getAttribute('data-member-id');
    document.getElementById('resetPwMemberLabel').textContent = linkEl.getAttribute('data-full-name') + ' (' + linkEl.getAttribute('data-account-number') + ')';
    document.getElementById('resetPwOverlay').classList.add('active');
}
function closeResetModal() { document.getElementById('resetPwOverlay').classList.remove('active'); }

function openDeactivateModal(id, name) {
    document.getElementById('modalDeactivateId').value = id;
    document.getElementById('modalDeactivateName').textContent = name;
    document.getElementById('deactivateMemberOverlay').classList.add('active');
}
function closeDeactivateModal() { document.getElementById('deactivateMemberOverlay').classList.remove('active'); }

function openLogoutModal() { document.getElementById('logoutModal').classList.add('active'); }
function closeLogoutModal() { document.getElementById('logoutModal').classList.remove('active'); }

// Click-outside listener for all modals
window.addEventListener('click', function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('active');
    }
});
</script>

</body>
</html>