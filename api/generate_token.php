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
    SELECT s.* FROM attendance_sessions s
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

if ($ses['status'] !== 'active') {
    echo json_encode(['status' => 'closed']);
    exit;
}

$newToken = bin2hex(random_bytes(16));
$grace = QR_TOKEN_GRACE_SECONDS;
$upd = $pdo->prepare("
    UPDATE attendance_sessions
    SET prev_token = current_token,
        current_token = ?,
        token_expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND)
    WHERE id = ?
");
$upd->execute([$newToken, $grace, $sessionId]);

echo json_encode([
    'status' => 'active',
    'token'  => $newToken,
    'url'    => BASE_URL . '/student/mark.php?token=' . $newToken,
]);
