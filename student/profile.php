<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/file_upload.php';

requireRole(['student']);

$user = getCurrentUser();

// Get student details
$student = $db->fetchOne("
    SELECT s.*, u.name, u.email 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.user_id = ?
", [$user['id']]);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                $name = trim($_POST['name']);
                $phone = trim($_POST['phone']);
                $address = trim($_POST['address']);
                $emergency_contact_name = trim($_POST['emergency_contact_name']);
                $emergency_contact_phone = trim($_POST['emergency_contact_phone']);
                $project_title = trim($_POST['project_title']);
                $project_domain = $_POST['project_domain'];
                $seeking_guidance = isset($_POST['seeking_guidance']) ? 1 : 0;
                $higher_studies = isset($_POST['higher_studies']) ? 1 : 0;
                $placement_focused = isset($_POST['placement_focused']) ? 1 : 0;
                
                try {
                    $db->getConnection()->beginTransaction();
                    
                    // Update user table
                    $db->query("
                        UPDATE users 
                        SET name = ? 
                        WHERE id = ?
                    ", [$name, $user['id']]);
                    
                    // Update student table
                    $db->query("
                        UPDATE students 
                        SET phone = ?, address = ?, emergency_contact_name = ?, 
                            emergency_contact_phone = ?, project_title = ?, project_domain = ?,
                            seeking_guidance = ?, higher_studies = ?, placement_focused = ?,
                            updated_at = NOW()
                        WHERE user_id = ?
                    ", [
                        $phone, $address, $emergency_contact_name, $emergency_contact_phone,
                        $project_title, $project_domain, $seeking_guidance, $higher_studies,
                        $placement_focused, $user['id']
                    ]);
                    
                    $db->getConnection()->commit();
                    $_SESSION['success'] = 'Profile updated successfully!';
                } catch (Exception $e) {
                    $db->getConnection()->rollBack();
                    $_SESSION['error'] = 'Error updating profile: ' . $e->getMessage();
                }
                break;
                
            case 'upload_profile_photo':
                if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                    $result = $fileUploadHandler->uploadProfilePhoto($_FILES['profile_photo'], $user['id']);
                    if ($result['success']) {
                        $_SESSION['success'] = 'Profile photo uploaded successfully!';
                    } else {
                        $_SESSION['error'] = $result['message'];
                    }
                } else {
                    $_SESSION['error'] = 'No file selected or upload error occurred.';
                }
                break;
                
            case 'upload_resume':
                if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
                    $result = $fileUploadHandler->uploadResume($_FILES['resume'], $user['id']);
                    if ($result['success']) {
                        $_SESSION['success'] = 'Resume uploaded successfully!';
                    } else {
                        $_SESSION['error'] = $result['message'];
                    }
                } else {
                    $_SESSION['error'] = 'No file selected or upload error occurred.';
                }
                break;
                
            case 'delete_file':
                $file_id = (int)$_POST['file_id'];
                if ($fileUploadHandler->deleteUserFile($file_id, $user['id'])) {
                    $_SESSION['success'] = 'File deleted successfully!';
                } else {
                    $_SESSION['error'] = 'Error deleting file.';
                }
                break;
        }
    }
}

