-- ============================================================================
-- Acropolis Student Registration Portal - MySQL Database Schema
-- Institution: Acropolis Institute of Technology and Research, Indore (M.P.)
-- Engine: MySQL 8.0+ / MariaDB 10.4+ (XAMPP Compatible)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `acropolis_registration`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `acropolis_registration`;

-- ----------------------------------------------------------------------------
-- Table: students
-- Stores personal, academic, authentication, and registration status records
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `dob` DATE NOT NULL,
  `gender` ENUM('Male', 'Female', 'Other', 'Prefer not to say') NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `mobile` VARCHAR(15) NOT NULL,
  `address` TEXT NOT NULL,
  `enrollment_no` VARCHAR(40) NOT NULL,
  `course` VARCHAR(60) NOT NULL,
  `branch` VARCHAR(100) NOT NULL,
  `academic_year` VARCHAR(30) NOT NULL,
  `previous_qualification` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `registration_status` ENUM('Pending', 'Under Review', 'Verified', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `admin_remarks` VARCHAR(255) DEFAULT NULL,
  `remember_token_hash` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_email` (`email`),
  UNIQUE KEY `uq_students_enrollment_no` (`enrollment_no`),
  UNIQUE KEY `uq_students_username` (`username`),
  KEY `idx_students_course_branch` (`course`, `branch`),
  KEY `idx_students_status` (`registration_status`),
  KEY `idx_students_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: admins
-- Stores portal administrator accounts
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` VARCHAR(60) NOT NULL DEFAULT 'Portal Administrator',
  `last_login_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Table: password_resets
-- Stores hashed one-time password reset tokens for student self-service reset
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_password_resets_student` (`student_id`),
  KEY `idx_password_resets_expires` (`expires_at`),
  CONSTRAINT `fk_password_resets_student`
    FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Default Administrator Account
-- Username: admin
-- Email:    admin@acropolis.in
-- Password: Acropolis@2026
-- (Hashed with Blowfish bcrypt compatible with PHP password_verify())
-- IMPORTANT: Change this password immediately after initial sign-in.
-- ----------------------------------------------------------------------------
INSERT INTO `admins` (`full_name`, `username`, `email`, `password_hash`, `role`)
VALUES (
  'AITR Admissions Administrator',
  'admin',
  'admin@acropolis.in',
  '$2y$12$pTQJdHZEq0k/M2ij/.4yseG/mngM4.OIxzYd1B7EX5A2kYgHwqNAS',
  'Chief Portal Administrator'
)
ON DUPLICATE KEY UPDATE
  `email` = VALUES(`email`);
