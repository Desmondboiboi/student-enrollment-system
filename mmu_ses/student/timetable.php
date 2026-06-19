<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_student();

$user = current_user();

$stmt = $pdo->prepare(
    "SELECT c.*
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     WHERE e.student_id = ? AND e.status='enrolled'
     ORDER BY c.course_code"
);
$stmt->execute([$user['id']]);
$courses = $stmt->fetchAll();

/**
 * Parse "Mon 10:00-12:00, Wed 14:00-15:00" into structured slots.
 */
function parse_schedule(string $sched): array {
    $slots = [];
    $days_map = ['Mon'=>'Monday','Tue'=>'Tuesday','Wed'=>'Wednesday','Thu'=>'Thursday','Fri'=>'Friday','Sat'=>'Saturday','Sun'=>'Sunday'];
    foreach (explode(',', $sched) as $part) {
        $part = trim($part);
        if (preg_match('/^([A-Za-z]{3})\s+(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})$/', $part, $m)) {
            $day_short = ucfirst(strtolower($m[1]));
            if (!isset($days_map[$day_short])) continue;
            $slots[] = [
                'day'        => $days_map[$day_short],
                'start_hour' => (int)$m[2],
                'start_min'  => (int)$m[3],
                'end_hour'   => (int)$m[4],
                'end_min'    => (int)$m[5],
                'display'    => sprintf('%02d:%02d-%02d:%02d', (int)$m[2],(int)$m[3],(int)$m[4],(int)$m[5]),
            ];
        }
    }
    return $slots;
}

$days  = ['Monday','Tuesday','Wednesday','Thursday','Friday'];
$hours = range(8, 18); // 8:00 to 18:00

// Build cell map: $grid[day][hour] = list of {course, slot}
$grid = [];
foreach ($days as $d) {
    foreach ($hours as $h) $grid[$d][$h] = [];
}

foreach ($courses as $c) {
    foreach (parse_schedule($c['schedule_info'] ?? '') as $slot) {
        for ($h = $slot['start_hour']; $h < $slot['end_hour']; $h++) {
            if (isset($grid[$slot['day']][$h])) {
                $grid[$slot['day']][$h][] = ['course' => $c, 'slot' => $slot];
            }
        }
    }
}

$page_title  = 'My Timetable';
$active_page = 'timetable';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h2>My Weekly Timetable</h2>
        <p>Schedule for all your currently enrolled subjects.</p>
    </div>
    <button class="btn btn-outline" onclick="window.print()">🖨️ Print Timetable</button>
</div>

<?php if (empty($courses)): ?>
    <div class="card">
        <div class="empty-state">
            <div class="icon">📅</div>
            <p>You haven't enrolled in any subjects, so there's nothing to show.</p>
            <a href="<?= base_url('student/courses.php') ?>" class="btn btn-accent" style="margin-top:14px;">Browse Courses</a>
        </div>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-title">Weekly View</div>
        <div class="table-wrapper" style="box-shadow:none;">
            <table style="min-width:800px;">
                <thead>
                    <tr>
                        <th style="width:80px;">Time</th>
                        <?php foreach ($days as $d): ?><th><?= e($d) ?></th><?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($hours as $h): ?>
                    <tr>
                        <td style="font-weight:600;color:var(--text-muted);font-size:13px;">
                            <?= sprintf('%02d:00', $h) ?>
                        </td>
                        <?php foreach ($days as $d):
                            $items = $grid[$d][$h];
                        ?>
                            <td style="vertical-align:top;padding:4px;height:50px;">
                                <?php foreach ($items as $it): ?>
                                    <div style="background:linear-gradient(135deg,var(--primary),var(--primary-light));color:#fff;padding:6px 8px;border-radius:6px;font-size:11px;line-height:1.3;margin-bottom:2px;">
                                        <strong><?= e($it['course']['course_code']) ?></strong><br>
                                        <span style="opacity:0.8;"><?= e($it['slot']['display']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Course Legend</div>
        <div class="table-wrapper" style="box-shadow:none;">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Course Name</th>
                        <th>Lecturer</th>
                        <th>Schedule</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($courses as $c): ?>
                    <tr>
                        <td><strong><?= e($c['course_code']) ?></strong></td>
                        <td><?= e($c['course_name']) ?></td>
                        <td><?= e($c['lecturer_name']) ?></td>
                        <td><?= e($c['schedule_info']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
