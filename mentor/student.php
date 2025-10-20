<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notify.php';

require_login();
require_role('mentor');

$pdo = Database::getConnection();
$id = (int)($_GET['id'] ?? 0);
$user = current_user();
$mentorId = (int)($user['mentor_id'] ?? 0);

$stmt = $pdo->prepare('SELECT s.*, m.name AS mentor_name FROM students s LEFT JOIN mentors m ON m.id=s.mentor_id WHERE s.id = ?');
$stmt->execute([$id]);
$student = $stmt->fetch();
if (!$student || (int)$student['mentor_id'] !== $mentorId) {
    flash_set('mentor', 'Student not found or not your mentee', 'danger');
    redirect('index.php');
}

// Meeting notes create
if (is_post()) {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        flash_set('mentor', 'Invalid request', 'danger');
        redirect('student.php?id='.$id);
    }
    $when = trim($_POST['meeting_time'] ?? '');
    $purpose = trim($_POST['purpose'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $stmt = $pdo->prepare('INSERT INTO meetings (student_id, mentor_id, scheduled_at, purpose, notes, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
    $stmt->execute([(int)$student['id'], $mentorId, $when, $purpose, $notes]);

    // Notify both student and mentor about the scheduled meeting
    $studentUserId = (int)$pdo->prepare('SELECT id FROM users WHERE student_id = ? LIMIT 1')->execute([(int)$student['id']]) ? (int)$pdo->query('SELECT id FROM users WHERE student_id = '.(int)$student['id'].' LIMIT 1')->fetchColumn() : 0;
    $mentorUserId = (int)$pdo->prepare('SELECT id FROM users WHERE mentor_id = ? LIMIT 1')->execute([$mentorId]) ? (int)$pdo->query('SELECT id FROM users WHERE mentor_id = '.$mentorId.' LIMIT 1')->fetchColumn() : 0;
    if ($studentUserId && $mentorUserId) {
        notify_meeting_schedule($studentUserId, $mentorUserId, date('d M Y, h:i A', strtotime($when)), $purpose);
    }
    flash_set('mentor', 'Meeting scheduled');
    redirect('student.php?id='.$id);
}

$metricsStmt = $pdo->prepare('SELECT metric_key, metric_value FROM kpi_metrics WHERE student_id = ?');
$metricsStmt->execute([(int)$student['id']]);
$kpis = [];
foreach ($metricsStmt->fetchAll() as $r) $kpis[$r['metric_key']] = (float)$r['metric_value'];

include __DIR__ . '/../includes/header.php';
?>
<h5>Student Bio-data</h5>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted">Name</div><div class="fw-bold mb-2"><?= e($student['name']) ?></div>
        <div class="text-muted">Roll No</div><div class="mb-2"><?= e($student['roll_no']) ?></div>
        <div class="text-muted">Email</div><div class="mb-2"><?= e($student['email']) ?></div>
        <div class="text-muted">Phone</div><div class="mb-2"><?= e($student['phone']) ?></div>
        <div class="text-muted">Year & Section</div><div class="mb-2"><?= e($student['year_section']) ?></div>
        <div class="text-muted">Preferred Domain</div><div class="mb-2"><?= e($student['pref_project_domain']) ?></div>
        <div class="text-muted">Interest</div><div class="mb-2"><?= e(ucwords(str_replace('_',' ',$student['interest_path']))) ?></div>
        <hr>
        <div class="text-muted">Emergency Contact</div>
        <div class="mb-1"><strong><?= e($student['emergency_contact_name'] ?: '-') ?></strong> (<?= e($student['emergency_contact_relation'] ?: '-') ?>)</div>
        <div class="small text-muted">Phone: <?= e($student['emergency_contact_phone'] ?: '-') ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card shadow-sm mb-3">
      <div class="card-header">KPI Overview</div>
      <div class="card-body">
        <div class="row text-center">
          <?php 
            $kpiKeys = [
              'course_completion' => 'Course %',
              'attendance' => 'Attendance %',
              'feedback_frequency' => 'Feedback',
              'project_milestones' => 'Milestones %',
              'avg_academic_perf' => 'Average %'
            ];
            foreach ($kpiKeys as $key => $label): 
              $val = $kpis[$key] ?? null; 
              $color = $val===null ? '#6c757d' : ($val<50?'#dc3545':($val<75?'#ffc107':'#28a745'));
          ?>
          <div class="col-6 col-md-4 col-lg-3 mb-3">
            <div class="p-3 border rounded" style="border-color: <?= e($color) ?>;">
              <div class="small text-muted"><?= e($label) ?></div>
              <div class="fs-4 fw-bold" style="color: <?= e($color) ?>;">
                <?= $val===null ? '-' : (float)$val ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <canvas id="kpiChart"></canvas>
      </div>
    </div>

    <div class="card shadow-sm">
      <div class="card-header">Schedule Meeting / Notes</div>
      <div class="card-body">
        <form method="post" class="row g-2">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <div class="col-md-4"><label class="form-label">Date & Time</label><input type="datetime-local" class="form-control" name="meeting_time" required></div>
          <div class="col-md-4"><label class="form-label">Purpose</label><input class="form-control" name="purpose" required></div>
          <div class="col-md-4"><label class="form-label">Notes</label><input class="form-control" name="notes"></div>
          <div class="col-12"><button class="btn btn-primary">Schedule</button></div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const ctx = document.getElementById('kpiChart');
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: ['Course %', 'Attendance %', 'Feedback', 'Milestones %', 'Average %'],
      datasets: [{
        label: 'KPI',
        data: [
          <?= (float)($kpis['course_completion'] ?? 0) ?>,
          <?= (float)($kpis['attendance'] ?? 0) ?>,
          <?= (float)($kpis['feedback_frequency'] ?? 0) ?>,
          <?= (float)($kpis['project_milestones'] ?? 0) ?>,
          <?= (float)($kpis['avg_academic_perf'] ?? 0) ?>
        ],
        backgroundColor: ['#0d6efd','#198754','#ffc107','#dc3545','#6f42c1']
      }]
    },
    options: {responsive:true, maintainAspectRatio:false}
  });
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
