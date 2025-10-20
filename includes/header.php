<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';
$instituteName = get_setting('institute_name', 'BANGALORE INSTITUTE OF TECHNOLOGY');
$deptName = get_setting('dept_name', 'DEPARTMENT OF INFORMATION SCIENCE AND ENGINEERING');
$logoPath = get_setting('institute_logo', 'assets/img/bit-placeholder.svg');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(BASE_URL) ?>assets/css/style.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body>
<header class="bit-header shadow-sm">
  <div class="container-fluid py-2 d-flex align-items-center">
    <img src="<?= e(BASE_URL . $logoPath) ?>" alt="BIT Logo" class="bit-logo me-3">
    <div class="flex-grow-1">
      <div class="fw-bold h5 mb-0 text-primary"><?= e($instituteName) ?></div>
      <div class="small text-secondary"><?= e($deptName) ?></div>
    </div>
    <div class="d-flex align-items-center">
      <?php if (current_user()): ?>
        <span class="me-3 text-muted small">Role: <strong><?= e(user_role() ?? '-') ?></strong></span>
        <a href="<?= e(BASE_URL) ?>notifications.php" class="btn btn-outline-primary position-relative me-2">
          Notifications
          <?php $nc = notifications_count_for_current_user(); if ($nc > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= (int)$nc ?></span>
          <?php endif; ?>
        </a>
        <a href="<?= e(BASE_URL) ?>logout.php" class="btn btn-primary">Logout</a>
      <?php else: ?>
        <a href="<?= e(BASE_URL) ?>index.php" class="btn btn-primary">Login</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-top border-bottom">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">SMAPTS</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php if (user_role() === 'admin'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>admin/index.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>admin/mentors.php">Mentors</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>admin/students.php">Students</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>admin/allocations.php">Allocations</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>admin/settings.php">Settings</a></li>
        <?php elseif (user_role() === 'mentor'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>mentor/index.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>mentor/mentees.php">Mentees</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>mentor/meetings.php">Meetings</a></li>
        <?php elseif (user_role() === 'student'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>student/index.php">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>student/profile.php">My Profile</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>student/kpi.php">My KPIs</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container my-4">
<?php flash_display(); ?>
