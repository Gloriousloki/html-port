<?php
require_once __DIR__ . '/../../app/helpers/auth.php';
require_once __DIR__ . '/../../app/db/Database.php';
header('Content-Type: application/json');
start_session_secure();
if (empty($_SESSION['user'])) {
    echo json_encode(['count' => 0]);
    exit;
}
$pdo = Database::getInstance();
$stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0');
$stmt->execute([$_SESSION['user']['id']]);
$row = $stmt->fetch();
$count = (int)($row['c'] ?? 0);

echo json_encode(['count' => $count]);
