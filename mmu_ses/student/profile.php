<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_student();

$user = current_user();

// Fetch full record
$stmt = $pdo->prepare('SELECT * FROM students WHERE id = ?');
$stmt->execute([$user['id']]);
$me = $stmt->fetch();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $email     = trim($_POST['email'] ?? '');
        $programme = trim($_POST['programme'] ?? '');
        $trimester = (int)($_POST['trimester'] ?? 0);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email.';
        } else {
            $u = $pdo->prepare('UPDATE students SET email=?, programme=?, trimester=? WHERE id=?');
            $u->execute([$email, $programme, $trimester, $user['id']]);
            $_SESSION['programme'] = $programme;
            $_SESSION['trimester'] = $trimester;
            flash_set('success', 'Profile updated.');
            header('Location: ' . base_url('student/profile.php'));
            exit;
        }
    } elseif ($action === 'change_password') {
        $current  = $_POST['current_password']  ?? '';
        $new      = $_POST['new_password']      ?? '';
        $confirm  = $_POST['confirm_password']  ?? '';

        if (!password_verify($current, $me['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New password and confirmation do not match.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $u = $pdo->prepare('UPDATE students SET password=? WHERE id=?');
            $u->execute([$hash, $user['id']]);
            flash_set('success', 'Password changed successfully.');
            header('Location: ' . base_url('student/profile.php'));
            exit;
        }
    }
}

$page_title  = 'My Profile';
$active_page = 'profile';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>My Profile</h2>
        <p>View and update your personal information.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
    <div class="card">
        <div class="card-title">Profile Information</div>
        <form method="POST">
            <input type="hidden" name="action" value="update_profile">
            <div class="form-group">
                <label>Student ID</label>
                <input type="text" value="<?= e($me['student_id']) ?>" disabled>
            </div>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" value="<?= e($me['full_name']) ?>" disabled>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= e($me['email']) ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Programme</label>
                    <select name="programme">
                        <?php foreach (['AI','CS','IT','SE','DS','BIT'] as $p): ?>
                            <option value="<?= $p ?>" <?= $me['programme']===$p?'selected':'' ?>><?= $p ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Trimester</label>
                    <select name="trimester">
                        <?php for ($i=1;$i<=9;$i++): ?>
                            <option value="<?= $i ?>" <?= (int)$me['trimester']===$i?'selected':'' ?>>Trimester <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn">Update Profile</button>
        </form>
    </div>

    <div class="card">
        <div class="card-title">Change Password</div>
        <form method="POST">
            <input type="hidden" name="action" value="change_password">
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" required>
            </div>
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" required>
            </div>
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn btn-accent">Change Password</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
