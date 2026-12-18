<?php
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole('teacher');
$pdo = getDB();
closeExpiredSessions($pdo);

$tStmt = $pdo->prepare('SELECT id FROM teachers WHERE user_id = ?');
$tStmt->execute([$user['id']]);
$teacherId = (int)$tStmt->fetchColumn();

$cStmt = $pdo->prepare('SELECT id, course_code, title FROM courses WHERE teacher_id = ? ORDER BY course_code');
$cStmt->execute([$teacherId]);
$courses = $cStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $courseId = (int)($_POST['course_id'] ?? 0);
    $title = trim($_POST['session_title'] ?? '');
    $duration = max(1, min(120, (int)($_POST['duration_minutes'] ?? DEFAULT_SESSION_MINUTES)));

    // Verify course belongs to this teacher
    $chk = $pdo->prepare('SELECT id FROM courses WHERE id = ? AND teacher_id = ?');
    $chk->execute([$courseId, $teacherId]);
    if (!$chk->fetch()) {
        setFlash('danger', 'Invalid course selected.');
        redirect('teacher/start_session.php');
    }

    $token = bin2hex(random_bytes(16));
    $ins = $pdo->prepare('
        INSERT INTO attendance_sessions
          (course_id, teacher_id, session_title, current_token, token_expires_at, started_at, expires_at, status)
        VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND), NOW(), DATE_ADD(NOW(), INTERVAL ? MINUTE), "active")
    ');
    $ins->execute([$courseId, $teacherId, $title ?: 'Lecture Session', $token, QR_TOKEN_GRACE_SECONDS, $duration]);
    $sessionId = (int)$pdo->lastInsertId();

    redirect('teacher/live_session.php?id=' . $sessionId);
}

$selectedCourse = (int)($_GET['course_id'] ?? 0);
$pageTitle = 'Start Attendance Session';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card" style="max-width: 560px;">
  <div class="card-body">
    <h5 class="card-title mb-3">Start New QR Attendance Session</h5>
    <form method="post">
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label">Course</label>
        <select name="course_id" class="form-select" required>
          <?php foreach ($courses as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $selectedCourse === (int)$c['id'] ? 'selected' : '' ?>>
              <?= e($c['course_code']) ?> — <?= e($c['title']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label">Session Title (optional)</label>
        <input type="text" name="session_title" class="form-control" placeholder="e.g. Week 5 Lecture">
      </div>
      <div class="mb-3">
        <label class="form-label">Session Duration (minutes)</label>
        <input type="number" name="duration_minutes" class="form-control" value="<?= DEFAULT_SESSION_MINUTES ?>" min="1" max="120" required>
      </div>
      <button type="submit" class="btn btn-primary w-100"><i class="bi bi-qr-code"></i> Generate QR &amp; Start Session</button>
    </form>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
