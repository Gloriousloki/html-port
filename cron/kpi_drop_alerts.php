<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notify.php';

$pdo = Database::getConnection();

// Threshold for alerts
$threshold = 50.0;

// For each student, if any KPI below threshold, notify student and mentor
$stmt = $pdo->query("SELECT s.id AS student_id, s.name, s.mentor_id, k.metric_key, k.metric_value
  FROM students s JOIN kpi_metrics k ON k.student_id = s.id
  WHERE k.metric_value < $threshold");
$rows = $stmt->fetchAll();

$byStudent = [];
foreach ($rows as $r) {
    $byStudent[$r['student_id']][] = $r;
}

foreach ($byStudent as $studentId => $items) {
    // find user ids
    $suid = (int)$pdo->query('SELECT id FROM users WHERE student_id='.(int)$studentId.' LIMIT 1')->fetchColumn();
    $mentorId = (int)$pdo->query('SELECT mentor_id FROM students WHERE id='.(int)$studentId)->fetchColumn();
    $muid = $mentorId ? (int)$pdo->query('SELECT id FROM users WHERE mentor_id='.(int)$mentorId.' LIMIT 1')->fetchColumn() : 0;

    $list = array_map(function($x){ return $x['metric_key'].": ".$x['metric_value']; }, $items);
    $body = 'KPI drop detected: '.implode(', ', $list);
    if ($suid) notify_user($suid, 'student', 'KPI Alert', $body);
    if ($muid) notify_user($muid, 'mentor', 'KPI Alert', $body);
}
