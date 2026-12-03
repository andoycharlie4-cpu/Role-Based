
<?php
require_once 'includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit;
}

$role = $_SESSION['role'];
$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

try {
    if ($action === 'create_user' && $role === 'admin') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $newRole = $_POST['role'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($password) < 8
            || !in_array($newRole, ['admin','manager','employee'], true)) {
            throw new Exception("Please enter valid account details. Password must be at least 8 characters.");
        }

        $stmt = $pdo->prepare("
            INSERT INTO users (name,email,password,role)
            VALUES (?,?,?,?)
        ");
        $stmt->execute([
            $name,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $newRole
        ]);

        logActivity($pdo, $userId, "Created account: $email");
        $message = "Account created successfully.";
        $target = "admin/users.php";
    }

    elseif ($action === 'delete_user' && $role === 'admin') {
        $targetId = (int)($_POST['user_id'] ?? 0);

        if ($targetId === $userId) {
            throw new Exception("You cannot delete your own account.");
        }

        $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
        $stmt->execute([$targetId]);

        logActivity($pdo, $userId, "Deleted user ID: $targetId");
        $message = "User deleted successfully.";
        $target = "admin/users.php";
    }

    elseif ($action === 'create_task' && in_array($role, ['admin','manager'], true)) {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $assignedTo = (int)($_POST['assigned_to'] ?? 0);
        $dueDate = $_POST['due_date'] ?? '';

        if ($title === '' || $assignedTo <= 0) {
            throw new Exception("Please enter a task title and select an employee.");
        }

        $stmt = $pdo->prepare("
            SELECT id FROM users
            WHERE id=? AND role='employee' AND status='active'
        ");
        $stmt->execute([$assignedTo]);

        if (!$stmt->fetch()) {
            throw new Exception("Selected employee is unavailable.");
        }

        $stmt = $pdo->prepare("
            INSERT INTO tasks (title,description,assigned_to,created_by,due_date)
            VALUES (?,?,?,?,?)
        ");
        $stmt->execute([
            $title,
            $description,
            $assignedTo,
            $userId,
            $dueDate ?: null
        ]);

        logActivity($pdo, $userId, "Created task: $title");
        $message = "Task assigned successfully.";
        $target = $role === 'admin' ? "dashboard.php" : "manager/tasks.php";
    }

    elseif ($action === 'update_task' && $role === 'employee') {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $status = $_POST['status'] ?? '';

        if (!in_array($status, ['Pending','In Progress','Completed'], true)) {
            throw new Exception("Invalid task status.");
        }

        $stmt = $pdo->prepare("
            UPDATE tasks SET status=?
            WHERE id=? AND assigned_to=?
        ");
        $stmt->execute([$status, $taskId, $userId]);

        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare("SELECT id FROM tasks WHERE id=? AND assigned_to=?");
            $check->execute([$taskId, $userId]);
            if (!$check->fetch()) {
                throw new Exception("Task not found or access denied.");
            }
        }

        logActivity($pdo, $userId, "Updated task ID $taskId to $status");
        $message = "Task status updated.";
        $target = "employee/tasks.php";
    }

    else {
        throw new Exception("You are not authorized to perform this action.");
    }

    header("Location: $target?success=" . urlencode($message));
    exit;

} catch (PDOException $e) {
    $message = $e->getCode() === '23000'
        ? "This email address is already registered."
        : "Database operation failed.";
    $target = 'dashboard.php';
} catch (Exception $e) {
    $message = $e->getMessage();
    $target = 'dashboard.php';
}

header("Location: $target?error=" . urlencode($message));
exit;

