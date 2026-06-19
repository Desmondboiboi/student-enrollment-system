<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $code  = trim($_POST['course_code']   ?? '');
        $name  = trim($_POST['course_name']   ?? '');
        $lec   = trim($_POST['lecturer_name'] ?? '');
        $cr    = (int)($_POST['credit_hours'] ?? 3);
        $qt    = (int)($_POST['quota']        ?? 30);
        $prog  = trim($_POST['programme']     ?? 'AI');
        $trim  = (int)($_POST['trimester']    ?? 1);
        $sch   = trim($_POST['schedule_info'] ?? '');

        if ($code && $name && $lec) {
            try {
                $ins = $pdo->prepare(
                    'INSERT INTO courses (course_code, course_name, lecturer_name, credit_hours, quota, programme, trimester, schedule_info)
                     VALUES (?,?,?,?,?,?,?,?)'
                );
                $ins->execute([$code,$name,$lec,$cr,$qt,$prog,$trim,$sch]);
                flash_set('success', "Course '$code' added.");
            } catch (PDOException $e) {
                flash_set('error', 'Could not add course: duplicate code.');
            }
        } else {
            flash_set('error', 'Missing required fields.');
        }
    } elseif ($action === 'edit') {
        $id    = (int)($_POST['id']           ?? 0);
        $name  = trim($_POST['course_name']   ?? '');
        $lec   = trim($_POST['lecturer_name'] ?? '');
        $cr    = (int)($_POST['credit_hours'] ?? 3);
        $qt    = (int)($_POST['quota']        ?? 30);
        $prog  = trim($_POST['programme']     ?? 'AI');
        $trim  = (int)($_POST['trimester']    ?? 1);
        $sch   = trim($_POST['schedule_info'] ?? '');

        // Don't let quota fall below current enrollment count
        $cur = $pdo->prepare('SELECT enrolled_count FROM courses WHERE id = ?');
        $cur->execute([$id]);
        $existing_enrolled = (int)$cur->fetchColumn();
        if ($qt < $existing_enrolled) {
            flash_set('error', "Quota ($qt) cannot be lower than current enrollment ($existing_enrolled).");
        } else {
            $u = $pdo->prepare(
                'UPDATE courses SET course_name=?, lecturer_name=?, credit_hours=?, quota=?, programme=?, trimester=?, schedule_info=? WHERE id=?'
            );
            $u->execute([$name,$lec,$cr,$qt,$prog,$trim,$sch,$id]);
            flash_set('success', 'Course updated.');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM courses WHERE id = ?')->execute([$id]);
        flash_set('warning', 'Course deleted (along with all its enrollment records).');
    }

    header('Location: ' . base_url('admin/courses.php'));
    exit;
}

// Listing
$q = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM courses';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE course_code LIKE ? OR course_name LIKE ? OR lecturer_name LIKE ?';
    $like = '%' . $q . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}
$sql .= ' ORDER BY trimester, course_code';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();

$edit_id = (int)($_GET['edit'] ?? 0);
$edit_row = null;
if ($edit_id) {
    $stmt = $pdo->prepare('SELECT * FROM courses WHERE id=?');
    $stmt->execute([$edit_id]);
    $edit_row = $stmt->fetch();
}

$page_title  = 'Manage Courses';
$active_page = 'courses';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>Manage Courses</h2>
        <p>Total: <strong><?= count($courses) ?></strong> courses</p>
    </div>
    <button class="btn btn-accent" onclick="document.getElementById('add-form').style.display='block';this.style.display='none';">+ Add Course</button>
</div>

<div id="add-form" class="card" style="display:none;">
    <div class="card-title">Add New Course</div>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div class="form-group"><label>Course Code *</label><input type="text" name="course_code" required placeholder="e.g. TSE6224"></div>
            <div class="form-group"><label>Credit Hours</label><input type="number" name="credit_hours" min="1" max="6" value="3"></div>
        </div>
        <div class="form-group"><label>Course Name *</label><input type="text" name="course_name" required></div>
        <div class="form-group"><label>Lecturer Name *</label><input type="text" name="lecturer_name" required></div>
        <div class="form-row">
            <div class="form-group">
                <label>Programme</label>
                <select name="programme">
                    <?php foreach (['AI','CS','IT','SE','DS','BIT'] as $p): ?><option value="<?= $p ?>"><?= $p ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Trimester</label>
                <select name="trimester">
                    <?php for ($i=1;$i<=9;$i++): ?><option value="<?= $i ?>">Trimester <?= $i ?></option><?php endfor; ?>
                </select>
            </div>
            <div class="form-group"><label>Quota</label><input type="number" name="quota" min="1" max="200" value="30"></div>
        </div>
        <div class="form-group"><label>Schedule Info</label><input type="text" name="schedule_info" placeholder="e.g. Mon 10:00-12:00, Wed 14:00-15:00"></div>
        <button type="submit" class="btn">Create Course</button>
        <button type="button" class="btn btn-outline"
                onclick="document.getElementById('add-form').style.display='none';document.querySelector('.btn-accent').style.display='inline-flex';">Cancel</button>
    </form>
