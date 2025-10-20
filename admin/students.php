<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

require_login();
require_role('admin');

$pdo = Database::getConnection();

if (is_post()) {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        flash_set('students', 'Invalid request', 'danger');
        redirect('students.php');
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create' || $action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $roll = trim($_POST['roll_no'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $dob = trim($_POST['dob'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $blood = trim($_POST['blood_group'] ?? '');
        $year = trim($_POST['year_section'] ?? '');
        $project_title = trim($_POST['project_title'] ?? '');
        $pref_domain = trim($_POST['pref_project_domain'] ?? '');
        $seeks = (int)($_POST['seeks_project_guidance'] ?? 0);
        $interest = trim($_POST['interest_path'] ?? '');

        if ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO students (name, roll_no, gender, dob, email, phone, address, blood_group, year_section, project_title, pref_project_domain, seeks_project_guidance, interest_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$name, $roll, $gender, $dob, $email, $phone, $address, $blood, $year, $project_title, $pref_domain, $seeks, $interest]);
            flash_set('students', 'Student added');
        } else {
            $stmt = $pdo->prepare('UPDATE students SET name=?, roll_no=?, gender=?, dob=?, email=?, phone=?, address=?, blood_group=?, year_section=?, project_title=?, pref_project_domain=?, seeks_project_guidance=?, interest_path=? WHERE id=?');
            $stmt->execute([$name, $roll, $gender, $dob, $email, $phone, $address, $blood, $year, $project_title, $pref_domain, $seeks, $interest, $id]);
            flash_set('students', 'Student updated');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM students WHERE id = ?')->execute([$id]);
        flash_set('students', 'Student deleted', 'warning');
    }
    redirect('students.php');
}

$students = $pdo->query('SELECT s.*, m.name AS mentor_name FROM students s LEFT JOIN mentors m ON m.id = s.mentor_id ORDER BY s.id DESC')->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h5>Students</h5>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">Add Student</button>
</div>

<div class="table-responsive">
  <table class="table table-striped align-middle">
    <thead>
      <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Roll No</th>
        <th>Year/Section</th>
        <th>Mentor</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($students as $s): ?>
      <tr>
        <td><?= (int)$s['id'] ?></td>
        <td><?= e($s['name']) ?></td>
        <td><?= e($s['roll_no']) ?></td>
        <td><?= e($s['year_section']) ?></td>
        <td><?= e($s['mentor_name'] ?? '-') ?></td>
        <td>
          <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editModal<?= (int)$s['id'] ?>">Edit</button>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this student?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button class="btn btn-sm btn-outline-danger">Delete</button>
          </form>
        </td>
      </tr>

      <div class="modal fade" id="editModal<?= (int)$s['id'] ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
          <div class="modal-content">
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <div class="modal-header"><h5 class="modal-title">Edit Student</h5></div>
              <div class="modal-body">
                <div class="row g-2">
                  <div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($s['name']) ?>" required></div>
                  <div class="col-md-6"><label class="form-label">Roll No</label><input class="form-control" name="roll_no" value="<?= e($s['roll_no']) ?>" required></div>
                  <div class="col-md-4"><label class="form-label">Gender</label><input class="form-control" name="gender" value="<?= e($s['gender']) ?>"></div>
                  <div class="col-md-4"><label class="form-label">DOB</label><input type="date" class="form-control" name="dob" value="<?= e($s['dob']) ?>"></div>
                  <div class="col-md-4"><label class="form-label">Blood Group</label><input class="form-control" name="blood_group" value="<?= e($s['blood_group']) ?>"></div>
                  <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?= e($s['email']) ?>"></div>
                  <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($s['phone']) ?>"></div>
                  <div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address" value="<?= e($s['address']) ?>"></div>
                  <div class="col-md-6"><label class="form-label">Year & Section</label><input class="form-control" name="year_section" value="<?= e($s['year_section']) ?>"></div>
                  <div class="col-md-6"><label class="form-label">Project Title</label><input class="form-control" name="project_title" value="<?= e($s['project_title']) ?>"></div>
                  <div class="col-md-6"><label class="form-label">Preferred Domain</label><input class="form-control" name="pref_project_domain" value="<?= e($s['pref_project_domain']) ?>" placeholder="AI, Web, IoT, Data Science"></div>
                  <div class="col-md-3"><label class="form-label">Seeks Guidance?</label>
                    <select class="form-select" name="seeks_project_guidance">
                      <option value="0" <?= ((int)$s['seeks_project_guidance']===0?'selected':'') ?>>No</option>
                      <option value="1" <?= ((int)$s['seeks_project_guidance']===1?'selected':'') ?>>Yes</option>
                    </select>
                  </div>
                  <div class="col-md-3"><label class="form-label">Interest Path</label>
                    <select class="form-select" name="interest_path">
                      <?php $opts=['higher_studies','placements','both']; foreach($opts as $o): ?>
                        <option value="<?= e($o) ?>" <?= (($s['interest_path']===$o)?'selected':'') ?>><?= e(ucwords(str_replace('_',' ',$o))) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button class="btn btn-primary">Save</button>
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
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <div class="modal-header"><h5 class="modal-title">Add Student</h5></div>
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name" required></div>
            <div class="col-md-6"><label class="form-label">Roll No</label><input class="form-control" name="roll_no" required></div>
            <div class="col-md-4"><label class="form-label">Gender</label><input class="form-control" name="gender"></div>
            <div class="col-md-4"><label class="form-label">DOB</label><input type="date" class="form-control" name="dob"></div>
            <div class="col-md-4"><label class="form-label">Blood Group</label><input class="form-control" name="blood_group"></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email"></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone"></div>
            <div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address"></div>
            <div class="col-md-6"><label class="form-label">Year & Section</label><input class="form-control" name="year_section"></div>
            <div class="col-md-6"><label class="form-label">Project Title</label><input class="form-control" name="project_title"></div>
            <div class="col-md-6"><label class="form-label">Preferred Domain</label><input class="form-control" name="pref_project_domain" placeholder="AI, Web, IoT, Data Science"></div>
            <div class="col-md-3"><label class="form-label">Seeks Guidance?</label>
              <select class="form-select" name="seeks_project_guidance">
                <option value="0">No</option>
                <option value="1">Yes</option>
              </select>
            </div>
            <div class="col-md-3"><label class="form-label">Interest Path</label>
              <select class="form-select" name="interest_path">
                <option value="higher_studies">Higher Studies</option>
                <option value="placements">Placements</option>
                <option value="both">Both</option>
              </select>
            </div>
          </div>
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
