-- =============================================================================
-- infosec_lab  –  Secured & Normalised Schema
-- =============================================================================
-- DATABASE FIXES APPLIED
-- ─────────────────────────────────────────────────────────────────────────────
-- DB FIX #1  NORMALISATION (3NF)
--            The original `students` table contained `course` (varchar) and
--            `course_description` (varchar), meaning the same course name and
--            description were duplicated in every student row that shared that
--            course.  This violates 1NF / 2NF and wastes storage.
--            Fix: Extracted to a dedicated `courses` table; `students` now
--            stores only a foreign key `course_id`.
--
-- DB FIX #2  FOREIGN KEY CONSTRAINT
--            The original schema had no referential integrity.  A student
--            record could reference a course that does not exist, or a course
--            could be deleted while students still referenced it.
--            Fix: `students.course_id` → `courses.id` with ON DELETE RESTRICT.
--
-- DB FIX #3  PASSWORD COLUMN LENGTH
--            The original `password` column was varchar(100), which is too
--            short for a bcrypt hash (60 chars) and gives no room if the
--            default algorithm changes. Renamed to `password_hash` varchar(255).
--
-- DB FIX #4  UNIQUE CONSTRAINTS
--            `student_id` and `email` should be unique per student; `username`
--            should be unique per user.  None of these were enforced originally.
--
-- DB FIX #5  NOT NULL CONSTRAINTS ON REQUIRED COLUMNS
--            All columns that must always have a value are marked NOT NULL.
--
-- NOTE: After importing this schema, run setup.php ONCE to create the admin
--       user with a properly bcrypt-hashed password.
-- =============================================================================

SET SQL_MODE   = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone  = "+00:00";
SET NAMES utf8mb4;

-- ─────────────────────────────────────────────────────────────────────────────
-- Database
-- ─────────────────────────────────────────────────────────────────────────────
CREATE DATABASE IF NOT EXISTS `infosec_lab`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `infosec_lab`;

-- ─────────────────────────────────────────────────────────────────────────────
-- Table: courses  (NEW – extracted from students to eliminate redundancy)
-- ─────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `courses` (
  `id`          INT(11)      NOT NULL AUTO_INCREMENT,
  `course_code` VARCHAR(20)  NOT NULL,
  `course_name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_course_code` (`course_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Seed data – sample courses
INSERT INTO `courses` (`course_code`, `course_name`, `description`) VALUES
('BSIT',  'BS Information Technology',  'Bachelor of Science in Information Technology'),
('BSCS',  'BS Computer Science',        'Bachelor of Science in Computer Science'),
('BSECE', 'BS Electronics Engineering', 'Bachelor of Science in Electronics Engineering');

-- ─────────────────────────────────────────────────────────────────────────────
-- Table: students  (normalised – course data removed, course_id FK added)
-- ─────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `students` (
  `id`         INT(11)      NOT NULL AUTO_INCREMENT,
  `student_id` VARCHAR(50)  NOT NULL,
  `fullname`   VARCHAR(100) NOT NULL,
  `email`      VARCHAR(100) NOT NULL,
  `course_id`  INT(11)      NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_id` (`student_id`),
  UNIQUE KEY `uq_email`      (`email`),
  CONSTRAINT `fk_student_course`
    FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Table: users  (password column renamed & widened; username made UNIQUE)
-- ─────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT(11)      NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,   -- stores bcrypt hash, NOT plaintext
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Admin user is inserted by setup.php (which uses password_hash() in PHP).
-- Do NOT insert a plaintext password here.
-- ─────────────────────────────────────────────────────────────────────────────
