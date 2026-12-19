-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 12, 2026 at 10:01 AM
-- Server version: 9.7.4
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `teacher_classs_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_teacher_notices`
--

DROP TABLE IF EXISTS `admin_teacher_notices`;
CREATE TABLE IF NOT EXISTS `admin_teacher_notices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `target_teacher_id` int DEFAULT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `due_date` date DEFAULT NULL,
  `status` enum('Active','Inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_teacher_notices`
--

INSERT INTO `admin_teacher_notices` (`id`, `target_teacher_id`, `title`, `message`, `due_date`, `status`, `created_at`) VALUES
(1, NULL, 'Important Announcement for All Teachers', 'Welcome to the Class Management System. All teachers are requested to regularly check the Notice Management section for important announcements, academic updates, instructions and upcoming deadlines. Please ensure that all assigned academic responsibilities are completed within the given deadlines.', NULL, 'Active', '2026-11-27 14:45:29');

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

DROP TABLE IF EXISTS `assignments`;
CREATE TABLE IF NOT EXISTS `assignments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `class_id` int NOT NULL,
  `teacher_id` int NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `due_date` date DEFAULT NULL,
  `status` enum('Active','Inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Active',
  `file_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_assignment_class` (`class_id`),
  KEY `idx_assignment_teacher` (`teacher_id`),
  KEY `idx_assignment_due_date` (`due_date`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

DROP TABLE IF EXISTS `attendance`;
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `subject_id` int DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `semester` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `stream` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Present','Absent','Late') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `marked_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_student_date_subject` (`student_id`,`attendance_date`,`subject_id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `subject_id`, `attendance_date`, `semester`, `stream`, `section`, `status`, `marked_by`, `created_at`, `updated_at`) VALUES
(1, 4, NULL, '2026-11-09', '1st Semester', 'BCA', 'K1', 'Present', 3, '2026-11-09 04:55:41', '2026-11-09 05:34:59'),
(2, 4, NULL, '2026-11-02', '1st Semester', 'BCA', 'K1', 'Present', 3, '2026-11-09 05:35:13', '2026-11-09 05:37:50'),
(3, 4, 131, '2026-11-09', '1st Semester', 'BCA', 'K1', 'Present', 3, '2026-11-09 05:53:16', '2026-11-09 05:53:16'),
(4, 6, 4, '2026-12-01', '2nd Semester', 'BBA', 'K2', 'Present', 4, '2026-12-01 17:18:40', '2026-12-01 17:18:54'),
(5, 4, 131, '2026-12-01', '1st Semester', 'BCA', 'K1', 'Present', 4, '2026-12-01 17:29:43', '2026-12-01 17:29:43'),
(6, 7, 131, '2026-12-01', '1st Semester', 'BCA', 'K1', 'Absent', 4, '2026-12-01 17:29:43', '2026-12-01 17:29:43');

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

DROP TABLE IF EXISTS `classes`;
CREATE TABLE IF NOT EXISTS `classes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `teacher_id` int NOT NULL,
  `class_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `stream` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `academic_year` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `schedule_day` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_time` time NOT NULL,
  `room_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_class_code` (`class_code`),
  KEY `idx_teacher_id` (`teacher_id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `teacher_id`, `class_name`, `subject_name`, `class_code`, `semester`, `stream`, `section`, `academic_year`, `schedule_day`, `start_time`, `room_number`, `created_at`) VALUES
(1, 1, 'BCA 3rd Year', 'Java Programming', 'BCAC502', '5th Semester', 'BCA', 'K3', '2026-2027', 'Monday', '10:00:00', '407', '2026-10-11 15:15:04'),
(2, 1, 'BCA 2nd Year', 'Java Programming', 'BCAC202', '2nd Semester', 'BCA', 'K1', '2026-2027', 'Monday', '11:30:00', '407', '2026-10-11 15:32:46'),
(3, 4, 'B.Tech 1st Semester', 'Basic Electrical Engineering', '', '1st Semester', 'B.Tech', 'K1', '', '', '00:00:00', NULL, '2026-11-28 17:23:14'),
(4, 4, 'B.Tech 2nd Semester', 'Chemistry-I', 'BS-CH201', '2nd Semester', 'B.Tech', 'K1', '', '', '00:00:00', NULL, '2026-11-28 17:30:59');

