<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/allocation_engine.php';

require_login();
require_role('admin');

$pdo = Database::getConnection();

if (isset($_POST['auto_allocate'])) {
    $res = auto_allocate_students();
    flash_set('alloc', "Auto allocation done. Assigned: " . (int)$res['assigned']);
    redirect('allocations.php');
}
if (isset($_POST['manual_allocate'])) {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        flash_set('alloc', 'Invalid request', 'danger');
        redirect('allocations.php');
    }
    $student_id = (int)($_POST['student_id'] ?? 0);
    $mentor_id = (int)($_POST['mentor_id'] ?? 0);
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE students SET mentor_id = ? WHERE id = ?')->execute([$mentor_id, $student_id]);
        $stmt = $pdo->prepare('INSERT INTO allocations (student_id, mentor_id, assigned_by, manual_override, reason, created_at) VALUES (?, ?, ?, 1, ?, NOW())');
        $stmt->execute([$student_id, $mentor_id, current_user()['id'], 'Manual override by admin']);
        $pdo->commit();
        flash_set('alloc', 'Manual allocation saved');
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash_set('alloc', 'Failed to allocate', 'danger');
    }
    redirect('allocations.php');
}

$unassigned = $pdo->query('SELECT * FROM students WHERE mentor_id IS NULL ORDER BY id DESC')->fetchAll();
$mentors = $pdo->query('SELECT m.*, (SELECT COUNT(*) FROM students s WHERE s.mentor_id=m.id) AS current_load FROM mentors m ORDER BY m.name')->fetchAll();
$allocs = $pdo->query('SELECT a.*, s.name AS student_name, m.name AS mentor_name FROM allocations a JOIN students s ON s.id=a.student_id JOIN mentors m ON m.id=a.mentor_id ORDER BY a.created_at DESC LIMIT 50')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h5>Allocations</h5>
  <form method="post">
    <button class="btn btn-outline-primary" name="auto_allocate">Run Auto-Allocation</button>
  </form>
</div>
<?php flash_display(); ?>

<div class="card mb-4">
  <div class="card-header">Manual Allocation</div>
  <div class="card-body">
    <form method="post" class="row g-2 align-items-end">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="col-md-5">
        <label class="form-label">Unassigned Student</label>
        <select class="form-select" name="student_id" required>
          <?php foreach ($unassigned as $s): ?>
            <option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?> (<?= e($s['roll_no']) ?>) - Pref: <?= e($s['pref_project_domain']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-5">
        <label class="form-label">Mentor</label>
        <select class="form-select" name="mentor_id" required>
          <?php foreach ($mentors as $m): ?>
            <option value="<?= (int)$m['id'] ?>"><?= e($m['name']) ?> | <?= e($m['specialization']) ?> | <?= (int)$m['current_load'] ?>/<?= (int)$m['capacity'] ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <button class="btn btn-primary w-100" name="manual_allocate">Assign</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">Recent Allocation Activity</div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped mb-0">
        <thead>
          <tr>
            <th>When</th>
            <th>Student</th>
            <th>Mentor</th>
            <th>Manual</th>
            <th>Reason</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($allocs as $a): ?>
            <tr>
              <td><?= e($a['created_at']) ?></td>
              <td><?= e($a['student_name']) ?></td>
              <td><?= e($a['mentor_name']) ?></td>
              <td><?= (int)$a['manual_override'] ? 'Yes' : 'No' ?></td>
              <td><?= e($a['reason']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
