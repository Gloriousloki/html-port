<?php
/**
 * Manage Mentors
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['admin']);
$page_title = 'Manage Mentors';

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add' || $_POST['action'] == 'edit') {
            $mentor_id = $_POST['mentor_id'] ?? null;
            $name = sanitize($_POST['name']);
            $employee_id = sanitize($_POST['employee_id']);
            $email = sanitize($_POST['email']);
            $phone = sanitize($_POST['phone']);
            $specialization = sanitize($_POST['specialization']);
            $max_mentees = (int)$_POST['max_mentees'];
            $username = sanitize($_POST['username']);
            $password = $_POST['password'];
            
            try {
                $db->beginTransaction();
                
                if ($_POST['action'] == 'add') {
                    // Create user account
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $query = "INSERT INTO users (username, password, role, email) VALUES (:username, :password, 'mentor', :email)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':username', $username);
                    $stmt->bindParam(':password', $hashedPassword);
                    $stmt->bindParam(':email', $email);
                    $stmt->execute();
                    
                    $user_id = $db->lastInsertId();
                    
                    // Create mentor profile
                    $query = "INSERT INTO mentors (user_id, name, employee_id, email, phone, specialization, max_mentees) 
                              VALUES (:user_id, :name, :employee_id, :email, :phone, :specialization, :max_mentees)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':employee_id', $employee_id);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':specialization', $specialization);
                    $stmt->bindParam(':max_mentees', $max_mentees);
                    $stmt->execute();
                    
                    $success = 'Mentor added successfully!';
                } else {
                    // Update mentor
                    $query = "UPDATE mentors SET name = :name, employee_id = :employee_id, email = :email, 
                              phone = :phone, specialization = :specialization, max_mentees = :max_mentees
                              WHERE mentor_id = :mentor_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':employee_id', $employee_id);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':specialization', $specialization);
                    $stmt->bindParam(':max_mentees', $max_mentees);
                    $stmt->bindParam(':mentor_id', $mentor_id);
                    $stmt->execute();
                    
                    // Update user email
                    $query = "UPDATE users u JOIN mentors m ON u.user_id = m.user_id 
                              SET u.email = :email WHERE m.mentor_id = :mentor_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':mentor_id', $mentor_id);
                    $stmt->execute();
                    
                    $success = 'Mentor updated successfully!';
                }
                
                $db->commit();
            } catch (PDOException $e) {
                $db->rollBack();
                $error = 'Error: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] == 'delete') {
            $mentor_id = $_POST['mentor_id'];
            
            try {
                $query = "DELETE FROM mentors WHERE mentor_id = :mentor_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':mentor_id', $mentor_id);
                $stmt->execute();
                
                $success = 'Mentor deleted successfully!';
            } catch (PDOException $e) {
                $error = 'Error deleting mentor: ' . $e->getMessage();
            }
        }
    }
}

// Get all mentors
$query = "SELECT m.*, u.username, u.is_active FROM mentors m JOIN users u ON m.user_id = u.user_id ORDER BY m.name";
$stmt = $db->prepare($query);
$stmt->execute();
$mentors = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="bi bi-people"></i> Manage Mentors</h2>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMentorModal">
                    <i class="bi bi-person-plus"></i> Add New Mentor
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
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="dashboard-card">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th>Employee ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Specialization</th>
                            <th>Mentees</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mentors as $mentor): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($mentor['employee_id']); ?></td>
                                <td><?php echo htmlspecialchars($mentor['name']); ?></td>
                                <td><?php echo htmlspecialchars($mentor['email']); ?></td>
                                <td><?php echo htmlspecialchars($mentor['phone']); ?></td>
                                <td><?php echo htmlspecialchars($mentor['specialization']); ?></td>
                                <td>
                                    <span class="badge bg-info">
                                        <?php echo $mentor['current_mentees']; ?> / <?php echo $mentor['max_mentees']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($mentor['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editMentor(<?php echo htmlspecialchars(json_encode($mentor)); ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" style="display: inline;" onsubmit="return confirmDelete('Are you sure you want to delete this mentor?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="mentor_id" value="<?php echo $mentor['mentor_id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Mentor Modal -->
<div class="modal fade" id="addMentorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Mentor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Employee ID *</label>
                        <input type="text" name="employee_id" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Specialization *</label>
                        <select name="specialization" class="form-control" required>
                            <option value="">Select...</option>
                            <option value="Artificial Intelligence">Artificial Intelligence</option>
                            <option value="Machine Learning">Machine Learning</option>
                            <option value="Data Science">Data Science</option>
                            <option value="Web Development">Web Development</option>
                            <option value="Mobile Development">Mobile Development</option>
                            <option value="IoT">Internet of Things</option>
                            <option value="Cyber Security">Cyber Security</option>
                            <option value="Cloud Computing">Cloud Computing</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Max Mentees *</label>
                        <input type="number" name="max_mentees" class="form-control" value="10" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password *</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Mentor</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Mentor Modal -->
<div class="modal fade" id="editMentorModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Mentor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="mentor_id" id="edit_mentor_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Employee ID *</label>
                        <input type="text" name="employee_id" id="edit_employee_id" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Specialization *</label>
                        <select name="specialization" id="edit_specialization" class="form-control" required>
                            <option value="">Select...</option>
                            <option value="Artificial Intelligence">Artificial Intelligence</option>
                            <option value="Machine Learning">Machine Learning</option>
                            <option value="Data Science">Data Science</option>
                            <option value="Web Development">Web Development</option>
                            <option value="Mobile Development">Mobile Development</option>
                            <option value="IoT">Internet of Things</option>
                            <option value="Cyber Security">Cyber Security</option>
                            <option value="Cloud Computing">Cloud Computing</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Max Mentees *</label>
                        <input type="number" name="max_mentees" id="edit_max_mentees" class="form-control" required>
                    </div>
                    <input type="hidden" name="username" id="edit_username">
                    <input type="hidden" name="password" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Mentor</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editMentor(mentor) {
    document.getElementById('edit_mentor_id').value = mentor.mentor_id;
    document.getElementById('edit_employee_id').value = mentor.employee_id;
    document.getElementById('edit_name').value = mentor.name;
    document.getElementById('edit_email').value = mentor.email;
    document.getElementById('edit_phone').value = mentor.phone || '';
    document.getElementById('edit_specialization').value = mentor.specialization;
    document.getElementById('edit_max_mentees').value = mentor.max_mentees;
    document.getElementById('edit_username').value = mentor.username;
    
    new bootstrap.Modal(document.getElementById('editMentorModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
