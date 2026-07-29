<?php
/**
 * member/dashboard.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce member authentication (NOT staff)
require_member_login();

$member_id = $_SESSION['member_id'];

// Fetch current member details
$stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();

// Count active surveys currently available
$total_active = $pdo->query("
    SELECT COUNT(*) FROM surveys 
    WHERE status = 'active' AND NOW() BETWEEN start_date AND end_date
")->fetchColumn();

// Count total surveys completed by this member
$completed_stmt = $pdo->prepare("SELECT COUNT(*) FROM responses WHERE member_id = ?");
$completed_stmt->execute([$member_id]);
$total_completed = $completed_stmt->fetchColumn();

// Fetch active surveys along with completion status for this member
$surveys_stmt = $pdo->prepare("
    SELECT s.*,
        (SELECT COUNT(*) FROM responses r WHERE r.survey_id = s.survey_id AND r.member_id = ?) AS already_answered
    FROM surveys s
    WHERE s.status = 'active' AND NOW() BETWEEN s.start_date AND s.end_date
    ORDER BY s.start_date DESC
");
$surveys_stmt->execute([$member_id]);
$active_surveys = $surveys_stmt->fetchAll();

require_once __DIR__ . '/../includes/header_member.php';
?>

<div class="card" style="margin-bottom: 24px;">
    <h1 style="margin-top:0;">Welcome, <?= clean($member['full_name'] ?? $_SESSION['full_name'] ?? 'Member') ?>!</h1>
    <p style="color:var(--text-muted); margin-bottom:0;">
        Account Number: <strong><?= clean($member['account_number'] ?? '') ?></strong>
    </p>
</div>

<div class="grid grid-2" style="margin-bottom: 28px;">
    <div class="card" style="text-align: center;">
        <h2 style="font-size: 2rem; margin: 0; color: var(--primary);"><?= (int)$total_active ?></h2>
        <p style="margin: 4px 0 0 0; color: var(--text-muted);">Active Surveys Available</p>
    </div>
    <div class="card" style="text-align: center;">
        <h2 style="font-size: 2rem; margin: 0; color: var(--primary);"><?= (int)$total_completed ?></h2>
        <p style="margin: 4px 0 0 0; color: var(--text-muted);">Surveys Completed</p>
    </div>
</div>

<h2>Available Surveys</h2>

<?php if (empty($active_surveys)): ?>
    <div class="card">
        <p style="margin:0;">There are no active surveys available right now. Please check back later!</p>
    </div>
<?php else: ?>
    <div class="grid grid-2">
        <?php foreach ($active_surveys as $survey): ?>
            <div class="card">
                <h3 style="margin-top:0;"><?= clean($survey['title']) ?></h3>
                <p><?= clean($survey['description']) ?></p>
                <p class="field-hint">Closes: <?= date('M d, Y g:i A', strtotime($survey['end_date'])) ?></p>

                <?php if ($survey['already_answered'] > 0): ?>
                    <span class="badge badge-inactive">Already Answered</span>
                <?php else: ?>
                    <a href="survey_form.php?survey_id=<?= (int)$survey['survey_id'] ?>" class="btn">Answer Survey</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>