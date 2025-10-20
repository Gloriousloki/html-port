<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/allocation_engine.php';

// Check if user is logged in and is admin
require_role('admin');

$page_title = 'Mentor Allocation';
$success_message = '';
$error_message = '';

$allocation_engine = new AllocationEngine($db);

// Handle auto allocation
if (isset($_POST['auto_allocate'])) {
    $force_reallocation = isset($_POST['force_reallocation']) ? true : false;
    $result = $allocation_engine->autoAllocateStudents($force_reallocation);
    
    if ($result['success']) {
        $success_message = "Auto allocation completed. {$result['allocated']} students allocated, {$result['failed']} failed.";
    } else {
        $error_message = $result['message'];
    }
}

// Handle manual allocation
if (isset($_POST['manual_allocate'])) {
    $student_id = (int)$_POST['student_id'];
    $mentor_id = (int)$_POST['mentor_id'];
    
    $result = $allocation_engine->performAllocation($student_id, $mentor_id, 'manual', get_user_id());
    
    if ($result['success']) {
        $success_message = "Manual allocation successful.";
    } else {
        $error_message = $result['message'];
    }
}

// Handle remove allocation
if (isset($_GET['action']) && $_GET['action'] == 'remove' && isset($_GET['student_id'])) {
    $student_id = (int)$_GET['student_id'];
    $result = $allocation_engine->removeAllocation($student_id);
    
    if ($result['success']) {
        $success_message = $result['message'];
    } else {
        $error_message = $result['message'];
    }
}

// Get allocation statistics
try {
    $stats_query = "
        SELECT 
            (SELECT COUNT(*) FROM students WHERE status = 'active') as total_students,
            (SELECT COUNT(*) FROM students WHERE status = 'active' AND mentor_id IS NOT NULL) as allocated_students,
            (SELECT COUNT(*) FROM students WHERE status = 'active' AND mentor_id IS NULL) as unallocated_students,
            (SELECT COUNT(*) FROM mentors WHERE status = 'active') as total_mentors,
            (SELECT AVG(current_mentees) FROM mentors WHERE status = 'active') as avg_mentees_per_mentor
    ";
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get current allocations
    $allocations_query = "
        SELECT a.*, s.name as student_name, s.roll_no, s.year_of_study, s.project_domain, s.career_interest,
               m.name as mentor_name, m.specialization, m.max_mentees, m.current_mentees
        FROM allocations a
        JOIN students s ON a.student_id = s.student_id
        JOIN mentors m ON a.mentor_id = m.mentor_id
        WHERE a.status = 'active'
        ORDER BY s.year_of_study DESC, s.name
    ";
    $allocations_stmt = $db->prepare($allocations_query);
    $allocations_stmt->execute();
    $allocations = $allocations_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unallocated students
    $unallocated_query = "
        SELECT * FROM students 
        WHERE status = 'active' AND mentor_id IS NULL
        ORDER BY year_of_study DESC, final_year_project DESC, name
    ";
    $unallocated_stmt = $db->prepare($unallocated_query);
    $unallocated_stmt->execute();
    $unallocated_students = $unallocated_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get available mentors
    $mentors_query = "
        SELECT m.*, (m.max_mentees - m.current_mentees) as available_slots
        FROM mentors m
        WHERE m.status = 'active' AND m.current_mentees < m.max_mentees
        ORDER BY available_slots DESC, m.name
    ";
    $mentors_stmt = $db->prepare($mentors_query);
    $mentors_stmt->execute();
    $available_mentors = $mentors_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $error_message = "Error loading allocation data: " . $e->getMessage();
}

include '../includes/header.php';
?>

<?php include 'sidebar.php'; ?>

