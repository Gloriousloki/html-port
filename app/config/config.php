<?php
// Global configuration for SMAPTS

return [
    'app_name' => 'Smart Mentorship and Academic Performance Tracking System (SMAPTS)',
    'base_url' => '', // Set in README to your server base URL
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'smapts_db',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'uploads' => [
        'logo_dir' => __DIR__ . '/../../uploads/logo',
        'profiles_dir' => __DIR__ . '/../../uploads/profiles',
        'resumes_dir' => __DIR__ . '/../../uploads/resumes',
        'max_profile_size' => 2 * 1024 * 1024, // 2MB
        'max_resume_size' => 5 * 1024 * 1024, // 5MB
    ],
    'security' => [
        'session_name' => 'smapts_session',
        'csrf_token_key' => 'smapts_csrf',
        'password_algo' => PASSWORD_DEFAULT,
    ],
];
