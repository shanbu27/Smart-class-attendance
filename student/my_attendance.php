<?php
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole('student');
$pdo = getDB();
closeExpiredSessions($pdo);

$stStmt = $pdo->prepare('SELECT id FROM students WHERE user_id = ?');
$stStmt->execute([$user['id']]);
$studentId = (int)$stStmt->fetchColumn();

$summary = $pdo->prepare('
    SELECT c.course_code, c.title,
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
$summary->execute([$studentId]);
$courseStats = $summary->fetchAll();

$history = $pdo->prepare('
    SELECT c.course_code, c.title, ses.session_title, ar.status, ar.marked_at
    FROM attendance_records ar
    JOIN attendance_sessions ses ON ses.id = ar.session_id
    JOIN courses c ON c.id = ses.course_id
    WHERE ar.student_id = ?
    ORDER BY ar.marked_at DESC
    LIMIT 100
');
$history->execute([$studentId]);
$records = $history->fetchAll();

$pageTitle = 'My Attendance History';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card mb-4"><div class="card-body">
  <h5 class="card-title mb-3">Attendance Percentage by Course</h5>
  <div class="table-responsive"><table class="table table-sm align-middle">
    <thead><tr><th>Course</th><th>Attended</th><th>Total Sessions</th><th>Percentage</th></tr></thead>
    <tbody>
    <?php foreach ($courseStats as $cs):
      $tot = (int)$cs['total_sessions'];
      $att = (int)$cs['attended'];
      $pct = $tot > 0 ? round(($att / $tot) * 100, 1) : 100;
      $low = $tot > 0 && $pct < LOW_ATTENDANCE_PERCENT;
    ?>
      <tr class="<?= $low ? 'table-danger' : '' ?>">
        <td><strong><?= e($cs['course_code']) ?></strong> — <?= e($cs['title']) ?></td>
        <td><?= $att ?></td>
        <td><?= $tot ?></td>
        <td><span class="badge bg-<?= $low ? 'danger' : 'success' ?>"><?= $pct ?>%</span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>

<div class="card stat-card"><div class="card-body">
  <h5 class="card-title mb-3">Recent Attendance Records</h5>
  <div class="table-responsive"><table class="table table-hover align-middle">
    <thead><tr><th>Course</th><th>Session</th><th>Date &amp; Time</th><th>Status</th></tr></thead>
    <tbody>
    <?php if (!$records): ?>
      <tr><td colspan="4" class="text-center text-muted">No attendance records yet.</td></tr>
    <?php else: foreach ($records as $r): ?>
      <tr>
        <td><strong><?= e($r['course_code']) ?></strong></td>
        <td><?= e($r['session_title']) ?></td>
        <td class="small text-muted"><?= e($r['marked_at']) ?></td>
        <td><span class="badge bg-<?= $r['status'] === 'Present' ? 'success' : ($r['status'] === 'Late' ? 'warning text-dark' : 'danger') ?>"><?= e($r['status']) ?></span></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
