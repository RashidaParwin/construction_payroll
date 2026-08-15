-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 12, 2026 at 02:00 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `construction_payroll_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `advances`
--

CREATE TABLE `advances` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `request_date` date NOT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `action_by` int(11) DEFAULT NULL,
  `action_date` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `advances`
--

INSERT INTO `advances` (`id`, `employee_id`, `amount`, `request_date`, `status`, `action_by`, `action_date`, `created_at`) VALUES
(1, 1, 10000.00, '2026-07-03', 'Approved', 1, '2026-07-07 09:03:02', '2026-07-07 08:00:08');

-- --------------------------------------------------------

--
-- Table structure for table `allowances`
--

CREATE TABLE `allowances` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `type` enum('Transport Allowance','Food Allowance','Housing Allowance','Travel Allowance') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `month` varchar(7) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `allowances`
--

INSERT INTO `allowances` (`id`, `employee_id`, `type`, `amount`, `month`, `created_at`) VALUES
(1, 1, 'Transport Allowance', 5000.00, '2026-07', '2026-07-07 08:00:08'),
(2, 1, 'Food Allowance', 3000.00, '2026-07', '2026-07-07 08:00:08');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `status` enum('Present','Absent','Leave','Half Day') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_late` tinyint(1) DEFAULT 0,
  `late_fine` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `employee_id`, `date`, `check_in`, `check_out`, `status`, `created_at`, `is_late`, `late_fine`) VALUES
(11, 1, '2026-07-01', '08:15:00', '17:00:00', 'Present', '2026-07-08 15:44:34', 1, 500.00),
(12, 1, '2026-07-02', '08:30:00', '17:00:00', 'Present', '2026-07-08 15:44:35', 1, 500.00),
(13, 1, '2026-07-03', '08:45:00', '17:00:00', 'Present', '2026-07-08 15:44:35', 1, 500.00),
(14, 1, '2026-07-04', '08:45:00', '17:00:00', 'Present', '2026-07-08 15:44:35', 1, 500.00),
(15, 1, '2026-07-05', '08:45:00', '17:00:00', 'Present', '2026-07-08 15:44:35', 1, 500.00),
(16, 1, '2026-07-06', '08:45:00', '17:00:00', 'Present', '2026-07-08 15:44:35', 1, 500.00),
(17, 1, '2026-07-07', '08:45:00', '17:00:00', 'Present', '2026-07-08 15:44:35', 1, 500.00),
(18, 1, '2026-07-08', '08:45:00', '17:00:00', 'Present', '2026-07-08 15:44:35', 1, 500.00),
(19, 1, '2026-07-09', '08:45:00', '17:00:00', 'Present', '2026-07-08 15:44:35', 1, 500.00),
(20, 1, '2026-07-10', '08:45:00', '17:00:00', 'Present', '2026-07-08 15:44:35', 1, 500.00);

-- --------------------------------------------------------

--
-- Table structure for table `chatbot_intents`
--

