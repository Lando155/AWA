<?php
/**
 * member/surveys.php
 * Lists all currently active surveys, and shows whether the member
 * has already answered each one (answer-once rule enforced here too,
 * on top of the database UNIQUE constraint).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_member_login();

$stmt = $pdo->prepare("
    SELECT s.*,
        (SELECT COUNT(*) FROM responses r WHERE r.survey_id = s.survey_id AND r.member_id = ?) AS already_answered
    FROM surveys s
    WHERE s.status = 'active' AND NOW() BETWEEN s.start_date AND s.end_date
    ORDER BY s.start_date DESC
");
$stmt->execute([$_SESSION['member_id']]);
$surveys = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header_member.php';
?>

<h1>Available Surveys</h1>

<?php if (empty($surveys)): ?>
    <div class="card">There are no active surveys right now. Please check back later.</div>
<?php else: ?>
    <div class="grid grid-2">
        <?php foreach ($surveys as $survey): ?>
            <div class="card">
                <h3 style="margin-top:0;"><?= clean($survey['title']) ?></h3>
                <p><?= clean($survey['description']) ?></p>
                <p class="field-hint">Open until <?= date('M d, Y g:i A', strtotime($survey['end_date'])) ?></p>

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
