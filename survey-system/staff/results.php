<?php
/**
 * staff/results.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_staff_login();

$survey_id = (int)($_GET['survey_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM surveys WHERE survey_id = ?");
$stmt->execute([$survey_id]);
$survey = $stmt->fetch();

if (!$survey) {
    set_flash('error', 'Survey not found.');
    redirect('survey_list.php');
}

recompute_survey_results($pdo, $survey_id);

$qStmt = $pdo->prepare("SELECT * FROM survey_questions WHERE survey_id = ? ORDER BY question_order ASC");
$qStmt->execute([$survey_id]);
$questions = $qStmt->fetchAll();

$mcResultsStmt = $pdo->prepare("
    SELECT sc.choice_text, COALESCE(sr.response_count, 0) AS total
    FROM survey_choices sc
    LEFT JOIN survey_results sr ON sr.choice_id = sc.choice_id
    WHERE sc.question_id = ?
    ORDER BY sc.choice_order ASC
");

$yesNoStmt = $pdo->prepare("
    SELECT answer_text, COUNT(*) AS total
    FROM response_answers ra
    INNER JOIN responses r ON r.response_id = ra.response_id
    WHERE ra.question_id = ? AND r.survey_id = ? AND ra.answer_text IS NOT NULL
    GROUP BY answer_text
");

$ratingStmt = $pdo->prepare("
    SELECT rating_value, COUNT(*) AS total
    FROM response_answers ra
    INNER JOIN responses r ON r.response_id = ra.response_id
    WHERE ra.question_id = ? AND r.survey_id = ? AND ra.rating_value IS NOT NULL
    GROUP BY rating_value ORDER BY rating_value
");

$shortAnswerStmt = $pdo->prepare("
    SELECT ra.answer_text, m.full_name
    FROM response_answers ra
    INNER JOIN responses r ON r.response_id = ra.response_id
    INNER JOIN members m ON m.member_id = r.member_id
    WHERE ra.question_id = ? AND r.survey_id = ? AND ra.answer_text IS NOT NULL
    ORDER BY r.submitted_at DESC
");

$chartsData = [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Survey Results | Survey Hub</title>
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
            max-width: 1140px;
            margin: 36px auto;
            padding: 0 24px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }

        .page-header h1 {
            font-size: 1.875rem;
            font-weight: 700;
            margin: 0 0 6px 0;
        }

        .page-header p {
            color: var(--text-muted);
            margin: 0;
            font-size: 0.95rem;
        }

        .card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            padding: 28px;
            margin-bottom: 24px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            margin-bottom: 20px;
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

        .btn-secondary {
            background: #ffffff;
            color: #334155;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid var(--border-color);
            display: inline-flex;
            align-items: center;
            font-size: 0.875rem;
            transition: background 0.15s ease;
        }

        .btn-secondary:hover { background: #f1f5f9; }

        .chart-container {
            max-width: 600px;
            margin: 16px auto 0 auto;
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
    <div class="page-header">
        <div>
            <h1>Survey Analytics & Results</h1>
            <p>Survey: <strong><?= clean($survey['title']) ?></strong></p>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="respondents.php?survey_id=<?= (int)$survey_id ?>" class="btn-secondary">View Respondents</a>
            <a href="reports.php?survey_id=<?= (int)$survey_id ?>" class="btn-secondary">Printable Report</a>
        </div>
    </div>

    <?php foreach ($questions as $idx => $q): ?>
        <div class="card">
            <h3 style="margin-top:0; font-size:1.15rem;">Q<?= $idx + 1 ?>: <?= clean($q['question_text']) ?></h3>

            <?php if ($q['question_type'] === 'multiple_choice'):
                $mcResultsStmt->execute([$q['question_id']]);
                $rows = $mcResultsStmt->fetchAll();
                $chartId = 'chart_q' . $q['question_id'];
                $chartsData[] = [
                    'id' => $chartId,
                    'type' => 'bar',
                    'labels' => array_column($rows, 'choice_text'),
                    'data' => array_map('intval', array_column($rows, 'total')),
                ];
            ?>
                <table class="data-table">
                    <thead><tr><th>Choice</th><th style="width:120px; text-align:right;">Responses</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr><td><?= clean($r['choice_text']) ?></td><td style="text-align:right; font-weight:600;"><?= (int)$r['total'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="chart-container"><canvas id="<?= $chartId ?>" height="140"></canvas></div>

            <?php elseif ($q['question_type'] === 'yes_no'):
                $yesNoStmt->execute([$q['question_id'], $survey_id]);
                $rows = $yesNoStmt->fetchAll();
                $labels = array_column($rows, 'answer_text');
                $data = array_map('intval', array_column($rows, 'total'));
                $chartId = 'chart_q' . $q['question_id'];
                $chartsData[] = ['id' => $chartId, 'type' => 'pie', 'labels' => $labels, 'data' => $data];
            ?>
                <table class="data-table">
                    <thead><tr><th>Answer</th><th style="width:120px; text-align:right;">Responses</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr><td><?= clean($r['answer_text']) ?></td><td style="text-align:right; font-weight:600;"><?= (int)$r['total'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="chart-container" style="max-width:320px;"><canvas id="<?= $chartId ?>" height="200"></canvas></div>

            <?php elseif ($q['question_type'] === 'rating'):
                $ratingStmt->execute([$q['question_id'], $survey_id]);
                $rows = $ratingStmt->fetchAll();
                $totalResponses = array_sum(array_column($rows, 'total'));
                $weightedSum = 0;
                foreach ($rows as $r) { $weightedSum += $r['rating_value'] * $r['total']; }
                $average = $totalResponses > 0 ? round($weightedSum / $totalResponses, 2) : 0;

                $labels = []; $data = [];
                for ($i = 1; $i <= 5; $i++) {
                    $labels[] = (string)$i . ' Star' . ($i > 1 ? 's' : '');
                    $found = array_filter($rows, fn($r) => (int)$r['rating_value'] === $i);
                    $data[] = $found ? (int)array_values($found)[0]['total'] : 0;
                }
                $chartId = 'chart_q' . $q['question_id'];
                $chartsData[] = ['id' => $chartId, 'type' => 'bar', 'labels' => $labels, 'data' => $data];
            ?>
                <p style="margin:0 0 16px 0; color:var(--text-muted); font-size:0.9rem;">
                    Average Rating: <strong style="color:var(--text-dark); font-size:1.05rem;"><?= $average ?> / 5</strong> (<?= (int)$totalResponses ?> total responses)
                </p>
                <div class="chart-container"><canvas id="<?= $chartId ?>" height="140"></canvas></div>

            <?php elseif ($q['question_type'] === 'short_answer'):
                $shortAnswerStmt->execute([$q['question_id'], $survey_id]);
                $rows = $shortAnswerStmt->fetchAll();
            ?>
                <?php if (empty($rows)): ?>
                    <p style="color:var(--text-muted); margin:0;">No responses submitted yet.</p>
                <?php else: ?>
                    <ul style="margin:0; padding-left:20px; color:#334155; font-size:0.9rem; line-height:1.6;">
                        <?php foreach ($rows as $r): ?>
                            <li><em>"<?= clean($r['answer_text']) ?>"</em> &mdash; <strong style="color:var(--text-muted); font-size:0.85rem;"><?= clean($r['full_name']) ?></strong></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <?php if (empty($questions)): ?>
        <div class="card" style="text-align:center; color:var(--text-muted); padding:40px;">This survey has no questions yet.</div>
    <?php endif; ?>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const chartsData = <?= json_encode($chartsData) ?>;
const palette = ['#047857', '#0d9488', '#0284c7', '#d97706', '#dc2626', '#4f46e5'];

chartsData.forEach(function (cfg) {
    const ctx = document.getElementById(cfg.id);
    if (!ctx) return;
    new Chart(ctx, {
        type: cfg.type,
        data: {
            labels: cfg.labels,
            datasets: [{
                label: 'Responses',
                data: cfg.data,
                backgroundColor: palette
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: cfg.type === 'pie' } },
            scales: cfg.type === 'bar' ? { y: { beginAtZero: true, ticks: { stepSize: 1 } } } : {}
        }
    });
});
</script>

</body>
</html>