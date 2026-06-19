<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// ---- Handle actions ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $sid  = trim($_POST['student_id'] ?? '');
        $name = trim($_POST['full_name']  ?? '');
        $em   = trim($_POST['email']      ?? '');
        $prog = trim($_POST['programme']  ?? 'AI');
        $trim = (int)($_POST['trimester'] ?? 1);
        $pw   = $_POST['password'] ?? 'password123';

        if ($sid && $name && $em) {
            try {
                $ins = $pdo->prepare(
                    'INSERT INTO students (student_id, full_name, email, password, programme, trimester)
                     VALUES (?,?,?,?,?,?)'
                );
                $ins->execute([$sid,$name,$em,password_hash($pw,PASSWORD_DEFAULT),$prog,$trim]);
                flash_set('success', "Student '$sid' added successfully.");
            } catch (PDOException $e) {
                flash_set('error', 'Could not add student: duplicate ID or email.');
            }
        } else {
            flash_set('error', 'Missing required fields.');
        }
    } elseif ($action === 'edit') {
        $id   = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['full_name'] ?? '');
        $em   = trim($_POST['email']     ?? '');
        $prog = trim($_POST['programme'] ?? 'AI');
        $trim = (int)($_POST['trimester'] ?? 1);

        $u = $pdo->prepare('UPDATE students SET full_name=?, email=?, programme=?, trimester=? WHERE id=?');
        $u->execute([$name,$em,$prog,$trim,$id]);
        flash_set('success', 'Student record updated.');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM students WHERE id = ?')->execute([$id]);
        flash_set('warning', 'Student deleted.');
    } elseif ($action === 'reset_password') {
        $id = (int)($_POST['id'] ?? 0);
        $u = $pdo->prepare('UPDATE students SET password=? WHERE id=?');
        $u->execute([password_hash('password123', PASSWORD_DEFAULT), $id]);
        flash_set('success', 'Password reset to "password123".');
    }

    header('Location: ' . base_url('admin/students.php'));
    exit;
}

// ---- Listing ----
$q    = trim($_GET['q']    ?? '');
$prog = trim($_GET['prog'] ?? '');

$sql = "SELECT s.*,
        (SELECT COUNT(*) FROM enrollments e WHERE e.student_id=s.id AND e.status='enrolled') AS active_enrollments
        FROM students s WHERE 1=1";
$params = [];
if ($q !== '') {
    $sql .= " AND (s.student_id LIKE ? OR s.full_name LIKE ? OR s.email LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($prog !== '') {
    $sql .= " AND s.programme = ?";
    $params[] = $prog;
}
$sql .= " ORDER BY s.student_id";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// For edit modal
$edit_id = (int)($_GET['edit'] ?? 0);
$edit_row = null;
if ($edit_id) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE id = ?');
    $stmt->execute([$edit_id]);
    $edit_row = $stmt->fetch();
}

$page_title  = 'Manage Students';
$active_page = 'students';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>Manage Students</h2>
        <p>Total: <strong><?= count($students) ?></strong> students</p>
    </div>
    <button class="btn btn-accent" onclick="document.getElementById('add-form').style.display='block';this.style.display='none';">+ Add Student</button>
</div>

<!-- Add form (hidden by default) -->
<div id="add-form" class="card" style="display:none;">
    <div class="card-title">Add New Student</div>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div class="form-group">
                <label>Student ID *</label>
                <input type="text" name="student_id" required placeholder="e.g. 253UT256AB">
            </div>
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" required>
            </div>
        </div>
        <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Programme</label>
                <select name="programme">
                    <?php foreach (['AI','CS','IT','SE','DS','BIT'] as $p): ?>
                        <option value="<?= $p ?>"><?= $p ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Trimester</label>
                <select name="trimester">
                    <?php for ($i=1;$i<=9;$i++): ?><option value="<?= $i ?>">Trimester <?= $i ?></option><?php endfor; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Initial Password (default: password123)</label>
            <input type="text" name="password" value="password123">
        </div>
        <button type="submit" class="btn">Create Student</button>
        <button type="button" class="btn btn-outline"
                onclick="document.getElementById('add-form').style.display='none';document.querySelector('.btn-accent').style.display='inline-flex';">Cancel</button>
    </form>
</div>

<!-- Edit form (shown when ?edit= is set) -->
<?php if ($edit_row): ?>
    <div class="card" style="border-top:4px solid var(--accent);">
        <div class="card-title">Edit Student: <?= e($edit_row['student_id']) ?></div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= (int)$edit_row['id'] ?>">
            <div class="form-row">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" value="<?= e($edit_row['full_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" value="<?= e($edit_row['email']) ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Programme</label>
                    <select name="programme">
                        <?php foreach (['AI','CS','IT','SE','DS','BIT'] as $p): ?>
                            <option value="<?= $p ?>" <?= $edit_row['programme']===$p?'selected':'' ?>><?= $p ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Trimester</label>
                    <select name="trimester">
                        <?php for ($i=1;$i<=9;$i++): ?>
                            <option value="<?= $i ?>" <?= (int)$edit_row['trimester']===$i?'selected':'' ?>>Trimester <?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn">Save Changes</button>
            <a href="<?= base_url('admin/students.php') ?>" class="btn btn-outline">Cancel</a>
        </form>
    </div>
<?php endif; ?>

<!-- Search/filter -->
<form method="GET" class="filter-bar">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="🔍 Search ID, name, or email...">
    <select name="prog">
        <option value="">All programmes</option>
        <?php foreach (['AI','CS','IT','SE','DS','BIT'] as $p): ?>
            <option value="<?= $p ?>" <?= $prog===$p?'selected':'' ?>><?= $p ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Apply</button>
    <a class="btn btn-outline" href="<?= base_url('admin/students.php') ?>">Reset</a>
</form>

<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Programme</th>
                <th>Trim</th>
                <th>Enrollments</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($students)): ?>
            <tr><td colspan="7"><div class="empty-state"><div class="icon">👥</div><p>No students found.</p></div></td></tr>
        <?php else: foreach ($students as $s): ?>
            <tr>
                <td><strong><?= e($s['student_id']) ?></strong></td>
                <td><?= e($s['full_name']) ?></td>
                <td style="font-size:13px;"><?= e($s['email']) ?></td>
                <td><span class="badge badge-info"><?= e($s['programme']) ?></span></td>
                <td>T<?= (int)$s['trimester'] ?></td>
                <td><span class="badge badge-muted"><?= (int)$s['active_enrollments'] ?></span></td>
                <td>
                    <div class="action-buttons">
                        <a class="btn btn-outline btn-sm" href="?edit=<?= (int)$s['id'] ?>">Edit</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Reset password for <?= e($s['student_id']) ?> to password123?');">
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <button class="btn btn-sm" type="submit" style="background:#6b7280;">Reset PW</button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('DELETE student <?= e($s['student_id']) ?>? This will remove all their enrollment records.');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
