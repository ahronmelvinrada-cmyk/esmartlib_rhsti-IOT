-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 23, 2026 at 02:12 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `database`
--

-- --------------------------------------------------------

--
-- Table structure for table `account_email_verifications`
--

CREATE TABLE `account_email_verifications` (
  `user_id` int(11) NOT NULL,
  `email` varchar(254) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `time_in` datetime NOT NULL,
  `time_out` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `time_in`, `time_out`) VALUES
(2, 1, '2026-10-28 13:32:47', '2026-10-28 18:10:36'),
(3, 1, '2026-11-03 17:07:36', NULL),
(4, 1, '2026-11-18 16:23:35', '2026-11-18 16:24:38');

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `accession_no` varchar(30) NOT NULL,
  `title` varchar(200) NOT NULL,
  `author` varchar(120) DEFAULT NULL,
  `publisher` varchar(120) DEFAULT NULL,
  `category` varchar(60) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `available` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `book_requests`
--

CREATE TABLE `book_requests` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `message` varchar(500) NOT NULL DEFAULT '',
  `admin_reply` varchar(500) DEFAULT NULL,
  `status` enum('pending','approved','declined','cancelled','fulfilled') NOT NULL DEFAULT 'pending',
  `requested_at` datetime NOT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `replied_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `book_requests`
--

INSERT INTO `book_requests` (`id`, `student_id`, `book_id`, `message`, `admin_reply`, `status`, `requested_at`, `reviewed_at`, `reviewed_by`, `replied_at`, `replied_by`) VALUES
(1, 1, 37, '', 'ayaw ko', 'approved', '2026-11-05 19:55:21', '2026-11-05 20:03:14', 1, '2026-11-05 20:03:14', 1);

-- --------------------------------------------------------

--
-- Table structure for table `borrowings`
--

CREATE TABLE `borrowings` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `book_id` int(11) NOT NULL,
  `borrowed_at` datetime NOT NULL,
  `due_date` date DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_conversations`
--

CREATE TABLE `chat_conversations` (
  `id` int(11) NOT NULL,
  `user_one` int(11) NOT NULL,
  `user_two` int(11) NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_conversations`
--

INSERT INTO `chat_conversations` (`id`, `user_one`, `user_two`, `created_at`) VALUES
(1, 1, 3, '2026-11-05 20:05:06'),
(2, 1, 2, '2026-11-05 20:05:57'),
(3, 1, 7, '2026-11-05 20:06:06');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` bigint(20) NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` datetime NOT NULL,
  `read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `conversation_id`, `sender_id`, `message`, `created_at`, `read_at`) VALUES
(1, 1, 1, 'JCBSVJHVSAC', '2026-11-05 20:08:39', '2026-11-05 20:09:03'),
(2, 1, 1, 'VDHASAHYVCSAC', '2026-11-05 20:08:41', '2026-11-05 20:09:03'),
(3, 1, 1, 'BDAVDAYASD', '2026-11-05 20:08:42', '2026-11-05 20:09:03');

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

