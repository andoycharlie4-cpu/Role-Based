
<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$role = $_SESSION['role'];
$userId = (int) $_SESSION['user_id'];

// Dashboard statistics
if ($role === 'admin') {
    $totalUsers = (int) $pdo->query(
        'SELECT COUNT(*) FROM users'
    )->fetchColumn();

    $totalTasks = (int) $pdo->query(
        'SELECT COUNT(*) FROM tasks'
    )->fetchColumn();

    $completedTasks = (int) $pdo->query(
        "SELECT COUNT(*) FROM tasks WHERE status='Completed'"
    )->fetchColumn();

    $pendingTasks = $totalTasks - $completedTasks;

} elseif ($role === 'manager') {
    $totalUsers = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role='employee'"
    )->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM tasks
         WHERE created_by = ? OR assigned_to = ?'
    );
    $stmt->execute([$userId, $userId]);
    $totalTasks = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM tasks
         WHERE (created_by = ? OR assigned_to = ?)
         AND status = 'Completed'"
    );
    $stmt->execute([$userId, $userId]);
    $completedTasks = (int) $stmt->fetchColumn();

    $pendingTasks = $totalTasks - $completedTasks;

} else {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM tasks WHERE assigned_to = ?'
    );
    $stmt->execute([$userId]);
    $totalTasks = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM tasks
         WHERE assigned_to = ? AND status = 'Completed'"
    );
    $stmt->execute([$userId]);
    $completedTasks = (int) $stmt->fetchColumn();

    $pendingTasks = $totalTasks - $completedTasks;
    $totalUsers = 0;
}

// Recent tasks
$taskStmt = $pdo->prepare(
    "SELECT t.*, u.name AS employee_name
     FROM tasks t
     JOIN users u ON u.id = t.assigned_to
     WHERE ? IN ('admin','manager')
        OR t.assigned_to = ?
     ORDER BY t.created_at DESC
     LIMIT 6"
);

$taskStmt->execute([$role, $userId]);
$tasks = $taskStmt->fetchAll();

// Recent activity
if ($role === 'admin' || $role === 'manager') {
    $activityStmt = $pdo->query(
        'SELECT a.*, u.name
         FROM activity_logs a
         JOIN users u ON u.id = a.user_id
         ORDER BY a.created_at DESC
         LIMIT 6'
    );
} else {
    $activityStmt = $pdo->prepare(
        'SELECT a.*, u.name
         FROM activity_logs a
         JOIN users u ON u.id = a.user_id
         WHERE a.user_id = ?
         ORDER BY a.created_at DESC
         LIMIT 6'
    );
    $activityStmt->execute([$userId]);
}

$activities = $activityStmt->fetchAll();

// Recent users - Admin only
$recentUsers = [];

