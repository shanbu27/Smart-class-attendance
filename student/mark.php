<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('student');

$token = trim($_GET['token'] ?? '');
$pageTitle = 'Mark Attendance';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card mx-auto text-center" style="max-width: 480px;">
  <div class="card-body py-4">
    <div id="statusBox">
      <div class="spinner-border text-primary mb-3" role="status"></div>
      <h5>Verifying QR Token...</h5>
    </div>
    <div class="mt-3">
      <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="btn btn-outline-primary btn-sm">Back to Dashboard</a>
      <a href="<?= e(BASE_URL) ?>/student/my_attendance.php" class="btn btn-outline-secondary btn-sm">My Attendance</a>
    </div>
  </div>
</div>

<script>
const token = <?= json_encode($token) ?>;
const gpsEnabled = <?= GPS_ENABLED ? 'true' : 'false' ?>;

async function mark() {
  const box = document.getElementById('statusBox');
  let lat = null, lng = null;
  if (gpsEnabled && navigator.geolocation) {
    try {
      const pos = await new Promise((res, rej) => navigator.geolocation.getCurrentPosition(res, rej, { timeout: 8000 }));
      lat = pos.coords.latitude;
      lng = pos.coords.longitude;
    } catch {
      box.innerHTML = '<div class="alert alert-danger mb-0">Location permission is required.</div>';
      return;
    }
  }
  try {
    const res = await fetch('<?= e(BASE_URL) ?>/api/mark_attendance.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token, lat, lng })
    });
    const data = await res.json();
    box.innerHTML = `<div class="alert alert-${data.ok ? 'success' : 'danger'} mb-0">${data.message}</div>`;
  } catch {
    box.innerHTML = '<div class="alert alert-danger mb-0">Network error while marking attendance.</div>';
  }
}
mark();
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