CREATE TABLE `email_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `recipient_type` enum('student','teacher','manual') NOT NULL DEFAULT 'manual',
  `recipient_id` int(11) DEFAULT NULL,
  `recipient_email` varchar(254) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `email_type` varchar(40) NOT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `response_text` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `email_logs`
--

INSERT INTO `email_logs` (`id`, `recipient_type`, `recipient_id`, `recipient_email`, `subject`, `email_type`, `success`, `response_text`, `created_at`) VALUES
(1, 'manual', NULL, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 0, 'SMTP Error: Could not authenticate.', '2026-11-18 10:51:07'),
(2, 'manual', NULL, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 0, 'SMTP Error: Could not authenticate.', '2026-11-18 10:57:38'),
(3, 'manual', NULL, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 0, 'SMTP Error: Could not authenticate.', '2026-11-18 11:00:18'),
(4, 'manual', NULL, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 0, 'SMTP Error: Could not authenticate.', '2026-11-18 11:04:45'),
(5, 'manual', NULL, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 0, 'SMTP Error: Could not authenticate.', '2026-11-18 11:18:14'),
(6, 'manual', NULL, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 0, 'SMTP Error: Could not authenticate.', '2026-11-18 11:25:13'),
(7, 'manual', NULL, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 0, 'SMTP Error: Could not authenticate.', '2026-11-18 11:25:18'),
(8, 'manual', NULL, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 0, 'SMTP Error: Could not authenticate.', '2026-11-18 11:28:24'),
(9, 'manual', NULL, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 0, 'SMTP Error: Could not authenticate.', '2026-11-18 11:30:37'),
(10, 'manual', NULL, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 0, 'SMTP Error: Could not authenticate.', '2026-11-18 11:39:05'),
(11, 'manual', NULL, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 1, 'Accepted by Brevo SMTP.', '2026-11-18 11:45:45'),
(12, 'manual', NULL, 'karenclaireasis6@gmail.com', 'ESMARTLIB - Test Email', 'smtp_test', 1, 'Accepted by Brevo SMTP.', '2026-11-18 12:37:18'),
(13, 'student', 1, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Book Borrowing Confirmation', 'borrow_notification', 1, 'Accepted by Brevo SMTP.', '2026-11-18 12:38:42'),
(14, 'manual', NULL, 'karenclaireasis@mabinicolleges.edu.ph', 'ESMARTLIB - Test Email', 'smtp_test', 1, 'Accepted by Brevo SMTP.', '2026-11-18 12:41:45'),
(15, 'student', 1, 'ahronmelvinrada@mabinicolleges.edu.ph', 'ESMARTLIB - Book Return Confirmation', 'return_notification', 1, 'Accepted by Brevo SMTP.', '2026-11-18 12:43:01'),
(16, 'student', 1, 'ahronrada737@gmail.com', 'ESMARTLIB - Book Borrowing Confirmation', 'borrow_notification', 1, 'Accepted by Brevo SMTP.', '2026-11-18 16:25:29');

-- --------------------------------------------------------

--
-- Table structure for table `email_reminder_logs`
--

CREATE TABLE `email_reminder_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `borrowing_id` int(11) NOT NULL,
  `reminder_type` enum('due_tomorrow','due_today','overdue') NOT NULL,
  `reminder_date` date NOT NULL,
  `email_log_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `username` varchar(100) NOT NULL,
  `tried_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `offline_sync_operations`
--

CREATE TABLE `offline_sync_operations` (
  `op_id` char(36) NOT NULL,
  `actor_user_id` int(11) NOT NULL,
  `operation_type` varchar(24) NOT NULL,
  `status` varchar(16) NOT NULL,
  `result_json` mediumtext DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_codes`
--

CREATE TABLE `password_reset_codes` (
  `user_id` int(11) NOT NULL,
  `code_hash` varchar(255) DEFAULT NULL,
  `requested_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `k` varchar(64) NOT NULL,
  `v` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`k`, `v`) VALUES
('library_name', 'SCAN GO'),
('loan_days', '3'),
('max_loans', '3'),
('schema:ensure_book_request_schema:2026-11-optimized', '1'),
('schema:ensure_chat_schema:2026-11-optimized', '1'),
('schema:ensure_recovery_schema:2026-11-optimized', '1'),
('schema:ensure_student_account_status_schema:2026-11-optimized', '1'),
('schema:ensure_teacher_schema:2026-11-optimized', '1'),
('schema:ensure_user_email_schema:2026-11-optimized', '1'),
('school_name', 'RHSTI Library');

-- --------------------------------------------------------

--
-- Table structure for table `sms_logs`
--

CREATE TABLE `sms_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `recipient_type` enum('student','teacher','manual') NOT NULL DEFAULT 'manual',
  `recipient_id` int(11) DEFAULT NULL,
  `mobile_number` varchar(20) NOT NULL,
  `message` text NOT NULL,
  `sms_type` varchar(40) NOT NULL,
  `provider_message_id` varchar(80) DEFAULT NULL,
  `provider_status` varchar(40) DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `response_text` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sms_reminder_logs`
--

CREATE TABLE `sms_reminder_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `borrowing_id` int(11) NOT NULL,
  `reminder_type` enum('due_tomorrow','due_today','overdue') NOT NULL,
  `reminder_date` date NOT NULL,
  `sms_log_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `student_no` varchar(30) NOT NULL,
  `name` varchar(120) NOT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `track` varchar(60) DEFAULT NULL,
  `strand` varchar(60) DEFAULT NULL,
  `grade` varchar(10) DEFAULT NULL,
  `section` varchar(30) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `account_active` tinyint(1) NOT NULL DEFAULT 1,
  `mobile_number` varchar(20) DEFAULT NULL,
  `email` varchar(254) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_no`, `name`, `gender`, `track`, `strand`, `grade`, `section`, `photo`, `account_active`, `mobile_number`, `email`) VALUES
(1, '230630', 'Ahron Melvin Rada', 'Male', 'academic', 'css', '12', 'persistent', 'uploads/students/s1_1792993896.jpg', 1, NULL, 'ahronrada737@gmail.com');

-- --------------------------------------------------------

--
-- Table structure for table `student_login_locks`
--

CREATE TABLE `student_login_locks` (
  `student_id` int(11) NOT NULL,
  `failed_attempts` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_login_locks`