if ($role === 'admin') {
    $recentUsers = $pdo->query(
        'SELECT name, email, role, created_at
         FROM users
         ORDER BY created_at DESC
         LIMIT 5'
    )->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Role-Based Management System</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="app-shell">

    <aside class="sidebar">

        <a class="side-brand" href="dashboard.php">
            <span class="brand-mark small">RB</span>
            <span>Role<span class="brand-light">Base</span></span>
        </a>

        <div class="side-label">WORKSPACE</div>

        <a class="nav-link active" href="dashboard.php">
            ▦ <span>Overview</span>
        </a>

        <?php if ($role === 'admin'): ?>

            <a class="nav-link" href="admin/users.php">
                ♙ <span>User Management</span>
            </a>

            <a class="nav-link" href="admin/reports.php">
                ▤ <span>Reports</span>
            </a>

        <?php endif; ?>

        <?php if ($role === 'manager'): ?>

            <a class="nav-link" href="manager/tasks.php">
                ✓ <span>Manage Tasks</span>
            </a>

        <?php endif; ?>

        <?php if ($role === 'employee'): ?>

            <a class="nav-link" href="employee/tasks.php">
                ✓ <span>My Tasks</span>
            </a>

        <?php endif; ?>

        <div class="sidebar-bottom">

            <div class="user-mini">
                <div class="avatar">
                    <?= e(strtoupper(substr($_SESSION['name'], 0, 1))) ?>
                </div>

                <div>
                    <b><?= e($_SESSION['name']) ?></b>
                    <small><?= e(ucfirst($role)) ?></small>
                </div>
            </div>

            <a class="nav-link logout-link" href="logout.php">
                ↪ <span>Sign out</span>
            </a>

        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <span class="eyebrow">YOUR WORKSPACE</span>
                <h1>Overview</h1>
            </div>

            <div class="top-user">
                <span class="status-dot"></span>
                <?= e(ucfirst($role)) ?> Account
            </div>
        </header>

        <section class="welcome-panel">

            <div>
                <p class="eyebrow">WELCOME BACK</p>

                <h2>
                    Hello,
                    <?= e(explode(' ', $_SESSION['name'])[0]) ?>
                    <span>✦</span>
                </h2>

                <p>
                    Here is what is happening in your workspace today.
                </p>
            </div>

            <div class="welcome-shape">RB</div>

        </section>

        <section class="stats-grid">

            <?php if ($role !== 'employee'): ?>

                <div class="stat-card">
                    <div class="stat-icon purple">♙</div>
                    <span class="stat-label">
                        <?= $role === 'admin' ? 'Total Users' : 'Employees' ?>
                    </span>
                    <strong><?= $totalUsers ?></strong>
                    <small>People in your workspace</small>
                </div>

            <?php endif; ?>

            <div class="stat-card">
                <div class="stat-icon blue">▤</div>
                <span class="stat-label">Total Tasks</span>
                <strong><?= $totalTasks ?></strong>
                <small>Tasks assigned or created</small>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">✓</div>
                <span class="stat-label">Completed</span>
                <strong><?= $completedTasks ?></strong>
                <small>Successfully finished</small>
            </div>

            <div class="stat-card">
                <div class="stat-icon orange">◷</div>
                <span class="stat-label">Pending / Active</span>
                <strong><?= $pendingTasks ?></strong>
                <small>Still needs attention</small>
            </div>

        </section>

        <section class="content-grid">

            <div class="panel">

                <div class="panel-heading">
                    <div>
                        <h3>Recent Tasks</h3>
                        <p>Latest task activity in your workspace</p>
                    </div>
                </div>

                <?php if (!$tasks): ?>

                    <div class="empty-state">
                        No tasks yet.
                    </div>

                <?php else: ?>

                    <div class="table-wrap">

                        <table>
                            <thead>
                                <tr>
                                    <th>Task</th>
                                    <th>Assigned To</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($tasks as $task): ?>

                                    <tr>
                                        <td>
                                            <b><?= e($task['title']) ?></b>

                                            <small class="table-sub">
                                                <?= e($task['due_date'] ?? 'No due date') ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?= e($task['employee_name']) ?>
                                        </td>

                                        <td>
                                            <span class="status-badge <?= strtolower(str_replace(' ', '-', $task['status'])) ?>">
                                                <?= e($task['status']) ?>
                                            </span>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>
                        </table>

                    </div>

                <?php endif; ?>

            </div>

            <div class="panel activity-panel">

                <div class="panel-heading">
                    <div>
                        <h3>Recent Activity</h3>
                        <p>Latest account actions</p>
                    </div>
                </div>

                <?php if (!$activities): ?>

                    <div class="empty-state">
                        No activity recorded yet.
                    </div>

                <?php else: ?>

                    <div class="activity-list">

                        <?php foreach ($activities as $activity): ?>

                            <div class="activity-item">

                                <span class="activity-dot"></span>

                                <div>
                                    <b><?= e($activity['name']) ?></b>

                                    <p><?= e($activity['activity']) ?></p>

                                    <small>
                                        <?= e($activity['created_at']) ?>
                                    </small>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </section>

        <?php if ($role === 'admin'): ?>

            <section class="panel table-panel">

                <div class="panel-heading">
                    <div>
                        <h3>Recent Users</h3>
                        <p>Recently registered system accounts</p>
                    </div>

                    <a class="text-link" href="admin/users.php">
                        Manage users →
                    </a>
                </div>

                <?php if (!$recentUsers): ?>

                    <div class="empty-state">
                        No registered users found.
                    </div>

                <?php else: ?>

                    <div class="table-wrap">

                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Date Created</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($recentUsers as $user): ?>

                                    <tr>
                                        <td><b><?= e($user['name']) ?></b></td>
                                        <td><?= e($user['email']) ?></td>
                                        <td>
                                            <span class="role-badge">
                                                <?= e(ucfirst($user['role'])) ?>
                                            </span>
                                        </td>
                                        <td><?= e($user['created_at']) ?></td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>
                        </table>

                    </div>

                <?php endif; ?>

            </section>

        <?php endif; ?>

    </main>

</div>

<script src="assets/js/app.js"></script>

</body>
</html>
