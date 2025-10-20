<?php
/**
 * Mentor Profile (placeholder)
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['mentor']);
$page_title = 'Profile';

$mentor_id = $_SESSION['role_id'];

// Get mentor details
$query = "SELECT * FROM mentors WHERE mentor_id = :mentor_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':mentor_id', $mentor_id);
$stmt->execute();
$mentor = $stmt->fetch();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="bi bi-person-circle"></i> My Profile</h2>
            </div>
        </div>
        
        <div class="dashboard-card">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($mentor['name']); ?></p>
                    <p><strong>Employee ID:</strong> <?php echo htmlspecialchars($mentor['employee_id']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($mentor['email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($mentor['phone']); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Specialization:</strong> <?php echo htmlspecialchars($mentor['specialization']); ?></p>
                    <p><strong>Department:</strong> <?php echo htmlspecialchars($mentor['department']); ?></p>
                    <p><strong>Current Mentees:</strong> <?php echo $mentor['current_mentees']; ?> / <?php echo $mentor['max_mentees']; ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
