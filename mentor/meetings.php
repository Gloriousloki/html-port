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

$rows = [];
if ($mentorId) {
    $stmt = $pdo->prepare('SELECT mt.*, s.name AS student_name FROM meetings mt JOIN students s ON s.id=mt.student_id WHERE mt.mentor_id = ? ORDER BY mt.scheduled_at DESC');
    $stmt->execute([$mentorId]);
    $rows = $stmt->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>
<h5>My Meetings</h5>
<div class="table-responsive">
  <table class="table table-striped">
    <thead><tr><th>When</th><th>Student</th><th>Purpose</th><th>Notes</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e(date('d M Y, h:i A', strtotime($r['scheduled_at']))) ?></td>
        <td><?= e($r['student_name']) ?></td>
        <td><?= e($r['purpose']) ?></td>
        <td><?= e($r['notes']) ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="4" class="text-muted">No meetings.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
