<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_student();

$user = current_user();

// Stats
$stmt = $pdo->prepare(
    'SELECT COUNT(*) as cnt, COALESCE(SUM(c.credit_hours),0) as credits
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     WHERE e.student_id = ? AND e.status = ?'
);
$stmt->execute([$user['id'], 'enrolled']);
$enr_stats = $stmt->fetch();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE programme = ? AND trimester = ?');
$stmt->execute([$user['programme'], $user['trimester']]);
$available_courses = (int)$stmt->fetchColumn();

// Recently enrolled (last 5)
$stmt = $pdo->prepare(
    'SELECT c.course_code, c.course_name, c.lecturer_name, c.credit_hours, e.enrollment_date
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     WHERE e.student_id = ? AND e.status = ?
     ORDER BY e.enrollment_date DESC LIMIT 5'
);
$stmt->execute([$user['id'], 'enrolled']);
$recent = $stmt->fetchAll();

$page_title  = 'Student Dashboard';
$active_page = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>Welcome, <?= e(explode(' ', $user['full_name'])[0]) ?>!</h2>
        <p><?= e($user['programme']) ?> Programme &middot; Trimester <?= e($user['trimester']) ?> &middot; Trimester March/April 2026</p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Subjects Enrolled</div>
        <div class="stat-value"><?= (int)$enr_stats['cnt'] ?></div>
        <div class="stat-meta">This trimester</div>
    </div>
    <div class="stat-card accent">
        <div class="stat-label">Total Credit Hours</div>
        <div class="stat-value"><?= (int)$enr_stats['credits'] ?></div>
        <div class="stat-meta">Currently registered</div>
    </div>
    <div class="stat-card success">
        <div class="stat-label">Available Courses</div>
        <div class="stat-value"><?= $available_courses ?></div>
        <div class="stat-meta">For your programme</div>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Add / Drop Status</div>
        <div class="stat-value" style="font-size:18px">Open</div>
        <div class="stat-meta">Until Week 2 of trimester</div>
    </div>
</div>

<h3 style="margin: 20px 0 14px; color: var(--primary-dark);">Quick Actions</h3>
<div class="quick-actions">
    <a class="quick-action" href="<?= base_url('student/courses.php') ?>">
        <div class="qa-icon">📚</div>
        <h3>Browse Courses</h3>
        <p>View available subjects and enroll</p>
    </a>
    <a class="quick-action" href="<?= base_url('student/my_courses.php') ?>">
        <div class="qa-icon">📝</div>
        <h3>Add / Drop</h3>
        <p>Manage your current subjects</p>
    </a>
    <a class="quick-action" href="<?= base_url('student/timetable.php') ?>">
        <div class="qa-icon">📅</div>
        <h3>My Timetable</h3>
        <p>View your weekly schedule</p>
    </a>
    <a class="quick-action" href="<?= base_url('student/profile.php') ?>">
        <div class="qa-icon">👤</div>
        <h3>My Profile</h3>
        <p>View / edit your information</p>
    </a>
</div>

<div class="card" style="margin-top:24px;">
    <div class="card-title">Recent Enrollments</div>
    <?php if (empty($recent)): ?>
        <div class="empty-state">
            <div class="icon">📭</div>
            <p>You haven't enrolled in any subjects yet.</p>
            <a href="<?= base_url('student/courses.php') ?>" class="btn btn-accent" style="margin-top:14px;">Browse Available Courses</a>
        </div>
    <?php else: ?>
        <div class="table-wrapper" style="box-shadow:none;">
            <table>
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Lecturer</th>
                        <th>Credits</th>
                        <th>Enrolled On</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td><strong><?= e($r['course_code']) ?></strong></td>
                        <td><?= e($r['course_name']) ?></td>
                        <td><?= e($r['lecturer_name']) ?></td>
                        <td><?= (int)$r['credit_hours'] ?></td>
                        <td><?= e(date('d M Y', strtotime($r['enrollment_date']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
