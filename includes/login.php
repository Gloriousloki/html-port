<?php
session_start();
require_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    
    if (empty($email) || empty($password) || empty($role)) {
        $_SESSION['error'] = 'All fields are required.';
        header('Location: ../index.php');
        exit();
    }
    
    if (login($email, $password, $role)) {
        $user = getCurrentUser();
        $_SESSION['success'] = 'Login successful! Welcome, ' . $user['name'];
        
        // Redirect based on role
        switch ($role) {
            case 'admin':
                header('Location: ../admin/dashboard.php');
                break;
            case 'mentor':
                header('Location: ../mentor/dashboard.php');
                break;
            case 'student':
                header('Location: ../student/dashboard.php');
                break;
        }
        exit();
    } else {
        $_SESSION['error'] = 'Invalid credentials or role selection.';
        header('Location: ../index.php');
        exit();
    }
} else {
    header('Location: ../index.php');
    exit();
}
?>