</div>

<?php if ($edit_row): ?>
    <div class="card" style="border-top:4px solid var(--accent);">
        <div class="card-title">Edit Course: <?= e($edit_row['course_code']) ?></div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" value="<?= (int)$edit_row['id'] ?>">
            <div class="form-row">
                <div class="form-group"><label>Course Code</label><input type="text" value="<?= e($edit_row['course_code']) ?>" disabled></div>
                <div class="form-group"><label>Credit Hours</label><input type="number" name="credit_hours" min="1" max="6" value="<?= (int)$edit_row['credit_hours'] ?>"></div>
            </div>
            <div class="form-group"><label>Course Name *</label><input type="text" name="course_name" value="<?= e($edit_row['course_name']) ?>" required></div>
            <div class="form-group"><label>Lecturer Name *</label><input type="text" name="lecturer_name" value="<?= e($edit_row['lecturer_name']) ?>" required></div>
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
                <div class="form-group">
                    <label>Quota (currently enrolled: <?= (int)$edit_row['enrolled_count'] ?>)</label>
                    <input type="number" name="quota" min="<?= (int)$edit_row['enrolled_count'] ?>" max="200" value="<?= (int)$edit_row['quota'] ?>">
                </div>
            </div>
            <div class="form-group"><label>Schedule Info</label><input type="text" name="schedule_info" value="<?= e($edit_row['schedule_info']) ?>"></div>
            <button type="submit" class="btn">Save Changes</button>
            <a href="<?= base_url('admin/courses.php') ?>" class="btn btn-outline">Cancel</a>
        </form>
    </div>
<?php endif; ?>

<form method="GET" class="filter-bar">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="🔍 Search code, name, or lecturer...">
    <button class="btn" type="submit">Search</button>
    <a class="btn btn-outline" href="<?= base_url('admin/courses.php') ?>">Reset</a>
</form>

<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Code</th>
                <th>Course Name</th>
                <th>Lecturer</th>
                <th>Cr</th>
                <th>Prog</th>
                <th>Trim</th>
                <th>Quota</th>
                <th>Schedule</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($courses)): ?>
            <tr><td colspan="9"><div class="empty-state"><div class="icon">📚</div><p>No courses found.</p></div></td></tr>
        <?php else: foreach ($courses as $c):
            $pct = $c['quota']>0 ? min(100, ($c['enrolled_count']/$c['quota'])*100) : 100;
            $cls = $pct>=100?'full':($pct>=80?'warning':'');
        ?>
            <tr>
                <td><strong><?= e($c['course_code']) ?></strong></td>
                <td><?= e($c['course_name']) ?></td>
                <td><?= e($c['lecturer_name']) ?></td>
                <td><?= (int)$c['credit_hours'] ?></td>
                <td><span class="badge badge-info"><?= e($c['programme']) ?></span></td>
                <td>T<?= (int)$c['trimester'] ?></td>
                <td>
                    <div style="font-size:12px;font-weight:600;">
                        <?= (int)$c['enrolled_count'] ?>/<?= (int)$c['quota'] ?>
                    </div>
                    <div class="quota-bar"><div class="quota-bar-fill <?= $cls ?>" style="width:<?= $pct ?>%"></div></div>
                </td>
                <td style="font-size:12px;color:var(--text-muted);"><?= e($c['schedule_info']) ?></td>
                <td>
                    <div class="action-buttons">
                        <a class="btn btn-outline btn-sm" href="?edit=<?= (int)$c['id'] ?>">Edit</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('DELETE <?= e($c['course_code']) ?>? Enrollment records will be removed too.');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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
