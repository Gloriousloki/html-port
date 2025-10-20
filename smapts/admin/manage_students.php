<?php
/**
 * Manage Students
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['admin']);
$page_title = 'Manage Students';

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add' || $_POST['action'] == 'edit') {
            $student_id = $_POST['student_id'] ?? null;
            $name = sanitize($_POST['name']);
            $roll_no = sanitize($_POST['roll_no']);
            $email = sanitize($_POST['email']);
            $phone = sanitize($_POST['phone']);
            $gender = sanitize($_POST['gender']);
            $year = (int)$_POST['year'];
            $section = sanitize($_POST['section']);
            $preferred_domain = sanitize($_POST['preferred_domain']);
            $career_interest = sanitize($_POST['career_interest']);
            $username = sanitize($_POST['username']);
            $password = $_POST['password'];
            
            try {
                $db->beginTransaction();
                
                if ($_POST['action'] == 'add') {
                    // Create user account
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $query = "INSERT INTO users (username, password, role, email) VALUES (:username, :password, 'student', :email)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':username', $username);
                    $stmt->bindParam(':password', $hashedPassword);
                    $stmt->bindParam(':email', $email);
                    $stmt->execute();
                    
                    $user_id = $db->lastInsertId();
                    
                    // Create student profile
                    $query = "INSERT INTO students (user_id, name, roll_no, email, phone, gender, year, section, preferred_domain, career_interest, seeks_project_guidance) 
                              VALUES (:user_id, :name, :roll_no, :email, :phone, :gender, :year, :section, :preferred_domain, :career_interest, 1)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':roll_no', $roll_no);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':gender', $gender);
                    $stmt->bindParam(':year', $year);
                    $stmt->bindParam(':section', $section);
                    $stmt->bindParam(':preferred_domain', $preferred_domain);
                    $stmt->bindParam(':career_interest', $career_interest);
                    $stmt->execute();
                    
                    // Create initial KPI metrics
                    $new_student_id = $db->lastInsertId();
                    $query = "INSERT INTO kpi_metrics (student_id, metric_date) VALUES (:student_id, CURDATE())";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':student_id', $new_student_id);
                    $stmt->execute();
                    
                    $success = 'Student added successfully!';
                } else {
                    // Update student
                    $query = "UPDATE students SET name = :name, roll_no = :roll_no, email = :email, 
                              phone = :phone, gender = :gender, year = :year, section = :section,
                              preferred_domain = :preferred_domain, career_interest = :career_interest
                              WHERE student_id = :student_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':roll_no', $roll_no);
                    $stmt->bindParam(':email', $email);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':gender', $gender);
                    $stmt->bindParam(':year', $year);
                    $stmt->bindParam(':section', $section);
                    $stmt->bindParam(':preferred_domain', $preferred_domain);
                    $stmt->bindParam(':career_interest', $career_interest);
                    $stmt->bindParam(':student_id', $student_id);
                    $stmt->execute();
                    
                    $success = 'Student updated successfully!';
                }
                
                $db->commit();
            } catch (PDOException $e) {
                $db->rollBack();
                $error = 'Error: ' . $e->getMessage();
            }
        } elseif ($_POST['action'] == 'delete') {
            $student_id = $_POST['student_id'];
            
            try {
                $query = "DELETE FROM students WHERE student_id = :student_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':student_id', $student_id);
                $stmt->execute();
                
                $success = 'Student deleted successfully!';
            } catch (PDOException $e) {
                $error = 'Error deleting student: ' . $e->getMessage();
            }
        }
    }
}

// Get all students
$query = "SELECT s.*, m.name as mentor_name, u.username, u.is_active 
          FROM students s 
          LEFT JOIN mentors m ON s.mentor_id = m.mentor_id
          JOIN users u ON s.user_id = u.user_id
          ORDER BY s.roll_no";
$stmt = $db->prepare($query);
$stmt->execute();
$students = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="bi bi-person-badge"></i> Manage Students</h2>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                    <i class="bi bi-person-plus"></i> Add New Student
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
                            <th>Roll No</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Year</th>
                            <th>Section</th>
                            <th>Domain</th>
                            <th>Mentor</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['roll_no']); ?></td>
                                <td><?php echo htmlspecialchars($student['name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo $student['year']; ?></td>
                                <td><?php echo htmlspecialchars($student['section']); ?></td>
                                <td><?php echo htmlspecialchars($student['preferred_domain']); ?></td>
                                <td>
                                    <?php if ($student['mentor_name']): ?>
                                        <span class="badge bg-success"><?php echo htmlspecialchars($student['mentor_name']); ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Not Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="view_student.php?id=<?php echo $student['student_id']; ?>" class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <button class="btn btn-sm btn-warning" onclick="editStudent(<?php echo htmlspecialchars(json_encode($student)); ?>)">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" style="display: inline;" onsubmit="return confirmDelete('Are you sure you want to delete this student?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="student_id" value="<?php echo $student['student_id']; ?>">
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

<!-- Add Student Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Roll No *</label>
                            <input type="text" name="roll_no" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Name *</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Gender *</label>
                            <select name="gender" class="form-control" required>
                                <option value="">Select...</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Year *</label>
                            <select name="year" class="form-control" required>
                                <option value="">Select...</option>
                                <option value="1">1st Year</option>
                                <option value="2">2nd Year</option>
                                <option value="3">3rd Year</option>
                                <option value="4">4th Year</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Section *</label>
                            <input type="text" name="section" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Preferred Domain *</label>
                            <select name="preferred_domain" class="form-control" required>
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
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Career Interest *</label>
                            <select name="career_interest" class="form-control" required>
                                <option value="">Select...</option>
                                <option value="Higher Studies">Higher Studies</option>
                                <option value="Placements">Placements</option>
                                <option value="Both">Both</option>
                                <option value="Undecided">Undecided</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username (for login) *</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password *</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="student_id" id="edit_student_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Roll No *</label>
                            <input type="text" name="roll_no" id="edit_roll_no" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Name *</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" id="edit_phone" class="form-control">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Gender *</label>
                            <select name="gender" id="edit_gender" class="form-control" required>
                                <option value="">Select...</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Year *</label>
                            <select name="year" id="edit_year" class="form-control" required>
                                <option value="">Select...</option>
                                <option value="1">1st Year</option>
                                <option value="2">2nd Year</option>
                                <option value="3">3rd Year</option>
                                <option value="4">4th Year</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Section *</label>
                            <input type="text" name="section" id="edit_section" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Preferred Domain *</label>
                            <select name="preferred_domain" id="edit_preferred_domain" class="form-control" required>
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
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Career Interest *</label>
                            <select name="career_interest" id="edit_career_interest" class="form-control" required>
                                <option value="">Select...</option>
                                <option value="Higher Studies">Higher Studies</option>
                                <option value="Placements">Placements</option>
                                <option value="Both">Both</option>
                                <option value="Undecided">Undecided</option>
                            </select>
                        </div>
                    </div>
                    <input type="hidden" name="username" id="edit_username">
                    <input type="hidden" name="password" value="">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editStudent(student) {
    document.getElementById('edit_student_id').value = student.student_id;
    document.getElementById('edit_roll_no').value = student.roll_no;
    document.getElementById('edit_name').value = student.name;
    document.getElementById('edit_email').value = student.email;
    document.getElementById('edit_phone').value = student.phone || '';
    document.getElementById('edit_gender').value = student.gender;
    document.getElementById('edit_year').value = student.year;
    document.getElementById('edit_section').value = student.section;
    document.getElementById('edit_preferred_domain').value = student.preferred_domain;
    document.getElementById('edit_career_interest').value = student.career_interest;
    document.getElementById('edit_username').value = student.username;
    
    new bootstrap.Modal(document.getElementById('editStudentModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
