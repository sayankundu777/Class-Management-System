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
-- Database: `class_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

DROP TABLE IF EXISTS `assignments`;
CREATE TABLE IF NOT EXISTS `assignments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `class_id` int NOT NULL,
  `teacher_id` int NOT NULL,
  `title` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `deadline` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `class_id` (`class_id`),
  KEY `teacher_id` (`teacher_id`)
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`id`, `class_id`, `teacher_id`, `title`, `description`, `deadline`, `created_at`) VALUES
(1, 1, 1, 'Mathematics Practice 1', 'Complete the first practice worksheet.', '2026-12-10 23:59:00', '2026-12-01 05:01:16'),
(2, 2, 1, 'Science Lab Report', 'Write a one-page report on the plant growth experiment.', '2026-12-08 23:59:00', '2026-12-02 03:30:00'),
(3, 3, 1, 'English Essay: My Favourite Season', 'Write an essay of 250 words.', '2026-12-11 18:00:00', '2026-12-03 03:30:00'),
(4, 4, 1, 'Computer Science Mini Project', 'Build a small quiz program and submit the code and a short note.', '2026-12-14 23:59:00', '2026-12-04 03:30:00'),
(5, 5, 1, 'Social Studies Map Work', 'Mark the major rivers of India on the outline map.', '2026-12-20 23:59:00', '2026-12-05 03:30:00'),
(6, 6, 1, 'Bengali Poem Recitation Notes', 'Write the summary of the poem taught in class.', '2026-12-30 23:59:00', '2026-12-06 03:30:00'),
(7, 1, 1, 'Mathematics Practice 2', 'Solve exercise 4.2 questions 1 to 10.', '2026-12-12 17:00:00', '2026-12-07 03:30:00'),
(8, 2, 1, 'Science Quiz Preparation', 'Prepare answers for the chapter 5 question bank.', '2026-11-30 23:59:00', '2026-11-22 03:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

DROP TABLE IF EXISTS `attendance`;
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `class_id` int NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent','Late') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_id` (`student_id`,`class_id`,`attendance_date`),
  KEY `class_id` (`class_id`)
) ENGINE=MyISAM AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `class_id`, `attendance_date`, `status`) VALUES
(1, 1, 1, '2026-10-13', 'Present'),
(2, 1, 1, '2026-10-20', 'Present'),
(3, 1, 1, '2026-10-27', 'Present'),
(4, 1, 1, '2026-11-03', 'Present'),
(5, 1, 1, '2026-11-10', 'Absent'),
(6, 1, 1, '2026-11-17', 'Present'),
(7, 1, 1, '2026-11-24', 'Present'),
(8, 1, 1, '2026-12-01', 'Present'),
(9, 1, 1, '2026-12-08', 'Present'),
(10, 1, 2, '2026-10-14', 'Present'),
(11, 1, 2, '2026-10-21', 'Absent'),
(12, 1, 2, '2026-10-28', 'Present'),
(13, 1, 2, '2026-11-04', 'Present'),
(14, 1, 2, '2026-11-11', 'Present'),
(15, 1, 2, '2026-11-18', 'Absent'),
(16, 1, 2, '2026-11-25', 'Present'),
(17, 1, 2, '2026-12-02', 'Present'),
(18, 1, 2, '2026-12-09', 'Present'),
(19, 1, 3, '2026-10-15', 'Present'),
(20, 1, 3, '2026-10-22', 'Present'),
(21, 1, 3, '2026-10-29', 'Present'),
(22, 1, 3, '2026-11-05', 'Present'),
(23, 1, 3, '2026-11-12', 'Present'),
(24, 1, 3, '2026-11-19', 'Present'),
(25, 1, 3, '2026-11-26', 'Present'),
(26, 1, 3, '2026-12-03', 'Present'),
(27, 1, 4, '2026-10-16', 'Absent'),
(28, 1, 4, '2026-10-23', 'Present'),
(29, 1, 4, '2026-10-30', 'Absent'),
(30, 1, 4, '2026-11-06', 'Absent'),
(31, 1, 4, '2026-11-13', 'Present'),
(32, 1, 4, '2026-11-20', 'Present'),
(33, 1, 4, '2026-11-27', 'Absent'),
(34, 1, 4, '2026-12-04', 'Absent'),
(35, 1, 5, '2026-10-17', 'Present'),
(36, 1, 5, '2026-10-24', 'Absent'),
(37, 1, 5, '2026-10-31', 'Present'),
(38, 1, 5, '2026-11-07', 'Absent'),
(39, 1, 5, '2026-11-14', 'Absent'),
(40, 1, 5, '2026-11-21', 'Present'),
(41, 1, 5, '2026-11-28', 'Present'),
(42, 1, 5, '2026-12-05', 'Absent'),
(43, 1, 6, '2026-10-12', 'Present'),
(44, 1, 6, '2026-10-19', 'Present'),
(45, 1, 6, '2026-10-26', 'Present'),
(46, 1, 6, '2026-11-02', 'Present'),
(47, 1, 6, '2026-11-09', 'Present'),
(48, 1, 6, '2026-11-16', 'Present'),
(49, 1, 6, '2026-11-23', 'Absent'),
(50, 1, 6, '2026-11-30', 'Present'),
(51, 1, 6, '2026-12-07', 'Present'),
(52, 1, 7, '2026-10-14', 'Present'),
(53, 1, 7, '2026-10-21', 'Present'),
(54, 1, 7, '2026-10-28', 'Present'),
(55, 1, 7, '2026-11-04', 'Present'),
(56, 1, 7, '2026-11-11', 'Present'),
(57, 1, 7, '2026-11-18', 'Present'),
(58, 1, 7, '2026-11-25', 'Present'),
(59, 1, 7, '2026-12-02', 'Present'),
(60, 1, 7, '2026-12-09', 'Present'),
(61, 1, 6, '2026-12-11', 'Present');

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

