<?php
/**
 * staff/dashboard.php
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_staff_login();

// Fetch Dashboard Metrics
$total_members = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$total_surveys = $pdo->query("SELECT COUNT(*) FROM surveys")->fetchColumn();
$active_surveys = $pdo->query("SELECT COUNT(*) FROM surveys WHERE status = 'active' AND start_date <= NOW() AND end_date >= NOW()")->fetchColumn();
$total_responses = $pdo->query("SELECT COUNT(*) FROM responses")->fetchColumn();

// Fetch Recent Surveys
$stmt = $pdo->prepare("SELECT * FROM surveys ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$recent_surveys = $stmt->fetchAll();

// Handle Add New Survey Form Submission
$modal_error = '';
$modal_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_survey') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $start_date  = $_POST['start_date'] ?? '';
    $end_date    = $_POST['end_date'] ?? '';
    $status      = $_POST['status'] ?? 'active';

    if (!empty($title) && !empty($start_date) && !empty($end_date)) {
        $stmt = $pdo->prepare("INSERT INTO surveys (title, description, start_date, end_date, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        if ($stmt->execute([$title, $description, $start_date, $end_date, $status])) {
            set_flash('success', 'Survey created successfully!');
            redirect('dashboard.php');
        } else {
            $modal_error = "Failed to create survey. Please try again.";
        }
    } else {
        $modal_error = "Title, Start Date, and End Date are required.";
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard | Survey Hub</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">

    <style>
        :root {
            --primary-green: #0f766e;
            --primary-green-dark: #0d9488;
            --emerald-accent: #10b981;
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

        /* Top Navigation Bar */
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

        /* Dashboard Container */
        .container {
            max-width: 1140px;
            margin: 36px auto;
            padding: 0 24px;
        }

        .page-header {
            margin-bottom: 28px;
        }

        .page-header h1 {
            font-size: 1.875rem;
            font-weight: 700;
            color: var(--text-dark);
            margin: 0 0 6px 0;
        }

        .page-header p {
            color: var(--text-muted);
            margin: 0;
            font-size: 0.95rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid var(--border-color);
            padding: 22px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.04);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .stat-icon.blue   { background: #eff6ff; color: #3b82f6; }
        .stat-icon.green  { background: #ecfdf5; color: #10b981; }
        .stat-icon.amber  { background: #fffbe0; color: #f59e0b; }
        .stat-icon.purple { background: #f5f3ff; color: #8b5cf6; }

        .stat-content h3 {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text-dark);
            margin: 0 0 2px 0;
            line-height: 1;
        }

        .stat-content p {
            margin: 0;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--text-muted);
        }

        /* Dashboard Section Card */
        .card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
            padding: 28px;
            margin-bottom: 32px;
        }

        .card-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--text-dark);
            margin: 0 0 20px 0;
        }

        /* Quick Actions Grid */
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }

        .action-button {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            padding: 18px 20px;
            background: #ffffff;
            border: 1.5px solid var(--border-color);
            border-radius: 14px;
            text-decoration: none;
            color: var(--text-dark);
            transition: all 0.2s ease;
            cursor: pointer;
            width: 100%;
            box-sizing: border-box;
            text-align: left;
        }

        .action-button.primary-btn {
            background: #047857;
            border-color: #047857;
            color: #ffffff;
        }

        .action-button.primary-btn:hover {
            background: #065f46;
            border-color: #065f46;
            box-shadow: 0 10px 15px -3px rgba(4, 120, 87, 0.25);
        }

        .action-button:not(.primary-btn):hover {
            border-color: #94a3b8;
            background: #f8fafc;
            transform: translateY(-2px);
        }

        .action-button .btn-title {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 4px;
        }

        .action-button .btn-desc {
            font-size: 0.78rem;
            opacity: 0.85;
            line-height: 1.3;
        }

        /* Data Table */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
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

        .data-table tr:last-child td {
            border-bottom: none;
        }

        .data-table tr:hover td {
            background-color: #fafafa;
        }

        /* Status Pills */
        .status-pill {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-pill.active {
            background-color: #dcfce7;
            color: #15803d;
        }

        .status-pill.inactive {
            background-color: #f1f5f9;
            color: #64748b;
        }

        .btn-sm-results {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background-color: #047857;
            color: #ffffff;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 0.825rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.2s ease;
        }

        .btn-sm-results:hover {
            background-color: #065f46;
        }

        /* Flash Alerts */
        .alert-success {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 0.9rem;
        }

        /* Modal Styles */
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

        .modal.active {
            display: flex;
        }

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

        .modal-header h2 {
            font-size: 1.35rem;
            font-weight: 700;
            margin: 0;
        }

        .close-modal {
            background: transparent;
            border: none;
            font-size: 1.5rem;
            color: var(--text-muted);
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid var(--border-color);
            border-radius: 10px;
            font-size: 0.9rem;
            box-sizing: border-box;
            outline: none;
        }

        .form-control:focus {
            border-color: #047857;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            justify-content: flex-end;
            margin-top: 24px;
        }

        @media (max-width: 900px) {
            .stats-grid, .actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .stats-grid, .actions-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<header class="navbar">
    <a href="dashboard.php" class="navbar-brand">
        Survey Hub <span>Staff</span>
    </a>
    <nav>
        <ul class="navbar-nav">
            <li><a href="dashboard.php" class="active">Dashboard</a></li>
            <li><a href="survey_list.php">Survey Management</a></li>
            <li><a href="members.php">Member Management</a></li>
            <li><a href="logout.php" id="logoutLink" onclick="return openLogoutModal();">Logout</a></li>
        </ul>
    </nav>
</header>

<div class="container">
    <div class="page-header">
        <h1>Staff Dashboard</h1>
        <p>Welcome back! Here's an overview of your survey system activity.</p>
    </div>

    <?php if ($flash): ?>
        <div class="alert-success"><?= clean($flash['message']) ?></div>
    <?php endif; ?>

    <!-- Stat Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
            </div>
            <div class="stat-content">
                <h3><?= number_format($total_members) ?></h3>
                <p>Total Members</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
            </div>
            <div class="stat-content">
                <h3><?= number_format($total_surveys) ?></h3>
                <p>Total Surveys</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon amber">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </div>
            <div class="stat-content">
                <h3><?= number_format($active_surveys) ?></h3>
                <p>Active Surveys</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon purple">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 30h3M12 14h.01M16 14h.01M8 14h.01M3 21h18M5 21V7a2 2 0 012-2h10a2 2 0 012 2v14"></path>
                </svg>
            </div>
            <div class="stat-content">
                <h3><?= number_format($total_responses) ?></h3>
                <p>Total Responses</p>
            </div>
        </div>
    </div>

    <!-- Quick Actions Card -->
    <div class="card">
        <h2 class="card-title">Quick Actions</h2>
        <div class="actions-grid">
            <button type="button" class="action-button primary-btn" onclick="openModal()">
                <span class="btn-title">+ Add New Survey</span>
                <span class="btn-desc">Create & publish a survey</span>
            </button>

            <a href="survey_list.php" class="action-button">
                <span class="btn-title">Manage Surveys</span>
                <span class="btn-desc">Edit or close existing surveys</span>
            </a>

            <a href="members.php" class="action-button">
                <span class="btn-title">Manage Members</span>
                <span class="btn-desc">View or add members</span>
            </a>

            <a href="change_password.php" class="action-button">
                <span class="btn-title">Change Password</span>
                <span class="btn-desc">Update your staff credentials</span>
            </a>
        </div>
    </div>

    <!-- Recent Surveys Card -->
    <div class="card">
        <h2 class="card-title">Recent Surveys</h2>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_surveys)): ?>
                        <?php foreach ($recent_surveys as $survey): ?>
                            <tr>
                                <td><strong><?= clean($survey['title']) ?></strong></td>
                                <td>
                                    <span class="status-pill <?= clean($survey['status']) ?>">
                                        <?= ucfirst(clean($survey['status'])) ?>
                                    </span>
                                </td>
                                <td><?= date('M d, Y H:i', strtotime($survey['start_date'])) ?></td>
                                <td><?= date('M d, Y H:i', strtotime($survey['end_date'])) ?></td>
                                <td>
                                    <a href="results.php?survey_id=<?= $survey['survey_id'] ?>" class="btn-sm-results">
                                        <span>View Results</span>
                                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 32px;">
                                No surveys found. Click <strong>+ Add New Survey</strong> to create one.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Survey Modal -->
