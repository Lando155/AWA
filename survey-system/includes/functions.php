<?php
/**
 * includes/functions.php
 * Shared helper functions used by both the member and staff modules.
 */

// Ensure sessions are active before checking any $_SESSION variables
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Clean user input before displaying it back (prevents XSS) */
function clean($value) {
    return htmlspecialchars(trim($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Redirect helper */
function redirect($path) {
    header("Location: {$path}");
    exit;
}

/** Flash message helpers */
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/** Returns true if a member is currently logged in */
function member_logged_in() {
    return isset($_SESSION['member_id']);
}

/** Returns true if staff is currently logged in */
function staff_logged_in() {
    return isset($_SESSION['staff_id']);
}

/** Force login for member-only pages */
function require_member_login() {
    if (!member_logged_in()) {
        redirect(BASE_URL . 'member/login.php');
    }

    // Re-check status on every request so a mid-session deactivation
    // by staff immediately kicks the member out.
    global $pdo;
    $stmt = $pdo->prepare("SELECT status FROM members WHERE member_id = ?");
    $stmt->execute([$_SESSION['member_id']]);
    $current = $stmt->fetch();

    if (!$current || $current['status'] !== 'active') {
        session_unset();
        session_destroy();
        redirect(BASE_URL . 'member/login.php?deactivated=1');
    }
}

/** Force login for staff-only pages */
function require_staff_login() {
    if (!staff_logged_in()) {
        redirect(BASE_URL . 'staff/login.php');
    }
}

/**
 * Recompute the survey_results cache table for one survey.
 */
function recompute_survey_results($pdo, $survey_id) {
    $stmt = $pdo->prepare("
        SELECT ra.question_id, ra.choice_id, COUNT(*) AS total
        FROM response_answers ra
        INNER JOIN responses r ON r.response_id = ra.response_id
        WHERE r.survey_id = ? AND ra.choice_id IS NOT NULL
        GROUP BY ra.question_id, ra.choice_id
    ");
    $stmt->execute([$survey_id]);
    $tallies = $stmt->fetchAll();

    foreach ($tallies as $row) {
        $upsert = $pdo->prepare("
            INSERT INTO survey_results (survey_id, question_id, choice_id, response_count)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE response_count = VALUES(response_count)
        ");
        $upsert->execute([$survey_id, $row['question_id'], $row['choice_id'], $row['total']]);
    }
}

/** Get Yes/No pseudo-choices for yes_no type questions */
function yes_no_choices() {
    return ['Yes', 'No'];
}