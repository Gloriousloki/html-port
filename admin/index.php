<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

require_login();
require_role('admin');

$pdo = Database::getConnection();
$counts = [
  'students' => (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
  'mentors' => (int)$pdo->query('SELECT COUNT(*) FROM mentors')->fetchColumn(),
  'allocations' => (int)$pdo->query('SELECT COUNT(*) FROM allocations')->fetchColumn(),
];

include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card card-kpi shadow-sm">
      <div class="card-body">
        <div class="text-muted">Total Students</div>
        <div class="fs-3 fw-bold"><?= (int)$counts['students'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-kpi shadow-sm">
      <div class="card-body">
        <div class="text-muted">Total Mentors</div>
        <div class="fs-3 fw-bold"><?= (int)$counts['mentors'] ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-kpi shadow-sm">
      <div class="card-body">
        <div class="text-muted">Total Allocations</div>
        <div class="fs-3 fw-bold"><?= (int)$counts['allocations'] ?></div>
      </div>
    </div>
  </div>
</div>

<div class="card mt-4 shadow-sm">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>KPI Summary (All Students)</span>
    <div>
      <a href="kpi_export.php" class="btn btn-sm btn-outline-primary me-2">Export CSV</a>
      <a href="reports.php" class="btn btn-sm btn-outline-secondary me-2">Reports</a>
      <a href="architecture.php" class="btn btn-sm btn-outline-secondary">Architecture</a>
    </div>
  </div>
  <div class="card-body">
    <canvas id="kpiSummaryChart" height="100"></canvas>
  </div>
</div>

<script>
(async function() {
  const res = await fetch('metrics_api.php');
  const data = await res.json();
  const ctx = document.getElementById('kpiSummaryChart');
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: data.labels,
      datasets: data.datasets
    },
    options: {
      responsive: true,
      maintainAspectRatio: false
    }
  });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
