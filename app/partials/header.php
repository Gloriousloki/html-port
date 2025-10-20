<?php
$config = require __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/auth.php';
start_session_secure();
$baseUrl = $config['base_url'] ?? '';
// Resolve institute logo: prefer uploaded logo if present
$uploadedLogoPath = __DIR__ . '/../../uploads/logo/logo.png';
$logoUrl = (file_exists($uploadedLogoPath))
    ? ($baseUrl . '/uploads/logo/logo.png')
    : ($baseUrl . '/assets/img/logo-placeholder.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($config['app_name']) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="<?= $baseUrl ?>/assets/css/styles.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="bg-light d-flex flex-column min-vh-100">
  <header class="navbar navbar-expand-lg navbar-light bg-white border-bottom shadow-sm">
    <div class="container-fluid">
      <a class="navbar-brand d-flex align-items-center" href="<?= $baseUrl ?>/public/index.php">
        <img src="<?= htmlspecialchars($logoUrl) ?>" alt="BIT Logo" width="40" height="40" class="me-2 rounded" />
        <span class="fw-bold small text-uppercase lh-1">
          BANGALORE INSTITUTE OF TECHNOLOGY<br>
          <span class="text-primary">DEPARTMENT OF INFORMATION SCIENCE AND ENGINEERING</span>
        </span>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
          <li class="nav-item me-3">
            <a class="nav-link" href="<?= $baseUrl ?>/public/index.php">Home</a>
          </li>
          <?php if (!empty($_SESSION['user'])): ?>
            <li class="nav-item me-3">
              <a class="nav-link position-relative" href="#" id="notifBell">
                <span class="bi bi-bell"></span>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifCount" style="display:none;">0</span>
              </a>
            </li>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <?= htmlspecialchars($_SESSION['user']['name'] ?? 'User') ?> (<?= htmlspecialchars($_SESSION['user']['role']) ?>)
              </a>
              <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="<?= $baseUrl ?>/public/profile.php">Profile</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= $baseUrl ?>/public/logout.php">Logout</a></li>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="btn btn-primary" href="<?= $baseUrl ?>/public/login.php">Login</a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </header>
  <main class="flex-grow-1">
    <div class="container py-4">
