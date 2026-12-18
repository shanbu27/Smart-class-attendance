<?php
require_once __DIR__ . '/../includes/auth.php';
$user = requireRole('teacher');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('teacher/dashboard.php');
}
verifyCsrf();

$sessionId = (int)($_POST['session_id'] ?? 0);
$pdo = getDB();

$stmt = $pdo->prepare('
    SELECT s.id, s.course_id FROM attendance_sessions s
    JOIN teachers t ON t.id = s.teacher_id
    WHERE s.id = ? AND t.user_id = ?
');
$stmt->execute([$sessionId, $user['id']]);
$ses = $stmt->fetch();

if ($ses) {
    closeSessionAndMarkAbsent($pdo, (int)$ses['id'], (int)$ses['course_id']);
    setFlash('success', 'Session closed. Enrolled students who did not scan were marked Absent.');
} else {
    setFlash('danger', 'Session not found.');
}

redirect('teacher/live_session.php?id=' . $sessionId);
