<?php
/**
 * Logout Handler
 * SMAPTS - Smart Mentorship and Academic Performance Tracking System
 */

require_once 'config/config.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$auth->logout();
redirect('index.php');
?>
