<?php
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole('teacher');
$pdo = getDB();
closeExpiredSessions($pdo);

$sessionId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT s.*, c.course_code, c.title
    FROM attendance_sessions s
    JOIN courses c ON c.id = s.course_id
    JOIN teachers t ON t.id = s.teacher_id
    WHERE s.id = ? AND t.user_id = ?
');
$stmt->execute([$sessionId, $user['id']]);
$ses = $stmt->fetch();

if (!$ses) {
    setFlash('danger', 'Attendance session not found.');
    redirect('teacher/dashboard.php');
}

$initialUrl = BASE_URL . '/student/mark.php?token=' . $ses['current_token'];
$pageTitle = 'Live QR Session — ' . $ses['course_code'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="card stat-card text-center">
      <div class="card-body">
        <h5 class="mb-1"><?= e($ses['course_code']) ?> — <?= e($ses['title']) ?></h5>
        <p class="text-muted small mb-3"><?= e($ses['session_title']) ?></p>

        <?php if ($ses['status'] === 'active'): ?>
          <div class="qr-box mb-3">
            <div id="qrcode"></div>
          </div>
          <div class="mb-2">
            <span class="badge bg-success fs-6" id="timerBadge">Active</span>
          </div>
          <p class="text-muted small mb-3">
            QR code rotates automatically every <?= QR_ROTATE_SECONDS ?> seconds to prevent screenshot sharing.
          </p>
          <form method="post" action="<?= e(BASE_URL) ?>/api/close_session.php" onsubmit="return confirm('Close session now? Absent students will be marked automatically.')">
            <?= csrfField() ?>
            <input type="hidden" name="session_id" value="<?= (int)$ses['id'] ?>">
            <button type="submit" class="btn btn-danger"><i class="bi bi-stop-circle"></i> Close Session Early</button>
          </form>
        <?php else: ?>
          <div class="alert alert-secondary mb-0">This session is <strong>closed</strong>.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card stat-card h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="card-title mb-0">Live Attendance</h5>
          <span class="badge bg-primary fs-6" id="counterBadge">0 / 0 present</span>
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle">
            <thead><tr><th>Student No</th><th>Name</th><th>Time</th><th>Status</th></tr></thead>
            <tbody id="liveBody"><tr><td colspan="4" class="text-center text-muted">Loading...</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const sessionId = <?= (int)$ses['id'] ?>;
const isActive = <?= $ses['status'] === 'active' ? 'true' : 'false' ?>;
const rotateMs = <?= QR_ROTATE_SECONDS * 1000 ?>;
let qr = null;

function drawQR(url) {
  const el = document.getElementById('qrcode');
  if (!el) return;
  el.innerHTML = '';
  qr = new QRCode(el, { text: url, width: 240, height: 240 });
}

async function rotateToken() {
  if (!isActive) return;
  try {
    const res = await fetch('<?= e(BASE_URL) ?>/api/generate_token.php?session_id=' + sessionId);
    const data = await res.json();
    if (data.status === 'active' && data.url) {
      drawQR(data.url);
    } else {
      location.reload();
    }
  } catch (e) { console.error(e); }
}

async function refreshLive() {
  try {
    const res = await fetch('<?= e(BASE_URL) ?>/api/live_attendance.php?session_id=' + sessionId);
    const data = await res.json();
    document.getElementById('counterBadge').textContent = `${data.present_count} / ${data.total_enrolled} present`;
    const timer = document.getElementById('timerBadge');
    if (timer) {
      const m = Math.floor(data.seconds_left / 60), s = data.seconds_left % 60;
      timer.textContent = data.status === 'active' ? `Expires in ${m}:${String(s).padStart(2, '0')}` : 'Closed';
    }
    const body = document.getElementById('liveBody');
    body.innerHTML = data.records.length
      ? data.records.map(r => `<tr>
          <td><strong>${r.student_no}</strong></td>
          <td>${r.full_name}</td>
          <td class="small text-muted">${r.marked_time}</td>
          <td><span class="badge bg-${r.status === 'Present' ? 'success' : (r.status === 'Late' ? 'warning text-dark' : 'danger')}">${r.status}</span></td>
        </tr>`).join('')
      : '<tr><td colspan="4" class="text-center text-muted">Waiting for students to scan...</td></tr>';
  } catch (e) { console.error(e); }
}

if (isActive) {
  drawQR(<?= json_encode($initialUrl) ?>);
  setInterval(rotateToken, rotateMs);
}
refreshLive();
setInterval(refreshLive, 5000);
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
