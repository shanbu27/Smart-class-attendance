<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('admin');
$pdo = getDB();
closeExpiredSessions($pdo);

$totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalTeachers = (int)$pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$totalCourses  = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$todayPresent  = (int)$pdo->query("SELECT COUNT(*) FROM attendance_records WHERE DATE(marked_at) = CURDATE() AND status IN ('Present','Late')")->fetchColumn();

// Low attendance (< 75%)
$lowStmt = $pdo->query("
    SELECT u.full_name, s.student_no, c.course_code,
           COUNT(ar.id) AS total_sessions,
           SUM(CASE WHEN ar.status IN ('Present','Late') THEN 1 ELSE 0 END) AS attended
    FROM enrollments e
    JOIN students s ON s.id = e.student_id
    JOIN users u ON u.id = s.user_id
    JOIN courses c ON c.id = e.course_id
    JOIN attendance_sessions ses ON ses.course_id = c.id AND ses.status = 'closed'
    LEFT JOIN attendance_records ar ON ar.session_id = ses.id AND ar.student_id = s.id
    GROUP BY s.id, c.id
    HAVING COUNT(ar.id) > 0
       AND (SUM(CASE WHEN ar.status IN ('Present','Late') THEN 1 ELSE 0 END) / COUNT(ar.id) * 100) < " . LOW_ATTENDANCE_PERCENT . "
    ORDER BY (SUM(CASE WHEN ar.status IN ('Present','Late') THEN 1 ELSE 0 END) / COUNT(ar.id)) ASC
    LIMIT 10
");
$lowAlerts = $lowStmt->fetchAll();

// Chart data: last 7 days attendance
$chartRows = $pdo->query("
    SELECT DATE(marked_at) AS d,
           SUM(CASE WHEN status IN ('Present','Late') THEN 1 ELSE 0 END) AS present_cnt,
           SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS absent_cnt
    FROM attendance_records
    WHERE marked_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(marked_at)
    ORDER BY d ASC
")->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="card stat-card"><div class="card-body">
      <div class="text-muted small">Total Students</div>
      <div class="fs-2 fw-bold text-primary"><?= $totalStudents ?></div>
    </div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card stat-card"><div class="card-body">
      <div class="text-muted small">Total Courses</div>
      <div class="fs-2 fw-bold text-success"><?= $totalCourses ?></div>
    </div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card stat-card"><div class="card-body">
      <div class="text-muted small">Total Teachers</div>
      <div class="fs-2 fw-bold text-info"><?= $totalTeachers ?></div>
    </div></div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card stat-card"><div class="card-body">
      <div class="text-muted small">Today's Attendance</div>
      <div class="fs-2 fw-bold text-warning"><?= $todayPresent ?></div>
    </div></div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card stat-card h-100">
      <div class="card-body">
        <h5 class="card-title mb-3">Attendance (Last 7 Days)</h5>
        <canvas id="attChart" height="140"></canvas>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card stat-card h-100">
      <div class="card-body">
        <h5 class="card-title mb-3 text-danger"><i class="bi bi-exclamation-triangle"></i> Low Attendance (&lt; <?= LOW_ATTENDANCE_PERCENT ?>%)</h5>
        <?php if (!$lowAlerts): ?>
          <p class="text-muted small mb-0">No low-attendance alerts right now.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead><tr><th>Student</th><th>Course</th><th>Rate</th></tr></thead>
              <tbody>
              <?php foreach ($lowAlerts as $a):
                $pct = round(($a['attended'] / $a['total_sessions']) * 100, 1);
              ?>
                <tr>
                  <td><?= e($a['full_name']) ?><br><small class="text-muted"><?= e($a['student_no']) ?></small></td>
                  <td><?= e($a['course_code']) ?></td>
                  <td><span class="badge bg-danger"><?= $pct ?>%</span></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const rows = <?= json_encode($chartRows) ?>;
new Chart(document.getElementById('attChart'), {
  type: 'bar',
  data: {
    labels: rows.length ? rows.map(r => r.d) : ['No data yet'],
    datasets: [
      { label: 'Present / Late', data: rows.map(r => Number(r.present_cnt)), backgroundColor: '#198754' },
      { label: 'Absent', data: rows.map(r => Number(r.absent_cnt)), backgroundColor: '#dc3545' }
    ]
  },
  options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
