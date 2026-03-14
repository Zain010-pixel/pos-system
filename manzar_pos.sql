-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 13, 2026 at 01:27 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `manzar_pos`
--

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `balance` decimal(10,2) DEFAULT 0.00 COMMENT 'Customer credit/debt balance'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `name`, `phone`, `email`, `address`, `created_at`, `balance`) VALUES
(1, 'Zain Chaudhary', '03345182049', 'zainc6217@gmail.com', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-18 18:46:55', 0.00),
(2, 'MUHAMMAD ZAIN UL ABIDEEN SAJID', '03345182047', 'zainc6217@gmail.com', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-21 10:50:27', 0.00),
(3, 'saim', '123457', 'za23nc6217@gmail.com', '', '2026-02-21 10:55:56', 0.00),
(6, 'Zain Chaudhary', '03345182049', 'zainc6217@gmail.com', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 16:32:19', 0.00),
(7, 'MUHAMMAD ZAIN UL ABIDEEN SAJID', '03345182049', 'zainc6217@gmail.com', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 16:32:26', 0.00),
(8, 'Zain Chaudhary', '03345182049', 'zainc6217@gmail.com', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 16:32:34', 0.00),
(9, 'Zain Chaudhary', '03345182049', 'zainc6217@gmail.com', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 16:32:45', 0.00),
(10, 'Zain Chaudhary', '03345182049', 'zainc6217@gmail.com', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 16:33:05', 0.00),
(11, 'Zain Chaudhary', '03345182049', 'zainc6217@gmail.com', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 16:33:19', 0.00),
(12, 'Zain Chaudhary', '03345182049', 'zainc6217@gmail.com', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 16:33:29', 0.00),
(13, 'Zain Chaudhary', '03345182049', 'zainc6217@gmail.com', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 16:33:55', 0.00),
(14, 'asim', '0374659349894', '', '', '2026-02-28 12:59:15', 0.00),
(15, 'MUHAMMAD ZAIN UL ABIDEEN SAJID', '03345182049', NULL, 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-03-02 07:26:58', 0.00),
(16, 'ali', '03348734192', NULL, '', '2026-03-07 15:58:06', 0.00),
(17, 'uniC', '3135734100', NULL, '', '2026-03-07 18:01:15', 0.00),
(18, 'talha', '03345182049', NULL, 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-03-12 01:47:40', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `customer_balance_transactions`
--

CREATE TABLE `customer_balance_transactions` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `type` enum('sale','payment','adjustment') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `balance_before` decimal(10,2) NOT NULL,
  `balance_after` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_loyalty`
--

CREATE TABLE `customer_loyalty` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `points_earned` int(11) DEFAULT 0,
  `points_redeemed` int(11) DEFAULT 0,
  `total_points` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `date` date NOT NULL,
  `receipt_image` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `category`, `description`, `amount`, `date`, `receipt_image`, `created_by`, `created_at`) VALUES
(1, 'Utilities', '', 3545.00, '2026-02-23', NULL, 1, '2026-02-23 06:45:36');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) DEFAULT 0.00,
  `loyalty_discount` decimal(10,2) DEFAULT 0.00,
  `tax` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `profit` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `paid_amount` decimal(10,2) DEFAULT 0.00 COMMENT 'Amount paid by customer',
  `balance_amount` decimal(10,2) DEFAULT 0.00 COMMENT 'Remaining balance amount',
  `payment_method` varchar(20) DEFAULT 'cash' COMMENT 'Payment method used',
  `payment_status` enum('paid','partial','credit') DEFAULT 'paid' COMMENT 'Payment status'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `cost_price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `loyalty_transactions`
--

CREATE TABLE `loyalty_transactions` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `invoice_id` int(11) DEFAULT NULL,
  `type` enum('earned','redeemed') NOT NULL,
  `points` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `product_code` varchar(50) NOT NULL,
  `barcode` varchar(50) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `cost_price` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `low_stock_threshold` int(11) DEFAULT 5,
  `supplier_id` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `product_code`, `barcode`, `name`, `category`, `cost_price`, `sale_price`, `stock`, `low_stock_threshold`, `supplier_id`, `image`, `created_at`) VALUES
(1, 'PRD20260001', NULL, 'mouse', '', 100.00, 150.00, 22, 5, NULL, NULL, '2026-02-22 17:50:01'),
(4, 'PRD20260002', NULL, 'keyboard', 'keyboard', 100.00, 120.00, 23, 5, 12, NULL, '2026-02-24 18:34:00'),
(5, 'PRD20260003', NULL, 'floppy disl', 'mouse', 180.00, 200.00, 35, 5, NULL, NULL, '2026-02-26 06:46:25'),
(6, 'PRD20260004', NULL, 'speaker', 'music', 1000.00, 1200.00, 5, 5, NULL, NULL, '2026-02-28 12:53:02'),
(7, 'PRD20260005', NULL, 'keyboard', '', 190.00, 200.00, 18, 5, 12, NULL, '2026-02-28 12:55:40'),
(8, 'PRD20260006', NULL, 'La0216800691', '', 1000.00, 1000000.00, 848, 5, NULL, NULL, '2026-03-03 10:47:29'),
(9, 'PRD20260007', NULL, 'sim', 'sim', 100.00, 1000.00, 20, 5, NULL, NULL, '2026-03-03 10:50:47'),
(10, 'PRD20260008', NULL, 'barcode', 'mouse', 100.00, 150.00, 50, 5, NULL, NULL, '2026-03-07 14:23:26'),
(11, 'PRD20240001', NULL, 'Dell Laptop Core i5', 'Laptops', 1000.00, 5000.00, 10, 5, NULL, NULL, '2026-03-11 02:06:44'),
(12, 'PRD20240002', NULL, 'HP Wireless Mouse', 'Accessories', 0.00, 1500.00, 50, 5, NULL, NULL, '2026-03-11 02:06:44'),
(13, 'PRD20240003', NULL, 'Mechanical Keyboard RGB', 'Accessories', 0.00, 2000.00, 29, 5, NULL, NULL, '2026-03-11 02:06:44'),
(14, 'PRD20240004', NULL, 'Samsung 24\" Monitor', 'Monitors', 0.00, 12000.00, 15, 5, NULL, NULL, '2026-03-11 02:06:44'),
(15, 'PRD20240005', NULL, 'USB Type-C Cable', 'Cables', 0.00, 200.00, 100, 5, NULL, NULL, '2026-03-11 02:06:44'),
(16, 'PRD20240006', NULL, 'Webcam HD 1080p', 'Accessories', 0.00, 3500.00, 23, 5, NULL, NULL, '2026-03-11 02:06:44'),
(17, 'PRD20240007', NULL, 'Laptop Stand Adjustable', 'Accessories', 0.00, 1800.00, 19, 5, NULL, NULL, '2026-03-11 02:06:44'),
(18, 'PRD20240008', NULL, 'External Hard Drive 1TB', 'Storage', 0.00, 5500.00, 33, 5, NULL, NULL, '2026-03-11 02:06:44'),
(19, 'PRD20240009', NULL, 'Wireless Headphones', 'Audio', 0.00, 3200.00, 39, 5, NULL, NULL, '2026-03-11 02:06:44'),
(20, 'PRD20240010', NULL, 'Power Bank 10000mAh', 'Accessories', 0.00, 2800.00, 59, 5, NULL, NULL, '2026-03-11 02:06:44'),
(21, 'PRD20240011', NULL, 'Gaming Mouse Pad', 'Accessories', 0.00, 800.00, 75, 5, NULL, NULL, '2026-03-11 02:06:44'),
(22, 'PRD20240012', NULL, 'HDMI Cable 2m', 'Cables', 0.00, 300.00, 88, 5, NULL, NULL, '2026-03-11 02:06:44'),
(23, 'PRD20240013', NULL, 'USB Hub 4-Port', 'Accessories', 0.00, 1200.00, 38, 5, NULL, NULL, '2026-03-11 02:06:44'),
(24, 'PRD20240014', NULL, 'Laptop Cooling Pad', 'Accessories', 0.00, 2200.00, 20, 5, NULL, NULL, '2026-03-11 02:06:44'),
(25, 'PRD20240015', NULL, 'Bluetooth Speaker', 'Audio', 0.00, 3800.00, 11, 5, NULL, NULL, '2026-03-11 02:06:44'),
(26, 'PRD20260009', NULL, 'perfume1', '', 50.00, 100.00, 50, 5, NULL, NULL, '2026-03-13 11:27:20'),
(27, 'PRD20260010', NULL, 'perfume', '', 100.00, 150.00, 6, 5, NULL, NULL, '2026-03-13 11:42:41'),
(28, 'PRD20260011', NULL, 'RPpurse', 'keyboard', 100.00, 150.00, 99, 5, NULL, NULL, '2026-03-13 11:46:49'),
(29, 'PRD20260012', NULL, 'box', 'Accessories', 100.00, 150.00, 78, 5, NULL, NULL, '2026-03-13 11:50:39');

-- --------------------------------------------------------

--
-- Table structure for table `product_returns`
--

CREATE TABLE `product_returns` (
  `id` int(11) NOT NULL,
  `return_number` varchar(50) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `refund_amount` decimal(10,2) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','completed','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `refund_transactions`
--

CREATE TABLE `refund_transactions` (
  `id` int(11) NOT NULL,
  `return_id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT 'cash',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `returns_log`
--

CREATE TABLE `returns_log` (
  `id` int(11) NOT NULL,
  `return_number` varchar(50) NOT NULL,
  `original_invoice_id` int(11) NOT NULL,
  `original_invoice_number` varchar(50) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `total_refund_amount` decimal(10,2) NOT NULL,
  `return_reason` text DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `return_items`
--

CREATE TABLE `return_items` (
  `id` int(11) NOT NULL,
  `return_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `restocked` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `paid_amount` decimal(10,2) NOT NULL,
  `payment_status` enum('Paid','Pending') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `customer_id`, `total_amount`, `paid_amount`, `payment_status`, `created_at`) VALUES
(22, 2, 480.00, 480.00, 'Paid', '2026-03-01 06:06:01'),
(23, NULL, 1440.00, 1440.00, 'Paid', '2026-03-01 14:42:56'),
(24, 2, 1320.00, 1300.00, 'Pending', '2026-03-01 15:29:30'),
(25, 14, 1320.00, 1320.00, 'Paid', '2026-03-02 10:40:49'),
(26, 14, 360.00, 300.00, 'Paid', '2026-03-02 11:02:15'),
(45, NULL, 5160.00, 5160.00, 'Paid', '2026-03-03 00:45:35'),
(46, 14, 120.00, 130.00, 'Paid', '2026-03-03 00:46:55'),
(47, NULL, 1920.00, 1920.00, 'Paid', '2026-03-03 00:55:24'),
(48, NULL, 200.00, 200.00, 'Paid', '2026-03-03 00:58:50'),
(49, NULL, 120.00, 120.00, 'Paid', '2026-03-03 01:00:57'),
(50, NULL, 200.00, 200.00, 'Paid', '2026-03-03 01:03:17'),
(51, NULL, 200.00, 200.00, 'Paid', '2026-03-03 01:07:40'),
(52, NULL, 200.00, 200.00, 'Paid', '2026-03-03 01:11:27'),
(53, NULL, 200.00, 200.00, 'Paid', '2026-03-03 01:34:49'),
(54, NULL, 200.00, 200.00, 'Paid', '2026-03-03 01:35:05'),
(56, 15, 1200.00, 1200.00, 'Paid', '2026-03-03 10:05:28'),
(57, 14, 320.00, 320.00, 'Paid', '2026-03-03 10:30:20'),
(59, 13, 1000.00, 1000.00, 'Paid', '2026-03-07 10:04:26'),
(60, 16, 240.00, 240.00, 'Paid', '2026-03-07 16:00:07'),
(61, 14, 1000.00, 1000.00, 'Paid', '2026-03-07 16:03:00'),
(62, 17, 1200.00, 1200.00, 'Paid', '2026-03-07 18:01:25'),
(63, 16, 1000.00, 1000.00, 'Paid', '2026-03-07 18:14:15'),
(64, 17, 1000.00, 1000.00, 'Paid', '2026-03-07 18:18:23'),
(65, 16, 1000.00, 1000.00, 'Paid', '2026-03-07 18:26:07'),
(66, 17, 1000.00, 1000.00, 'Paid', '2026-03-07 18:34:07'),
(67, 16, 200.00, 200.00, 'Paid', '2026-03-07 18:41:12'),
(68, 16, 1000.00, 1000.00, 'Paid', '2026-03-07 18:49:32'),
(69, 16, 1000.00, 1000.00, 'Paid', '2026-03-07 19:03:59'),
(70, 16, 9000.00, 9000.00, 'Paid', '2026-03-07 19:08:37'),
(71, 15, 200.00, 200.00, 'Paid', '2026-03-07 19:11:53'),
(72, 16, 1000.00, 1000.00, 'Paid', '2026-03-07 19:13:17'),
(73, 15, 1000.00, 1000.00, 'Paid', '2026-03-07 19:13:43'),
(74, 15, 1000.00, 1000.00, 'Paid', '2026-03-07 19:13:44'),
(75, NULL, 1000.00, 1000.00, 'Paid', '2026-03-07 19:14:08'),
(76, 16, 1000.00, 1000.00, 'Paid', '2026-03-07 19:17:22'),
(77, 7, 0.00, 3800.00, 'Paid', '2026-03-11 04:07:13'),
(78, 7, 0.00, 3800.00, 'Paid', '2026-03-11 04:08:37'),
(79, 2, 0.00, 3800.00, 'Paid', '2026-03-11 04:08:56'),
(80, 7, 0.00, 3800.00, 'Paid', '2026-03-11 04:11:01'),
(81, 14, 0.00, 3800.00, 'Paid', '2026-03-11 04:15:57'),
(82, 7, 0.00, 120.00, 'Paid', '2026-03-11 04:23:28'),
(83, 16, 0.00, 3800.00, 'Paid', '2026-03-11 04:25:37'),
(84, 3, 0.00, 200.00, 'Paid', '2026-03-11 04:26:14'),
(85, 2, 0.00, 0.00, '', '2026-03-11 04:41:31'),
(86, 2, 0.00, 1800.00, 'Paid', '2026-03-11 04:41:38'),
(87, 2, 0.00, 1800.00, 'Paid', '2026-03-11 04:43:20'),
(88, 7, 0.00, 3800.00, 'Paid', '2026-03-11 04:43:44'),
(89, 16, 0.00, 3800.00, 'Paid', '2026-03-11 04:47:58'),
(90, 3, 0.00, 200.00, 'Paid', '2026-03-11 04:48:22'),
(91, 16, 0.00, 3800.00, 'Paid', '2026-03-11 04:51:37'),
(92, 16, 0.00, 3800.00, 'Paid', '2026-03-11 04:55:25'),
(93, 14, 0.00, 3800.00, 'Paid', '2026-03-11 04:57:38'),
(94, 14, 0.00, 2200.00, 'Paid', '2026-03-11 05:01:00'),
(95, 14, 0.00, 3800.00, 'Paid', '2026-03-11 05:09:36'),
(96, 14, 0.00, 3800.00, 'Paid', '2026-03-11 05:09:51'),
(97, 16, 0.00, 3800.00, 'Paid', '2026-03-11 05:10:19'),
(98, 2, 0.00, 3800.00, 'Paid', '2026-03-11 05:12:48'),
(99, NULL, 0.00, 3800.00, 'Paid', '2026-03-11 05:13:01'),
(100, NULL, 0.00, 0.00, 'Paid', '2026-03-11 05:13:58'),
(101, NULL, 0.00, 0.00, 'Paid', '2026-03-11 05:14:26'),
(102, NULL, 0.00, 3800.00, 'Paid', '2026-03-11 05:18:37'),
(103, NULL, 0.00, 3800.00, 'Paid', '2026-03-11 05:27:14'),
(104, NULL, 0.00, 3800.00, 'Paid', '2026-03-11 05:27:37'),
(105, NULL, 0.00, 3800.00, 'Paid', '2026-03-11 05:28:41'),
(106, NULL, 0.00, 3800.00, 'Paid', '2026-03-11 05:29:21'),
(107, NULL, 0.00, 3800.00, 'Paid', '2026-03-11 05:29:26'),
(108, NULL, 0.00, 3800.00, 'Paid', '2026-03-11 05:31:26'),
(109, NULL, 0.00, 3800.00, 'Paid', '2026-03-11 05:41:06'),
(110, NULL, 0.00, 0.00, 'Paid', '2026-03-11 05:42:08'),
(111, NULL, 0.00, 3800.00, 'Paid', '2026-03-11 05:42:14'),
(112, NULL, 5500.00, 5500.00, 'Paid', '2026-03-12 01:39:20'),
(113, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 01:47:00'),
(114, NULL, 320.00, 320.00, 'Paid', '2026-03-12 01:49:54'),
(115, NULL, 2000.00, 2000.00, 'Paid', '2026-03-12 06:48:50'),
(116, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 07:25:54'),
(117, 2, 2800.00, 2800.00, 'Paid', '2026-03-12 07:26:51'),
(118, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 07:29:08'),
(119, NULL, 2200.00, 2200.00, 'Paid', '2026-03-12 07:29:20'),
(120, NULL, 300.00, 300.00, 'Paid', '2026-03-12 07:31:27'),
(121, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 07:31:50'),
(122, NULL, 2200.00, 2200.00, 'Paid', '2026-03-12 07:45:48'),
(123, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 07:48:40'),
(124, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 07:50:15'),
(125, NULL, 3800.00, 0.00, 'Pending', '2026-03-12 07:52:43'),
(126, NULL, 2200.00, 2200.00, 'Paid', '2026-03-12 07:54:29'),
(127, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 08:33:20'),
(128, 2, 7600.00, 0.00, 'Pending', '2026-03-12 08:39:36'),
(129, 14, 8400.00, 8400.00, 'Paid', '2026-03-12 08:42:22'),
(130, NULL, 3800.00, 0.00, 'Pending', '2026-03-12 08:49:00'),
(131, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 08:52:01'),
(132, NULL, 5500.00, 5500.00, 'Paid', '2026-03-12 08:56:41'),
(133, NULL, 2200.00, 2200.00, 'Paid', '2026-03-12 09:02:30'),
(134, NULL, 1800.00, 1800.00, 'Paid', '2026-03-12 09:12:34'),
(135, NULL, 1800.00, 1800.00, 'Paid', '2026-03-12 09:17:34'),
(136, NULL, 3500.00, 3500.00, 'Paid', '2026-03-12 09:19:43'),
(137, NULL, 3500.00, 3500.00, 'Paid', '2026-03-12 09:23:35'),
(138, NULL, 2200.00, 2200.00, 'Paid', '2026-03-12 09:32:19'),
(139, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 11:36:09'),
(140, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 11:46:38'),
(141, NULL, 3200.00, 100.00, 'Pending', '2026-03-12 11:47:37'),
(142, NULL, 2200.00, 2200.00, 'Paid', '2026-03-12 11:53:11'),
(144, NULL, 0.00, 0.00, '', '2026-03-12 12:09:49'),
(145, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 12:13:25'),
(146, NULL, 2200.00, 2200.00, 'Paid', '2026-03-12 12:15:53'),
(147, NULL, 2200.00, 2200.00, 'Paid', '2026-03-12 12:23:13'),
(148, NULL, 3800.00, 3800.00, 'Paid', '2026-03-12 12:33:40'),
(150, NULL, 19000.00, 19000.00, 'Paid', '2026-03-13 08:08:11'),
(151, NULL, 300.00, 300.00, 'Paid', '2026-03-13 11:56:09'),
(152, NULL, 120.00, 120.00, 'Paid', '2026-03-13 12:12:10');

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `quantity`, `unit_price`, `subtotal`, `created_at`) VALUES
(22, 22, 4, 4, 120.00, 480.00, '2026-03-01 06:06:01'),
(23, 23, 4, 2, 120.00, 240.00, '2026-03-01 14:42:56'),
(24, 23, 6, 1, 1200.00, 1200.00, '2026-03-01 14:42:56'),
(25, 24, 4, 1, 120.00, 120.00, '2026-03-01 15:29:30'),
(26, 24, 6, 1, 1200.00, 1200.00, '2026-03-01 15:29:30'),
(27, 25, 4, 1, 120.00, 120.00, '2026-03-02 10:40:49'),
(28, 25, 6, 1, 1200.00, 1200.00, '2026-03-02 10:40:49'),
(29, 26, 4, 3, 120.00, 360.00, '2026-03-02 11:02:15'),
(30, 45, 6, 1, 1200.00, 1200.00, '2026-03-03 00:45:35'),
(31, 45, 4, 33, 120.00, 3960.00, '2026-03-03 00:45:35'),
(32, 46, 4, 1, 120.00, 120.00, '2026-03-03 00:46:55'),
(33, 47, 4, 16, 120.00, 1920.00, '2026-03-03 00:55:24'),
(34, 48, 5, 1, 200.00, 200.00, '2026-03-03 00:58:50'),
(35, 49, 4, 1, 120.00, 120.00, '2026-03-03 01:00:57'),
(36, 50, 5, 1, 200.00, 200.00, '2026-03-03 01:03:17'),
(37, 51, 5, 1, 200.00, 200.00, '2026-03-03 01:07:40'),
(38, 52, 5, 1, 200.00, 200.00, '2026-03-03 01:11:27'),
(39, 53, 5, 1, 200.00, 200.00, '2026-03-03 01:34:49'),
(40, 54, 5, 1, 200.00, 200.00, '2026-03-03 01:35:05'),
(42, 56, 6, 1, 1200.00, 1200.00, '2026-03-03 10:05:28'),
(43, 57, 5, 1, 200.00, 200.00, '2026-03-03 10:30:20'),
(44, 57, 4, 1, 120.00, 120.00, '2026-03-03 10:30:20'),
(46, 59, 9, 1, 1000.00, 1000.00, '2026-03-07 10:04:26'),
(47, 60, 4, 2, 120.00, 240.00, '2026-03-07 16:00:07'),
(48, 61, 9, 1, 1000.00, 1000.00, '2026-03-07 16:03:00'),
(49, 62, 9, 1, 1000.00, 1000.00, '2026-03-07 18:01:25'),
(50, 62, 5, 1, 200.00, 200.00, '2026-03-07 18:01:25'),
(51, 63, 9, 1, 1000.00, 1000.00, '2026-03-07 18:14:15'),
(52, 64, 9, 1, 1000.00, 1000.00, '2026-03-07 18:18:23'),
(53, 65, 9, 1, 1000.00, 1000.00, '2026-03-07 18:26:07'),
(54, 66, 9, 1, 1000.00, 1000.00, '2026-03-07 18:34:07'),
(55, 67, 5, 1, 200.00, 200.00, '2026-03-07 18:41:12'),
(56, 68, 9, 1, 1000.00, 1000.00, '2026-03-07 18:49:32'),
(57, 69, 9, 1, 1000.00, 1000.00, '2026-03-07 19:03:59'),
(58, 70, 9, 9, 1000.00, 9000.00, '2026-03-07 19:08:37'),
(59, 71, 5, 1, 200.00, 200.00, '2026-03-07 19:11:53'),
(60, 72, 9, 1, 1000.00, 1000.00, '2026-03-07 19:13:17'),
(61, 73, 9, 1, 1000.00, 1000.00, '2026-03-07 19:13:43'),
(62, 74, 9, 1, 1000.00, 1000.00, '2026-03-07 19:13:44'),
(63, 75, 9, 1, 1000.00, 1000.00, '2026-03-07 19:14:08'),
(64, 76, 9, 1, 1000.00, 1000.00, '2026-03-07 19:17:22'),
(65, 83, 25, 1, 3800.00, 3800.00, '2026-03-11 04:25:37'),
(66, 84, 5, 1, 200.00, 200.00, '2026-03-11 04:26:14'),
(68, 86, 17, 1, 1800.00, 1800.00, '2026-03-11 04:41:38'),
(69, 87, 17, 1, 1800.00, 1800.00, '2026-03-11 04:43:20'),
(70, 88, 25, 1, 3800.00, 3800.00, '2026-03-11 04:43:44'),
(71, 89, 25, 1, 3800.00, 3800.00, '2026-03-11 04:47:58'),
(72, 90, 7, 1, 200.00, 200.00, '2026-03-11 04:48:22'),
(73, 91, 25, 1, 3800.00, 3800.00, '2026-03-11 04:51:37'),
(74, 92, 25, 1, 3800.00, 3800.00, '2026-03-11 04:55:25'),
(75, 93, 25, 1, 3800.00, 3800.00, '2026-03-11 04:57:38'),
(76, 94, 24, 1, 2200.00, 2200.00, '2026-03-11 05:01:00'),
(77, 95, 25, 1, 3800.00, 3800.00, '2026-03-11 05:09:36'),
(78, 96, 25, 1, 3800.00, 3800.00, '2026-03-11 05:09:51'),
(79, 97, 25, 1, 3800.00, 3800.00, '2026-03-11 05:10:19'),
(80, 98, 25, 1, 3800.00, 3800.00, '2026-03-11 05:12:48'),
(81, 99, 25, 1, 3800.00, 3800.00, '2026-03-11 05:13:01'),
(82, 100, 25, 1, 3800.00, 3800.00, '2026-03-11 05:13:59'),
(83, 101, 25, 1, 3800.00, 3800.00, '2026-03-11 05:14:26'),
(84, 102, 25, 1, 3800.00, 3800.00, '2026-03-11 05:18:37'),
(85, 103, 25, 1, 3800.00, 3800.00, '2026-03-11 05:27:14'),
(86, 104, 25, 1, 3800.00, 3800.00, '2026-03-11 05:27:37'),
(87, 105, 25, 1, 3800.00, 3800.00, '2026-03-11 05:28:41'),
(88, 106, 25, 1, 3800.00, 3800.00, '2026-03-11 05:29:21'),
(89, 107, 25, 1, 3800.00, 3800.00, '2026-03-11 05:29:26'),
(90, 108, 25, 1, 3800.00, 3800.00, '2026-03-11 05:31:26'),
(91, 109, 25, 1, 3800.00, 3800.00, '2026-03-11 05:41:06'),
(92, 110, 25, 1, 3800.00, 3800.00, '2026-03-11 05:42:08'),
(93, 111, 25, 1, 3800.00, 3800.00, '2026-03-11 05:42:14'),
(94, 112, 18, 1, 5500.00, 5500.00, '2026-03-12 01:39:20'),
(95, 113, 25, 1, 3800.00, 3800.00, '2026-03-12 01:47:00'),
(96, 114, 7, 1, 200.00, 200.00, '2026-03-12 01:49:54'),
(97, 114, 4, 1, 120.00, 120.00, '2026-03-12 01:49:54'),
(98, 115, 13, 1, 2000.00, 2000.00, '2026-03-12 06:48:50'),
(99, 116, 25, 1, 3800.00, 3800.00, '2026-03-12 07:25:54'),
(100, 117, 20, 1, 2800.00, 2800.00, '2026-03-12 07:26:51'),
(101, 118, 25, 1, 3800.00, 3800.00, '2026-03-12 07:29:08'),
(102, 119, 24, 1, 2200.00, 2200.00, '2026-03-12 07:29:20'),
(103, 120, 22, 1, 300.00, 300.00, '2026-03-12 07:31:27'),
(104, 121, 25, 1, 3800.00, 3800.00, '2026-03-12 07:31:50'),
(105, 122, 24, 1, 2200.00, 2200.00, '2026-03-12 07:45:48'),
(106, 123, 25, 1, 3800.00, 3800.00, '2026-03-12 07:48:40'),
(107, 124, 25, 1, 3800.00, 3800.00, '2026-03-12 07:50:15'),
(108, 125, 25, 1, 3800.00, 3800.00, '2026-03-12 07:52:43'),
(109, 126, 24, 1, 2200.00, 2200.00, '2026-03-12 07:54:29'),
(110, 127, 25, 1, 3800.00, 3800.00, '2026-03-12 08:33:20'),
(111, 128, 25, 2, 3800.00, 7600.00, '2026-03-12 08:39:36'),
(112, 129, 23, 7, 1200.00, 8400.00, '2026-03-12 08:42:22'),
(113, 130, 25, 1, 3800.00, 3800.00, '2026-03-12 08:49:00'),
(114, 131, 25, 1, 3800.00, 3800.00, '2026-03-12 08:52:01'),
(115, 132, 18, 1, 5500.00, 5500.00, '2026-03-12 08:56:41'),
(116, 133, 24, 1, 2200.00, 2200.00, '2026-03-12 09:02:30'),
(117, 134, 17, 1, 1800.00, 1800.00, '2026-03-12 09:12:34'),
(118, 135, 17, 1, 1800.00, 1800.00, '2026-03-12 09:17:34'),
(119, 136, 16, 1, 3500.00, 3500.00, '2026-03-12 09:19:43'),
(120, 137, 16, 1, 3500.00, 3500.00, '2026-03-12 09:23:35'),
(121, 138, 24, 1, 2200.00, 2200.00, '2026-03-12 09:32:19'),
(122, 139, 25, 1, 3800.00, 3800.00, '2026-03-12 11:36:09'),
(123, 140, 25, 1, 3800.00, 3800.00, '2026-03-12 11:46:38'),
(124, 141, 19, 1, 3200.00, 3200.00, '2026-03-12 11:47:37'),
(125, 142, 24, 1, 2200.00, 2200.00, '2026-03-12 11:53:11'),
(128, 145, 25, 1, 3800.00, 3800.00, '2026-03-12 12:13:25'),
(129, 146, 24, 1, 2200.00, 2200.00, '2026-03-12 12:15:53'),
(130, 147, 24, 1, 2200.00, 2200.00, '2026-03-12 12:23:13'),
(131, 148, 25, 1, 3800.00, 3800.00, '2026-03-12 12:33:40'),
(133, 150, 25, 5, 3800.00, 19000.00, '2026-03-13 08:08:11'),
(134, 151, 22, 1, 300.00, 300.00, '2026-03-13 11:56:09'),
(135, 152, 4, 1, 120.00, 120.00, '2026-03-13 12:12:10');

-- --------------------------------------------------------

--
-- Table structure for table `stock_logs`
--

CREATE TABLE `stock_logs` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `type` enum('sale','restock') NOT NULL,
  `quantity` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_logs`
--

INSERT INTO `stock_logs` (`id`, `product_id`, `type`, `quantity`, `created_at`) VALUES
(2, 4, '', 15, '2026-02-24 18:36:44'),
(3, 4, '', 15, '2026-02-24 18:36:46'),
(4, 4, '', 15, '2026-02-24 18:36:50'),
(5, 4, '', 10, '2026-02-24 18:37:29'),
(6, 4, '', 10, '2026-02-24 18:37:30'),
(7, 5, 'restock', 45, '2026-02-26 06:46:25'),
(8, 6, 'restock', 10, '2026-02-28 12:53:02'),
(15, 4, 'sale', 4, '2026-03-01 06:06:01'),
(16, 4, 'sale', 2, '2026-03-01 14:42:56'),
(17, 6, 'sale', 1, '2026-03-01 14:42:56'),
(18, 4, 'sale', 1, '2026-03-01 15:29:30'),
(19, 6, 'sale', 1, '2026-03-01 15:29:30'),
(20, 4, 'sale', 1, '2026-03-02 10:40:49'),
(21, 6, 'sale', 1, '2026-03-02 10:40:49'),
(22, 4, 'sale', 3, '2026-03-02 11:02:15'),
(23, 6, 'sale', 1, '2026-03-03 00:45:35'),
(24, 4, 'sale', 33, '2026-03-03 00:45:35'),
(25, 4, 'sale', 1, '2026-03-03 00:46:55'),
(26, 4, 'sale', 16, '2026-03-03 00:55:24'),
(27, 5, 'sale', 1, '2026-03-03 00:58:50'),
(28, 4, 'sale', 1, '2026-03-03 01:00:57'),
(29, 5, 'sale', 1, '2026-03-03 01:03:17'),
(30, 5, 'sale', 1, '2026-03-03 01:07:40'),
(31, 5, 'sale', 1, '2026-03-03 01:11:27'),
(32, 5, 'sale', 1, '2026-03-03 01:34:49'),
(33, 5, 'sale', 1, '2026-03-03 01:35:05'),
(34, 6, 'sale', 1, '2026-03-03 08:43:47'),
(35, 6, 'restock', 1, '2026-03-03 09:01:04'),
(36, 6, 'sale', 1, '2026-03-03 10:05:28'),
(37, 5, 'sale', 1, '2026-03-03 10:30:20'),
(38, 4, 'sale', 1, '2026-03-03 10:30:20'),
(39, 8, 'restock', 848, '2026-03-03 10:47:29'),
(40, 9, 'restock', 43, '2026-03-03 10:50:47'),
(41, 4, 'sale', 1, '2026-03-04 08:21:24'),
(42, 4, 'restock', 1, '2026-03-07 09:48:57'),
(43, 9, 'sale', 1, '2026-03-07 10:04:26'),
(44, 10, 'restock', 50, '2026-03-07 14:23:26'),
(45, 4, 'sale', 2, '2026-03-07 16:00:07'),
(46, 9, 'sale', 1, '2026-03-07 16:03:00'),
(47, 9, 'sale', 1, '2026-03-07 18:01:25'),
(48, 5, 'sale', 1, '2026-03-07 18:01:25'),
(49, 9, 'sale', 1, '2026-03-07 18:14:15'),
(50, 9, 'sale', 1, '2026-03-07 18:18:23'),
(51, 9, 'sale', 1, '2026-03-07 18:26:07'),
(52, 9, 'sale', 1, '2026-03-07 18:34:07'),
(53, 5, 'sale', 1, '2026-03-07 18:41:12'),
(54, 9, 'sale', 1, '2026-03-07 18:49:32'),
(55, 9, 'sale', 1, '2026-03-07 19:03:59'),
(56, 9, 'sale', 9, '2026-03-07 19:08:37'),
(57, 5, 'sale', 1, '2026-03-07 19:11:53'),
(58, 9, 'sale', 1, '2026-03-07 19:13:17'),
(59, 9, 'sale', 1, '2026-03-07 19:13:43'),
(60, 9, 'sale', 1, '2026-03-07 19:13:44'),
(61, 9, 'sale', 1, '2026-03-07 19:14:08'),
(62, 9, 'sale', 1, '2026-03-07 19:17:22'),
(63, 18, 'restock', 1, '2026-03-13 08:07:58'),
(64, 25, 'restock', 1, '2026-03-13 08:09:40'),
(72, 25, '', 1, '2026-03-13 09:57:20'),
(73, 17, '', 1, '2026-03-13 09:58:32'),
(74, 26, 'restock', 50, '2026-03-13 11:27:20'),
(75, 27, 'restock', 6, '2026-03-13 11:42:41'),
(76, 28, 'restock', 99, '2026-03-13 11:46:49'),
(77, 29, 'restock', 78, '2026-03-13 11:50:39'),
(78, 25, '', 1, '2026-03-13 11:54:11');

-- --------------------------------------------------------

--
-- Table structure for table `stock_returns`
--

CREATE TABLE `stock_returns` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `refund_amount` decimal(10,2) DEFAULT 0.00,
  `restock` tinyint(1) DEFAULT 1,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `company_name`, `contact_person`, `phone`, `address`, `created_at`) VALUES
(1, 'Manzar Computer', 'Zain Chaudhary', '03345182049', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL\r\nV. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-21 10:50:45'),
(2, 'Manzar Computer', 'Zain Chaudhary', '03345182049', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL\r\nV. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-21 11:11:16'),
(3, 'Manzar Computer', 'MUHAMMAD ZAIN UL ABIDEEN SAJID', '03345182049', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL\r\nV. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 16:55:48'),
(4, 'Manzar Computer', 'MUHAMMAD ZAIN UL ABIDEEN SAJID', '03345182049', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL\r\nV. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 17:00:34'),
(5, 'Manzar Computer', 'Zain Chaudhary', '03345182049', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL\r\nV. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 17:00:43'),
(6, 'Manzar Computer', 'Zain Chaudhary', '03345182049', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL\r\nV. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 17:00:49'),
(7, 'Manzar Computer', 'Zain Chaudhary', '03345182049', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL\r\nV. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 17:00:56'),
(8, 'Manzar Computer', 'Zain Chaudhary', '03345182049', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL\r\nV. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 17:01:03'),
(9, 'Manzar Computer', 'Zain Chaudhary', '03345182049', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL\r\nV. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 17:01:10'),
(12, 'jjn', 'MUHAMMAD ZAIN UL ABIDEEN SAJID', '03345182049', 'V. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL\r\nV. P. O CHAK BAQAR SHAH TEHSIL AND DISTRICT CHAKWAL', '2026-02-24 17:01:49'),
(13, 'chohan', 'junaid', '03364749940', '', '2026-02-28 12:54:54');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff') DEFAULT 'staff',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Admin User', 'admin@manzarpos.com', '$2y$10$Izdpd3nt8g3lz1jExw.YAuoQ0hcrFEct9kmpENGwsz4henD4PUe5q', 'admin', '2026-02-18 18:12:31');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_balance_transactions`
--
ALTER TABLE `customer_balance_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `invoice_id` (`invoice_id`);

--
-- Indexes for table `customer_loyalty`
--
ALTER TABLE `customer_loyalty`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_id` (`invoice_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `loyalty_transactions`
--
ALTER TABLE `loyalty_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `invoice_id` (`invoice_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_code` (`product_code`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `product_returns`
--
ALTER TABLE `product_returns`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `return_number` (`return_number`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `processed_by` (`processed_by`);

--
-- Indexes for table `refund_transactions`
--
ALTER TABLE `refund_transactions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `returns_log`
--
ALTER TABLE `returns_log`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `return_number` (`return_number`),
  ADD KEY `original_invoice_id` (`original_invoice_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `processed_by` (`processed_by`);

--
-- Indexes for table `return_items`
--
ALTER TABLE `return_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `return_id` (`return_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `stock_logs`
--
ALTER TABLE `stock_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `stock_returns`
--
ALTER TABLE `stock_returns`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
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
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `customer_balance_transactions`
--
ALTER TABLE `customer_balance_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_loyalty`
--
ALTER TABLE `customer_loyalty`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `loyalty_transactions`
--
ALTER TABLE `loyalty_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `product_returns`
--
ALTER TABLE `product_returns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `refund_transactions`
--
ALTER TABLE `refund_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `returns_log`
--
ALTER TABLE `returns_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `return_items`
--
ALTER TABLE `return_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=153;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=136;

--
-- AUTO_INCREMENT for table `stock_logs`
--
ALTER TABLE `stock_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=79;

--
-- AUTO_INCREMENT for table `stock_returns`
--
ALTER TABLE `stock_returns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `customer_balance_transactions`
--
ALTER TABLE `customer_balance_transactions`
  ADD CONSTRAINT `customer_balance_transactions_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_balance_transactions_ibfk_2` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_loyalty`
--
ALTER TABLE `customer_loyalty`
  ADD CONSTRAINT `customer_loyalty_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `invoice_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `loyalty_transactions`
--
ALTER TABLE `loyalty_transactions`
  ADD CONSTRAINT `loyalty_transactions_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `loyalty_transactions_ibfk_2` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_returns`
--
ALTER TABLE `product_returns`
  ADD CONSTRAINT `product_returns_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_returns_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `product_returns_ibfk_3` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `returns_log`
--
ALTER TABLE `returns_log`
  ADD CONSTRAINT `returns_log_ibfk_1` FOREIGN KEY (`original_invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `returns_log_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `returns_log_ibfk_3` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `return_items`
--
ALTER TABLE `return_items`
  ADD CONSTRAINT `return_items_ibfk_1` FOREIGN KEY (`return_id`) REFERENCES `product_returns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `return_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `sale_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_logs`
--
ALTER TABLE `stock_logs`
  ADD CONSTRAINT `stock_logs_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
