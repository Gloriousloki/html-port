<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function notify_user(int $userId, string $role, string $title, string $body): void {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, role, title, body, created_at, is_read) VALUES (?, ?, ?, ?, NOW(), 0)');
    $stmt->execute([$userId, $role, $title, $body]);
}

function notify_meeting_schedule(int $studentUserId, int $mentorUserId, string $when, string $purpose): void {
    $title = 'Meeting Scheduled';
    $body = "A meeting is scheduled on $when. Purpose: $purpose";
    notify_user($studentUserId, 'student', $title, $body);
    notify_user($mentorUserId, 'mentor', $title, $body);
}
