<?php
/**
 * member/change_password.php
 * Used both for the FORCED first-login password change and for
 * voluntary password changes later (accessible from the nav menu).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_member_login();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ?");
    $stmt->execute([$_SESSION['member_id']]);
    $member = $stmt->fetch();

    if (!password_verify($current_password, $member['password'])) {
        $error = 'Your current password is incorrect.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New password and confirmation do not match.';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE members SET password = ?, is_first_login = 0 WHERE member_id = ?");
        $update->execute([$hashed, $_SESSION['member_id']]);

        set_flash('success', 'Password updated successfully.');
        redirect('dashboard.php');
    }
}

require_once __DIR__ . '/../includes/header_member.php';
?>

<div class="card" style="max-width:480px; margin:0 auto;">
    <h1>Change Password</h1>
    <p class="field-hint">For your security, please use a password that only you know.</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= clean($error) ?></div>
    <?php endif; ?>

    <form id="changePasswordForm" method="POST" action="change_password.php">
        <label for="current_password">Current Password</label>
        <input type="password" id="current_password" name="current_password" required>

        <label for="new_password">New Password</label>
        <input type="password" id="new_password" name="new_password" required>

        <label for="confirm_password">Confirm New Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required>

        <div id="pwError" class="form-error"></div>

        <button type="submit" class="btn btn-block">Update Password</button>
    </form>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
<script src="<?= BASE_URL ?>assets/js/validation.js"></script>