DROP TABLE IF EXISTS `classes`;
CREATE TABLE IF NOT EXISTS `classes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `class_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `teacher_id` int NOT NULL,
  `semester` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `section` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `teacher_id` (`teacher_id`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `class_name`, `subject`, `teacher_id`, `semester`, `section`, `created_at`) VALUES
(1, 'Class 5th - K3', 'Mathematics', 1, '1st', 'A', '2026-12-10 09:41:31'),
(2, 'Class 5th - K3', 'Science', 1, '1st', 'A', '2026-12-10 09:41:31'),
(3, 'Class 5th - K3', 'English', 1, '1st', 'A', '2026-12-10 09:41:31'),
(4, 'Class 5th - K3', 'Computer Science', 1, '1st', 'A', '2026-12-10 09:41:31'),
(5, 'Class 5th - K3', 'Social Studies', 1, '1st', 'A', '2026-12-10 09:41:31'),
(6, 'Class 5th - K3', 'Bengali', 1, '1st', 'A', '2026-12-10 09:41:31'),
(7, 'Class 5th - K3', 'Physical Education', 1, '1st', 'A', '2026-12-10 09:41:31');

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

DROP TABLE IF EXISTS `enrollments`;
CREATE TABLE IF NOT EXISTS `enrollments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `class_id` int NOT NULL,
  `enrolled_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_id` (`student_id`,`class_id`),
  KEY `class_id` (`class_id`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`id`, `student_id`, `class_id`, `enrolled_at`) VALUES
(1, 1, 1, '2026-12-10 09:41:31'),
(2, 1, 2, '2026-12-10 09:41:31'),
(3, 1, 3, '2026-12-10 09:41:31'),
(4, 1, 4, '2026-12-10 09:41:31'),
(5, 1, 5, '2026-12-10 09:41:31'),
(6, 1, 6, '2026-12-10 09:41:31'),
(7, 1, 7, '2026-12-10 09:41:31');

-- --------------------------------------------------------

--
-- Table structure for table `grades`
--

DROP TABLE IF EXISTS `grades`;
CREATE TABLE IF NOT EXISTS `grades` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `class_id` int NOT NULL,
  `marks` decimal(5,2) DEFAULT NULL,
  `total_marks` decimal(5,2) DEFAULT NULL,
  `pass_marks` decimal(5,2) DEFAULT NULL,
  `remarks` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  KEY `class_id` (`class_id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `grades`
--

INSERT INTO `grades` (`id`, `student_id`, `class_id`, `marks`, `total_marks`, `pass_marks`, `remarks`) VALUES
(1, 1, 1, 92.00, 100.00, 33.00, 'Excellent performance.'),
(2, 1, 2, 72.00, 100.00, 33.00, 'Good practical work'),
(3, 1, 3, 58.00, 100.00, 33.00, NULL),
(4, 1, 4, 44.00, 50.00, 17.00, 'Excellent logic skills'),
(5, 1, 5, 39.00, 100.00, 33.00, 'Needs more revision, just above pass marks'),
(6, 1, 6, 91.00, 100.00, 33.00, 'Outstanding recitation and writing');

-- --------------------------------------------------------

--
-- Table structure for table `notices`
--

