# Smart Campus — Database & Project Setup Guide

## Prerequisites

- XAMPP (PHP 8.1+ | MySQL 8.0+ | Apache)
- phpMyAdmin (comes with XAMPP)
- A browser

---

## Step 1 — Place the Project

Copy the entire `smart_campus/` folder into:

```
C:\xampp\htdocs\smart_campus\          (Windows)
/opt/lampp/htdocs/smart_campus/        (Linux)
/Applications/XAMPP/htdocs/smart_campus/ (macOS)
```

---

## Step 2 — Create the Database

### Option A — phpMyAdmin (Recommended)

1. Start XAMPP → start **Apache** and **MySQL**
2. Visit `http://localhost/phpmyadmin`
3. Click **Import** tab in the top menu
4. Click **Choose File** → select `/database/schema.sql`
5. Click **Go** — the database `smart_campus_db` is created automatically

### Option B — MySQL CLI

```bash
mysql -u root -p < /path/to/smart_campus/database/schema.sql
```

---

## Step 3 — Configure Database Connection

Open `/config/database.php` and update if needed:

```php
define('DB_HOST', 'localhost');   // Usually 'localhost'
define('DB_NAME', 'smart_campus_db');
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '');            // Your MySQL password (blank for default XAMPP)
```

---

## Step 4 — Configure Base URL

Open `/config/app.php` and set:

```php
define('BASE_URL', 'http://localhost/smart_campus');
```

If you placed the folder in a subfolder, update accordingly.

---

## Step 5 — Create Upload Directories

The following folders need to exist and be writable:

```
/uploads/complaints/
/uploads/profiles/
/logs/
```

On Linux/macOS, run:
```bash
chmod -R 755 uploads/ logs/
```

On Windows, these are auto-writable for localhost.

---

## Step 6 — Test the Installation

Visit: `http://localhost/smart_campus/`

You should see the login page.

---

## Demo Accounts

| Role    | Email                | Password   |
|---------|----------------------|------------|
| Admin   | admin@campus.edu     | password   |
| Staff   | staff@campus.edu     | password   |
| Student | student@campus.edu   | password   |

> **Important:** Change all passwords immediately in production.

---

## Folder Structure

```
smart_campus/
├── assets/
│   ├── css/
│   │   └── main.css          # Global stylesheet
│   ├── js/
│   │   └── main.js           # Global JavaScript
│   └── images/
├── config/
│   ├── app.php               # App constants & settings
│   └── database.php          # DB connection (PDO singleton)
├── database/
│   └── schema.sql            # Full DB schema + seed data
├── includes/
│   ├── bootstrap.php         # Master include for all pages
│   ├── helpers.php           # Utility functions
│   ├── session.php           # Session management
│   └── security.php          # CSRF, XSS, sanitization
├── templates/
│   ├── header.php            # HTML <head> + opening body
│   └── footer.php            # JS includes + closing tags
├── modules/                  # Shared business logic (coming in later phases)
├── uploads/
│   ├── complaints/           # Uploaded complaint attachments
│   └── profiles/             # User profile pictures
├── admin/                    # Admin panel (Phase 6)
├── student/                  # Student pages (Phase 3+)
├── api/                      # AJAX endpoints
├── logs/                     # Error logs (gitignored)
└── index.php                 # Entry point / redirect
```

---

## Security Notes

- All passwords are hashed with `bcrypt` (cost 12)
- All DB queries use **PDO prepared statements**
- CSRF tokens on every form
- XSS prevented via `e()` helper (htmlspecialchars)
- File uploads validated by real MIME type (finfo)
- Sessions are hardened (httponly, samesite=Lax, timeout)

---

## Phase Status

| Phase | Description                         | Status     |
|-------|-------------------------------------|------------|
| 1     | Architecture, DB, Config            | ✅ Complete |
| 2     | Authentication (Login/Register)     | ⏳ Next     |
| 3     | Student Dashboard                   | Pending    |
| 4     | Complaint Management                | Pending    |
| 5     | Resource Booking                    | Pending    |
| 6     | Admin Panel                         | Pending    |
| 7     | Notifications + Email               | Pending    |
| 8     | Reports & Analytics                 | Pending    |
| 9     | Security Hardening + Deployment     | Pending    |
