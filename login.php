<?php
require_once __DIR__ . '/includes/auth.php';

if (currentUser()) {
    redirect(roleHome(currentUser()['role']));
}

$error = '';
$returnUrl = $_GET['return'] ?? $_POST['return'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $u = $stmt->fetch();

        if ($u && $u['status'] === 'active' && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'        => (int)$u['id'],
                'full_name' => $u['full_name'],
                'email'     => $u['email'],
                'role'      => $u['role'],
            ];
            $_SESSION['last_activity'] = time();

            if ($returnUrl && str_starts_with($returnUrl, '/')) {
                header('Location: ' . $returnUrl);
                exit;
            }
            redirect(roleHome($u['role']));
        } else {
            $error = 'Invalid email, password, or inactive account.';
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
  <div class="card shadow-sm border-0" style="max-width: 420px; width: 100%;">
    <div class="card-body p-4">
      <div class="text-center mb-4">
        <i class="bi bi-qr-code-scan text-primary fs-1"></i>
        <h3 class="fw-bold mt-2 mb-1"><?= e(APP_NAME) ?></h3>
        <p class="text-muted small mb-0">Sign in with your university account</p>
      </div>

      <?php if ($flash = getFlash()): ?>
        <div class="alert alert-<?= e($flash['type']) ?> small"><?= e($flash['message']) ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger small"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? '') ?>" required autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Sign In</button>
      </form>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
