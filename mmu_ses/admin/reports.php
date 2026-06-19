<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

// ---- CSV export ----
if (isset($_GET['export'])) {
    $type = $_GET['export'];
    header('Content-Type: text/csv; charset=utf-8');
    $fname = 'mmu_ses_' . $type . '_' . date('Ymd_His') . '.csv';
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    $out = fopen('php://output', 'w');

    if ($type === 'students') {
        fputcsv($out, ['Student ID','Full Name','Email','Programme','Trimester','Created At']);
        $rows = $pdo->query('SELECT student_id, full_name, email, programme, trimester, created_at FROM students ORDER BY student_id')->fetchAll();
        foreach ($rows as $r) fputcsv($out, $r);
    } elseif ($type === 'courses') {
        fputcsv($out, ['Course Code','Course Name','Lecturer','Credit Hours','Programme','Trimester','Quota','Enrolled','Schedule']);
        $rows = $pdo->query('SELECT course_code, course_name, lecturer_name, credit_hours, programme, trimester, quota, enrolled_count, schedule_info FROM courses ORDER BY course_code')->fetchAll();
        foreach ($rows as $r) fputcsv($out, $r);
    } elseif ($type === 'enrollments') {
        fputcsv($out, ['Student ID','Student Name','Programme','Course Code','Course Name','Credit Hours','Status','Enrollment Date']);
        $sql = "SELECT s.student_id, s.full_name, s.programme,
                       c.course_code, c.course_name, c.credit_hours,
                       e.status, e.enrollment_date
                FROM enrollments e
                JOIN students s ON s.id=e.student_id
                JOIN courses  c ON c.id=e.course_id
                ORDER BY e.enrollment_date DESC";
        foreach ($pdo->query($sql) as $r) fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

// Stats by programme
$by_prog = $pdo->query(
    "SELECT programme, COUNT(*) AS cnt FROM students GROUP BY programme ORDER BY cnt DESC"
)->fetchAll();

// Stats by trimester
$by_trim = $pdo->query(
    "SELECT trimester, COUNT(*) AS cnt FROM students GROUP BY trimester ORDER BY trimester"
)->fetchAll();

// Course fill rate
$course_stats = $pdo->query(
    "SELECT course_code, course_name, programme, trimester, quota, enrolled_count,
            ROUND(IF(quota=0,0,enrolled_count/quota*100),1) AS fill_pct
     FROM courses ORDER BY fill_pct DESC, course_code"
)->fetchAll();

// Top enrolling students
$top_students = $pdo->query(
    "SELECT s.student_id, s.full_name, s.programme, COUNT(e.id) AS cnt,
            COALESCE(SUM(c.credit_hours),0) AS total_credits
     FROM students s
     LEFT JOIN enrollments e ON e.student_id=s.id AND e.status='enrolled'
     LEFT JOIN courses c ON c.id=e.course_id
     GROUP BY s.id, s.student_id, s.full_name, s.programme
     ORDER BY cnt DESC, s.student_id
     LIMIT 10"
)->fetchAll();

$total_students    = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$total_courses     = (int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
$active_enrolls    = (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE status='enrolled'")->fetchColumn();
$dropped_enrolls   = (int)$pdo->query("SELECT COUNT(*) FROM enrollments WHERE status='dropped'")->fetchColumn();

$page_title  = 'Reports';
$active_page = 'reports';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>Reports & Statistics</h2>
        <p>System-wide insights and CSV exports.</p>
    </div>
    <div class="action-buttons">
        <a class="btn btn-outline" href="?export=students">⬇ Export Students CSV</a>
        <a class="btn btn-outline" href="?export=courses">⬇ Export Courses CSV</a>
        <a class="btn btn-outline" href="?export=enrollments">⬇ Export Enrollments CSV</a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-label">Total Students</div><div class="stat-value"><?= $total_students ?></div></div>
    <div class="stat-card accent"><div class="stat-label">Total Courses</div><div class="stat-value"><?= $total_courses ?></div></div>
    <div class="stat-card success"><div class="stat-label">Active Enrollments</div><div class="stat-value"><?= $active_enrolls ?></div></div>
    <div class="stat-card warning"><div class="stat-label">Dropped Enrollments</div><div class="stat-value"><?= $dropped_enrolls ?></div></div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
    <div class="card">
        <div class="card-title">Students by Programme</div>
        <?php if (empty($by_prog)): ?><p style="color:var(--text-muted);">No data.</p>
        <?php else: foreach ($by_prog as $r):
            $pct = $total_students>0 ? round($r['cnt']/$total_students*100,1) : 0;
        ?>
            <div style="margin-bottom:12px;">
                <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:600;">
                    <span><?= e($r['programme']) ?></span>
                    <span><?= (int)$r['cnt'] ?> (<?= $pct ?>%)</span>
                </div>
                <div class="quota-bar" style="width:100%;height:10px;"><div class="quota-bar-fill" style="width:<?= $pct ?>%;background:var(--primary);"></div></div>
            </div>
        <?php endforeach; endif; ?>
    </div>

    <div class="card">
        <div class="card-title">Students by Trimester</div>
        <?php if (empty($by_trim)): ?><p style="color:var(--text-muted);">No data.</p>
        <?php else: foreach ($by_trim as $r):
            $pct = $total_students>0 ? round($r['cnt']/$total_students*100,1) : 0;
        ?>
            <div style="margin-bottom:12px;">
                <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:600;">
                    <span>Trimester <?= (int)$r['trimester'] ?></span>
                    <span><?= (int)$r['cnt'] ?> (<?= $pct ?>%)</span>
                </div>
                <div class="quota-bar" style="width:100%;height:10px;"><div class="quota-bar-fill" style="width:<?= $pct ?>%;background:var(--accent);"></div></div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-title">Course Fill Rate</div>
    <div class="table-wrapper" style="box-shadow:none;">
        <table>
            <thead><tr><th>Code</th><th>Name</th><th>Prog</th><th>Trim</th><th>Enrolled / Quota</th><th>Fill %</th></tr></thead>
            <tbody>
            <?php foreach ($course_stats as $cs):
                $cls = $cs['fill_pct']>=100?'full':($cs['fill_pct']>=80?'warning':'');
            ?>
                <tr>
                    <td><strong><?= e($cs['course_code']) ?></strong></td>
                    <td><?= e($cs['course_name']) ?></td>
                    <td><?= e($cs['programme']) ?></td>
                    <td>T<?= (int)$cs['trimester'] ?></td>
                    <td><?= (int)$cs['enrolled_count'] ?> / <?= (int)$cs['quota'] ?></td>
                    <td>
                        <div class="quota-bar"><div class="quota-bar-fill <?= $cls ?>" style="width:<?= min(100,(float)$cs['fill_pct']) ?>%;"></div></div>
                        <span style="font-size:12px;font-weight:600;margin-left:6px;"><?= e($cs['fill_pct']) ?>%</span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-title">Top 10 Students by Enrollment Count</div>
    <div class="table-wrapper" style="box-shadow:none;">
        <table>
            <thead><tr><th>Rank</th><th>Student ID</th><th>Name</th><th>Programme</th><th>Subjects</th><th>Credit Hours</th></tr></thead>
            <tbody>
            <?php foreach ($top_students as $i => $s): ?>
                <tr>
                    <td>#<?= $i+1 ?></td>
                    <td><strong><?= e($s['student_id']) ?></strong></td>
                    <td><?= e($s['full_name']) ?></td>
                    <td><span class="badge badge-info"><?= e($s['programme']) ?></span></td>
                    <td><?= (int)$s['cnt'] ?></td>
                    <td><?= (int)$s['total_credits'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
