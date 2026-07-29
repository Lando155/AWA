<?php
/**
 * staff/respondents.php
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

$respondents = $pdo->prepare("
    SELECT m.account_number, m.full_name, r.submitted_at
    FROM responses r
    INNER JOIN members m ON m.member_id = r.member_id
    WHERE r.survey_id = ?
    ORDER BY r.submitted_at DESC
");
$respondents->execute([$survey_id]);
$respondents = $respondents->fetchAll();

$totalMembers = $pdo->query("SELECT COUNT(*) AS c FROM members WHERE status = 'active'")->fetch()['c'];
$participationRate = $totalMembers > 0 ? round((count($respondents) / $totalMembers) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Respondents | Survey Hub</title>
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

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 28px;
        }

        @media (max-width: 768px) {
            .stat-grid { grid-template-columns: 1fr; }
        }

        .stat-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        .stat-number {
            font-size: 2.25rem;
            font-weight: 700;
            color: var(--primary-green);
            margin-bottom: 4px;
            line-height: 1;
        }

        .stat-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            padding: 24px;
            margin-bottom: 28px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .data-table th {
            background-color: #f8fafc;
            color: #475569;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 14px 18px;
            border-bottom: 1px solid var(--border-color);
        }

        .data-table td {
            padding: 16px 18px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.9rem;
            color: #334155;
            vertical-align: middle;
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
            <h1>Survey Respondents</h1>
            <p>Survey: <strong><?= clean($survey['title']) ?></strong></p>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="results.php?survey_id=<?= (int)$survey_id ?>" class="btn-secondary">View Statistics</a>
            <a href="survey_list.php" class="btn-secondary">Back to Surveys</a>
        </div>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-number"><?= count($respondents) ?></div>
            <div class="stat-label">Total Respondents</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= (int)$totalMembers ?></div>
            <div class="stat-label">Active Members</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $participationRate ?>%</div>
            <div class="stat-label">Participation Rate</div>
        </div>
    </div>

    <div class="card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Account #</th>
                    <th>Name</th>
                    <th>Submitted At</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($respondents as $r): ?>
                    <tr>
                        <td><strong><?= clean($r['account_number']) ?></strong></td>
                        <td><?= clean($r['full_name']) ?></td>
                        <td><?= date('M d, Y g:i A', strtotime($r['submitted_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($respondents)): ?>
                    <tr>
                        <td colspan="3" style="text-align: center; padding: 32px; color: var(--text-muted);">
                            No responses recorded yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>