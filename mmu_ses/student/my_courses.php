<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_student();

$user = current_user();

// ----- Handle drop action -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'drop') {
    $course_id = (int)($_POST['course_id'] ?? 0);
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT e.*, c.course_code, c.course_name
             FROM enrollments e
             JOIN courses c ON c.id = e.course_id
             WHERE e.student_id = ? AND e.course_id = ? AND e.status='enrolled'"
        );
        $stmt->execute([$user['id'], $course_id]);
        $row = $stmt->fetch();

        if (!$row) {
            throw new Exception('Active enrollment record not found.');
        }

        $u = $pdo->prepare("UPDATE enrollments SET status='dropped' WHERE id = ?");
        $u->execute([$row['id']]);

        $pdo->prepare("UPDATE courses SET enrolled_count = GREATEST(enrolled_count - 1, 0) WHERE id = ?")
            ->execute([$course_id]);

        $pdo->commit();
        flash_set('warning', 'You have dropped ' . $row['course_code'] . ' — ' . $row['course_name']);
    } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('error', $e->getMessage());
    }
    header('Location: ' . base_url('student/my_courses.php'));
    exit;
}

// Currently enrolled subjects
$stmt = $pdo->prepare(
    "SELECT c.*, e.enrollment_date, e.id AS enr_id
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     WHERE e.student_id = ? AND e.status = 'enrolled'
     ORDER BY c.course_code"
);
$stmt->execute([$user['id']]);
$enrolled = $stmt->fetchAll();

// Available subjects (not yet enrolled, for their programme & trimester)
$stmt = $pdo->prepare(
    "SELECT c.* FROM courses c
     WHERE c.programme = ?
       AND c.enrolled_count < c.quota
       AND NOT EXISTS (
           SELECT 1 FROM enrollments e
           WHERE e.course_id = c.id AND e.student_id = ? AND e.status='enrolled'
       )
     ORDER BY c.trimester, c.course_code"
);
$stmt->execute([$user['programme'], $user['id']]);
$available = $stmt->fetchAll();

$total_credits = array_sum(array_map(fn($r)=>(int)$r['credit_hours'], $enrolled));

$page_title  = 'Add / Drop Subject';
$active_page = 'my_courses';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>Add / Drop Subject</h2>
        <p>Manage your current enrollment for Trimester March/April 2026.</p>
    </div>
    <div class="badge badge-info" style="padding:8px 14px;font-size:13px;">
        Total Credit Hours: <strong><?= $total_credits ?></strong>
    </div>
</div>

<!-- Currently enrolled -->
<div class="card">
    <div class="card-title">📘 Currently Enrolled Subjects</div>
    <?php if (empty($enrolled)): ?>
        <div class="empty-state">
            <div class="icon">📭</div>
            <p>You haven't enrolled in any subjects yet. Add some below!</p>
        </div>
    <?php else: ?>
        <div class="table-wrapper" style="box-shadow:none;">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Course Name</th>
                        <th>Lecturer</th>
                        <th>Credits</th>
                        <th>Schedule</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($enrolled as $r): ?>
                    <tr>
                        <td><strong><?= e($r['course_code']) ?></strong></td>
                        <td><?= e($r['course_name']) ?></td>
                        <td><?= e($r['lecturer_name']) ?></td>
                        <td><?= (int)$r['credit_hours'] ?></td>
                        <td style="font-size:12px;color:var(--text-muted);"><?= e($r['schedule_info']) ?></td>
                        <td>
                            <form method="POST" style="display:inline;"
                                  onsubmit="return confirm('Are you sure you want to DROP <?= e($r['course_code']) ?>?\nThis action will free up your enrollment slot.');">
                                <input type="hidden" name="action" value="drop">
                                <input type="hidden" name="course_id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Drop</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Add subjects -->
<div class="card">
    <div class="card-title">➕ Available Subjects (Add Subject)</div>
    <?php if (empty($available)): ?>
        <div class="empty-state">
            <div class="icon">✅</div>
            <p>No available subjects to add right now — you may have enrolled in all open courses, or remaining ones are full.</p>
        </div>
    <?php else: ?>
        <div class="table-wrapper" style="box-shadow:none;">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Course Name</th>
                        <th>Lecturer</th>
                        <th>Credits</th>
                        <th>Trim</th>
                        <th>Remaining</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($available as $c):
                    $remaining = (int)$c['quota'] - (int)$c['enrolled_count'];
                ?>
                    <tr>
                        <td><strong><?= e($c['course_code']) ?></strong></td>
                        <td><?= e($c['course_name']) ?></td>
                        <td><?= e($c['lecturer_name']) ?></td>
                        <td><?= (int)$c['credit_hours'] ?></td>
                        <td><?= (int)$c['trimester'] ?></td>
                        <td>
                            <?php if ($remaining <= 5): ?>
                                <span class="badge badge-warning"><?= $remaining ?> left</span>
                            <?php else: ?>
                                <span class="badge badge-success"><?= $remaining ?> available</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" action="<?= base_url('student/courses.php') ?>" style="display:inline;"
                                  onsubmit="return confirm('Confirm adding <?= e($c['course_code']) ?>?');">
                                <input type="hidden" name="action" value="enroll">
                                <input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
                                <button class="btn btn-accent btn-sm" type="submit">+ Add</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
