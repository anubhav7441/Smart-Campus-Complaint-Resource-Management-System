# 🏫 Smart Campus — Complaint & Resource Management System

> **B.Tech Final Year Project** | PHP 8 · MySQL · Bootstrap 5 · Chart.js

A production-ready web application for colleges and universities to manage student complaints and campus resource bookings. Built with a modern glassmorphism UI, role-based access control, real-time notifications, and comprehensive analytics.

---

## 📸 Features at a Glance

| Module | Features |
|---|---|
| **Authentication** | Login, Register, Forgot/Reset Password, Profile, Avatar upload |
| **Student Dashboard** | Stats cards, complaint tracking, booking panel, Chart.js activity chart |
| **Complaint Management** | Submit with attachment, category picker, priority levels, status timeline, comment thread |
| **Resource Booking** | Browse resources, live conflict detection, time slot viewer, cancel booking |
| **Admin Panel** | Full complaint/booking/user management, assign staff, approve/reject |
| **Email Notifications** | PHPMailer integration — welcome, complaint, booking, reset emails |
| **Reports & Analytics** | 8 Chart.js charts, KPI cards, CSV export, print view |
| **Security** | CSRF, XSS, prepared statements, rate limiting, file upload validation, .htaccess hardening |

---

## 🛠 Tech Stack

- **Backend:** PHP 8.1+ (Core PHP, PDO)
- **Database:** MySQL 8.0+
- **Frontend:** HTML5, Bootstrap 5.3, JavaScript ES6+, Chart.js 4
- **Email:** PHPMailer 6 (optional)
- **Server:** Apache (XAMPP compatible)

---

## ⚡ Quick Start (XAMPP)

### 1. Place the project
```
Copy smart_campus/ → C:\xampp\htdocs\smart_campus\
```

### 2. Start XAMPP
Start **Apache** and **MySQL** from XAMPP Control Panel.

### 3. Import the database
- Open `http://localhost/phpmyadmin`
- Click **Import** → Choose `database/schema.sql` → **Go**

### 4. Configure database
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'smart_campus_db');
define('DB_USER', 'root');
define('DB_PASS', '');        // your MySQL password
```

### 5. Set your base URL
Edit `config/app.php`:
```php
define('BASE_URL', 'http://localhost/smart_campus');
```

### 6. Visit the app
```
http://localhost/smart_campus/
```

---

## 🔑 Demo Accounts

| Role    | Email                | Password   |
|---------|----------------------|------------|
| Admin   | admin@campus.edu     | password   |
| Staff   | staff@campus.edu     | password   |
| Student | student@campus.edu   | password   |

> ⚠️ Change all passwords immediately before deployment.

---

## 📧 Email Setup (PHPMailer)

### Install PHPMailer

**Option A — Composer (recommended):**
```bash
cd /path/to/smart_campus
composer require phpmailer/phpmailer
```

**Option B — Manual (no Composer):**
1. Download from https://github.com/PHPMailer/PHPMailer/releases
2. Extract `src/` to `vendor/phpmailer/phpmailer/src/`

### Configure SMTP
Edit `config/mail.php`:
```php
define('MAIL_USERNAME', 'your@gmail.com');
define('MAIL_PASSWORD', 'your-16-char-app-password');
define('MAIL_FROM_EMAIL', 'your@gmail.com');
```

**For Gmail:**
1. Go to Google Account → Security → 2-Step Verification → App Passwords
2. Generate a password for "Mail" → paste into `MAIL_PASSWORD`

**For development:** Set `MAIL_ENABLED = false` — emails are logged to `logs/error.log` instead.

---

## 📁 Project Structure

```
smart_campus/
├── .htaccess                  ← Security headers, URL rules
├── index.php                  ← Entry point (auto-redirects by role)
├── error.php                  ← Custom 403/404/500 pages
│
├── config/
│   ├── app.php                ← App constants, paths, timezone
│   ├── database.php           ← PDO singleton connection
│   └── mail.php               ← SMTP configuration
│
├── database/
│   └── schema.sql             ← Full DB schema + seed data
│
├── includes/
│   ├── bootstrap.php          ← Master loader (include on every page)
│   ├── session.php            ← SessionManager class
│   ├── security.php           ← CSRF, XSS helpers, file validation
│   ├── helpers.php            ← DB helpers, formatters, pagination
│   ├── auth.php               ← Auth middleware (requireLogin etc.)
│   ├── mailer.php             ← Mailer class (PHPMailer wrapper)
│   ├── email_triggers.php     ← Email event dispatcher
│   └── rate_limiter.php       ← Session-based rate limiting
│
├── modules/
│   ├── User.php               ← User model
│   ├── Complaint.php          ← Complaint model
│   └── Booking.php            ← Booking model
│
├── auth/
│   ├── login.php              ← Sign in (with rate limiting)
│   ├── register.php           ← Sign up
│   ├── forgot-password.php    ← Password reset request
│   ├── reset-password.php     ← Set new password
│   ├── profile.php            ← Edit profile, change password, avatar
│   └── logout.php             ← Session destroy
│
├── student/
│   ├── index.php              ← Student dashboard
│   ├── complaints.php         ← List/filter complaints
│   ├── new-complaint.php      ← Submit complaint form
│   ├── complaint-detail.php   ← View complaint + comments
│   ├── book-resource.php      ← Browse resources
│   ├── booking-form.php       ← Book a resource (live conflict check)
│   ├── bookings.php           ← My bookings list
│   └── notifications.php      ← All notifications
│
├── admin/
│   ├── index.php              ← Admin dashboard
│   ├── complaints.php         ← All complaints (filterable)
│   ├── complaint-detail.php   ← Update status, assign, comment
│   ├── bookings.php           ← Approve/reject bookings
│   ├── resources.php          ← Enable/disable, add resources
│   ├── users.php              ← Manage users
│   ├── announcements.php      ← Post campus-wide announcements
│   ├── notifications.php      ← Admin notifications
│   └── reports.php            ← Analytics + CSV export
│
├── api/
│   ├── notifications.php      ← Notification count/list/mark-read
│   ├── bookings.php           ← Slot availability + conflict check
│   └── export.php             ← CSV downloads
│
├── templates/
│   ├── header.php             ← HTML head template
│   ├── footer.php             ← JS includes + toast container
│   ├── sidebar_student.php    ← Student sidebar
│   ├── sidebar_admin.php      ← Admin sidebar
│   └── topnav.php             ← Top navigation bar
│
├── assets/
│   ├── css/main.css           ← Global stylesheet (design system)
│   └── js/main.js             ← Global JS (toast, AJAX, sidebar)
│
└── uploads/
    ├── .htaccess              ← Blocks PHP execution in uploads
    ├── complaints/            ← Complaint attachments
    └── profiles/              ← User avatars
