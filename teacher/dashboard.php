<?php
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole('teacher');
$pdo = getDB();
closeExpiredSessions($pdo);

$tStmt = $pdo->prepare('SELECT id FROM teachers WHERE user_id = ?');
$tStmt->execute([$user['id']]);
$teacherId = (int)$tStmt->fetchColumn();

$courses = $pdo->prepare('
    SELECT c.*, d.name AS dept_name,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count
    FROM courses c
    JOIN departments d ON d.id = c.department_id
    WHERE c.teacher_id = ?
    ORDER BY c.course_code
');
$courses->execute([$teacherId]);
$myCourses = $courses->fetchAll();

$recentSessions = $pdo->prepare('
    SELECT s.*, c.course_code, c.title
    FROM attendance_sessions s
    JOIN courses c ON c.id = s.course_id
    WHERE s.teacher_id = ?
    ORDER BY s.id DESC
    LIMIT 6
');
$recentSessions->execute([$teacherId]);
$sessions = $recentSessions->fetchAll();

$pageTitle = 'Teacher Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card stat-card"><div class="card-body">
      <div class="text-muted small">Assigned Courses</div>
      <div class="fs-2 fw-bold text-primary"><?= count($myCourses) ?></div>
    </div></div>
  </div>
  <div class="col-md-8 d-flex align-items-center">
    <div class="card stat-card w-100"><div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h5 class="mb-1">Ready to take attendance?</h5>
        <p class="text-muted small mb-0">Start a rotating QR session for your class.</p>
      </div>
      <a href="<?= e(BASE_URL) ?>/teacher/start_session.php" class="btn btn-primary"><i class="bi bi-qr-code"></i> Start QR Session</a>
    </div></div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card stat-card h-100"><div class="card-body">
      <h5 class="card-title mb-3">My Courses</h5>
      <div class="table-responsive"><table class="table table-sm align-middle">
        <thead><tr><th>Code</th><th>Title</th><th>Students</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($myCourses as $c): ?>
          <tr>
            <td><strong><?= e($c['course_code']) ?></strong></td>
            <td><?= e($c['title']) ?></td>
            <td><?= (int)$c['student_count'] ?></td>
            <td><a href="<?= e(BASE_URL) ?>/teacher/start_session.php?course_id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary">Start QR</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div></div>
  </div>

  <div class="col-lg-6">
    <div class="card stat-card h-100"><div class="card-body">
      <h5 class="card-title mb-3">Recent Sessions</h5>
      <div class="table-responsive"><table class="table table-sm align-middle">
        <thead><tr><th>Course</th><th>Started</th><th>Status</th><th>View</th></tr></thead>
        <tbody>
        <?php if (!$sessions): ?>
          <tr><td colspan="4" class="text-center text-muted">No sessions yet.</td></tr>
        <?php else: foreach ($sessions as $s): ?>
          <tr>
            <td><strong><?= e($s['course_code']) ?></strong></td>
            <td class="small"><?= e($s['started_at']) ?></td>
            <td><span class="badge bg-<?= $s['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e($s['status']) ?></span></td>
            <td><a href="<?= e(BASE_URL) ?>/teacher/live_session.php?id=<?= (int)$s['id'] ?>" class="btn btn-sm btn-outline-secondary">Open</a></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table></div>
    </div></div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
