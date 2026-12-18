-- ============================================================
-- Smart Class Attendance System with QR Code
-- Database: smart_attendance
-- ============================================================

CREATE DATABASE IF NOT EXISTS `smart_attendance`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `smart_attendance`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `attendance_records`;
DROP TABLE IF EXISTS `attendance_sessions`;
DROP TABLE IF EXISTS `enrollments`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `teachers`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users (Admin, Teacher, Student)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'teacher', 'student') NOT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB;

-- 2. Departments
CREATE TABLE `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `name` VARCHAR(120) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB;

-- 3. Teachers
CREATE TABLE `teachers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `department_id` INT UNSIGNED NOT NULL,
  `employee_no` VARCHAR(30) NOT NULL UNIQUE,
  `phone` VARCHAR(30) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_teachers_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_teachers_dept` FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 4. Students
CREATE TABLE `students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `department_id` INT UNSIGNED NOT NULL,
  `student_no` VARCHAR(30) NOT NULL UNIQUE,
  `year_level` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `phone` VARCHAR(30) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_students_dept` FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 5. Courses
CREATE TABLE `courses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` INT UNSIGNED NOT NULL,
  `teacher_id` INT UNSIGNED NOT NULL,
  `course_code` VARCHAR(20) NOT NULL UNIQUE,
  `title` VARCHAR(150) NOT NULL,
  `credit_hours` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_courses_dept` FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_courses_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 6. Enrollments (Student <-> Course)
CREATE TABLE `enrollments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `enrolled_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_enrollment` (`student_id`, `course_id`),
  CONSTRAINT `fk_enroll_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enroll_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Attendance Sessions (with rotating QR token + grace period)
CREATE TABLE `attendance_sessions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `teacher_id` INT UNSIGNED NOT NULL,
  `session_title` VARCHAR(150) DEFAULT NULL,
  `current_token` VARCHAR(64) NOT NULL,
  `prev_token` VARCHAR(64) DEFAULT NULL,
  `token_expires_at` DATETIME NOT NULL,
  `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` DATETIME NOT NULL,
  `status` ENUM('active', 'closed') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_session_token` (`current_token`),
  INDEX `idx_session_prev_token` (`prev_token`),
  INDEX `idx_session_status` (`status`),
  CONSTRAINT `fk_sessions_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sessions_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Attendance Records
CREATE TABLE `attendance_records` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NOT NULL,
  `status` ENUM('Present', 'Absent', 'Late') NOT NULL DEFAULT 'Present',
  `marked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `latitude` DECIMAL(10, 7) DEFAULT NULL,
  `longitude` DECIMAL(10, 7) DEFAULT NULL,
  `marked_by` ENUM('qr', 'manual', 'auto') NOT NULL DEFAULT 'qr',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_session_student` (`session_id`, `student_id`),
  INDEX `idx_records_student` (`student_id`),
  CONSTRAINT `fk_records_session` FOREIGN KEY (`session_id`) REFERENCES `attendance_sessions`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_records_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DATA
-- Passwords:
--   Admin:    admin123
--   Teachers: teacher123
--   Students: student123
-- ============================================================

INSERT INTO `departments` (`id`, `code`, `name`) VALUES
(1, 'CS', 'Computer Science'),
(2, 'SE', 'Software Engineering');

-- Users: 1 Admin, 2 Teachers, 10 Students
INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`) VALUES
(1,  'System Admin',       'admin@smartattendance.local',    '$2y$12$ZVP6O.ncSBKmoIa0tfGTc.Bhv0I/9NsXzSUgG6Axv6.g3wBoit5wa', 'admin'),
(2,  'Dr. Abebe Kebede',   'abebe@smartattendance.local',    '$2y$12$LkYgMlHhuqc2ASJWVMtXuungviWsgzCSiWAfJXNMpjucSJqcvlinK', 'teacher'),
(3,  'Sara Tadesse',       'sara@smartattendance.local',     '$2y$12$LkYgMlHhuqc2ASJWVMtXuungviWsgzCSiWAfJXNMpjucSJqcvlinK', 'teacher'),
(4,  'Hana Tesfaye',       'hana@student.local',             '$2y$12$hKG8MjPkEAyHL0IKuxTo6ehUxGEaO3hRzQgJKO4aFB/SO0gaJkew2', 'student'),
(5,  'Abel Mekonnen',      'abel@student.local',             '$2y$12$hKG8MjPkEAyHL0IKuxTo6ehUxGEaO3hRzQgJKO4aFB/SO0gaJkew2', 'student'),
(6,  'Selam Bekele',       'selam@student.local',            '$2y$12$hKG8MjPkEAyHL0IKuxTo6ehUxGEaO3hRzQgJKO4aFB/SO0gaJkew2', 'student'),
(7,  'Yonas Girma',        'yonas@student.local',            '$2y$12$hKG8MjPkEAyHL0IKuxTo6ehUxGEaO3hRzQgJKO4aFB/SO0gaJkew2', 'student'),
(8,  'Kidus Abebe',        'kidus@student.local',            '$2y$12$hKG8MjPkEAyHL0IKuxTo6ehUxGEaO3hRzQgJKO4aFB/SO0gaJkew2', 'student'),
(9,  'Mekdes Alemu',       'mekdes@student.local',           '$2y$12$hKG8MjPkEAyHL0IKuxTo6ehUxGEaO3hRzQgJKO4aFB/SO0gaJkew2', 'student'),
(10, 'Dawit Haile',        'dawit@student.local',            '$2y$12$hKG8MjPkEAyHL0IKuxTo6ehUxGEaO3hRzQgJKO4aFB/SO0gaJkew2', 'student'),
(11, 'Rahel Solomon',      'rahel@student.local',            '$2y$12$hKG8MjPkEAyHL0IKuxTo6ehUxGEaO3hRzQgJKO4aFB/SO0gaJkew2', 'student'),
(12, 'Biniyam Getachew',   'biniyam@student.local',          '$2y$12$hKG8MjPkEAyHL0IKuxTo6ehUxGEaO3hRzQgJKO4aFB/SO0gaJkew2', 'student'),
(13, 'Tigist Worku',       'tigist@student.local',           '$2y$12$hKG8MjPkEAyHL0IKuxTo6ehUxGEaO3hRzQgJKO4aFB/SO0gaJkew2', 'student');

