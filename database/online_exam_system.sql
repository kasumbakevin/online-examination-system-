-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 17, 2026 at 12:20 PM
-- Server version: 10.4.22-MariaDB
-- PHP Version: 7.4.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `online_exam_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `log_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`log_id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'login', 'Successful login', '::1', '2026-11-15 07:24:03'),
(2, 1, 'login', 'Successful login', '::1', '2026-11-15 11:46:53'),
(3, 1, 'logout', '', '::1', '2026-11-15 11:49:49'),
(4, 2, 'login_failed', 'Failed login for examiner@oems.local', '::1', '2026-11-15 12:26:11'),
(5, NULL, 'login_failed', 'Failed login for xaminer@oems.local', '::1', '2026-11-15 12:27:01'),
(6, 2, 'login_failed', 'Failed login for examiner@oems.local', '::1', '2026-11-15 12:27:15'),
(7, 2, 'login', 'Successful login', '::1', '2026-11-15 12:27:36'),
(8, 2, 'logout', '', '::1', '2026-11-15 12:30:53'),
(9, 4, 'login_failed', 'Failed login for student@oems.local', '::1', '2026-11-15 12:31:09'),
(10, 4, 'login', 'Successful login', '::1', '2026-11-15 12:31:19'),
(11, 4, 'logout', '', '::1', '2026-11-15 12:43:31'),
(12, 1, 'login', 'Successful login', '::1', '2026-11-15 12:45:25'),
(13, 1, 'logout', '', '::1', '2026-11-15 12:52:46'),
(14, 2, 'login', 'Successful login', '::1', '2026-11-15 12:53:04'),
(15, 2, 'question_saved', 'id 11', '::1', '2026-11-15 12:55:33'),
(16, 2, 'logout', '', '::1', '2026-11-15 12:56:41'),
(17, 4, 'login', 'Successful login', '::1', '2026-11-15 12:56:50'),
(18, 1, 'login_failed', 'Failed login for admin@oems.local', '::1', '2026-11-15 14:49:33'),
(19, 1, 'login', 'Successful login', '::1', '2026-11-15 14:51:38'),
(20, 1, 'logout', '', '::1', '2026-11-15 14:55:57'),
(21, 4, 'login', 'Successful login', '::1', '2026-11-15 14:56:07'),
(22, 4, 'login', 'Successful login', '::1', '2026-11-15 15:08:39'),
(23, 1, 'login', 'Successful login', '::1', '2026-11-17 07:52:54'),
(24, 1, 'logout', '', '::1', '2026-11-17 07:53:53'),
(25, 4, 'login', 'Successful login', '::1', '2026-11-17 07:54:04'),
(26, 4, 'exam_started', 'exam 2 attempt 1', '::1', '2026-11-17 07:55:07'),
(27, 4, 'exam_submitted', 'attempt 1', '::1', '2026-11-17 07:57:02'),
(28, 4, 'logout', '', '::1', '2026-11-17 07:57:40'),
(29, 1, 'login', 'Successful login', '::1', '2026-11-17 07:57:50'),
(30, 1, 'manual_marking', 'attempt 1', '::1', '2026-11-17 07:58:54'),
(31, 1, 'logout', '', '::1', '2026-11-17 07:59:00'),
(32, 4, 'login', 'Successful login', '::1', '2026-11-17 07:59:10'),
(33, 4, 'logout', '', '::1', '2026-11-17 08:00:59'),
(34, 2, 'login', 'Successful login', '::1', '2026-11-17 08:01:10'),
(35, 2, 'report_exported', 'exam summary', '::1', '2026-11-17 08:06:10'),
(36, 2, 'results_released', 'exam 2', '::1', '2026-11-17 08:07:08'),
(37, 2, 'logout', '', '::1', '2026-11-17 08:07:15'),
(38, 4, 'login_failed', 'Failed login for student@oems.local', '::1', '2026-11-17 08:07:28'),
(39, 4, 'login', 'Successful login', '::1', '2026-11-17 08:07:37'),
(40, 4, 'logout', '', '::1', '2026-11-17 08:08:48'),
(41, 4, 'login', 'Successful login', '::1', '2026-11-17 08:14:19'),
(42, 1, 'login', 'Successful login', '::1', '2026-11-17 08:21:57'),
(43, 1, 'logout', '', '::1', '2026-11-17 08:25:00'),
(44, 4, 'login', 'Successful login', '::1', '2026-11-17 08:25:15'),
(45, 4, 'exam_started', 'exam 1 attempt 2', '::1', '2026-11-17 08:25:32'),
(46, 4, 'exam_submitted', 'attempt 2', '::1', '2026-11-17 08:28:24'),
(47, 4, 'logout', '', '::1', '2026-11-17 08:28:47'),
(48, 1, 'login_failed', 'Failed login for admin@oems.local', '::1', '2026-11-17 08:28:55'),
(49, 1, 'login', 'Successful login', '::1', '2026-11-17 08:29:20'),
(50, 1, 'manual_marking', 'attempt 2', '::1', '2026-11-17 08:30:34'),
(51, 1, 'settings_updated', '', '::1', '2026-11-17 08:35:38'),
(52, 1, 'settings_updated', '', '::1', '2026-11-17 08:35:57'),
(53, 1, 'student_updated', 'BCS/2024/010', '::1', '2026-11-17 08:41:09'),
(54, 1, 'student_updated', 'BIT/2023/002', '::1', '2026-11-17 08:41:36'),
(55, 1, 'student_updated', 'BIT/2023/001', '::1', '2026-11-17 08:42:05'),
(56, 1, 'logout', '', '::1', '2026-11-17 08:42:43'),
(57, 6, 'login', 'Successful login', '::1', '2026-11-17 08:42:59'),
(58, 6, 'logout', '', '::1', '2026-11-17 08:43:08'),
(59, 1, 'login', 'Successful login', '::1', '2026-11-17 08:43:17'),
(60, 1, 'exam_saved', 'id 3: Cybersecurity - Mid Semester Test', '::1', '2026-11-17 08:44:49'),
(61, 1, 'exam_published', 'id 3', '::1', '2026-11-17 08:45:03'),
(62, 1, 'logout', '', '::1', '2026-11-17 08:46:35'),
(63, 6, 'login', 'Successful login', '::1', '2026-11-17 08:46:45'),
(64, 6, 'logout', '', '::1', '2026-11-17 08:46:57'),
(65, 1, 'login', 'Successful login', '::1', '2026-11-17 08:47:13'),
(66, 1, 'exam_saved', 'id 3: Cybersecurity - Mid Semester Test', '::1', '2026-11-17 08:47:49'),
(67, 1, 'logout', '', '::1', '2026-11-17 08:48:03'),
(68, 6, 'login', 'Successful login', '::1', '2026-11-17 08:48:16'),
(69, 6, 'logout', '', '::1', '2026-11-17 08:48:30'),
(70, 1, 'login', 'Successful login', '::1', '2026-11-17 08:48:41'),
(71, 1, 'exam_unpublished', 'id 3', '::1', '2026-11-17 08:49:15'),
(72, 1, 'exam_saved', 'id 3: Cybersecurity - Mid Semester Test', '::1', '2026-11-17 08:50:22'),
(73, 1, 'student_updated', 'BCS/2024/010', '::1', '2026-11-17 08:58:33'),
(74, 1, 'exam_saved', 'id 3: Cybersecurity - Mid Semester Test', '::1', '2026-11-17 08:59:19'),
(75, 1, 'logout', '', '::1', '2026-11-17 08:59:21'),
(76, 6, 'login', 'Successful login', '::1', '2026-11-17 08:59:32'),
(77, 6, 'logout', '', '::1', '2026-11-17 09:01:09'),
(78, 1, 'login_failed', 'Failed login for admin@oems.local', '::1', '2026-11-17 09:01:18'),
(79, 1, 'login', 'Successful login', '::1', '2026-11-17 09:01:24'),
(80, 1, 'exam_saved', 'id 3: Cybersecurity - Mid Semester Test', '::1', '2026-11-17 09:01:46'),
(81, 1, 'logout', '', '::1', '2026-11-17 09:01:51'),
(82, 6, 'login', 'Successful login', '::1', '2026-11-17 09:02:01'),
(83, 6, 'logout', '', '::1', '2026-11-17 09:02:41'),
(84, 1, 'login', 'Successful login', '::1', '2026-11-17 09:02:53'),
(85, 1, 'exam_saved', 'id 3: Cybersecurity - Mid Semester Test', '::1', '2026-11-17 09:04:40'),
(86, 1, 'logout', '', '::1', '2026-11-17 09:04:44'),
(87, 6, 'login', 'Successful login', '::1', '2026-11-17 09:04:53'),
(88, 6, 'logout', '', '::1', '2026-11-17 09:05:13'),
(89, 1, 'login', 'Successful login', '::1', '2026-11-17 09:05:22'),
(90, 1, 'exam_saved', 'id 3: Cybersecurity - Mid Semester Test', '::1', '2026-11-17 09:05:50'),
(91, 1, 'exam_published', 'id 3', '::1', '2026-11-17 09:05:58'),
(92, 1, 'logout', '', '::1', '2026-11-17 09:06:01'),
(93, 6, 'login_failed', 'Failed login for student3@oems.local', '::1', '2026-11-17 09:06:13'),
(94, 6, 'login', 'Successful login', '::1', '2026-11-17 09:06:22'),
(95, 6, 'logout', '', '::1', '2026-11-17 09:10:39'),
(96, 1, 'login', 'Successful login', '::1', '2026-11-17 09:11:06'),
(97, 1, 'logout', '', '::1', '2026-11-17 09:24:52'),
(98, 1, 'login', 'Successful login', '::1', '2026-11-17 09:25:15'),
(99, 1, 'logout', '', '::1', '2026-11-17 09:25:30'),
(100, 4, 'login_failed', 'Failed login for student@oems.local', '::1', '2026-11-17 09:25:43'),
(101, 4, 'login', 'Successful login', '::1', '2026-11-17 09:25:51'),
(102, 4, 'profile_updated', '', '::1', '2026-11-17 09:32:08'),
(103, 4, 'logout', '', '::1', '2026-11-17 09:32:15'),
(104, 1, 'login', 'Successful login', '::1', '2026-11-17 09:32:28'),
(105, 1, 'student_photo_approved', 'student_id 1', '::1', '2026-11-17 09:32:43'),
(106, 1, 'logout', '', '::1', '2026-11-17 09:33:10'),
(107, 4, 'login', 'Successful login', '::1', '2026-11-17 09:33:46'),
(108, 4, 'logout', '', '::1', '2026-11-17 09:38:30'),
(109, 1, 'login', 'Successful login', '::1', '2026-11-17 09:38:46'),
(110, 1, 'manual_marking', 'attempt 1', '::1', '2026-11-17 09:39:23'),
(111, 1, 'logout', '', '::1', '2026-11-17 09:40:26'),
(112, 2, 'login', 'Successful login', '::1', '2026-11-17 09:45:36'),
(113, 2, 'results_released', 'exam 1', '::1', '2026-11-17 09:46:21'),
(114, 2, 'logout', '', '::1', '2026-11-17 09:47:42'),
(115, 4, 'login_failed', 'Failed login for student@oems.local', '::1', '2026-11-17 09:47:54'),
(116, 4, 'login', 'Successful login', '::1', '2026-11-17 09:48:01'),
(117, 4, 'logout', '', '::1', '2026-11-17 09:49:25'),
(118, 1, 'login', 'Successful login', '::1', '2026-11-17 09:49:32'),
(119, 1, 'logout', '', '::1', '2026-11-17 09:51:39'),
(120, 4, 'login', 'Successful login', '::1', '2026-11-17 09:51:53'),
(121, 4, 'student_results_downloaded', '2 released results', '::1', '2026-11-17 09:52:00'),
(122, 4, 'student_result_statement_downloaded', '2 released results', '::1', '2026-11-17 09:55:07'),
(123, 4, 'logout', '', '::1', '2026-11-17 10:00:40'),
(124, 1, 'login', 'Successful login', '::1', '2026-11-17 10:00:59'),
(125, 1, 'logout', '', '::1', '2026-11-17 10:01:35'),
(126, 1, 'login', 'Successful login', '::1', '2026-11-17 10:02:51'),
(127, 1, 'examiner_updated', 'STF/002', '::1', '2026-11-17 10:03:31'),
(128, 1, 'logout', '', '::1', '2026-11-17 10:05:58'),
(129, 6, 'login', 'Successful login', '::1', '2026-11-17 10:06:12'),
(130, 6, 'logout', '', '::1', '2026-11-17 10:06:35'),
(131, 6, 'login', 'Successful login', '::1', '2026-11-17 10:06:46'),
(132, 6, 'logout', '', '::1', '2026-11-17 10:07:09'),
(133, 3, 'login', 'Successful login', '::1', '2026-11-17 10:07:25'),
(134, 3, 'logout', '', '::1', '2026-11-17 10:08:44'),
(135, 1, 'login_failed', 'Failed login for admin@oems.local', '::1', '2026-11-17 10:15:38'),
(136, 1, 'login_failed', 'Failed login for admin@oems.local', '::1', '2026-11-17 10:15:45'),
(137, 1, 'login', 'Successful login', '::1', '2026-11-17 10:16:02'),
(138, 1, 'report_exported', 'formatted performance report', '::1', '2026-11-17 10:16:23');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `course_id` int(10) UNSIGNED NOT NULL,
  `course_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`course_id`, `course_code`, `course_name`, `created_at`) VALUES
