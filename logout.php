<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
logout();
flash_set('auth', 'You have been logged out', 'success');
redirect('index.php');
