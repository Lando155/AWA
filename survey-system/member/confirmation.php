<?php
/**
 * member/confirmation.php
 * Shown right after a successful survey submission.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_member_login();

$survey_id = (int)($_GET['survey_id'] ?? 0);

$stmt = $pdo->prepare("SELECT title FROM surveys WHERE survey_id = ?");
$stmt->execute([$survey_id]);
$survey = $stmt->fetch();

require_once __DIR__ . '/../includes/header_member.php';
?>

<div class="card" style="max-width:520px; margin:40px auto; text-align:center;">
    <h1 style="color:var(--primary);">Thank You!</h1>
    <p>Your response to <strong><?= clean($survey['title'] ?? 'the survey') ?></strong> has been submitted successfully.</p>
    <a href="surveys.php" class="btn">Back to Surveys</a>
    <a href="dashboard.php" class="btn btn-secondary">Go to Dashboard</a>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
