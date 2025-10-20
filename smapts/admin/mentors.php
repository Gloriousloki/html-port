<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and is admin
require_role('admin');

$page_title = 'Manage Mentors';
$success_message = '';
$error_message = '';

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    try {
        $mentor_id = (int)$_GET['id'];
        
        // Check if mentor has active allocations
        $check_query = "SELECT COUNT(*) as count FROM allocations WHERE mentor_id = :mentor_id AND status = 'active'";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':mentor_id', $mentor_id);
        $check_stmt->execute();
        $allocation_count = $check_stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($allocation_count > 0) {
            $error_message = "Cannot delete mentor. They have active student allocations.";
        } else {
            // Delete mentor and associated user
            $db->beginTransaction();
            
            $get_user_query = "SELECT user_id FROM mentors WHERE mentor_id = :mentor_id";
            $get_user_stmt = $db->prepare($get_user_query);
            $get_user_stmt->bindParam(':mentor_id', $mentor_id);
            $get_user_stmt->execute();
            $user_id = $get_user_stmt->fetch(PDO::FETCH_ASSOC)['user_id'];
            
            $delete_mentor_query = "DELETE FROM mentors WHERE mentor_id = :mentor_id";
            $delete_mentor_stmt = $db->prepare($delete_mentor_query);
            $delete_mentor_stmt->bindParam(':mentor_id', $mentor_id);
            $delete_mentor_stmt->execute();
            
            $delete_user_query = "DELETE FROM users WHERE user_id = :user_id";
            $delete_user_stmt = $db->prepare($delete_user_query);
            $delete_user_stmt->bindParam(':user_id', $user_id);
            $delete_user_stmt->execute();
            
            $db->commit();
            $success_message = "Mentor deleted successfully.";
        }
    } catch(PDOException $e) {
        $db->rollBack();
        $error_message = "Error deleting mentor: " . $e->getMessage();
    }
}

// Handle status toggle
if (isset($_GET['action']) && $_GET['action'] == 'toggle_status' && isset($_GET['id'])) {
    try {
        $mentor_id = (int)$_GET['id'];
        $toggle_query = "UPDATE mentors SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE mentor_id = :mentor_id";
        $toggle_stmt = $db->prepare($toggle_query);
        $toggle_stmt->bindParam(':mentor_id', $mentor_id);
        $toggle_stmt->execute();
        $success_message = "Mentor status updated successfully.";
    } catch(PDOException $e) {
        $error_message = "Error updating mentor status: " . $e->getMessage();
    }
}

// Get mentors list with search and pagination
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

try {
    $where_clause = '';
    $params = [];
    
    if (!empty($search)) {
        $where_clause = "WHERE (m.name LIKE :search OR m.employee_id LIKE :search OR m.email LIKE :search OR m.specialization LIKE :search)";
        $params[':search'] = "%$search%";
    }
    
    // Get total count
    $count_query = "SELECT COUNT(*) as total FROM mentors m $where_clause";
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_records = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_records / $per_page);
    
    // Get mentors
    $mentors_query = "
        SELECT m.*, 
               COUNT(s.student_id) as current_mentees,
               (m.max_mentees - COUNT(s.student_id)) as available_slots
        FROM mentors m
        LEFT JOIN students s ON m.mentor_id = s.mentor_id AND s.status = 'active'
        $where_clause
        GROUP BY m.mentor_id
        ORDER BY m.name
        LIMIT :offset, :per_page
    ";
    
    $mentors_stmt = $db->prepare($mentors_query);
    foreach ($params as $key => $value) {
        $mentors_stmt->bindValue($key, $value);
    }
    $mentors_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $mentors_stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);
    $mentors_stmt->execute();
    $mentors = $mentors_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error_message = "Error loading mentors: " . $e->getMessage();
    $mentors = [];
}

include '../includes/header.php';
?>

<?php include 'sidebar.php'; ?>

