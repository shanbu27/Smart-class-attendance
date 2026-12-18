<?php
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole('teacher');
$pdo = getDB();

$tStmt = $pdo->prepare('SELECT id FROM teachers WHERE user_id = ?');
$tStmt->execute([$user['id']]);
$teacherId = (int)$tStmt->fetchColumn();

$stmt = $pdo->prepare('
    SELECT c.*, d.name AS dept_name,
           (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count
    FROM courses c
    JOIN departments d ON d.id = c.department_id
    WHERE c.teacher_id = ?
    ORDER BY c.course_code
');
$stmt->execute([$teacherId]);
$courses = $stmt->fetchAll();

$pageTitle = 'My Courses';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card"><div class="card-body">
  <div class="table-responsive"><table class="table table-hover align-middle">
    <thead><tr><th>Code</th><th>Course Title</th><th>Department</th><th>Credits</th><th>Enrolled</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($courses as $c): ?>
      <tr>
        <td><strong><?= e($c['course_code']) ?></strong></td>
        <td><?= e($c['title']) ?></td>
        <td><?= e($c['dept_name']) ?></td>
        <td><?= (int)$c['credit_hours'] ?></td>
        <td><?= (int)$c['student_count'] ?></td>
        <td class="text-end">
          <a href="<?= e(BASE_URL) ?>/teacher/start_session.php?course_id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-primary">Start QR Session</a>
          <a href="<?= e(BASE_URL) ?>/teacher/manual_attendance.php?course_id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-secondary">Manual</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