DROP TABLE IF EXISTS `notices`;
CREATE TABLE IF NOT EXISTS `notices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `teacher_id` int DEFAULT NULL,
  `title` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `teacher_id` (`teacher_id`)
) ENGINE=MyISAM AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notices`
--

INSERT INTO `notices` (`id`, `teacher_id`, `title`, `description`, `created_at`) VALUES
(1, 1, 'Welcome to the Class', 'Welcome Sayan. Please check your class assignments and notices regularly.', '2026-12-01 10:31:16'),
(2, NULL, 'DBMS Assignment Reminder', 'Please complete and submit the DBMS assignment before the deadline.', '2026-12-03 03:30:00'),
(3, NULL, 'Web Technology Practical', 'HTML and CSS practical session will be held in the computer lab.', '2026-12-05 04:30:00'),
(4, NULL, 'Internal Assessment Notice', 'Students are advised to prepare for the upcoming internal assessment.', '2026-12-08 04:00:00'),
(5, NULL, 'Operating System Class Test', 'A class test on Operating System topics will be conducted. Prepare accordingly.', '2026-12-12 05:30:00'),
(6, NULL, 'Project Submission Reminder', 'Submit your mini project documentation for review.', '2026-12-15 04:30:00'),
(7, NULL, 'Science Exhibition', 'Class 5th will present working models at the annual science exhibition. Register your model by Friday.', '2026-12-08 22:30:00'),
(8, NULL, 'Holiday Notice', 'The institute will remain closed on 25 December on account of Christmas.', '2026-12-09 22:00:00'),
(9, NULL, 'Library Book Return', 'All issued library books must be returned before the final exams.', '2026-12-10 23:30:00'),
(10, NULL, 'Parent Teacher Meeting', 'A parent teacher meeting will be held on the last Saturday of this month.', '2026-12-18 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
CREATE TABLE IF NOT EXISTS `students` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `roll_no` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `section` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `guardian_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guardian_phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_picture` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signature_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roll_no` (`roll_no`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_name`, `roll_no`, `email`, `password`, `semester`, `section`, `created_at`, `phone`, `date_of_birth`, `gender`, `address`, `guardian_name`, `guardian_phone`, `emergency_contact`, `profile_picture`, `signature_image`) VALUES
(1, 'Sayan', 'SAYAN001', 'sayan.test@gmail.com', '$2y$12$Jvs7DE9RNQjdi7hu/0Bq/.4kTR3TmUSrrQ/2oLRKQVRYRdshfCqTq', '1st', 'A', '2026-12-01 10:31:16', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'upload/student_profiles/student_1_fbdaf06411a6041e.jpg', 'upload/student_signatures/signature_1_02c62564cab8d434.jpg'),
(2, 'Sneha Swarnakar', '144', 'sneha123@gmail.com', '$2y$12$fw616RDhJveoOeCFMJglPevuf5y2zXOa7FqP999pAXUAQJd3yuauW', '6', 'B', '2026-12-10 11:58:48', '123456789', '2026-12-10', 'Female', 'korea', 'sayan', '1245279', '4646877877', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

DROP TABLE IF EXISTS `subjects`;
CREATE TABLE IF NOT EXISTS `subjects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `subject_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stream` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `admin_subject_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_admin_subject` (`admin_subject_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `submissions`
--

DROP TABLE IF EXISTS `submissions`;
CREATE TABLE IF NOT EXISTS `submissions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `assignment_id` int NOT NULL,
  `student_id` int NOT NULL,
  `file_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `submission_text` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `submitted_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assignment_id` (`assignment_id`,`student_id`),
  KEY `student_id` (`student_id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `submissions`
--

INSERT INTO `submissions` (`id`, `assignment_id`, `student_id`, `file_path`, `submission_text`, `submitted_at`) VALUES
(1, 1, 1, 'upload/student_submissions/assignment_1_student_1_d5e1baf22afa9731.docx', 'This is a demo submission by Sayan.', '2026-12-01 06:11:09'),
(2, 3, 1, NULL, 'My favourite season is winter because of the cool weather, festivals and warm food.', '2026-12-09 14:45:00'),
(3, 8, 1, NULL, 'Prepared all answers for chapter 5 as asked.', '2026-11-29 13:10:00');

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
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `department` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `employee_id` (`employee_id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `full_name`, `email`, `employee_id`, `password`, `department`, `created_at`) VALUES
(1, 'Demo Teacher', 'demo.teacher@cms.com', 'TCH001', '$2y$12$Jvs7DE9RNQjdi7hu/0Bq/.4kTR3TmUSrrQ/2oLRKQVRYRdshfCqTq', 'Computer Science', '2026-12-01 10:31:16');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
