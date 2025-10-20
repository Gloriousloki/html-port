<?php
/**
 * Meetings Management
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['mentor']);
$page_title = 'Meetings';

$mentor_id = $_SESSION['role_id'];
$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] == 'schedule') {
        $student_id = $_POST['student_id'];
        $meeting_date = $_POST['meeting_date'];
        $meeting_time = $_POST['meeting_time'];
        $purpose = sanitize($_POST['purpose']);
        
        try {
            $query = "INSERT INTO meetings (mentor_id, student_id, meeting_date, meeting_time, purpose, created_by, status) 
                      VALUES (:mentor_id, :student_id, :meeting_date, :meeting_time, :purpose, :created_by, 'Scheduled')";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':mentor_id', $mentor_id);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->bindParam(':meeting_date', $meeting_date);
            $stmt->bindParam(':meeting_time', $meeting_time);
            $stmt->bindParam(':purpose', $purpose);
            $stmt->bindParam(':created_by', $_SESSION['user_id']);
            $stmt->execute();
            
            // Create notification for student
            $query = "SELECT user_id FROM students WHERE student_id = :student_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':student_id', $student_id);
            $stmt->execute();
            $student_user = $stmt->fetch();
            
            $notification_title = "New Meeting Scheduled";
            $notification_message = "A meeting has been scheduled for " . date('d-M-Y', strtotime($meeting_date)) . " at " . date('h:i A', strtotime($meeting_time));
            $notification_type = "Meeting";
            
            $query = "INSERT INTO notifications (user_id, title, message, type) VALUES (:user_id, :title, :message, :type)";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $student_user['user_id']);
            $stmt->bindParam(':title', $notification_title);
            $stmt->bindParam(':message', $notification_message);
            $stmt->bindParam(':type', $notification_type);
            $stmt->execute();
            
            $success = 'Meeting scheduled successfully!';
        } catch (PDOException $e) {
            $error = 'Error scheduling meeting: ' . $e->getMessage();
        }
    } elseif (isset($_POST['action']) && $_POST['action'] == 'update') {
        $meeting_id = $_POST['meeting_id'];
        $status = $_POST['status'];
        $attended = isset($_POST['attended']) ? 1 : 0;
        $feedback = sanitize($_POST['feedback']);
        $notes = sanitize($_POST['notes']);
        
        try {
            $query = "UPDATE meetings SET status = :status, attended = :attended, feedback = :feedback, notes = :notes 
                      WHERE meeting_id = :meeting_id AND mentor_id = :mentor_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':attended', $attended);
            $stmt->bindParam(':feedback', $feedback);
            $stmt->bindParam(':notes', $notes);
            $stmt->bindParam(':meeting_id', $meeting_id);
            $stmt->bindParam(':mentor_id', $mentor_id);
            $stmt->execute();
            
            $success = 'Meeting updated successfully!';
        } catch (PDOException $e) {
            $error = 'Error updating meeting: ' . $e->getMessage();
        }
    }
}

// Get all meetings
$query = "SELECT m.*, s.name as student_name, s.roll_no
          FROM meetings m
          JOIN students s ON m.student_id = s.student_id
          WHERE m.mentor_id = :mentor_id
          ORDER BY m.meeting_date DESC, m.meeting_time DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':mentor_id', $mentor_id);
$stmt->execute();
$meetings = $stmt->fetchAll();

// Get mentees for scheduling
$query = "SELECT student_id, name, roll_no FROM students WHERE mentor_id = :mentor_id ORDER BY name";
$stmt = $db->prepare($query);
$stmt->bindParam(':mentor_id', $mentor_id);
$stmt->execute();
$mentees = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="bi bi-calendar-event"></i> Meetings</h2>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleMeetingModal">
                    <i class="bi bi-calendar-plus"></i> Schedule New Meeting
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
                            <th>Date</th>
                            <th>Time</th>
                            <th>Student</th>
                            <th>Purpose</th>
                            <th>Status</th>
                            <th>Attended</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($meetings as $meeting): ?>
                            <tr>
                                <td><?php echo formatDate($meeting['meeting_date']); ?></td>
                                <td><?php echo date('h:i A', strtotime($meeting['meeting_time'])); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($meeting['student_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($meeting['roll_no']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($meeting['purpose']); ?></td>
                                <td>
                                    <span class="meeting-status <?php echo strtolower($meeting['status']); ?>">
                                        <?php echo $meeting['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($meeting['attended']): ?>
                                        <span class="badge bg-success">Yes</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">No</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="viewMeeting(<?php echo htmlspecialchars(json_encode($meeting)); ?>)">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <?php if ($meeting['status'] == 'Scheduled'): ?>
                                        <button class="btn btn-sm btn-success" onclick="updateMeeting(<?php echo htmlspecialchars(json_encode($meeting)); ?>)">
                                            <i class="bi bi-check-circle"></i>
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

<!-- Schedule Meeting Modal -->
<div class="modal fade" id="scheduleMeetingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Schedule New Meeting</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="schedule">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Select Student *</label>
                        <select name="student_id" class="form-control" required>
                            <option value="">Select student...</option>
                            <?php foreach ($mentees as $mentee): ?>
                                <option value="<?php echo $mentee['student_id']; ?>" 
                                        <?php echo (isset($_GET['student_id']) && $_GET['student_id'] == $mentee['student_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($mentee['roll_no']) . ' - ' . htmlspecialchars($mentee['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Date *</label>
                        <input type="date" name="meeting_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Time *</label>
                        <input type="time" name="meeting_time" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Purpose *</label>
                        <textarea name="purpose" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Schedule Meeting</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Update Meeting Modal -->
<div class="modal fade" id="updateMeetingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Meeting</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="meeting_id" id="update_meeting_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Status *</label>
                        <select name="status" id="update_status" class="form-control" required>
                            <option value="Scheduled">Scheduled</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-check-label">
                            <input type="checkbox" name="attended" class="form-check-input" id="update_attended">
                            Student Attended
                        </label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Feedback</label>
                        <textarea name="feedback" id="update_feedback" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" id="update_notes" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Meeting</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Meeting Modal -->
<div class="modal fade" id="viewMeetingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Meeting Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p><strong>Student:</strong> <span id="view_student"></span></p>
                <p><strong>Date:</strong> <span id="view_date"></span></p>
                <p><strong>Time:</strong> <span id="view_time"></span></p>
                <p><strong>Purpose:</strong> <span id="view_purpose"></span></p>
                <p><strong>Status:</strong> <span id="view_status"></span></p>
                <p><strong>Attended:</strong> <span id="view_attended"></span></p>
                <p><strong>Feedback:</strong> <span id="view_feedback"></span></p>
                <p><strong>Notes:</strong> <span id="view_notes"></span></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function updateMeeting(meeting) {
    document.getElementById('update_meeting_id').value = meeting.meeting_id;
    document.getElementById('update_status').value = meeting.status;
    document.getElementById('update_attended').checked = meeting.attended == 1;
    document.getElementById('update_feedback').value = meeting.feedback || '';
    document.getElementById('update_notes').value = meeting.notes || '';
    
    new bootstrap.Modal(document.getElementById('updateMeetingModal')).show();
}

function viewMeeting(meeting) {
    document.getElementById('view_student').textContent = meeting.student_name + ' (' + meeting.roll_no + ')';
    document.getElementById('view_date').textContent = formatDate(meeting.meeting_date);
    document.getElementById('view_time').textContent = new Date('2000-01-01 ' + meeting.meeting_time).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    document.getElementById('view_purpose').textContent = meeting.purpose;
    document.getElementById('view_status').textContent = meeting.status;
    document.getElementById('view_attended').textContent = meeting.attended ? 'Yes' : 'No';
    document.getElementById('view_feedback').textContent = meeting.feedback || 'No feedback provided';
    document.getElementById('view_notes').textContent = meeting.notes || 'No notes';
    
    new bootstrap.Modal(document.getElementById('viewMeetingModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