CREATE TABLE `chatbot_intents` (
  `id` int(11) NOT NULL,
  `intent_name` varchar(100) NOT NULL,
  `keywords` text NOT NULL,
  `response_text` text NOT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chatbot_intents`
--

INSERT INTO `chatbot_intents` (`id`, `intent_name`, `keywords`, `response_text`, `status`, `created_at`) VALUES
(1, 'greeting', 'hi, hello, hey, greetings, good morning, good afternoon, good evening, bot', 'Hello! I am your ConstruPay HR Assistant. How can I help you today? You can ask me about your salary, attendance, leaves, or salary advance status.', 'Active', '2026-07-09 08:47:30'),
(2, 'attendance_query', 'attendance, present, worked, work, days, check in, check out, hours, late, lateness, work days', 'Checking your attendance records...', 'Active', '2026-07-09 08:47:30'),
(3, 'leave_query', 'leave, leaves, balance, annual, casual, medical, vacation, holiday, pending leave, leave status', 'Checking your leave status...', 'Active', '2026-07-09 08:47:30'),
(4, 'payroll_query', 'salary, wages, basic, pay, payment, gross, overtime, OT, bonus, allowance, monthly pay, daily rate, rate', 'Checking your payroll details...', 'Active', '2026-07-09 08:47:30'),
(5, 'advance_query', 'advance, loan, borrow, request status, advance balance, outstanding, advance request', 'Checking your salary advance details...', 'Active', '2026-07-09 08:47:30'),
(6, 'payslip_query', 'payslip, slip, download, pdf, statement, payslips, download payslip, view payslip', 'Fetching your payslips link...', 'Active', '2026-07-09 08:47:30'),
(7, 'help_apply_leave', 'how to apply leave, request leave, take leave, apply for leave, take off, apply leave', 'To apply for leave: Go to **Leave Requests** in your portal sidebar, click **Request Leave**, select dates and type, and submit. Your manager will review it.', 'Active', '2026-07-09 08:47:30'),
(8, 'help_request_advance', 'how to request advance, request loan, ask for advance, borrow money, get advance, request advance', 'To request a salary advance: Click **Salary Advances** in your portal sidebar, fill out the request form with the amount and reason, and click submit. HR will review it.', 'Active', '2026-07-09 08:47:30'),
(9, 'help_ot_calculation', 'how is overtime calculated, overtime calculation, calculate OT, OT rate, calculate overtime', 'Overtime is calculated dynamically. For permanent staff: `Hourly rate = (Basic Salary / 200) * Department OT Multiplier`. For daily labourers, overtime is calculated based on site hours worked beyond the standard 8-hour shift.', 'Active', '2026-07-09 08:47:30'),
(10, 'help_deductions', 'how are deductions calculated, deductions, epf, ETF, tax, late fine, late deduction, fines', 'Deductions include: EPF (8% of basic salary) and any approved advance salary recovery. Late arrival fines are also deducted (capped at 5% of basic salary for staff, and calculated hourly for daily labourers).', 'Active', '2026-07-09 08:47:30');

-- --------------------------------------------------------

--
-- Table structure for table `chatbot_logs`
--

CREATE TABLE `chatbot_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_message` text NOT NULL,
  `bot_response` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chatbot_logs`
--

INSERT INTO `chatbot_logs` (`id`, `user_id`, `user_message`, `bot_response`, `created_at`) VALUES
(1, 4, 'wht is my salry', 'I\'m sorry, I couldn\'t quite understand that. You can ask me questions like \'What is my salary?\', \'Show my attendance\', \'Check my leave balance\', or \'Outstanding advance salary\'.', '2026-07-09 09:16:38'),
(2, 4, 'balance', 'Leaves and formal leave balances are only applicable to monthly permanent employees. Daily wage labourers are paid directly based on working attendance sheets.', '2026-07-09 09:16:51'),
(3, 4, 'check my leave balance', 'Leaves and formal leave balances are only applicable to monthly permanent employees. Daily wage labourers are paid directly based on working attendance sheets.', '2026-07-09 09:17:19'),
(4, 4, 'leave balances', 'Leaves and formal leave balances are only applicable to monthly permanent employees. Daily wage labourers are paid directly based on working attendance sheets.', '2026-07-09 09:18:52'),
(5, 4, 'salary advances', 'Your wage rate setup details:\n• **Daily Wage Rate**: Rs. 3,000.00\n• **Assigned Project**: Site Alpha - City Center Plaza\n\nNo processed monthly wage records found yet.', '2026-07-09 09:19:02'),
(6, 3, 'salary advance', 'Your salary setup details:\n• **Basic Monthly Salary**: Rs. 75,000.00\n\n**Last Processed Pay Slip (2026-07)**:\n• Basic Pay: Rs. 75,000.00\n• Overtime Earnings: Rs. 500.00\n• Allowances/Bonuses: Rs. 8,000.00\n• Late Fine Deductions: Rs. 0.00\n• EPF & Other Deductions: Rs. 16,000.00\n• **Net Salary Paid**: **Rs. 67,500.00**\n', '2026-07-09 09:22:24'),
(7, 3, 'leave balance', 'Your current leave summary:\n• **Annual Entitlement**: 14 days\n• **Approved Leaves taken**: 1 days\n• **Available Leave Balance**: **13 days**\n', '2026-07-09 09:22:53'),
(8, 3, 'pasyslip', 'I\'m sorry, I couldn\'t quite understand that. You can ask me questions like \'What is my salary?\', \'Show my attendance\', \'Check my leave balance\', or \'Outstanding advance salary\'.', '2026-07-09 09:27:29'),
(9, 3, 'payslip', 'Your latest payslip for **July 2026** is ready. You can download the PDF statement here: <a href=\'/construction_payroll/hr/payroll/index.php?pdf_id=1\' target=\'_blank\' class=\'btn btn-sm btn-danger mt-1\'><i class=\'fas fa-file-pdf me-1\'></i>Download PDF Payslip</a>', '2026-07-09 09:27:35'),
(10, 3, 'payslip', 'Your latest payslip for **July 2026** is ready. You can download the PDF statement here: <a href=\'/construction_payroll/hr/payroll/index.php?pdf_id=1\' target=\'_blank\' class=\'btn btn-sm btn-danger mt-1\'><i class=\'fas fa-file-pdf me-1\'></i>Download PDF Payslip</a>', '2026-07-09 09:27:56'),
(11, 3, 'payslip', 'Your latest payslip for **July 2026** is ready. Click below to download your PDF payslip: <a href=\'/construction_payroll/controllers/download_payslip.php?id=1\' class=\'btn btn-sm btn-danger mt-1\'><i class=\'fas fa-file-pdf me-1\'></i>Download PDF Payslip</a>', '2026-07-09 09:40:56');

-- --------------------------------------------------------

--
-- Table structure for table `deductions`
--

CREATE TABLE `deductions` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `type` enum('EPF','Loan','Advance Salary','Other') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `month` varchar(7) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deductions`
--

INSERT INTO `deductions` (`id`, `employee_id`, `type`, `amount`, `month`, `created_at`) VALUES
(1, 1, 'EPF', 6000.00, '2026-07', '2026-07-07 08:00:08'),
(2, 1, 'Advance Salary', 10000.00, '2026-07', '2026-07-07 09:03:02');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `department_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `ot_multiplier` decimal(3,2) DEFAULT 1.50,
  `work_start_time` time DEFAULT '08:30:00',
  `late_fine` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `department_name`, `description`, `created_at`, `ot_multiplier`, `work_start_time`, `late_fine`) VALUES
