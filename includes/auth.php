<?php
/**
 * Authentication & Role-Based Access Control (RBAC)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Enforce inactivity session timeout
if (!empty($_SESSION['user'])) {
    $last = $_SESSION['last_activity'] ?? time();
    if (time() - $last > SESSION_TIMEOUT_MINUTES * 60) {
        session_unset();
        session_destroy();
        session_start();
        setFlash('warning', 'Your session expired due to inactivity. Please log in again.');
        redirect('login.php');
    }
    $_SESSION['last_activity'] = time();
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): array
{
    $user = currentUser();
    if (!$user) {
        $return = urlencode($_SERVER['REQUEST_URI'] ?? '');
        redirect('login.php' . ($return ? '?return=' . $return : ''));
    }
    return $user;
}

function requireRole(string|array $roles): array
{
    $user = requireLogin();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array($user['role'], $allowed, true)) {
        http_response_code(403);
        setFlash('danger', 'Access denied: you do not have permission to view that page.');
        redirect($user['role'] . '/dashboard.php');
    }
    return $user;
}

function roleHome(string $role): string
{
    return match ($role) {
        'admin'   => 'admin/dashboard.php',
        'teacher' => 'teacher/dashboard.php',
        default   => 'student/dashboard.php',
    };
}