```

---

## 🔒 Security Features

| Feature | Implementation |
|---|---|
| SQL Injection | PDO prepared statements everywhere |
| XSS | `e()` helper (`htmlspecialchars`) on all output |
| CSRF | Token on every form, verified server-side |
| Password Hashing | `bcrypt` cost 12 via `password_hash()` |
| Session Security | `httponly`, `samesite=Lax`, timeout, ID regeneration |
| Rate Limiting | 5 login attempts per 10 minutes (session-based) |
| File Uploads | Real MIME type check via `finfo`, PHP blocked in uploads/ |
| Directory Access | `.htaccess` blocks `config/`, `includes/`, `modules/` etc. |
| Security Headers | CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy |

---

## 🚀 Production Deployment Checklist

```
[ ] Change all demo account passwords
[ ] Set APP_ENV = 'production' in config/app.php
[ ] Set APP_DEBUG = false
[ ] Fill in SMTP credentials in config/mail.php
[ ] Set MAIL_ENABLED = true
[ ] Uncomment HTTPS redirect in .htaccess
[ ] Uncomment HSTS header in .htaccess
[ ] Set DB_PASS to a strong password
[ ] Move /logs/ outside webroot or restrict via .htaccess
[ ] Set correct file permissions: uploads/ → 755, config/ → 644
[ ] Enable PHP error logging (not display) in config/app.php
[ ] Run: composer install (for PHPMailer)
[ ] Test all email triggers
[ ] Test file upload validation
[ ] Test CSRF on all forms
```

---

## 🗄 Database Schema Overview

| Table | Purpose |
|---|---|
| `users` | Students, staff, admins with role-based access |
| `complaint_categories` | Predefined complaint types with icons/colours |
| `complaints` | Core complaint records with status/priority/assignment |
| `complaint_comments` | Threaded comments (internal/public) |
| `resources` | Bookable campus resources |
| `bookings` | Resource booking requests |
| `notifications` | In-app notification store |
| `announcements` | Admin broadcast messages |
| `activity_logs` | Audit trail for all major actions |
| `settings` | Key-value app configuration |

---

## 📊 Phase Completion

| Phase | Description | Status |
|---|---|---|
| 1 | Architecture, DB Schema, Config | ✅ Complete |
| 2 | Authentication System | ✅ Complete |
| 3 | Student Dashboard | ✅ Complete |
| 4 | Complaint Management | ✅ Complete |
| 5 | Resource Booking | ✅ Complete |
| 6 | Admin Panel | ✅ Complete |
| 7 | Email Notifications + Reports | ✅ Complete |
| 8 | Security Hardening + Deployment | ✅ Complete |

---

## 👨‍💻 Credits

Built as a **B.Tech 7th Semester Final Year Project**.

- UI Design: Bootstrap 5.3 + Custom Glassmorphism CSS
- Charts: Chart.js 4
- Icons: Bootstrap Icons 1.11
- Email: PHPMailer 6
- Font: Plus Jakarta Sans (Google Fonts)

---

*Smart Campus — Making campus life more organised, one complaint at a time.*
