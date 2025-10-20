<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole(['admin']);

$user = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_student':
                $name = trim($_POST['name']);
                $email = trim($_POST['email']);
                $password = $_POST['password'];
                $roll_no = trim($_POST['roll_no']);
                $year = (int)$_POST['year'];
                $section = trim($_POST['section']);
                $gender = $_POST['gender'];
                $dob = $_POST['date_of_birth'];
                $phone = trim($_POST['phone']);
                $address = trim($_POST['address']);
                $blood_group = $_POST['blood_group'];
                $emergency_contact_name = trim($_POST['emergency_contact_name']);
                $emergency_contact_phone = trim($_POST['emergency_contact_phone']);
                $project_title = trim($_POST['project_title']);
                $project_domain = $_POST['project_domain'];
                $seeking_guidance = isset($_POST['seeking_guidance']) ? 1 : 0;
                $higher_studies = isset($_POST['higher_studies']) ? 1 : 0;
                $placement_focused = isset($_POST['placement_focused']) ? 1 : 0;

                try {
                    $db->getConnection()->beginTransaction();
                    
                    // Create user account
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $db->query(
                        "INSERT INTO users (email, password, name, role) VALUES (?, ?, ?, 'student')",
                        [$email, $hashed_password, $name]
                    );
                    $user_id = $db->lastInsertId();
                    
                    // Create student record
                    $db->query(
                        "INSERT INTO students (user_id, roll_no, year, section, gender, date_of_birth, phone, address, blood_group, emergency_contact_name, emergency_contact_phone, project_title, project_domain, seeking_guidance, higher_studies, placement_focused) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                        [$user_id, $roll_no, $year, $section, $gender, $dob, $phone, $address, $blood_group, $emergency_contact_name, $emergency_contact_phone, $project_title, $project_domain, $seeking_guidance, $higher_studies, $placement_focused]
                    );
                    
                    $db->getConnection()->commit();
                    $_SESSION['success'] = 'Student added successfully!';
                } catch (Exception $e) {
                    $db->getConnection()->rollBack();
                    $_SESSION['error'] = 'Error adding student: ' . $e->getMessage();
                }
                break;
                
            case 'delete_student':
                $student_id = (int)$_POST['student_id'];
                try {
                    $db->getConnection()->beginTransaction();
                    
                    // Get user_id first
                    $student = $db->fetchOne("SELECT user_id FROM students WHERE id = ?", [$student_id]);
                    if ($student) {
                        // Delete student record (cascades to allocations, meetings, etc.)
                        $db->query("DELETE FROM students WHERE id = ?", [$student_id]);
                        // Delete user account
                        $db->query("DELETE FROM users WHERE id = ?", [$student['user_id']]);
                    }
                    
                    $db->getConnection()->commit();
                    $_SESSION['success'] = 'Student deleted successfully!';
                } catch (Exception $e) {
                    $db->getConnection()->rollBack();
                    $_SESSION['error'] = 'Error deleting student: ' . $e->getMessage();
                }
                break;
        }
    }
}

