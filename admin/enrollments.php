<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $sid = (int)($_POST['student_id'] ?? 0);
            $cid = (int)($_POST['course_id'] ?? 0);
            $pdo->prepare('INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)')->execute([$sid, $cid]);
            setFlash('success', 'Student enrolled.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('DELETE FROM enrollments WHERE id = ?')->execute([$id]);
            setFlash('success', 'Enrollment removed.');
        }
    } catch (PDOException $ex) {
        setFlash('danger', 'Student is already enrolled in this course.');
    }
    redirect('admin/enrollments.php');
}

$students = $pdo->query('SELECT s.id, s.student_no, u.full_name FROM students s JOIN users u ON u.id = s.user_id ORDER BY u.full_name')->fetchAll();
$courses = $pdo->query('SELECT id, course_code, title FROM courses ORDER BY course_code')->fetchAll();

$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;
$where = $q ? 'WHERE u.full_name LIKE ? OR s.student_no LIKE ? OR c.course_code LIKE ?' : '';
$params = $q ? ["%$q%", "%$q%", "%$q%"] : [];

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments e JOIN students s ON s.id = e.student_id JOIN users u ON u.id = s.user_id JOIN courses c ON c.id = e.course_id $where");
$totalStmt->execute($params);
$total = (int)$totalStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$stmt = $pdo->prepare("SELECT e.id, e.enrolled_at, s.student_no, u.full_name, c.course_code, c.title FROM enrollments e JOIN students s ON s.id = e.student_id JOIN users u ON u.id = s.user_id JOIN courses c ON c.id = e.course_id $where ORDER BY e.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Manage Enrollments';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card"><div class="card-body">
  <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="get">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Search student or course..." value="<?= e($q) ?>">
      <button class="btn btn-sm btn-outline-secondary" type="submit">Search</button>
    </form>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg"></i> Enroll Student</button>
  </div>
  <div class="table-responsive"><table class="table table-hover align-middle">
    <thead><tr><th>Student No</th><th>Student Name</th><th>Course</th><th>Enrolled At</th><th class="text-end">Action</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="5" class="text-center text-muted">No enrollments found.</td></tr>
    <?php else: foreach ($rows as $r): ?>
      <tr>
        <td><strong><?= e($r['student_no']) ?></strong></td>
        <td><?= e($r['full_name']) ?></td>
        <td><?= e($r['course_code']) ?> — <?= e($r['title']) ?></td>
        <td class="small text-muted"><?= e($r['enrolled_at']) ?></td>
        <td class="text-end">
          <form method="post" class="d-inline" onsubmit="return confirm('Remove enrollment?')">
            <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
          </form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table></div>
  <?php if ($pages > 1): ?>
  <nav><ul class="pagination pagination-sm mb-0">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
      <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($q) ?>"><?= $i ?></a></li>
    <?php endfor; ?>
  </ul></nav>
  <?php endif; ?>
</div></div>

<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrfField() ?><input type="hidden" name="action" value="add">
  <div class="modal-header"><h5 class="modal-title">Enroll Student</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="mb-3"><label class="form-label">Student</label><select name="student_id" class="form-select" required>
      <?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['student_no']) ?> — <?= e($s['full_name']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="mb-3"><label class="form-label">Course</label><select name="course_id" class="form-select" required>
      <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['course_code']) ?> — <?= e($c['title']) ?></option><?php endforeach; ?>
    </select></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Enroll</button></div>
</form></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
