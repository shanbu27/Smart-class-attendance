<?php
$user = currentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
$flash = getFlash();
$isStudent = $user && $user['role'] === 'student';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? APP_NAME) ?> | <?= e(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(BASE_URL) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="<?= $isStudent ? 'has-student-nav' : '' ?>">

<?php if ($user): ?>
<div class="sa-wrapper">
  <?php if (!$isStudent): ?>
  <aside class="sa-sidebar p-3 d-none d-lg-flex flex-column">
    <a href="<?= e(BASE_URL . '/' . roleHome($user['role'])) ?>" class="text-white text-decoration-none fs-5 fw-bold mb-4 d-flex align-items-center gap-2">
      <i class="bi bi-qr-code-scan text-primary"></i> <?= e(APP_NAME) ?>
    </a>
    <nav class="nav flex-column flex-grow-1">
      <?php if ($user['role'] === 'admin'): ?>
        <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/admin/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a class="nav-link <?= $currentPage === 'departments.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/admin/departments.php"><i class="bi bi-building"></i> Departments</a>
        <a class="nav-link <?= $currentPage === 'teachers.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/admin/teachers.php"><i class="bi bi-person-badge"></i> Teachers</a>
        <a class="nav-link <?= $currentPage === 'students.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/admin/students.php"><i class="bi bi-people"></i> Students</a>
        <a class="nav-link <?= $currentPage === 'courses.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/admin/courses.php"><i class="bi bi-book"></i> Courses</a>
        <a class="nav-link <?= $currentPage === 'enrollments.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/admin/enrollments.php"><i class="bi bi-card-checklist"></i> Enrollments</a>
        <a class="nav-link <?= $currentPage === 'reports.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/admin/reports.php"><i class="bi bi-bar-chart-line"></i> Reports</a>
      <?php elseif ($user['role'] === 'teacher'): ?>
        <a class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/teacher/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
        <a class="nav-link <?= $currentPage === 'courses.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/teacher/courses.php"><i class="bi bi-book"></i> My Courses</a>
        <a class="nav-link <?= $currentPage === 'start_session.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/teacher/start_session.php"><i class="bi bi-qr-code"></i> Start QR Session</a>
        <a class="nav-link <?= $currentPage === 'manual_attendance.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/teacher/manual_attendance.php"><i class="bi bi-pencil-square"></i> Manual Attendance</a>
        <a class="nav-link <?= $currentPage === 'reports.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/teacher/reports.php"><i class="bi bi-bar-chart-line"></i> Reports</a>
      <?php endif; ?>
      <hr class="border-secondary my-2">
      <a class="nav-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/profile.php"><i class="bi bi-person-circle"></i> Profile</a>
      <a class="nav-link text-danger" href="<?= e(BASE_URL) ?>/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </nav>
  </aside>
  <?php endif; ?>

  <div class="sa-main">
    <nav class="navbar navbar-expand-lg bg-white border-bottom px-3 py-2">
      <div class="container-fluid px-0">
        <span class="navbar-brand fw-semibold mb-0 h1 fs-6">
          <?= e($pageTitle ?? APP_NAME) ?>
        </span>
        <div class="d-flex align-items-center gap-3 ms-auto">
          <span class="badge bg-primary-subtle text-primary text-uppercase"><?= e($user['role']) ?></span>
          <span class="small text-muted d-none d-sm-inline"><?= e($user['full_name']) ?></span>
          <a href="<?= e(BASE_URL) ?>/profile.php" class="btn btn-sm btn-outline-secondary d-lg-none"><i class="bi bi-person"></i></a>
          <a href="<?= e(BASE_URL) ?>/logout.php" class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      </div>
    </nav>

    <main class="sa-content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show alert-auto-dismiss" role="alert">
          <?= e($flash['message']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
<?php endif; ?>
