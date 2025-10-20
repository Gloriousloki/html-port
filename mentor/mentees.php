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
    $stmt = $pdo->prepare('SELECT id, name, roll_no, year_section, pref_project_domain FROM students WHERE mentor_id = ? ORDER BY name');
    $stmt->execute([$mentorId]);
    $mentees = $stmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>
<h5>My Mentees</h5>
<div class="table-responsive">
  <table class="table table-striped">
    <thead><tr><th>Name</th><th>Roll No</th><th>Year</th><th>Domain</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($mentees as $s): ?>
      <tr>
        <td><?= e($s['name']) ?></td>
        <td><?= e($s['roll_no']) ?></td>
        <td><?= e($s['year_section']) ?></td>
        <td><?= e($s['pref_project_domain']) ?></td>
        <td><a class="btn btn-sm btn-outline-primary" href="student.php?id=<?= (int)$s['id'] ?>">View</a></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$mentees): ?>
      <tr><td colspan="5" class="text-muted">No mentees assigned.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
