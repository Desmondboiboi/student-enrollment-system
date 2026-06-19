<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// If already logged in, go straight to the dashboard
if (is_admin())   { header('Location: ' . base_url('admin/dashboard.php')); exit; }
if (is_student()) { header('Location: ' . base_url('student/dashboard.php')); exit; }

$error = '';
$login_id = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_id = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'student';

    if ($login_id === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        if ($role === 'admin') {
            $stmt = $pdo->prepare('SELECT * FROM administrators WHERE admin_id = ? OR email = ?');
            $stmt->execute([$login_id, $login_id]);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM students WHERE student_id = ? OR email = ?');
            $stmt->execute([$login_id, $login_id]);
        }
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['role']      = $role;
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['login_id']  = $role === 'admin' ? $user['admin_id'] : $user['student_id'];
            if ($role === 'student') {
                $_SESSION['programme'] = $user['programme'];
                $_SESSION['trimester'] = $user['trimester'];
            }
            flash_set('success', 'Welcome back, ' . $user['full_name'] . '!');
            $dest = $role === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php';
            header('Location: ' . base_url($dest));
            exit;
        }
        $error = 'Invalid credentials. Please check your ID and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – MMU Student Enrollment System</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="logo-mark">SES</div>
            <h1>MMU SES — Welcome Back</h1>
            <p>Multimedia University Student Enrollment System</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>
        <?= flash_render() ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Login as</label>
                <select name="role">
                    <option value="student" <?= (($_POST['role'] ?? 'student') === 'student') ? 'selected' : '' ?>>Student</option>
                    <option value="admin"   <?= (($_POST['role'] ?? '') === 'admin')   ? 'selected' : '' ?>>Administrator</option>
                </select>
            </div>

            <div class="form-group">
                <label for="login_id">Student ID / Admin ID or Email</label>
                <input type="text" id="login_id" name="login_id"
                       value="<?= e($login_id) ?>"
                       placeholder="e.g. 253UT256KY"
                       required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="Enter your password" required>
            </div>

            <div class="form-options">
                <label><input type="checkbox" name="remember"> Remember me</label>
                <a href="#" onclick="alert('Please contact admin@mmu.edu.my to reset your password.'); return false;">Forgot Password?</a>
            </div>

            <button type="submit" class="btn btn-block">Login</button>
        </form>

        <div class="auth-divider">
            Don't have a student account?
            <a href="<?= base_url('register.php') ?>"><strong>Register here</strong></a>
        </div>

        <div style="margin-top:18px;padding:14px;background:#f8fafc;border-radius:8px;font-size:12px;color:#6b7280;">
            <strong>Demo accounts (password: <code>password123</code>):</strong><br>
            Student: <code>253UT256KY</code> &nbsp;|&nbsp; Admin: <code>ADM001</code>
        </div>
    </div>
</div>
</body>
</html>
