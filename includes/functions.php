<?php
/**
 * Shared Helper Functions
 * -----------------------
 * Security helpers (escaping, CSRF), flash messages, GPS distance,
 * and automatic Absent marking for expired sessions.
 */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): void
{
    $url = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
        ? $path
        : BASE_URL . '/' . ltrim($path, '/');
    header('Location: ' . $url);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('Invalid or expired CSRF token. Please go back and try again.');
    }
}

/**
 * Haversine formula: distance in meters between two GPS coordinates.
 */
function gpsDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    $earthRadius = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) ** 2
       + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
    return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
}

/**
 * Close any active sessions whose expires_at has passed and mark
 * all enrolled students who did not scan as 'Absent'.
 */
function closeExpiredSessions(PDO $pdo): void
{
    $expired = $pdo->query("SELECT id, course_id FROM attendance_sessions WHERE status = 'active' AND expires_at <= NOW()")->fetchAll();
    foreach ($expired as $s) {
        closeSessionAndMarkAbsent($pdo, (int)$s['id'], (int)$s['course_id']);
    }
}

function closeSessionAndMarkAbsent(PDO $pdo, int $sessionId, int $courseId): void
{
    $pdo->prepare("UPDATE attendance_sessions SET status = 'closed' WHERE id = ?")->execute([$sessionId]);
    $sql = "INSERT IGNORE INTO attendance_records (session_id, student_id, status, marked_at, marked_by)
            SELECT ?, e.student_id, 'Absent', NOW(), 'auto'
            FROM enrollments e
            WHERE e.course_id = ?
              AND NOT EXISTS (
                SELECT 1 FROM attendance_records ar
                WHERE ar.session_id = ? AND ar.student_id = e.student_id
              )";
    $pdo->prepare($sql)->execute([$sessionId, $courseId, $sessionId]);
}
