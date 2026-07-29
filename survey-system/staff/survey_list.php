<?php
/**
 * staff/survey_list.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_staff_login();

$create_error = '';

// Handle Create Survey form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_survey') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $start_date  = $_POST['start_date'] ?? '';
    $end_date    = $_POST['end_date'] ?? '';
    $created_by  = $_SESSION['staff_id'] ?? null;

    if (empty($title) || empty($start_date) || empty($end_date)) {
        $create_error = 'Please fill in all required fields.';
    } elseif ($start_date > $end_date) {
        $create_error = 'End date must be on or after the start date.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO surveys (title, description, start_date, end_date, status, created_by, created_at)
            VALUES (?, ?, ?, ?, 'active', ?, NOW())
        ");
        $stmt->execute([$title, $description, $start_date, $end_date, $created_by]);
        $new_survey_id = $pdo->lastInsertId();

        set_flash('success', 'Survey created successfully. You can now add questions.');
        redirect("question_manage.php?survey_id={$new_survey_id}");
    }
}

// Handle deactivate/activate toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['survey_id'])) {
    $id       = (int)$_POST['survey_id'];
    $feedback = trim($_POST['deactivate_reason'] ?? '');

    $stmt = $pdo->prepare("SELECT status FROM surveys WHERE survey_id = ?");
    $stmt->execute([$id]);
    $current = $stmt->fetch();

    if ($current) {
        $newStatus = $current['status'] === 'active' ? 'inactive' : 'active';
        $update = $pdo->prepare("UPDATE surveys SET status = ? WHERE survey_id = ?");
        $update->execute([$newStatus, $id]);
        set_flash('success', 'Survey status updated successfully.');
    }
    redirect('survey_list.php');
}

// Handle quick activation via GET
if (isset($_GET['toggle_active'])) {
    $id = (int)$_GET['toggle_active'];
    $update = $pdo->prepare("UPDATE surveys SET status = 'active' WHERE survey_id = ?");
    $update->execute([$id]);
    set_flash('success', 'Survey activated.');
    redirect('survey_list.php');
}

$surveys = $pdo->query("
    SELECT s.*, st.full_name AS creator,
        (SELECT COUNT(*) FROM responses r WHERE r.survey_id = s.survey_id) AS response_count,
        (SELECT COUNT(*) FROM survey_questions q WHERE q.survey_id = s.survey_id) AS question_count
    FROM surveys s
    LEFT JOIN staff st ON st.staff_id = s.created_by
    ORDER BY s.created_at DESC
")->fetchAll();

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Survey Management | Survey Hub</title>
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

        .btn-primary {
            background: var(--primary-green);
            color: #ffffff;
            padding: 10px 18px;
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

        .card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            padding: 24px;
        }

        .table-responsive { width: 100%; overflow-x: auto; }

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

        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-pill.active { background-color: #dcfce7; color: #15803d; }
        .status-pill.inactive { background-color: #f1f5f9; color: #64748b; }

        /* Action Buttons Styling */
        .action-buttons {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 5px 11px;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            border-radius: 6px;
            border: 1px solid transparent;
            transition: all 0.15s ease-in-out;
            cursor: pointer;
            line-height: 1.2;
        }

        .btn-edit {
            background-color: #f1f5f9;
            color: #334155;
            border-color: #cbd5e1;
        }
        .btn-edit:hover {
            background-color: #e2e8f0;
            color: #0f172a;
            text-decoration: none;
        }

        .btn-questions {
            background-color: #e6f4ea;
            color: var(--primary-green);
            border-color: #b7e4c7;
        }
        .btn-questions:hover {
            background-color: var(--primary-green);
            color: #ffffff;
            text-decoration: none;
        }

        .btn-results {
            background-color: #e0f2fe;
            color: #0369a1;
            border-color: #bae6fd;
        }
        .btn-results:hover {
            background-color: #0284c7;
            color: #ffffff;
            text-decoration: none;
        }

        .btn-danger {
            background-color: #fef2f2;
            color: #dc2626;
            border-color: #fecaca;
        }
        .btn-danger:hover {
            background-color: #dc2626;
            color: #ffffff;
            text-decoration: none;
        }

        .btn-activate {
            background-color: #dcfce7;
            color: #15803d;
            border-color: #86efac;
        }
        .btn-activate:hover {
            background-color: #15803d;
            color: #ffffff;
            text-decoration: none;
        }

        .alert-success {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: var(--primary-green);
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 24px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active { display: flex; }

        .modal-content {
            background: #ffffff;
            width: 100%;
            max-width: 520px;
            border-radius: 20px;
            padding: 32px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            box-sizing: border-box;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h2 { font-size: 1.35rem; font-weight: 700; margin: 0; }

        .close-modal {
            background: transparent;
            border: none;
            font-size: 1.5rem;
            color: var(--text-muted);
            cursor: pointer;
        }

        .form-group { margin-bottom: 18px; }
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
        .form-actions { display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px; }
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
            <li><a href="#" onclick="openLogoutModal(); return false;">Logout</a></li>
        </ul>
    </nav>
</header>

<div class="container">
    <div class="page-header">
        <div>
            <h1>Survey Management</h1>
            <p>Create, edit, and organize all system surveys.</p>
        </div>
        <button type="button" class="btn-primary" onclick="openCreateModal()">+ Create New Survey</button>
    </div>

    <?php if ($flash): ?>
        <div class="alert-success"><?= clean($flash['message']) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Questions</th>
                        <th>Responses</th>
                        <th>Period</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($surveys as $s): ?>
                        <tr>
                            <td><strong><?= clean($s['title']) ?></strong></td>
                            <td><?= (int)$s['question_count'] ?></td>
                            <td><?= (int)$s['response_count'] ?></td>
                            <td><?= date('M d', strtotime($s['start_date'])) ?> - <?= date('M d, Y', strtotime($s['end_date'])) ?></td>
                            <td>
                                <span class="status-pill <?= clean($s['status']) ?>">
                                    <?= ucfirst(clean($s['status'])) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="survey_edit.php?survey_id=<?= (int)$s['survey_id'] ?>" class="btn-action btn-edit">Edit</a>
                                    <a href="question_manage.php?survey_id=<?= (int)$s['survey_id'] ?>" class="btn-action btn-questions">Questions</a>
                                    <a href="results.php?survey_id=<?= (int)$s['survey_id'] ?>" class="btn-action btn-results">Results</a>
                                    
                                    <?php if ($s['status'] === 'active'): ?>
                                        <a href="#" class="btn-action btn-danger" onclick="openDeactivateModal(<?= (int)$s['survey_id'] ?>, '<?= clean(addslashes($s['title'])) ?>'); return false;">Deactivate</a>
                                    <?php else: ?>
                                        <a href="survey_list.php?toggle_active=<?= (int)$s['survey_id'] ?>" class="btn-action btn-activate" onclick="return confirm('Activate this survey?');">Activate</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($surveys)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 32px; color: var(--text-muted);">
                                No surveys found. Click <strong>+ Create New Survey</strong> to start.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Survey Modal -->
<div id="createSurveyModal" class="modal <?= !empty($create_error) ? 'active' : '' ?>">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Create New Survey</h2>
            <button type="button" class="close-modal" onclick="closeCreateModal()">&times;</button>
        </div>

        <?php if ($create_error): ?>
            <div style="background:#fef2f2; border:1px solid #fecaca; color:#dc2626; padding:12px; border-radius:10px; font-size:0.85rem; margin-bottom:16px;">
                <?= clean($create_error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="survey_list.php">
            <input type="hidden" name="action" value="create_survey">

            <div class="form-group">
                <label for="title">Survey Title *</label>
                <input type="text" id="title" name="title" class="form-control" required value="<?= clean($_POST['title'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" class="form-control" rows="3"><?= clean($_POST['description'] ?? '') ?></textarea>
            </div>

            <div style="display: flex; gap: 12px;">
                <div class="form-group" style="flex: 1;">
                    <label for="start_date">Start Date *</label>
                    <input type="datetime-local" id="start_date" name="start_date" class="form-control" required value="<?= clean($_POST['start_date'] ?? '') ?>">
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="end_date">End Date *</label>
                    <input type="datetime-local" id="end_date" name="end_date" class="form-control" required value="<?= clean($_POST['end_date'] ?? '') ?>">
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn-primary" style="background: transparent; color: var(--text-muted); border: 1px solid var(--border-color);" onclick="closeCreateModal()">Cancel</button>
                <button type="submit" class="btn-primary">Create & Add Questions</button>
            </div>
        </form>
    </div>
</div>

<!-- Deactivate Survey Modal -->
<div id="deactivateModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Deactivate Survey</h2>
            <button type="button" class="close-modal" onclick="closeDeactivateModal()">&times;</button>
        </div>

        <p style="margin-top:0; color: var(--text-muted);">Are you sure you want to deactivate <strong id="modalSurveyTitle"></strong>?</p>
        
        <form method="POST" action="survey_list.php">
            <input type="hidden" name="survey_id" id="modalSurveyId" value="">
            
            <div class="form-group">
                <label for="deactivate_reason">Reason for Deactivation *</label>
                <textarea name="deactivate_reason" id="deactivate_reason" class="form-control" rows="3" required placeholder="State why this survey is being deactivated..."></textarea>
            </div>

            <div class="form-actions">
                <button type="button" class="btn-primary" style="background: transparent; color: var(--text-muted); border: 1px solid var(--border-color);" onclick="closeDeactivateModal()">Cancel</button>
                <button type="submit" class="btn-primary" style="background-color: #dc2626;">Confirm Deactivation</button>
            </div>
        </form>
    </div>
</div>

<!-- Logout Confirmation Modal -->
<div id="logoutModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Confirm Logout</h2>
            <button type="button" class="close-modal" onclick="closeLogoutModal()">&times;</button>
        </div>
        <p style="color:var(--text-muted); font-size:0.9rem; margin-top: -10px; margin-bottom: 20px;">
            Are you sure you want to log out of your session?
        </p>
        <div class="form-actions">
            <button type="button" class="btn-primary" style="background:transparent; color:var(--text-muted); border:1px solid var(--border-color);" onclick="closeLogoutModal()">Cancel</button>
            <a href="logout.php" class="btn-primary" style="background:#dc2626; text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Log Out</a>
        </div>
    </div>
</div>

<script>
function openCreateModal() { document.getElementById('createSurveyModal').classList.add('active'); }
function closeCreateModal() { document.getElementById('createSurveyModal').classList.remove('active'); }

function openDeactivateModal(id, title) {
    document.getElementById('modalSurveyId').value = id;
    document.getElementById('modalSurveyTitle').textContent = title;
    document.getElementById('deactivate_reason').value = '';
    document.getElementById('deactivateModal').classList.add('active');
}
function closeDeactivateModal() { document.getElementById('deactivateModal').classList.remove('active'); }

function openLogoutModal() { document.getElementById('logoutModal').classList.add('active'); }
function closeLogoutModal() { document.getElementById('logoutModal').classList.remove('active'); }

// Click-outside listener for all modals
window.addEventListener('click', function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('active');
    }
});
</script>

</body>
</html>