<?php
/**
 * member/submit_survey.php
 * Handles POST from survey_form.php. Writes one `responses` header row
 * and one `response_answers` row per question, all inside a transaction.
 * Duplicate prevention happens on TWO levels:
 *   1. Application-level check before inserting.
 *   2. Database-level UNIQUE KEY (survey_id, member_id) on `responses`,
 *      which is the real safety net if two requests race each other.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_member_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('surveys.php');
}

$survey_id = (int)($_POST['survey_id'] ?? 0);
$member_id = $_SESSION['member_id'];
$answers = $_POST['answer'] ?? [];

// Re-validate the survey is still open
$stmt = $pdo->prepare("
    SELECT * FROM surveys
    WHERE survey_id = ? AND status = 'active' AND NOW() BETWEEN start_date AND end_date
");
$stmt->execute([$survey_id]);
$survey = $stmt->fetch();

if (!$survey) {
    set_flash('error', 'This survey is no longer available.');
    redirect('surveys.php');
}

// Application-level duplicate check
$check = $pdo->prepare("SELECT COUNT(*) AS c FROM responses WHERE survey_id = ? AND member_id = ?");
$check->execute([$survey_id, $member_id]);
if ($check->fetch()['c'] > 0) {
    set_flash('warning', 'You have already answered this survey.');
    redirect('surveys.php');
}

// Load required questions to validate server-side too (never trust the client)
$qStmt = $pdo->prepare("SELECT * FROM survey_questions WHERE survey_id = ?");
$qStmt->execute([$survey_id]);
$questions = $qStmt->fetchAll();

foreach ($questions as $q) {
    if ($q['is_required']) {
        $qid = $q['question_id'];
        $hasAnswer = !empty($answers[$qid]['choice_id']) || !empty($answers[$qid]['text']) || !empty($answers[$qid]['rating']);
        if (!$hasAnswer) {
            set_flash('error', 'Please answer all required questions.');
            redirect('survey_form.php?survey_id=' . $survey_id);
        }
    }
}

try {
    $pdo->beginTransaction();

    // Insert the response header row.
    // If a race condition causes a duplicate, the UNIQUE KEY will throw
    // a PDOException here and we roll back cleanly (see catch block).
    $insertResponse = $pdo->prepare("INSERT INTO responses (survey_id, member_id) VALUES (?, ?)");
    $insertResponse->execute([$survey_id, $member_id]);
    $response_id = $pdo->lastInsertId();

    $insertAnswer = $pdo->prepare("
        INSERT INTO response_answers (response_id, question_id, choice_id, rating_value, answer_text)
        VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($questions as $q) {
        $qid = $q['question_id'];
        if (!isset($answers[$qid])) continue;

        $choice_id = null;
        $rating_value = null;
        $answer_text = null;

        if ($q['question_type'] === 'multiple_choice') {
            $choice_id = !empty($answers[$qid]['choice_id']) ? (int)$answers[$qid]['choice_id'] : null;
        } elseif ($q['question_type'] === 'yes_no') {
            $answer_text = $answers[$qid]['text'] ?? null; // "Yes" or "No"
        } elseif ($q['question_type'] === 'rating') {
            $rating_value = !empty($answers[$qid]['rating']) ? (int)$answers[$qid]['rating'] : null;
        } elseif ($q['question_type'] === 'short_answer') {
            $answer_text = trim($answers[$qid]['text'] ?? '') ?: null;
        }

        // Skip completely empty optional answers
        if ($choice_id === null && $rating_value === null && $answer_text === null) continue;

        $insertAnswer->execute([$response_id, $qid, $choice_id, $rating_value, $answer_text]);
    }

    $pdo->commit();

    // Refresh the cached results tally for the staff dashboard
    recompute_survey_results($pdo, $survey_id);

    redirect('confirmation.php?survey_id=' . $survey_id);

} catch (PDOException $e) {
    $pdo->rollBack();
    // Error code 23000 = integrity constraint violation (duplicate submission)
    if ($e->getCode() == 23000) {
        set_flash('warning', 'You have already answered this survey.');
    } else {
        set_flash('error', 'Something went wrong while submitting your response. Please try again.');
    }
    redirect('surveys.php');
}
