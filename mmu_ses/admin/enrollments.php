<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$status = $_GET['status'] ?? 'enrolled';
$q      = trim($_GET['q'] ?? '');

$sql = "SELECT e.id, e.enrollment_date, e.status,
               s.student_id, s.full_name AS student_name, s.programme,
               c.course_code, c.course_name, c.credit_hours
        FROM enrollments e
        JOIN students s ON s.id = e.student_id
        JOIN courses  c ON c.id = e.course_id
        WHERE 1=1";
$params = [];
if ($status !== 'all') {
    $sql .= " AND e.status = ?";
    $params[] = $status;
}
if ($q !== '') {
    $sql .= " AND (s.student_id LIKE ? OR s.full_name LIKE ? OR c.course_code LIKE ? OR c.course_name LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
$sql .= " ORDER BY e.enrollment_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$page_title  = 'All Enrollments';
$active_page = 'enrollments';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>All Enrollments</h2>
        <p>Showing <strong><?= count($rows) ?></strong> records.</p>
    </div>
</div>

<form method="GET" class="filter-bar">
    <input type="text" name="q" value="<?= e($q) ?>" placeholder="🔍 Search student or course...">
    <select name="status">
        <option value="enrolled" <?= $status==='enrolled'?'selected':'' ?>>Active enrollments</option>
        <option value="dropped"  <?= $status==='dropped' ?'selected':'' ?>>Dropped</option>
        <option value="all"      <?= $status==='all'     ?'selected':'' ?>>All (including dropped)</option>
    </select>
    <button class="btn" type="submit">Apply</button>
    <a class="btn btn-outline" href="<?= base_url('admin/enrollments.php') ?>">Reset</a>
</form>

<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Student Name</th>
                <th>Prog</th>
                <th>Course Code</th>
                <th>Course Name</th>
                <th>Cr</th>
                <th>Status</th>
                <th>Enrolled On</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="8"><div class="empty-state"><div class="icon">🎯</div><p>No enrollment records.</p></div></td></tr>
        <?php else: foreach ($rows as $r): ?>
            <tr>
                <td><strong><?= e($r['student_id']) ?></strong></td>
                <td><?= e($r['student_name']) ?></td>
                <td><span class="badge badge-info"><?= e($r['programme']) ?></span></td>
                <td><strong><?= e($r['course_code']) ?></strong></td>
                <td><?= e($r['course_name']) ?></td>
                <td><?= (int)$r['credit_hours'] ?></td>
                <td>
                    <?php if ($r['status']==='enrolled'): ?>
                        <span class="badge badge-success">Enrolled</span>
                    <?php else: ?>
                        <span class="badge badge-danger">Dropped</span>
                    <?php endif; ?>
                </td>
                <td style="font-size:12px;color:var(--text-muted);"><?= e(date('d M Y, H:i', strtotime($r['enrollment_date']))) ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
