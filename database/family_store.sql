-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 10, 2026 at 10:48 AM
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
-- Database: `family_store`
--

-- --------------------------------------------------------

--
-- Table structure for table `alerts`
--

CREATE TABLE `alerts` (
  `alert_id` int(11) NOT NULL,
  `type` enum('low_stock','expiry','out_of_stock') NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `is_read` tinyint(4) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `details`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'Login', 'Admin login', '127.0.0.1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 07:43:49'),
(2, 1, 'Add Purchase', 'New purchase PO-20260701-001 created', '127.0.0.1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 07:43:49'),
(3, 2, 'POS Sale', 'Sale SALE-20260717-001 completed', '127.0.0.1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 07:43:49'),
(4, 3, 'POS Sale', 'Sale SALE-20260717-003 completed', '127.0.0.1', 'Firefox on Windows (Desktop) - Staff', '2026-07-19 07:43:49'),
(5, 1, 'Stock Adjustment', 'Stock adjustment for product ID 1', '127.0.0.1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 07:43:49'),
(6, 2, 'POS Sale', 'Sale SALE-20260717-006 completed with discount', '127.0.0.1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 07:43:49'),
(7, 1, 'Edit User', 'Updated user: staff2', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 08:03:06'),
(8, 3, 'POS Sale', 'Created sale: SALE-20260719-2803 for 22000 with discount: Bulk Purchase 15% for customer ID: 6 (Earned: 220 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 08:19:57'),
(9, 3, 'POS Sale', 'Created sale: SALE-20260719-0035 for 35640 with discount: Summer Sale 10%', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 08:38:28'),
(10, 3, 'POS Sale', 'Created sale: SALE-20260719-4515 for 5130 with discount: Summer Sale 10% for customer ID: 6 (Earned: 51 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 09:00:15'),
(11, 3, 'POS Sale', 'Created sale: SALE-20260719-9028 for 39600 with discount: Summer Sale 10% for customer ID: 6 (Earned: 396 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 09:19:18'),
(12, 3, 'POS Sale', 'Created sale: SALE-20260719-9576 for 1400', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 09:19:47'),
(13, 1, 'Toggle Customer Status', 'Customer deactivated successfully', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 09:36:03'),
(14, 1, 'Toggle Customer Status', 'Customer deactivated successfully', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 09:36:06'),
(15, 1, 'Toggle Customer Status', 'Customer activated successfully', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 09:36:10'),
(16, 1, 'Toggle Customer Status', 'Customer activated successfully', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 09:36:12'),
(17, 1, 'Toggle Customer Status', 'Customer deactivated successfully', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 09:43:27'),
(18, 1, 'Toggle Customer Status', 'Customer activated successfully', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 09:43:42'),
(19, 2, 'POS Sale', 'Created sale: SALE-20260719-8461 for 1800 for customer ID: 7 (Earned: 18 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 10:09:54'),
(20, 2, 'POS Sale', 'Created sale: SALE-20260719-1080 for 29340 with discount: Summer Sale 10% for customer ID: 6 (Earned: 293 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 10:10:41'),
(21, 1, 'Edit Customer', 'Updated customer: Daw Khin May Swe (09123456715)', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 10:21:36'),
(22, 1, 'Settings', 'Updated system settings', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 10:22:08'),
(23, 2, 'POS Sale', 'Created sale: SALE-20260719-7714 for 29340 with discount: Summer Sale 10% for customer ID: 6 (Earned: 293 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 10:41:32'),
(24, 2, 'POS Sale', 'Created sale: SALE-20260719-5754 for 26200 with discount: Summer Sale 10% for customer ID: 6 (Redeemed: 1300 points) (Earned: 262 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 11:14:40'),
(25, 2, 'POS Sale', 'Created sale: SALE-20260719-0720 for 28940 with discount: Summer Sale 10% for customer ID: 6 (Redeemed: 200 points) (Earned: 289 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 11:16:45'),
(26, 2, 'POS Sale', 'Created sale: SALE-20260719-9163 for 28800 with discount: Summer Sale 10% for customer ID: 1 (Earned: 288 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 11:19:29'),
(27, 2, 'POS Sale', 'Created sale: SALE-20260719-2501 for 28100 with discount: Summer Sale 10% for customer ID: 6 (Redeemed: 350 points) (Earned: 281 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 11:20:32'),
(28, 2, 'POS Sale', 'Created sale: SALE-20260719-9634 for 28800 with discount: Summer Sale 10%', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 11:50:24'),
(29, 2, 'POS Sale', 'Created sale: SALE-20260719-6608 for 28800 with discount: Summer Sale 10% for customer ID: 4 (Earned: 288 points) (Balance: 348 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 11:51:11'),
(30, 2, 'POS Sale', 'Created sale: SALE-20260719-9029 for 10800 with discount: Summer Sale 10% for customer ID: 7 (Earned: 108 points) (Balance: 136 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 11:51:49'),
(31, 2, 'POS Sale', 'Created sale: SALE-20260719-2032 for 57600 with discount: Summer Sale 10% for customer ID: 2 (Earned: 576 points) (Balance: 606 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 11:52:32'),
(32, 2, 'POS Sale', 'Created sale: SALE-20260719-6413 for 31200 with discount: Summer Sale 10% for customer ID: 2 (Redeemed: 600 points) (Earned: 312 points) (Balance: 318 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 11:54:39'),
(33, 1, 'Add Customer', 'Created customer: U Soe (09768788622)', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-19 12:07:35'),
(34, 3, 'POS Sale', 'Created sale: SALE-20260719-5749 for 29340 with discount: Summer Sale 10%', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-19 12:17:03'),
(35, 1, 'Toggle User Status', 'deactivated user: staff2', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-20 03:02:07'),
(36, 1, 'Toggle User Status', 'activated user: staff2', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-20 03:02:09'),
(37, 1, 'Add Purchase', 'Created purchase order: PO-20260720-9525', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-20 03:44:22'),
(38, 1, 'Add Product', 'Added new product: Max Plus Orange Flavour (SKU: BEV-0006)', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-20 03:51:36'),
(39, 1, 'Alert', 'Marked alert #5 as read', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-20 03:52:36'),
(40, 1, 'Add User', 'Added new user: staff3', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-20 04:20:18'),
(41, 1, 'Edit User', 'Updated user: staff3', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-20 04:36:35'),
(42, 1, 'Edit User', 'Updated user: staff3', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-20 04:36:52'),
(43, 1, 'Add Category', 'Added new category: Medicine', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-20 04:40:57'),
(44, 1, 'Edit User', 'Updated user: staff2', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-20 10:39:08'),
(45, 1, 'Stock Adjustment', 'Adjusted stock for product ID 2: increase by 10 units. Reason: Found items', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-21 04:10:42'),
(46, 1, 'Stock Adjustment', 'Adjusted stock for product ID 6: decrease by 10 units. Reason: Damaged items', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-21 04:13:00'),
(47, 1, 'Settings', 'Updated system settings', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-21 04:55:59'),
(48, 1, 'Settings', 'Updated system settings', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-21 04:56:05'),
(49, 1, 'Toggle Customer Status', 'Customer deactivated successfully', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-21 05:06:11'),
(50, 1, 'Toggle Customer Status', 'Customer activated successfully', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-21 05:06:16'),
(51, 1, 'Toggle User Status', 'deactivated user: staff1', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-21 05:06:23'),
(52, 1, 'Toggle User Status', 'activated user: staff1', '::1', 'Chrome on Windows (Desktop) - Admin', '2026-07-21 05:06:32'),
(53, 2, 'POS Sale', 'Created sale: SALE-20260725-3653 for 7110 with discount: Summer Sale 10%', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-25 07:03:40'),
(54, 2, 'POS Sale', 'Created sale: SALE-20260725-3047 for 30560 with discount: Summer Sale 10% for customer ID: 6 (Redeemed: 200 points) (Earned: 305 points) (Balance: 390 points)', '::1', 'Chrome on Windows (Desktop) - Staff', '2026-07-25 07:05:08');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Rice & Oil', 'Rice, cooking oil, and basic food items', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(2, 'Beverages', 'Soft drinks, juices, and refreshments', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(3, 'Snacks', 'Packaged snacks, chips, and treats', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(4, 'Cosmetics', 'Shampoo, soap, toothpaste, and beauty products', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(5, 'Household', 'Cleaning products, dish soap, and home essentials', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(6, 'Electronics', 'Batteries, bulbs, chargers, and accessories', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(7, 'Medicine', 'Drugs for health', 1, '2026-07-20 04:40:57', '2026-07-20 04:40:57');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `points` int(11) DEFAULT 0,
  `total_spent` decimal(10,2) DEFAULT 0.00,
  `last_purchase_date` datetime DEFAULT NULL,
  `is_active` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`customer_id`, `name`, `phone`, `email`, `address`, `points`, `total_spent`, `last_purchase_date`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'U Aung Aung', '09123456710', 'aung@gmail.com', 'Thingangyun Township, Yangon', 333, 148800.00, '2026-07-19 17:49:29', 1, '2026-07-19 07:43:49', '2026-07-19 11:19:29'),
(2, 'Daw Su Su', '09123456711', 'su@gmail.com', 'Botahtaung Township, Yangon', 318, 173800.00, '2026-07-19 18:24:39', 1, '2026-07-19 07:43:49', '2026-07-19 11:54:39'),
(3, 'U Maung Maung', '09123456712', 'mg@gmail.com', 'Chan Aye Thar San Township, Mandalay', 20, 55000.00, '2026-07-16 10:00:00', 1, '2026-07-19 07:43:49', '2026-07-19 09:36:10'),
(4, 'Daw Myint Myint', '09123456713', 'myint@gmail.com', 'Kyauktada Township, Yangon', 348, 178800.00, '2026-07-19 18:21:11', 1, '2026-07-19 07:43:49', '2026-07-19 11:51:11'),
(5, 'U Than Naing', '09123456714', 'than@gmail.com', 'Hlaing Thar Yar Township, Yangon', 15, 42000.00, '2026-07-14 09:00:00', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(6, 'Daw Khin May Swe', '09123456715', 'khinmay@gmail.com', 'Mayangone Township, Yangon', 390, 374210.00, '2026-07-25 13:35:08', 1, '2026-07-19 07:43:49', '2026-07-25 07:05:08'),
(7, 'U Kyaw Soe', '09123456716', 'kyawsoe@gmail.com', 'Dawbon Township, Yangon', 136, 40600.00, '2026-07-19 18:21:49', 1, '2026-07-19 07:43:49', '2026-07-19 11:51:49'),
(8, 'Daw Thin Thin Aye', '09123456717', 'thinthin@gmail.com', 'East Dagon Township, Yangon', 35, 98000.00, '2026-07-12 11:00:00', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(9, 'U Soe', '09768788622', 'usoe122@gmail.com', NULL, 0, 0.00, NULL, 1, '2026-07-19 12:07:35', '2026-07-19 12:07:35');

-- --------------------------------------------------------

--
-- Table structure for table `discounts`
--

CREATE TABLE `discounts` (
  `discount_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('percentage','fixed') DEFAULT 'percentage',
  `value` decimal(10,2) NOT NULL,
  `min_purchase` decimal(10,2) DEFAULT 0.00,
  `max_discount` decimal(10,2) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `discounts`
--

INSERT INTO `discounts` (`discount_id`, `name`, `type`, `value`, `min_purchase`, `max_discount`, `start_date`, `end_date`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Summer Sale 10%', 'percentage', 10.00, 5000.00, NULL, '2026-01-01', '2026-12-31', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(2, 'New Customer 500 Ks', 'fixed', 500.00, 3000.00, NULL, '2026-01-01', '2026-12-31', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(3, 'Bulk Purchase 15%', 'percentage', 15.00, 20000.00, 3000.00, '2026-01-01', '2026-12-31', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(4, 'Household 5%', 'percentage', 5.00, 3000.00, 1000.00, '2026-01-01', '2026-12-31', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49');

-- --------------------------------------------------------

--
-- Table structure for table `points_history`
--

CREATE TABLE `points_history` (
  `history_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `points` int(11) NOT NULL,
  `type` enum('earned','redeemed','expired','adjusted') NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `balance_after` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `points_history`
--

INSERT INTO `points_history` (`history_id`, `customer_id`, `sale_id`, `points`, `type`, `description`, `balance_after`, `created_at`) VALUES
(1, 7, 13, 18, 'earned', 'Points earned from purchase (1800 MMK)', 28, '2026-07-19 10:09:54'),
(2, 6, 14, 293, 'earned', 'Points earned from purchase (29340 MMK)', 1010, '2026-07-19 10:10:41'),
(3, 6, 15, 293, 'earned', 'Points earned from purchase (29340 MMK)', 1303, '2026-07-19 10:41:32'),
(4, 6, 16, -1300, 'redeemed', 'Points redeemed for discount (1300 MMK)', 3, '2026-07-19 11:14:40'),
(5, 6, 16, 262, 'earned', 'Points earned from purchase (26200 MMK)', 265, '2026-07-19 11:14:40'),
(6, 6, 17, -200, 'redeemed', 'Points redeemed for discount (200 MMK)', 65, '2026-07-19 11:16:45'),
(7, 6, 17, 289, 'earned', 'Points earned from purchase (28940 MMK)', 354, '2026-07-19 11:16:45'),
(8, 1, 18, 288, 'earned', 'Points earned from purchase (28800 MMK)', 333, '2026-07-19 11:19:29'),
(9, 6, 19, -350, 'redeemed', 'Points redeemed for discount (350 MMK)', 4, '2026-07-19 11:20:32'),
(10, 6, 19, 281, 'earned', 'Points earned from purchase (28100 MMK)', 285, '2026-07-19 11:20:32'),
(11, 4, 21, 288, 'earned', 'Points earned from purchase (28800 MMK)', 348, '2026-07-19 11:51:11'),
(12, 7, 22, 108, 'earned', 'Points earned from purchase (10800 MMK)', 136, '2026-07-19 11:51:49'),
(13, 2, 23, 576, 'earned', 'Points earned from purchase (57600 MMK)', 606, '2026-07-19 11:52:32'),
(14, 2, 24, -600, 'redeemed', 'Points redeemed for discount (600 MMK)', 6, '2026-07-19 11:54:39'),
(15, 2, 24, 312, 'earned', 'Points earned from purchase (31200 MMK)', 318, '2026-07-19 11:54:39'),
(16, 6, 27, -200, 'redeemed', 'Points redeemed for discount (200 MMK)', 85, '2026-07-25 07:05:08'),
(17, 6, 27, 305, 'earned', 'Points earned from purchase (30560 MMK)', 390, '2026-07-25 07:05:08');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `sku` varchar(50) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `preferred_supplier_id` int(11) DEFAULT NULL,
  `cost_price` decimal(10,2) NOT NULL,
  `selling_price` decimal(10,2) NOT NULL,
  `quantity` int(11) DEFAULT 0,
  `min_quantity` int(11) DEFAULT 5,
  `max_quantity` int(11) DEFAULT 100,
  `expiry_date` date DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `name`, `sku`, `category_id`, `preferred_supplier_id`, `cost_price`, `selling_price`, `quantity`, `min_quantity`, `max_quantity`, `expiry_date`, `image`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'White Rice 24kg Bag', 'RICE-001', 1, 1, 45000.00, 52000.00, 50, 10, 100, NULL, NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(2, 'Brown Rice 12kg Bag', 'RICE-002', 1, 1, 28000.00, 32000.00, 26, 5, 80, NULL, NULL, 1, '2026-07-19 07:43:49', '2026-07-25 07:05:08'),
(3, 'Cooking Oil 5 Litre', 'OIL-001', 1, 2, 12000.00, 15000.00, 99, 15, 200, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 08:19:57'),
(4, 'Cooking Oil 2 Litre', 'OIL-002', 1, 2, 5500.00, 7000.00, 78, 10, 150, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 08:38:28'),
(5, 'Fermented Fish Paste 500g', 'FISH-001', 1, 1, 2000.00, 3000.00, 58, 5, 100, '2027-06-30', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 09:00:15'),
(6, 'Coca-Cola 1.5L', 'BEV-001', 2, 3, 1200.00, 1500.00, 190, 20, 300, '2027-03-15', NULL, 1, '2026-07-19 07:43:49', '2026-07-21 04:13:00'),
(7, 'Pepsi 1.5L', 'BEV-002', 2, 3, 1100.00, 1400.00, 179, 20, 250, '2027-03-20', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 09:19:47'),
(8, 'Myanmar Beer 330ml', 'BEV-003', 2, 3, 1800.00, 2200.00, 119, 15, 200, '2027-02-28', NULL, 1, '2026-07-19 07:43:49', '2026-07-25 07:03:40'),
(9, 'Drinking Water 1.5L', 'BEV-004', 2, 3, 300.00, 500.00, 299, 30, 500, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 09:00:15'),
(10, 'Fruit Juice Pack 250ml', 'BEV-005', 2, 3, 800.00, 1200.00, 149, 15, 200, '2027-04-30', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 10:09:54'),
(11, 'Shwe Moun Kyaung 100g', 'SNACK-001', 3, 4, 400.00, 700.00, 200, 20, 300, '2027-02-28', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(12, 'Potato Chips 60g', 'SNACK-002', 3, 4, 300.00, 500.00, 250, 25, 400, '2027-03-15', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(13, 'Dried Tamarind 200g', 'SNACK-003', 3, 4, 800.00, 1200.00, 100, 10, 150, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(14, 'Roasted Peanuts 250g', 'SNACK-004', 3, 4, 500.00, 800.00, 120, 15, 200, '2027-06-30', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(15, 'Pickled Tamarind 300g', 'SNACK-005', 3, 4, 600.00, 900.00, 80, 10, 120, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(16, 'Shampoo 250ml', 'COS-001', 4, 5, 2500.00, 3500.00, 80, 8, 100, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-20 03:44:22'),
(17, 'Soap 100g', 'COS-002', 4, 5, 500.00, 800.00, 110, 15, 150, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-20 03:44:22'),
(18, 'Toothpaste 100ml', 'COS-003', 4, 5, 1200.00, 1800.00, 80, 10, 120, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(19, 'Hand Soap 500ml', 'COS-004', 4, 5, 2000.00, 2800.00, 50, 5, 80, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(20, 'Moisturizer 50ml', 'COS-005', 4, 5, 3500.00, 4500.00, 39, 5, 60, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-25 07:03:40'),
(21, 'Dish Soap 500ml', 'HOUSE-001', 5, 6, 1500.00, 2000.00, 90, 10, 150, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(22, 'Laundry Powder 1kg', 'HOUSE-002', 5, 6, 2000.00, 2800.00, 70, 8, 100, '2027-12-31', NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(23, 'Cleaning Cloth 5 Pack', 'HOUSE-003', 5, 6, 1000.00, 1500.00, 120, 15, 200, NULL, NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(24, 'Lighter 10 Pack', 'HOUSE-004', 5, 6, 300.00, 500.00, 200, 20, 300, NULL, NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(25, 'Candle 10 Pack', 'HOUSE-005', 5, 6, 400.00, 600.00, 144, 15, 200, NULL, NULL, 1, '2026-07-19 07:43:49', '2026-07-19 12:17:03'),
(26, 'Battery AA 4 Pack', 'ELEC-001', 6, 1, 800.00, 1200.00, 100, 10, 150, NULL, NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(27, 'Light Bulb 12W', 'ELEC-002', 6, 1, 1500.00, 2200.00, 79, 8, 120, NULL, NULL, 1, '2026-07-19 07:43:49', '2026-07-19 09:00:15'),
(28, 'Phone Charger Cable 1m', 'ELEC-003', 6, 1, 3000.00, 4500.00, 50, 5, 80, NULL, NULL, 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(29, 'Power Bank 10000mAh', 'ELEC-004', 6, 1, 12000.00, 18000.00, 28, 3, 50, NULL, NULL, 1, '2026-07-19 07:43:49', '2026-07-19 11:54:39'),
(30, 'Bluetooth Headphone', 'ELEC-005', 6, 1, 8000.00, 12000.00, 23, 3, 40, NULL, NULL, 1, '2026-07-19 07:43:49', '2026-07-19 11:51:49'),
(31, 'Max Plus Orange Flavour', 'BEV-0006', 2, 3, 700.00, 1200.00, 17, 5, 100, '2026-07-20', 'assets/uploads/products/1784519496_6a5d9b48684c6.jpg', 1, '2026-07-20 03:51:36', '2026-07-25 07:05:08');

-- --------------------------------------------------------

--
-- Table structure for table `purchases`
--

CREATE TABLE `purchases` (
  `purchase_id` int(11) NOT NULL,
  `purchase_no` varchar(50) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL,
  `discount` decimal(10,2) DEFAULT 0.00,
  `tax` decimal(10,2) DEFAULT 0.00,
  `shipping_cost` decimal(10,2) DEFAULT 0.00,
  `grand_total` decimal(10,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','completed','cancelled') DEFAULT 'pending',
  `purchase_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchases`
--

INSERT INTO `purchases` (`purchase_id`, `purchase_no`, `supplier_id`, `user_id`, `subtotal`, `discount`, `tax`, `shipping_cost`, `grand_total`, `notes`, `status`, `purchase_date`, `created_at`, `updated_at`) VALUES
(1, 'PO-20260701-001', 1, 1, 4300000.00, 50000.00, 0.00, 10000.00, 4260000.00, 'New rice stock purchase', 'completed', '2026-07-01 02:30:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(2, 'PO-20260702-001', 2, 1, 1800000.00, 0.00, 0.00, 5000.00, 1805000.00, 'New oil stock purchase', 'completed', '2026-07-02 03:30:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(3, 'PO-20260703-001', 3, 1, 840000.00, 20000.00, 0.00, 0.00, 820000.00, 'Beverage restock', 'completed', '2026-07-03 04:30:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(4, 'PO-20260705-001', 4, 2, 350000.00, 0.00, 0.00, 0.00, 350000.00, 'Snack restock', 'completed', '2026-07-05 07:30:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(5, 'PO-20260707-001', 5, 2, 1200000.00, 30000.00, 0.00, 0.00, 1170000.00, 'Cosmetic restock', 'completed', '2026-07-07 08:30:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(6, 'PO-20260710-001', 6, 1, 600000.00, 0.00, 0.00, 5000.00, 605000.00, 'Household items restock', 'completed', '2026-07-10 03:00:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(7, 'PO-20260720-9525', 5, 1, 55000.00, 5500.00, 2475.00, 0.00, 51975.00, '', 'completed', '2026-07-20 03:44:22', '2026-07-20 03:44:22', '2026-07-20 03:44:22');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_items`
--

CREATE TABLE `purchase_items` (
  `purchase_item_id` int(11) NOT NULL,
  `purchase_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `cost_price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_items`
--

INSERT INTO `purchase_items` (`purchase_item_id`, `purchase_id`, `product_id`, `quantity`, `cost_price`, `total`, `created_at`) VALUES
(1, 1, 1, 50, 45000.00, 2250000.00, '2026-07-19 07:43:49'),
(2, 1, 2, 50, 28000.00, 1400000.00, '2026-07-19 07:43:49'),
(3, 1, 5, 100, 2000.00, 200000.00, '2026-07-19 07:43:49'),
(4, 1, 13, 50, 800.00, 40000.00, '2026-07-19 07:43:49'),
(5, 1, 14, 100, 500.00, 50000.00, '2026-07-19 07:43:49'),
(6, 2, 3, 100, 12000.00, 1200000.00, '2026-07-19 07:43:49'),
(7, 2, 4, 100, 5500.00, 550000.00, '2026-07-19 07:43:49'),
(8, 3, 6, 200, 1200.00, 240000.00, '2026-07-19 07:43:49'),
(9, 3, 7, 200, 1100.00, 220000.00, '2026-07-19 07:43:49'),
(10, 3, 8, 100, 1800.00, 180000.00, '2026-07-19 07:43:49'),
(11, 3, 9, 200, 300.00, 60000.00, '2026-07-19 07:43:49'),
(12, 3, 10, 100, 800.00, 80000.00, '2026-07-19 07:43:49'),
(13, 4, 11, 100, 400.00, 40000.00, '2026-07-19 07:43:49'),
(14, 4, 12, 200, 300.00, 60000.00, '2026-07-19 07:43:49'),
(15, 4, 14, 100, 500.00, 50000.00, '2026-07-19 07:43:49'),
(16, 4, 15, 100, 600.00, 60000.00, '2026-07-19 07:43:49'),
(17, 5, 16, 100, 2500.00, 250000.00, '2026-07-19 07:43:49'),
(18, 5, 17, 150, 500.00, 75000.00, '2026-07-19 07:43:49'),
(19, 5, 18, 100, 1200.00, 120000.00, '2026-07-19 07:43:49'),
(20, 5, 19, 80, 2000.00, 160000.00, '2026-07-19 07:43:49'),
(21, 5, 20, 50, 3500.00, 175000.00, '2026-07-19 07:43:49'),
(22, 6, 21, 100, 1500.00, 150000.00, '2026-07-19 07:43:49'),
(23, 6, 22, 80, 2000.00, 160000.00, '2026-07-19 07:43:49'),
(24, 6, 23, 120, 1000.00, 120000.00, '2026-07-19 07:43:49'),
(25, 6, 24, 150, 300.00, 45000.00, '2026-07-19 07:43:49'),
(26, 6, 25, 100, 400.00, 40000.00, '2026-07-19 07:43:49'),
(27, 7, 16, 20, 2500.00, 50000.00, '2026-07-20 03:44:22'),
(28, 7, 17, 10, 500.00, 5000.00, '2026-07-20 03:44:22');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `sale_id` int(11) NOT NULL,
  `sale_no` varchar(50) NOT NULL,
  `user_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `discount_id` int(11) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `tax` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `paid_amount` decimal(10,2) DEFAULT NULL,
  `change_amount` decimal(10,2) DEFAULT NULL,
  `payment_method` enum('cash','card','mobile','credit') DEFAULT 'cash',
  `payment_status` enum('paid','pending','partial') DEFAULT 'paid',
  `status` enum('completed','hold','returned','cancelled') DEFAULT 'completed',
  `sale_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`sale_id`, `sale_no`, `user_id`, `customer_id`, `discount_id`, `subtotal`, `discount_amount`, `tax`, `total_amount`, `paid_amount`, `change_amount`, `payment_method`, `payment_status`, `status`, `sale_date`, `created_at`, `updated_at`) VALUES
(1, 'SALE-20260717-001', 2, 1, NULL, 52000.00, 0.00, 0.00, 52000.00, 52000.00, 0.00, 'cash', 'paid', 'completed', '2026-07-17 01:45:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(2, 'SALE-20260717-002', 2, 2, 1, 67000.00, 6700.00, 0.00, 60300.00, 61000.00, 700.00, 'mobile', 'paid', 'completed', '2026-07-17 03:00:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(3, 'SALE-20260717-003', 3, 3, NULL, 32000.00, 0.00, 0.00, 32000.00, 32000.00, 0.00, 'cash', 'paid', 'completed', '2026-07-17 04:15:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(4, 'SALE-20260717-004', 2, 4, 1, 2200.00, 220.00, 0.00, 1980.00, 2000.00, 20.00, 'card', 'paid', 'completed', '2026-07-17 04:50:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(5, 'SALE-20260717-005', 3, 1, NULL, 1500.00, 0.00, 0.00, 1500.00, 2000.00, 500.00, 'cash', 'paid', 'completed', '2026-07-17 06:30:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(6, 'SALE-20260717-006', 2, 5, 3, 22000.00, 3300.00, 0.00, 18700.00, 19000.00, 300.00, 'cash', 'paid', 'completed', '2026-07-17 08:00:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(7, 'SALE-20260717-007', 3, 6, NULL, 8500.00, 0.00, 0.00, 8500.00, 10000.00, 1500.00, 'mobile', 'paid', 'completed', '2026-07-17 09:15:00', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(8, 'SALE-20260719-2803', 3, 6, 3, 25000.00, 3000.00, 0.00, 22000.00, 25000.00, 3000.00, 'cash', 'paid', 'completed', '2026-07-19 08:19:57', '2026-07-19 08:19:57', '2026-07-19 08:19:57'),
(9, 'SALE-20260719-0035', 3, NULL, 1, 39600.00, 3960.00, 0.00, 35640.00, 36000.00, 360.00, 'cash', 'paid', 'completed', '2026-07-19 08:38:28', '2026-07-19 08:38:28', '2026-07-19 08:38:28'),
(10, 'SALE-20260719-4515', 3, 6, 1, 5700.00, 570.00, 0.00, 5130.00, 5200.00, 70.00, 'cash', 'paid', 'completed', '2026-07-19 09:00:15', '2026-07-19 09:00:15', '2026-07-19 09:00:15'),
(11, 'SALE-20260719-9028', 3, 6, 1, 44000.00, 4400.00, 0.00, 39600.00, 40000.00, 400.00, 'cash', 'paid', 'completed', '2026-07-19 09:19:18', '2026-07-19 09:19:18', '2026-07-19 09:19:18'),
(12, 'SALE-20260719-9576', 3, NULL, NULL, 1400.00, 0.00, 0.00, 1400.00, 1500.00, 100.00, 'cash', 'paid', 'completed', '2026-07-19 09:19:47', '2026-07-19 09:19:47', '2026-07-19 09:19:47'),
(13, 'SALE-20260719-8461', 2, 7, NULL, 1800.00, 0.00, 0.00, 1800.00, 2000.00, 200.00, 'cash', 'paid', 'completed', '2026-07-19 10:09:54', '2026-07-19 10:09:54', '2026-07-19 10:09:54'),
(14, 'SALE-20260719-1080', 2, 6, 1, 32600.00, 3260.00, 0.00, 29340.00, 30000.00, 660.00, 'cash', 'paid', 'completed', '2026-07-19 10:10:41', '2026-07-19 10:10:41', '2026-07-19 10:10:41'),
(15, 'SALE-20260719-7714', 2, 6, 1, 32600.00, 3260.00, 0.00, 29340.00, 30000.00, 660.00, 'cash', 'paid', 'completed', '2026-07-19 10:41:32', '2026-07-19 10:41:32', '2026-07-19 10:41:32'),
(16, 'SALE-20260719-5754', 2, 6, 1, 32000.00, 5800.00, 0.00, 26200.00, 30000.00, 3800.00, 'cash', 'paid', 'completed', '2026-07-19 11:14:40', '2026-07-19 11:14:40', '2026-07-19 11:14:40'),
(17, 'SALE-20260719-0720', 2, 6, 1, 32600.00, 3660.00, 0.00, 28940.00, 30000.00, 1060.00, 'cash', 'paid', 'completed', '2026-07-19 11:16:45', '2026-07-19 11:16:45', '2026-07-19 11:16:45'),
(18, 'SALE-20260719-9163', 2, 1, 1, 32000.00, 3200.00, 0.00, 28800.00, 30000.00, 1200.00, 'cash', 'paid', 'completed', '2026-07-19 11:19:29', '2026-07-19 11:19:29', '2026-07-19 11:19:29'),
(19, 'SALE-20260719-2501', 2, 6, 1, 32000.00, 3900.00, 0.00, 28100.00, 30000.00, 1900.00, 'cash', 'paid', 'completed', '2026-07-19 11:20:32', '2026-07-19 11:20:32', '2026-07-19 11:20:32'),
(20, 'SALE-20260719-9634', 2, NULL, 1, 32000.00, 3200.00, 0.00, 28800.00, 30000.00, 1200.00, 'cash', 'paid', 'completed', '2026-07-19 11:50:24', '2026-07-19 11:50:24', '2026-07-19 11:50:24'),
(21, 'SALE-20260719-6608', 2, 4, 1, 32000.00, 3200.00, 0.00, 28800.00, 30000.00, 1200.00, 'cash', 'paid', 'completed', '2026-07-19 11:51:11', '2026-07-19 11:51:11', '2026-07-19 11:51:11'),
(22, 'SALE-20260719-9029', 2, 7, 1, 12000.00, 1200.00, 0.00, 10800.00, 12000.00, 1200.00, 'cash', 'paid', 'completed', '2026-07-19 11:51:49', '2026-07-19 11:51:49', '2026-07-19 11:51:49'),
(23, 'SALE-20260719-2032', 2, 2, 1, 64000.00, 6400.00, 0.00, 57600.00, 60000.00, 2400.00, 'cash', 'paid', 'completed', '2026-07-19 11:52:32', '2026-07-19 11:52:32', '2026-07-19 11:52:32'),
(24, 'SALE-20260719-6413', 2, 2, 1, 36000.00, 4800.00, 0.00, 31200.00, 32000.00, 800.00, 'cash', 'paid', 'completed', '2026-07-19 11:54:39', '2026-07-19 11:54:39', '2026-07-19 11:54:39'),
(25, 'SALE-20260719-5749', 3, NULL, 1, 32600.00, 3260.00, 0.00, 29340.00, 30000.00, 660.00, 'cash', 'paid', 'completed', '2026-07-19 12:17:03', '2026-07-19 12:17:03', '2026-07-19 12:17:03'),
(26, 'SALE-20260725-3653', 2, NULL, 1, 7900.00, 790.00, 0.00, 7110.00, 7300.00, 190.00, 'cash', 'paid', 'completed', '2026-07-25 07:03:40', '2026-07-25 07:03:40', '2026-07-25 07:03:40'),
(27, 'SALE-20260725-3047', 2, 6, 1, 34400.00, 3840.00, 0.00, 30560.00, 31000.00, 440.00, 'cash', 'paid', 'completed', '2026-07-25 07:05:08', '2026-07-25 07:05:08', '2026-07-25 07:05:08');

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `sale_item_id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`sale_item_id`, `sale_id`, `product_id`, `quantity`, `price`, `discount`, `total`, `created_at`) VALUES
(1, 1, 1, 1, 52000.00, 0.00, 52000.00, '2026-07-19 07:43:49'),
(2, 2, 1, 1, 52000.00, 0.00, 52000.00, '2026-07-19 07:43:49'),
(3, 2, 3, 1, 15000.00, 0.00, 15000.00, '2026-07-19 07:43:49'),
(4, 3, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 07:43:49'),
(5, 4, 16, 1, 3500.00, 0.00, 3500.00, '2026-07-19 07:43:49'),
(6, 4, 17, 2, 800.00, 0.00, 1600.00, '2026-07-19 07:43:49'),
(7, 5, 6, 1, 1500.00, 0.00, 1500.00, '2026-07-19 07:43:49'),
(8, 6, 29, 1, 18000.00, 0.00, 18000.00, '2026-07-19 07:43:49'),
(9, 6, 28, 1, 4500.00, 0.00, 4500.00, '2026-07-19 07:43:49'),
(10, 7, 24, 3, 500.00, 0.00, 1500.00, '2026-07-19 07:43:49'),
(11, 7, 25, 2, 600.00, 0.00, 1200.00, '2026-07-19 07:43:49'),
(12, 7, 21, 1, 2000.00, 0.00, 2000.00, '2026-07-19 07:43:49'),
(13, 8, 3, 1, 15000.00, 0.00, 15000.00, '2026-07-19 08:19:57'),
(14, 8, 4, 1, 7000.00, 0.00, 7000.00, '2026-07-19 08:19:57'),
(15, 8, 5, 1, 3000.00, 0.00, 3000.00, '2026-07-19 08:19:57'),
(16, 9, 25, 1, 600.00, 0.00, 600.00, '2026-07-19 08:38:28'),
(17, 9, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 08:38:28'),
(18, 9, 4, 1, 7000.00, 0.00, 7000.00, '2026-07-19 08:38:28'),
(19, 10, 5, 1, 3000.00, 0.00, 3000.00, '2026-07-19 09:00:15'),
(20, 10, 9, 1, 500.00, 0.00, 500.00, '2026-07-19 09:00:15'),
(21, 10, 27, 1, 2200.00, 0.00, 2200.00, '2026-07-19 09:00:15'),
(22, 11, 30, 1, 12000.00, 0.00, 12000.00, '2026-07-19 09:19:18'),
(23, 11, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 09:19:18'),
(24, 12, 7, 1, 1400.00, 0.00, 1400.00, '2026-07-19 09:19:47'),
(25, 13, 10, 1, 1200.00, 0.00, 1200.00, '2026-07-19 10:09:54'),
(26, 13, 25, 1, 600.00, 0.00, 600.00, '2026-07-19 10:09:54'),
(27, 14, 25, 1, 600.00, 0.00, 600.00, '2026-07-19 10:10:41'),
(28, 14, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 10:10:41'),
(29, 15, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 10:41:32'),
(30, 15, 25, 1, 600.00, 0.00, 600.00, '2026-07-19 10:41:32'),
(31, 16, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 11:14:40'),
(32, 17, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 11:16:45'),
(33, 17, 25, 1, 600.00, 0.00, 600.00, '2026-07-19 11:16:45'),
(34, 18, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 11:19:29'),
(35, 19, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 11:20:32'),
(36, 20, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 11:50:24'),
(37, 21, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 11:51:11'),
(38, 22, 30, 1, 12000.00, 0.00, 12000.00, '2026-07-19 11:51:49'),
(39, 23, 2, 2, 32000.00, 0.00, 64000.00, '2026-07-19 11:52:32'),
(40, 24, 29, 2, 18000.00, 0.00, 36000.00, '2026-07-19 11:54:39'),
(41, 25, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-19 12:17:03'),
(42, 25, 25, 1, 600.00, 0.00, 600.00, '2026-07-19 12:17:03'),
(43, 26, 31, 1, 1200.00, 0.00, 1200.00, '2026-07-25 07:03:40'),
(44, 26, 20, 1, 4500.00, 0.00, 4500.00, '2026-07-25 07:03:40'),
(45, 26, 8, 1, 2200.00, 0.00, 2200.00, '2026-07-25 07:03:40'),
(46, 27, 31, 2, 1200.00, 0.00, 2400.00, '2026-07-25 07:05:08'),
(47, 27, 2, 1, 32000.00, 0.00, 32000.00, '2026-07-25 07:05:08');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`setting_id`, `setting_key`, `setting_value`, `description`, `created_at`, `updated_at`) VALUES
(1, 'store_name', 'Family Store', 'Store name', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(2, 'store_phone', '09123456789', 'Store phone number', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(3, 'store_email', 'info@familystore.com', 'Store email', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(4, 'store_address', 'No. 123, Main Road, Yangon, Myanmar', 'Store address', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(5, 'tax_rate', '0', 'Tax percentage', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(6, 'currency', 'Ks', 'Currency symbol', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(7, 'currency_code', 'MMK', 'Currency code', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(8, 'receipt_header', 'FAMILY STORE', 'Receipt header text', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(9, 'receipt_footer', 'Thank you for shopping at Family Store!', 'Receipt footer text', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(10, 'low_stock_alert', '5', 'Low stock alert threshold', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(11, 'timezone', 'Asia/Yangon', 'Store timezone', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(12, 'loyalty_enabled', '1', 'Enable loyalty points system (1=on, 0=off)', '2026-07-19 07:43:49', '2026-07-21 04:56:05'),
(13, 'loyalty_points_rate', '10', 'Points earned per 1,000 MMK spent', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(14, 'loyalty_redemption_rate', '1', '1 point = X MMK (redemption value)', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(15, 'loyalty_min_redemption', '100', 'Minimum points required to redeem', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(16, 'loyalty_max_redemption_percent', '50', 'Maximum discount percentage from points', '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(17, 'loyalty_earn_period', '365', 'Points expiry period in days', '2026-07-19 07:43:49', '2026-07-19 07:43:49');

-- --------------------------------------------------------

--
-- Table structure for table `stock_adjustments`
--

CREATE TABLE `stock_adjustments` (
  `adjustment_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `old_quantity` int(11) DEFAULT NULL,
  `new_quantity` int(11) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `type` enum('increase','decrease','correction') DEFAULT 'increase',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_adjustments`
--

INSERT INTO `stock_adjustments` (`adjustment_id`, `product_id`, `user_id`, `old_quantity`, `new_quantity`, `reason`, `type`, `created_at`) VALUES
(1, 1, 1, 48, 50, 'Physical count correction', 'correction', '2026-07-19 07:43:49'),
(2, 3, 1, 98, 100, 'Found missing Items', 'increase', '2026-07-19 07:43:49'),
(3, 6, 2, 198, 200, 'Found missing items', 'increase', '2026-07-19 07:43:49'),
(4, 11, 2, 195, 200, 'Customer return', 'increase', '2026-07-19 07:43:49'),
(5, 2, 1, 17, 27, 'Found items', 'increase', '2026-07-21 04:10:42'),
(6, 6, 1, 200, 190, 'Damaged items', 'decrease', '2026-07-21 04:13:00');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `supplier_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `is_active` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`supplier_id`, `name`, `contact_person`, `phone`, `email`, `address`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Rice Mill Company', 'U Than Htay', '09123456700', 'thanhtay@ricemill.com', 'East Dagon Township, Yangon', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(2, 'Oil Factory Company', 'Daw Khin May Swe', '09123456701', 'khinmay@oilfactory.com', 'Chan Mya Thar Si Township, Mandalay', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(3, 'Beverage Distributor', 'U Myint Swe', '09123456702', 'myintswe@beverage.com', 'Mayangone Township, Yangon', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(4, 'Snack Distributor', 'Daw San San Aye', '09123456703', 'sansanaye@snacks.com', 'Dawbon Township, Yangon', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(5, 'Cosmetic Distributor', 'U Win Htun', '09123456704', 'wintun@cosmetic.com', 'Kyauktada Township, Yangon', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49'),
(6, 'Household Distributor', 'Daw Than Than Aye', '09123456705', 'thanthanaye@household.com', 'Hlaing Thar Yar Township, Yangon', 1, '2026-07-19 07:43:49', '2026-07-19 07:43:49');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','staff') DEFAULT 'staff',
  `is_active` tinyint(4) DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `full_name`, `email`, `phone`, `role`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'U Kyaw Zaw', 'kyawzaw@familystore.com', '09123456789', 'admin', 1, '2026-07-25 13:25:09', '2026-07-19 07:43:49', '2026-07-25 06:55:09'),
(2, 'staff1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ma Ma', 'mama@familystore.com', '09123456788', 'staff', 1, '2026-07-25 13:30:24', '2026-07-19 07:43:49', '2026-07-25 07:00:24'),
(3, 'staff2', '$2y$10$k4OLjwvOZgz9dJwjyetCc.IhP5QIvibOApC7tV5ngsdxFoxhk3JS6', 'Ko Ko', 'koko@familystore.com', '09123456787', 'staff', 1, '2026-07-20 17:09:20', '2026-07-19 07:43:49', '2026-07-20 10:39:20'),
(4, 'staff3', '$2y$10$xSPRXsF6XXvtnPBqsiVkcuaQeqs2wSdq9/8eiU5NI/IG1AKgG1kG.', 'Soe Bo Bo Hein', 'soebobohein1812@gmail.com', '09767455748', 'staff', 1, NULL, '2026-07-20 04:20:18', '2026-07-20 04:36:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alerts`
--
ALTER TABLE `alerts`
  ADD PRIMARY KEY (`alert_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- Indexes for table `discounts`
--
ALTER TABLE `discounts`
  ADD PRIMARY KEY (`discount_id`);

--
-- Indexes for table `points_history`
--
ALTER TABLE `points_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `sale_id` (`sale_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `preferred_supplier_id` (`preferred_supplier_id`);

--
-- Indexes for table `purchases`
--
ALTER TABLE `purchases`
  ADD PRIMARY KEY (`purchase_id`),
  ADD UNIQUE KEY `purchase_no` (`purchase_no`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `purchase_items`
--
ALTER TABLE `purchase_items`
  ADD PRIMARY KEY (`purchase_item_id`),
  ADD KEY `purchase_id` (`purchase_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`sale_id`),
  ADD UNIQUE KEY `sale_no` (`sale_no`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `discount_id` (`discount_id`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`sale_item_id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  ADD PRIMARY KEY (`adjustment_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`supplier_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alerts`
--
ALTER TABLE `alerts`
  MODIFY `alert_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `discounts`
--
ALTER TABLE `discounts`
  MODIFY `discount_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `points_history`
--
ALTER TABLE `points_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `purchases`
--
ALTER TABLE `purchases`
  MODIFY `purchase_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `purchase_items`
--
ALTER TABLE `purchase_items`
  MODIFY `purchase_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `sale_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `sale_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `setting_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  MODIFY `adjustment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `supplier_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alerts`
--
ALTER TABLE `alerts`
  ADD CONSTRAINT `alerts_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `points_history`
--
ALTER TABLE `points_history`
  ADD CONSTRAINT `points_history_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `points_history_ibfk_2` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`sale_id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`preferred_supplier_id`) REFERENCES `suppliers` (`supplier_id`);

--
-- Constraints for table `purchases`
--
ALTER TABLE `purchases`
  ADD CONSTRAINT `purchases_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`),
  ADD CONSTRAINT `purchases_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `purchase_items`
--
ALTER TABLE `purchase_items`
  ADD CONSTRAINT `purchase_items_ibfk_1` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`purchase_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sales_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sales_ibfk_3` FOREIGN KEY (`discount_id`) REFERENCES `discounts` (`discount_id`) ON DELETE SET NULL;

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `sale_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`sale_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sale_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_adjustments`
--
ALTER TABLE `stock_adjustments`
  ADD CONSTRAINT `stock_adjustments_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stock_adjustments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
