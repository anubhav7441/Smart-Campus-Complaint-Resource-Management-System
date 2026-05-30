-- ============================================================
-- Smart Campus Complaint & Resource Management System
-- Database Schema v1.0
-- Author: Generated for B.Tech Final Year Project
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- Create and select database
CREATE DATABASE IF NOT EXISTS `smart_campus_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `smart_campus_db`;

-- ============================================================
-- TABLE: users
-- Stores both students and staff/admin accounts
-- ============================================================
CREATE TABLE `users` (
  `id`            INT(11)       NOT NULL AUTO_INCREMENT,
  `name`          VARCHAR(100)  NOT NULL,
  `email`         VARCHAR(150)  NOT NULL UNIQUE,
  `password`      VARCHAR(255)  NOT NULL,
  `role`          ENUM('student','staff','admin') NOT NULL DEFAULT 'student',
  `student_id`    VARCHAR(30)   DEFAULT NULL COMMENT 'Enrollment/Roll number',
  `department`    VARCHAR(100)  DEFAULT NULL,
  `phone`         VARCHAR(20)   DEFAULT NULL,
  `profile_pic`   VARCHAR(255)  DEFAULT 'default.png',
  `is_active`     TINYINT(1)    NOT NULL DEFAULT 1,
  `email_verified` TINYINT(1)  NOT NULL DEFAULT 0,
  `reset_token`   VARCHAR(100)  DEFAULT NULL,
  `reset_expires` DATETIME      DEFAULT NULL,
  `last_login`    DATETIME      DEFAULT NULL,
  `created_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`),
  KEY `idx_role`  (`role`),
  KEY `idx_student_id` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- TABLE: complaint_categories
-- Predefined complaint types
-- ============================================================
CREATE TABLE `complaint_categories` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100) NOT NULL,
  `description` TEXT         DEFAULT NULL,
  `icon`        VARCHAR(50)  DEFAULT 'bi-exclamation-circle',
  `color`       VARCHAR(20)  DEFAULT '#6c757d',
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- TABLE: complaints
-- Core complaint records
-- ============================================================
CREATE TABLE `complaints` (
  `id`            INT(11)      NOT NULL AUTO_INCREMENT,
  `ticket_no`     VARCHAR(20)  NOT NULL UNIQUE COMMENT 'Auto-generated ticket e.g. CMP-20240001',
  `user_id`       INT(11)      NOT NULL,
  `category_id`   INT(11)      NOT NULL,
  `assigned_to`   INT(11)      DEFAULT NULL COMMENT 'Staff/Admin user id',
  `title`         VARCHAR(255) NOT NULL,
  `description`   TEXT         NOT NULL,
  `priority`      ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `status`        ENUM('open','in_progress','resolved','closed','rejected') NOT NULL DEFAULT 'open',
  `location`      VARCHAR(200) DEFAULT NULL COMMENT 'Campus location e.g. Block A, Room 101',
  `attachment`    VARCHAR(255) DEFAULT NULL,
  `admin_remarks` TEXT         DEFAULT NULL,
  `resolved_at`   DATETIME     DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id`     (`user_id`),
  KEY `idx_category_id` (`category_id`),
  KEY `idx_assigned_to` (`assigned_to`),
  KEY `idx_status`      (`status`),
  KEY `idx_priority`    (`priority`),
  KEY `idx_ticket_no`   (`ticket_no`),
  CONSTRAINT `fk_complaint_user`     FOREIGN KEY (`user_id`)     REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_complaint_category` FOREIGN KEY (`category_id`) REFERENCES `complaint_categories`(`id`),
  CONSTRAINT `fk_complaint_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- TABLE: complaint_comments
