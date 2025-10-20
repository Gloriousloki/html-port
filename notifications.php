<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();

$pdo = Database::getConnection();
$user = current_user();

if (isset($_POST['mark_read'])) {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ? AND role = ?');
    $stmt->execute([$id, $user['id'], $user['role']]);
}

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? AND role = ? ORDER BY created_at DESC');
$stmt->execute([$user['id'], $user['role']]);
$notifications = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<h5>Your Notifications</h5>
<div class="list-group">
  <?php foreach ($notifications as $n): ?>
    <div class="list-group-item d-flex justify-content-between align-items-start <?= $n['is_read'] ? '' : 'list-group-item-action' ?>">
      <div class="ms-2 me-auto">
        <div class="fw-bold"><?= e($n['title']) ?></div>
        <div class="small text-muted"><?= e(date('d M Y, h:i A', strtotime($n['created_at']))) ?></div>
        <div><?= nl2br(e($n['body'])) ?></div>
      </div>
      <?php if (!$n['is_read']): ?>
      <form method="post" class="ms-3">
        <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
        <button class="btn btn-sm btn-outline-secondary" name="mark_read">Mark read</button>
      </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$notifications): ?>
    <div class="text-muted">No notifications.</div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
