<?php
/**
 * Student Profile (Edit)
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->checkRole(['student']);
$page_title = 'My Profile';

$student_id = $_SESSION['role_id'];
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $dob = $_POST['dob'];
    $blood_group = sanitize($_POST['blood_group']);
    $address = sanitize($_POST['address']);
    $project_title = sanitize($_POST['project_title']);
    $emergency_contact_name = sanitize($_POST['emergency_contact_name']);
    $emergency_contact_phone = sanitize($_POST['emergency_contact_phone']);
    $emergency_contact_relation = sanitize($_POST['emergency_contact_relation']);
    
    try {
        $db->beginTransaction();
        
        // Update student profile
        $query = "UPDATE students SET name = :name, email = :email, phone = :phone, dob = :dob,
                  blood_group = :blood_group, address = :address, project_title = :project_title,
                  emergency_contact_name = :emergency_contact_name, emergency_contact_phone = :emergency_contact_phone,
                  emergency_contact_relation = :emergency_contact_relation
                  WHERE student_id = :student_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':dob', $dob);
        $stmt->bindParam(':blood_group', $blood_group);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':project_title', $project_title);
        $stmt->bindParam(':emergency_contact_name', $emergency_contact_name);
        $stmt->bindParam(':emergency_contact_phone', $emergency_contact_phone);
        $stmt->bindParam(':emergency_contact_relation', $emergency_contact_relation);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();
        
        // Handle photo upload
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png'];
            $filename = $_FILES['profile_photo']['name'];
            $filetype = $_FILES['profile_photo']['type'];
            $filesize = $_FILES['profile_photo']['size'];
            
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (!in_array($ext, $allowed)) {
                throw new Exception('Invalid file type. Only JPG, JPEG, and PNG are allowed.');
            }
            
            if ($filesize > MAX_PHOTO_SIZE) {
                throw new Exception('File size exceeds 2MB limit.');
            }
            
            $newname = 'student_' . $student_id . '_' . time() . '.' . $ext;
            $destination = PHOTO_PATH . $newname;
            
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $destination)) {
                $query = "UPDATE students SET profile_photo = :photo WHERE student_id = :student_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':photo', $newname);
                $stmt->bindParam(':student_id', $student_id);
                $stmt->execute();
            }
        }
        
        // Handle resume upload
        if (isset($_FILES['resume_pdf']) && $_FILES['resume_pdf']['error'] == 0) {
            $filename = $_FILES['resume_pdf']['name'];
            $filetype = $_FILES['resume_pdf']['type'];
            $filesize = $_FILES['resume_pdf']['size'];
            
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if ($ext != 'pdf') {
                throw new Exception('Invalid file type. Only PDF is allowed for resume.');
            }
            
            if ($filesize > MAX_RESUME_SIZE) {
                throw new Exception('Resume file size exceeds 5MB limit.');
            }
            
            $newname = 'resume_' . $student_id . '_' . time() . '.pdf';
            $destination = RESUME_PATH . $newname;
            
            if (move_uploaded_file($_FILES['resume_pdf']['tmp_name'], $destination)) {
                $query = "UPDATE students SET resume_pdf = :resume WHERE student_id = :student_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':resume', $newname);
                $stmt->bindParam(':student_id', $student_id);
                $stmt->execute();
            }
        }
        
        $db->commit();
        $success = 'Profile updated successfully!';
        
        // Update session name
        $_SESSION['full_name'] = $name;
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = $e->getMessage();
    }
}

// Get current student data
$query = "SELECT * FROM students WHERE student_id = :student_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':student_id', $student_id);
$stmt->execute();
$student = $stmt->fetch();

include '../includes/header.php';
?>

<div class="main-content">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <h2><i class="bi bi-person-circle"></i> My Profile</h2>
                <p class="text-muted">Edit and update your information</p>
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
            <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                <div class="row">
                    <!-- Profile Photo -->
                    <div class="col-md-12 mb-4 text-center">
                        <?php if ($student['profile_photo'] && file_exists('../assets/uploads/photos/' . $student['profile_photo'])): ?>
                            <img src="../assets/uploads/photos/<?php echo htmlspecialchars($student['profile_photo']); ?>" 
                                 class="profile-photo mb-3" alt="Profile Photo" id="photoPreview">
                        <?php else: ?>
                            <div class="profile-photo mb-3 mx-auto d-flex align-items-center justify-content-center bg-primary text-white" id="photoPreview">
                                <span style="font-size: 3rem;">
                                    <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                                </span>
                            </div>
                        <?php endif; ?>
                        <div>
                            <label for="profile_photo" class="btn btn-sm btn-primary">
                                <i class="bi bi-camera"></i> Change Photo
                            </label>
                            <input type="file" name="profile_photo" id="profile_photo" class="d-none" 
                                   accept="image/jpeg,image/jpg,image/png" onchange="previewImage(this, 'photoPreview')">
                            <small class="d-block text-muted mt-2">JPG, JPEG, or PNG (max 2MB)</small>
                        </div>
                    </div>
                    
                    <!-- Basic Information (Read-only fields) -->
                    <div class="col-md-12 mb-3">
                        <h5>Basic Information (Read-only)</h5>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Roll No</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($student['roll_no']); ?>" readonly>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Gender</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($student['gender']); ?>" readonly>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Year</label>
                        <input type="text" class="form-control" value="<?php echo $student['year']; ?>" readonly>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Section</label>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($student['section']); ?>" readonly>
                    </div>
                    
                    <!-- Editable Fields -->
                    <div class="col-md-12 mb-3 mt-3">
                        <h5>Editable Information</h5>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Name *</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($student['name']); ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($student['email']); ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone *</label>
                        <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($student['phone']); ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" name="dob" class="form-control" value="<?php echo $student['dob']; ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Blood Group</label>
                        <select name="blood_group" class="form-control">
                            <option value="">Select...</option>
                            <?php
                            $blood_groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                            foreach ($blood_groups as $bg) {
                                $selected = ($student['blood_group'] == $bg) ? 'selected' : '';
                                echo "<option value='$bg' $selected>$bg</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Project Title</label>
                        <input type="text" name="project_title" class="form-control" value="<?php echo htmlspecialchars($student['project_title'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <!-- Emergency Contact -->
                    <div class="col-md-12 mb-3 mt-3">
                        <h5>Emergency Contact</h5>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Contact Name</label>
                        <input type="text" name="emergency_contact_name" class="form-control" 
                               value="<?php echo htmlspecialchars($student['emergency_contact_name'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Contact Phone</label>
                        <input type="text" name="emergency_contact_phone" class="form-control" 
                               value="<?php echo htmlspecialchars($student['emergency_contact_phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Relation</label>
                        <input type="text" name="emergency_contact_relation" class="form-control" 
                               value="<?php echo htmlspecialchars($student['emergency_contact_relation'] ?? ''); ?>">
                    </div>
                    
                    <!-- Resume Upload -->
                    <div class="col-md-12 mb-3 mt-3">
                        <h5>Resume (PDF)</h5>
                    </div>
                    
                    <div class="col-md-12 mb-3">
                        <?php if ($student['resume_pdf'] && file_exists('../assets/uploads/resumes/' . $student['resume_pdf'])): ?>
                            <p>
                                <i class="bi bi-file-pdf text-danger"></i> 
                                <a href="../assets/uploads/resumes/<?php echo htmlspecialchars($student['resume_pdf']); ?>" target="_blank">
                                    View Current Resume
                                </a>
                            </p>
                        <?php endif; ?>
                        <input type="file" name="resume_pdf" class="form-control" accept="application/pdf">
                        <small class="text-muted">Upload your resume in PDF format (max 5MB)</small>
                    </div>
                    
                    <div class="col-md-12 text-center mt-4">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-save"></i> Update Profile
                        </button>
                        <a href="dashboard.php" class="btn btn-secondary btn-lg">
                            <i class="bi bi-x-circle"></i> Cancel
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
