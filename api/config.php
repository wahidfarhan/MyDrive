<?php
// MyDrive Configuration File

// SMTP Settings (Gmail Example)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USER', 'bdmoviecenter6@gmail.com');
define('SMTP_PASS', 'psuh futh asou vkec');
define('SMTP_PORT', 587);
define('SMTP_FROM_EMAIL', 'bdmoviecenter6@gmail.com');
define('SMTP_FROM_NAME', 'MyDrive Security');

// Storage Settings
define('MAX_STORAGE_BYTES', 500 * 1024 * 1024); // 500MB

// Security
define('SESSION_LIFETIME', 1800); // 30 minutes

// Environment Toggle
define('PRODUCTION', true); // Set to false during local development

if (PRODUCTION) {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}
?>
