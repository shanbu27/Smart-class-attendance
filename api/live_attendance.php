<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$user = currentUser();
if (!$user || $user['role'] !== 'teacher') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$sessionId = (int)($_GET['session_id'] ?? 0);
$pdo = getDB();
closeExpiredSessions($pdo);

$stmt = $pdo->prepare('
    SELECT s.*, TIMESTAMPDIFF(SECOND, NOW(), s.expires_at) AS seconds_left
    FROM attendance_sessions s
    JOIN teachers t ON t.id = s.teacher_id
    WHERE s.id = ? AND t.user_id = ?
');
$stmt->execute([$sessionId, $user['id']]);
$ses = $stmt->fetch();

if (!$ses) {
    http_response_code(404);
    echo json_encode(['error' => 'Session not found']);
    exit;
}

$totalStmt = $pdo->prepare('SELECT COUNT(*) FROM enrollments WHERE course_id = ?');
$totalStmt->execute([$ses['course_id']]);
$totalEnrolled = (int)$totalStmt->fetchColumn();

$recStmt = $pdo->prepare("
    SELECT st.student_no, u.full_name, ar.status, DATE_FORMAT(ar.marked_at, '%H:%i:%s') AS marked_time
    FROM attendance_records ar
    JOIN students st ON st.id = ar.student_id
    JOIN users u ON u.id = st.user_id
    WHERE ar.session_id = ?
    ORDER BY ar.marked_at DESC
");
$recStmt->execute([$sessionId]);
$records = $recStmt->fetchAll();

$presentCount = 0;
foreach ($records as $r) {
    if (in_array($r['status'], ['Present', 'Late'], true)) {
        $presentCount++;
    }
}

echo json_encode([
    'status'         => $ses['status'],
    'seconds_left'   => max(0, (int)$ses['seconds_left']),
    'present_count'  => $presentCount,
    'total_enrolled' => $totalEnrolled,
    'records'        => $records,
]);
