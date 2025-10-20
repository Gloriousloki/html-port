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

if (is_post()) {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        flash_set('student', 'Invalid request', 'danger');
        redirect('profile.php');
    }
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    $pdo->prepare('UPDATE students SET email=?, phone=?, address=? WHERE id=?')->execute([$email, $phone, $address, $studentId]);

    // Uploads
    if (!empty($_FILES['profile_photo']['name'])) {
        $res = upload_file($_FILES['profile_photo'], ['image/jpeg','image/png'], MAX_UPLOAD_BYTES, PROFILE_PHOTO_DIR, 'profile_'.$studentId);
        if ($res['ok']) {
            $pdo->prepare('UPDATE students SET profile_photo=? WHERE id=?')->execute([$res['path'], $studentId]);
        } else {
            flash_set('student', $res['error'], 'danger');
        }
    }
    if (!empty($_FILES['resume']['name'])) {
        $res = upload_file($_FILES['resume'], ['application/pdf'], MAX_UPLOAD_BYTES, RESUME_DIR, 'resume_'.$studentId);
        if ($res['ok']) {
            $pdo->prepare('UPDATE students SET resume_path=? WHERE id=?')->execute([$res['path'], $studentId]);
        } else {
            flash_set('student', $res['error'], 'danger');
        }
    }

    flash_set('student', 'Profile updated');
    redirect('profile.php');
}

$stmt = $pdo->prepare('SELECT * FROM students WHERE id = ?');
$stmt->execute([$studentId]);
$student = $stmt->fetch();

include __DIR__ . '/../includes/header.php';
?>
<h5>My Profile</h5>
<form method="post" enctype="multipart/form-data" class="row g-3">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body text-center">
        <img src="<?= e(BASE_URL . ($student['profile_photo'] ?: 'assets/img/bit-placeholder.svg')) ?>" class="img-fluid mb-2" style="max-height:150px;object-fit:contain;" alt="Profile">
        <div class="small text-muted">Upload Photo (JPG/PNG)</div>
        <input type="file" name="profile_photo" accept=".jpg,.jpeg,.png" class="form-control mt-2">
      </div>
    </div>
    <div class="card shadow-sm mt-3">
      <div class="card-body">
        <div class="small text-muted mb-2">Upload Resume (PDF)</div>
        <?php if (!empty($student['resume_path'])): ?>
          <a href="<?= e(BASE_URL . $student['resume_path']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">View Resume</a>
        <?php endif; ?>
        <input type="file" name="resume" accept="application/pdf" class="form-control mt-2">
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="row g-2">
          <div class="col-12"><label class="form-label">Name</label><input class="form-control" value="<?= e($student['name']) ?>" disabled></div>
          <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" name="email" value="<?= e($student['email']) ?>" required></div>
          <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($student['phone']) ?>" required></div>
          <div class="col-12"><label class="form-label">Address</label><input class="form-control" name="address" value="<?= e($student['address']) ?>"></div>
        </div>
        <div class="mt-3"><button class="btn btn-primary">Save Changes</button></div>
      </div>
    </div>
  </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
