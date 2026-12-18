<?php
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole('teacher');
$pdo = getDB();

$tStmt = $pdo->prepare('SELECT id FROM teachers WHERE user_id = ?');
$tStmt->execute([$user['id']]);
$teacherId = (int)$tStmt->fetchColumn();

$sessions = $pdo->prepare('
    SELECT s.id, s.started_at, s.session_title, c.id AS course_id, c.course_code
    FROM attendance_sessions s
    JOIN courses c ON c.id = s.course_id
    WHERE s.teacher_id = ?
    ORDER BY s.id DESC
    LIMIT 30
');
$sessions->execute([$teacherId]);
$sessionList = $sessions->fetchAll();

$sessionId = (int)($_GET['session_id'] ?? ($sessionList[0]['id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sessionId) {
    verifyCsrf();
    $statuses = $_POST['status'] ?? [];
    $stmt = $pdo->prepare('
        INSERT INTO attendance_records (session_id, student_id, status, marked_at, marked_by)
        VALUES (?, ?, ?, NOW(), "manual")
        ON DUPLICATE KEY UPDATE status = VALUES(status), marked_by = "manual"
    ');
    foreach ($statuses as $sid => $st) {
        if (in_array($st, ['Present', 'Absent', 'Late'], true)) {
            $stmt->execute([$sessionId, (int)$sid, $st]);
        }
    }
    setFlash('success', 'Attendance records updated.');
    redirect('teacher/manual_attendance.php?session_id=' . $sessionId);
}

$students = [];
if ($sessionId) {
    $stStmt = $pdo->prepare('
        SELECT st.id AS student_id, st.student_no, u.full_name, ar.status
        FROM attendance_sessions ses
        JOIN enrollments e ON e.course_id = ses.course_id
        JOIN students st ON st.id = e.student_id
        JOIN users u ON u.id = st.user_id
        LEFT JOIN attendance_records ar ON ar.session_id = ses.id AND ar.student_id = st.id
        WHERE ses.id = ? AND ses.teacher_id = ?
        ORDER BY u.full_name
    ');
    $stStmt->execute([$sessionId, $teacherId]);
    $students = $stStmt->fetchAll();
}

$pageTitle = 'Manual Attendance';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card"><div class="card-body">
  <form method="get" class="row g-2 align-items-end mb-4">
    <div class="col-md-6">
      <label class="form-label">Select Session</label>
      <select name="session_id" class="form-select" onchange="this.form.submit()">
        <?php foreach ($sessionList as $s): ?>
          <option value="<?= (int)$s['id'] ?>" <?= $sessionId === (int)$s['id'] ? 'selected' : '' ?>>
            <?= e($s['course_code']) ?> — <?= e($s['session_title']) ?> (<?= e($s['started_at']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>

  <?php if (!$students): ?>
    <p class="text-muted mb-0">No session or enrolled students found.</p>
  <?php else: ?>
    <form method="post">
      <?= csrfField() ?>
      <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Student No</th><th>Name</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($students as $st): $cur = $st['status'] ?? 'Absent'; ?>
          <tr>
            <td><strong><?= e($st['student_no']) ?></strong></td>
            <td><?= e($st['full_name']) ?></td>
            <td>
              <select name="status[<?= (int)$st['student_id'] ?>]" class="form-select form-select-sm" style="max-width:150px">
                <?php foreach (['Present', 'Late', 'Absent'] as $opt): ?>
                  <option value="<?= $opt ?>" <?= $cur === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                <?php endforeach; ?>
              </select>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <button type="submit" class="btn btn-primary">Save Attendance</button>
    </form>
  <?php endif; ?>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
