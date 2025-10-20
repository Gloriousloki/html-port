<?php
require_once __DIR__ . '/../app/helpers/auth.php';
logout_user();
header('Location: /public/index.php');
exit;
