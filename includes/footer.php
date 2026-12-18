<?php
$user = currentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
if ($user):
?>
    </main>
  </div>
</div>

<?php if ($user['role'] === 'student'): ?>
<nav class="student-bottom-nav d-lg-none">
  <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
    <i class="bi bi-house fs-5"></i><span>Home</span>
  </a>
  <a href="<?= e(BASE_URL) ?>/student/scan.php" class="<?= $currentPage === 'scan.php' ? 'active' : '' ?>">
    <i class="bi bi-qr-code-scan fs-5"></i><span>Scan QR</span>
  </a>
  <a href="<?= e(BASE_URL) ?>/student/my_attendance.php" class="<?= $currentPage === 'my_attendance.php' ? 'active' : '' ?>">
    <i class="bi bi-calendar-check fs-5"></i><span>History</span>
  </a>
  <a href="<?= e(BASE_URL) ?>/profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">
    <i class="bi bi-person fs-5"></i><span>Profile</span>
  </a>
</nav>
<?php endif; ?>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>
