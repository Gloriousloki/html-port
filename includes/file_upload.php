<?php
require_once '../config/database.php';

class FileUploadHandler {
    private $db;
    private $upload_dir;
    private $allowed_types;
    private $max_file_size;
    
    public function __construct() {
        global $db;
        $this->db = $db;
        $this->upload_dir = '../uploads/';
        $this->max_file_size = 5 * 1024 * 1024; // 5MB
        
        // Create upload directories if they don't exist
        $this->createUploadDirectories();
    }
    
    private function createUploadDirectories() {
        $directories = [
            $this->upload_dir . 'profiles/',
            $this->upload_dir . 'resumes/',
            $this->upload_dir . 'documents/',
            $this->upload_dir . 'temp/'
        ];
        
        foreach ($directories as $dir) {
            if (!file_exists($dir)) {
                mkdir($dir, 0755, true);
            }
        }
    }
    
    /**
     * Upload profile photo
     */
    public function uploadProfilePhoto($file, $user_id) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!$this->validateFile($file, $allowed_types, $max_size)) {
            return ['success' => false, 'message' => 'Invalid file type or size. Only JPEG, PNG, and GIF images up to 2MB are allowed.'];
        }
        
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'profile_' . $user_id . '_' . time() . '.' . $extension;
        $filepath = $this->upload_dir . 'profiles/' . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Update database
            $this->db->query("
                UPDATE students 
                SET profile_photo = ? 
                WHERE user_id = ?
            ", [$filename, $user_id]);
            
            return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
        } else {
            return ['success' => false, 'message' => 'Failed to upload file.'];
        }
    }
    
    /**
     * Upload resume
     */
    public function uploadResume($file, $user_id) {
        $allowed_types = ['application/pdf'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!$this->validateFile($file, $allowed_types, $max_size)) {
            return ['success' => false, 'message' => 'Invalid file type or size. Only PDF files up to 5MB are allowed.'];
        }
        
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'resume_' . $user_id . '_' . time() . '.' . $extension;
        $filepath = $this->upload_dir . 'resumes/' . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Update database
            $this->db->query("
                UPDATE students 
                SET resume_path = ? 
                WHERE user_id = ?
            ", [$filename, $user_id]);
            
            return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
        } else {
            return ['success' => false, 'message' => 'Failed to upload file.'];
        }
    }
    
    /**
     * Upload general document
     */
    public function uploadDocument($file, $user_id, $document_type = 'general') {
        $allowed_types = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'text/plain',
            'image/jpeg',
            'image/png'
        ];
        $max_size = 10 * 1024 * 1024; // 10MB
        
        if (!$this->validateFile($file, $allowed_types, $max_size)) {
            return ['success' => false, 'message' => 'Invalid file type or size. Allowed types: PDF, DOC, DOCX, TXT, JPEG, PNG up to 10MB.'];
        }
        
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = $document_type . '_' . $user_id . '_' . time() . '.' . $extension;
        $filepath = $this->upload_dir . 'documents/' . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            // Store document info in database
            $this->db->query("
                INSERT INTO documents (user_id, filename, original_name, file_path, file_type, file_size, document_type, uploaded_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ", [
                $user_id,
                $filename,
                $file['name'],
                $filepath,
                $file['type'],
                $file['size'],
                $document_type
            ]);
            
            return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
        } else {
            return ['success' => false, 'message' => 'Failed to upload file.'];
        }
    }
    
    /**
     * Validate uploaded file
     */
    private function validateFile($file, $allowed_types, $max_size) {
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return false;
        }
        
        // Check file size
        if ($file['size'] > $max_size) {
            return false;
        }
        
        // Check file type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime_type, $allowed_types)) {
            return false;
        }
        
        // Check for malicious files
        if ($this->isMaliciousFile($file)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Check for potentially malicious files
     */
    private function isMaliciousFile($file) {
        $dangerous_extensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'pl', 'py', 'jsp', 'asp', 'sh', 'cgi'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        return in_array($extension, $dangerous_extensions);
    }
    
    /**
     * Delete file
     */
    public function deleteFile($filepath) {
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        return false;
    }
    
    /**
     * Get file info
     */
    public function getFileInfo($filepath) {
        if (!file_exists($filepath)) {
            return null;
        }
        
        return [
            'size' => filesize($filepath),
            'modified' => filemtime($filepath),
            'type' => mime_content_type($filepath)
        ];
    }
    
    /**
     * Generate secure filename
     */
    private function generateSecureFilename($original_name) {
        $extension = pathinfo($original_name, PATHINFO_EXTENSION);
        $basename = pathinfo($original_name, PATHINFO_FILENAME);
        
        // Remove special characters and spaces
        $basename = preg_replace('/[^a-zA-Z0-9_-]/', '', $basename);
        
        // Add timestamp and random string
        $filename = $basename . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
        
        return $filename;
    }
    
    /**
     * Resize image
     */
    public function resizeImage($filepath, $max_width = 300, $max_height = 300) {
        $image_info = getimagesize($filepath);
        if (!$image_info) {
            return false;
        }
        
        $width = $image_info[0];
        $height = $image_info[1];
        $type = $image_info[2];
        
        // Calculate new dimensions
        $ratio = min($max_width / $width, $max_height / $height);
        $new_width = intval($width * $ratio);
        $new_height = intval($height * $ratio);
        
        // Create source image
        switch ($type) {
            case IMAGETYPE_JPEG:
                $source = imagecreatefromjpeg($filepath);
                break;
            case IMAGETYPE_PNG:
                $source = imagecreatefrompng($filepath);
                break;
            case IMAGETYPE_GIF:
                $source = imagecreatefromgif($filepath);
                break;
            default:
                return false;
        }
        
        // Create destination image
        $destination = imagecreatetruecolor($new_width, $new_height);
        
        // Preserve transparency for PNG and GIF
        if ($type == IMAGETYPE_PNG || $type == IMAGETYPE_GIF) {
            imagealphablending($destination, false);
            imagesavealpha($destination, true);
            $transparent = imagecolorallocatealpha($destination, 255, 255, 255, 127);
            imagefilledrectangle($destination, 0, 0, $new_width, $new_height, $transparent);
        }
        
        // Resize image
        imagecopyresampled($destination, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        
        // Save resized image
        $result = false;
        switch ($type) {
            case IMAGETYPE_JPEG:
                $result = imagejpeg($destination, $filepath, 90);
                break;
            case IMAGETYPE_PNG:
                $result = imagepng($destination, $filepath, 9);
                break;
            case IMAGETYPE_GIF:
                $result = imagegif($destination, $filepath);
                break;
        }
        
        // Clean up
        imagedestroy($source);
        imagedestroy($destination);
        
        return $result;
    }
    
    /**
     * Get user's uploaded files
     */
    public function getUserFiles($user_id, $file_type = null) {
        $sql = "SELECT * FROM documents WHERE user_id = ?";
        $params = [$user_id];
        
        if ($file_type) {
            $sql .= " AND document_type = ?";
            $params[] = $file_type;
        }
        
        $sql .= " ORDER BY uploaded_at DESC";
        
        return $this->db->fetchAll($sql, $params);
    }
    
    /**
     * Delete user file
     */
    public function deleteUserFile($file_id, $user_id) {
        // Get file info
        $file = $this->db->fetchOne("
            SELECT * FROM documents 
            WHERE id = ? AND user_id = ?
        ", [$file_id, $user_id]);
        
        if (!$file) {
            return false;
        }
        
        // Delete physical file
        if (file_exists($file['file_path'])) {
            unlink($file['file_path']);
        }
        
        // Delete database record
        $this->db->query("
            DELETE FROM documents 
            WHERE id = ? AND user_id = ?
        ", [$file_id, $user_id]);
        
        return true;
    }
}

// Create global file upload handler instance
$fileUploadHandler = new FileUploadHandler();
?>