<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

require_login();
require_role('admin');

$pdo = Database::getConnection();

// Handle create/update/delete
if (is_post()) {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        flash_set('mentors', 'Invalid request', 'danger');
        redirect('mentors.php');
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $capacity = (int)($_POST['capacity'] ?? 0);
        $stmt = $pdo->prepare('INSERT INTO mentors (name, email, phone, specialization, capacity) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$name, $email, $phone, $specialization, $capacity]);
        flash_set('mentors', 'Mentor added');
    } elseif ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $capacity = (int)($_POST['capacity'] ?? 0);
        $stmt = $pdo->prepare('UPDATE mentors SET name=?, email=?, phone=?, specialization=?, capacity=? WHERE id=?');
        $stmt->execute([$name, $email, $phone, $specialization, $capacity, $id]);
        flash_set('mentors', 'Mentor updated');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM mentors WHERE id = ?')->execute([$id]);
        flash_set('mentors', 'Mentor deleted', 'warning');
    }
    redirect('mentors.php');
}

$mentors = $pdo->query('SELECT m.*, (SELECT COUNT(*) FROM students s WHERE s.mentor_id=m.id) AS current_load FROM mentors m ORDER BY id DESC')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h5>Mentors</h5>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">Add Mentor</button>
</div>

<?php flash_display(); ?>

<div class="table-responsive">
  <table class="table table-striped align-middle">
    <thead>
      <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Email</th>
        <th>Phone</th>
        <th>Specialization</th>
        <th>Capacity</th>
        <th>Current Load</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($mentors as $m): ?>
      <tr>
        <td><?= (int)$m['id'] ?></td>
        <td><?= e($m['name']) ?></td>
        <td><?= e($m['email']) ?></td>
        <td><?= e($m['phone']) ?></td>
        <td><?= e($m['specialization']) ?></td>
        <td><?= (int)$m['capacity'] ?></td>
        <td><?= (int)$m['current_load'] ?></td>
        <td>
          <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editModal<?= (int)$m['id'] ?>">Edit</button>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this mentor?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button class="btn btn-sm btn-outline-danger">Delete</button>
          </form>
        </td>
      </tr>

      <div class="modal fade" id="editModal<?= (int)$m['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
          <div class="modal-content">
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
              <div class="modal-header"><h5 class="modal-title">Edit Mentor</h5></div>
              <div class="modal-body">
                <div class="mb-2"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($m['name']) ?>" required></div>
                <div class="mb-2"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?= e($m['email']) ?>" required></div>
                <div class="mb-2"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($m['phone']) ?>" required></div>
                <div class="mb-2"><label class="form-label">Specialization</label><input class="form-control" name="specialization" value="<?= e($m['specialization']) ?>" required></div>
                <div class="mb-2"><label class="form-label">Capacity</label><input type="number" min="1" class="form-control" name="capacity" value="<?= (int)$m['capacity'] ?>" required></div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button class="btn btn-primary">Save changes</button>
              </div>
            </form>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="modal fade" id="createModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <div class="modal-header"><h5 class="modal-title">Add Mentor</h5></div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label">Name</label><input class="form-control" name="name" required></div>
          <div class="mb-2"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div>
          <div class="mb-2"><label class="form-label">Phone</label><input class="form-control" name="phone" required></div>
          <div class="mb-2"><label class="form-label">Specialization</label><input class="form-control" name="specialization" placeholder="AI, Web, IoT, Data Science" required></div>
          <div class="mb-2"><label class="form-label">Capacity</label><input type="number" min="1" class="form-control" name="capacity" required></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button class="btn btn-primary">Create</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
