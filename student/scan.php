<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('student');

$pageTitle = 'Scan QR Code';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card stat-card mx-auto" style="max-width: 480px;">
  <div class="card-body text-center">
    <h5 class="card-title mb-2">Scan Classroom QR</h5>
    <p class="text-muted small mb-3">Point your phone camera at the QR code on the projector.</p>

    <div id="reader" class="mb-3 rounded overflow-hidden"></div>
    <div id="scanStatus" class="alert d-none"></div>

    <div class="input-group input-group-sm mt-3">
      <input type="text" id="manualToken" class="form-control" placeholder="Or paste token / URL">
      <button class="btn btn-primary" id="manualBtn" type="button">Submit</button>
    </div>
  </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
const gpsEnabled = <?= GPS_ENABLED ? 'true' : 'false' ?>;
let busy = false;

function extractToken(text) {
  try {
    const u = new URL(text);
    return u.searchParams.get('token') || text;
  } catch {
    return text.trim();
  }
}

function showMsg(ok, msg) {
  const box = document.getElementById('scanStatus');
  box.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger');
  box.textContent = msg;
  box.classList.remove('d-none');
}

async function submitToken(rawText) {
  if (busy) return;
  busy = true;
  const token = extractToken(rawText);
  let lat = null, lng = null;

  if (gpsEnabled && navigator.geolocation) {
    try {
      const pos = await new Promise((res, rej) => navigator.geolocation.getCurrentPosition(res, rej, { timeout: 8000 }));
      lat = pos.coords.latitude;
      lng = pos.coords.longitude;
    } catch {
      showMsg(false, 'Location permission is required.');
      busy = false;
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
    showMsg(data.ok, data.message);
  } catch (e) {
    showMsg(false, 'Network error. Please try again.');
  } finally {
    setTimeout(() => { busy = false; }, 2500);
  }
}

document.getElementById('manualBtn').addEventListener('click', () => {
  const val = document.getElementById('manualToken').value.trim();
  if (val) submitToken(val);
});

const scanner = new Html5Qrcode('reader');
scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, decoded => {
  submitToken(decoded);
}).catch(err => {
  showMsg(false, 'Camera unavailable (HTTPS or localhost required). You can paste the token below.');
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
