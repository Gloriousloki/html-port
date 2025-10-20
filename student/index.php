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

$stmt = $pdo->prepare('SELECT s.*, m.name AS mentor_name, m.email AS mentor_email FROM students s LEFT JOIN mentors m ON m.id=s.mentor_id WHERE s.id = ?');
$stmt->execute([$studentId]);
$student = $stmt->fetch();

$metricsStmt = $pdo->prepare('SELECT metric_key, metric_value FROM kpi_metrics WHERE student_id = ?');
$metricsStmt->execute([$studentId]);
$kpis=[]; foreach ($metricsStmt->fetchAll() as $r) $kpis[$r['metric_key']] = (float)$r['metric_value'];

include __DIR__ . '/../includes/header.php';
?>
<h5>Student Dashboard</h5>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted">Mentor</div>
        <div class="fw-bold mb-1"><?= e($student['mentor_name'] ?? 'Not assigned') ?></div>
        <?php if (!empty($student['mentor_email'])): ?>
          <div class="small text-muted">Email: <?= e($student['mentor_email']) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card shadow-sm">
      <div class="card-header">My KPI Progress</div>
      <div class="card-body">
        <canvas id="kpiChart"></canvas>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  const ctx = document.getElementById('kpiChart');
  new Chart(ctx, {
    type: 'radar',
    data: {
      labels: ['Course %','Attendance %','Feedback','Milestones %','Average %'],
      datasets: [{
        label: 'My KPIs',
        data: [
          <?= (float)($kpis['course_completion'] ?? 0) ?>,
          <?= (float)($kpis['attendance'] ?? 0) ?>,
          <?= (float)($kpis['feedback_frequency'] ?? 0) ?>,
          <?= (float)($kpis['project_milestones'] ?? 0) ?>,
          <?= (float)($kpis['avg_academic_perf'] ?? 0) ?>
        ],
        backgroundColor: 'rgba(13,110,253,0.2)',
        borderColor: '#0d6efd'
      }]
    },
    options: {responsive:true, maintainAspectRatio:false}
  });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