<!-- Main content -->
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">
            <i class="fas fa-chalkboard-teacher me-2"></i>Manage Mentors
        </h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <a href="add_mentor.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-plus"></i> Add Mentor
                </a>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="exportMentors()">
                    <i class="fas fa-download"></i> Export
                </button>
            </div>
        </div>
    </div>

    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo htmlspecialchars($error_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Search and Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-8">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" name="search" 
                               placeholder="Search by name, employee ID, email, or specialization..."
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-grid gap-2 d-md-flex">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i>Search
                        </button>
                        <a href="mentors.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-1"></i>Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Mentors Table -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                Mentors List 
                <span class="badge bg-primary ms-2"><?php echo $total_records; ?> total</span>
            </h5>
        </div>
        <div class="card-body">
            <?php if (!empty($mentors)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Employee ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Specialization</th>
                                <th>Mentees</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mentors as $mentor): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($mentor['employee_id']); ?></strong>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <?php if ($mentor['profile_photo'] && file_exists("../assets/uploads/photos/" . $mentor['profile_photo'])): ?>
                                                <img src="../assets/uploads/photos/<?php echo htmlspecialchars($mentor['profile_photo']); ?>" 
                                                     class="profile-photo-sm me-2" alt="Profile">
                                            <?php else: ?>
                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2" 
                                                     style="width: 40px; height: 40px; font-size: 16px;">
                                                    <?php echo strtoupper(substr($mentor['name'], 0, 1)); ?>
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <strong><?php echo htmlspecialchars($mentor['name']); ?></strong>
                                                <?php if ($mentor['qualification']): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($mentor['qualification']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="mailto:<?php echo htmlspecialchars($mentor['email']); ?>">
                                            <?php echo htmlspecialchars($mentor['email']); ?>
                                        </a>
                                        <?php if ($mentor['phone']): ?>
                                            <br><small class="text-muted">
                                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($mentor['phone']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($mentor['specialization']): ?>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($mentor['specialization']); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Not specified</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <span class="me-2"><?php echo $mentor['current_mentees']; ?>/<?php echo $mentor['max_mentees']; ?></span>
                                            <?php 
                                            $percentage = ($mentor['current_mentees'] / $mentor['max_mentees']) * 100;
                                            $color = $percentage >= 90 ? 'danger' : ($percentage >= 70 ? 'warning' : 'success');
                                            ?>
                                            <div class="progress" style="width: 60px; height: 8px;">
                                                <div class="progress-bar bg-<?php echo $color; ?>" 
                                                     style="width: <?php echo $percentage; ?>%"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $mentor['status']; ?>">
                                            <?php echo ucfirst($mentor['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="view_mentor.php?id=<?php echo $mentor['mentor_id']; ?>" 
                                               class="btn btn-sm btn-outline-info" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit_mentor.php?id=<?php echo $mentor['mentor_id']; ?>" 
                                               class="btn btn-sm btn-outline-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?action=toggle_status&id=<?php echo $mentor['mentor_id']; ?>" 
                                               class="btn btn-sm btn-outline-warning" 
                                               title="<?php echo $mentor['status'] == 'active' ? 'Deactivate' : 'Activate'; ?>"
                                               onclick="return confirm('Are you sure you want to change the status?')">
                                                <i class="fas fa-<?php echo $mentor['status'] == 'active' ? 'pause' : 'play'; ?>"></i>
                                            </a>
                                            <?php if ($mentor['current_mentees'] == 0): ?>
                                                <a href="?action=delete&id=<?php echo $mentor['mentor_id']; ?>" 
                                                   class="btn btn-sm btn-outline-danger" title="Delete"
                                                   onclick="return confirm('Are you sure you want to delete this mentor?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Mentors pagination">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                            </li>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fas fa-chalkboard-teacher fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No mentors found</h5>
                    <p class="text-muted">
                        <?php if (!empty($search)): ?>
                            No mentors match your search criteria.
                        <?php else: ?>
                            Start by adding your first mentor to the system.
                        <?php endif; ?>
                    </p>
                    <a href="add_mentor.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Add First Mentor
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>

<script>
function exportMentors() {
    const search = '<?php echo addslashes($search); ?>';
    window.open(`reports.php?export=mentors&search=${encodeURIComponent(search)}`, '_blank');
}
</script>