(1, 'Engineering', 'Engineering designs, site management, and technical supervision', '2026-07-07 08:00:06', 1.50, '08:00:00', 500.00),
(2, 'Finance', 'Financial management, bookkeeping, and budget tracking', '2026-07-07 08:00:06', 1.20, '08:30:00', 0.00),
(3, 'Construction', 'On-site construction labor and operational execution', '2026-07-07 08:00:06', 2.00, '08:30:00', 0.00),
(4, 'Electrical', 'Electrical wiring, grid setups, and system installationss', '2026-07-07 08:00:06', 1.75, '08:30:00', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `employee_id` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `NIC` varchar(20) NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `date_of_birth` date NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `department_id` int(11) NOT NULL,
  `position` varchar(100) NOT NULL,
  `join_date` date NOT NULL,
  `basic_salary` decimal(12,2) NOT NULL,
  `bank_account` varchar(50) NOT NULL,
  `status` enum('Active','Inactive','Suspended') DEFAULT 'Active',
  `photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `user_id`, `employee_id`, `name`, `NIC`, `gender`, `date_of_birth`, `phone`, `email`, `address`, `department_id`, `position`, `join_date`, `basic_salary`, `bank_account`, `status`, `photo`, `created_at`) VALUES
(1, 3, 'EMP001', 'Ruslan', '200109103433', 'Male', '2001-03-31', '0755490341', 'ruslan@gmail.com', 'Main Street, Mutur', 1, 'Site Engineer', '2026-02-01', 75000.00, '123-456789-001', 'Active', NULL, '2026-07-07 08:00:07');

-- --------------------------------------------------------

--
-- Table structure for table `labourers`
--

CREATE TABLE `labourers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `labour_id` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `NIC` varchar(20) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `job_type` enum('Mason','Carpenter','Electrician','Helper') NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `assigned_project_id` int(11) DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `labourers`
--

INSERT INTO `labourers` (`id`, `user_id`, `labour_id`, `name`, `NIC`, `phone`, `job_type`, `daily_rate`, `assigned_project_id`, `status`, `created_at`) VALUES
(1, 4, 'LAB001', 'Farwin', '200109103433', '+94777654321', 'Carpenter', 3000.00, 1, 'Active', '2026-07-07 08:00:07');

-- --------------------------------------------------------

--
-- Table structure for table `labour_attendance`
--

CREATE TABLE `labour_attendance` (
  `id` int(11) NOT NULL,
  `labour_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `status` enum('Present','Absent') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `is_late` tinyint(1) DEFAULT 0,
  `late_fine` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `labour_attendance`
--

INSERT INTO `labour_attendance` (`id`, `labour_id`, `date`, `status`, `created_at`, `check_in`, `check_out`, `is_late`, `late_fine`) VALUES
(1, 1, '2026-07-01', 'Present', '2026-07-07 08:00:08', NULL, NULL, 0, 0.00),
(2, 1, '2026-07-02', 'Present', '2026-07-07 08:00:08', NULL, NULL, 0, 0.00),
(3, 1, '2026-07-03', 'Present', '2026-07-07 08:00:08', NULL, NULL, 0, 0.00),
(4, 1, '2026-07-04', 'Absent', '2026-07-07 08:00:08', NULL, NULL, 0, 0.00),
(5, 1, '2026-07-05', 'Present', '2026-07-07 08:00:08', NULL, NULL, 0, 0.00),
(6, 1, '2026-07-06', 'Present', '2026-07-07 08:00:08', NULL, NULL, 0, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `labour_payments`
--

CREATE TABLE `labour_payments` (
  `id` int(11) NOT NULL,
  `labour_id` int(11) NOT NULL,
  `month` varchar(7) NOT NULL,
  `working_days` int(11) NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `overtime` decimal(10,2) DEFAULT 0.00,
  `total_payment` decimal(12,2) NOT NULL,
  `status` enum('Pending','Paid') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `late_fine` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leaves`
--

CREATE TABLE `leaves` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `leave_type` varchar(50) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text NOT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `action_by` int(11) DEFAULT NULL,
  `action_date` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leaves`
--

INSERT INTO `leaves` (`id`, `employee_id`, `leave_type`, `start_date`, `end_date`, `reason`, `status`, `action_by`, `action_date`, `created_at`) VALUES
(1, 1, 'Casual', '2026-07-04', '2026-07-04', 'Family event', 'Approved', NULL, NULL, '2026-07-07 08:00:08');

-- --------------------------------------------------------

--
-- Table structure for table `overtime`
--

CREATE TABLE `overtime` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `hours` decimal(4,2) NOT NULL,
  `rate` decimal(10,2) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `overtime`
--

INSERT INTO `overtime` (`id`, `employee_id`, `date`, `hours`, `rate`, `amount`, `created_at`) VALUES
(1, 1, '2026-07-07', 5.00, 100.00, 500.00, '2026-07-07 09:02:21');

-- --------------------------------------------------------

--
-- Table structure for table `payroll`
--

CREATE TABLE `payroll` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `month` varchar(7) NOT NULL,
  `basic_salary` decimal(12,2) NOT NULL,
  `overtime` decimal(10,2) DEFAULT 0.00,
  `allowance` decimal(10,2) DEFAULT 0.00,
  `deduction` decimal(10,2) DEFAULT 0.00,
  `bonus` decimal(10,2) DEFAULT 0.00,
  `epf` decimal(10,2) DEFAULT 0.00,
  `net_salary` decimal(12,2) NOT NULL,
  `status` enum('Pending','Paid') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `late_fine` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll`
--

INSERT INTO `payroll` (`id`, `employee_id`, `month`, `basic_salary`, `overtime`, `allowance`, `deduction`, `bonus`, `epf`, `net_salary`, `status`, `created_at`, `late_fine`) VALUES
(1, 1, '2026-07', 75000.00, 500.00, 8000.00, 16000.00, 0.00, 6000.00, 67500.00, 'Pending', '2026-07-07 09:08:14', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `project_name` varchar(150) NOT NULL,
  `location` varchar(255) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('Active','Completed','Pending') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `projects`
--

INSERT INTO `projects` (`id`, `project_name`, `location`, `start_date`, `end_date`, `status`, `created_at`) VALUES
(1, 'Site Alpha - City Center Plaza', 'Colombo 03', '2026-01-15', '2026-12-31', 'Active', '2026-07-07 08:00:07'),
(2, 'Site Beta - Coastal Resort', 'Galle Face', '2026-03-01', '2027-02-28', 'Active', '2026-07-07 08:00:07'),
(3, 'City Mall Renovation', 'Kandy Road, Colombo', '2025-06-10', '2026-05-30', 'Completed', '2026-07-07 08:00:07'),
(4, 'Metro Bridge Extension', 'Outer Circular Highway', '2026-09-01', NULL, 'Pending', '2026-07-07 08:00:07');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin','HR Manager','Employee','Labourer') NOT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'System Admin', 'admin@gmail.com', '$2y$10$yMvYkf5kW2PRuTR7Htw5fe6pFEF8tNYZvt4OaPEmedaa0IquG0Rji', 'Admin', 'Active', '2026-07-07 08:00:06'),
(2, 'HR Manager', 'hr@gmail.com', '$2y$10$f3QKtEu2YlUqrNQL1a002e4hUOj5hgRwD.dFbdTY3UXDbGXJv3OkK', 'HR Manager', 'Active', '2026-07-07 08:00:06'),
(3, 'Ruslan', 'ruslan@gmail.com', '$2y$10$pVYGruOgaQK19cXNEPHOH.K2xC4W7JcOC0TkLBSRcWYiv975SfbPy', 'Employee', 'Active', '2026-07-07 08:00:07'),
(4, 'Farwin', 'farwin@gmail.com', '$2y$10$ZYNY1Wrb9i1VGXM/I7KUie0mCRiparo2YQSP3I/iJphdjqMws5/Ei', 'Labourer', 'Active', '2026-07-07 08:00:07');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advances`
--
ALTER TABLE `advances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `action_by` (`action_by`);

--
-- Indexes for table `allowances`
--
ALTER TABLE `allowances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_date` (`employee_id`,`date`);

--
-- Indexes for table `chatbot_intents`
--
ALTER TABLE `chatbot_intents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `intent_name` (`intent_name`);

--
-- Indexes for table `chatbot_logs`
--
ALTER TABLE `chatbot_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `deductions`
--
ALTER TABLE `deductions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `department_name` (`department_name`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD UNIQUE KEY `NIC` (`NIC`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `labourers`
--
ALTER TABLE `labourers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `labour_id` (`labour_id`),
  ADD UNIQUE KEY `NIC` (`NIC`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `assigned_project_id` (`assigned_project_id`);

--
-- Indexes for table `labour_attendance`
--
ALTER TABLE `labour_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_labour_date` (`labour_id`,`date`);

--
-- Indexes for table `labour_payments`
--
ALTER TABLE `labour_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_labour_payment_month` (`labour_id`,`month`);

--
-- Indexes for table `leaves`
--
ALTER TABLE `leaves`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `action_by` (`action_by`);

--
-- Indexes for table `overtime`
--
ALTER TABLE `overtime`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `payroll`
--
ALTER TABLE `payroll`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_payroll_month` (`employee_id`,`month`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `advances`
--
ALTER TABLE `advances`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `allowances`
--
ALTER TABLE `allowances`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `chatbot_intents`
--
ALTER TABLE `chatbot_intents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `chatbot_logs`
--
ALTER TABLE `chatbot_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `deductions`
--
ALTER TABLE `deductions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `labourers`
--
ALTER TABLE `labourers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `labour_attendance`
--
ALTER TABLE `labour_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `labour_payments`
--
ALTER TABLE `labour_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leaves`
--
ALTER TABLE `leaves`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `overtime`
--
ALTER TABLE `overtime`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payroll`
--
ALTER TABLE `payroll`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `advances`
--
ALTER TABLE `advances`
  ADD CONSTRAINT `advances_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `advances_ibfk_2` FOREIGN KEY (`action_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `allowances`
--
ALTER TABLE `allowances`
  ADD CONSTRAINT `allowances_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `chatbot_logs`
--
ALTER TABLE `chatbot_logs`
  ADD CONSTRAINT `chatbot_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `deductions`
--
ALTER TABLE `deductions`
  ADD CONSTRAINT `deductions_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employees_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);

--
-- Constraints for table `labourers`
--
ALTER TABLE `labourers`
  ADD CONSTRAINT `labourers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `labourers_ibfk_2` FOREIGN KEY (`assigned_project_id`) REFERENCES `projects` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `labour_attendance`
--
ALTER TABLE `labour_attendance`
  ADD CONSTRAINT `labour_attendance_ibfk_1` FOREIGN KEY (`labour_id`) REFERENCES `labourers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `labour_payments`
--
ALTER TABLE `labour_payments`
  ADD CONSTRAINT `labour_payments_ibfk_1` FOREIGN KEY (`labour_id`) REFERENCES `labourers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leaves`
--
ALTER TABLE `leaves`
  ADD CONSTRAINT `leaves_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leaves_ibfk_2` FOREIGN KEY (`action_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `overtime`
--
ALTER TABLE `overtime`
  ADD CONSTRAINT `overtime_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payroll`
--
ALTER TABLE `payroll`
  ADD CONSTRAINT `payroll_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