<div id="surveyModal" class="modal <?= !empty($modal_error) ? 'active' : '' ?>">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Add New Survey</h2>
            <button type="button" class="close-modal" onclick="closeModal()">&times;</button>
        </div>

        <?php if (!empty($modal_error)): ?>
            <div style="background:#fef2f2; border:1px solid #fecaca; color:#dc2626; padding:12px; border-radius:10px; font-size:0.85rem; margin-bottom:16px;">
                <?= clean($modal_error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="dashboard.php">
            <input type="hidden" name="action" value="add_survey">

            <div class="form-group">
                <label for="title">Survey Title</label>
                <input type="text" id="title" name="title" class="form-control" placeholder="e.g. Annual Feedback Survey 2026" required>
            </div>

            <div class="form-group">
                <label for="description">Description (Optional)</label>
                <textarea id="description" name="description" class="form-control" rows="3" placeholder="Briefly describe the purpose of this survey..."></textarea>
            </div>

            <div class="form-group">
                <label for="start_date">Start Date & Time</label>
                <input type="datetime-local" id="start_date" name="start_date" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="end_date">End Date & Time</label>
                <input type="datetime-local" id="end_date" name="end_date" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="status">Initial Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <div class="form-actions">
                <button type="button" class="action-button" style="width:auto;" onclick="closeModal()">Cancel</button>
                <button type="submit" class="action-button primary-btn" style="width:auto;">Create Survey</button>
            </div>
        </form>
    </div>
</div>

<!-- Logout Confirmation Modal -->
<div id="logoutModal" class="modal">
    <div class="modal-content" style="max-width:360px; text-align:center;">
        <div class="modal-header" style="justify-content:center;">
            <h2 style="margin:0;">Log Out</h2>
        </div>
        <p>Are you sure you want to log out?</p>
        <div style="margin-top:20px; display:flex; gap:8px; justify-content:center;">
            <button type="button" class="action-button" style="width:auto; background:transparent; color:var(--text-muted); border:1px solid var(--border-color);" onclick="closeLogoutModal()">Cancel</button>
            <a href="logout.php" class="action-button" style="width:auto; background:#dc2626; color:#fff; border:none; text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Log Out</a>
        </div>
    </div>
</div>

<script>
    function openModal() {
        document.getElementById('surveyModal').classList.add('active');
    }

    function closeModal() {
        document.getElementById('surveyModal').classList.remove('active');
    }

    function openLogoutModal() {
        document.getElementById('logoutModal').classList.add('active');
        return false;
    }

    function closeLogoutModal() {
        document.getElementById('logoutModal').classList.remove('active');
    }

    window.onclick = function(event) {
        const modal = document.getElementById('surveyModal');
        if (event.target === modal) {
            closeModal();
        }
        const logoutModal = document.getElementById('logoutModal');
        if (event.target === logoutModal) {
            closeLogoutModal();
        }
    }
</script>

</body>
</html>