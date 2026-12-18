<?php
require_once __DIR__ . '/includes/auth.php';
$user = requireLogin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        if (strlen($fullName) < 2) {
            setFlash('danger', 'Full name must be at least 2 characters.');
        } else {
            $pdo->prepare('UPDATE users SET full_name = ? WHERE id = ?')->execute([$fullName, $user['id']]);
            $_SESSION['user']['full_name'] = $fullName;
            setFlash('success', 'Profile updated.');
        }
        redirect('profile.php');
    }

    if ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($current, (string)$hash)) {
            setFlash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 6) {
            setFlash('danger', 'New password must be at least 6 characters.');
        } elseif ($new !== $confirm) {
            setFlash('danger', 'New passwords do not match.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            setFlash('success', 'Password changed successfully.');
        }
        redirect('profile.php');
    }
}

$pageTitle = 'My Profile';
require_once __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-md-6">
    <div class="card stat-card">
      <div class="card-body">
        <h5 class="card-title mb-3">Profile Details</h5>
        <form method="post">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="profile">
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
          </div>
          <div class="mb-3">
            <label class="form-label">Role</label>
            <input type="text" class="form-control text-uppercase" value="<?= e($user['role']) ?>" disabled>
          </div>
          <button type="submit" class="btn btn-primary">Save Profile</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card stat-card">
      <div class="card-body">
        <h5 class="card-title mb-3">Change Password</h5>
        <form method="post">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="password">
          <div class="mb-3">
            <label class="form-label">Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">New Password (min 6 chars)</label>
            <input type="password" name="new_password" class="form-control" minlength="6" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" minlength="6" required>
          </div>
          <button type="submit" class="btn btn-warning">Update Password</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