--

INSERT INTO `student_login_locks` (`student_id`, `failed_attempts`, `locked_until`) VALUES
(1, 0, NULL),
(92, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `teacher_no` varchar(30) NOT NULL,
  `name` varchar(120) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `account_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `mobile_number` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','librarian','student','teacher') DEFAULT 'librarian',
  `student_id` int(11) DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `must_change` tinyint(1) NOT NULL DEFAULT 0,
  `email` varchar(254) DEFAULT NULL,
  `email_verified_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `student_id`, `teacher_id`, `must_change`, `email`, `email_verified_at`) VALUES
(1, 'ahronmelvinrada', '$2y$12$DY0WRlVZ/oHNtcvDZanmHO3GuvXBfW1Kpo/gVUehabxw1jIGe34y2', 'librarian', NULL, NULL, 0, NULL, NULL),
(2, 'ivyjanebocoron', '$2y$12$Q8tQ.mAjK8/WtnWJtysYGeMwbQVLs.nOaGlJtmNShfpWmfjjPG1he', 'librarian', NULL, NULL, 0, NULL, NULL),
(3, '230630', '$2y$10$bwqMQvg6S5gP2capg0uhG.Hg3.Pyx4tzjR6ITV.QD9z/2iGUItIFm', 'student', 1, NULL, 0, 'ahronrada737@gmail.com', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `account_email_verifications`
--
ALTER TABLE `account_email_verifications`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `accession_no` (`accession_no`);

--
-- Indexes for table `book_requests`
--
ALTER TABLE `book_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `k_student_status` (`student_id`,`status`),
  ADD KEY `k_book_status` (`book_id`,`status`),
  ADD KEY `k_requested_at` (`requested_at`);

--
-- Indexes for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_chat_pair` (`user_one`,`user_two`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `k_chat_messages` (`conversation_id`,`id`),
  ADD KEY `k_chat_unread` (`conversation_id`,`sender_id`,`read_at`);

--
-- Indexes for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `k_email_created` (`created_at`),
  ADD KEY `k_email_recipient` (`recipient_type`,`recipient_id`);

--
-- Indexes for table `email_reminder_logs`
--
ALTER TABLE `email_reminder_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_loan_email_reminder` (`borrowing_id`,`reminder_type`,`reminder_date`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `k_ip_user` (`ip`,`username`,`tried_at`);

--
-- Indexes for table `offline_sync_operations`
--
ALTER TABLE `offline_sync_operations`
  ADD PRIMARY KEY (`op_id`),
  ADD KEY `k_actor_created` (`actor_user_id`,`created_at`);

--
-- Indexes for table `password_reset_codes`
--
ALTER TABLE `password_reset_codes`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`k`);

--
-- Indexes for table `sms_logs`
--
ALTER TABLE `sms_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `k_sms_created` (`created_at`),
  ADD KEY `k_sms_recipient` (`recipient_type`,`recipient_id`);

--
-- Indexes for table `sms_reminder_logs`
--
ALTER TABLE `sms_reminder_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_loan_reminder` (`borrowing_id`,`reminder_type`,`reminder_date`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_no` (`student_no`);

--
-- Indexes for table `student_login_locks`
--
ALTER TABLE `student_login_locks`
  ADD PRIMARY KEY (`student_id`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `teacher_no` (`teacher_no`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `users_email` (`email`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `book_requests`
--
ALTER TABLE `book_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `borrowings`
--
ALTER TABLE `borrowings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `email_reminder_logs`
--
ALTER TABLE `email_reminder_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `sms_logs`
--
ALTER TABLE `sms_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sms_reminder_logs`
--
ALTER TABLE `sms_reminder_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=93;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);

--
-- Constraints for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD CONSTRAINT `borrowings_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  ADD CONSTRAINT `borrowings_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`),
  ADD CONSTRAINT `borrowings_ibfk_3` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
