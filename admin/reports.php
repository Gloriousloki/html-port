<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

require_login();
require_role('admin');

$pdo = Database::getConnection();
$students = $pdo->query('SELECT s.*, m.name AS mentor_name FROM students s LEFT JOIN mentors m ON m.id=s.mentor_id ORDER BY s.roll_no')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<h5>Reports</h5>
<div class="mb-3">
  <a href="kpi_export.php" class="btn btn-outline-primary btn-sm">Export KPI CSV</a>
  <a href="students_export.php" class="btn btn-outline-secondary btn-sm">Export Students CSV</a>
</div>
<div class="table-responsive">
  <table class="table table-striped">
    <thead><tr><th>Roll No</th><th>Name</th><th>Year</th><th>Mentor</th><th>Domain</th></tr></thead>
    <tbody>
      <?php foreach ($students as $s): ?>
      <tr>
        <td><?= e($s['roll_no']) ?></td>
        <td><?= e($s['name']) ?></td>
        <td><?= e($s['year_section']) ?></td>
        <td><?= e($s['mentor_name'] ?? '-') ?></td>
        <td><?= e($s['pref_project_domain']) ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
