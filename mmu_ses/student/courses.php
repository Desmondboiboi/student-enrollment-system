<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_student();

$user = current_user();

// ----- Handle enrollment action (transaction with quota check) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enroll') {
    $course_id = (int)($_POST['course_id'] ?? 0);

    try {
        $pdo->beginTransaction();

        // Lock the row to prevent over-enrollment from race conditions
        $stmt = $pdo->prepare('SELECT * FROM courses WHERE id = ? FOR UPDATE');
        $stmt->execute([$course_id]);
        $course = $stmt->fetch();

        if (!$course) {
            throw new Exception('Course not found.');
        }
        if ($course['enrolled_count'] >= $course['quota']) {
            throw new Exception('This course is full. Please choose another.');
        }

        // Already enrolled (active)?
        $chk = $pdo->prepare(
            'SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?'
        );
        $chk->execute([$user['id'], $course_id]);
        $existing = $chk->fetch();

        if ($existing && $existing['status'] === 'enrolled') {
            throw new Exception('You are already enrolled in this course.');
        }

        if ($existing) {
            // Re-enroll: flip status back to 'enrolled'
            $u = $pdo->prepare("UPDATE enrollments SET status='enrolled', enrollment_date=NOW() WHERE id = ?");
            $u->execute([$existing['id']]);
        } else {
            $i = $pdo->prepare(
                'INSERT INTO enrollments (student_id, course_id, status) VALUES (?, ?, ?)'
            );
            $i->execute([$user['id'], $course_id, 'enrolled']);
        }

        $pdo->prepare('UPDATE courses SET enrolled_count = enrolled_count + 1 WHERE id = ?')
            ->execute([$course_id]);

        $pdo->commit();
        flash_set('success', 'Successfully enrolled in ' . $course['course_code'] . ' — ' . $course['course_name']);
    } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('error', $e->getMessage());
    }
    header('Location: ' . base_url('student/courses.php'));
    exit;
}

// ----- Filters -----
$q          = trim($_GET['q'] ?? '');
$trim       = $_GET['trim'] ?? '';
$show_full  = isset($_GET['show_full']);

$sql = "SELECT c.*,
        (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = ?
         AND e.course_id = c.id AND e.status='enrolled') AS already_enrolled
        FROM courses c
        WHERE c.programme = ?";
$params = [$user['id'], $user['programme']];

if ($q !== '') {
    $sql .= " AND (c.course_code LIKE ? OR c.course_name LIKE ? OR c.lecturer_name LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($trim !== '' && is_numeric($trim)) {
    $sql .= " AND c.trimester = ?";
    $params[] = (int)$trim;
}
if (!$show_full) {
    $sql .= " AND c.enrolled_count < c.quota";
}
$sql .= " ORDER BY c.trimester, c.course_code";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$courses = $stmt->fetchAll();

$page_title  = 'Course Registration';
$active_page = 'courses';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>Course Registration</h2>
        <p>Browse and enroll in available subjects for <?= e($user['programme']) ?> programme.</p>
    </div>
</div>

<form method="GET" class="filter-bar">
    <input type="text" name="q" value="<?= e($q) ?>"
           placeholder="🔍 Search by course code, name, or lecturer...">
    <select name="trim">
        <option value="">All trimesters</option>
        <?php for ($i=1;$i<=9;$i++): ?>
            <option value="<?= $i ?>" <?= ($trim !== '' && (int)$trim===$i) ? 'selected':'' ?>>Trimester <?= $i ?></option>
        <?php endfor; ?>
    </select>
    <label style="display:flex;align-items:center;gap:6px;font-size:14px;color:var(--text-muted);">
        <input type="checkbox" name="show_full" value="1" <?= $show_full?'checked':'' ?>> Show full classes
    </label>
    <button class="btn" type="submit">Apply</button>
    <a href="<?= base_url('student/courses.php') ?>" class="btn btn-outline">Reset</a>
</form>

<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Course Code</th>
                <th>Course Name</th>
                <th>Lecturer</th>
                <th>Credits</th>
                <th>Trim</th>
                <th>Quota</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($courses)): ?>
            <tr><td colspan="7">
                <div class="empty-state">
                    <div class="icon">🔍</div>
                    <p>No courses match your filters.</p>
                </div>
            </td></tr>
        <?php else: foreach ($courses as $c):
            $remaining = (int)$c['quota'] - (int)$c['enrolled_count'];
            $pct = $c['quota'] > 0 ? min(100, ($c['enrolled_count']/$c['quota'])*100) : 100;
            $fillCls = $pct >= 100 ? 'full' : ($pct >= 80 ? 'warning' : '');
            $isFull  = $remaining <= 0;
        ?>
            <tr>
                <td><strong><?= e($c['course_code']) ?></strong></td>
                <td>
                    <?= e($c['course_name']) ?>
                    <?php if ($c['schedule_info']): ?>
                        <div style="font-size:12px;color:var(--text-muted);"><?= e($c['schedule_info']) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= e($c['lecturer_name']) ?></td>
                <td><?= (int)$c['credit_hours'] ?></td>
                <td><?= (int)$c['trimester'] ?></td>
                <td>
                    <div class="quota-bar"><div class="quota-bar-fill <?= $fillCls ?>" style="width:<?= $pct ?>%"></div></div>
                    <div style="font-size:12px;margin-top:4px;color:var(--text-muted);">
                        <?= (int)$c['enrolled_count'] ?> / <?= (int)$c['quota'] ?>
                        <?php if ($isFull): ?><span class="badge badge-danger">FULL</span><?php endif; ?>
                    </div>
                </td>
                <td>
                    <?php if ($c['already_enrolled'] > 0): ?>
                        <span class="badge badge-success">✓ Enrolled</span>
                    <?php elseif ($isFull): ?>
                        <button class="btn btn-sm" disabled style="background:#9ca3af;cursor:not-allowed;">Full</button>
                    <?php else: ?>
                        <form method="POST" style="display:inline;"
                              onsubmit="return confirm('Confirm enrollment in <?= e($c['course_code']) ?>?');">
                            <input type="hidden" name="action" value="enroll">
                            <input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
                            <button class="btn btn-accent btn-sm" type="submit">Enroll</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
