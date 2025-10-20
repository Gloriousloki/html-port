<?php
// SMAPTS - Configuration
// Update DB credentials as per your environment

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database
const DB_HOST = 'localhost';
const DB_NAME = 'smapts';
const DB_USER = 'root';
const DB_PASS = '';

// App
const APP_NAME = 'Smart Mentorship and Academic Performance Tracking System (SMAPTS)';
const BASE_URL = '/'; // Adjust if the app is in a subfolder

// Uploads
const MAX_UPLOAD_BYTES = 5 * 1024 * 1024; // 5 MB
const PROFILE_PHOTO_DIR = 'uploads/profile_photos';
const RESUME_DIR = 'uploads/resumes';
const LOGO_DIR = 'uploads/logo';

// Security
const CSRF_TOKEN_KEY = '_csrf_token';

// Timezone
date_default_timezone_set('Asia/Kolkata');