-- --------------------------------------------------------

--
-- Table structure for table `class_enrollments`
--

DROP TABLE IF EXISTS `class_enrollments`;
CREATE TABLE IF NOT EXISTS `class_enrollments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `class_id` int NOT NULL,
  `student_id` int NOT NULL,
  `enrolled_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_enrollment` (`class_id`,`student_id`),
  KEY `idx_student_id` (`student_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `grades`
--

DROP TABLE IF EXISTS `grades`;
CREATE TABLE IF NOT EXISTS `grades` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `semester` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `stream` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exam_type` enum('Internal','External') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_marks` decimal(6,2) NOT NULL,
  `obtained_marks` decimal(6,2) NOT NULL,
  `grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_student_subject_exam` (`student_id`,`semester`,`stream`,`section`,`subject_name`,`exam_type`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `grades`
--

INSERT INTO `grades` (`id`, `student_id`, `semester`, `stream`, `section`, `subject_name`, `exam_type`, `total_marks`, `obtained_marks`, `grade`, `created_at`, `updated_at`) VALUES
(1, 4, '1st Semester', 'BCA', 'K1', 'Digital Electronics', 'Internal', 50.00, 49.00, 'A+', '2026-11-01 15:36:16', '2026-11-01 15:36:16'),
(2, 5, '6th Semester', 'BBA', 'K3', 'Data Analytics Skills for Managers', 'Internal', 50.00, 10.00, 'F', '2026-11-01 15:55:43', '2026-11-01 15:55:43'),
(3, 4, '1st Semester', 'BCA', 'K1', 'Digital Electronics', 'External', 100.00, 90.00, 'A+', '2026-11-05 08:54:01', '2026-11-05 08:54:01');

-- --------------------------------------------------------

--
-- Table structure for table `notices`
--

DROP TABLE IF EXISTS `notices`;
CREATE TABLE IF NOT EXISTS `notices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `teacher_id` int NOT NULL,
  `title` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `audience` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'All Students',
  `due_date` date NOT NULL,
  `status` enum('Pending','Completed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `teacher_id` (`teacher_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
CREATE TABLE IF NOT EXISTS `students` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `roll_no` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `semester` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `stream` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roll_no` (`roll_no`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_name`, `roll_no`, `email`, `semester`, `stream`, `section`, `created_at`) VALUES
(4, 'Shreyan Basu', '1', 'shreyanbasu74@gmail.com', '1st Semester', 'BCA', 'K1', '2026-11-01 14:41:10'),
(5, 'heppa', '56', 'heppa@gmail.com', '6th Semester', 'BBA', 'K3', '2026-11-01 15:54:00'),
(6, 'Sneha Swarnakar', '111', 'sneha@gmail.com', '2nd Semester', 'BBA', 'K2', '2026-11-05 08:53:10'),
(7, 'Shrestha Basu', '2', 'shrestha@gmail.com', '1st Semester', 'BCA', 'K1', '2026-12-01 17:29:15');

-- --------------------------------------------------------

--
-- Table structure for table `study_materials`
--

