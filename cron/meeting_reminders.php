<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/notify.php';

$pdo = Database::getConnection();

// Find meetings in next 24 hours without reminder sent
$stmt = $pdo->query("SELECT mt.*, su.id AS student_user_id, mu.id AS mentor_user_id
  FROM meetings mt
  JOIN users su ON su.student_id = mt.student_id
  JOIN users mu ON mu.mentor_id = mt.mentor_id
  WHERE mt.reminder_sent = 0 AND mt.scheduled_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 1 DAY)");
$rows = $stmt->fetchAll();
foreach ($rows as $r) {
    $when = date('d M Y, h:i A', strtotime($r['scheduled_at']));
    $title = 'Upcoming Meeting Reminder';
    $body = "Reminder: meeting on $when. Purpose: {$r['purpose']}";
    notify_user((int)$r['student_user_id'], 'student', $title, $body);
    notify_user((int)$r['mentor_user_id'], 'mentor', $title, $body);
    $pdo->prepare('UPDATE meetings SET reminder_sent = 1 WHERE id = ?')->execute([(int)$r['id']]);
}
