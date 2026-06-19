<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$student_count    = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$course_count     = (int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
$enrollment_count = (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE status='enrolled'")->fetchColumn();
$full_courses     = (int)$pdo->query('SELECT COUNT(*) FROM courses WHERE enrolled_count >= quota')->fetchColumn();

// Recent enrollments
$recent = $pdo->query(
    "SELECT s.student_id, s.full_name, c.course_code, c.course_name, e.enrollment_date
     FROM enrollments e
     JOIN students s ON s.id = e.student_id
     JOIN courses  c ON c.id = e.course_id
     WHERE e.status='enrolled'
     ORDER BY e.enrollment_date DESC LIMIT 8"
)->fetchAll();

// Top filled courses
$top_courses = $pdo->query(
    "SELECT course_code, course_name, enrolled_count, quota,
            ROUND(enrolled_count/quota*100,1) AS fill_pct
     FROM courses
     ORDER BY (enrolled_count/quota) DESC, enrolled_count DESC
     LIMIT 5"
)->fetchAll();

$page_title  = 'Administrator Dashboard';
$active_page = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>Administrator Overview</h2>
        <p>Live snapshot of the Student Enrollment System.</p>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-label">Total Students</div>
        <div class="stat-value"><?= $student_count ?></div>
        <div class="stat-meta">Registered users</div>
    </div>
    <div class="stat-card accent">
        <div class="stat-label">Active Courses</div>
        <div class="stat-value"><?= $course_count ?></div>
        <div class="stat-meta">Available for enrollment</div>
    </div>
    <div class="stat-card success">
        <div class="stat-label">Active Enrollments</div>
        <div class="stat-value"><?= $enrollment_count ?></div>
        <div class="stat-meta">Student-course pairs</div>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">Full Courses</div>
        <div class="stat-value"><?= $full_courses ?></div>
        <div class="stat-meta">At maximum quota</div>
    </div>
</div>

<h3 style="margin: 20px 0 14px; color: var(--primary-dark);">Quick Actions</h3>
<div class="quick-actions">
    <a class="quick-action" href="<?= base_url('admin/students.php') ?>">
        <div class="qa-icon">👥</div>
        <h3>Manage Students</h3>
        <p>View, edit, delete student records</p>
    </a>
    <a class="quick-action" href="<?= base_url('admin/courses.php') ?>">
        <div class="qa-icon">📚</div>
        <h3>Manage Courses</h3>
        <p>Add courses & update quotas</p>
    </a>
    <a class="quick-action" href="<?= base_url('admin/enrollments.php') ?>">
        <div class="qa-icon">🎯</div>
        <h3>All Enrollments</h3>
        <p>View every active enrollment</p>
    </a>
    <a class="quick-action" href="<?= base_url('admin/reports.php') ?>">
        <div class="qa-icon">📊</div>
        <h3>Generate Reports</h3>
        <p>Statistics & CSV exports</p>
    </a>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-top:24px;">
    <div class="card">
        <div class="card-title">Recent Enrollment Activity</div>
        <?php if (empty($recent)): ?>
            <div class="empty-state"><div class="icon">📭</div><p>No enrollments yet.</p></div>
        <?php else: ?>
            <div class="table-wrapper" style="box-shadow:none;">
                <table>
                    <thead>
                        <tr><th>Student ID</th><th>Name</th><th>Course</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><strong><?= e($r['student_id']) ?></strong></td>
                            <td><?= e($r['full_name']) ?></td>
                            <td><?= e($r['course_code']) ?> — <?= e($r['course_name']) ?></td>
                            <td style="font-size:12px;color:var(--text-muted);"><?= e(date('d M, H:i', strtotime($r['enrollment_date']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-title">Most Filled Courses</div>
        <?php if (empty($top_courses)): ?>
            <p style="color:var(--text-muted);">No data.</p>
        <?php else: foreach ($top_courses as $tc): ?>
            <div style="margin-bottom:14px;">
                <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:600;">
                    <span><?= e($tc['course_code']) ?></span>
                    <span><?= (int)$tc['enrolled_count'] ?>/<?= (int)$tc['quota'] ?> &middot; <?= e($tc['fill_pct']) ?>%</span>
                </div>
                <div style="font-size:11px;color:var(--text-muted);margin-bottom:6px;"><?= e($tc['course_name']) ?></div>
                <div class="quota-bar" style="width:100%;">
                    <div class="quota-bar-fill <?= $tc['fill_pct']>=100?'full':($tc['fill_pct']>=80?'warning':'') ?>"
                         style="width:<?= min(100,$tc['fill_pct']) ?>%;"></div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
