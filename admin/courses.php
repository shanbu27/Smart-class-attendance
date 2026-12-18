<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $code = strtoupper(trim($_POST['course_code'] ?? ''));
    $title = trim($_POST['title'] ?? '');
    $deptId = (int)($_POST['department_id'] ?? 0);
    $teacherId = (int)($_POST['teacher_id'] ?? 0);
    $credits = max(1, min(6, (int)($_POST['credit_hours'] ?? 3)));

    try {
        if ($action === 'add') {
            $pdo->prepare('INSERT INTO courses (department_id, teacher_id, course_code, title, credit_hours) VALUES (?, ?, ?, ?, ?)')
                ->execute([$deptId, $teacherId, $code, $title, $credits]);
            setFlash('success', 'Course added.');
        } elseif ($action === 'edit') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('UPDATE courses SET department_id = ?, teacher_id = ?, course_code = ?, title = ?, credit_hours = ? WHERE id = ?')
                ->execute([$deptId, $teacherId, $code, $title, $credits, $id]);
            setFlash('success', 'Course updated.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('DELETE FROM courses WHERE id = ?')->execute([$id]);
            setFlash('success', 'Course deleted.');
        }
    } catch (PDOException $ex) {
        setFlash('danger', 'Error: ' . ($ex->getCode() === '23000' ? 'Course code already exists.' : $ex->getMessage()));
    }
    redirect('admin/courses.php');
}

$depts = $pdo->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$teachers = $pdo->query('SELECT t.id, u.full_name FROM teachers t JOIN users u ON u.id = t.user_id ORDER BY u.full_name')->fetchAll();

$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$where = $q ? 'WHERE c.course_code LIKE ? OR c.title LIKE ? OR u.full_name LIKE ?' : '';
$params = $q ? ["%$q%", "%$q%", "%$q%"] : [];

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM courses c JOIN teachers t ON t.id = c.teacher_id JOIN users u ON u.id = t.user_id $where");
$totalStmt->execute($params);
$total = (int)$totalStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$stmt = $pdo->prepare("SELECT c.*, d.name AS dept_name, u.full_name AS teacher_name FROM courses c JOIN departments d ON d.id = c.department_id JOIN teachers t ON t.id = c.teacher_id JOIN users u ON u.id = t.user_id $where ORDER BY c.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Manage Courses';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card"><div class="card-body">
  <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="get">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Search code, title, teacher..." value="<?= e($q) ?>">
      <button class="btn btn-sm btn-outline-secondary" type="submit">Search</button>
    </form>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg"></i> Add Course</button>
  </div>
  <div class="table-responsive"><table class="table table-hover align-middle">
    <thead><tr><th>Code</th><th>Course Title</th><th>Department</th><th>Teacher</th><th>Credits</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="6" class="text-center text-muted">No courses found.</td></tr>
    <?php else: foreach ($rows as $r): ?>
      <tr>
        <td><strong><?= e($r['course_code']) ?></strong></td>
        <td><?= e($r['title']) ?></td>
        <td><?= e($r['dept_name']) ?></td>
        <td><?= e($r['teacher_name']) ?></td>
        <td><?= (int)$r['credit_hours'] ?></td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-primary" onclick='editCourse(<?= json_encode($r) ?>)'>Edit</button>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this course?')">
            <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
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
  <div class="modal-header"><h5 class="modal-title">Add Course</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="row g-2 mb-2">
      <div class="col"><label class="form-label">Course Code</label><input type="text" name="course_code" class="form-control" required></div>
      <div class="col"><label class="form-label">Credits</label><input type="number" name="credit_hours" class="form-control" value="3" min="1" max="6"></div>
    </div>
    <div class="mb-2"><label class="form-label">Title</label><input type="text" name="title" class="form-control" required></div>
    <div class="mb-2"><label class="form-label">Department</label><select name="department_id" class="form-select" required>
      <?php foreach ($depts as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="mb-2"><label class="form-label">Teacher</label><select name="teacher_id" class="form-select" required>
      <?php foreach ($teachers as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['full_name']) ?></option><?php endforeach; ?>
    </select></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
</form></div></div>

<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrfField() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="eId">
  <div class="modal-header"><h5 class="modal-title">Edit Course</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="row g-2 mb-2">
      <div class="col"><label class="form-label">Course Code</label><input type="text" name="course_code" id="eCode" class="form-control" required></div>
      <div class="col"><label class="form-label">Credits</label><input type="number" name="credit_hours" id="eCred" class="form-control" min="1" max="6"></div>
    </div>
    <div class="mb-2"><label class="form-label">Title</label><input type="text" name="title" id="eTitle" class="form-control" required></div>
    <div class="mb-2"><label class="form-label">Department</label><select name="department_id" id="eDept" class="form-select" required>
      <?php foreach ($depts as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="mb-2"><label class="form-label">Teacher</label><select name="teacher_id" id="eTeacher" class="form-select" required>
      <?php foreach ($teachers as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['full_name']) ?></option><?php endforeach; ?>
    </select></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Update</button></div>
</form></div></div>

<script>
function editCourse(r) {
  document.getElementById('eId').value = r.id;
  document.getElementById('eCode').value = r.course_code;
  document.getElementById('eCred').value = r.credit_hours;
  document.getElementById('eTitle').value = r.title;
  document.getElementById('eDept').value = r.department_id;
  document.getElementById('eTeacher').value = r.teacher_id;
  new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
