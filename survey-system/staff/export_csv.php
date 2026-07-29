<?php
/**
 * staff/export_csv.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_staff_login();

$survey_id = (int)($_GET['survey_id'] ?? 0);

$stmt = $pdo->prepare("SELECT title FROM surveys WHERE survey_id = ?");
$stmt->execute([$survey_id]);
$survey = $stmt->fetch();

if (!$survey) {
    set_flash('error', 'Survey not found.');
    redirect('survey_list.php');
}

$respondents = $pdo->prepare("
    SELECT m.account_number, m.full_name, r.submitted_at
    FROM responses r INNER JOIN members m ON m.member_id = r.member_id
    WHERE r.survey_id = ? ORDER BY r.submitted_at ASC
");
$respondents->execute([$survey_id]);
$rows = $respondents->fetchAll();

$filename = 'respondents_' . preg_replace('/[^a-z0-9]+/i', '_', $survey['title']) . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Account Number', 'Full Name', 'Submitted At']);
foreach ($rows as $r) {
    fputcsv($output, [$r['account_number'], $r['full_name'], $r['submitted_at']]);
}
fclose($output);
exit;