DROP TABLE IF EXISTS `study_materials`;
CREATE TABLE IF NOT EXISTS `study_materials` (
  `id` int NOT NULL AUTO_INCREMENT,
  `class_id` int NOT NULL,
  `teacher_id` int NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `file_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_material_teacher` (`teacher_id`),
  KEY `idx_material_class` (`class_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

DROP TABLE IF EXISTS `subjects`;
CREATE TABLE IF NOT EXISTS `subjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `subject_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stream` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `admin_subject_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_teacher_admin_subject` (`admin_subject_id`)
) ENGINE=MyISAM AUTO_INCREMENT=165 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `subject_name`, `subject_code`, `stream`, `semester`, `status`, `created_at`, `admin_subject_id`) VALUES
(1, 'Principles of Management', NULL, 'BBA', '1st Semester', 'active', '2026-11-01 15:16:12', NULL),
(2, 'Business Economics - Micro', NULL, 'BBA', '1st Semester', 'active', '2026-11-01 15:16:12', NULL),
(3, 'Environment & Sustainable Development', NULL, 'BBA', '2nd Semester', 'active', '2026-11-01 15:16:12', NULL),
(4, 'Business Economics - Macro', NULL, 'BBA', '2nd Semester', 'active', '2026-11-01 15:16:12', NULL),
(5, 'Operations Management', NULL, 'BBA', '3rd Semester', 'active', '2026-11-01 15:16:12', NULL),
(6, 'Financial Management and Risk Analysis', NULL, 'BBA', '3rd Semester', 'active', '2026-11-01 15:16:12', NULL),
(7, 'Marketing Management', NULL, 'BBA', '4th Semester', 'active', '2026-11-01 15:16:12', NULL),
(8, 'Human Resource Management', NULL, 'BBA', '4th Semester', 'active', '2026-11-01 15:16:12', NULL),
(9, 'Organizational Behaviour', NULL, 'BBA', '4th Semester', 'active', '2026-11-01 15:16:12', NULL),
(10, 'Entrepreneurship', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(11, 'Sales & Distribution Management & Logistics', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(12, 'Financial Markets, Institutions and Financial Services', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(13, 'Industrial Relations', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(14, 'Consumer Behaviour', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(15, 'Elements of Taxation', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(16, 'Management of Organisational Change', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(17, 'Project Management', NULL, 'BBA', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(18, 'Business Research Methods', NULL, 'BBA', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(19, 'Data Analytics Skills for Managers', NULL, 'BBA', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(20, 'Mathematics - IA', 'BS-M101', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:12', NULL),
(21, 'Physics-I', 'BS-PH101', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:12', NULL),
(22, 'Basic Electrical Engineering', 'ES-EE101', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:12', NULL),
(23, 'Physics-I Laboratory', 'BS-PH191', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:12', NULL),
(24, 'Basic Electrical Engineering Lab', 'ES-EE191', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:12', NULL),
(25, 'Workshop', 'ES-ME192', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:12', NULL),
(26, 'Chemistry-I', 'BS-CH201', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:12', NULL),
(27, 'Mathematics - IIA', 'BS-M201', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:12', NULL),
(28, 'Programming for Problem Solving', 'ES-CS201', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:12', NULL),
(29, 'English', 'HM-HU201', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:12', NULL),
(30, 'Chemistry-I Laboratory', 'BS-CH291', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:12', NULL),
(31, 'Programming for Problem Solving Lab', 'ES-CS291', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:12', NULL),
(32, 'Analog and Digital Electronics', 'ESC301', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:12', NULL),
(33, 'Data Structure & Algorithms', 'PCC-CS301', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:12', NULL),
(34, 'Computer Organisation', 'PCC-CS302', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:12', NULL),
(35, 'Mathematics-III', 'BSC301', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:12', NULL),
(36, 'Economics for Engineers', 'HSMC301', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:12', NULL),
(37, 'Analog and Digital Electronics Lab', 'ESC391', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:12', NULL),
(38, 'Data Structure & Algorithm Lab', 'PCC-CS391', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:12', NULL),
(39, 'Computer Organization Lab', 'PCC-CS392', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:12', NULL),
(40, 'IT Workshop', 'PCC-CS393', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:12', NULL),
(41, 'Discrete Mathematics', 'PCC-CS401', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:12', NULL),
(42, 'Computer Architecture', 'PCC-CS402', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:12', NULL),
(43, 'Formal Language & Automata Theory', 'PCC-CS403', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:12', NULL),
(44, 'Design and Analysis of Algorithms', 'PCC-CS404', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:12', NULL),
(45, 'Biology', 'BSC401', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:12', NULL),
(46, 'Environmental Sciences', 'MC-401', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:12', NULL),
(47, 'Software Engineering', 'ESC501', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(48, 'Compiler Design', 'PCC-CS501', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(49, 'Operating Systems', 'PCC-CS502', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(50, 'Object Oriented Programming', 'PCC-CS503', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(51, 'Introduction to Industrial Management', 'HSMC501', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(52, 'Artificial Intelligence', 'PEC-IT501B', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(53, 'Constitution of India', 'MC-CS501', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(54, 'Software Engineering Lab', 'ESC591', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(55, 'Operating System Lab', 'PCC-CS592', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(56, 'Object Oriented Programming Lab', 'PCC-CS593', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:12', NULL),
(57, 'Database Management Systems', 'PCC-CS601', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(58, 'Computer Networks', 'PCC-CS602', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(59, 'Distributed Systems', 'PEC-IT601B', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(60, 'Image Processing', 'PEC-IT601D', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(61, 'Pattern Recognition', 'PEC-IT602D', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(62, 'Numerical Methods', 'OEC-IT601A', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(63, 'Research Methodology', 'PROJ-CS601', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(64, 'Database Management System Lab', 'PCC-CS691', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(65, 'Computer Networks Lab', 'PCC-CS692', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:12', NULL),
(66, 'Principles of Management', NULL, 'BBA', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(67, 'Business Economics - Micro', NULL, 'BBA', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(68, 'Environment & Sustainable Development', NULL, 'BBA', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(69, 'Business Economics - Macro', NULL, 'BBA', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(70, 'Operations Management', NULL, 'BBA', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(71, 'Financial Management and Risk Analysis', NULL, 'BBA', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(72, 'Marketing Management', NULL, 'BBA', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(73, 'Human Resource Management', NULL, 'BBA', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(74, 'Organizational Behaviour', NULL, 'BBA', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(75, 'Entrepreneurship', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(76, 'Sales & Distribution Management & Logistics', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(77, 'Financial Markets, Institutions and Financial Services', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(78, 'Industrial Relations', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(79, 'Consumer Behaviour', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(80, 'Elements of Taxation', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(81, 'Management of Organisational Change', NULL, 'BBA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(82, 'Project Management', NULL, 'BBA', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(83, 'Business Research Methods', NULL, 'BBA', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(84, 'Data Analytics Skills for Managers', NULL, 'BBA', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(85, 'Mathematics - IA', 'BS-M101', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(86, 'Physics-I', 'BS-PH101', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(87, 'Basic Electrical Engineering', 'ES-EE101', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(88, 'Physics-I Laboratory', 'BS-PH191', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(89, 'Basic Electrical Engineering Lab', 'ES-EE191', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(90, 'Workshop', 'ES-ME192', 'B.Tech', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(91, 'Chemistry-I', 'BS-CH201', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(92, 'Mathematics - IIA', 'BS-M201', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(93, 'Programming for Problem Solving', 'ES-CS201', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(94, 'English', 'HM-HU201', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(95, 'Chemistry-I Laboratory', 'BS-CH291', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(96, 'Programming for Problem Solving Lab', 'ES-CS291', 'B.Tech', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(97, 'Analog and Digital Electronics', 'ESC301', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(98, 'Data Structure & Algorithms', 'PCC-CS301', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(99, 'Computer Organisation', 'PCC-CS302', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(100, 'Mathematics-III', 'BSC301', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(101, 'Economics for Engineers', 'HSMC301', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(102, 'Analog and Digital Electronics Lab', 'ESC391', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(103, 'Data Structure & Algorithm Lab', 'PCC-CS391', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(104, 'Computer Organization Lab', 'PCC-CS392', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(105, 'IT Workshop', 'PCC-CS393', 'B.Tech', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(106, 'Discrete Mathematics', 'PCC-CS401', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(107, 'Computer Architecture', 'PCC-CS402', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(108, 'Formal Language & Automata Theory', 'PCC-CS403', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(109, 'Design and Analysis of Algorithms', 'PCC-CS404', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(110, 'Biology', 'BSC401', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(111, 'Environmental Sciences', 'MC-401', 'B.Tech', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(112, 'Software Engineering', 'ESC501', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(113, 'Compiler Design', 'PCC-CS501', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(114, 'Operating Systems', 'PCC-CS502', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(115, 'Object Oriented Programming', 'PCC-CS503', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(116, 'Introduction to Industrial Management', 'HSMC501', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(117, 'Artificial Intelligence', 'PEC-IT501B', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(118, 'Constitution of India', 'MC-CS501', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(119, 'Software Engineering Lab', 'ESC591', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(120, 'Operating System Lab', 'PCC-CS592', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(121, 'Object Oriented Programming Lab', 'PCC-CS593', 'B.Tech', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(122, 'Database Management Systems', 'PCC-CS601', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(123, 'Computer Networks', 'PCC-CS602', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(124, 'Distributed Systems', 'PEC-IT601B', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(125, 'Image Processing', 'PEC-IT601D', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(126, 'Pattern Recognition', 'PEC-IT602D', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(127, 'Numerical Methods', 'OEC-IT601A', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(128, 'Research Methodology', 'PROJ-CS601', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(129, 'Database Management System Lab', 'PCC-CS691', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(130, 'Computer Networks Lab', 'PCC-CS692', 'B.Tech', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(131, 'Digital Electronics', 'BCAC101', 'BCA', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(132, 'Digital Electronics Lab', 'BCAC191', 'BCA', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(133, 'Programming for Problem Solving through C', 'BCAC102', 'BCA', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(134, 'Programming for Problem Solving Lab', 'BCAC192', 'BCA', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(135, 'Principles of Management', 'MIM101', 'BCA', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(136, 'English & Professional Communication', 'AECC101', 'BCA', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(137, 'Life Skills & Personality Development', 'SEC181', 'BCA', '1st Semester', 'active', '2026-11-01 15:16:50', NULL),
(138, 'Computer Architecture', 'BCAC201', 'BCA', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(139, 'Computer Architecture Lab', 'BCAC291', 'BCA', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(140, 'Basics of Web Design Using HTML, CSS, JavaScript', 'BCAC202', 'BCA', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(141, 'Basics of Web Design Using HTML, CSS, JavaScript Lab', 'BCAC292', 'BCA', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(142, 'Modern Indian Languages and Literature', 'AECC201', 'BCA', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(143, 'IT Skills', 'SEC281', 'BCA', '2nd Semester', 'active', '2026-11-01 15:16:50', NULL),
(144, 'Python Programming', 'BCAC301', 'BCA', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(145, 'Python Programming Lab', 'BCAC391', 'BCA', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(146, 'Data Structure through C', 'BCAC302', 'BCA', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(147, 'Data Structure Lab', 'BCAC392', 'BCA', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(148, 'The Constitution, Human Rights and Law', 'AECC301', 'BCA', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(149, 'Understanding Basics of Cyber Security', 'SEC381', 'BCA', '3rd Semester', 'active', '2026-11-01 15:16:50', NULL),
(150, 'Data Base Management System', 'BCAC401', 'BCA', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(151, 'DBMS Lab', 'BCAC491', 'BCA', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(152, 'Operating System', 'BCAC402', 'BCA', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(153, 'Software Engineering', 'BCAC403', 'BCA', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(154, 'Society Culture and Human Behavior', 'AECC401', 'BCA', '4th Semester', 'active', '2026-11-01 15:16:50', NULL),
(155, 'PHP with MySQL', 'BCAC501', 'BCA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(156, 'PHP with MySQL Lab', 'BCAC591', 'BCA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(157, 'Object Oriented Programming with Java', 'BCAC502', 'BCA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(158, 'Object Oriented Programming with Java Lab', 'BCAC592', 'BCA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(159, 'Internship', 'SEC581', 'BCA', '5th Semester', 'active', '2026-11-01 15:16:50', NULL),
(160, 'Advance Java With Web Application', 'BCAC601', 'BCA', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(161, 'Advance Java With Web Application Lab', 'BCAC691', 'BCA', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(162, 'Unix and Shell Programming', 'BCAC602', 'BCA', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(163, 'Unix and Shell Programming Lab', 'BCAC692', 'BCA', '6th Semester', 'active', '2026-11-01 15:16:50', NULL),
(164, 'Networking', 'BCAC603', 'BCA', '6th Semester', 'active', '2026-11-01 15:16:50', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

DROP TABLE IF EXISTS `teachers`;
CREATE TABLE IF NOT EXISTS `teachers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_id` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `department` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `profile_picture` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signature_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `employee_id` (`employee_id`)
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `full_name`, `email`, `employee_id`, `department`, `password`, `created_at`, `phone`, `date_of_birth`, `gender`, `address`, `profile_picture`, `signature_image`) VALUES
(1, 'Shreyan Basu', 'shreyanbasu1405@gmail.com', '1', 'BCA', '$2y$10$1ThYTUGbZ7ZTQKpCKmQRW.8ZKaMRcWOQUeprwZbGuD7AZdwexdCiC', '2026-10-10 05:54:25', NULL, NULL, NULL, NULL, NULL, NULL),
(3, 'kkk', 'abcd@gmail.com', '5', 'BCA', '$2y$10$wv0W1u6n9SlzCuWoMF.dbeUyUH2EHlPhtKeGz5FMXAPons2SEGN..', '2026-10-31 05:50:56', NULL, NULL, NULL, NULL, NULL, NULL),
(4, 'abcd', 'abc@gmail.com', '6', 'BCA', '$2y$10$heOmPpljUCPOV86zMXYxA./BzMlm1IQ3bT/INi/klK6jjHzfOTNqa', '2026-11-01 13:25:00', NULL, NULL, NULL, NULL, 'upload/teacher_profiles/teacher_4_dab57de6d7fa09c9.jpg', NULL),
(5, 'Chintu Chaiwala', 'ekchaiwaala@gmail.com', '7', 'BBA', '$2y$10$5CyfHGvg5oq.iXP/8Z4/cO1emTxids0U9Bf3m65uHAB4uV6gyWBT.', '2026-11-01 15:51:46', NULL, NULL, NULL, NULL, NULL, NULL),
(6, 'Sneha Swarnakar', 'shreyanbasu75@gmail.com', '123', 'BBA', '$2y$10$xCb8sGxYv8Sg1GancOiUF.5kbsE8H//mKVBGOdZS5bJ5KyfpyWaQq', '2026-11-05 08:24:09', NULL, NULL, NULL, NULL, NULL, NULL),
(7, 'Sayan Kundu', 'sayan@gmail.com', '15', 'BCA', '$2y$10$pIx91TXe/shHZxmRJ/Ueh.ovk/Gumc.fBqnsq3eoE.CjKsg8PDZu6', '2026-11-05 08:52:20', NULL, NULL, NULL, NULL, NULL, NULL),
(8, 'Rajesh', 'rahul@gmail.com', '11', 'BCA', '$2y$10$Zwb3U1TJWARBstH5ah8BKu7X4iFqXHjPClrSg.IRl536jl5Ft5JUO', '2026-11-14 17:19:44', '655464646464', NULL, '', '', 'upload/teacher_profiles/teacher_8_2895066645ce20b1.jpg', NULL),
(9, 'dhudus', 'dhish@gmail.com', 'sa', 'as', '$2y$12$LIewSxHNQ.o4YLifcqS77ubzUN4jSstko2dOoHsazYNfXOoiAL7Ai', '2026-12-10 12:12:59', '54545454554', NULL, 'no', 'as', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `teacher_attendance`
--

DROP TABLE IF EXISTS `teacher_attendance`;
CREATE TABLE IF NOT EXISTS `teacher_attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `teacher_id` int NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent','Late','Leave') NOT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `is_sample` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_teacher_date` (`teacher_id`,`attendance_date`),
  KEY `idx_teacher_date` (`teacher_id`,`attendance_date`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `teacher_attendance`
--

INSERT INTO `teacher_attendance` (`id`, `teacher_id`, `attendance_date`, `status`, `remarks`, `is_sample`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-12-11', 'Present', 'Sample attendance record', 1, '2026-12-11 05:19:54', '2026-12-11 05:19:54');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
