<?php
require 'db.php';

// ----- Handle: Add new task -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $priority = in_array($_POST['priority'], ['low','medium','high']) ? $_POST['priority'] : 'medium';

    if ($title !== '') {
        $stmt = $conn->prepare("INSERT INTO tasks (title, description, priority) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $title, $description, $priority);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: index.php");
    exit;
}

// ----- Handle: Toggle complete/incomplete -----
if (isset($_GET['toggle'])) {
    $id = (int) $_GET['toggle'];
    $conn->query("UPDATE tasks SET is_completed = 1 - is_completed WHERE id = $id");
    header("Location: index.php");
    exit;
}

// ----- Handle: Delete task -----
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $conn->query("DELETE FROM tasks WHERE id = $id");
    header("Location: index.php");
    exit;
}

// ----- Handle: Edit task -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_task'])) {
    $id = (int) $_POST['id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $priority = in_array($_POST['priority'], ['low','medium','high']) ? $_POST['priority'] : 'medium';

    $stmt = $conn->prepare("UPDATE tasks SET title = ?, description = ?, priority = ? WHERE id = ?");
    $stmt->bind_param("sssi", $title, $description, $priority, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: index.php");
    exit;
}

// ----- Filter (via ?filter=all|pending|completed) -----
$filter = $_GET['filter'] ?? 'all';
$where = '';
if ($filter === 'pending') $where = 'WHERE is_completed = 0';
if ($filter === 'completed') $where = 'WHERE is_completed = 1';

$result = $conn->query("SELECT * FROM tasks $where ORDER BY created_at DESC");

// ----- Stats -----
$total = $conn->query("SELECT COUNT(*) c FROM tasks")->fetch_assoc()['c'];
$completed = $conn->query("SELECT COUNT(*) c FROM tasks WHERE is_completed = 1")->fetch_assoc()['c'];
$pending = $total - $completed;
$progress = $total > 0 ? round(($completed / $total) * 100) : 0;

// ----- Fetch single task if editing -----
$editTask = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $editResult = $conn->query("SELECT * FROM tasks WHERE id = $editId");
    $editTask = $editResult->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tasklane — Dashboard</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="app">

    <!-- ===== Sidebar ===== -->
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark">T</span>
            <span class="brand-name">Tasklane</span>
        </div>

        <nav class="nav">
            <a href="?filter=all" class="nav-item <?= $filter==='all' ? 'active' : '' ?>">
                <span class="nav-icon">▤</span> All tasks
                <span class="nav-count"><?= $total ?></span>
            </a>
            <a href="?filter=pending" class="nav-item <?= $filter==='pending' ? 'active' : '' ?>">
                <span class="nav-icon">◔</span> Pending
                <span class="nav-count"><?= $pending ?></span>
            </a>
            <a href="?filter=completed" class="nav-item <?= $filter==='completed' ? 'active' : '' ?>">
                <span class="nav-icon">✓</span> Completed
                <span class="nav-count"><?= $completed ?></span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="progress-ring">
                <svg viewBox="0 0 100 100">
                    <circle class="ring-track" cx="50" cy="50" r="42"></circle>
                    <circle class="ring-value" cx="50" cy="50" r="42"
                        style="stroke-dasharray: 264; stroke-dashoffset: <?= 264 - (264 * $progress / 100) ?>"></circle>
                </svg>
                <div class="ring-label">
                    <strong><?= $progress ?>%</strong>
                    <span>done</span>
                </div>
            </div>
            <p class="footer-caption">Daily completion</p>
        </div>
    </aside>

    <!-- ===== Main content ===== -->
    <main class="main">

        <header class="topbar">
            <div>
                <h1>Today's tasks</h1>
                <p class="subtitle"><?= $pending ?> pending · <?= $completed ?> completed</p>
            </div>
            <button class="btn-primary" onclick="document.getElementById('taskModal').classList.add('open')">
                + New task
            </button>
        </header>

        <section class="stats-row">
            <div class="stat-card">
                <span class="stat-label">Total tasks</span>
                <span class="stat-value"><?= $total ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Pending</span>
                <span class="stat-value accent-amber"><?= $pending ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Completed</span>
                <span class="stat-value accent-teal"><?= $completed ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Completion rate</span>
                <span class="stat-value"><?= $progress ?>%</span>
            </div>
        </section>

        <section class="task-table-wrap">
            <?php if ($result->num_rows === 0): ?>
                <div class="empty-state">
                    <p>No tasks here.</p>
                    <span>Add one with the "New task" button above.</span>
                </div>
            <?php else: ?>
            <table class="task-table">
                <thead>
                    <tr>
                        <th></th>
                        <th>Task</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($task = $result->fetch_assoc()): ?>
                    <tr class="<?= $task['is_completed'] ? 'row-completed' : '' ?>">
                        <td>
                            <a href="?toggle=<?= $task['id'] ?>&filter=<?= $filter ?>" class="checkbox <?= $task['is_completed'] ? 'checked' : '' ?>"></a>
                        </td>
                        <td>
                            <div class="task-title"><?= htmlspecialchars($task['title']) ?></div>
                            <?php if ($task['description']): ?>
                                <div class="task-desc"><?= htmlspecialchars($task['description']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="pill pill-<?= $task['priority'] ?>"><?= ucfirst($task['priority']) ?></span></td>
                        <td>
                            <span class="pill <?= $task['is_completed'] ? 'pill-done' : 'pill-pending' ?>">
                                <?= $task['is_completed'] ? 'Completed' : 'Pending' ?>
                            </span>
                        </td>
                        <td class="task-date"><?= date('M j, Y', strtotime($task['created_at'])) ?></td>
                        <td class="row-actions">
                            <a href="?edit=<?= $task['id'] ?>" title="Edit">✎</a>
                            <a href="?delete=<?= $task['id'] ?>" title="Delete" class="danger"
                               onclick="return confirm('Delete this task?');">✕</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </section>
    </main>
</div>

<!-- ===== Add / Edit Task Modal ===== -->
<div class="modal-overlay <?= $editTask ? 'open' : '' ?>" id="taskModal">
    <div class="modal">
        <div class="modal-head">
            <h2><?= $editTask ? 'Edit task' : 'New task' ?></h2>
            <a href="<?= $editTask ? 'index.php' : '#' ?>" class="modal-close"
               onclick="document.getElementById('taskModal').classList.remove('open')">✕</a>
        </div>
        <form method="POST" class="task-form">
            <?php if ($editTask): ?>
                <input type="hidden" name="id" value="<?= $editTask['id'] ?>">
            <?php endif; ?>

            <label>Title</label>
            <input type="text" name="title" placeholder="e.g. Finish client proposal"
                   value="<?= $editTask ? htmlspecialchars($editTask['title']) : '' ?>" required>

            <label>Description</label>
            <textarea name="description" placeholder="Add details (optional)"><?= $editTask ? htmlspecialchars($editTask['description']) : '' ?></textarea>

            <label>Priority</label>
            <div class="priority-select">
                <?php $p = $editTask['priority'] ?? 'medium'; ?>
                <label class="radio-pill"><input type="radio" name="priority" value="low" <?= $p==='low'?'checked':'' ?>> Low</label>
                <label class="radio-pill"><input type="radio" name="priority" value="medium" <?= $p==='medium'?'checked':'' ?>> Medium</label>
                <label class="radio-pill"><input type="radio" name="priority" value="high" <?= $p==='high'?'checked':'' ?>> High</label>
            </div>

            <button type="submit" name="<?= $editTask ? 'edit_task' : 'add_task' ?>" class="btn-primary full-width">
                <?= $editTask ? 'Save changes' : 'Add task' ?>
            </button>
        </form>
    </div>
</div>

</body>
</html>
