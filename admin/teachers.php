<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $empNo = trim($_POST['employee_no'] ?? '');
    $deptId = (int)($_POST['department_id'] ?? 0);
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        if ($action === 'add') {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, "teacher")')
                ->execute([$fullName, $email, password_hash($password ?: 'teacher123', PASSWORD_DEFAULT)]);
            $uid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO teachers (user_id, department_id, employee_no, phone) VALUES (?, ?, ?, ?)')
                ->execute([$uid, $deptId, $empNo, $phone]);
            $pdo->commit();
            setFlash('success', 'Teacher added.');
        } elseif ($action === 'edit') {
            $tid = (int)($_POST['id'] ?? 0);
            $uid = (int)($_POST['user_id'] ?? 0);
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET full_name = ?, email = ? WHERE id = ?')->execute([$fullName, $email, $uid]);
            if ($password !== '') {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $uid]);
            }
            $pdo->prepare('UPDATE teachers SET department_id = ?, employee_no = ?, phone = ? WHERE id = ?')
                ->execute([$deptId, $empNo, $phone, $tid]);
            $pdo->commit();
            setFlash('success', 'Teacher updated.');
        } elseif ($action === 'delete') {
            $uid = (int)($_POST['user_id'] ?? 0);
            $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "teacher"')->execute([$uid]);
            setFlash('success', 'Teacher deleted.');
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        setFlash('danger', 'Error: ' . ($ex->getCode() === '23000' ? 'Email or Employee No already exists, or teacher has courses.' : $ex->getMessage()));
    }
    redirect('admin/teachers.php');
}

$depts = $pdo->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;
$where = $q ? 'WHERE u.full_name LIKE ? OR u.email LIKE ? OR t.employee_no LIKE ?' : '';
$params = $q ? ["%$q%", "%$q%", "%$q%"] : [];

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM teachers t JOIN users u ON u.id = t.user_id $where");
$totalStmt->execute($params);
$total = (int)$totalStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$stmt = $pdo->prepare("SELECT t.*, u.full_name, u.email, d.name AS dept_name FROM teachers t JOIN users u ON u.id = t.user_id JOIN departments d ON d.id = t.department_id $where ORDER BY t.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Manage Teachers';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card"><div class="card-body">
  <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <form class="d-flex gap-2" method="get">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Search name, email, ID..." value="<?= e($q) ?>">
      <button class="btn btn-sm btn-outline-secondary" type="submit">Search</button>
    </form>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg"></i> Add Teacher</button>
  </div>
  <div class="table-responsive"><table class="table table-hover align-middle">
    <thead><tr><th>Emp No</th><th>Name</th><th>Email</th><th>Department</th><th>Phone</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="6" class="text-center text-muted">No teachers found.</td></tr>
    <?php else: foreach ($rows as $r): ?>
      <tr>
        <td><strong><?= e($r['employee_no']) ?></strong></td>
        <td><?= e($r['full_name']) ?></td>
        <td><?= e($r['email']) ?></td>
        <td><?= e($r['dept_name']) ?></td>
        <td><?= e($r['phone']) ?></td>
        <td class="text-end">
          <button class="btn btn-sm btn-outline-primary" onclick='editTeacher(<?= json_encode($r) ?>)'>Edit</button>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this teacher?')">
            <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>">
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
  <div class="modal-header"><h5 class="modal-title">Add Teacher</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="mb-2"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" required></div>
    <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
    <div class="row g-2 mb-2">
      <div class="col"><label class="form-label">Employee No</label><input type="text" name="employee_no" class="form-control" required></div>
      <div class="col"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control"></div>
    </div>
    <div class="mb-2"><label class="form-label">Department</label><select name="department_id" class="form-select" required>
      <?php foreach ($depts as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="mb-2"><label class="form-label">Password (default: teacher123)</label><input type="password" name="password" class="form-control"></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
</form></div></div>

<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrfField() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="eId"><input type="hidden" name="user_id" id="eUid">
  <div class="modal-header"><h5 class="modal-title">Edit Teacher</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="mb-2"><label class="form-label">Full Name</label><input type="text" name="full_name" id="eName" class="form-control" required></div>
    <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" id="eEmail" class="form-control" required></div>
    <div class="row g-2 mb-2">
      <div class="col"><label class="form-label">Employee No</label><input type="text" name="employee_no" id="eEmp" class="form-control" required></div>
      <div class="col"><label class="form-label">Phone</label><input type="text" name="phone" id="ePhone" class="form-control"></div>
    </div>
    <div class="mb-2"><label class="form-label">Department</label><select name="department_id" id="eDept" class="form-select" required>
      <?php foreach ($depts as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="mb-2"><label class="form-label">New Password (leave blank to keep)</label><input type="password" name="password" class="form-control"></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Update</button></div>
</form></div></div>

<script>
function editTeacher(r) {
  document.getElementById('eId').value = r.id;
  document.getElementById('eUid').value = r.user_id;
  document.getElementById('eName').value = r.full_name;
  document.getElementById('eEmail').value = r.email;
  document.getElementById('eEmp').value = r.employee_no;
  document.getElementById('ePhone').value = r.phone || '';
  document.getElementById('eDept').value = r.department_id;
  new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
