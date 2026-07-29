<?php
/**
 * includes/header_staff.php
 * Top navigation for all staff/admin pages.
 */
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Portal - Surveu Hub</title>
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
<header class="topbar topbar-staff">
    <div class="topbar-inner">
        <span class="brand">Survey Hub<small>Staff</small></span>
        <nav class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="survey_list.php">Survey Management</a>
            <a href="members.php">Member Management</a>
            <a href="logout.php" id="logoutLink" onclick="return openLogoutModal(this);">Logout</a>
        </nav>
    </div>
</header>

<!-- Logout Confirmation Modal -->
<div id="logoutOverlay" class="modal-overlay" style="display:none;">
    <div class="modal-box card">
        <h2 style="margin-top:0;">Log Out</h2>
        <p>Are you sure you want to log out?</p>
        <div style="margin-top:16px; display:flex; gap:8px; justify-content:center;">
            <button type="button" class="btn btn-secondary" onclick="closeLogoutModal()">Cancel</button>
            <a href="logout.php" class="btn">Log Out</a>
        </div>
    </div>
</div>

<style>
.modal-overlay {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}
.modal-box {
    width: 100%;
    max-width: 360px;
    margin: 0 16px;
    text-align: center;
}
</style>

<script>
function openLogoutModal(linkEl) {
    document.getElementById('logoutOverlay').style.display = 'flex';
    return false;
}
function closeLogoutModal() {
    document.getElementById('logoutOverlay').style.display = 'none';
}
</script>
<main class="page-container">
<?php if ($flash): ?>
    <div class="alert alert-<?= clean($flash['type']) ?>"><?= clean($flash['message']) ?></div>
<?php endif; ?>