<?php
/**
 * staff/reports.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_staff_login();

$survey_id = (int)($_GET['survey_id'] ?? 0);

$stmt = $pdo->prepare("SELECT s.*, st.full_name AS creator FROM surveys s LEFT JOIN staff st ON st.staff_id = s.created_by WHERE s.survey_id = ?");
$stmt->execute([$survey_id]);
$survey = $stmt->fetch();

if (!$survey) {
    set_flash('error', 'Survey not found.');
    redirect('survey_list.php');
}

recompute_survey_results($pdo, $survey_id);

$totalResponses = $pdo->prepare("SELECT COUNT(*) AS c FROM responses WHERE survey_id = ?");
$totalResponses->execute([$survey_id]);
$totalResponses = $totalResponses->fetch()['c'];

$qStmt = $pdo->prepare("SELECT * FROM survey_questions WHERE survey_id = ? ORDER BY question_order ASC");
$qStmt->execute([$survey_id]);
$questions = $qStmt->fetchAll();

$mcResultsStmt = $pdo->prepare("
    SELECT sc.choice_text, COALESCE(sr.response_count, 0) AS total
    FROM survey_choices sc LEFT JOIN survey_results sr ON sr.choice_id = sc.choice_id
    WHERE sc.question_id = ? ORDER BY sc.choice_order ASC
");
$yesNoStmt = $pdo->prepare("
    SELECT answer_text, COUNT(*) AS total FROM response_answers ra
    INNER JOIN responses r ON r.response_id = ra.response_id
    WHERE ra.question_id = ? AND r.survey_id = ? AND ra.answer_text IS NOT NULL
    GROUP BY answer_text
");
$ratingStmt = $pdo->prepare("
    SELECT rating_value, COUNT(*) AS total FROM response_answers ra
    INNER JOIN responses r ON r.response_id = ra.response_id
    WHERE ra.question_id = ? AND r.survey_id = ? AND ra.rating_value IS NOT NULL
    GROUP BY rating_value ORDER BY rating_value
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Survey Report | Survey Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">

    <style>
        :root {
            --primary-green: #047857;
            --primary-green-dark: #065f46;
            --bg-canvas: #f8fafc;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-canvas);
            color: var(--text-dark);
            margin: 0;
            padding: 0;
            min-height: 100vh;
        }

        .navbar {
            background-color: #064e3b;
            color: #ffffff;
            padding: 0 32px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }

        .navbar-brand {
            font-size: 1.25rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #ffffff;
            text-decoration: none;
        }

        .navbar-brand span {
            font-weight: 400;
            font-size: 0.85rem;
            background: rgba(255, 255, 255, 0.15);
            padding: 2px 8px;
            border-radius: 6px;
        }

        .navbar-nav {
            display: flex;
            gap: 24px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .navbar-nav a {
            color: #d1fae5;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .navbar-nav a:hover,
        .navbar-nav a.active {
            color: #ffffff;
            font-weight: 600;
        }

        .container {
            max-width: 960px;
            margin: 36px auto;
            padding: 0 24px;
        }

        .card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            padding: 28px;
            margin-bottom: 24px;
        }

        .btn-primary {
            background: var(--primary-green);
            color: #ffffff;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.875rem;
        }

        .btn-secondary {
            background: #ffffff;
            color: #334155;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid var(--border-color);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.875rem;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            margin-top: 12px;
        }

        .data-table th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border-color);
        }

        .data-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.9rem;
            color: #334155;
        }

        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 16px;
        }

        .meta-item label {
            display: block;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            font-weight: 700;
        }

        .meta-item span {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-dark);
        }

        @media print {
            .navbar, .no-print { display: none !important; }
            body { background: #ffffff; }
            .container { max-width: 100%; margin: 0; padding: 0; }
            .card { border: 1px solid #e2e8f0; box-shadow: none; margin-bottom: 16px; page-break-inside: avoid; }
        }
    </style>
</head>
<body>

<header class="navbar">
    <a href="dashboard.php" class="navbar-brand">Survey Hub <span>Staff</span></a>
    <nav>
        <ul class="navbar-nav">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="survey_list.php" class="active">Survey Management</a></li>
            <li><a href="members.php">Member Management</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>
</header>

<div class="container">
    <div class="no-print" style="margin-bottom:24px; display:flex; gap:12px; align-items:center; justify-content:space-between;">
        <div>
            <a href="results.php?survey_id=<?= (int)$survey_id ?>" class="btn-secondary">&larr; Back to Results</a>
        </div>
        <div style="display:flex; gap:12px;">
            <a href="export_csv.php?survey_id=<?= (int)$survey_id ?>" class="btn-secondary">Export Respondents (CSV)</a>
            <button class="btn-primary" onclick="window.print()">Print / Save as PDF</button>
        </div>
    </div>

    <div class="card">
        <h1 style="margin:0 0 8px 0; font-size:1.75rem; font-weight:700;">Survey Report Summary</h1>
        <p style="color:var(--text-muted); margin:0 0 16px 0; font-size:0.95rem;"><?= clean($survey['description'] ?: 'No description provided.') ?></p>
        
        <div class="meta-grid">
            <div class="meta-item"><label>Title</label><span><?= clean($survey['title']) ?></span></div>
            <div class="meta-item"><label>Period</label><span><?= date('M d, Y', strtotime($survey['start_date'])) ?> &ndash; <?= date('M d, Y', strtotime($survey['end_date'])) ?></span></div>
            <div class="meta-item"><label>Created By</label><span><?= clean($survey['creator']) ?></span></div>
            <div class="meta-item"><label>Total Responses</label><span><?= (int)$totalResponses ?></span></div>
            <div class="meta-item"><label>Generated</label><span><?= date('M d, Y g:i A') ?></span></div>
        </div>
    </div>

    <?php foreach ($questions as $idx => $q): ?>
        <div class="card">
            <h3 style="margin:0 0 12px 0; font-size:1.1rem; font-weight:700;">Q<?= $idx + 1 ?>: <?= clean($q['question_text']) ?></h3>

            <?php if ($q['question_type'] === 'multiple_choice'):
                $mcResultsStmt->execute([$q['question_id']]);
                $rows = $mcResultsStmt->fetchAll();
            ?>
                <table class="data-table">
                    <thead><tr><th>Choice</th><th style="width:140px; text-align:right;">Responses</th></tr></thead>
                    <tbody><?php foreach ($rows as $r): ?><tr><td><?= clean($r['choice_text']) ?></td><td style="text-align:right; font-weight:600;"><?= (int)$r['total'] ?></td></tr><?php endforeach; ?></tbody>
                </table>

            <?php elseif ($q['question_type'] === 'yes_no'):
                $yesNoStmt->execute([$q['question_id'], $survey_id]);
                $rows = $yesNoStmt->fetchAll();
            ?>
                <table class="data-table">
                    <thead><tr><th>Answer</th><th style="width:140px; text-align:right;">Responses</th></tr></thead>
                    <tbody><?php foreach ($rows as $r): ?><tr><td><?= clean($r['answer_text']) ?></td><td style="text-align:right; font-weight:600;"><?= (int)$r['total'] ?></td></tr><?php endforeach; ?></tbody>
                </table>

            <?php elseif ($q['question_type'] === 'rating'):
                $ratingStmt->execute([$q['question_id'], $survey_id]);
                $rows = $ratingStmt->fetchAll();
                $total = array_sum(array_column($rows, 'total'));
                $sum = 0; foreach ($rows as $r) { $sum += $r['rating_value'] * $r['total']; }
                $avg = $total > 0 ? round($sum / $total, 2) : 0;
            ?>
                <p style="margin:0 0 12px 0; font-size:0.9rem; color:var(--text-muted);">Average Rating: <strong style="color:var(--text-dark);"><?= $avg ?> / 5</strong> (<?= (int)$total ?> total votes)</p>
                <table class="data-table">
                    <thead><tr><th>Rating Standard</th><th style="width:140px; text-align:right;">Responses</th></tr></thead>
                    <tbody><?php foreach ($rows as $r): ?><tr><td><?= (int)$r['rating_value'] ?> Star<?= $r['rating_value'] > 1 ? 's' : '' ?></td><td style="text-align:right; font-weight:600;"><?= (int)$r['total'] ?></td></tr><?php endforeach; ?></tbody>
                </table>

            <?php elseif ($q['question_type'] === 'short_answer'):
                $saStmt = $pdo->prepare("
                    SELECT ra.answer_text, m.full_name FROM response_answers ra
                    INNER JOIN responses r ON r.response_id = ra.response_id
                    INNER JOIN members m ON m.member_id = r.member_id
                    WHERE ra.question_id = ? AND r.survey_id = ? AND ra.answer_text IS NOT NULL
                ");
                $saStmt->execute([$q['question_id'], $survey_id]);
                $rows = $saStmt->fetchAll();
            ?>
                <ul style="margin:8px 0 0 0; padding-left:20px; color:#334155; font-size:0.9rem; line-height:1.6;">
                    <?php foreach ($rows as $r): ?>
                        <li><?= clean($r['answer_text']) ?> &mdash; <strong style="color:var(--text-muted); font-size:0.85rem;"><?= clean($r['full_name']) ?></strong></li>
                    <?php endforeach; ?>
                    <?php if (empty($rows)): ?>
                        <li style="list-style-type:none; color:var(--text-muted); margin-left:-20px;">No responses submitted for this question.</li>
                    <?php endif; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

</body>
</html>