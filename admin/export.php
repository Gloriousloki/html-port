<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

requireRole(['admin']);

$user = getCurrentUser();

// Handle export requests
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['type'])) {
    $export_type = $_GET['type'];
    $format = $_GET['format'] ?? 'csv';
    
    switch ($export_type) {
        case 'students':
            exportStudents($format);
            break;
        case 'mentors':
            exportMentors($format);
            break;
        case 'allocations':
            exportAllocations($format);
            break;
        case 'meetings':
            exportMeetings($format);
            break;
        case 'kpi':
            exportKPI($format);
            break;
        case 'notifications':
            exportNotifications($format);
            break;
        default:
            header('Location: reports.php');
            exit();
    }
}

function exportStudents($format) {
    global $db;
    
    $students = $db->fetchAll("
        SELECT 
            s.roll_no,
            u.name,
            u.email,
            s.year,
            s.section,
            s.gender,
            s.date_of_birth,
            s.phone,
            s.address,
            s.blood_group,
            s.emergency_contact_name,
            s.emergency_contact_phone,
            s.project_title,
            s.project_domain,
            s.seeking_guidance,
            s.higher_studies,
            s.placement_focused,
            s.created_at,
            m.name as mentor_name,
            m.employee_id as mentor_employee_id
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN allocations a ON s.id = a.student_id AND a.status = 'active'
        LEFT JOIN mentors m2 ON a.mentor_id = m2.id
        LEFT JOIN users m ON m2.user_id = m.id
        ORDER BY s.created_at DESC
    ");
    
    if ($format === 'csv') {
        exportToCSV($students, 'students', [
            'roll_no' => 'Roll Number',
            'name' => 'Name',
            'email' => 'Email',
            'year' => 'Year',
            'section' => 'Section',
            'gender' => 'Gender',
            'date_of_birth' => 'Date of Birth',
            'phone' => 'Phone',
            'address' => 'Address',
            'blood_group' => 'Blood Group',
            'emergency_contact_name' => 'Emergency Contact Name',
            'emergency_contact_phone' => 'Emergency Contact Phone',
            'project_title' => 'Project Title',
            'project_domain' => 'Project Domain',
            'seeking_guidance' => 'Seeking Guidance',
            'higher_studies' => 'Higher Studies',
            'placement_focused' => 'Placement Focused',
            'mentor_name' => 'Mentor Name',
            'mentor_employee_id' => 'Mentor Employee ID',
            'created_at' => 'Created At'
        ]);
    } else {
        exportToPDF($students, 'Students Report', 'students');
    }
}

function exportMentors($format) {
    global $db;
    
    $mentors = $db->fetchAll("
        SELECT 
            m.employee_id,
            u.name,
            u.email,
            m.department,
            m.designation,
            m.specialization,
            m.max_mentees,
            m.phone,
            m.office_location,
            m.bio,
            m.created_at,
            COUNT(a.id) as current_mentees
        FROM mentors m
        JOIN users u ON m.user_id = u.id
        LEFT JOIN allocations a ON m.id = a.mentor_id AND a.status = 'active'
        GROUP BY m.id
        ORDER BY u.name
    ");
    
    if ($format === 'csv') {
        exportToCSV($mentors, 'mentors', [
            'employee_id' => 'Employee ID',
            'name' => 'Name',
            'email' => 'Email',
            'department' => 'Department',
            'designation' => 'Designation',
            'specialization' => 'Specialization',
            'max_mentees' => 'Max Mentees',
            'current_mentees' => 'Current Mentees',
            'phone' => 'Phone',
            'office_location' => 'Office Location',
            'bio' => 'Bio',
            'created_at' => 'Created At'
        ]);
    } else {
        exportToPDF($mentors, 'Mentors Report', 'mentors');
    }
}

function exportAllocations($format) {
    global $db;
    
    $allocations = $db->fetchAll("
        SELECT 
            s.roll_no,
            u1.name as student_name,
            u1.email as student_email,
            s.year,
            s.section,
            s.project_domain,
            u2.name as mentor_name,
            u2.email as mentor_email,
            m.employee_id,
            m.department,
            m.designation,
            a.allocated_date,
            a.status,
            a.allocation_reason
        FROM allocations a
        JOIN students s ON a.student_id = s.id
        JOIN users u1 ON s.user_id = u1.id
        JOIN mentors m ON a.mentor_id = m.id
        JOIN users u2 ON m.user_id = u2.id
        ORDER BY a.allocated_date DESC
    ");
    
    if ($format === 'csv') {
        exportToCSV($allocations, 'allocations', [
            'roll_no' => 'Student Roll No',
            'student_name' => 'Student Name',
            'student_email' => 'Student Email',
            'year' => 'Year',
            'section' => 'Section',
            'project_domain' => 'Project Domain',
            'mentor_name' => 'Mentor Name',
            'mentor_email' => 'Mentor Email',
            'employee_id' => 'Mentor Employee ID',
            'department' => 'Mentor Department',
            'designation' => 'Mentor Designation',
            'allocated_date' => 'Allocated Date',
            'status' => 'Status',
            'allocation_reason' => 'Allocation Reason'
        ]);
    } else {
        exportToPDF($allocations, 'Mentor Allocations Report', 'allocations');
    }
}

function exportMeetings($format) {
    global $db;
    
    $meetings = $db->fetchAll("
        SELECT 
            s.roll_no,
            u1.name as student_name,
            u2.name as mentor_name,
            m.employee_id,
            mt.meeting_date,
            mt.meeting_time,
            mt.purpose,
            mt.agenda,
            mt.notes,
            mt.status,
            mt.created_at
        FROM meetings mt
        JOIN students s ON mt.student_id = s.id
        JOIN users u1 ON s.user_id = u1.id
        JOIN mentors m ON mt.mentor_id = m.id
        JOIN users u2 ON m.user_id = u2.id
        ORDER BY mt.meeting_date DESC, mt.meeting_time DESC
    ");
    
    if ($format === 'csv') {
        exportToCSV($meetings, 'meetings', [
            'roll_no' => 'Student Roll No',
            'student_name' => 'Student Name',
            'mentor_name' => 'Mentor Name',
            'employee_id' => 'Mentor Employee ID',
            'meeting_date' => 'Meeting Date',
            'meeting_time' => 'Meeting Time',
            'purpose' => 'Purpose',
            'agenda' => 'Agenda',
            'notes' => 'Notes',
            'status' => 'Status',
            'created_at' => 'Created At'
        ]);
    } else {
        exportToPDF($meetings, 'Meetings Report', 'meetings');
    }
}

function exportKPI($format) {
    global $db;
    
    $kpi_data = $db->fetchAll("
        SELECT 
            s.roll_no,
            u.name as student_name,
            s.year,
            s.section,
            s.project_domain,
            u2.name as mentor_name,
            m.employee_id,
            AVG(CASE WHEN km.metric_name = 'Course Completion' THEN km.metric_value END) as course_completion,
            AVG(CASE WHEN km.metric_name = 'Meeting Attendance' THEN km.metric_value END) as meeting_attendance,
            AVG(CASE WHEN km.metric_name = 'Project Progress' THEN km.metric_value END) as project_progress,
            AVG(CASE WHEN km.metric_name = 'Academic Performance' THEN km.metric_value END) as academic_performance
        FROM students s
        JOIN users u ON s.user_id = u.id
        LEFT JOIN allocations a ON s.id = a.student_id AND a.status = 'active'
        LEFT JOIN mentors m2 ON a.mentor_id = m2.id
        LEFT JOIN users u2 ON m2.user_id = u2.id
        LEFT JOIN mentors m ON a.mentor_id = m.id
        LEFT JOIN kpi_metrics km ON s.id = km.student_id
        GROUP BY s.id, s.roll_no, u.name, s.year, s.section, s.project_domain, u2.name, m.employee_id
        ORDER BY (course_completion + meeting_attendance + project_progress + academic_performance) / 4 DESC
    ");
    
    if ($format === 'csv') {
        exportToCSV($kpi_data, 'kpi_data', [
            'roll_no' => 'Student Roll No',
            'student_name' => 'Student Name',
            'year' => 'Year',
            'section' => 'Section',
            'project_domain' => 'Project Domain',
            'mentor_name' => 'Mentor Name',
            'employee_id' => 'Mentor Employee ID',
            'course_completion' => 'Course Completion (%)',
            'meeting_attendance' => 'Meeting Attendance (%)',
            'project_progress' => 'Project Progress (%)',
            'academic_performance' => 'Academic Performance (%)'
        ]);
    } else {
        exportToPDF($kpi_data, 'KPI Performance Report', 'kpi_data');
    }
}

function exportNotifications($format) {
    global $db;
    
    $notifications = $db->fetchAll("
        SELECT 
            u.name as user_name,
            u.email,
            u.role,
            n.title,
            n.message,
            n.type,
            n.is_read,
            n.related_type,
            n.created_at
        FROM notifications n
        JOIN users u ON n.user_id = u.id
        ORDER BY n.created_at DESC
    ");
    
    if ($format === 'csv') {
        exportToCSV($notifications, 'notifications', [
            'user_name' => 'User Name',
            'email' => 'Email',
            'role' => 'Role',
            'title' => 'Title',
            'message' => 'Message',
            'type' => 'Type',
            'is_read' => 'Is Read',
            'related_type' => 'Related Type',
            'created_at' => 'Created At'
        ]);
    } else {
        exportToPDF($notifications, 'Notifications Report', 'notifications');
    }
}

function exportToCSV($data, $filename, $headers) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '_' . date('Y-m-d_H-i-s') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Write headers
    fputcsv($output, array_values($headers));
    
    // Write data
    foreach ($data as $row) {
        $csv_row = [];
        foreach (array_keys($headers) as $key) {
            $value = $row[$key] ?? '';
            // Convert boolean values
            if (is_bool($value)) {
                $value = $value ? 'Yes' : 'No';
            }
            // Format dates
            if (in_array($key, ['created_at', 'allocated_date', 'meeting_date', 'date_of_birth'])) {
                $value = $value ? date('Y-m-d H:i:s', strtotime($value)) : '';
            }
            $csv_row[] = $value;
        }
        fputcsv($output, $csv_row);
    }
    
    fclose($output);
    exit();
}

function exportToPDF($data, $title, $type) {
    // Simple PDF generation using HTML to PDF conversion
    // In a real implementation, you would use a library like TCPDF or FPDF
    
    $html = generatePDFHTML($data, $title, $type);
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Y-m-d_H-i-s') . '.pdf"');
    
    // For now, output HTML that can be printed as PDF
    echo $html;
    exit();
}

function generatePDFHTML($data, $title, $type) {
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <title>' . $title . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { color: #0d6efd; text-align: center; }
            h2 { color: #6c757d; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f8f9fa; font-weight: bold; }
            .header { text-align: center; margin-bottom: 30px; }
            .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #6c757d; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>BANGALORE INSTITUTE OF TECHNOLOGY</h1>
            <h2>DEPARTMENT OF INFORMATION SCIENCE AND ENGINEERING</h2>
            <h3>' . $title . '</h3>
            <p>Generated on: ' . date('F j, Y g:i A') . '</p>
        </div>';
    
    if (!empty($data)) {
        $html .= '<table>';
        
        // Table headers
        $html .= '<tr>';
        foreach (array_keys($data[0]) as $key) {
            $html .= '<th>' . ucwords(str_replace('_', ' ', $key)) . '</th>';
        }
        $html .= '</tr>';
        
        // Table data
        foreach ($data as $row) {
            $html .= '<tr>';
            foreach ($row as $value) {
                $display_value = $value ?? '';
                if (is_bool($display_value)) {
                    $display_value = $display_value ? 'Yes' : 'No';
                }
                $html .= '<td>' . htmlspecialchars($display_value) . '</td>';
            }
            $html .= '</tr>';
        }
        
        $html .= '</table>';
    } else {
        $html .= '<p>No data available for export.</p>';
    }
    
    $html .= '
        <div class="footer">
            <p>© 2025 Bangalore Institute of Technology – Smart Mentorship Portal</p>
        </div>
    </body>
    </html>';
    
    return $html;
}
?>