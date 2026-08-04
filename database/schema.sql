-- =====================================================================
-- SMART HOSTEL MANAGEMENT SYSTEM - DATABASE SCHEMA
-- Engine: MySQL 8+ / MariaDB 10.4+ (XAMPP compatible)
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

CREATE DATABASE IF NOT EXISTS `hostel_management`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hostel_management`;

-- =====================================================================
-- 1. ROLES
-- =====================================================================
CREATE TABLE `roles` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,     -- super_admin, hostel_manager, security_guard, student
  `description` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 2. USERS  (all roles authenticate through this single table)
-- =====================================================================
CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_id` INT UNSIGNED NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `phone` VARCHAR(20) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `photo` VARCHAR(255) DEFAULT 'assets/images/default-avatar.svg',
  `status` ENUM('pending','active','suspended','rejected') NOT NULL DEFAULT 'pending',
  `remember_token` VARCHAR(100) DEFAULT NULL,
  `email_verified_at` DATETIME DEFAULT NULL,
  `last_login_at` DATETIME DEFAULT NULL,
  `last_login_ip` VARCHAR(45) DEFAULT NULL,
  `failed_login_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT,
  INDEX idx_users_role (`role_id`),
  INDEX idx_users_status (`status`)
) ENGINE=InnoDB;

-- =====================================================================
-- 3. OTP VERIFICATION (registration / password reset / login MFA)
-- =====================================================================
CREATE TABLE `otp_verifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `otp_code` VARCHAR(10) NOT NULL,
  `purpose` ENUM('registration','password_reset','login_mfa') NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX idx_otp_user_purpose (`user_id`,`purpose`)
) ENGINE=InnoDB;

-- =====================================================================
-- 4. PASSWORD RESETS
-- =====================================================================
CREATE TABLE `password_resets` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `token` VARCHAR(100) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 5. HOSTELS / BUILDINGS
-- =====================================================================
CREATE TABLE `hostels` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL,
  `building` VARCHAR(60) DEFAULT NULL,
  `block` VARCHAR(20) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `manager_id` INT UNSIGNED DEFAULT NULL,
  `total_floors` TINYINT UNSIGNED DEFAULT 1,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`manager_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 6. ROOMS
-- =====================================================================
CREATE TABLE `rooms` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `hostel_id` INT UNSIGNED NOT NULL,
  `room_number` VARCHAR(20) NOT NULL,
  `floor` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `room_type` ENUM('single','double','triple','dormitory') NOT NULL DEFAULT 'double',
  `capacity` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `current_occupancy` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `rent_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `facilities` VARCHAR(255) DEFAULT NULL, -- comma separated: AC, WiFi, Attached Bath...
  `image` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('vacant','partially_occupied','full','maintenance') NOT NULL DEFAULT 'vacant',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_hostel_room (`hostel_id`,`room_number`),
  FOREIGN KEY (`hostel_id`) REFERENCES `hostels`(`id`) ON DELETE CASCADE,
  INDEX idx_rooms_status (`status`)
) ENGINE=InnoDB;

-- =====================================================================
-- 7. STUDENTS (extends users where role = student)
-- =====================================================================
CREATE TABLE `students` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `student_code` VARCHAR(30) NOT NULL UNIQUE, -- e.g. STU-2026-0001
  `department` VARCHAR(100) DEFAULT NULL,
  `semester` VARCHAR(20) DEFAULT NULL,
  `guardian_name` VARCHAR(120) DEFAULT NULL,
  `guardian_phone` VARCHAR(20) DEFAULT NULL,
  `emergency_contact` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `blood_group` VARCHAR(5) DEFAULT NULL,
  `admission_date` DATE DEFAULT NULL,
  `room_id` INT UNSIGNED DEFAULT NULL,
  `qr_code` VARCHAR(150) DEFAULT NULL UNIQUE,
  `status` ENUM('pending','approved','active','suspended','checked_out') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE SET NULL,
  INDEX idx_students_status (`status`)
) ENGINE=InnoDB;

-- =====================================================================
-- 8. STUDENT DOCUMENTS
-- =====================================================================
CREATE TABLE `student_documents` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `document_type` VARCHAR(60) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 9. ROOM ALLOCATION HISTORY / TRANSFERS / WAITING LIST
-- =====================================================================
CREATE TABLE `room_allocations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `room_id` INT UNSIGNED NOT NULL,
  `allocated_by` INT UNSIGNED DEFAULT NULL,
  `allocation_date` DATE NOT NULL,
  `vacated_date` DATE DEFAULT NULL,
  `type` ENUM('new','transfer') NOT NULL DEFAULT 'new',
  `status` ENUM('pending_approval','active','ended') NOT NULL DEFAULT 'pending_approval',
  `agreement_file` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`allocated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `room_waiting_list` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `preferred_room_type` ENUM('single','double','triple','dormitory') DEFAULT NULL,
  `requested_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('waiting','allocated','cancelled') NOT NULL DEFAULT 'waiting',
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 10. VISITORS
-- =====================================================================
CREATE TABLE `visitors` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `visitor_name` VARCHAR(120) NOT NULL,
  `visitor_phone` VARCHAR(20) DEFAULT NULL,
  `photo` VARCHAR(255) DEFAULT NULL,
  `purpose` VARCHAR(255) DEFAULT NULL,
  `check_in` DATETIME DEFAULT NULL,
  `check_out` DATETIME DEFAULT NULL,
  `verified_by` INT UNSIGNED DEFAULT NULL, -- security guard user id
  `is_blacklisted` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX idx_visitors_checkin (`check_in`)
) ENGINE=InnoDB;

-- =====================================================================
-- 11. QR SCAN LOGS (security guard scans)
-- =====================================================================
CREATE TABLE `qr_scan_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `scanned_by` INT UNSIGNED NOT NULL,
  `scan_result` ENUM('valid','invalid') NOT NULL,
  `scanned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`scanned_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 12. RENT / INVOICES
