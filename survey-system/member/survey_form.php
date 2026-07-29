<?php
/**
 * member/survey_form.php
 * Displays the questions of a single survey for the member to answer.
 * Supports multiple_choice, yes_no, rating, and short_answer types.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_member_login();

$survey_id = (int)($_GET['survey_id'] ?? 0);

// Load the survey, making sure it's active and open right now
$stmt = $pdo->prepare("
    SELECT * FROM surveys
    WHERE survey_id = ? AND status = 'active' AND NOW() BETWEEN start_date AND end_date
");
$stmt->execute([$survey_id]);
$survey = $stmt->fetch();

if (!$survey) {
    set_flash('error', 'This survey is not available.');
    redirect('surveys.php');
}

// Enforce answer-once rule before even showing the form
$check = $pdo->prepare("SELECT COUNT(*) AS c FROM responses WHERE survey_id = ? AND member_id = ?");
$check->execute([$survey_id, $_SESSION['member_id']]);
if ($check->fetch()['c'] > 0) {
    set_flash('warning', 'You have already answered this survey.');
    redirect('surveys.php');
}

// Load questions + choices
$qStmt = $pdo->prepare("SELECT * FROM survey_questions WHERE survey_id = ? ORDER BY question_order ASC");
$qStmt->execute([$survey_id]);
$questions = $qStmt->fetchAll();

$choiceStmt = $pdo->prepare("SELECT * FROM survey_choices WHERE question_id = ? ORDER BY choice_order ASC");

require_once __DIR__ . '/../includes/header_member.php';
?>

<h1><?= clean($survey['title']) ?></h1>
<p><?= clean($survey['description']) ?></p>

<form id="surveyForm" class="card" method="POST" action="submit_survey.php">
    <input type="hidden" name="survey_id" value="<?= (int)$survey_id ?>">

    <?php foreach ($questions as $q): ?>
        <div class="form-group" data-required="<?= (int)$q['is_required'] ?>" data-question="<?= (int)$q['question_id'] ?>" data-type="<?= clean($q['question_type']) ?>" style="margin-bottom:22px; padding-bottom:18px; border-bottom:1px solid var(--border);">
            <label style="margin:0;"><?= clean($q['question_text']) ?> <?= $q['is_required'] ? '<span style="color:var(--danger);">*</span>' : '' ?></label>

            <?php if ($q['question_type'] === 'multiple_choice'):
                $choiceStmt->execute([$q['question_id']]);
                $choices = $choiceStmt->fetchAll();
            ?>
                <div class="rating-choice" style="flex-wrap:wrap;">
                <?php foreach ($choices as $c): ?>
                    <label>
                        <input type="radio" name="answer[<?= (int)$q['question_id'] ?>][choice_id]" value="<?= (int)$c['choice_id'] ?>">
                        <span><?= clean($c['choice_text']) ?></span>
                    </label>
                <?php endforeach; ?>
                </div>

            <?php elseif ($q['question_type'] === 'yes_no'): ?>
                <div class="rating-choice">
                    <label><input type="radio" name="answer[<?= (int)$q['question_id'] ?>][text]" value="Yes"><span>Yes</span></label>
                    <label><input type="radio" name="answer[<?= (int)$q['question_id'] ?>][text]" value="No"><span>No</span></label>
                </div>

            <?php elseif ($q['question_type'] === 'rating'): ?>
                <div class="rating-choice">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <label>
                        <input type="radio" name="answer[<?= (int)$q['question_id'] ?>][rating]" value="<?= $i ?>">
                        <span><?= $i ?></span>
                    </label>
                <?php endfor; ?>
                </div>
                <p class="field-hint">1 = Very Dissatisfied, 5 = Very Satisfied</p>

            <?php elseif ($q['question_type'] === 'short_answer'): ?>
                <textarea name="answer[<?= (int)$q['question_id'] ?>][text]" rows="3"></textarea>
            <?php endif; ?>

            <div class="form-error"></div>
        </div>
    <?php endforeach; ?>

    <button type="submit" class="btn">Submit Survey</button>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<script src="<?= BASE_URL ?>assets/js/validation.js"></script>
