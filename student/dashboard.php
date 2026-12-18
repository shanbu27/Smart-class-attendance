<?php
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole('student');
$pdo = getDB();
closeExpiredSessions($pdo);

$stStmt = $pdo->prepare('SELECT id, student_no FROM students WHERE user_id = ?');
$stStmt->execute([$user['id']]);
$student = $stStmt->fetch();
$studentId = (int)($student['id'] ?? 0);

$courses = $pdo->prepare('
    SELECT c.id, c.course_code, c.title,
           COUNT(DISTINCT ses.id) AS total_sessions,
           SUM(CASE WHEN ar.status IN ("Present","Late") THEN 1 ELSE 0 END) AS attended
    FROM enrollments e
    JOIN courses c ON c.id = e.course_id
    LEFT JOIN attendance_sessions ses ON ses.course_id = c.id AND ses.status = "closed"
    LEFT JOIN attendance_records ar ON ar.session_id = ses.id AND ar.student_id = e.student_id
    WHERE e.student_id = ?
    GROUP BY c.id
    ORDER BY c.course_code
');
$courses->execute([$studentId]);
$myCourses = $courses->fetchAll();

$pageTitle = 'Student Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card mb-4 bg-primary text-white">
  <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <div class="small opacity-75">Student ID: <?= e($student['student_no'] ?? '') ?></div>
      <h4 class="mb-1">Welcome, <?= e($user['full_name']) ?></h4>
      <p class="small mb-0 opacity-75">Scan your teacher's QR code to mark attendance.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/student/scan.php" class="btn btn-light fw-semibold">
      <i class="bi bi-qr-code-scan"></i> Scan QR Now
    </a>
  </div>
</div>

<h5 class="mb-3">My Courses &amp; Attendance</h5>
<div class="row g-3">
<?php foreach ($myCourses as $c):
  $tot = (int)$c['total_sessions'];
  $att = (int)$c['attended'];
  $pct = $tot > 0 ? round(($att / $tot) * 100, 1) : 100;
  $low = $tot > 0 && $pct < LOW_ATTENDANCE_PERCENT;
?>
  <div class="col-md-6 col-lg-4">
    <div class="card stat-card h-100 <?= $low ? 'border border-danger' : '' ?>">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <span class="badge bg-secondary"><?= e($c['course_code']) ?></span>
          <span class="badge bg-<?= $low ? 'danger' : 'success' ?>"><?= $pct ?>%</span>
        </div>
        <h6 class="card-title"><?= e($c['title']) ?></h6>
        <div class="small text-muted">Attended <?= $att ?> of <?= $tot ?> closed sessions</div>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