INSERT INTO `teachers` (`id`, `user_id`, `department_id`, `employee_no`, `phone`) VALUES
(1, 2, 1, 'TCH-101', '0911100200'),
(2, 3, 2, 'TCH-102', '0922300400');

INSERT INTO `students` (`id`, `user_id`, `department_id`, `student_no`, `year_level`, `phone`) VALUES
(1,  4,  1, 'CS/2023/001', 4, '0911234567'),
(2,  5,  1, 'CS/2023/002', 4, '0911402311'),
(3,  6,  1, 'CS/2023/003', 4, '0922508410'),
(4,  7,  1, 'CS/2023/004', 4, '0922111908'),
(5,  8,  1, 'CS/2023/005', 4, '0944872330'),
(6,  9,  2, 'SE/2023/006', 4, '0913112233'),
(7,  10, 2, 'SE/2023/007', 4, '0914223344'),
(8,  11, 2, 'SE/2023/008', 4, '0915334455'),
(9,  12, 1, 'CS/2023/009', 4, '0916445566'),
(10, 13, 2, 'SE/2023/010', 4, '0917556677');

INSERT INTO `courses` (`id`, `department_id`, `teacher_id`, `course_code`, `title`, `credit_hours`) VALUES
(1, 1, 1, 'CS401', 'Web Engineering & Security', 3),
(2, 1, 1, 'CS402', 'Database Systems', 3),
(3, 2, 2, 'SE405', 'Software Project Management', 3);

-- Enrollments: all 10 students in CS401, first 5 in CS402, last 5 in SE405
INSERT INTO `enrollments` (`student_id`, `course_id`) VALUES
(1,1),(2,1),(3,1),(4,1),(5,1),(6,1),(7,1),(8,1),(9,1),(10,1),
(1,2),(2,2),(3,2),(4,2),(5,2),
(6,3),(7,3),(8,3),(9,3),(10,3);
