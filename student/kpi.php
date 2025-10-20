<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

require_login();
require_role('student');

$pdo = Database::getConnection();
$user = current_user();
$studentId = (int)($user['student_id'] ?? 0);

$metricsStmt = $pdo->prepare('SELECT metric_key, metric_value FROM kpi_metrics WHERE student_id = ?');
$metricsStmt->execute([$studentId]);
$kpis=[]; foreach ($metricsStmt->fetchAll() as $r) $kpis[$r['metric_key']] = (float)$r['metric_value'];

function kpi_card($label, $value) {
  $color = $value<50?'kpi-red':($value<75?'kpi-yellow':'kpi-green');
  $valueText = $value===null?'-':$value;
  echo '<div class="col-6 col-md-4 col-lg-3"><div class="card card-kpi '.$color.' shadow-sm"><div class="card-body"><div class="small text-muted">'.e($label).'</div><div class="fs-4 fw-bold">'.$valueText.'</div></div></div></div>';
}

include __DIR__ . '/../includes/header.php';
?>
<h5>My KPIs</h5>
<div class="row g-3 mb-3">
  <?php kpi_card('Course Completion %', (float)($kpis['course_completion'] ?? 0)); ?>
  <?php kpi_card('Meeting Attendance %', (float)($kpis['attendance'] ?? 0)); ?>
  <?php kpi_card('Feedback Frequency', (float)($kpis['feedback_frequency'] ?? 0)); ?>
  <?php kpi_card('Project Milestones %', (float)($kpis['project_milestones'] ?? 0)); ?>
  <?php kpi_card('Average Academic %', (float)($kpis['avg_academic_perf'] ?? 0)); ?>
</div>
<div class="card shadow-sm">
  <div class="card-header">KPI Trend</div>
  <div class="card-body">
    <canvas id="kpiTrend"></canvas>
  </div>
</div>
<script>
(function(){
  const ctx = document.getElementById('kpiTrend');
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: ['Start','Mid','End'],
      datasets: [{
        label: 'Overall %',
        data: [
          (<?= (float)($kpis['course_completion'] ?? 0) ?> + <?= (float)($kpis['project_milestones'] ?? 0) ?>)/2,
          (<?= (float)($kpis['attendance'] ?? 0) ?> + <?= (float)($kpis['avg_academic_perf'] ?? 0) ?>)/2,
          (<?= (float)($kpis['course_completion'] ?? 0) ?> + <?= (float)($kpis['avg_academic_perf'] ?? 0) ?>)/2
        ],
        borderColor: '#0d6efd'
      }]
    },
    options: {responsive:true, maintainAspectRatio:false}
  });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
