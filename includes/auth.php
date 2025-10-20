<?php
require_once '../config/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    global $db;
    $user = $db->fetchOne(
        "SELECT * FROM users WHERE id = ? AND role = ?",
        [$_SESSION['user_id'], $_SESSION['role']]
    );
    
    return $user;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../index.php');
        exit();
    }
}

function requireRole($allowedRoles) {
    requireLogin();
    
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        header('Location: ../index.php');
        exit();
    }
}

function login($email, $password, $role) {
    global $db;
    
    $user = $db->fetchOne(
        "SELECT * FROM users WHERE email = ? AND role = ?",
        [$email, $role]
    );
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['name'] = $user['name'];
        return true;
    }
    
    return false;
}

function logout() {
    session_destroy();
    header('Location: ../index.php');
    exit();
}

function generatePassword($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    return substr(str_shuffle($chars), 0, $length);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}
?>