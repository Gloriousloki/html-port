<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_once __DIR__ . '/../app/db/Database.php';
start_session_secure();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /public/login.php');
    exit;
}

if (!verify_csrf($_POST['csrf'] ?? '')) {
    http_response_code(400);
    echo 'Invalid CSRF token';
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

if ($email === '' || $password === '' || $role === '') {
    header('Location: /public/login.php?error=1');
    exit;
}

$pdo = Database::getInstance();
$stmt = $pdo->prepare('SELECT id, email, password_hash, role, name FROM users WHERE email = ? AND role = ? LIMIT 1');
$stmt->execute([$email, $role]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    header('Location: /public/login.php?error=1');
    exit;
}

login_user($user);

switch ($user['role']) {
    case 'admin':
        header('Location: /admin/index.php');
        break;
    case 'mentor':
        header('Location: /mentor/index.php');
        break;
    case 'student':
        header('Location: /student/index.php');
        break;
    default:
        header('Location: /public/index.php');
}
exit;
