<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
$pdo = getDB();
closeExpiredSessions($pdo);

$courseId  = (int)($_GET['course_id'] ?? 0);
$studentId = (int)($_GET['student_id'] ?? 0);
$fromDate  = $_GET['from'] ?? '';
$toDate    = $_GET['to'] ?? '';

$where = ['1=1'];
$params = [];
if ($courseId)  { $where[] = 'c.id = ?'; $params[] = $courseId; }
if ($studentId) { $where[] = 's.id = ?'; $params[] = $studentId; }
if ($fromDate)  { $where[] = 'DATE(ses.started_at) >= ?'; $params[] = $fromDate; }
if ($toDate)    { $where[] = 'DATE(ses.started_at) <= ?'; $params[] = $toDate; }

$sql = "
    SELECT s.student_no, u.full_name, c.course_code, c.title,
           COUNT(DISTINCT ses.id) AS total_sessions,
           SUM(CASE WHEN ar.status IN ('Present','Late') THEN 1 ELSE 0 END) AS attended
    FROM enrollments e
    JOIN students s ON s.id = e.student_id
    JOIN users u ON u.id = s.user_id
    JOIN courses c ON c.id = e.course_id
    LEFT JOIN attendance_sessions ses ON ses.course_id = c.id AND ses.status = 'closed'
    LEFT JOIN attendance_records ar ON ar.session_id = ses.id AND ar.student_id = s.id
    WHERE " . implode(' AND ', $where) . "
    GROUP BY s.id, c.id
    ORDER BY c.course_code, u.full_name
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="attendance_report_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Student No', 'Student Name', 'Course Code', 'Course Title', 'Attended', 'Total Sessions', 'Percentage']);
    foreach ($rows as $r) {
        $tot = (int)$r['total_sessions'];
        $att = (int)$r['attended'];
        $pct = $tot > 0 ? round(($att / $tot) * 100, 1) . '%' : '100%';
        fputcsv($out, [$r['student_no'], $r['full_name'], $r['course_code'], $r['title'], $att, $tot, $pct]);
    }
    fclose($out);
    exit;
}

$courses = $pdo->query('SELECT id, course_code, title FROM courses ORDER BY course_code')->fetchAll();
$students = $pdo->query('SELECT s.id, s.student_no, u.full_name FROM students s JOIN users u ON u.id = s.user_id ORDER BY u.full_name')->fetchAll();

$pageTitle = 'Attendance Reports';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card"><div class="card-body">
  <form method="get" class="row g-2 align-items-end mb-4 no-print">
    <div class="col-md-3">
      <label class="form-label small">Course</label>
      <select name="course_id" class="form-select form-select-sm">
        <option value="0">All Courses</option>
        <?php foreach ($courses as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['course_code']) ?> — <?= e($c['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label class="form-label small">Student</label>
      <select name="student_id" class="form-select form-select-sm">
        <option value="0">All Students</option>
        <?php foreach ($students as $s): ?>
          <option value="<?= (int)$s['id'] ?>" <?= $studentId === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['student_no']) ?> — <?= e($s['full_name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2"><label class="form-label small">From</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($fromDate) ?>"></div>
    <div class="col-md-2"><label class="form-label small">To</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($toDate) ?>"></div>
    <div class="col-md-2 d-flex gap-1">
      <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Filter</button>
      <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'csv'])) ?>" class="btn btn-sm btn-success" title="Export CSV"><i class="bi bi-filetype-csv"></i></a>
      <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary" title="Print / PDF"><i class="bi bi-printer"></i></button>
    </div>
  </form>

  <div class="table-responsive"><table class="table table-sm table-hover align-middle">
    <thead><tr><th>Student No</th><th>Name</th><th>Course</th><th>Attended</th><th>Total</th><th>Percentage</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
      $tot = (int)$r['total_sessions'];
      $att = (int)$r['attended'];
      $pct = $tot > 0 ? round(($att / $tot) * 100, 1) : 100;
      $low = $tot > 0 && $pct < LOW_ATTENDANCE_PERCENT;
    ?>
      <tr class="<?= $low ? 'table-danger' : '' ?>">
        <td><strong><?= e($r['student_no']) ?></strong></td>
        <td><?= e($r['full_name']) ?></td>
        <td><?= e($r['course_code']) ?></td>
        <td><?= $att ?></td>
        <td><?= $tot ?></td>
        <td><span class="badge bg-<?= $low ? 'danger' : 'success' ?>"><?= $pct ?>%</span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
