<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

function authenticate(string $username, string $password): bool {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'mentor_id' => $user['mentor_id'] ? (int)$user['mentor_id'] : null,
            'student_id' => $user['student_id'] ? (int)$user['student_id'] : null,
        ];
        // Regenerate session ID upon login
        session_regenerate_id(true);
        return true;
    }
    return false;
}

function require_login(): void {
    if (!current_user()) {
        flash_set('auth', 'Please login to continue', 'warning');
        redirect(BASE_URL . 'index.php');
    }
}

function require_role($roles): void {
    $role = user_role();
    $roles = (array)$roles;
    if (!$role || !in_array($role, $roles, true)) {
        flash_set('auth', 'Access denied for your role', 'danger');
        redirect(BASE_URL . 'index.php');
    }
}

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}