<!-- Main content -->
<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">
            <i class="fas fa-users-cog me-2"></i>Mentor Allocation
        </h1>
        <div class="btn-toolbar mb-2 mb-md-0">
            <div class="btn-group me-2">
                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#autoAllocationModal">
                    <i class="fas fa-magic"></i> Auto Allocate
                </button>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#manualAllocationModal">
                    <i class="fas fa-hand-paper"></i> Manual Allocate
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

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-primary"><?php echo $stats['total_students'] ?? 0; ?></h3>
                    <p class="card-text">Total Students</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-success"><?php echo $stats['allocated_students'] ?? 0; ?></h3>
                    <p class="card-text">Allocated</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-warning"><?php echo $stats['unallocated_students'] ?? 0; ?></h3>
                    <p class="card-text">Unallocated</p>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-info"><?php echo round($stats['avg_mentees_per_mentor'] ?? 0, 1); ?></h3>
                    <p class="card-text">Avg per Mentor</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Current Allocations -->
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Current Allocations</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($allocations)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Mentor</th>
                                        <th>Match Info</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allocations as $allocation): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($allocation['student_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($allocation['roll_no']); ?></small>
                                                <br><small class="text-muted">Year <?php echo $allocation['year_of_study']; ?></small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($allocation['mentor_name']); ?></strong>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($allocation['specialization']); ?></small>
                                                <br><small class="text-muted"><?php echo $allocation['current_mentees']; ?>/<?php echo $allocation['max_mentees']; ?> mentees</small>
                                            </td>
                                            <td>
                                                <?php if ($allocation['project_domain']): ?>
                                                    <span class="badge bg-info mb-1"><?php echo htmlspecialchars($allocation['project_domain']); ?></span><br>
                                                <?php endif; ?>
                                                <?php if ($allocation['career_interest']): ?>
                                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($allocation['career_interest']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo format_date($allocation['allocation_date']); ?>
                                                <br><small class="text-muted"><?php echo ucfirst($allocation['allocation_method']); ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group-vertical btn-group-sm">
                                                    <button class="btn btn-outline-info btn-sm" onclick="viewAllocationDetails(<?php echo $allocation['allocation_id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <a href="?action=remove&student_id=<?php echo $allocation['student_id']; ?>" 
                                                       class="btn btn-outline-danger btn-sm"
                                                       onclick="return confirm('Are you sure you want to remove this allocation?')">
                                                        <i class="fas fa-unlink"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-users-cog fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No allocations found</h5>
                            <p class="text-muted">Start by allocating mentors to students.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Unallocated Students -->
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Unallocated Students</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($unallocated_students)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($unallocated_students as $student): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-start">
                                    <div class="ms-2 me-auto">
                                        <div class="fw-bold"><?php echo htmlspecialchars($student['name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($student['roll_no']); ?> - Year <?php echo $student['year_of_study']; ?></small>
                                        <?php if ($student['project_domain']): ?>
                                            <br><span class="badge bg-info"><?php echo htmlspecialchars($student['project_domain']); ?></span>
                                        <?php endif; ?>
                                        <?php if ($student['final_year_project']): ?>
                                            <span class="badge bg-warning">Final Year</span>
                                        <?php endif; ?>
                                    </div>
                                    <button class="btn btn-sm btn-outline-primary" onclick="showSuggestions(<?php echo $student['student_id']; ?>)">
                                        <i class="fas fa-lightbulb"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                            <p class="text-muted">All students are allocated!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Auto Allocation Modal -->
<div class="modal fade" id="autoAllocationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Auto Allocation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>The system will automatically allocate mentors to students based on predefined rules:</p>
                    <ul>
                        <li>Domain matching (project domain vs mentor specialization)</li>
                        <li>Final year project priority</li>
                        <li>Career interest alignment</li>
                        <li>Mentor workload balancing</li>
                        <li>Experience factors</li>
                    </ul>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="force_reallocation" id="forceReallocation">
                        <label class="form-check-label" for="forceReallocation">
                            Force re-allocation (will reassign already allocated students)
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="auto_allocate" class="btn btn-success">
                        <i class="fas fa-magic me-2"></i>Start Auto Allocation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Manual Allocation Modal -->
<div class="modal fade" id="manualAllocationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header">
                    <h5 class="modal-title">Manual Allocation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="student_id" class="form-label">Select Student</label>
                        <select class="form-select" name="student_id" id="student_id" required>
                            <option value="">Choose a student...</option>
                            <?php foreach ($unallocated_students as $student): ?>
                                <option value="<?php echo $student['student_id']; ?>">
                                    <?php echo htmlspecialchars($student['name']); ?> (<?php echo htmlspecialchars($student['roll_no']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="mentor_id" class="form-label">Select Mentor</label>
                        <select class="form-select" name="mentor_id" id="mentor_id" required>
                            <option value="">Choose a mentor...</option>
                            <?php foreach ($available_mentors as $mentor): ?>
                                <option value="<?php echo $mentor['mentor_id']; ?>">
                                    <?php echo htmlspecialchars($mentor['name']); ?> 
                                    (<?php echo $mentor['available_slots']; ?> slots available)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="manual_allocate" class="btn btn-primary">
                        <i class="fas fa-hand-paper me-2"></i>Allocate Manually
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Suggestions Modal -->
<div class="modal fade" id="suggestionsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Mentor Suggestions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="suggestionsContent">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<script>
function showSuggestions(studentId) {
    fetch('../api/allocation_suggestions.php?student_id=' + studentId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let content = '<div class="row">';
                data.suggestions.forEach(function(mentor, index) {
                    content += `
                        <div class="col-md-6 mb-3">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">${mentor.name}</h6>
                                    <p class="card-text">
                                        <small class="text-muted">${mentor.specialization || 'No specialization'}</small><br>
                                        <strong>Match Score: ${mentor.match_score}%</strong><br>
                                        Available Slots: ${mentor.available_slots}
                                    </p>
                                    <div class="mb-2">
                                        ${mentor.match_reasons.map(reason => `<small class="badge bg-info me-1">${reason}</small>`).join('')}
                                    </div>
                                    <button class="btn btn-sm btn-primary" onclick="allocateManually(${studentId}, ${mentor.mentor_id})">
                                        Allocate
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
                content += '</div>';
                document.getElementById('suggestionsContent').innerHTML = content;
            } else {
                document.getElementById('suggestionsContent').innerHTML = 
                    '<div class="alert alert-warning">No suggestions available</div>';
            }
            
            new bootstrap.Modal(document.getElementById('suggestionsModal')).show();
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('suggestionsContent').innerHTML = 
                '<div class="alert alert-danger">Error loading suggestions</div>';
        });
}

function allocateManually(studentId, mentorId) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="student_id" value="${studentId}">
        <input type="hidden" name="mentor_id" value="${mentorId}">
        <input type="hidden" name="manual_allocate" value="1">
    `;
    document.body.appendChild(form);
    form.submit();
}

function viewAllocationDetails(allocationId) {
    // Implementation for viewing allocation details
    alert('Allocation details view - to be implemented');
}
</script>