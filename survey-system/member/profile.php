<?php
/**
 * member/profile.php
 * Lets a member view and update their own optional profile details.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_member_login();

$member_id = $_SESSION['member_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $update = $pdo->prepare("UPDATE members SET email = ?, contact_number = ?, address = ? WHERE member_id = ?");
        $update->execute([$email ?: null, $contact_number ?: null, $address ?: null, $member_id]);
        set_flash('success', 'Profile updated successfully.');
        redirect('profile.php');
    }
}

$stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();

require_once __DIR__ . '/../includes/header_member.php';
?>

<div class="card" style="max-width:520px; margin:0 auto;">
    <h1>My Profile</h1>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= clean($error) ?></div>
    <?php endif; ?>

    <p><strong>Account Number:</strong> <?= clean($member['account_number']) ?> <span class="field-hint">(cannot be changed)</span></p>
    <p><strong>Full Name:</strong> <?= clean($member['full_name']) ?> <span class="field-hint">(cannot be changed)</span></p>

    <form method="POST" action="profile.php">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= clean($member['email']) ?>">

        <label for="contact_number">Contact Number</label>
        <input type="tel" id="contact_number" name="contact_number" value="<?= clean($member['contact_number']) ?>">

        <label for="address">Address</label>
        <textarea id="address" name="address" rows="2"><?= clean($member['address']) ?></textarea>

        <button type="submit" class="btn">Save Changes</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
