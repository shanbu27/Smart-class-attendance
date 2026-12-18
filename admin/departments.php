<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $name = trim($_POST['name'] ?? '');

    try {
        if ($action === 'add') {
            $pdo->prepare('INSERT INTO departments (code, name) VALUES (?, ?)')->execute([$code, $name]);
            setFlash('success', 'Department added.');
        } elseif ($action === 'edit') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('UPDATE departments SET code = ?, name = ? WHERE id = ?')->execute([$code, $name, $id]);
            setFlash('success', 'Department updated.');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('DELETE FROM departments WHERE id = ?')->execute([$id]);
            setFlash('success', 'Department deleted.');
        }
    } catch (PDOException $ex) {
        setFlash('danger', 'Cannot complete action: ' . ($ex->getCode() === '23000' ? 'code already exists or department is in use.' : $ex->getMessage()));
    }
    redirect('admin/departments.php');
}

$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = $q ? 'WHERE code LIKE ? OR name LIKE ?' : '';
$params = $q ? ["%$q%", "%$q%"] : [];

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM departments $where");
$totalStmt->execute($params);
$total = (int)$totalStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$stmt = $pdo->prepare("SELECT * FROM departments $where ORDER BY id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Manage Departments';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card">
  <div class="card-body">
    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
      <form class="d-flex gap-2" method="get">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Search code or name..." value="<?= e($q) ?>">
        <button class="btn btn-sm btn-outline-secondary" type="submit">Search</button>
      </form>
      <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg"></i> Add Department</button>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead><tr><th>Code</th><th>Department Name</th><th>Created</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="4" class="text-center text-muted">No departments found.</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr>
            <td><strong><?= e($r['code']) ?></strong></td>
            <td><?= e($r['name']) ?></td>
            <td class="small text-muted"><?= e($r['created_at']) ?></td>
            <td class="text-end">
              <button class="btn btn-sm btn-outline-primary" onclick='editDept(<?= json_encode($r) ?>)'>Edit</button>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this department?')">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($pages > 1): ?>
    <nav><ul class="pagination pagination-sm mb-0">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($q) ?>"><?= $i ?></a></li>
      <?php endfor; ?>
    </ul></nav>
    <?php endif; ?>
  </div>
</div>

<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrfField() ?><input type="hidden" name="action" value="add">
  <div class="modal-header"><h5 class="modal-title">Add Department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="mb-3"><label class="form-label">Code</label><input type="text" name="code" class="form-control" required maxlength="20"></div>
    <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required maxlength="120"></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
</form></div></div>

<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
  <?= csrfField() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="id" id="eId">
  <div class="modal-header"><h5 class="modal-title">Edit Department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <div class="mb-3"><label class="form-label">Code</label><input type="text" name="code" id="eCode" class="form-control" required maxlength="20"></div>
    <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" id="eName" class="form-control" required maxlength="120"></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Update</button></div>
</form></div></div>

<script>
function editDept(r) {
  document.getElementById('eId').value = r.id;
  document.getElementById('eCode').value = r.code;
  document.getElementById('eName').value = r.name;
  new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
