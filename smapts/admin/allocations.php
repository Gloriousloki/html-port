<?php
/**
 * Mentor-Student Allocations
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/allocation_engine.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['admin']);
$page_title = 'Mentor Allocations';

$success = '';
$error = '';

$allocationEngine = new AllocationEngine($db);

// Handle auto allocation
if (isset($_GET['action']) && $_GET['action'] == 'auto') {
    $result = $allocationEngine->autoAllocate($_SESSION['user_id']);
    
    if ($result['success']) {
        $success = $result['allocated'] . ' students allocated successfully!';
        if (!empty($result['errors'])) {
            $error = implode('<br>', $result['errors']);
        }
    } else {
        $error = $result['message'];
    }
}

// Handle manual allocation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'allocate') {
            $student_id = $_POST['student_id'];
            $mentor_id = $_POST['mentor_id'];
            
            if ($allocationEngine->allocateStudent($student_id, $mentor_id, 'Manual', $_SESSION['user_id'])) {
                $success = 'Student allocated successfully!';
            } else {
                $error = 'Failed to allocate student';
            }
        } elseif ($_POST['action'] == 'deallocate') {
            $student_id = $_POST['student_id'];
            
            if ($allocationEngine->deallocateStudent($student_id)) {
                $success = 'Student deallocated successfully!';
            } else {
                $error = 'Failed to deallocate student';
            }
        }
    }
}

// Get allocation statistics
$query = "SELECT 
          (SELECT COUNT(*) FROM students) as total_students,
          (SELECT COUNT(*) FROM students WHERE mentor_id IS NOT NULL) as allocated_students,
          (SELECT COUNT(*) FROM students WHERE mentor_id IS NULL) as unallocated_students,
          (SELECT COUNT(*) FROM mentors) as total_mentors";
$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch();

// Get all allocations
$query = "SELECT s.*, m.name as mentor_name, m.employee_id, m.specialization, a.allocation_type, a.allocated_at
          FROM students s
          LEFT JOIN mentors m ON s.mentor_id = m.mentor_id
          LEFT JOIN allocations a ON s.student_id = a.student_id AND a.is_active = 1
          ORDER BY s.roll_no";
$stmt = $db->prepare($query);
$stmt->execute();
$allocations = $stmt->fetchAll();

// Get unallocated students
$query = "SELECT * FROM students WHERE mentor_id IS NULL ORDER BY roll_no";
$stmt = $db->prepare($query);
$stmt->execute();
$unallocated = $stmt->fetchAll();

// Get all mentors
$query = "SELECT * FROM mentors ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$mentors = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="bi bi-diagram-3"></i> Mentor-Student Allocations</h2>
            </div>
            <div class="col-md-6 text-end">
                <a href="?action=auto" class="btn btn-success" onclick="return confirm('This will automatically allocate unassigned students to mentors. Continue?')">
                    <i class="bi bi-magic"></i> Auto Allocate
                </a>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#manualAllocateModal">
                    <i class="bi bi-plus-circle"></i> Manual Allocate
                </button>
            </div>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-warning alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <h3><?php echo $stats['total_students']; ?></h3>
                    <p><i class="bi bi-people"></i> Total Students</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card success">
                    <h3><?php echo $stats['allocated_students']; ?></h3>
                    <p><i class="bi bi-check-circle"></i> Allocated</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card warning">
                    <h3><?php echo $stats['unallocated_students']; ?></h3>
                    <p><i class="bi bi-exclamation-circle"></i> Unallocated</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <h3><?php echo $stats['total_mentors']; ?></h3>
                    <p><i class="bi bi-person-badge"></i> Mentors</p>
                </div>
            </div>
        </div>
        
        <!-- Allocations Table -->
        <div class="dashboard-card">
            <h4><i class="bi bi-table"></i> All Allocations</h4>
            <div class="table-responsive mt-3">
                <table class="table table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th>Roll No</th>
                            <th>Student Name</th>
                            <th>Domain</th>
                            <th>Mentor</th>
                            <th>Specialization</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allocations as $allocation): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($allocation['roll_no']); ?></td>
                                <td><?php echo htmlspecialchars($allocation['name']); ?></td>
                                <td><?php echo htmlspecialchars($allocation['preferred_domain']); ?></td>
                                <td>
                                    <?php if ($allocation['mentor_name']): ?>
                                        <strong><?php echo htmlspecialchars($allocation['mentor_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($allocation['employee_id']); ?></small>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Not Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($allocation['specialization'] ?? '-'); ?></td>
                                <td>
                                    <?php if ($allocation['allocation_type']): ?>
                                        <span class="badge bg-<?php echo $allocation['allocation_type'] == 'Auto' ? 'primary' : 'secondary'; ?>">
                                            <?php echo $allocation['allocation_type']; ?>
                                        </span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo $allocation['allocated_at'] ? formatDate($allocation['allocated_at']) : '-'; ?>
                                </td>
                                <td>
                                    <?php if ($allocation['mentor_name']): ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to deallocate this student?')">
                                            <input type="hidden" name="action" value="deallocate">
                                            <input type="hidden" name="student_id" value="<?php echo $allocation['student_id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="bi bi-x-circle"></i> Deallocate
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-primary" onclick="showAllocateModal(<?php echo $allocation['student_id']; ?>, '<?php echo htmlspecialchars($allocation['name']); ?>')">
                                            <i class="bi bi-plus-circle"></i> Allocate
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Manual Allocation Modal -->
<div class="modal fade" id="manualAllocateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Manual Allocation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="allocate">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Select Student *</label>
                        <select name="student_id" id="student_select" class="form-control" required>
                            <option value="">Select student...</option>
                            <?php foreach ($unallocated as $student): ?>
                                <option value="<?php echo $student['student_id']; ?>">
                                    <?php echo htmlspecialchars($student['roll_no']) . ' - ' . htmlspecialchars($student['name']) . ' (' . htmlspecialchars($student['preferred_domain']) . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Select Mentor *</label>
                        <select name="mentor_id" class="form-control" required>
                            <option value="">Select mentor...</option>
                            <?php foreach ($mentors as $mentor): ?>
                                <option value="<?php echo $mentor['mentor_id']; ?>">
                                    <?php echo htmlspecialchars($mentor['name']) . ' - ' . htmlspecialchars($mentor['specialization']) . ' (' . $mentor['current_mentees'] . '/' . $mentor['max_mentees'] . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Allocate</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showAllocateModal(studentId, studentName) {
    document.getElementById('student_select').value = studentId;
    new bootstrap.Modal(document.getElementById('manualAllocateModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