(1, 'BIT', 'Bachelor of Information Technology', '2026-11-15 07:22:11'),
(2, 'BCS', 'Bachelor of Computer Science', '2026-11-15 07:22:11');

-- --------------------------------------------------------

--
-- Table structure for table `examinations`
--

CREATE TABLE `examinations` (
  `exam_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `semester` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `academic_year` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `instructions` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration_minutes` smallint(5) UNSIGNED NOT NULL,
  `total_marks` decimal(6,2) NOT NULL DEFAULT 0.00,
  `pass_mark_percent` decimal(5,2) NOT NULL DEFAULT 50.00,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `max_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `results_released` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `recording_mode` enum('off','camera','camera_screen') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'off'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `examinations`
--

INSERT INTO `examinations` (`exam_id`, `title`, `subject_id`, `semester`, `academic_year`, `instructions`, `duration_minutes`, `total_marks`, `pass_mark_percent`, `start_time`, `end_time`, `max_attempts`, `is_published`, `results_released`, `created_by`, `created_at`, `recording_mode`) VALUES
(1, 'Web Systems Development - Quiz 1', 1, 1, '', 'Answer all questions. Do not refresh the page. The exam auto-submits when time expires.', 20, '10.00', '50.00', '2026-11-14 10:22:11', '2026-12-15 10:22:11', 1, 1, 1, 2, '2026-11-15 07:22:11', 'off'),
(2, 'Database Systems - Quiz 1', 2, 1, '', 'Answer all questions. Each MCQ has one correct option.', 15, '5.00', '50.00', '2026-11-14 10:22:11', '2026-12-15 10:22:11', 1, 1, 1, 2, '2026-11-15 07:22:11', 'off'),
(3, 'Cybersecurity - Mid Semester Test', 3, 1, '2026/2027', 'Read each question carefully. Short answers are marked manually.', 30, '8.00', '50.00', '2026-11-22 10:22:00', '2026-11-23 10:22:00', 2, 1, 0, 3, '2026-11-15 07:22:11', 'off');

-- --------------------------------------------------------

--
-- Table structure for table `exam_versions`
--

CREATE TABLE `exam_versions` (
  `version_id` int(10) UNSIGNED NOT NULL,
  `exam_id` int(10) UNSIGNED NOT NULL,
  `version_label` char(1) COLLATE utf8mb4_unicode_ci NOT NULL,
  `question_ids` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `examination_assignments`
--

CREATE TABLE `examination_assignments` (
  `assignment_id` int(10) UNSIGNED NOT NULL,
  `exam_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED DEFAULT NULL,
  `course_id` int(10) UNSIGNED DEFAULT NULL,
  `year_of_study` tinyint(3) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `examination_assignments`
--

INSERT INTO `examination_assignments` (`assignment_id`, `exam_id`, `student_id`, `course_id`, `year_of_study`) VALUES
(1, 1, NULL, 1, 3),
(2, 2, NULL, 1, 3),
(10, 3, NULL, 2, 2);

-- --------------------------------------------------------

--
-- Table structure for table `examination_questions`
--

CREATE TABLE `examination_questions` (
  `exam_id` int(10) UNSIGNED NOT NULL,
  `question_id` int(10) UNSIGNED NOT NULL,
  `question_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `examination_questions`
--

INSERT INTO `examination_questions` (`exam_id`, `question_id`, `question_order`) VALUES
(1, 1, 1),
(1, 2, 2),
(1, 3, 3),
(1, 4, 4),
(2, 5, 1),
(2, 6, 2),
(2, 7, 3),
(3, 8, 1),
(3, 9, 2),
(3, 10, 3);

-- --------------------------------------------------------

--
-- Table structure for table `examiners`
--

CREATE TABLE `examiners` (
  `examiner_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `staff_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `department` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `examiners`
--

INSERT INTO `examiners` (`examiner_id`, `user_id`, `staff_number`, `department`) VALUES
(1, 2, 'STF/001', 'Information Technology'),
(2, 3, 'STF/002', 'Computer Science');

-- --------------------------------------------------------

--
-- Table structure for table `exam_attempts`
--

CREATE TABLE `exam_attempts` (
  `attempt_id` int(10) UNSIGNED NOT NULL,
  `exam_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `attempt_number` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `started_at` datetime NOT NULL,
  `deadline_at` datetime NOT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `status` enum('in_progress','submitted','auto_submitted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'in_progress',
  `current_question_index` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `version_id` int(10) UNSIGNED DEFAULT NULL,
  `recording_mode` enum('off','camera','camera_screen') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'off',
  `recording_consent_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_attempts`
--

INSERT INTO `exam_attempts` (`attempt_id`, `exam_id`, `student_id`, `attempt_number`, `started_at`, `deadline_at`, `submitted_at`, `status`, `current_question_index`, `version_id`, `recording_mode`, `recording_consent_at`) VALUES
(1, 2, 1, 1, '2026-11-17 10:55:07', '2026-11-17 11:10:07', '2026-11-17 10:57:02', 'submitted', 3, NULL, 'off', NULL),
(2, 1, 1, 1, '2026-11-17 11:25:32', '2026-11-17 11:45:32', '2026-11-17 11:28:24', 'submitted', 4, NULL, 'off', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam_recordings`
--

CREATE TABLE `exam_recordings` (
  `recording_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` int(10) UNSIGNED NOT NULL,
  `session_number` smallint(5) UNSIGNED NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('recording','completed','interrupted','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'recording',
  `started_at` datetime NOT NULL,
  `ended_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_recording_chunks`
--

CREATE TABLE `exam_recording_chunks` (
  `chunk_id` bigint(20) UNSIGNED NOT NULL,
  `recording_id` bigint(20) UNSIGNED NOT NULL,
  `sequence_number` int(10) UNSIGNED NOT NULL,
  `chunk_data` longblob NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_security_events`
--

CREATE TABLE `exam_security_events` (
  `event_id` bigint(20) UNSIGNED NOT NULL,
  `attempt_id` int(10) UNSIGNED NOT NULL,
  `event_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exam_security_events`
--

INSERT INTO `exam_security_events` (`event_id`, `attempt_id`, `event_type`, `details`, `created_at`) VALUES
(1, 1, 'print_attempt', 'Keyboard shortcut', '2026-11-17 07:56:38'),
(2, 1, 'visibility_hidden', 'Exam tab became hidden', '2026-11-17 07:57:02'),
(3, 2, 'paste_attempt', 'Keyboard shortcut', '2026-11-17 08:26:40'),
(4, 2, 'paste_attempt', 'Keyboard shortcut', '2026-11-17 08:26:40'),
(5, 2, 'paste_attempt', 'Keyboard shortcut', '2026-11-17 08:26:40'),
(6, 2, 'paste_attempt', 'Keyboard shortcut', '2026-11-17 08:26:40'),
(7, 2, 'visibility_hidden', 'Exam tab became hidden', '2026-11-17 08:26:55'),
(8, 2, 'visibility_hidden', 'Exam tab became hidden', '2026-11-17 08:28:24');

-- --------------------------------------------------------

--
-- Table structure for table `manual_marks`
--

CREATE TABLE `manual_marks` (
  `manual_mark_id` int(10) UNSIGNED NOT NULL,
  `answer_id` int(10) UNSIGNED NOT NULL,
  `examiner_user_id` int(10) UNSIGNED NOT NULL,
  `marks_awarded` decimal(5,2) NOT NULL,
  `feedback` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `marked_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `manual_marks`
--

INSERT INTO `manual_marks` (`manual_mark_id`, `answer_id`, `examiner_user_id`, `marks_awarded`, `feedback`, `marked_at`) VALUES
(1, 7, 1, '4.00', NULL, '2026-11-17 08:30:34');

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `question_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `question_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `question_type` enum('mcq','true_false','short_answer') COLLATE utf8mb4_unicode_ci NOT NULL,
  `difficulty` enum('easy','medium','hard') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `marks` decimal(5,2) NOT NULL DEFAULT 1.00,
  `correct_answer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'true_false: True/False; short_answer: optional model answer',
  `created_by` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `questions`
--

INSERT INTO `questions` (`question_id`, `subject_id`, `question_text`, `question_type`, `difficulty`, `marks`, `correct_answer`, `created_by`, `created_at`) VALUES
(1, 1, 'Which PHP extension provides secure, prepared-statement database access?', 'mcq', 'easy', '2.00', NULL, 2, '2026-11-15 07:22:11'),
(2, 1, 'Which HTTP method should be used for submitting a login form?', 'mcq', 'easy', '2.00', NULL, 2, '2026-11-15 07:22:11'),
(3, 1, 'PHP is a client-side scripting language.', 'true_false', 'easy', '1.00', 'False', 2, '2026-11-15 07:22:11'),
(4, 1, 'Explain the purpose of a CSRF token.', 'short_answer', 'medium', '5.00', 'Prevents forged cross-site requests by verifying a secret per-session value.', 2, '2026-11-15 07:22:11'),
(5, 2, 'Which SQL keyword removes duplicate rows from a result set?', 'mcq', 'easy', '2.00', NULL, 2, '2026-11-15 07:22:11'),
(6, 2, 'A primary key can contain NULL values.', 'true_false', 'easy', '1.00', 'False', 2, '2026-11-15 07:22:11'),
(7, 2, 'Which normal form removes transitive dependencies?', 'mcq', 'medium', '2.00', NULL, 2, '2026-11-15 07:22:11'),
(8, 3, 'Which attack injects malicious SQL through input fields?', 'mcq', 'easy', '2.00', NULL, 3, '2026-11-15 07:22:11'),
(9, 3, 'Storing passwords in plain text is acceptable if the database is private.', 'true_false', 'easy', '1.00', 'False', 3, '2026-11-15 07:22:11'),
(10, 3, 'Describe two defences against cross-site scripting (XSS).', 'short_answer', 'medium', '5.00', 'Output encoding (htmlspecialchars) and Content Security Policy / input validation.', 3, '2026-11-15 07:22:11'),
(11, 1, 'What is API? And it is of which use to developers', 'short_answer', 'hard', '4.00', 'Application Programming Interface', 2, '2026-11-15 12:55:33');

-- --------------------------------------------------------

--
-- Table structure for table `question_options`
--

CREATE TABLE `question_options` (
  `option_id` int(10) UNSIGNED NOT NULL,
  `question_id` int(10) UNSIGNED NOT NULL,
  `option_label` char(1) COLLATE utf8mb4_unicode_ci NOT NULL,
  `option_text` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `question_options`
--

INSERT INTO `question_options` (`option_id`, `question_id`, `option_label`, `option_text`, `is_correct`) VALUES
(1, 1, 'A', 'mysql_connect', 0),
(2, 1, 'B', 'PDO', 1),
(3, 1, 'C', 'fopen', 0),
(4, 1, 'D', 'curl', 0),
(5, 2, 'A', 'GET', 0),
(6, 2, 'B', 'POST', 1),
(7, 2, 'C', 'HEAD', 0),
(8, 2, 'D', 'TRACE', 0),
(9, 5, 'A', 'GROUP BY', 0),
(10, 5, 'B', 'ORDER BY', 0),
(11, 5, 'C', 'DISTINCT', 1),
(12, 5, 'D', 'LIMIT', 0),
(13, 7, 'A', '1NF', 0),
(14, 7, 'B', '2NF', 0),
(15, 7, 'C', '3NF', 1),
(16, 7, 'D', '0NF', 0),
(17, 8, 'A', 'SQL Injection', 1),
(18, 8, 'B', 'Phishing', 0),
(19, 8, 'C', 'DDoS', 0),
(20, 8, 'D', 'Sniffing', 0);

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `result_id` int(10) UNSIGNED NOT NULL,
  `attempt_id` int(10) UNSIGNED NOT NULL,
  `exam_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `total_marks` decimal(6,2) NOT NULL,
  `marks_obtained` decimal(6,2) NOT NULL DEFAULT 0.00,
  `percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `grade` char(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pass','fail','pending_marking') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_marking',
  `is_released` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `results`
--

INSERT INTO `results` (`result_id`, `attempt_id`, `exam_id`, `student_id`, `total_marks`, `marks_obtained`, `percentage`, `grade`, `status`, `is_released`, `created_at`) VALUES
(1, 1, 2, 1, '5.00', '1.00', '20.00', 'F', 'fail', 1, '2026-11-17 07:57:02'),
(3, 2, 1, 1, '10.00', '9.00', '90.00', 'A', 'pass', 1, '2026-11-17 08:28:24');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `registration_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gender` enum('Male','Female','Other') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `course_id` int(10) UNSIGNED NOT NULL,
  `year_of_study` tinyint(3) UNSIGNED NOT NULL,
  `semester` tinyint(3) UNSIGNED DEFAULT NULL,
  `academic_year` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `profile_photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pending_photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `user_id`, `registration_number`, `gender`, `course_id`, `year_of_study`, `semester`, `academic_year`, `profile_photo_path`, `pending_photo_path`, `registered_at`) VALUES
(1, 4, 'BIT/2023/001', 'Female', 1, 3, 1, '', '7f10fdc6bb8fcdfa49fd2185eb66462f.jpg', NULL, '2026-11-15 07:22:11'),
(2, 5, 'BIT/2023/002', 'Male', 1, 3, 1, '', NULL, NULL, '2026-11-15 07:22:11'),
(3, 6, 'BCS/2024/010', 'Female', 2, 2, 1, '2026/2027', NULL, NULL, '2026-11-15 07:22:11');

-- --------------------------------------------------------

--
-- Table structure for table `student_answers`
--

CREATE TABLE `student_answers` (
  `answer_id` int(10) UNSIGNED NOT NULL,
  `attempt_id` int(10) UNSIGNED NOT NULL,
  `question_id` int(10) UNSIGNED NOT NULL,
  `selected_option_id` int(10) UNSIGNED DEFAULT NULL,
  `answer_text` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_correct` tinyint(1) DEFAULT NULL,
  `marks_awarded` decimal(5,2) DEFAULT NULL,
  `saved_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_locked` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_answers`
--

INSERT INTO `student_answers` (`answer_id`, `attempt_id`, `question_id`, `selected_option_id`, `answer_text`, `is_correct`, `marks_awarded`, `saved_at`, `is_locked`) VALUES
(1, 1, 5, 10, NULL, 0, '0.00', '2026-11-17 07:57:02', 1),
(2, 1, 6, NULL, 'False', 1, '1.00', '2026-11-17 07:57:02', 1),
(3, 1, 7, 14, NULL, 0, '0.00', '2026-11-17 07:57:02', 1),
(4, 2, 1, 2, NULL, 1, '2.00', '2026-11-17 08:28:24', 1),
(5, 2, 2, 6, NULL, 1, '2.00', '2026-11-17 08:28:24', 1),
(6, 2, 3, NULL, 'False', 1, '1.00', '2026-11-17 08:28:24', 1),
(7, 2, 4, NULL, 'To prove to a webserver ', 1, '4.00', '2026-11-17 08:30:34', 1);

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `subject_id` int(10) UNSIGNED NOT NULL,
  `subject_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_id` int(10) UNSIGNED DEFAULT NULL,
  `year_of_study` tinyint(3) UNSIGNED DEFAULT NULL,
  `semester` tinyint(3) UNSIGNED DEFAULT NULL,
  `academic_year` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`subject_id`, `subject_code`, `subject_name`, `course_id`, `year_of_study`, `semester`, `academic_year`, `created_by`, `created_at`) VALUES
(1, 'BIT3101', 'Web Systems Development', 1, NULL, NULL, '', 2, '2026-11-15 07:22:11'),
(2, 'BIT3102', 'Database Systems', 1, NULL, NULL, '', 2, '2026-11-15 07:22:11'),
(3, 'BIT3103', 'Cybersecurity Fundamentals', 1, NULL, NULL, '', 3, '2026-11-15 07:22:11');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('default_pass_mark', '50', 'Default pass mark (%)'),
('grade_A', '80', 'Minimum % for grade A'),
('grade_B', '70', 'Minimum % for grade B'),
('grade_C', '60', 'Minimum % for grade C'),
('grade_D', '50', 'Minimum % for grade D'),
('recording_retention_days', '90', 'Days to retain exam recordings; 0 disables automatic cleanup'),
('session_timeout_minutes', '30', 'Idle session timeout'),
('site_name', 'Muteesa I Royal University Examination Portal', 'Display name');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','examiner','student') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `reset_token` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reset_expires` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `role`, `status`, `reset_token`, `reset_expires`, `last_login`, `created_at`) VALUES
(1, 'System Administrator', 'admin@oems.local', '$2y$10$DGxEDeE0TuM6NceDYCmP/uZYNshk1h7.T0YUMsKJE7xuf049/noXy', 'admin', 'active', NULL, NULL, '2026-11-17 13:16:02', '2026-11-15 07:22:11'),
(2, 'Dr. Grace Nakato', 'examiner@oems.local', '$2y$10$I49kadu0pZuuVfPCmbMv6u2gvz/P5lNDI7CvSNOi8aINS4f9HtFva', 'examiner', 'active', NULL, NULL, '2026-11-17 12:45:36', '2026-11-15 07:22:11'),
(3, 'Mr. Peter Ssemwogerere', 'examiner2@oems.local', '$2y$10$I49kadu0pZuuVfPCmbMv6u2gvz/P5lNDI7CvSNOi8aINS4f9HtFva', 'examiner', 'active', NULL, NULL, '2026-11-17 13:07:25', '2026-11-15 07:22:11'),
(4, 'Aisha Namutebi', 'student@oems.local', '$2y$10$ADwlqlH.09eGBPKvw1jvhe7NVHFX0WDi8JsAHyIHoPqp073MNFw4u', 'student', 'active', NULL, NULL, '2026-11-17 12:51:53', '2026-11-15 07:22:11'),
(5, 'Brian Kato', 'student2@oems.local', '$2y$10$I2YlfJBuFGELHboHG5865uWD.0d41J8R7qo0zpZUwWwzLfXxRCnWG', 'student', 'active', NULL, NULL, NULL, '2026-11-15 07:22:11'),
(6, 'Carol Atim', 'student3@oems.local', '$2y$10$rZqZtjU0PCSsorNeVBNTc.91cVqJ.xHs9A9f60vHLl/Mf.zhKPx0i', 'student', 'active', NULL, NULL, '2026-11-17 13:06:46', '2026-11-15 07:22:11');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_log_user` (`user_id`),
  ADD KEY `idx_log_date` (`created_at`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`course_id`),
  ADD UNIQUE KEY `course_code` (`course_code`);

--
-- Indexes for table `examinations`
--
ALTER TABLE `examinations`
  ADD PRIMARY KEY (`exam_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_exam_window` (`start_time`,`end_time`),
  ADD KEY `idx_exam_pub` (`is_published`);

--
-- Indexes for table `examination_assignments`
--
ALTER TABLE `examination_assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `idx_assign_exam` (`exam_id`);

--
-- Indexes for table `examination_questions`
--
ALTER TABLE `examination_questions`
  ADD PRIMARY KEY (`exam_id`,`question_id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `examiners`
--
ALTER TABLE `examiners`
  ADD PRIMARY KEY (`examiner_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `staff_number` (`staff_number`);

--
-- Indexes for table `exam_attempts`
--
ALTER TABLE `exam_attempts`
  ADD PRIMARY KEY (`attempt_id`),
  ADD UNIQUE KEY `uq_attempt` (`exam_id`,`student_id`,`attempt_number`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `idx_attempt_status` (`status`),
  ADD KEY `idx_attempt_version` (`version_id`);

--
-- Indexes for table `exam_versions`
--
ALTER TABLE `exam_versions`
  ADD PRIMARY KEY (`version_id`),
  ADD UNIQUE KEY `uq_exam_version` (`exam_id`,`version_label`),
  ADD KEY `idx_exam_versions_exam` (`exam_id`);

--
-- Indexes for table `exam_recordings`
--
ALTER TABLE `exam_recordings`
  ADD PRIMARY KEY (`recording_id`),
  ADD UNIQUE KEY `uq_attempt_recording_session` (`attempt_id`,`session_number`),
  ADD KEY `idx_recording_attempt` (`attempt_id`);

--
-- Indexes for table `exam_recording_chunks`
--
ALTER TABLE `exam_recording_chunks`
  ADD PRIMARY KEY (`chunk_id`),
  ADD UNIQUE KEY `uq_recording_chunk` (`recording_id`,`sequence_number`);

--
-- Indexes for table `exam_security_events`
--
ALTER TABLE `exam_security_events`
  ADD PRIMARY KEY (`event_id`),
  ADD KEY `idx_security_event_attempt` (`attempt_id`,`created_at`);

--
-- Indexes for table `manual_marks`
--
ALTER TABLE `manual_marks`
  ADD PRIMARY KEY (`manual_mark_id`),
  ADD UNIQUE KEY `answer_id` (`answer_id`),
  ADD KEY `examiner_user_id` (`examiner_user_id`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`question_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_q_subject` (`subject_id`),
  ADD KEY `idx_q_type` (`question_type`),
  ADD KEY `idx_q_diff` (`difficulty`);

--
-- Indexes for table `question_options`
--
ALTER TABLE `question_options`
  ADD PRIMARY KEY (`option_id`),
  ADD UNIQUE KEY `uq_q_label` (`question_id`,`option_label`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`result_id`),
  ADD UNIQUE KEY `attempt_id` (`attempt_id`),
  ADD KEY `idx_results_exam` (`exam_id`),
  ADD KEY `idx_results_student` (`student_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `registration_number` (`registration_number`),
  ADD KEY `idx_students_course` (`course_id`);

--
-- Indexes for table `student_answers`
--
ALTER TABLE `student_answers`
  ADD PRIMARY KEY (`answer_id`),
  ADD UNIQUE KEY `uq_attempt_question` (`attempt_id`,`question_id`),
  ADD KEY `question_id` (`question_id`),
  ADD KEY `selected_option_id` (`selected_option_id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`subject_id`),
  ADD UNIQUE KEY `subject_code` (`subject_code`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_subject_term` (`year_of_study`,`semester`,`academic_year`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_reset` (`reset_token`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `log_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=139;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `course_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `examinations`
--
ALTER TABLE `examinations`
  MODIFY `exam_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `exam_versions`
--
ALTER TABLE `exam_versions`
  MODIFY `version_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `examination_assignments`
--
ALTER TABLE `examination_assignments`
  MODIFY `assignment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `examiners`
--
ALTER TABLE `examiners`
  MODIFY `examiner_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `exam_attempts`
--
ALTER TABLE `exam_attempts`
  MODIFY `attempt_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `exam_recordings`
--
ALTER TABLE `exam_recordings`
  MODIFY `recording_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_recording_chunks`
--
ALTER TABLE `exam_recording_chunks`
  MODIFY `chunk_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_security_events`
--
ALTER TABLE `exam_security_events`
  MODIFY `event_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `manual_marks`
--
ALTER TABLE `manual_marks`
  MODIFY `manual_mark_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `question_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `question_options`
--
ALTER TABLE `question_options`
  MODIFY `option_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `result_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `student_answers`
--
ALTER TABLE `student_answers`
  MODIFY `answer_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `subject_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `examinations`
--
ALTER TABLE `examinations`
  ADD CONSTRAINT `examinations_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`),
  ADD CONSTRAINT `examinations_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `examination_assignments`
--
ALTER TABLE `examination_assignments`
  ADD CONSTRAINT `examination_assignments_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `examinations` (`exam_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `examination_assignments_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `examination_assignments_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;

--
-- Constraints for table `examination_questions`
--
ALTER TABLE `examination_questions`
  ADD CONSTRAINT `examination_questions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `examinations` (`exam_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `examination_questions_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `questions` (`question_id`) ON DELETE CASCADE;

--
-- Constraints for table `examiners`
--
ALTER TABLE `examiners`
  ADD CONSTRAINT `examiners_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_attempts`
--
ALTER TABLE `exam_attempts`
  ADD CONSTRAINT `exam_attempts_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `examinations` (`exam_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_attempts_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_attempts_ibfk_3` FOREIGN KEY (`version_id`) REFERENCES `exam_versions` (`version_id`) ON DELETE SET NULL;

--
-- Constraints for table `exam_versions`
--
ALTER TABLE `exam_versions`
  ADD CONSTRAINT `exam_versions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `examinations` (`exam_id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_recordings`
--
ALTER TABLE `exam_recordings`
  ADD CONSTRAINT `exam_recordings_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts` (`attempt_id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_recording_chunks`
--
ALTER TABLE `exam_recording_chunks`
  ADD CONSTRAINT `exam_recording_chunks_ibfk_1` FOREIGN KEY (`recording_id`) REFERENCES `exam_recordings` (`recording_id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_security_events`
--
ALTER TABLE `exam_security_events`
  ADD CONSTRAINT `exam_security_events_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts` (`attempt_id`) ON DELETE CASCADE;

--
-- Constraints for table `manual_marks`
--
ALTER TABLE `manual_marks`
  ADD CONSTRAINT `manual_marks_ibfk_1` FOREIGN KEY (`answer_id`) REFERENCES `student_answers` (`answer_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `manual_marks_ibfk_2` FOREIGN KEY (`examiner_user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `questions_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `question_options`
--
ALTER TABLE `question_options`
  ADD CONSTRAINT `question_options_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `questions` (`question_id`) ON DELETE CASCADE;

--
-- Constraints for table `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `results_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts` (`attempt_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `results_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `examinations` (`exam_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `results_ibfk_3` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`);

--
-- Constraints for table `student_answers`
--
ALTER TABLE `student_answers`
  ADD CONSTRAINT `student_answers_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts` (`attempt_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_answers_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `questions` (`question_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_answers_ibfk_3` FOREIGN KEY (`selected_option_id`) REFERENCES `question_options` (`option_id`) ON DELETE SET NULL;

--
-- Constraints for table `subjects`
--
ALTER TABLE `subjects`
  ADD CONSTRAINT `subjects_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subjects_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
