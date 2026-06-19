<?php

define('WEATHER_API_KEY', '7a10071f602a5c2d299530cfceeaecc1');

// ===== DATABASE CONFIGURATION =====
define('DB_SERVERNAME', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'campusfit');

// ===== APPLICATION CONFIGURATION =====
define('APP_URL', 'https://yourwebsite.com');
define('APP_NAME', 'CampusFit');
define('TIMEZONE', 'UTC');

// ===== SECURITY CONFIGURATION =====
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('CSRF_TOKEN_LENGTH', 32);

// ===== EMAIL CONFIGURATION =====
// Configure your PHPMailer settings here
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
define('MAIL_FROM', 'noreply@campusfit.com');
define('MAIL_FROM_NAME', 'CampusFit');

?>
