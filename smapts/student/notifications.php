<?php
/**
 * Student Notifications
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['student']);
$page_title = 'Notifications';

// Mark notification as read if requested
if (isset($_GET['mark_read']) && $_GET['mark_read']) {
    $notification_id = $_GET['mark_read'];
    $query = "UPDATE notifications SET is_read = 1 WHERE notification_id = :id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $notification_id);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
}

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    $query = "UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    redirect('notifications.php');
}

// Get all notifications
$query = "SELECT * FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$notifications = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="bi bi-bell"></i> Notifications</h2>
            </div>
            <div class="col-md-6 text-end">
                <a href="?mark_all_read=1" class="btn btn-primary">
                    <i class="bi bi-check-all"></i> Mark All as Read
                </a>
            </div>
        </div>
        
        <div class="dashboard-card">
            <?php if (count($notifications) > 0): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($notifications as $notification): ?>
                        <div class="list-group-item <?php echo $notification['is_read'] ? '' : 'bg-light'; ?>">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">
                                    <?php if (!$notification['is_read']): ?>
                                        <span class="badge bg-primary">New</span>
                                    <?php endif; ?>
                                    <?php
                                    $icon = 'bi-info-circle';
                                    if ($notification['type'] == 'Meeting') $icon = 'bi-calendar-event';
                                    elseif ($notification['type'] == 'KPI Alert') $icon = 'bi-exclamation-triangle';
                                    elseif ($notification['type'] == 'System') $icon = 'bi-gear';
                                    ?>
                                    <i class="bi <?php echo $icon; ?>"></i>
                                    <?php echo htmlspecialchars($notification['title']); ?>
                                </h6>
                                <small><?php echo formatDateTime($notification['created_at']); ?></small>
                            </div>
                            <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                            <?php if (!$notification['is_read']): ?>
                                <a href="?mark_read=<?php echo $notification['notification_id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-check"></i> Mark as Read
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-muted text-center py-5">
                    <i class="bi bi-bell-slash" style="font-size: 3rem;"></i><br>
                    No notifications yet
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
