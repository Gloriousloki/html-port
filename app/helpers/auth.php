<?php

function start_session_secure(): void {
    $config = require __DIR__ . '/../config/config.php';
    if (session_status() === PHP_SESSION_NONE) {
        session_name($config['security']['session_name']);
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
        ]);
    }
}

function csrf_token(): string {
    start_session_secure();
    $config = require __DIR__ . '/../config/config.php';
    if (empty($_SESSION[$config['security']['csrf_token_key']])) {
        $_SESSION[$config['security']['csrf_token_key']] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$config['security']['csrf_token_key']];
}

function verify_csrf(string $token): bool {
    $config = require __DIR__ . '/../config/config.php';
    return hash_equals($_SESSION[$config['security']['csrf_token_key']] ?? '', $token);
}

function require_login(array $roles = []): void {
    start_session_secure();
    if (!isset($_SESSION['user'])) {
        header('Location: /public/login.php');
        exit;
    }
    if ($roles && !in_array($_SESSION['user']['role'], $roles, true)) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

function login_user(array $user): void {
    start_session_secure();
    $_SESSION['user'] = [
        'id' => $user['id'],
        'role' => $user['role'],
        'name' => $user['name'] ?? $user['email'] ?? 'User',
    ];
}

function logout_user(): void {
    start_session_secure();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
