<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$user = currentUser();
if (!$user || $user['role'] !== 'student') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Please log in as a student.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$token = trim($input['token'] ?? '');
$lat   = isset($input['lat']) && $input['lat'] !== '' ? (float)$input['lat'] : null;
$lng   = isset($input['lng']) && $input['lng'] !== '' ? (float)$input['lng'] : null;

if ($token === '') {
    echo json_encode(['ok' => false, 'message' => 'Missing QR token.']);
    exit;
}

$pdo = getDB();
closeExpiredSessions($pdo);

// Find student record
$stStmt = $pdo->prepare('SELECT id FROM students WHERE user_id = ?');
$stStmt->execute([$user['id']]);
$studentId = (int)$stStmt->fetchColumn();
if (!$studentId) {
    echo json_encode(['ok' => false, 'message' => 'Student profile not found.']);
    exit;
}

// Validate token (current_token or prev_token within grace period) and active session
$sesStmt = $pdo->prepare('
    SELECT s.*, c.course_code, c.title
    FROM attendance_sessions s
    JOIN courses c ON c.id = s.course_id
    WHERE (s.current_token = ? OR s.prev_token = ?)
      AND s.status = "active"
      AND s.expires_at > NOW()
      AND s.token_expires_at > NOW()
    LIMIT 1
');
$sesStmt->execute([$token, $token]);
$ses = $sesStmt->fetch();

if (!$ses) {
    echo json_encode(['ok' => false, 'message' => 'Invalid or expired QR code. Please scan the current QR on screen.']);
    exit;
}

// Check enrollment
$enrStmt = $pdo->prepare('SELECT id FROM enrollments WHERE student_id = ? AND course_id = ?');
$enrStmt->execute([$studentId, $ses['course_id']]);
if (!$enrStmt->fetch()) {
    echo json_encode(['ok' => false, 'message' => 'You are not enrolled in ' . $ses['course_code'] . '.']);
    exit;
}

// Optional GPS check
if (GPS_ENABLED) {
    if ($lat === null || $lng === null) {
        echo json_encode(['ok' => false, 'message' => 'Location permission is required to mark attendance.']);
        exit;
    }
    $dist = gpsDistanceMeters($lat, $lng, CLASSROOM_LAT, CLASSROOM_LNG);
    if ($dist > MAX_GPS_DISTANCE_METERS) {
        echo json_encode(['ok' => false, 'message' => 'You are too far from the classroom (' . round($dist) . 'm away).']);
        exit;
    }
}

// Duplicate check
$dupStmt = $pdo->prepare('SELECT id FROM attendance_records WHERE session_id = ? AND student_id = ?');
$dupStmt->execute([$ses['id'], $studentId]);
if ($dupStmt->fetch()) {
    echo json_encode(['ok' => false, 'message' => 'Attendance already marked for this session.']);
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

$ins = $pdo->prepare('
    INSERT INTO attendance_records (session_id, student_id, status, marked_at, ip_address, user_agent, latitude, longitude, marked_by)
    VALUES (?, ?, "Present", NOW(), ?, ?, ?, ?, "qr")
');
$ins->execute([$ses['id'], $studentId, $ip, $ua, $lat, $lng]);

echo json_encode([
    'ok'      => true,
    'message' => 'Attendance marked Present for ' . $ses['course_code'] . ' (' . $ses['title'] . ')!',
]);
