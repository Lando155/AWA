<?php
/**
 * staff/question_manage.php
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

// Handle new question submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_question') {
    $question_text = trim($_POST['question_text'] ?? '');
    $question_type = $_POST['question_type'] ?? '';
    $is_required   = isset($_POST['is_required']) ? 1 : 0;
    $choice_texts  = array_filter(array_map('trim', $_POST['choice_text'] ?? []));

    $validTypes = ['multiple_choice', 'yes_no', 'rating', 'short_answer'];

    if ($question_text === '' || !in_array($question_type, $validTypes, true)) {
        $error = 'Please provide a question and choose a valid type.';
    } elseif ($question_type === 'multiple_choice' && count($choice_texts) < 2) {
        $error = 'Multiple choice questions need at least 2 choices.';
    } else {
        try {
            $orderStmt = $pdo->prepare("SELECT COALESCE(MAX(question_order), 0) + 1 AS next_order FROM survey_questions WHERE survey_id = ?");
            $orderStmt->execute([$survey_id]);
            $nextOrder = $orderStmt->fetch()['next_order'];

            $insertQ = $pdo->prepare("
                INSERT INTO survey_questions (survey_id, question_text, question_type, is_required, question_order)
                VALUES (?, ?, ?, ?, ?)
            ");
            $insertQ->execute([$survey_id, $question_text, $question_type, $is_required, $nextOrder]);
        } catch (PDOException $e) {
            $insertQ = $pdo->prepare("
                INSERT INTO survey_questions (survey_id, question_text, question_type, is_required)
                VALUES (?, ?, ?, ?)
            ");
            $insertQ->execute([$survey_id, $question_text, $question_type, $is_required]);
        }
        
        $question_id = $pdo->lastInsertId();

        if ($question_type === 'multiple_choice') {
            try {
                $insertC = $pdo->prepare("INSERT INTO survey_choices (question_id, choice_text, choice_order) VALUES (?, ?, ?)");
                $order = 1;
                foreach ($choice_texts as $choiceText) {
                    $insertC->execute([$question_id, $choiceText, $order++]);
                }
            } catch (PDOException $e) {
                $insertC = $pdo->prepare("INSERT INTO survey_choices (question_id, choice_text) VALUES (?, ?)");
                foreach ($choice_texts as $choiceText) {
                    $insertC->execute([$question_id, $choiceText]);
                }
            }
        }

        set_flash('success', 'Question added successfully.');
        redirect('question_manage.php?survey_id=' . $survey_id);
    }
}

// Handle question delete
if (isset($_GET['delete_question'])) {
    $qid = (int)$_GET['delete_question'];
    $del = $pdo->prepare("DELETE FROM survey_questions WHERE question_id = ? AND survey_id = ?");
    $del->execute([$qid, $survey_id]);
    set_flash('success', 'Question deleted.');
    redirect('question_manage.php?survey_id=' . $survey_id);
}

// Load current questions
try {
    $qStmt = $pdo->prepare("SELECT * FROM survey_questions WHERE survey_id = ? ORDER BY question_order ASC");
    $qStmt->execute([$survey_id]);
    $questions = $qStmt->fetchAll();
} catch (PDOException $e) {
    $qStmt = $pdo->prepare("SELECT * FROM survey_questions WHERE survey_id = ? ORDER BY question_id ASC");
    $qStmt->execute([$survey_id]);
    $questions = $qStmt->fetchAll();
}

// Load choices
try {
    $choiceStmt = $pdo->prepare("SELECT * FROM survey_choices WHERE question_id = ? ORDER BY choice_order ASC");
} catch (PDOException $e) {
    $choiceStmt = $pdo->prepare("SELECT * FROM survey_choices WHERE question_id = ? ORDER BY choice_id ASC");
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Questions | Survey Hub</title>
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

        .grid-layout {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 24px;
            align-items: start;
        }

        @media (max-width: 900px) {
            .grid-layout { grid-template-columns: 1fr; }
        }

        .card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid var(--border-color);
            padding: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }

        .card h2 {
            font-size: 1.15rem;
            font-weight: 700;
            margin: 0 0 20px 0;
        }

        .question-item {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 18px 20px;
            margin-bottom: 14px;
        }

        .question-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .badge-type {
            background: #f1f5f9;
            color: #475569;
            font-size: 0.725rem;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 6px;
            text-transform: uppercase;
        }

        .badge-required {
            background: #dcfce7;
            color: #15803d;
            font-size: 0.725rem;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 6px;
        }

        .question-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .choice-list {
            margin: 0 0 12px 18px;
            padding: 0;
            color: #475569;
            font-size: 0.9rem;
        }

        .choice-list li { margin-bottom: 4px; }

        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; }

        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid var(--border-color);
            border-radius: 10px;
            font-size: 0.9rem;
            box-sizing: border-box;
            background-color: #f8fafc;
            font-family: inherit;
            outline: none;
        }

        .form-control:focus {
            border-color: var(--primary-green);
            background-color: #ffffff;
        }

        .btn-green {
            background-color: var(--primary-green);
            color: #ffffff;
            padding: 11px 18px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.875rem;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.15s;
            width: 100%;
        }

        .btn-green:hover { background-color: var(--primary-green-dark); }

        .btn-secondary {
            background: #f1f5f9;
            color: #334155;
            padding: 8px 14px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.825rem;
            border: 1px solid var(--border-color);
            cursor: pointer;
        }

        .btn-danger-text {
            color: #dc2626;
            text-decoration: none;
            font-size: 0.825rem;
            font-weight: 600;
        }

        .btn-danger-text:hover { text-decoration: underline; }

        .choice-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .btn-remove-choice {
            background: transparent;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            font-size: 1.25rem;
        }

        .btn-remove-choice:hover { color: #dc2626; }

        .alert-success {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: var(--primary-green);
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .alert-error {
            background-color: #fef2f2;
            border: 1px solid #fca5a5;
            color: #b91c1c;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 0.875rem;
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
        <h1>Manage Questions</h1>
        <p>Survey: <strong><?= clean($survey['title']) ?></strong></p>
    </div>

    <?php if ($flash): ?>
        <div class="alert-success"><?= clean($flash['message']) ?></div>
    <?php endif; ?>

    <div class="grid-layout">
        <div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 16px;">
                <h2 style="font-size: 1.15rem; font-weight:700; margin:0;">Existing Questions (<?= count($questions) ?>)</h2>
                <a href="survey_list.php" style="color: var(--primary-green); text-decoration:none; font-weight:600; font-size:0.875rem;">&larr; Back to Surveys</a>
            </div>

            <?php if (empty($questions)): ?>
                <div class="card" style="text-align: center; color: var(--text-muted); padding: 40px 20px;">
                    No questions created for this survey yet.
                </div>
            <?php endif; ?>

            <?php foreach ($questions as $idx => $q): ?>
                <div class="question-item">
                    <div class="question-meta">
                        <span style="font-size: 0.8rem; font-weight: 700; color: #64748b;">Q<?= $idx + 1 ?></span>
                        <span class="badge-type"><?= clean(str_replace('_', ' ', $q['question_type'])) ?></span>
                        <?php if ($q['is_required']): ?>
                            <span class="badge-required">Required</span>
                        <?php endif; ?>
                    </div>

                    <div class="question-title"><?= clean($q['question_text']) ?></div>

                    <?php if ($q['question_type'] === 'multiple_choice'):
                        $choiceStmt->execute([$q['question_id']]);
                        $choices = $choiceStmt->fetchAll();
                    ?>
                        <ul class="choice-list">
                            <?php foreach ($choices as $c): ?>
                                <li><?= clean($c['choice_text']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div style="text-align: right; padding-top: 8px; border-top: 1px solid #f1f5f9;">
                        <a href="question_manage.php?survey_id=<?= (int)$survey_id ?>&delete_question=<?= (int)$q['question_id'] ?>"
                           class="btn-danger-text"
                           onclick="return confirm('Delete this question?');">Delete Question</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div>
            <div class="card" style="position: sticky; top: 24px;">
                <h2>+ Add New Question</h2>

                <?php if ($error): ?>
                    <div class="alert-error"><?= clean($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="question_manage.php?survey_id=<?= (int)$survey_id ?>">
                    <input type="hidden" name="action" value="add_question">

                    <div class="form-group">
                        <label for="question_text">Question Prompt *</label>
                        <textarea id="question_text" name="question_text" rows="3" class="form-control" placeholder="e.g., How satisfied are you with our services?" required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="question_type">Type</label>
                        <select id="question_type" name="question_type" class="form-control" onchange="toggleChoiceBox(this.value)">
                            <option value="multiple_choice">Multiple Choice</option>
                            <option value="yes_no">Yes / No</option>
                            <option value="rating">Rating Scale (1-5)</option>
                            <option value="short_answer">Short Answer</option>
                        </select>
                    </div>

                    <div id="choicesBox" class="form-group">
                        <label>Choices</label>
                        <div id="choiceRows">
                            <div class="choice-row">
                                <input type="text" name="choice_text[]" class="form-control" placeholder="Choice 1">
                                <button type="button" class="btn-remove-choice" onclick="removeChoiceRow(this)">&times;</button>
                            </div>
                            <div class="choice-row">
                                <input type="text" name="choice_text[]" class="form-control" placeholder="Choice 2">
                                <button type="button" class="btn-remove-choice" onclick="removeChoiceRow(this)">&times;</button>
                            </div>
                        </div>
                        <button type="button" class="btn-secondary" style="margin-top: 6px;" onclick="addChoiceRow()">+ Add Option</button>
                    </div>

                    <div class="form-group" style="margin-bottom: 24px;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:normal;">
                            <input type="checkbox" name="is_required" value="1" checked style="width:auto;"> Required Question
                        </label>
                    </div>

                    <button type="submit" class="btn-green">Add Question</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleChoiceBox(type) {
    var box = document.getElementById('choicesBox');
    if (box) {
        box.style.display = (type === 'multiple_choice') ? 'block' : 'none';
    }
}

function addChoiceRow() {
    var container = document.getElementById('choiceRows');
    if (container) {
        var count = container.querySelectorAll('.choice-row').length + 1;
        var div = document.createElement('div');
        div.className = 'choice-row';
        div.innerHTML = '<input type="text" name="choice_text[]" class="form-control" placeholder="Choice ' + count + '">' +
                        '<button type="button" class="btn-remove-choice" onclick="removeChoiceRow(this)">&times;</button>';
        container.appendChild(div);
    }
}

function removeChoiceRow(btn) {
    var container = document.getElementById('choiceRows');
    if (container.querySelectorAll('.choice-row').length > 2) {
        btn.closest('.choice-row').remove();
    }
}

document.addEventListener("DOMContentLoaded", function() {
    toggleChoiceBox(document.getElementById('question_type').value);
});
</script>

</body>
</html>