// Refresh student data
$student = $db->fetchOne("
    SELECT s.*, u.name, u.email 
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.user_id = ?
", [$user['id']]);

// Get uploaded files
$uploaded_files = $fileUploadHandler->getUserFiles($user['id']);

// Get mentor information
$mentor_info = $db->fetchOne("
    SELECT m.*, u.name, u.email, u.phone
    FROM mentors m
    JOIN users u ON m.user_id = u.id
    JOIN allocations a ON m.id = a.mentor_id
    WHERE a.student_id = ? AND a.status = 'active'
", [$student['id']]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - SMAPTS</title>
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
                            <a class="nav-link active" href="profile.php">
                                <i class="fas fa-user"></i> My Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="mentor.php">
                                <i class="fas fa-chalkboard-teacher"></i> My Mentor
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="meetings.php">
                                <i class="fas fa-calendar-alt"></i> Meetings
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="feedback.php">
                                <i class="fas fa-comments"></i> Feedback
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="kpi.php">
                                <i class="fas fa-chart-line"></i> KPI Progress
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="notifications.php">
                                <i class="fas fa-bell"></i> Notifications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="documents.php">
                                <i class="fas fa-file-upload"></i> Documents
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">My Profile</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                            <i class="fas fa-edit"></i> Edit Profile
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

                <!-- Profile Overview -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <?php if ($student['profile_photo']): ?>
                                    <img src="../uploads/profiles/<?php echo htmlspecialchars($student['profile_photo']); ?>" 
                                         class="profile-img-lg mb-3" alt="Profile Photo">
                                <?php else: ?>
                                    <div class="profile-img-lg mb-3 bg-secondary d-flex align-items-center justify-content-center mx-auto">
                                        <i class="fas fa-user fa-3x text-white"></i>
                                    </div>
                                <?php endif; ?>
                                <h5><?php echo htmlspecialchars($student['name']); ?></h5>
                                <p class="text-muted"><?php echo htmlspecialchars($student['roll_no']); ?></p>
                                <p class="text-muted"><?php echo $student['year'] . ' Year, Section ' . $student['section']; ?></p>
                                
                                <div class="mt-3">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#uploadPhotoModal">
                                        <i class="fas fa-camera"></i> Change Photo
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-info-circle"></i> Personal Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></p>
                                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($student['phone'] ?: 'Not provided'); ?></p>
                                        <p><strong>Date of Birth:</strong> <?php echo $student['date_of_birth'] ? date('M j, Y', strtotime($student['date_of_birth'])) : 'Not provided'; ?></p>
                                        <p><strong>Gender:</strong> <?php echo $student['gender']; ?></p>
                                        <p><strong>Blood Group:</strong> <?php echo $student['blood_group'] ?: 'Not provided'; ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Address:</strong> <?php echo htmlspecialchars($student['address'] ?: 'Not provided'); ?></p>
                                        <p><strong>Emergency Contact:</strong> <?php echo htmlspecialchars($student['emergency_contact_name'] ?: 'Not provided'); ?></p>
                                        <p><strong>Emergency Phone:</strong> <?php echo htmlspecialchars($student['emergency_contact_phone'] ?: 'Not provided'); ?></p>
                                        <p><strong>Project Domain:</strong> 
                                            <span class="badge bg-info"><?php echo $student['project_domain']; ?></span>
                                        </p>
                                        <p><strong>Project Title:</strong> <?php echo htmlspecialchars($student['project_title'] ?: 'Not provided'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Academic Information -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-graduation-cap"></i> Academic Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-4">
                                        <p><strong>Roll Number:</strong> <?php echo htmlspecialchars($student['roll_no']); ?></p>
                                        <p><strong>Year:</strong> <?php echo $student['year']; ?></p>
                                        <p><strong>Section:</strong> <?php echo $student['section']; ?></p>
                                    </div>
                                    <div class="col-md-4">
                                        <p><strong>Seeking Guidance:</strong> 
                                            <span class="badge bg-<?php echo $student['seeking_guidance'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $student['seeking_guidance'] ? 'Yes' : 'No'; ?>
                                            </span>
                                        </p>
                                        <p><strong>Higher Studies:</strong> 
                                            <span class="badge bg-<?php echo $student['higher_studies'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $student['higher_studies'] ? 'Yes' : 'No'; ?>
                                            </span>
                                        </p>
                                        <p><strong>Placement Focused:</strong> 
                                            <span class="badge bg-<?php echo $student['placement_focused'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $student['placement_focused'] ? 'Yes' : 'No'; ?>
                                            </span>
                                        </p>
                                    </div>
                                    <div class="col-md-4">
                                        <?php if ($mentor_info): ?>
                                        <p><strong>Mentor:</strong> <?php echo htmlspecialchars($mentor_info['name']); ?></p>
                                        <p><strong>Mentor ID:</strong> <?php echo htmlspecialchars($mentor_info['employee_id']); ?></p>
                                        <p><strong>Mentor Email:</strong> <?php echo htmlspecialchars($mentor_info['email']); ?></p>
                                        <?php else: ?>
                                        <p class="text-warning"><i class="fas fa-exclamation-triangle"></i> No mentor assigned yet</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Documents -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-file-upload"></i> Documents</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Resume</h6>
                                        <?php if ($student['resume_path']): ?>
                                            <p>
                                                <i class="fas fa-file-pdf text-danger"></i> 
                                                <a href="../uploads/resumes/<?php echo htmlspecialchars($student['resume_path']); ?>" 
                                                   target="_blank" class="text-decoration-none">
                                                    Resume.pdf
                                                </a>
                                                <button type="button" class="btn btn-sm btn-outline-danger ms-2" 
                                                        onclick="deleteResume()">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </p>
                                        <?php else: ?>
                                            <p class="text-muted">No resume uploaded</p>
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#uploadResumeModal">
                                                <i class="fas fa-upload"></i> Upload Resume
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Other Documents</h6>
                                        <?php if (!empty($uploaded_files)): ?>
                                            <?php foreach ($uploaded_files as $file): ?>
                                            <p>
                                                <i class="fas fa-file text-primary"></i> 
                                                <a href="<?php echo htmlspecialchars($file['file_path']); ?>" 
                                                   target="_blank" class="text-decoration-none">
                                                    <?php echo htmlspecialchars($file['original_name']); ?>
                                                </a>
                                                <small class="text-muted">
                                                    (<?php echo date('M j, Y', strtotime($file['uploaded_at'])); ?>)
                                                </small>
                                                <button type="button" class="btn btn-sm btn-outline-danger ms-2" 
                                                        onclick="deleteFile(<?php echo $file['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </p>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <p class="text-muted">No documents uploaded</p>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#uploadDocumentModal">
                                            <i class="fas fa-upload"></i> Upload Document
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Edit Profile Modal -->
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?php echo htmlspecialchars($student['name']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?php echo htmlspecialchars($student['phone']); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($student['address']); ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="emergency_contact_name" class="form-label">Emergency Contact Name</label>
                                    <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name" 
                                           value="<?php echo htmlspecialchars($student['emergency_contact_name']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="emergency_contact_phone" class="form-label">Emergency Contact Phone</label>
                                    <input type="tel" class="form-control" id="emergency_contact_phone" name="emergency_contact_phone" 
                                           value="<?php echo htmlspecialchars($student['emergency_contact_phone']); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="project_title" class="form-label">Project Title</label>
                                    <input type="text" class="form-control" id="project_title" name="project_title" 
                                           value="<?php echo htmlspecialchars($student['project_title']); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="project_domain" class="form-label">Project Domain</label>
                                    <select class="form-select" id="project_domain" name="project_domain">
                                        <option value="Other" <?php echo $student['project_domain'] === 'Other' ? 'selected' : ''; ?>>Select Domain</option>
                                        <option value="AI" <?php echo $student['project_domain'] === 'AI' ? 'selected' : ''; ?>>Artificial Intelligence</option>
                                        <option value="Web Development" <?php echo $student['project_domain'] === 'Web Development' ? 'selected' : ''; ?>>Web Development</option>
                                        <option value="IoT" <?php echo $student['project_domain'] === 'IoT' ? 'selected' : ''; ?>>Internet of Things</option>
                                        <option value="Data Science" <?php echo $student['project_domain'] === 'Data Science' ? 'selected' : ''; ?>>Data Science</option>
                                        <option value="Mobile Development" <?php echo $student['project_domain'] === 'Mobile Development' ? 'selected' : ''; ?>>Mobile Development</option>
                                        <option value="Cybersecurity" <?php echo $student['project_domain'] === 'Cybersecurity' ? 'selected' : ''; ?>>Cybersecurity</option>
                                        <option value="Cloud Computing" <?php echo $student['project_domain'] === 'Cloud Computing' ? 'selected' : ''; ?>>Cloud Computing</option>
                                        <option value="Other" <?php echo $student['project_domain'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="seeking_guidance" name="seeking_guidance" 
                                           <?php echo $student['seeking_guidance'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="seeking_guidance">
                                        Seeking Project Guidance
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="higher_studies" name="higher_studies" 
                                           <?php echo $student['higher_studies'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="higher_studies">
                                        Interested in Higher Studies
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="placement_focused" name="placement_focused" 
                                           <?php echo $student['placement_focused'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="placement_focused">
                                        Placement Focused
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Upload Photo Modal -->
    <div class="modal fade" id="uploadPhotoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-camera"></i> Upload Profile Photo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_profile_photo">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="profile_photo" class="form-label">Select Photo</label>
                            <input type="file" class="form-control" id="profile_photo" name="profile_photo" 
                                   accept="image/jpeg,image/png,image/gif" required>
                            <div class="form-text">Only JPEG, PNG, and GIF images up to 2MB are allowed.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Upload Photo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Upload Resume Modal -->
    <div class="modal fade" id="uploadResumeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-pdf"></i> Upload Resume</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_resume">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="resume" class="form-label">Select Resume</label>
                            <input type="file" class="form-control" id="resume" name="resume" 
                                   accept=".pdf" required>
                            <div class="form-text">Only PDF files up to 5MB are allowed.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Upload Resume</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Upload Document Modal -->
    <div class="modal fade" id="uploadDocumentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-upload"></i> Upload Document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload_document">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="document" class="form-label">Select Document</label>
                            <input type="file" class="form-control" id="document" name="document" required>
                            <div class="form-text">Allowed types: PDF, DOC, DOCX, TXT, JPEG, PNG up to 10MB.</div>
                        </div>
                        <div class="mb-3">
                            <label for="document_type" class="form-label">Document Type</label>
                            <select class="form-select" id="document_type" name="document_type" required>
                                <option value="general">General</option>
                                <option value="project">Project Related</option>
                                <option value="academic">Academic</option>
                                <option value="certificate">Certificate</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Upload Document</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteResume() {
            if (confirm('Are you sure you want to delete your resume?')) {
                // Implementation for deleting resume
                alert('Resume deletion will be implemented here');
            }
        }

        function deleteFile(fileId) {
            if (confirm('Are you sure you want to delete this file?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_file">
                    <input type="hidden" name="file_id" value="${fileId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>