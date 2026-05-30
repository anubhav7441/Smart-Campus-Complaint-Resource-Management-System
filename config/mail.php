<?php
/**
 * Smart Campus — Email (SMTP) Configuration
 * File: /config/mail.php
 *
 * Configure your SMTP credentials here.
 * For Gmail: enable "App Passwords" under your Google Account security settings.
 * For development: set MAIL_ENABLED to false to only log emails (no actual sending).
 */

define('MAIL_ENABLED',    true);       // Set false to disable real sending (dev mode)

// ── SMTP Settings ─────────────────────────────────────────────
define('MAIL_HOST',       'smtp.gmail.com');  // smtp.office365.com for Outlook
define('MAIL_PORT',       587);               // 587 = TLS | 465 = SSL
define('MAIL_ENCRYPTION', 'tls');             // 'tls' or 'ssl'
define('MAIL_USERNAME',   '');                // Your full Gmail address
define('MAIL_PASSWORD',   '');                // Gmail App Password (16-char)
define('MAIL_FROM_EMAIL', '');                // Same as MAIL_USERNAME usually
define('MAIL_FROM_NAME',  'Smart Campus');

// ── Per-event email switches ───────────────────────────────────
define('MAIL_ON_COMPLAINT_SUBMIT',  true);   // Student submits complaint
define('MAIL_ON_STATUS_UPDATE',     true);   // Complaint status changes
define('MAIL_ON_BOOKING_SUBMIT',    true);   // Student submits booking
define('MAIL_ON_BOOKING_DECISION',  true);   // Admin approves/rejects booking
define('MAIL_ON_REGISTER',          true);   // New student registers
define('MAIL_ON_PASSWORD_RESET',    true);   // Password reset request
