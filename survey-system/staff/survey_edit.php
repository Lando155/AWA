<?php
/**
 * staff/survey_edit.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_staff_login();

$survey_id = (int)($_GET['survey_id'] ?? $_POST['survey_id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM surveys WHERE survey_id = ?");
$stmt->execute([$survey_id]);
$survey = $stmt->fetch();

if (!$survey) {
    set_flash('error', 'Survey not found.');
    redirect('survey_list.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $start_date  = $_POST['start_date'] ?? '';
    $end_date    = $_POST['end_date'] ?? '';

    if ($title === '' || $start_date === '' || $end_date === '') {
        $error = 'Title, start date, and end date are required.';
    } elseif (strtotime($end_date) <= strtotime($start_date)) {
        $error = 'End date must be after the start date.';
    } else {
        $update = $pdo->prepare("
            UPDATE surveys SET title = ?, description = ?, start_date = ?, end_date = ?
            WHERE survey_id = ?
        ");
        $update->execute([$title, $description, $start_date, $end_date, $survey_id]);
        set_flash('success', 'Survey updated successfully.');
        redirect('survey_list.php');
    }
    $survey = array_merge($survey, $_POST);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Survey | Survey Hub</title>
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
            max-width: 680px;
            margin: 36px auto;
            padding: 0 24px;
        }

        .page-header {
            margin-bottom: 24px;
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
            padding: 32px;
        }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; }
        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid var(--border-color);
            border-radius: 10px;
            font-size: 0.9rem;
            box-sizing: border-box;
            outline: none;
            font-family: inherit;
        }
        .form-control:focus { border-color: var(--primary-green); }

        .btn-primary {
            background: var(--primary-green);
            color: #ffffff;
            padding: 11px 20px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: background 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
        }
        .btn-primary:hover { background: var(--primary-green-dark); }

        .btn-secondary {
            background: transparent;
            color: var(--text-muted);
            border: 1px solid var(--border-color);
            padding: 11px 20px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            font-size: 0.9rem;
            transition: background 0.2s ease;
        }
        .btn-secondary:hover { background: #f1f5f9; color: var(--text-dark); }

        .alert-error {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.875rem;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            align-items: center;
            margin-top: 28px;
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
        <h1>Edit Survey</h1>
        <p>Update survey details and schedule parameters.</p>
    </div>

    <div class="card">
        <?php if ($error): ?>
            <div class="alert-error"><?= clean($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="survey_edit.php?survey_id=<?= (int)$survey_id ?>">
            <input type="hidden" name="survey_id" value="<?= (int)$survey_id ?>">

            <div class="form-group">
                <label for="title">Survey Title *</label>
                <input type="text" id="title" name="title" class="form-control" required value="<?= clean($survey['title']) ?>">
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="3"><?= clean($survey['description']) ?></textarea>
            </div>

            <div style="display: flex; gap: 16px;">
                <div class="form-group" style="flex: 1;">
                    <label for="start_date">Opening Date *</label>
                    <input type="datetime-local" id="start_date" name="start_date" class="form-control" required value="<?= date('Y-m-d\TH:i', strtotime($survey['start_date'])) ?>">
                </div>

                <div class="form-group" style="flex: 1;">
                    <label for="end_date">Closing Date *</label>
                    <input type="datetime-local" id="end_date" name="end_date" class="form-control" required value="<?= date('Y-m-d\TH:i', strtotime($survey['end_date'])) ?>">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">Save Changes</button>
                <a href="question_manage.php?survey_id=<?= (int)$survey_id ?>" class="btn-secondary">Manage Questions</a>
                <a href="survey_list.php" class="btn-secondary" style="margin-left: auto;">Cancel</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>