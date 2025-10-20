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
        flash_set('settings', 'Invalid request', 'danger');
        redirect('settings.php');
    }
    $institute_name = trim($_POST['institute_name'] ?? '');
    $dept_name = trim($_POST['dept_name'] ?? '');

    // Upsert settings
    $stmt = $pdo->prepare('REPLACE INTO settings (`key`, `value`) VALUES ("institute_name", ?), ("dept_name", ?)');
    $stmt->execute([$institute_name, $dept_name]);

    if (!empty($_FILES['logo']['name'])) {
        $upload = upload_file($_FILES['logo'], ['image/png','image/jpeg','image/svg+xml'], MAX_UPLOAD_BYTES, LOGO_DIR, 'bit_logo');
        if ($upload['ok']) {
            $stmt = $pdo->prepare('REPLACE INTO settings (`key`, `value`) VALUES ("institute_logo", ?)');
            $stmt->execute([$upload['path']]);
            flash_set('settings', 'Logo uploaded');
        } else {
            flash_set('settings', $upload['error'], 'danger');
        }
    }
    flash_set('settings', 'Settings saved');
    redirect('settings.php');
}

$institute_name = get_setting('institute_name', 'BANGALORE INSTITUTE OF TECHNOLOGY');
$dept_name = get_setting('dept_name', 'DEPARTMENT OF INFORMATION SCIENCE AND ENGINEERING');
$logo = get_setting('institute_logo', 'assets/img/bit-placeholder.svg');

include __DIR__ . '/../includes/header.php';
?>
<h5>Settings</h5>
<form method="post" enctype="multipart/form-data" class="row g-3">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="col-md-6">
    <label class="form-label">Institute Name</label>
    <input class="form-control" name="institute_name" value="<?= e($institute_name) ?>" required>
  </div>
  <div class="col-md-6">
    <label class="form-label">Department Name</label>
    <input class="form-control" name="dept_name" value="<?= e($dept_name) ?>" required>
  </div>
  <div class="col-md-6">
    <label class="form-label">Institute Logo</label>
    <input type="file" name="logo" class="form-control" accept=".png,.jpg,.jpeg,.svg">
    <div class="mt-2">
      <img src="<?= e(BASE_URL . $logo) ?>" alt="Logo" style="height:64px;object-fit:contain;">
    </div>
  </div>
  <div class="col-12">
    <button class="btn btn-primary">Save Settings</button>
  </div>
</form>
<?php include __DIR__ . '/../includes/footer.php'; ?>
