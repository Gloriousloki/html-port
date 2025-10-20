<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$auth = new Auth($db);
$auth->logout();

// Redirect to login page
header("Location: index.php");
exit();
?>