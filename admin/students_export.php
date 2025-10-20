<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

require_login();
require_role('admin');

$pdo = Database::getConnection();
$rows = $pdo->query('SELECT s.roll_no, s.name, s.gender, s.dob, s.email, s.phone, s.year_section, s.pref_project_domain, s.interest_path, m.name AS mentor_name FROM students s LEFT JOIN mentors m ON m.id=s.mentor_id ORDER BY s.roll_no')->fetchAll();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="students_export.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Roll No','Name','Gender','DOB','Email','Phone','Year/Section','Preferred Domain','Interest Path','Mentor']);
foreach ($rows as $r) {
    fputcsv($out, [$r['roll_no'],$r['name'],$r['gender'],$r['dob'],$r['email'],$r['phone'],$r['year_section'],$r['pref_project_domain'],$r['interest_path'],$r['mentor_name']]);
}
fclose($out);