-- Thread-based discussion on each complaint
-- ============================================================
CREATE TABLE `complaint_comments` (
  `id`           INT(11)  NOT NULL AUTO_INCREMENT,
  `complaint_id` INT(11)  NOT NULL,
  `user_id`      INT(11)  NOT NULL,
  `comment`      TEXT     NOT NULL,
  `is_internal`  TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Internal notes visible only to staff',
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_complaint_id` (`complaint_id`),
  KEY `idx_user_id`      (`user_id`),
  CONSTRAINT `fk_comment_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comment_user`      FOREIGN KEY (`user_id`)      REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- TABLE: resources
-- Campus bookable resources: labs, classrooms, halls, equipment
-- ============================================================
CREATE TABLE `resources` (
  `id`           INT(11)       NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(150)  NOT NULL,
  `type`         ENUM('lab','classroom','seminar_hall','sports_facility','equipment','other') NOT NULL DEFAULT 'classroom',
  `capacity`     INT(11)       DEFAULT NULL,
  `location`     VARCHAR(200)  DEFAULT NULL,
  `description`  TEXT          DEFAULT NULL,
  `image`        VARCHAR(255)  DEFAULT NULL,
  `amenities`    TEXT          DEFAULT NULL COMMENT 'JSON array of amenities',
  `is_available` TINYINT(1)    NOT NULL DEFAULT 1,
  `requires_approval` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_type` (`type`),
  KEY `idx_is_available` (`is_available`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- TABLE: bookings
-- Resource booking requests
-- ============================================================
CREATE TABLE `bookings` (
  `id`           INT(11)       NOT NULL AUTO_INCREMENT,
  `booking_ref`  VARCHAR(20)   NOT NULL UNIQUE COMMENT 'e.g. BK-20240001',
  `user_id`      INT(11)       NOT NULL,
  `resource_id`  INT(11)       NOT NULL,
  `approved_by`  INT(11)       DEFAULT NULL,
  `title`        VARCHAR(255)  NOT NULL COMMENT 'Purpose of booking',
  `description`  TEXT          DEFAULT NULL,
  `booking_date` DATE          NOT NULL,
  `start_time`   TIME          NOT NULL,
  `end_time`     TIME          NOT NULL,
  `attendees`    INT(11)       DEFAULT NULL,
  `status`       ENUM('pending','approved','rejected','cancelled','completed') NOT NULL DEFAULT 'pending',
  `admin_note`   TEXT          DEFAULT NULL,
  `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id`     (`user_id`),
  KEY `idx_resource_id` (`resource_id`),
  KEY `idx_booking_date` (`booking_date`),
  KEY `idx_status`      (`status`),
  CONSTRAINT `fk_booking_user`     FOREIGN KEY (`user_id`)     REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_booking_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_booking_approved` FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_booking_time`    CHECK (`end_time` > `start_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- TABLE: notifications
-- In-app notification store
-- ============================================================
CREATE TABLE `notifications` (
  `id`          INT(11)       NOT NULL AUTO_INCREMENT,
  `user_id`     INT(11)       NOT NULL,
  `title`       VARCHAR(200)  NOT NULL,
  `message`     TEXT          NOT NULL,
  `type`        ENUM('complaint','booking','system','announcement') NOT NULL DEFAULT 'system',
  `reference_id` INT(11)      DEFAULT NULL COMMENT 'ID of related record',
  `is_read`     TINYINT(1)    NOT NULL DEFAULT 0,
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id`  (`user_id`),
  KEY `idx_is_read`  (`is_read`),
  KEY `idx_type`     (`type`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- TABLE: announcements
-- Admin broadcasts to all students
-- ============================================================
CREATE TABLE `announcements` (
  `id`         INT(11)       NOT NULL AUTO_INCREMENT,
  `author_id`  INT(11)       NOT NULL,
  `title`      VARCHAR(255)  NOT NULL,
  `content`    TEXT          NOT NULL,
  `type`       ENUM('info','warning','success','danger') NOT NULL DEFAULT 'info',
  `is_active`  TINYINT(1)    NOT NULL DEFAULT 1,
  `expires_at` DATETIME      DEFAULT NULL,
  `created_at` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_author_id` (`author_id`),
  CONSTRAINT `fk_announcement_author` FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- TABLE: activity_logs
-- Audit trail for important actions
-- ============================================================
CREATE TABLE `activity_logs` (
  `id`          INT(11)       NOT NULL AUTO_INCREMENT,
  `user_id`     INT(11)       DEFAULT NULL,
  `action`      VARCHAR(100)  NOT NULL,
  `description` TEXT          DEFAULT NULL,
  `ip_address`  VARCHAR(45)   DEFAULT NULL,
  `user_agent`  VARCHAR(500)  DEFAULT NULL,
  `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id`   (`user_id`),
  KEY `idx_action`    (`action`),
  KEY `idx_created`   (`created_at`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- TABLE: settings
-- App-wide configurable settings
-- ============================================================
CREATE TABLE `settings` (
  `id`          INT(11)       NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100)  NOT NULL UNIQUE,
  `setting_val` TEXT          DEFAULT NULL,
  `description` VARCHAR(255)  DEFAULT NULL,
  `updated_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SEED DATA
-- ============================================================

-- Default admin account (password: Admin@123)
INSERT INTO `users` (`name`, `email`, `password`, `role`, `department`, `is_active`, `email_verified`) VALUES
('System Administrator', 'admin@campus.edu', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administration', 1, 1),
('Dr. Rajesh Kumar',     'staff@campus.edu', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'staff', 'Computer Science', 1, 1),
('Arjun Sharma',         'student@campus.edu','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Computer Science', 1, 1);

-- NOTE: Default password for ALL demo accounts is: password
-- (The hash above is for 'password' using PASSWORD_DEFAULT)

-- Complaint categories
INSERT INTO `complaint_categories` (`name`, `description`, `icon`, `color`) VALUES
('Infrastructure',    'Building, roads, parking issues',          'bi-building',        '#e74c3c'),
('IT & Technology',   'Computer lab, WiFi, software issues',      'bi-pc-display',      '#3498db'),
('Academics',         'Timetable, faculty, course issues',        'bi-book',            '#9b59b6'),
('Hostel & Canteen',  'Food, accommodation, hygiene issues',      'bi-house',           '#e67e22'),
('Library',           'Books, access, facilities',                'bi-journals',        '#1abc9c'),
('Sports & Fitness',  'Sports facilities, equipment issues',      'bi-trophy',          '#f39c12'),
('Administration',    'Fees, certificates, documentation',        'bi-file-earmark',    '#2c3e50'),
('Safety & Security', 'Safety concerns, security incidents',      'bi-shield-exclamation','#c0392b'),
('Other',             'General complaints not listed above',      'bi-three-dots',      '#7f8c8d');

-- Campus resources
INSERT INTO `resources` (`name`, `type`, `capacity`, `location`, `description`, `amenities`, `is_available`, `requires_approval`) VALUES
('Computer Lab A',         'lab',            40, 'Block A, Ground Floor', 'High-performance PC lab with 40 workstations',         '["AC","Projector","Whiteboard","50 Mbps WiFi"]', 1, 1),
('Computer Lab B',         'lab',            35, 'Block A, 1st Floor',    'General purpose computing lab',                        '["AC","Projector","Whiteboard"]',                  1, 1),
('Seminar Hall 1',         'seminar_hall',   150,'Block B, Ground Floor', 'Large seminar hall with AV setup',                     '["AC","Projector","Mic","Stage","200 seats"]',      1, 1),
('Conference Room',        'seminar_hall',   30, 'Admin Block, 2nd Floor','Small conference room for meetings',                   '["AC","TV Screen","Video Conferencing"]',           1, 1),
('Lecture Hall LH-101',    'classroom',      60, 'Main Block, 1st Floor', 'Standard lecture hall',                                '["Projector","Whiteboard","Seating 60"]',           1, 0),
('Lecture Hall LH-102',    'classroom',      60, 'Main Block, 1st Floor', 'Standard lecture hall',                                '["Projector","Whiteboard","Seating 60"]',           1, 0),
('Physics Lab',            'lab',            30, 'Science Block, GF',     'Physics experiments and demonstrations',               '["Equipment","Benches","Safety Gear"]',             1, 1),
('Chemistry Lab',          'lab',            25, 'Science Block, 1st',    'Chemistry practical sessions',                         '["Fume Hood","Equipment","Safety Gear"]',           1, 1),
('Auditorium',             'seminar_hall',   500,'Central Campus',        'Main campus auditorium for events',                    '["AC","Stage","Sound System","Projector"]',         1, 1),
('Sports Ground Booking',  'sports_facility',100,'Sports Complex',        'Main sports ground for events/practice',               '["Open Ground","Changing Rooms","Equipment"]',      1, 1);

-- Default app settings
INSERT INTO `settings` (`setting_key`, `setting_val`, `description`) VALUES
('app_name',            'Smart Campus',                     'Application name'),
('app_tagline',         'Complaint & Resource Management',  'Application tagline'),
('college_name',        'ABC Institute of Technology',      'College/University name'),
('college_email',       'info@campus.edu',                  'Primary contact email'),
('college_phone',       '+91 98765 43210',                  'Primary contact phone'),
('smtp_host',           'smtp.gmail.com',                   'SMTP server host'),
('smtp_port',           '587',                              'SMTP server port'),
('smtp_user',           '',                                 'SMTP username'),
('smtp_pass',           '',                                 'SMTP password (encrypted)'),
('smtp_from_name',      'Smart Campus',                     'Sender name for emails'),
('max_file_size_mb',    '5',                                'Max upload size in MB'),
('allowed_extensions',  'jpg,jpeg,png,pdf,doc,docx',        'Allowed upload types'),
('booking_advance_days','30',                               'Max days in advance for booking'),
('session_timeout',     '3600',                             'Session timeout in seconds'),
('maintenance_mode',    '0',                                'Maintenance mode toggle');
