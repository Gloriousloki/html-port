<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

require_login();
require_role('mentor');

$pdo = Database::getConnection();
$user = current_user();
$mentorId = (int)($user['mentor_id'] ?? 0);
$mentees = [];
if ($mentorId) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE mentor_id = ? ORDER BY name');
    $stmt->execute([$mentorId]);
    $mentees = $stmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>
<h5>Mentor Dashboard</h5>
<div class="row g-3">
  <div class="col-12">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted">Total Mentees</div>
        <div class="fs-3 fw-bold"><?= count($mentees) ?></div>
      </div>
    </div>
  </div>
</div>

<div class="card mt-4 shadow-sm">
  <div class="card-header">My Mentees</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped mb-0">
        <thead><tr><th>Name</th><th>Roll No</th><th>Year</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($mentees as $s): ?>
          <tr>
            <td><?= e($s['name']) ?></td>
            <td><?= e($s['roll_no']) ?></td>
            <td><?= e($s['year_section']) ?></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="student.php?id=<?= (int)$s['id'] ?>">View</a>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$mentees): ?>
            <tr><td colspan="4" class="text-muted">No mentees assigned.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
