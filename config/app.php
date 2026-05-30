<?php
/**
 * Smart Campus - Application Configuration
 * File: /config/app.php
 *
 * Central place for all app-wide constants and helpers.
 * Include this file (via bootstrap.php) at the top of every page.
 */

// ── Environment ────────────────────────────────────────────
define('APP_ENV',     'development');   // 'production' on live server
define('APP_DEBUG',   APP_ENV === 'development');

// ── Paths ───────────────────────────────────────────────────
define('ROOT_PATH',   dirname(__DIR__));          // /project-root
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOADS_PATH',  ROOT_PATH . '/uploads');
define('TEMPLATES_PATH', ROOT_PATH . '/templates');

// ── URL (adjust to your XAMPP vhost or folder name) ─────────
define('BASE_URL', 'http://localhost/smart_campus');
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOADS_URL', BASE_URL . '/uploads');

// ── Session ─────────────────────────────────────────────────
define('SESSION_NAME',    'SC_SESSION');
define('SESSION_TIMEOUT', 3600);        // 1 hour

// ── Security ────────────────────────────────────────────────
define('CSRF_TOKEN_KEY', 'csrf_token');
define('BCRYPT_COST',    12);

// ── File Uploads ─────────────────────────────────────────────
define('MAX_FILE_SIZE',       5 * 1024 * 1024);  // 5 MB in bytes
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_DOC_TYPES',   ['application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);
define('ALLOWED_UPLOAD_TYPES', array_merge(ALLOWED_IMAGE_TYPES, ALLOWED_DOC_TYPES));

// ── Pagination ───────────────────────────────────────────────
define('ITEMS_PER_PAGE', 15);

// ── Date / Time ──────────────────────────────────────────────
date_default_timezone_set('Asia/Kolkata');
define('DATE_FORMAT',      'd M Y');
define('DATETIME_FORMAT',  'd M Y, h:i A');
define('DB_DATE_FORMAT',   'Y-m-d');
define('DB_DATETIME_FORMAT','Y-m-d H:i:s');

// ── Role Constants ───────────────────────────────────────────
define('ROLE_STUDENT', 'student');
define('ROLE_STAFF',   'staff');
define('ROLE_ADMIN',   'admin');

// ── Complaint Status Labels ──────────────────────────────────
define('COMPLAINT_STATUSES', [
    'open'        => ['label' => 'Open',        'class' => 'badge-open'],
    'in_progress' => ['label' => 'In Progress', 'class' => 'badge-progress'],
    'resolved'    => ['label' => 'Resolved',    'class' => 'badge-resolved'],
    'closed'      => ['label' => 'Closed',      'class' => 'badge-closed'],
    'rejected'    => ['label' => 'Rejected',    'class' => 'badge-rejected'],
]);

// ── Priority Labels ──────────────────────────────────────────
define('PRIORITY_LEVELS', [
    'low'      => ['label' => 'Low',      'class' => 'priority-low'],
    'medium'   => ['label' => 'Medium',   'class' => 'priority-medium'],
    'high'     => ['label' => 'High',     'class' => 'priority-high'],
    'critical' => ['label' => 'Critical', 'class' => 'priority-critical'],
]);

// ── Error Reporting ──────────────────────────────────────────
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', ROOT_PATH . '/logs/error.log');
}