-- =====================================================================
CREATE TABLE `invoices` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `room_id` INT UNSIGNED NOT NULL,
  `invoice_number` VARCHAR(40) NOT NULL UNIQUE,
  `billing_month` DATE NOT NULL, -- first day of month billed
  `rent_amount` DECIMAL(10,2) NOT NULL,
  `late_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `due_date` DATE NOT NULL,
  `status` ENUM('unpaid','partial','paid','overdue') NOT NULL DEFAULT 'unpaid',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE,
  INDEX idx_invoices_status (`status`)
) ENGINE=InnoDB;

-- =====================================================================
-- 13. PAYMENTS
-- =====================================================================
CREATE TABLE `payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `invoice_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('cash','bkash','nagad','rocket','bank_transfer') NOT NULL DEFAULT 'cash',
  `transaction_id` VARCHAR(100) DEFAULT NULL,
  `receipt_path` VARCHAR(255) DEFAULT NULL,
  `verified_by` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `paid_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`verified_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 14. COMPLAINTS
-- =====================================================================
CREATE TABLE `complaints` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `category` VARCHAR(60) NOT NULL,
  `description` TEXT NOT NULL,
  `priority` ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  `image` VARCHAR(255) DEFAULT NULL,
  `assigned_to` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('pending','processing','resolved','closed') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX idx_complaints_status (`status`)
) ENGINE=InnoDB;

CREATE TABLE `complaint_comments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `complaint_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`complaint_id`) REFERENCES `complaints`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 15. NOTICES
-- =====================================================================
CREATE TABLE `notices` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `content` TEXT NOT NULL,
  `attachment` VARCHAR(255) DEFAULT NULL,
  `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
  `publish_at` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX idx_notices_publish (`publish_at`)
) ENGINE=InnoDB;

-- =====================================================================
-- 16. LEAVE APPLICATIONS
-- =====================================================================
CREATE TABLE `leave_applications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `from_date` DATE NOT NULL,
  `to_date` DATE NOT NULL,
  `reason` TEXT NOT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `approved_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 17. MAINTENANCE REQUESTS
-- =====================================================================
CREATE TABLE `maintenance_requests` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `room_id` INT UNSIGNED NOT NULL,
  `reported_by` INT UNSIGNED NOT NULL,
  `category` ENUM('electrical','water','furniture','internet','cleaning','other') NOT NULL,
  `description` TEXT NOT NULL,
  `assigned_worker` VARCHAR(120) DEFAULT NULL,
  `status` ENUM('reported','assigned','in_progress','completed') NOT NULL DEFAULT 'reported',
  `completion_report` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`reported_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 18. ACTIVITY LOGS / AUDIT TRAIL
-- =====================================================================
CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(150) NOT NULL,
  `module` VARCHAR(60) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX idx_logs_created (`created_at`)
) ENGINE=InnoDB;

-- =====================================================================
-- 19. SYSTEM SETTINGS (key-value)
-- =====================================================================
CREATE TABLE `system_settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- ESSENTIAL DATA (not demo — the app requires these to function)
-- =====================================================================

INSERT INTO `roles` (`id`,`name`,`description`) VALUES
(1,'super_admin','Full system access'),
(2,'hostel_manager','Manages hostel operations'),
(3,'security_guard','Verifies visitors and student QR codes'),
(4,'student','Hostel resident');

INSERT INTO `system_settings` (`setting_key`,`setting_value`) VALUES
('site_name','Smart Hostel Management System'),
('site_theme','light'),
('late_fee_percentage','5'),
('smtp_host',''),
('smtp_port','587'),
('smtp_username',''),
('smtp_from_email','noreply@hostel.test');

-- No demo users, hostels, rooms, students, invoices, or notices are seeded.
-- Next steps:
--   1. Visit database/create_admin.php ONCE in your browser to create your
--      first Super Admin account, then delete that file.
--   2. Log in and add your real hostels/rooms under Hostels & Rooms.
--   3. Students and Hostel Managers can self-register from the login page;
--      approve them (and adjust roles if needed) from the admin panel.
--   4. Security Guard accounts are created by a Super Admin under
--      Admin > Staff Accounts (no public registration for that role).
