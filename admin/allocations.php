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
            case 'auto_allocate':
                try {
                    // Get all unassigned students
                    $unassigned_students = $db->fetchAll("
                        SELECT s.*, u.name, u.email
                        FROM students s
                        JOIN users u ON s.user_id = u.id
                        LEFT JOIN allocations a ON s.id = a.student_id AND a.status = 'active'
                        WHERE a.id IS NULL AND u.is_active = 1
                        ORDER BY s.created_at ASC
                    ");
                    
                    // Get all mentors with their current mentee count
                    $mentors = $db->fetchAll("
                        SELECT m.*, u.name, u.email,
                               COUNT(a.id) as current_mentees
                        FROM mentors m
                        JOIN users u ON m.user_id = u.id
                        LEFT JOIN allocations a ON m.id = a.mentor_id AND a.status = 'active'
                        WHERE u.is_active = 1
                        GROUP BY m.id
                        ORDER BY current_mentees ASC, u.name ASC
                    ");
                    
                    $allocations_made = 0;
                    
                    foreach ($unassigned_students as $student) {
                        $best_mentor = null;
                        $best_score = -1;
                        
                        foreach ($mentors as $mentor) {
                            // Check if mentor has capacity
                            if ($mentor['current_mentees'] >= $mentor['max_mentees']) {
                                continue;
                            }
                            
                            $score = 0;
                            
                            // Domain matching (highest priority)
                            if ($student['project_domain'] !== 'Other' && 
                                stripos($mentor['specialization'], $student['project_domain']) !== false) {
                                $score += 50;
                            }
                            
                            // Seeking guidance preference
                            if ($student['seeking_guidance'] && 
                                stripos($mentor['specialization'], 'Project') !== false) {
                                $score += 20;
                            }
                            
                            // Higher studies preference
                            if ($student['higher_studies'] && 
                                stripos($mentor['specialization'], 'Research') !== false) {
                                $score += 15;
                            }
                            
                            // Placement preference
                            if ($student['placement_focused'] && 
                                stripos($mentor['specialization'], 'Industry') !== false) {
                                $score += 15;
                            }
                            
                            // Load balancing (prefer mentors with fewer mentees)
                            $score += (10 - $mentor['current_mentees']);
                            
                            if ($score > $best_score) {
                                $best_score = $score;
                                $best_mentor = $mentor;
                            }
                        }
                        
                        if ($best_mentor) {
                            // Create allocation
                            $db->query("
                                INSERT INTO allocations (mentor_id, student_id, allocation_reason, status) 
                                VALUES (?, ?, ?, 'active')
                            ", [
                                $best_mentor['id'], 
                                $student['id'], 
                                "Auto-allocated based on domain match: {$student['project_domain']} (Score: {$best_score})"
                            ]);
                            
                            // Update mentor's current mentee count
                            $best_mentor['current_mentees']++;
                            $allocations_made++;
                            
                            // Create notification for student
                            $db->query("
                                INSERT INTO notifications (user_id, title, message, type, related_id, related_type) 
                                VALUES (?, ?, ?, 'success', ?, 'allocation')
                            ", [
                                $student['user_id'],
                                'Mentor Assigned',
                                "You have been assigned to {$best_mentor['name']} as your mentor.",
                                $best_mentor['id']
                            ]);
                        }
                    }
                    
                    $_SESSION['success'] = "Auto-allocation completed! {$allocations_made} students assigned to mentors.";
                } catch (Exception $e) {
                    $_SESSION['error'] = 'Error during auto-allocation: ' . $e->getMessage();
                }
                break;
                
            case 'manual_allocate':
                $mentor_id = (int)$_POST['mentor_id'];
                $student_id = (int)$_POST['student_id'];
                $reason = trim($_POST['reason']);
                
                try {
                    // Check if student is already allocated
                    $existing = $db->fetchOne("
                        SELECT id FROM allocations 
                        WHERE student_id = ? AND status = 'active'
                    ", [$student_id]);
                    
                    if ($existing) {
                        $_SESSION['error'] = 'Student is already assigned to a mentor.';
                    } else {
                        // Check mentor capacity
                        $mentor = $db->fetchOne("
                            SELECT m.*, COUNT(a.id) as current_mentees
                            FROM mentors m
                            LEFT JOIN allocations a ON m.id = a.mentor_id AND a.status = 'active'
                            WHERE m.id = ?
                            GROUP BY m.id
                        ", [$mentor_id]);
                        
                        if ($mentor['current_mentees'] >= $mentor['max_mentees']) {
                            $_SESSION['error'] = 'Mentor has reached maximum mentee capacity.';
                        } else {
                            $db->query("
                                INSERT INTO allocations (mentor_id, student_id, allocation_reason, status) 
                                VALUES (?, ?, ?, 'active')
                            ", [$mentor_id, $student_id, $reason]);
                            
                            // Get student info for notification
                            $student = $db->fetchOne("
                                SELECT u.name, u.id as user_id FROM students s
                                JOIN users u ON s.user_id = u.id
                                WHERE s.id = ?
                            ", [$student_id]);
                            
                            // Create notification
                            $db->query("
                                INSERT INTO notifications (user_id, title, message, type, related_id, related_type) 
                                VALUES (?, ?, ?, 'success', ?, 'allocation')
                            ", [
                                $student['user_id'],
                                'Mentor Assigned',
                                "You have been assigned to a mentor.",
                                $mentor_id
                            ]);
                            
                            $_SESSION['success'] = 'Student successfully assigned to mentor.';
                        }
                    }
                } catch (Exception $e) {
                    $_SESSION['error'] = 'Error assigning mentor: ' . $e->getMessage();
                }
                break;
                
            case 'deallocate':
                $allocation_id = (int)$_POST['allocation_id'];
                
                try {
                    $db->query("
                        UPDATE allocations 
                        SET status = 'inactive' 
                        WHERE id = ?
                    ", [$allocation_id]);
                    
                    $_SESSION['success'] = 'Allocation deactivated successfully.';
                } catch (Exception $e) {
                    $_SESSION['error'] = 'Error deactivating allocation: ' . $e->getMessage();
                }
                break;
        }
    }
}

// Get all allocations
$allocations = $db->fetchAll("
    SELECT a.*, 
           s.roll_no, s.year, s.section, s.project_domain,
           u1.name as student_name, u1.email as student_email,
           m.employee_id, m.department, m.designation,
           u2.name as mentor_name, u2.email as mentor_email
    FROM allocations a
    JOIN students s ON a.student_id = s.id
    JOIN users u1 ON s.user_id = u1.id
    JOIN mentors m ON a.mentor_id = m.id
    JOIN users u2 ON m.user_id = u2.id
    ORDER BY a.created_at DESC
");

// Get unassigned students
$unassigned_students = $db->fetchAll("
    SELECT s.*, u.name, u.email
    FROM students s
    JOIN users u ON s.user_id = u.id
    LEFT JOIN allocations a ON s.id = a.student_id AND a.status = 'active'
    WHERE a.id IS NULL AND u.is_active = 1
    ORDER BY s.created_at ASC
");

// Get mentors with capacity
$mentors = $db->fetchAll("
    SELECT m.*, u.name, u.email,
           COUNT(a.id) as current_mentees
    FROM mentors m
    JOIN users u ON m.user_id = u.id
    LEFT JOIN allocations a ON m.id = a.mentor_id AND a.status = 'active'
    WHERE u.is_active = 1
    GROUP BY m.id
    ORDER BY current_mentees ASC, u.name ASC
");

// Get allocation statistics
$stats = [
    'total_allocations' => count($allocations),
    'active_allocations' => count(array_filter($allocations, function($a) { return $a['status'] === 'active'; })),
    'unassigned_students' => count($unassigned_students),
    'mentors_with_capacity' => count(array_filter($mentors, function($m) { return $m['current_mentees'] < $m['max_mentees']; }))
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mentor Allocations - SMAPTS</title>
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
                            <a class="nav-link" href="students.php">
                                <i class="fas fa-user-graduate"></i> Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="mentors.php">
                                <i class="fas fa-chalkboard-teacher"></i> Mentors
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="allocations.php">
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
                    <h1 class="h2">Mentor Allocations</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#autoAllocateModal">
                                <i class="fas fa-magic"></i> Auto Allocate
                            </button>
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#manualAllocateModal">
                                <i class="fas fa-plus"></i> Manual Allocate
                            </button>
                        </div>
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

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-primary"><?php echo $stats['total_allocations']; ?></div>
                            <div class="stat-label">Total Allocations</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-success"><?php echo $stats['active_allocations']; ?></div>
                            <div class="stat-label">Active Allocations</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-warning"><?php echo $stats['unassigned_students']; ?></div>
                            <div class="stat-label">Unassigned Students</div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="stat-card">
                            <div class="stat-number text-info"><?php echo $stats['mentors_with_capacity']; ?></div>
                            <div class="stat-label">Mentors Available</div>
                        </div>
                    </div>
                </div>

                <!-- Allocations Table -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-link"></i> All Allocations (<?php echo count($allocations); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="allocationsTable">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Mentor</th>
                                        <th>Allocation Date</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allocations as $allocation): ?>
                                    <tr>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($allocation['student_name']); ?></strong><br>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($allocation['roll_no']); ?> | 
                                                    <?php echo $allocation['year'] . '/' . $allocation['section']; ?>
                                                </small><br>
                                                <span class="badge bg-info"><?php echo $allocation['project_domain']; ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <strong><?php echo htmlspecialchars($allocation['mentor_name']); ?></strong><br>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($allocation['employee_id']); ?> | 
                                                    <?php echo htmlspecialchars($allocation['designation']); ?>
                                                </small><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($allocation['department']); ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <small><?php echo date('M j, Y', strtotime($allocation['allocated_date'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($allocation['allocation_reason']); ?>">
                                                <?php echo htmlspecialchars($allocation['allocation_reason']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $allocation['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($allocation['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <?php if ($allocation['status'] === 'active'): ?>
                                                <button type="button" class="btn btn-sm btn-outline-warning" 
                                                        onclick="deallocate(<?php echo $allocation['id']; ?>, '<?php echo htmlspecialchars($allocation['student_name']); ?>')">
                                                    <i class="fas fa-unlink"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-outline-info" 
                                                        onclick="viewDetails(<?php echo $allocation['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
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

    <!-- Auto Allocate Modal -->
    <div class="modal fade" id="autoAllocateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-magic"></i> Auto Allocate Mentors</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>This will automatically assign unassigned students to mentors based on:</p>
                    <ul>
                        <li>Project domain matching with mentor specialization</li>
                        <li>Student preferences (guidance, higher studies, placement)</li>
                        <li>Mentor capacity and load balancing</li>
                    </ul>
                    <div class="alert alert-info">
                        <strong>Unassigned Students:</strong> <?php echo $stats['unassigned_students']; ?><br>
                        <strong>Available Mentors:</strong> <?php echo $stats['mentors_with_capacity']; ?>
                    </div>
                    <p class="text-muted">Are you sure you want to proceed with auto-allocation?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="auto_allocate">
                        <button type="submit" class="btn btn-primary">Proceed with Auto-Allocation</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Manual Allocate Modal -->
    <div class="modal fade" id="manualAllocateModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Manual Allocation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="manual_allocate">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="student_id" class="form-label">Select Student *</label>
                            <select class="form-select" id="student_id" name="student_id" required>
                                <option value="">Choose a student</option>
                                <?php foreach ($unassigned_students as $student): ?>
                                <option value="<?php echo $student['id']; ?>">
                                    <?php echo htmlspecialchars($student['name'] . ' (' . $student['roll_no'] . ') - ' . $student['project_domain']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="mentor_id" class="form-label">Select Mentor *</label>
                            <select class="form-select" id="mentor_id" name="mentor_id" required>
                                <option value="">Choose a mentor</option>
                                <?php foreach ($mentors as $mentor): ?>
                                <option value="<?php echo $mentor['id']; ?>" 
                                        <?php echo $mentor['current_mentees'] >= $mentor['max_mentees'] ? 'disabled' : ''; ?>>
                                    <?php echo htmlspecialchars($mentor['name'] . ' (' . $mentor['employee_id'] . ') - ' . $mentor['current_mentees'] . '/' . $mentor['max_mentees']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="reason" class="form-label">Allocation Reason *</label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" required 
                                      placeholder="Explain why this student is being assigned to this mentor..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Create Allocation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deallocate(id, studentName) {
            if (confirm('Are you sure you want to deallocate "' + studentName + '"? This will end the mentorship relationship.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="deallocate">
                    <input type="hidden" name="allocation_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function viewDetails(id) {
            // Implementation for viewing allocation details
            alert('View allocation details: ' + id);
        }

        // Initialize DataTable
        $(document).ready(function() {
            $('#allocationsTable').DataTable({
                "pageLength": 25,
                "order": [[ 2, "desc" ]]
            });
        });
    </script>
</body>
</html>