// Get all students with mentor information
$students = $db->fetchAll("
    SELECT s.*, u.name, u.email, u.is_active,
           m.name as mentor_name, m.employee_id as mentor_employee_id,
           a.status as allocation_status, a.allocated_date
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN allocations a ON s.id = a.student_id AND a.status = 'active'
    LEFT JOIN mentors m2 ON a.mentor_id = m2.id
    LEFT JOIN users m ON m2.user_id = m.id
    ORDER BY s.created_at DESC
");

// Get mentors for allocation
$mentors = $db->fetchAll("
    SELECT m.*, u.name 
    FROM mentors m 
    JOIN users u ON m.user_id = u.id 
    WHERE u.is_active = 1
    ORDER BY u.name
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Management - SMAPTS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="bg-primary text-white py-3">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-2">
                    <img src="../assets/images/bit-logo.png" alt="BIT Logo" class="img-fluid" style="max-height: 60px;">
                </div>
                <div class="col-md-8 text-center">
                    <h4 class="mb-0">BANGALORE INSTITUTE OF TECHNOLOGY</h4>
                    <p class="mb-0">DEPARTMENT OF INFORMATION SCIENCE AND ENGINEERING</p>
                    <h5 class="mb-0 mt-2">🎓 Smart Mentorship and Academic Performance Tracking System</h5>
                </div>
                <div class="col-md-2 text-end">
                    <div class="dropdown">
                        <button class="btn btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($user['name']); ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-edit"></i> Profile</a></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../includes/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-md-block sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="students.php">
                                <i class="fas fa-user-graduate"></i> Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="mentors.php">
                                <i class="fas fa-chalkboard-teacher"></i> Mentors
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="allocations.php">
                                <i class="fas fa-link"></i> Allocations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="meetings.php">
                                <i class="fas fa-calendar-alt"></i> Meetings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="analytics.php">
                                <i class="fas fa-chart-line"></i> Analytics
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell"></i> Notifications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-file-export"></i> Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="settings.php">
                                <i class="fas fa-cog"></i> Settings
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Student Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                            <i class="fas fa-plus"></i> Add Student
                        </button>
                    </div>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Students Table -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-user-graduate"></i> All Students (<?php echo count($students); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="studentsTable">
                                <thead>
                                    <tr>
                                        <th>Roll No</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Year/Section</th>
                                        <th>Mentor</th>
                                        <th>Project Domain</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['roll_no']); ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if ($student['profile_photo']): ?>
                                                    <img src="../uploads/profiles/<?php echo htmlspecialchars($student['profile_photo']); ?>" 
                                                         class="profile-img me-2" alt="Profile">
                                                <?php else: ?>
                                                    <div class="profile-img me-2 bg-secondary d-flex align-items-center justify-content-center">
                                                        <i class="fas fa-user text-white"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <?php echo htmlspecialchars($student['name']); ?>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($student['email']); ?></td>
                                        <td><?php echo $student['year'] . '/' . $student['section']; ?></td>
                                        <td>
                                            <?php if ($student['mentor_name']): ?>
                                                <span class="text-success"><?php echo htmlspecialchars($student['mentor_name']); ?></span>
                                                <br><small class="text-muted"><?php echo $student['mentor_employee_id']; ?></small>
                                            <?php else: ?>
                                                <span class="text-warning">Not Assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $student['project_domain']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $student['is_active'] ? 'success' : 'danger'; ?>">
                                                <?php echo $student['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                        onclick="viewStudent(<?php echo $student['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-success" 
                                                        onclick="editStudent(<?php echo $student['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($student['mentor_name']): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-warning" 
                                                            onclick="reallocateStudent(<?php echo $student['id']; ?>)">
                                                        <i class="fas fa-exchange-alt"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-sm btn-outline-info" 
                                                            onclick="allocateStudent(<?php echo $student['id']; ?>)">
                                                        <i class="fas fa-link"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                                        onclick="deleteStudent(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['name']); ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Student Modal -->
    <div class="modal fade" id="addStudentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus"></i> Add New Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="add_student">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password *</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="roll_no" class="form-label">Roll Number *</label>
                                    <input type="text" class="form-control" id="roll_no" name="roll_no" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="year" class="form-label">Year *</label>
                                    <select class="form-select" id="year" name="year" required>
                                        <option value="">Select Year</option>
                                        <option value="1">1st Year</option>
                                        <option value="2">2nd Year</option>
                                        <option value="3">3rd Year</option>
                                        <option value="4">4th Year</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="section" class="form-label">Section *</label>
                                    <input type="text" class="form-control" id="section" name="section" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="gender" class="form-label">Gender *</label>
                                    <select class="form-select" id="gender" name="gender" required>
                                        <option value="">Select Gender</option>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="date_of_birth" class="form-label">Date of Birth *</label>
                                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="blood_group" class="form-label">Blood Group</label>
                                    <select class="form-select" id="blood_group" name="blood_group">
                                        <option value="">Select Blood Group</option>
                                        <option value="A+">A+</option>
                                        <option value="A-">A-</option>
                                        <option value="B+">B+</option>
                                        <option value="B-">B-</option>
                                        <option value="AB+">AB+</option>
                                        <option value="AB-">AB-</option>
                                        <option value="O+">O+</option>
                                        <option value="O-">O-</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="emergency_contact_name" class="form-label">Emergency Contact Name</label>
                                    <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="emergency_contact_phone" class="form-label">Emergency Contact Phone</label>
                                    <input type="tel" class="form-control" id="emergency_contact_phone" name="emergency_contact_phone">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="project_title" class="form-label">Project Title</label>
                                    <input type="text" class="form-control" id="project_title" name="project_title">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="project_domain" class="form-label">Project Domain</label>
                                    <select class="form-select" id="project_domain" name="project_domain">
                                        <option value="Other">Select Domain</option>
                                        <option value="AI">Artificial Intelligence</option>
                                        <option value="Web Development">Web Development</option>
                                        <option value="IoT">Internet of Things</option>
                                        <option value="Data Science">Data Science</option>
                                        <option value="Mobile Development">Mobile Development</option>
                                        <option value="Cybersecurity">Cybersecurity</option>
                                        <option value="Cloud Computing">Cloud Computing</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="seeking_guidance" name="seeking_guidance">
                                    <label class="form-check-label" for="seeking_guidance">
                                        Seeking Project Guidance
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="higher_studies" name="higher_studies">
                                    <label class="form-check-label" for="higher_studies">
                                        Interested in Higher Studies
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="placement_focused" name="placement_focused">
                                    <label class="form-check-label" for="placement_focused">
                                        Placement Focused
                                    </label>
                                </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewStudent(id) {
            // Implementation for viewing student details
            alert('View student: ' + id);
        }

        function editStudent(id) {
            // Implementation for editing student
            alert('Edit student: ' + id);
        }

        function allocateStudent(id) {
            // Implementation for allocating mentor
            alert('Allocate mentor for student: ' + id);
        }

        function reallocateStudent(id) {
            // Implementation for reallocating mentor
            alert('Reallocate mentor for student: ' + id);
        }

        function deleteStudent(id, name) {
            if (confirm('Are you sure you want to delete student "' + name + '"? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_student">
                    <input type="hidden" name="student_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Initialize DataTable if needed
        $(document).ready(function() {
            $('#studentsTable').DataTable({
                "pageLength": 25,
                "order": [[ 0, "desc" ]]
            });
        });
    </script>
</body>
</html>