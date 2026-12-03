
<?php
require_once 'includes/auth.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT * FROM users WHERE email = ? AND status = 'active'"
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['role'] = $user['role'];

        logActivity($pdo, $user['id'], "Logged in");

        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | RoleBased</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">

<div class="login-card">
    <div class="brand-logo">R</div>
    <h1>ROLE<span>BASED</span></h1>
    <p class="muted">Your workspace. Your role. Your access.</p>

    <?php if ($error): ?>
        <div class="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Email Address</label>
        <input type="email" name="email"
               placeholder="Enter your email" required>

        <label>Password</label>
        <div class="password-wrap">
            <input type="password" name="password"
                   id="password" placeholder="Enter your password"
                   required>
            <button type="button" class="show-pass"
                    onclick="togglePassword()">Show</button>
        </div>

        <button type="submit" class="primary-btn full">
            Sign In →
        </button>
    </form>

    <div class="login-footer">
        Secure Role-Based Management System
    </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
