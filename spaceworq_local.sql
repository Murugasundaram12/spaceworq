-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 11:18 AM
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
-- Database: `spaceworq_local`
--

-- --------------------------------------------------------

--
-- Table structure for table `activation_tokens`
--

CREATE TABLE `activation_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `type` varchar(40) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `activation_tokens`
--

INSERT INTO `activation_tokens` (`id`, `user_id`, `token_hash`, `type`, `expires_at`, `used_at`, `created_at`, `updated_at`) VALUES
(1, 3, '034681e4efa67a8c861afbe2256e36a08b455f480577936f26b5d14ba2ced602', 'provider_activation', '2026-11-28 00:35:59', NULL, '2026-11-27 00:35:59', '2026-11-27 00:35:59'),
(2, 7, '9c05b2e3ed4ed285fba54d35f6fdb52efb99cb70d8d1fd9ed796439cadf8a6d2', 'client_activation', '2026-11-28 04:41:07', NULL, '2026-11-27 04:41:07', '2026-11-27 04:41:07');

-- --------------------------------------------------------

--
-- Table structure for table `amenities`
--

CREATE TABLE `amenities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `icon_key` varchar(60) DEFAULT NULL,
  `category` varchar(60) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `amenities`
--

INSERT INTO `amenities` (`id`, `name`, `slug`, `icon_key`, `category`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'High-Speed WiFi', 'high-speed-wifi', 'wifi', NULL, 1, 1, '2026-11-26 05:16:19', '2026-11-26 05:16:19'),
(2, 'Ergonomic Chairs', 'ergonomic-chairs', 'chair', NULL, 1, 2, '2026-11-26 05:16:19', '2026-11-26 05:16:19'),
(3, 'Power Backup', 'power-backup', 'zap', NULL, 1, 3, '2026-11-26 05:16:19', '2026-11-26 05:16:19'),
(4, 'Cafeteria', 'cafeteria', 'coffee', NULL, 1, 4, '2026-11-26 05:16:19', '2026-11-26 05:16:19'),
(5, 'Meeting Rooms', 'meeting-rooms', 'users', NULL, 1, 5, '2026-11-26 05:16:19', '2026-11-26 05:16:19'),
(6, '24/7 Access', '24-7-access', 'clock', NULL, 1, 6, '2026-11-26 05:16:19', '2026-11-26 05:16:19'),
(7, 'Parking', 'parking', 'car', NULL, 1, 7, '2026-11-26 05:16:20', '2026-11-26 05:16:20'),
(8, 'Metro Nearby', 'metro-nearby', 'train', NULL, 1, 8, '2026-11-26 05:16:20', '2026-11-26 05:16:20'),
(9, 'Receptionist', 'receptionist', 'user-check', NULL, 1, 9, '2026-11-26 05:16:20', '2026-11-26 05:16:20'),
(10, 'Gym', 'gym', 'dumbbell', NULL, 1, 10, '2026-11-26 05:16:20', '2026-11-26 05:16:20'),
(11, 'Conference Room', 'conference-room', 'monitor', NULL, 1, 11, '2026-11-26 05:16:20', '2026-11-26 05:16:20'),
(12, 'Security', 'security', 'shield', NULL, 1, 12, '2026-11-26 05:16:21', '2026-11-26 05:16:21'),
(13, 'Elevator', 'elevator', 'arrow-up-down', NULL, 1, 13, '2026-11-26 05:16:21', '2026-11-26 05:16:21'),
(14, 'Wheelchair Access', 'wheelchair-access', 'accessibility', NULL, 1, 14, '2026-11-26 05:16:21', '2026-11-26 05:16:21'),
(15, 'Phone Booths', 'phone-booths', 'phone', NULL, 1, 15, '2026-11-26 05:16:21', '2026-11-26 05:16:21'),
(16, 'Lounge Area', 'lounge-area', 'sofa', NULL, 1, 16, '2026-11-26 05:16:21', '2026-11-26 05:16:21');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_role` varchar(60) DEFAULT NULL,
  `provider_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `auditable_type` varchar(120) DEFAULT NULL,
  `auditable_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `actor_user_id`, `actor_role`, `provider_id`, `action`, `auditable_type`, `auditable_id`, `ip_address`, `user_agent`, `metadata`, `created_at`) VALUES
(1, 3, 'provider', 2, 'auth.provider_registered', 'App\\Models\\Provider', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"provider_slug\":\"muruga-sundaram-workspace\"}', '2026-11-27 00:35:59'),
(2, 4, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 4, '127.0.0.1', 'Symfony', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 01:55:52'),
(3, 5, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 5, '127.0.0.1', 'Symfony', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 01:55:52'),
(4, 4, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 4, '127.0.0.1', 'Python-urllib/3.13', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 01:57:15'),
(5, 5, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 5, '127.0.0.1', 'Python-urllib/3.13', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 01:57:18'),
(6, 4, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 4, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 02:05:22'),
(7, 5, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 5, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 02:05:47'),
(8, 5, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 5, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 02:10:42'),
(9, 4, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 4, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 02:26:16'),
(10, 4, 'provider', NULL, 'auth.web_logout', 'App\\Models\\User', 4, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"guard\":\"web\"}', '2026-11-27 02:27:33'),
(11, 5, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 5, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 02:27:48'),
(12, 5, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 5, '127.0.0.1', NULL, '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 02:51:27'),
(13, 5, 'provider', NULL, 'auth.web_logout', 'App\\Models\\User', 5, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"guard\":\"web\"}', '2026-11-27 02:59:06'),
(14, 5, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 5, '127.0.0.1', NULL, '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 03:11:46'),
(15, 4, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 4, '127.0.0.1', NULL, '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 03:11:48'),
(16, 6, 'super_admin', NULL, 'admin.super_admin_provisioned', 'App\\Models\\User', 6, '127.0.0.1', 'Symfony', '{\"source\":\"cli_secure_provision\",\"email\":\"admin@spaceworq.local\"}', '2026-11-27 03:50:58'),
(17, 3, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 3, '127.0.0.1', NULL, '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 03:51:35'),
(18, 6, 'super_admin', NULL, 'auth.web_login', 'App\\Models\\User', 6, '127.0.0.1', NULL, '{\"user_type\":\"super_admin\",\"guard\":\"web\"}', '2026-11-27 03:51:37'),
(19, 2, 'customer', NULL, 'auth.web_login', 'App\\Models\\User', 2, '127.0.0.1', NULL, '{\"user_type\":\"customer\",\"guard\":\"web\"}', '2026-11-27 04:33:39'),
(20, 2, 'customer', NULL, 'auth.web_login', 'App\\Models\\User', 2, '127.0.0.1', NULL, '{\"user_type\":\"customer\",\"guard\":\"web\"}', '2026-11-27 04:33:41'),
(21, 3, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 3, '127.0.0.1', NULL, '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 04:33:44'),
(22, 4, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 4, '127.0.0.1', NULL, '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 04:36:09'),
(23, 5, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 5, '127.0.0.1', NULL, '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 04:36:10'),
(24, 7, 'customer', NULL, 'auth.customer_registered', 'App\\Models\\User', 7, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"email\":\"testing@gmail.com\"}', '2026-11-27 04:41:07'),
(25, 3, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 04:43:10'),
(26, 3, 'provider', NULL, 'auth.web_logout', 'App\\Models\\User', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"guard\":\"web\"}', '2026-11-27 04:44:11'),
(27, 3, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-27 04:44:36'),
(28, NULL, 'customer', NULL, 'auth.customer_registered', 'App\\Models\\User', 8, '127.0.0.1', NULL, '{\"email\":\"qa.autoactive.1795775041@spaceworq.local\",\"auto_activated\":true}', '2026-11-27 04:54:02'),
(29, 3, 'provider', NULL, 'auth.web_logout', 'App\\Models\\User', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"guard\":\"web\"}', '2026-11-27 05:01:43'),
(30, 9, 'customer', NULL, 'auth.customer_registered', 'App\\Models\\User', 9, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"email\":\"test@gmail.com\",\"auto_activated\":true}', '2026-11-27 05:02:39'),
(31, NULL, 'customer', NULL, 'auth.customer_registered', 'App\\Models\\User', 10, '127.0.0.1', NULL, '{\"email\":\"qa.home.reg.1795776486@spaceworq.local\",\"auto_activated\":true}', '2026-11-27 05:18:07'),
(32, 2, 'customer', NULL, 'auth.web_login', 'App\\Models\\User', 2, '127.0.0.1', NULL, '{\"user_type\":\"customer\",\"guard\":\"web\"}', '2026-11-27 05:18:10'),
(33, 9, 'customer', NULL, 'auth.web_logout', 'App\\Models\\User', 9, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"guard\":\"web\"}', '2026-11-27 05:20:05'),
(34, 9, 'customer', NULL, 'auth.web_login', 'App\\Models\\User', 9, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"customer\",\"guard\":\"web\"}', '2026-11-27 05:20:32'),
(35, 9, 'customer', NULL, 'public.partner_inquiry_submitted', 'App\\Models\\PartnerInquiry', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"inquiry_type\":\"WORKSPACE_PROVIDER\",\"city_name\":\"Pune\"}', '2026-11-27 05:56:56'),
(36, 3, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-29 23:05:34'),
(37, 6, 'super_admin', NULL, 'auth.web_login', 'App\\Models\\User', 6, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"super_admin\",\"guard\":\"web\"}', '2026-11-30 00:48:46'),
(38, 6, 'super_admin', NULL, 'auth.web_logout', 'App\\Models\\User', 6, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"guard\":\"web\"}', '2026-11-30 01:49:49'),
(39, 6, 'super_admin', NULL, 'auth.web_login', 'App\\Models\\User', 6, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"super_admin\",\"guard\":\"web\"}', '2026-11-30 01:55:42'),
(40, 6, 'super_admin', NULL, 'auth.web_login', 'App\\Models\\User', 6, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"super_admin\",\"guard\":\"web\"}', '2026-11-30 02:15:53'),
(41, 6, 'super_admin', NULL, 'auth.web_logout', 'App\\Models\\User', 6, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"guard\":\"web\"}', '2026-11-30 02:30:46'),
(42, 9, 'customer', NULL, 'auth.web_login', 'App\\Models\\User', 9, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"customer\",\"guard\":\"web\"}', '2026-11-30 02:32:14'),
(43, 3, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-30 02:41:29'),
(44, 3, 'provider', 2, 'workspace.created', 'App\\Models\\Workspace', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"code\":\"LTL-CHEYBD4\",\"status\":\"In Review\"}', '2026-11-30 02:43:31'),
(45, 6, 'super_admin', NULL, 'auth.web_login', 'App\\Models\\User', 6, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"super_admin\",\"guard\":\"web\"}', '2026-11-30 02:43:58'),
(46, 6, 'super_admin', 2, 'admin.workspace_approve', 'App\\Models\\Workspace', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"decision\":\"APPROVE\",\"notes\":null}', '2026-11-30 02:44:15'),
(47, 3, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-30 02:56:01'),
(48, 6, 'super_admin', NULL, 'auth.web_login', 'App\\Models\\User', 6, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"super_admin\",\"guard\":\"web\"}', '2026-11-30 06:17:14'),
(49, 6, 'super_admin', NULL, 'auth.web_logout', 'App\\Models\\User', 6, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"guard\":\"web\"}', '2026-11-30 06:32:33'),
(50, 3, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-11-30 06:54:27'),
(51, 3, 'provider', 2, 'workspace.updated', 'App\\Models\\Workspace', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"code\":\"LTL-CHEYBD4\"}', '2026-11-30 06:55:03'),
(52, 3, 'provider', 2, 'workspace.updated', 'App\\Models\\Workspace', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"code\":\"LTL-CHEYBD4\"}', '2026-11-30 06:55:43'),
(53, 9, 'customer', NULL, 'auth.web_login', 'App\\Models\\User', 9, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"customer\",\"guard\":\"web\"}', '2026-12-01 00:09:47'),
(54, 9, 'customer', 2, 'reserve_request.created', 'App\\Models\\ReserveRequest', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"request_code\":\"RSV-BXF9JTPV\",\"workspace_id\":2}', '2026-12-01 00:09:58'),
(55, 3, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-12-01 00:10:29'),
(56, 3, 'provider', 2, 'provider.reserve_request_assigned', 'App\\Models\\ReserveRequest', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"assigned_provider_user_id\":1}', '2026-12-01 00:10:41'),
(57, 3, 'provider', 2, 'provider.reserve_request_updated', 'App\\Models\\ReserveRequest', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"status\":\"Completed\"}', '2026-12-01 00:10:49'),
(58, 3, 'provider', 2, 'provider.reserve_request_updated', 'App\\Models\\ReserveRequest', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"status\":\"Rejected\"}', '2026-12-01 00:11:32'),
(59, 3, 'provider', 2, 'provider.reserve_request_updated', 'App\\Models\\ReserveRequest', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"status\":\"Completed\"}', '2026-12-01 00:45:46'),
(60, 3, 'provider', 2, 'provider.role_created', 'App\\Models\\ProviderRole', 4, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"role_name\":\"manager\"}', '2026-12-01 00:51:02'),
(61, 9, 'customer', NULL, 'auth.web_login', 'App\\Models\\User', 9, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"customer\",\"guard\":\"web\"}', '2026-12-01 02:25:17'),
(62, 9, 'customer', 2, 'reserve_request.created', 'App\\Models\\ReserveRequest', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"request_code\":\"RSV-1W3V8EFG\",\"workspace_id\":2}', '2026-12-01 02:32:22'),
(63, 3, 'provider', NULL, 'auth.web_login', 'App\\Models\\User', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '{\"user_type\":\"provider\",\"guard\":\"web\"}', '2026-12-01 02:33:49');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_reference` varchar(40) NOT NULL,
  `idempotency_key` varchar(100) DEFAULT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `customer_user_id` bigint(20) UNSIGNED NOT NULL,
  `assigned_provider_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `booking_type` varchar(32) NOT NULL DEFAULT 'INSTANT_BOOKING',
  `booking_date` date NOT NULL,
  `slot` varchar(32) NOT NULL DEFAULT 'fullday',
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `seat_count` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `subtotal_amount` decimal(12,2) NOT NULL,
  `coupon_id` bigint(20) UNSIGNED DEFAULT NULL,
  `coupon_code` varchar(50) DEFAULT NULL,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `taxable_amount` decimal(12,2) NOT NULL,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `status` varchar(32) NOT NULL DEFAULT 'PENDING_PAYMENT',
  `payment_status` varchar(32) NOT NULL DEFAULT 'UNPAID',
  `hold_expires_at` timestamp NULL DEFAULT NULL,
  `contact_name` varchar(150) NOT NULL,
  `contact_email` varchar(180) NOT NULL,
  `contact_phone` varchar(30) NOT NULL,
  `remarks` text DEFAULT NULL,
  `checkin_token` varchar(64) DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `booking_items`
--

CREATE TABLE `booking_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `workspace_listing_config_id` bigint(20) UNSIGNED DEFAULT NULL,
  `item_label` varchar(180) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `line_total` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('laravel_cache_097b7e659babb5794ac0eee75aa8204a', 'i:1;', 1796112289),
('laravel_cache_097b7e659babb5794ac0eee75aa8204a:timer', 'i:1796112289;', 1796112289),
('laravel_cache_1f4d2541275befb41c7f22fb9e91b65e', 'i:1;', 1795776547),
('laravel_cache_1f4d2541275befb41c7f22fb9e91b65e:timer', 'i:1795776546;', 1795776546),
('laravel_cache_21cf2129b1dfbdeabcfa663f4f15686f', 'i:3;', 1796025754),
('laravel_cache_21cf2129b1dfbdeabcfa663f4f15686f:timer', 'i:1796025754;', 1796025754),
('laravel_cache_317c35124dc8c27b05a13fd9cb83fd24', 'i:1;', 1795775101),
('laravel_cache_317c35124dc8c27b05a13fd9cb83fd24:timer', 'i:1795775101;', 1795775101),
('laravel_cache_38d4318aa8356e5f14c55b8320d3fb77', 'i:1;', 1795774030),
('laravel_cache_38d4318aa8356e5f14c55b8320d3fb77:timer', 'i:1795774030;', 1795774030),
('laravel_cache_47f64679e6d1a80554b3d9ae8cafe1d9', 'i:1;', 1796039279),
('laravel_cache_47f64679e6d1a80554b3d9ae8cafe1d9:timer', 'i:1796039279;', 1796039279),
('laravel_cache_5795cd838702386d8585d965f83e6c22', 'i:1;', 1795774028),
('laravel_cache_5795cd838702386d8585d965f83e6c22:timer', 'i:1795774028;', 1795774028),
('laravel_cache_954131e2dd1b5bb7eb1436a962e6ec34', 'i:1;', 1795776550),
('laravel_cache_954131e2dd1b5bb7eb1436a962e6ec34:timer', 'i:1795776550;', 1795776550),
('laravel_cache_b3a5a873422d63c96231cccad7bfd082', 'i:1;', 1796111777),
('laravel_cache_b3a5a873422d63c96231cccad7bfd082:timer', 'i:1796111777;', 1796111777),
('laravel_cache_bf33e4e61cce1318536fbf4ba357f6dc', 'i:1;', 1796026297),
('laravel_cache_bf33e4e61cce1318536fbf4ba357f6dc:timer', 'i:1796026297;', 1796026297),
('laravel_cache_c6dda76d1db0999c23b33a785214bf0f', 'i:1;', 1796112202),
('laravel_cache_c6dda76d1db0999c23b33a785214bf0f:timer', 'i:1796112202;', 1796112202),
('laravel_cache_e2d36bacd6737eb310c0c177dd538d9e', 'i:1;', 1796039293),
('laravel_cache_e2d36bacd6737eb310c0c177dd538d9e:timer', 'i:1796039293;', 1796039293),
('laravel_cache_spatie.permission.cache', 'a:3:{s:5:\"alias\";a:4:{s:1:\"a\";s:2:\"id\";s:1:\"b\";s:4:\"name\";s:1:\"c\";s:10:\"guard_name\";s:1:\"r\";s:5:\"roles\";}s:11:\"permissions\";a:21:{i:0;a:4:{s:1:\"a\";i:1;s:1:\"b\";s:10:\"admin.read\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:1;}}i:1;a:4:{s:1:\"a\";i:2;s:1:\"b\";s:22:\"admin.providers.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:1;}}i:2;a:4:{s:1:\"a\";i:3;s:1:\"b\";s:24:\"admin.workspaces.approve\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:1;}}i:3;a:4:{s:1:\"a\";i:4;s:1:\"b\";s:24:\"admin.master_data.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:1;}}i:4;a:4:{s:1:\"a\";i:5;s:1:\"b\";s:21:\"admin.bookings.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:1;}}i:5;a:4:{s:1:\"a\";i:6;s:1:\"b\";s:20:\"admin.coupons.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:1;}}i:6;a:4:{s:1:\"a\";i:7;s:1:\"b\";s:19:\"admin.payments.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:1;}}i:7;a:4:{s:1:\"a\";i:8;s:1:\"b\";s:20:\"admin.support.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:1;}}i:8;a:4:{s:1:\"a\";i:9;s:1:\"b\";s:21:\"admin.settings.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:1;}}i:9;a:4:{s:1:\"a\";i:10;s:1:\"b\";s:21:\"admin.audit_logs.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:1;}}i:10;a:4:{s:1:\"a\";i:11;s:1:\"b\";s:24:\"providers.dashboard.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:3:{i:0;i:1;i:1;i:2;i:2;i:3;}}i:11;a:4:{s:1:\"a\";i:12;s:1:\"b\";s:34:\"providers.workspaceManagement.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:12;a:4:{s:1:\"a\";i:13;s:1:\"b\";s:21:\"providers.floors.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:13;a:4:{s:1:\"a\";i:14;s:1:\"b\";s:20:\"providers.users.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:14;a:4:{s:1:\"a\";i:15;s:1:\"b\";s:29:\"providers.roleManagement.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:15;a:4:{s:1:\"a\";i:16;s:1:\"b\";s:30:\"providers.reserveRequests.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:16;a:4:{s:1:\"a\";i:17;s:1:\"b\";s:37:\"providers.instantBookingRequests.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:17;a:4:{s:1:\"a\";i:18;s:1:\"b\";s:22:\"providers.reports.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:18;a:4:{s:1:\"a\";i:19;s:1:\"b\";s:29:\"providers.layoutDesigner.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:19;a:4:{s:1:\"a\";i:20;s:1:\"b\";s:30:\"providers.templateMapping.view\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:2:{i:0;i:1;i:1;i:2;}}i:20;a:4:{s:1:\"a\";i:21;s:1:\"b\";s:20:\"admin.reviews.manage\";s:1:\"c\";s:3:\"web\";s:1:\"r\";a:1:{i:0;i:1;}}}s:5:\"roles\";a:3:{i:0;a:3:{s:1:\"a\";i:1;s:1:\"b\";s:11:\"super_admin\";s:1:\"c\";s:3:\"web\";}i:1;a:3:{s:1:\"a\";i:2;s:1:\"b\";s:14:\"provider_owner\";s:1:\"c\";s:3:\"web\";}i:2;a:3:{s:1:\"a\";i:3;s:1:\"b\";s:14:\"provider_staff\";s:1:\"c\";s:3:\"web\";}}}', 1796105927);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cancellation_records`
--

CREATE TABLE `cancellation_records` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `cancelled_by_user_id` bigint(20) UNSIGNED NOT NULL,
  `reason` text DEFAULT NULL,
  `policy_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`policy_snapshot`)),
  `refundable_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `cancelled_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cities`
--

CREATE TABLE `cities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `state` varchar(120) DEFAULT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'India',
  `image_path` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cities`
--

INSERT INTO `cities` (`id`, `name`, `slug`, `state`, `country`, `image_path`, `latitude`, `longitude`, `is_featured`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Bengaluru', 'bengaluru', 'Karnataka', 'India', NULL, 12.9716000, 77.5946000, 1, 1, 1, '2026-11-26 05:16:16', '2026-11-26 05:16:16'),
(2, 'Chennai', 'chennai', 'Tamil Nadu', 'India', NULL, 13.0827000, 80.2707000, 1, 1, 2, '2026-11-26 05:16:16', '2026-11-26 05:16:16'),
(3, 'Mumbai', 'mumbai', 'Maharashtra', 'India', NULL, 19.0760000, 72.8777000, 1, 1, 3, '2026-11-26 05:16:16', '2026-11-26 05:16:16'),
(4, 'Delhi NCR', 'delhi-ncr', 'Delhi', 'India', NULL, 28.6139000, 77.2090000, 1, 1, 4, '2026-11-26 05:16:16', '2026-11-26 05:16:16'),
(5, 'Hyderabad', 'hyderabad', 'Telangana', 'India', NULL, 17.3850000, 78.4867000, 1, 1, 5, '2026-11-26 05:16:16', '2026-11-26 05:16:16'),
(6, 'Pune', 'pune', 'Maharashtra', 'India', NULL, 18.5204000, 73.8567000, 1, 1, 6, '2026-11-26 05:16:17', '2026-11-26 05:16:17');

-- --------------------------------------------------------

--
-- Table structure for table `consultations`
--

CREATE TABLE `consultations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `company_name` varchar(180) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(180) DEFAULT NULL,
  `city_name` varchar(120) NOT NULL,
  `category_interest` varchar(120) DEFAULT NULL,
  `seats_range` varchar(60) DEFAULT NULL,
  `workspace_id` bigint(20) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'NEW',
  `handled_by` bigint(20) UNSIGNED DEFAULT NULL,
  `handled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(50) NOT NULL,
  `title` varchar(150) NOT NULL,
  `discount_type` varchar(20) NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `max_discount_amount` decimal(10,2) DEFAULT NULL,
  `min_order_amount` decimal(10,2) DEFAULT NULL,
  `applicable_category_code` varchar(50) DEFAULT NULL,
  `usage_limit` int(10) UNSIGNED DEFAULT NULL,
  `per_user_limit` int(10) UNSIGNED DEFAULT NULL,
  `used_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `starts_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupon_usages`
--

CREATE TABLE `coupon_usages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `coupon_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `discount_amount` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_profiles`
--

CREATE TABLE `customer_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `company_name` varchar(180) DEFAULT NULL,
  `gstin` varchar(32) DEFAULT NULL,
  `preferred_city_id` bigint(20) UNSIGNED DEFAULT NULL,
  `billing_address` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_profiles`
--

INSERT INTO `customer_profiles` (`id`, `user_id`, `company_name`, `gstin`, `preferred_city_id`, `billing_address`, `created_at`, `updated_at`) VALUES
(1, 7, NULL, NULL, NULL, NULL, '2026-11-27 04:41:07', '2026-11-27 04:41:07'),
(3, 9, NULL, NULL, NULL, NULL, '2026-11-27 05:02:39', '2026-11-27 05:02:39');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `floor_template_mappings`
--

CREATE TABLE `floor_template_mappings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `workspace_floor_id` bigint(20) UNSIGNED NOT NULL,
  `layout_template_id` bigint(20) UNSIGNED NOT NULL,
  `mapped_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_reservations`
--

CREATE TABLE `inventory_reservations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `reservation_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `seats_reserved` int(10) UNSIGNED NOT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'HELD',
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `layout_templates`
--

CREATE TABLE `layout_templates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `elements` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`elements`)),
  `elements_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_seats` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `localities`
--

CREATE TABLE `localities` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `city_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `pincode` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_26_104132_create_permission_tables', 2),
(5, '2026_11_26_104133_create_personal_access_tokens_table', 2),
(6, '2026_11_26_110001_extend_users_and_create_otp_verifications_table', 2),
(7, '2026_11_26_110002_create_master_data_tables', 2),
(8, '2026_11_26_110003_create_provider_tables', 2),
(9, '2026_11_26_110004_create_workspace_and_layout_tables', 2),
(10, '2026_11_26_110005_create_customer_tables', 2),
(11, '2026_11_26_110006_create_booking_and_payment_tables', 2),
(12, '2026_11_26_110007_create_platform_tables', 2),
(13, '2026_11_26_120001_scope_idempotency_keys_by_customer', 3),
(14, '2026_11_27_000001_add_onboarding_moderation_and_admin_tracking_columns', 4);

-- --------------------------------------------------------

--
-- Table structure for table `model_has_permissions`
--

CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `model_has_roles`
--

CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `model_has_roles`
--

INSERT INTO `model_has_roles` (`role_id`, `model_type`, `model_id`) VALUES
(1, 'App\\Models\\User', 6),
(2, 'App\\Models\\User', 3),
(2, 'App\\Models\\User', 4),
(2, 'App\\Models\\User', 5),
(4, 'App\\Models\\User', 7),
(4, 'App\\Models\\User', 9);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) UNSIGNED NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at`, `created_at`, `updated_at`) VALUES
('17f6fc08-2b73-4363-bef2-039aedb7a1ca', 'App\\Notifications\\ReserveRequestStatusNotification', 'App\\Models\\User', 9, '{\"type\":\"reserve_request_status\",\"event\":\"submitted\",\"reserve_request_id\":2,\"request_code\":\"RSV-1W3V8EFG\",\"workspace_id\":2,\"status\":\"Open\"}', NULL, '2026-12-01 02:32:22', '2026-12-01 02:32:22'),
('27685378-3c34-44be-8d30-265056467107', 'App\\Notifications\\ProviderApprovalNotification', 'App\\Models\\User', 3, '{\"type\":\"provider_approval\",\"entity_type\":\"Workspace\",\"entity_id\":2,\"entity_name\":\"Workefella\",\"decision\":\"APPROVE\",\"remarks\":null}', NULL, '2026-11-30 02:44:15', '2026-11-30 02:44:15'),
('3e394ddc-d303-4cb5-933f-d03f1ec7194e', 'App\\Notifications\\ReserveRequestStatusNotification', 'App\\Models\\User', 9, '{\"type\":\"reserve_request_status\",\"event\":\"rejected\",\"reserve_request_id\":1,\"request_code\":\"RSV-BXF9JTPV\",\"workspace_id\":2,\"status\":\"Rejected\"}', NULL, '2026-12-01 00:11:32', '2026-12-01 00:11:32'),
('51230222-b6c3-4d9c-b39f-7d88f9b1617a', 'App\\Notifications\\ReserveRequestStatusNotification', 'App\\Models\\User', 9, '{\"type\":\"reserve_request_status\",\"event\":\"completed\",\"reserve_request_id\":1,\"request_code\":\"RSV-BXF9JTPV\",\"workspace_id\":2,\"status\":\"Completed\"}', NULL, '2026-12-01 00:45:46', '2026-12-01 00:45:46'),
('8e4b8104-e334-43c7-b52e-e323847ac287', 'App\\Notifications\\AccountActivationNotification', 'App\\Models\\User', 7, '{\"type\":\"client_activation\",\"message\":\"Account activation email generated.\"}', NULL, '2026-11-27 04:41:07', '2026-11-27 04:41:07'),
('9682d377-72c3-4b65-a9b1-9fb005496a56', 'App\\Notifications\\ReserveRequestStatusNotification', 'App\\Models\\User', 9, '{\"type\":\"reserve_request_status\",\"event\":\"submitted\",\"reserve_request_id\":1,\"request_code\":\"RSV-BXF9JTPV\",\"workspace_id\":2,\"status\":\"Open\"}', NULL, '2026-12-01 00:09:58', '2026-12-01 00:09:58'),
('c08addaa-cafb-42ba-abd4-54422fd2f54d', 'App\\Notifications\\AccountActivationNotification', 'App\\Models\\User', 3, '{\"type\":\"provider_activation\",\"message\":\"Account activation email generated.\"}', NULL, '2026-11-27 00:35:59', '2026-11-27 00:35:59'),
('e3ff6733-019b-4587-843f-5b1e22c4d65f', 'App\\Notifications\\ReserveRequestStatusNotification', 'App\\Models\\User', 9, '{\"type\":\"reserve_request_status\",\"event\":\"completed\",\"reserve_request_id\":1,\"request_code\":\"RSV-BXF9JTPV\",\"workspace_id\":2,\"status\":\"Completed\"}', NULL, '2026-12-01 00:10:49', '2026-12-01 00:10:49');

-- --------------------------------------------------------

--
-- Table structure for table `otp_verifications`
--

CREATE TABLE `otp_verifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `channel` varchar(20) NOT NULL,
  `identifier` varchar(150) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `purpose` varchar(40) NOT NULL DEFAULT 'login',
  `attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `partner_inquiries`
--

CREATE TABLE `partner_inquiries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `inquiry_type` varchar(40) NOT NULL,
  `entity_name` varchar(200) NOT NULL,
  `city_name` varchar(120) NOT NULL,
  `locality` varchar(180) DEFAULT NULL,
  `total_desks` int(10) UNSIGNED DEFAULT NULL,
  `desk_price` decimal(12,2) DEFAULT NULL,
  `total_area_sqft` int(10) UNSIGNED DEFAULT NULL,
  `floor_plate_sqft` int(10) UNSIGNED DEFAULT NULL,
  `partnership_model` varchar(80) DEFAULT NULL,
  `construction_stage` varchar(80) DEFAULT NULL,
  `expected_completion` varchar(80) DEFAULT NULL,
  `indicative_rent` varchar(80) DEFAULT NULL,
  `developer_brand` varchar(180) DEFAULT NULL,
  `contact_name` varchar(150) NOT NULL,
  `contact_phone` varchar(30) NOT NULL,
  `contact_email` varchar(180) NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'NEW',
  `admin_notes` text DEFAULT NULL,
  `handled_by` bigint(20) UNSIGNED DEFAULT NULL,
  `handled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `partner_inquiries`
--

INSERT INTO `partner_inquiries` (`id`, `user_id`, `inquiry_type`, `entity_name`, `city_name`, `locality`, `total_desks`, `desk_price`, `total_area_sqft`, `floor_plate_sqft`, `partnership_model`, `construction_stage`, `expected_completion`, `indicative_rent`, `developer_brand`, `contact_name`, `contact_phone`, `contact_email`, `status`, `admin_notes`, `handled_by`, `handled_at`, `created_at`, `updated_at`) VALUES
(1, 9, 'WORKSPACE_PROVIDER', 'Audra Stephenson', 'Pune', 'Officia qui rem erro', 32, 440.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Et repellendus Ulla', '+1 (519) 447-8798', 'pudityx@mailinator.com', 'NEW', NULL, NULL, NULL, '2026-11-27 05:56:55', '2026-11-27 05:56:55');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_transactions`
--

CREATE TABLE `payment_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `customer_user_id` bigint(20) UNSIGNED NOT NULL,
  `gateway` varchar(40) NOT NULL,
  `idempotency_key` varchar(100) NOT NULL,
  `gateway_order_id` varchar(120) DEFAULT NULL,
  `gateway_payment_id` varchar(120) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'INR',
  `status` varchar(32) NOT NULL DEFAULT 'CREATED',
  `failure_reason` text DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `gateway_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`gateway_payload`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
(1, 'admin.read', 'web', '2026-11-26 05:16:04', '2026-11-26 05:16:04'),
(2, 'admin.providers.manage', 'web', '2026-11-26 05:16:04', '2026-11-26 05:16:04'),
(3, 'admin.workspaces.approve', 'web', '2026-11-26 05:16:05', '2026-11-26 05:16:05'),
(4, 'admin.master_data.manage', 'web', '2026-11-26 05:16:06', '2026-11-26 05:16:06'),
(5, 'admin.bookings.manage', 'web', '2026-11-26 05:16:06', '2026-11-26 05:16:06'),
(6, 'admin.coupons.manage', 'web', '2026-11-26 05:16:06', '2026-11-26 05:16:06'),
(7, 'admin.payments.view', 'web', '2026-11-26 05:16:07', '2026-11-26 05:16:07'),
(8, 'admin.support.manage', 'web', '2026-11-26 05:16:07', '2026-11-26 05:16:07'),
(9, 'admin.settings.manage', 'web', '2026-11-26 05:16:08', '2026-11-26 05:16:08'),
(10, 'admin.audit_logs.view', 'web', '2026-11-26 05:16:08', '2026-11-26 05:16:08'),
(11, 'providers.dashboard.view', 'web', '2026-11-26 05:16:09', '2026-11-26 05:16:09'),
(12, 'providers.workspaceManagement.view', 'web', '2026-11-26 05:16:09', '2026-11-26 05:16:09'),
(13, 'providers.floors.view', 'web', '2026-11-26 05:16:10', '2026-11-26 05:16:10'),
(14, 'providers.users.view', 'web', '2026-11-26 05:16:10', '2026-11-26 05:16:10'),
(15, 'providers.roleManagement.view', 'web', '2026-11-26 05:16:10', '2026-11-26 05:16:10'),
(16, 'providers.reserveRequests.view', 'web', '2026-11-26 05:16:11', '2026-11-26 05:16:11'),
(17, 'providers.instantBookingRequests.view', 'web', '2026-11-26 05:16:11', '2026-11-26 05:16:11'),
(18, 'providers.reports.view', 'web', '2026-11-26 05:16:12', '2026-11-26 05:16:12'),
(19, 'providers.layoutDesigner.view', 'web', '2026-11-26 05:16:12', '2026-11-26 05:16:12'),
(20, 'providers.templateMapping.view', 'web', '2026-11-26 05:16:13', '2026-11-26 05:16:13'),
(21, 'admin.reviews.manage', 'web', '2026-11-26 06:19:58', '2026-11-26 06:19:58');

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `providers`
--

CREATE TABLE `providers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `owner_user_id` bigint(20) UNSIGNED NOT NULL,
  `company_name` varchar(180) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `brand_name` varchar(180) DEFAULT NULL,
  `business_email` varchar(180) NOT NULL,
  `business_phone` varchar(30) DEFAULT NULL,
  `gstin` varchar(32) DEFAULT NULL,
  `pan` varchar(20) DEFAULT NULL,
  `city_id` bigint(20) UNSIGNED DEFAULT NULL,
  `address` text DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'PENDING_VERIFICATION',
  `kyc_status` varchar(32) NOT NULL DEFAULT 'NOT_SUBMITTED',
  `kyc_notes` text DEFAULT NULL,
  `status_reason` text DEFAULT NULL,
  `status_updated_at` timestamp NULL DEFAULT NULL,
  `status_updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `providers`
--

INSERT INTO `providers` (`id`, `owner_user_id`, `company_name`, `slug`, `brand_name`, `business_email`, `business_phone`, `gstin`, `pan`, `city_id`, `address`, `submitted_at`, `status`, `kyc_status`, `kyc_notes`, `status_reason`, `status_updated_at`, `status_updated_by`, `verified_at`, `verified_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'A', 'a', NULL, 'a@a.com', NULL, NULL, NULL, 1, NULL, NULL, 'PENDING_VERIFICATION', 'NOT_SUBMITTED', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-26 06:20:00', '2026-11-26 06:20:00', NULL),
(2, 3, 'Muruga Sundaram Workspace', 'muruga-sundaram-workspace', 'Muruga Sundaram Workspace', 'muruga12062002@gmail.com', '8124998269', NULL, NULL, NULL, NULL, NULL, 'ACTIVE', 'VERIFIED', NULL, NULL, NULL, NULL, '2026-11-25 01:55:27', NULL, '2026-11-27 00:35:59', '2026-11-27 00:35:59', NULL),
(3, 4, 'QA Pending Workspaces', 'qa-pending-workspaces', 'QA Pending Hub', 'qa.pending@spaceworq.local', '9876543211', NULL, NULL, NULL, NULL, NULL, 'PENDING_VERIFICATION', 'NOT_SUBMITTED', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-27 01:55:27', '2026-11-27 01:55:27', NULL),
(4, 5, 'QA Approved Workspaces', 'qa-approved-workspaces', 'QA Approved Hub', 'qa.approved@spaceworq.local', '9876543212', NULL, NULL, NULL, NULL, NULL, 'ACTIVE', 'VERIFIED', NULL, NULL, NULL, NULL, '2026-11-25 01:55:27', NULL, '2026-11-27 01:55:27', '2026-11-27 01:55:27', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `provider_bank_accounts`
--

CREATE TABLE `provider_bank_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `account_holder_name` varchar(180) NOT NULL,
  `bank_name` varchar(180) NOT NULL,
  `account_number_encrypted` text NOT NULL,
  `account_last4` varchar(4) NOT NULL,
  `ifsc_code` varchar(20) NOT NULL,
  `upi_id` varchar(120) DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 1,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `provider_documents`
--

CREATE TABLE `provider_documents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `document_type` varchar(60) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `disk` varchar(40) NOT NULL DEFAULT 'local',
  `storage_path` varchar(500) NOT NULL,
  `mime_type` varchar(120) NOT NULL,
  `size_bytes` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'PENDING',
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `provider_roles`
--

CREATE TABLE `provider_roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`permissions`)),
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `provider_roles`
--

INSERT INTO `provider_roles` (`id`, `provider_id`, `workspace_id`, `name`, `description`, `permissions`, `is_system`, `created_at`, `updated_at`) VALUES
(1, 2, NULL, 'Provider Admin', 'Full provider organization owner role.', '[\"providers.dashboard.view\",\"providers.workspaceManagement.view\",\"providers.floors.view\",\"providers.users.view\",\"providers.roleManagement.view\",\"providers.reserveRequests.view\",\"providers.instantBookingRequests.view\",\"providers.reports.view\",\"providers.layoutDesigner.view\",\"providers.templateMapping.view\",\"Manage Workspaces\",\"Manage Users\",\"Manage Roles\",\"Approve Bookings\",\"View Reports\",\"Layout Designer\"]', 1, '2026-11-27 00:35:59', '2026-11-27 00:35:59'),
(2, 3, NULL, 'Provider Admin', 'Full provider organization owner role.', '[\"providers.dashboard.view\",\"providers.workspaceManagement.view\",\"providers.floors.view\",\"providers.users.view\",\"providers.roleManagement.view\",\"providers.reserveRequests.view\",\"providers.instantBookingRequests.view\",\"providers.reports.view\",\"providers.layoutDesigner.view\",\"providers.templateMapping.view\",\"Manage Workspaces\",\"Manage Users\",\"Manage Roles\",\"Approve Bookings\",\"View Reports\",\"Layout Designer\"]', 1, '2026-11-27 01:55:27', '2026-11-27 01:55:27'),
(3, 4, NULL, 'Provider Admin', 'Full provider organization owner role.', '[\"providers.dashboard.view\",\"providers.workspaceManagement.view\",\"providers.floors.view\",\"providers.users.view\",\"providers.roleManagement.view\",\"providers.reserveRequests.view\",\"providers.instantBookingRequests.view\",\"providers.reports.view\",\"providers.layoutDesigner.view\",\"providers.templateMapping.view\",\"Manage Workspaces\",\"Manage Users\",\"Manage Roles\",\"Approve Bookings\",\"View Reports\",\"Layout Designer\"]', 1, '2026-11-27 01:55:27', '2026-11-27 01:55:27'),
(4, 2, NULL, 'manager', 'Custom provider role.', '[\"Manage Workspaces\",\"Approve Bookings\",\"View Reports\",\"Layout Designer\"]', 0, '2026-12-01 00:51:02', '2026-12-01 00:51:02');

-- --------------------------------------------------------

--
-- Table structure for table `provider_settings`
--

CREATE TABLE `provider_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `auto_accept_instant_bookings` tinyint(1) NOT NULL DEFAULT 0,
  `notification_email` varchar(180) DEFAULT NULL,
  `gst_registered` tinyint(1) NOT NULL DEFAULT 0,
  `default_tax_rate` decimal(5,2) DEFAULT NULL,
  `timezone` varchar(60) NOT NULL DEFAULT 'Asia/Kolkata',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `provider_settings`
--

INSERT INTO `provider_settings` (`id`, `provider_id`, `auto_accept_instant_bookings`, `notification_email`, `gst_registered`, `default_tax_rate`, `timezone`, `created_at`, `updated_at`) VALUES
(1, 2, 0, 'muruga12062002@gmail.com', 0, NULL, 'Asia/Kolkata', '2026-11-27 00:35:59', '2026-11-27 00:35:59'),
(2, 3, 0, 'qa.pending@spaceworq.local', 0, NULL, 'Asia/Kolkata', '2026-11-27 01:55:27', '2026-11-27 01:55:27'),
(3, 4, 0, 'qa.approved@spaceworq.local', 0, NULL, 'Asia/Kolkata', '2026-11-27 01:55:27', '2026-11-27 01:55:27');

-- --------------------------------------------------------

--
-- Table structure for table `provider_users`
--

CREATE TABLE `provider_users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED DEFAULT NULL,
  `provider_role_id` bigint(20) UNSIGNED DEFAULT NULL,
  `role_name` varchar(120) NOT NULL,
  `is_owner` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'ACTIVE',
  `invited_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `provider_users`
--

INSERT INTO `provider_users` (`id`, `provider_id`, `user_id`, `workspace_id`, `provider_role_id`, `role_name`, `is_owner`, `status`, `invited_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 2, 3, NULL, 1, 'Provider Admin', 1, 'ACTIVE', 3, '2026-11-27 00:35:59', '2026-11-27 00:35:59', NULL),
(2, 3, 4, NULL, 2, 'Provider Admin', 1, 'ACTIVE', 4, '2026-11-27 01:55:27', '2026-11-27 01:55:27', NULL),
(3, 4, 5, NULL, 3, 'Provider Admin', 1, 'ACTIVE', 5, '2026-11-27 01:55:27', '2026-11-27 01:55:27', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `refunds`
--

CREATE TABLE `refunds` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `payment_transaction_id` bigint(20) UNSIGNED NOT NULL,
  `cancellation_record_id` bigint(20) UNSIGNED DEFAULT NULL,
  `gateway_refund_id` varchar(120) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'PENDING',
  `reason` text DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reserve_requests`
--

CREATE TABLE `reserve_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `request_code` varchar(40) NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `customer_user_id` bigint(20) UNSIGNED NOT NULL,
  `assigned_provider_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'Open',
  `requested_seats` int(10) UNSIGNED DEFAULT NULL,
  `move_in_date` date DEFAULT NULL,
  `duration_months` int(10) UNSIGNED DEFAULT NULL,
  `request_summary` text NOT NULL,
  `remarks` text DEFAULT NULL,
  `reminders_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `last_reminded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reserve_requests`
--

INSERT INTO `reserve_requests` (`id`, `request_code`, `workspace_id`, `provider_id`, `customer_user_id`, `assigned_provider_user_id`, `status`, `requested_seats`, `move_in_date`, `duration_months`, `request_summary`, `remarks`, `reminders_count`, `last_reminded_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'RSV-BXF9JTPV', 2, 2, 9, 1, 'Completed', 1, '2026-12-01', NULL, 'Homepage reservation inquiry by Muruga Sundaram (test@gmail.com, 9876325410)', NULL, 0, NULL, '2026-12-01 00:09:58', '2026-12-01 00:45:46', NULL),
(2, 'RSV-1W3V8EFG', 2, 2, 9, NULL, 'Open', 1, '2026-12-01', NULL, 'Homepage reservation inquiry by Muruga Sundaram (test@gmail.com, 9876325410)', NULL, 0, NULL, '2026-12-01 02:32:22', '2026-12-01 02:32:22', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
(1, 'super_admin', 'web', '2026-11-26 05:16:13', '2026-11-26 05:16:13'),
(2, 'provider_owner', 'web', '2026-11-26 05:16:14', '2026-11-26 05:16:14'),
(3, 'provider_staff', 'web', '2026-11-26 05:16:15', '2026-11-26 05:16:15'),
(4, 'customer', 'web', '2026-11-26 05:16:16', '2026-11-26 05:16:16');

-- --------------------------------------------------------

--
-- Table structure for table `role_has_permissions`
--

CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_has_permissions`
--

INSERT INTO `role_has_permissions` (`permission_id`, `role_id`) VALUES
(1, 1),
(2, 1),
(3, 1),
(4, 1),
(5, 1),
(6, 1),
(7, 1),
(8, 1),
(9, 1),
(10, 1),
(11, 1),
(11, 2),
(11, 3),
(12, 1),
(12, 2),
(13, 1),
(13, 2),
(14, 1),
(14, 2),
(15, 1),
(15, 2),
(16, 1),
(16, 2),
(17, 1),
(17, 2),
(18, 1),
(18, 2),
(19, 1),
(19, 2),
(20, 1),
(20, 2),
(21, 1);

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('AlvegaQQ2fsxqwJm4OXswX7GRz0wdACdIWEjQeLf', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiTWp1QTNZek1mVzBKWUtLaVFpQmcwaXlaWUdZMk9ONXUzUTA3QkFHRyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9wcm92aWRlci9yZXNlcnZlLXJlcXVlc3RzIjtzOjU6InJvdXRlIjtzOjMxOiJwcm92aWRlci5yZXNlcnZlLXJlcXVlc3RzLmluZGV4Ijt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MztzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiN2EzZmZlMzUxZTQ1YjM5Zjk0Zjk1ODg0NWViZTAzNjRhYWU2MTc1NWRhZjMxNTFhOTZiNGU4MmE2OGFjNzNiMCI7fQ==', 1796118925),
('iU7egXxHBhLfTV8tQsOGaP6jkZMBzxxHy8oO404P', NULL, '127.0.0.1', '', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiNnQ0ZDludmFHUUppRWU1aE1RUmtLN2Z0ODNhSXZEMU1zeW00VlhGeCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==', 1796018326),
('kNFxfyieSuBkESmqf0E6ULqG89qM8m911Zd6JUqj', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoiWE9HOUNrN3RXb0h6UUNTYzI1MW9kd2RpWkk0VjFzb2RMNlZiNVVIMCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czozOiJ1cmwiO2E6MTp7czo4OiJpbnRlbmRlZCI7czo0MToiaHR0cDovLzEyNy4wLjAuMTo4MDAwL3Byb3ZpZGVyL3dvcmtzcGFjZXMiO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aTozO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI3YTNmZmUzNTFlNDViMzlmOTRmOTU4ODQ1ZWJlMDM2NGFhZTYxNzU1ZGFmMzE1MWE5NmI0ZTgyYTY4YWM3M2IwIjt9', 1796041547),
('uK0Q9RTuhD167ZLcHWBnuu8WM5q1Nxm4DLtNs7vh', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiT2YwSk4wcU9ybmRmZVlKYkkxMFVha21aeUFqQUVtWHVwQjR2bFFmVyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9wcm92aWRlci9kYXNoYm9hcmQiO3M6NToicm91dGUiO3M6MTg6InByb3ZpZGVyLmRhc2hib2FyZCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjM7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjdhM2ZmZTM1MWU0NWIzOWY5NGY5NTg4NDVlYmUwMzY0YWFlNjE3NTVkYWYzMTUxYTk2YjRlODJhNjhhYzczYjAiO30=', 1796111670);

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ticket_code` varchar(40) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED DEFAULT NULL,
  `category` varchar(40) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'OPEN',
  `assigned_admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `resolution_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `value_type` varchar(20) NOT NULL DEFAULT 'string',
  `group` varchar(40) NOT NULL DEFAULT 'general',
  `description` varchar(255) DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `key`, `value`, `value_type`, `group`, `description`, `is_public`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'default_tax_rate', NULL, 'decimal', 'tax', 'Platform default GST/tax rate (%) awaiting business approval.', 0, NULL, '2026-11-26 05:16:21', '2026-11-26 05:16:21'),
(2, 'booking_hold_minutes', NULL, 'integer', 'booking', 'Unpaid booking inventory hold duration in minutes awaiting approval.', 0, NULL, '2026-11-26 05:16:21', '2026-11-26 05:16:21'),
(3, 'half_day_multiplier', NULL, 'decimal', 'booking', 'Half-day slot pricing multiplier awaiting business approval.', 0, NULL, '2026-11-26 05:16:22', '2026-11-26 05:16:22'),
(4, 'max_instant_booking_seats', NULL, 'integer', 'booking', 'Maximum seats per online instant booking awaiting approval.', 0, NULL, '2026-11-26 05:16:22', '2026-11-26 05:16:22'),
(5, 'cancellation_cutoff_hours', NULL, 'integer', 'cancellation', 'Free cancellation cutoff hours before start time awaiting approval.', 0, NULL, '2026-11-26 05:16:22', '2026-11-26 05:16:22'),
(6, 'pay_at_venue_enabled', 'false', 'boolean', 'payment', 'Pay-at-venue availability flag (disabled until approved).', 0, NULL, '2026-11-26 05:16:22', '2026-11-26 05:16:22'),
(7, 'allow_non_day_pass_instant_book', 'false', 'boolean', 'booking', 'Whether non-Day-Pass categories allow instant booking (requires approval).', 0, NULL, '2026-11-26 05:16:22', '2026-11-26 05:16:22');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(30) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `user_type` varchar(32) NOT NULL DEFAULT 'customer',
  `status` varchar(32) NOT NULL DEFAULT 'ACTIVE',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `name`, `email`, `mobile`, `username`, `user_type`, `status`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, NULL, NULL, 'Juliana Feest', 'victor90@example.net', NULL, NULL, 'provider', 'ACTIVE', '2026-11-26 06:19:59', '$2y$12$nr9wEpPbBsI41Df/Ah4OCuKB/C9zOaj870Q63GqLHqGnjl45WEmIW', 'ig99MENiQj', '2026-11-26 06:20:00', '2026-11-26 06:20:00', NULL),
(2, NULL, NULL, 'Ms. Beatrice Pfannerstill DDS', 'mhoeger@example.net', NULL, NULL, 'customer', 'ACTIVE', '2026-11-26 06:20:00', '$2y$12$nr9wEpPbBsI41Df/Ah4OCuKB/C9zOaj870Q63GqLHqGnjl45WEmIW', 'wH0ibUTfum', '2026-11-26 06:20:00', '2026-11-26 06:20:00', NULL),
(3, 'John', 'Doe', 'John Doe', 'demo@gmail.com', '8124998269', NULL, 'provider', 'ACTIVE', '2026-11-26 06:20:00', '$2y$12$.uwsQtHhHd9427/VZL25z.e1LDMHFRrEx9I5H/QtPogoUA5yuwZ96', NULL, '2026-11-27 00:35:59', '2026-11-27 03:50:18', NULL),
(4, 'QA', 'Pending', 'QA Pending', 'qa.pending@spaceworq.local', '9876543211', 'qa.pending', 'provider', 'ACTIVE', '2026-11-27 01:55:26', '$2y$12$CvylshEEmuTR9s5DH5nrJuod7tjQj6e3Ojc63cEQ4FLDzd39hkPZS', NULL, '2026-11-27 01:55:27', '2026-11-27 01:55:27', NULL),
(5, 'QA', 'Approved', 'QA Approved', 'qa.approved@spaceworq.local', '9876543212', 'qa.approved', 'provider', 'ACTIVE', '2026-11-27 01:55:27', '$2y$12$NdVVNYIKyD.bSxCWfYS4tuv/pLW/yBX9c.c7qIekyZZJfgCMKInOu', NULL, '2026-11-27 01:55:27', '2026-11-27 01:55:27', NULL),
(6, 'SpaceWorq', 'Super Admin', 'SpaceWorq Super Admin', 'admin@spaceworq.local', NULL, 'spaceworq_admin', 'super_admin', 'ACTIVE', '2026-11-27 03:50:58', '$2y$12$.uwsQtHhHd9427/VZL25z.e1LDMHFRrEx9I5H/QtPogoUA5yuwZ96', NULL, '2026-11-27 03:50:58', '2026-11-27 03:50:58', NULL),
(7, 'muruga', 'Sundaram', 'muruga Sundaram', 'testing@gmail.com', '9876543210', NULL, 'customer', 'PENDING_ACTIVATION', NULL, '$2y$12$qQzW3jToJaHGs/r5RCg3qe3wh.RyJj8LttmntMyTHnU9QR6iGeCBm', NULL, '2026-11-27 04:41:07', '2026-11-27 04:41:07', NULL),
(9, 'Muruga', 'Sundaram', 'Muruga Sundaram', 'test@gmail.com', '9876325410', NULL, 'customer', 'ACTIVE', '2026-11-27 05:02:39', '$2y$12$Nl.b9Hwd3Jhu65tD55HW6Oeg2en02BbZbzm/Kjrm74Hnzvecb.Ufi', NULL, '2026-11-27 05:02:39', '2026-11-27 05:02:39', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_favorites`
--

CREATE TABLE `user_favorites` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `webhook_events`
--

CREATE TABLE `webhook_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `gateway` varchar(40) NOT NULL,
  `event_id` varchar(120) NOT NULL,
  `event_type` varchar(80) NOT NULL,
  `signature_verified` tinyint(1) NOT NULL DEFAULT 0,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload`)),
  `processed_at` timestamp NULL DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'RECEIVED',
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `workspaces`
--

CREATE TABLE `workspaces` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(40) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `name` varchar(200) NOT NULL,
  `generated_post_title` varchar(255) DEFAULT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `subcategory_id` bigint(20) UNSIGNED NOT NULL,
  `city_id` bigint(20) UNSIGNED NOT NULL,
  `locality_id` bigint(20) UNSIGNED DEFAULT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'India',
  `address_line` text NOT NULL,
  `landmark` varchar(200) DEFAULT NULL,
  `pincode` varchar(20) DEFAULT NULL,
  `place_id` varchar(150) DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `description_html` longtext DEFAULT NULL,
  `total_floors` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `total_seats` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `available_seats` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_upcoming` tinyint(1) NOT NULL DEFAULT 0,
  `tentative_availability_date` date DEFAULT NULL,
  `gst_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `tax_rate` decimal(5,2) DEFAULT NULL,
  `rating_avg` decimal(3,2) NOT NULL DEFAULT 0.00,
  `reviews_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(32) NOT NULL DEFAULT 'DRAFT',
  `approval_status` varchar(32) NOT NULL DEFAULT 'PENDING',
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `is_instant_bookable` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workspaces`
--

INSERT INTO `workspaces` (`id`, `provider_id`, `code`, `slug`, `name`, `generated_post_title`, `category_id`, `subcategory_id`, `city_id`, `locality_id`, `country`, `address_line`, `landmark`, `pincode`, `place_id`, `latitude`, `longitude`, `description_html`, `total_floors`, `total_seats`, `available_seats`, `is_upcoming`, `tentative_availability_date`, `gst_enabled`, `tax_rate`, `rating_avg`, `reviews_count`, `status`, `approval_status`, `is_published`, `is_instant_bookable`, `created_by`, `updated_by`, `approved_by`, `approved_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 'C1', 's1', 'N', NULL, 1, 1, 1, NULL, 'India', 'X', NULL, NULL, NULL, NULL, NULL, NULL, 1, 0, 0, 0, NULL, 0, NULL, 0.00, 0, 'DRAFT', 'PENDING', 0, 0, 1, NULL, NULL, NULL, '2026-11-26 06:20:00', '2026-11-26 06:20:00', NULL),
(2, 2, 'LTL-CHEYBD4', 'workefella-wr37m', 'Workefella', 'Workefella in Chennai', 1, 1, 2, NULL, 'India', 'Zone 9 Teynampet, Chennai, Tamil Nadu, India', 'Ananda Hotel', NULL, NULL, 13.0827000, 80.2707000, NULL, 7, 3500, 500, 0, NULL, 0, 0.00, 0.00, 0, 'ACTIVE', 'APPROVED', 1, 0, 3, 3, 6, '2026-11-30 02:44:15', '2026-11-30 02:43:31', '2026-11-30 06:55:03', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `workspace_amenities`
--

CREATE TABLE `workspace_amenities` (
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `amenity_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `workspace_approval_histories`
--

CREATE TABLE `workspace_approval_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `actor_user_id` bigint(20) UNSIGNED NOT NULL,
  `from_status` varchar(32) DEFAULT NULL,
  `to_status` varchar(32) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workspace_approval_histories`
--

INSERT INTO `workspace_approval_histories` (`id`, `workspace_id`, `actor_user_id`, `from_status`, `to_status`, `notes`, `created_at`, `updated_at`) VALUES
(1, 2, 3, NULL, 'In Review', 'Workspace created by provider.', '2026-11-30 02:43:31', '2026-11-30 02:43:31'),
(2, 2, 6, 'In Review', 'ACTIVE', 'Workspace decision: APPROVE', '2026-11-30 02:44:15', '2026-11-30 02:44:15');

-- --------------------------------------------------------

--
-- Table structure for table `workspace_categories`
--

CREATE TABLE `workspace_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(50) NOT NULL,
  `name` varchar(120) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `badge_label` varchar(60) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `default_booking_mode` varchar(32) NOT NULL DEFAULT 'reserve_request',
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workspace_categories`
--

INSERT INTO `workspace_categories` (`id`, `code`, `name`, `subtitle`, `description`, `badge_label`, `image_path`, `default_booking_mode`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'LONG_TERM_LEASING', 'Long-term Leasing', 'Stable setups for growing teams', 'Rent dedicated seats and private or managed office space for long-term usage.', 'Popular', NULL, 'reserve_request', 1, 1, '2026-11-26 05:16:17', '2026-11-26 05:16:17'),
(2, 'DAY_PASS', 'Day Pass', 'Flexible coworking for individuals', 'Flexible daily hot-desking access for individuals and remote teams on demand.', 'On-Demand', NULL, 'instant_book', 2, 1, '2026-11-26 05:16:18', '2026-11-26 05:16:18'),
(3, 'MEETINGS_EVENTS', 'Meetings & Events', 'Professional rooms for collaboration', 'Bookable boardrooms, conference halls, and event venues by the hour or day.', 'Hourly', NULL, 'instant_book', 3, 1, '2026-11-26 05:16:18', '2026-11-26 05:16:18'),
(4, 'VIRTUAL_OFFICE', 'Virtual Office', 'Business presence without full office lease', 'Professional business address, mail handling, and compliance support without physical space.', 'Compliance', NULL, 'reserve_request', 4, 1, '2026-11-26 05:16:18', '2026-11-26 05:16:18');

-- --------------------------------------------------------

--
-- Table structure for table `workspace_floors`
--

CREATE TABLE `workspace_floors` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `floor_number` smallint(5) UNSIGNED NOT NULL,
  `label` varchar(80) NOT NULL,
  `total_seats` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workspace_floors`
--

INSERT INTO `workspace_floors` (`id`, `workspace_id`, `floor_number`, `label`, `total_seats`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'Floor 1', 500, 1, '2026-11-30 02:43:31', '2026-11-30 02:43:31'),
(2, 2, 2, 'Floor 2', 500, 1, '2026-11-30 02:43:31', '2026-11-30 02:43:31'),
(3, 2, 3, 'Floor 3', 500, 1, '2026-11-30 02:43:31', '2026-11-30 02:43:31'),
(4, 2, 4, 'Floor 4', 500, 1, '2026-11-30 02:43:31', '2026-11-30 02:43:31'),
(5, 2, 5, 'Floor 5', 500, 1, '2026-11-30 02:43:31', '2026-11-30 02:43:31'),
(6, 2, 6, 'Floor 6', 500, 1, '2026-11-30 02:43:31', '2026-11-30 02:43:31'),
(7, 2, 7, 'Floor 7', 500, 1, '2026-11-30 02:43:31', '2026-11-30 02:43:31');

-- --------------------------------------------------------

--
-- Table structure for table `workspace_images`
--

CREATE TABLE `workspace_images` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `disk` varchar(40) NOT NULL DEFAULT 'local',
  `storage_path` varchar(500) NOT NULL,
  `original_filename` varchar(255) NOT NULL,
  `mime_type` varchar(120) NOT NULL,
  `size_bytes` bigint(20) UNSIGNED NOT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `workspace_listing_configs`
--

CREATE TABLE `workspace_listing_configs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `subcategory_id` bigint(20) UNSIGNED NOT NULL,
  `price_per_day` decimal(12,2) DEFAULT NULL,
  `price_per_month` decimal(12,2) DEFAULT NULL,
  `price_per_hour` decimal(12,2) DEFAULT NULL,
  `price_per_half_day` decimal(12,2) DEFAULT NULL,
  `price_per_sqft` decimal(12,2) DEFAULT NULL,
  `price_per_year` decimal(12,2) DEFAULT NULL,
  `min_seats` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `max_seats` int(10) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workspace_listing_configs`
--

INSERT INTO `workspace_listing_configs` (`id`, `workspace_id`, `subcategory_id`, `price_per_day`, `price_per_month`, `price_per_hour`, `price_per_half_day`, `price_per_sqft`, `price_per_year`, `min_seats`, `max_seats`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 2, 1, NULL, 50.00, NULL, NULL, NULL, NULL, 1, NULL, 1, '2026-11-30 06:55:03', '2026-11-30 06:55:43');

-- --------------------------------------------------------

--
-- Table structure for table `workspace_reviews`
--

CREATE TABLE `workspace_reviews` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `title` varchar(160) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `moderated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `moderated_at` timestamp NULL DEFAULT NULL,
  `moderation_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workspace_reviews`
--

INSERT INTO `workspace_reviews` (`id`, `workspace_id`, `user_id`, `rating`, `title`, `comment`, `is_visible`, `moderated_by`, `moderated_at`, `moderation_notes`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 5, 'KeepMe', NULL, 1, NULL, NULL, NULL, '2026-11-26 06:20:00', '2026-11-26 06:20:00');

-- --------------------------------------------------------

--
-- Table structure for table `workspace_subcategories`
--

CREATE TABLE `workspace_subcategories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(60) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price_unit_label` varchar(120) DEFAULT NULL,
  `supports_upcoming` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `workspace_subcategories`
--

INSERT INTO `workspace_subcategories` (`id`, `category_id`, `code`, `name`, `description`, `price_unit_label`, `supports_upcoming`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'COWORKING_SPACE', 'Coworking Space', 'Rent dedicated seats and private cabins in fully-equipped coworking spaces.', 'Price per seat per month (INR)', 0, 1, 1, '2026-11-26 05:16:17', '2026-11-26 05:16:17'),
(2, 1, 'MANAGED_OFFICE', 'Managed Office', 'Rent dedicated office space managed by a provider.', 'Price per seat per month (INR)', 0, 2, 1, '2026-11-26 05:16:17', '2026-11-26 05:16:17'),
(3, 1, 'OFFICE_COMMERCIAL', 'Office/Commercial', 'Rent/Lease office space for your company.', 'Price per sq.ft per month (INR)', 0, 3, 1, '2026-11-26 05:16:17', '2026-11-26 05:16:17'),
(4, 1, 'NEW_BUILDING', 'New Building', 'List a new building; mark it upcoming with a tentative availability date if not yet ready.', 'Tentative availability date', 1, 4, 1, '2026-11-26 05:16:17', '2026-11-26 05:16:17'),
(5, 2, 'HOT_DESK_DAY_PASS', 'Hot Desk Day Pass', 'Open seating day passes with high-speed WiFi and lounge access.', 'Price per day (INR)', 0, 1, 1, '2026-11-26 05:16:18', '2026-11-26 05:16:18'),
(6, 2, 'PRIVATE_CABIN_DAY_PASS', 'Private Cabin Day Pass', 'Book a private day cabin for focused work or small teams.', 'Price per cabin per day (INR)', 0, 2, 1, '2026-11-26 05:16:18', '2026-11-26 05:16:18'),
(7, 3, 'MEETING_ROOM', 'Meeting Room', 'Hourly or daily bookable rooms equipped with display and conferencing tools.', 'Price per hour (INR)', 0, 1, 1, '2026-11-26 05:16:18', '2026-11-26 05:16:18'),
(8, 3, 'EVENT_SPACE', 'Conference / Event Hall', 'Host workshops, town halls, and corporate events with flexible seating.', 'Price per half-day (INR)', 0, 2, 1, '2026-11-26 05:16:18', '2026-11-26 05:16:18'),
(9, 4, 'BUSINESS_ADDRESS', 'Business Address', 'Use a prime commercial address for company registration and mail handling.', 'Price per month (INR)', 0, 1, 1, '2026-11-26 05:16:19', '2026-11-26 05:16:19'),
(10, 4, 'GST_VIRTUAL_OFFICE', 'GST & Compliance Package', 'Complete documentation, NOC, and utility bills for GST registration.', 'Price per year (INR)', 0, 2, 1, '2026-11-26 05:16:19', '2026-11-26 05:16:19');

-- --------------------------------------------------------

--
-- Table structure for table `workspace_working_hours`
--

CREATE TABLE `workspace_working_hours` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `workspace_id` bigint(20) UNSIGNED NOT NULL,
  `day_of_week` tinyint(3) UNSIGNED NOT NULL,
  `day_name` varchar(16) NOT NULL,
  `open_time` time DEFAULT NULL,
  `close_time` time DEFAULT NULL,
  `is_closed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activation_tokens`
--
ALTER TABLE `activation_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `activation_tokens_token_hash_unique` (`token_hash`),
  ADD KEY `activation_user_type_idx` (`user_id`,`type`);

--
-- Indexes for table `amenities`
--
ALTER TABLE `amenities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `amenities_slug_unique` (`slug`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_logs_actor_user_id_foreign` (`actor_user_id`),
  ADD KEY `audit_action_created_idx` (`action`,`created_at`),
  ADD KEY `audit_provider_created_idx` (`provider_id`,`created_at`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bookings_booking_reference_unique` (`booking_reference`),
  ADD UNIQUE KEY `bookings_customer_idem_uq` (`customer_user_id`,`idempotency_key`),
  ADD KEY `bookings_assigned_provider_user_id_foreign` (`assigned_provider_user_id`),
  ADD KEY `bookings_coupon_id_foreign` (`coupon_id`),
  ADD KEY `bookings_ws_date_status_idx` (`workspace_id`,`booking_date`,`status`),
  ADD KEY `bookings_customer_status_idx` (`customer_user_id`,`status`),
  ADD KEY `bookings_provider_status_idx` (`provider_id`,`status`);

--
-- Indexes for table `booking_items`
--
ALTER TABLE `booking_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_items_booking_id_foreign` (`booking_id`),
  ADD KEY `booking_items_workspace_listing_config_id_foreign` (`workspace_listing_config_id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `cancellation_records`
--
ALTER TABLE `cancellation_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cancellation_records_booking_id_foreign` (`booking_id`),
  ADD KEY `cancellation_records_cancelled_by_user_id_foreign` (`cancelled_by_user_id`);

--
-- Indexes for table `cities`
--
ALTER TABLE `cities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cities_slug_unique` (`slug`),
  ADD KEY `cities_active_featured_idx` (`is_active`,`is_featured`,`sort_order`);

--
-- Indexes for table `consultations`
--
ALTER TABLE `consultations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `consultations_user_id_foreign` (`user_id`),
  ADD KEY `consultations_workspace_id_foreign` (`workspace_id`),
  ADD KEY `consultations_status_city_idx` (`status`,`city_name`),
  ADD KEY `consultations_handled_by_foreign` (`handled_by`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `coupons_code_unique` (`code`);

--
-- Indexes for table `coupon_usages`
--
ALTER TABLE `coupon_usages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `coupon_booking_uq` (`coupon_id`,`booking_id`),
  ADD KEY `coupon_usages_user_id_foreign` (`user_id`),
  ADD KEY `coupon_usages_booking_id_foreign` (`booking_id`),
  ADD KEY `coupon_user_idx` (`coupon_id`,`user_id`);

--
-- Indexes for table `customer_profiles`
--
ALTER TABLE `customer_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `customer_profiles_user_id_unique` (`user_id`),
  ADD KEY `customer_profiles_preferred_city_id_foreign` (`preferred_city_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `floor_template_mappings`
--
ALTER TABLE `floor_template_mappings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `floor_template_mappings_workspace_floor_id_unique` (`workspace_floor_id`),
  ADD KEY `floor_template_mappings_workspace_id_foreign` (`workspace_id`),
  ADD KEY `floor_template_mappings_layout_template_id_foreign` (`layout_template_id`),
  ADD KEY `floor_template_mappings_mapped_by_foreign` (`mapped_by`),
  ADD KEY `floor_tpl_map_provider_ws_idx` (`provider_id`,`workspace_id`);

--
-- Indexes for table `inventory_reservations`
--
ALTER TABLE `inventory_reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `inventory_reservations_booking_id_foreign` (`booking_id`),
  ADD KEY `inv_res_ws_date_status_idx` (`workspace_id`,`reservation_date`,`status`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `layout_templates`
--
ALTER TABLE `layout_templates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `layout_templates_created_by_foreign` (`created_by`),
  ADD KEY `layout_templates_provider_idx` (`provider_id`,`created_at`);

--
-- Indexes for table `localities`
--
ALTER TABLE `localities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `localities_city_slug_uq` (`city_id`,`slug`),
  ADD KEY `localities_city_active_idx` (`city_id`,`is_active`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `model_has_permissions`
--
ALTER TABLE `model_has_permissions`
  ADD PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  ADD KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`);

--
-- Indexes for table `model_has_roles`
--
ALTER TABLE `model_has_roles`
  ADD PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  ADD KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`);

--
-- Indexes for table `otp_verifications`
--
ALTER TABLE `otp_verifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `otp_verifications_user_id_foreign` (`user_id`),
  ADD KEY `otp_identifier_purpose_idx` (`identifier`,`purpose`);

--
-- Indexes for table `partner_inquiries`
--
ALTER TABLE `partner_inquiries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `partner_inquiries_user_id_foreign` (`user_id`),
  ADD KEY `partner_inquiries_type_status_idx` (`inquiry_type`,`status`),
  ADD KEY `partner_inquiries_handled_by_foreign` (`handled_by`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_tx_booking_cust_idem_uq` (`booking_id`,`customer_user_id`,`idempotency_key`),
  ADD UNIQUE KEY `payment_transactions_gateway_order_id_unique` (`gateway_order_id`),
  ADD UNIQUE KEY `payment_transactions_gateway_payment_id_unique` (`gateway_payment_id`),
  ADD KEY `payment_transactions_customer_user_id_foreign` (`customer_user_id`),
  ADD KEY `payment_tx_booking_status_idx` (`booking_id`,`status`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`);

--
-- Indexes for table `providers`
--
ALTER TABLE `providers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `providers_slug_unique` (`slug`),
  ADD KEY `providers_owner_user_id_foreign` (`owner_user_id`),
  ADD KEY `providers_city_id_foreign` (`city_id`),
  ADD KEY `providers_verified_by_foreign` (`verified_by`),
  ADD KEY `providers_status_kyc_idx` (`status`,`kyc_status`),
  ADD KEY `providers_status_updated_by_foreign` (`status_updated_by`),
  ADD KEY `providers_status_submitted_idx` (`status`,`submitted_at`);

--
-- Indexes for table `provider_bank_accounts`
--
ALTER TABLE `provider_bank_accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `provider_bank_primary_idx` (`provider_id`,`is_primary`);

--
-- Indexes for table `provider_documents`
--
ALTER TABLE `provider_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `provider_documents_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `provider_docs_status_idx` (`provider_id`,`status`);

--
-- Indexes for table `provider_roles`
--
ALTER TABLE `provider_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `provider_roles_scope_name_uq` (`provider_id`,`workspace_id`,`name`),
  ADD KEY `provider_roles_workspace_id_foreign` (`workspace_id`);

--
-- Indexes for table `provider_settings`
--
ALTER TABLE `provider_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `provider_settings_provider_id_unique` (`provider_id`);

--
-- Indexes for table `provider_users`
--
ALTER TABLE `provider_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `provider_user_workspace_uq` (`provider_id`,`user_id`,`workspace_id`),
  ADD KEY `provider_users_workspace_id_foreign` (`workspace_id`),
  ADD KEY `provider_users_provider_role_id_foreign` (`provider_role_id`),
  ADD KEY `provider_users_invited_by_foreign` (`invited_by`),
  ADD KEY `provider_users_user_status_idx` (`user_id`,`status`);

--
-- Indexes for table `refunds`
--
ALTER TABLE `refunds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `refunds_gateway_refund_id_unique` (`gateway_refund_id`),
  ADD KEY `refunds_booking_id_foreign` (`booking_id`),
  ADD KEY `refunds_payment_transaction_id_foreign` (`payment_transaction_id`),
  ADD KEY `refunds_cancellation_record_id_foreign` (`cancellation_record_id`);

--
-- Indexes for table `reserve_requests`
--
ALTER TABLE `reserve_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reserve_requests_request_code_unique` (`request_code`),
  ADD KEY `reserve_requests_workspace_id_foreign` (`workspace_id`),
  ADD KEY `reserve_requests_assigned_provider_user_id_foreign` (`assigned_provider_user_id`),
  ADD KEY `rr_provider_status_idx` (`provider_id`,`status`),
  ADD KEY `rr_customer_ws_idx` (`customer_user_id`,`workspace_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`);

--
-- Indexes for table `role_has_permissions`
--
ALTER TABLE `role_has_permissions`
  ADD PRIMARY KEY (`permission_id`,`role_id`),
  ADD KEY `role_has_permissions_role_id_foreign` (`role_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `support_tickets_ticket_code_unique` (`ticket_code`),
  ADD KEY `support_tickets_booking_id_foreign` (`booking_id`),
  ADD KEY `support_tickets_assigned_admin_id_foreign` (`assigned_admin_id`),
  ADD KEY `support_tickets_user_status_idx` (`user_id`,`status`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `system_settings_key_unique` (`key`),
  ADD KEY `system_settings_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_mobile_unique` (`mobile`),
  ADD UNIQUE KEY `users_username_unique` (`username`),
  ADD KEY `users_type_status_idx` (`user_type`,`status`);

--
-- Indexes for table `user_favorites`
--
ALTER TABLE `user_favorites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_favorites_uq` (`user_id`,`workspace_id`),
  ADD KEY `user_favorites_workspace_id_foreign` (`workspace_id`);

--
-- Indexes for table `webhook_events`
--
ALTER TABLE `webhook_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `webhook_events_event_id_unique` (`event_id`);

--
-- Indexes for table `workspaces`
--
ALTER TABLE `workspaces`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `workspaces_code_unique` (`code`),
  ADD UNIQUE KEY `workspaces_slug_unique` (`slug`),
  ADD KEY `workspaces_category_id_foreign` (`category_id`),
  ADD KEY `workspaces_subcategory_id_foreign` (`subcategory_id`),
  ADD KEY `workspaces_locality_id_foreign` (`locality_id`),
  ADD KEY `workspaces_created_by_foreign` (`created_by`),
  ADD KEY `workspaces_updated_by_foreign` (`updated_by`),
  ADD KEY `workspaces_approved_by_foreign` (`approved_by`),
  ADD KEY `ws_visibility_idx` (`is_published`,`status`,`approval_status`),
  ADD KEY `ws_city_cat_idx` (`city_id`,`category_id`),
  ADD KEY `ws_provider_status_idx` (`provider_id`,`status`);

--
-- Indexes for table `workspace_amenities`
--
ALTER TABLE `workspace_amenities`
  ADD PRIMARY KEY (`workspace_id`,`amenity_id`),
  ADD KEY `workspace_amenities_amenity_id_foreign` (`amenity_id`);

--
-- Indexes for table `workspace_approval_histories`
--
ALTER TABLE `workspace_approval_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `workspace_approval_histories_actor_user_id_foreign` (`actor_user_id`),
  ADD KEY `ws_approval_hist_idx` (`workspace_id`,`created_at`);

--
-- Indexes for table `workspace_categories`
--
ALTER TABLE `workspace_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `workspace_categories_code_unique` (`code`);

--
-- Indexes for table `workspace_floors`
--
ALTER TABLE `workspace_floors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ws_floors_num_uq` (`workspace_id`,`floor_number`);

--
-- Indexes for table `workspace_images`
--
ALTER TABLE `workspace_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ws_images_order_idx` (`workspace_id`,`sort_order`);

--
-- Indexes for table `workspace_listing_configs`
--
ALTER TABLE `workspace_listing_configs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ws_listing_config_uq` (`workspace_id`,`subcategory_id`),
  ADD KEY `workspace_listing_configs_subcategory_id_foreign` (`subcategory_id`);

--
-- Indexes for table `workspace_reviews`
--
ALTER TABLE `workspace_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ws_reviews_user_uq` (`workspace_id`,`user_id`),
  ADD KEY `workspace_reviews_user_id_foreign` (`user_id`),
  ADD KEY `workspace_reviews_moderated_by_foreign` (`moderated_by`),
  ADD KEY `ws_reviews_visible_idx` (`workspace_id`,`is_visible`);

--
-- Indexes for table `workspace_subcategories`
--
ALTER TABLE `workspace_subcategories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `workspace_subcategories_code_unique` (`code`),
  ADD KEY `subcategories_cat_active_idx` (`category_id`,`is_active`);

--
-- Indexes for table `workspace_working_hours`
--
ALTER TABLE `workspace_working_hours`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ws_working_hours_uq` (`workspace_id`,`day_of_week`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activation_tokens`
--
ALTER TABLE `activation_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `amenities`
--
ALTER TABLE `amenities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `booking_items`
--
ALTER TABLE `booking_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cancellation_records`
--
ALTER TABLE `cancellation_records`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cities`
--
ALTER TABLE `cities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `consultations`
--
ALTER TABLE `consultations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupon_usages`
--
ALTER TABLE `coupon_usages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer_profiles`
--
ALTER TABLE `customer_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `floor_template_mappings`
--
ALTER TABLE `floor_template_mappings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inventory_reservations`
--
ALTER TABLE `inventory_reservations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `layout_templates`
--
ALTER TABLE `layout_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `localities`
--
ALTER TABLE `localities`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `otp_verifications`
--
ALTER TABLE `otp_verifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `partner_inquiries`
--
ALTER TABLE `partner_inquiries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `providers`
--
ALTER TABLE `providers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `provider_bank_accounts`
--
ALTER TABLE `provider_bank_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `provider_documents`
--
ALTER TABLE `provider_documents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `provider_roles`
--
ALTER TABLE `provider_roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `provider_settings`
--
ALTER TABLE `provider_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `provider_users`
--
ALTER TABLE `provider_users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `refunds`
--
ALTER TABLE `refunds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reserve_requests`
--
ALTER TABLE `reserve_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `user_favorites`
--
ALTER TABLE `user_favorites`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `webhook_events`
--
ALTER TABLE `webhook_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `workspaces`
--
ALTER TABLE `workspaces`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `workspace_approval_histories`
--
ALTER TABLE `workspace_approval_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `workspace_categories`
--
ALTER TABLE `workspace_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `workspace_floors`
--
ALTER TABLE `workspace_floors`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `workspace_images`
--
ALTER TABLE `workspace_images`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `workspace_listing_configs`
--
ALTER TABLE `workspace_listing_configs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `workspace_reviews`
--
ALTER TABLE `workspace_reviews`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `workspace_subcategories`
--
ALTER TABLE `workspace_subcategories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `workspace_working_hours`
--
ALTER TABLE `workspace_working_hours`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activation_tokens`
--
ALTER TABLE `activation_tokens`
  ADD CONSTRAINT `activation_tokens_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_actor_user_id_foreign` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `audit_logs_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_assigned_provider_user_id_foreign` FOREIGN KEY (`assigned_provider_user_id`) REFERENCES `provider_users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bookings_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bookings_customer_user_id_foreign` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`),
  ADD CONSTRAINT `bookings_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`);

--
-- Constraints for table `booking_items`
--
ALTER TABLE `booking_items`
  ADD CONSTRAINT `booking_items_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_items_workspace_listing_config_id_foreign` FOREIGN KEY (`workspace_listing_config_id`) REFERENCES `workspace_listing_configs` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `cancellation_records`
--
ALTER TABLE `cancellation_records`
  ADD CONSTRAINT `cancellation_records_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cancellation_records_cancelled_by_user_id_foreign` FOREIGN KEY (`cancelled_by_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `consultations`
--
ALTER TABLE `consultations`
  ADD CONSTRAINT `consultations_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `consultations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `consultations_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `coupon_usages`
--
ALTER TABLE `coupon_usages`
  ADD CONSTRAINT `coupon_usages_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coupon_usages_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coupon_usages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_profiles`
--
ALTER TABLE `customer_profiles`
  ADD CONSTRAINT `customer_profiles_preferred_city_id_foreign` FOREIGN KEY (`preferred_city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `customer_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `floor_template_mappings`
--
ALTER TABLE `floor_template_mappings`
  ADD CONSTRAINT `floor_template_mappings_layout_template_id_foreign` FOREIGN KEY (`layout_template_id`) REFERENCES `layout_templates` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `floor_template_mappings_mapped_by_foreign` FOREIGN KEY (`mapped_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `floor_template_mappings_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `floor_template_mappings_workspace_floor_id_foreign` FOREIGN KEY (`workspace_floor_id`) REFERENCES `workspace_floors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `floor_template_mappings_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_reservations`
--
ALTER TABLE `inventory_reservations`
  ADD CONSTRAINT `inventory_reservations_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inventory_reservations_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `layout_templates`
--
ALTER TABLE `layout_templates`
  ADD CONSTRAINT `layout_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `layout_templates_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `localities`
--
ALTER TABLE `localities`
  ADD CONSTRAINT `localities_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `model_has_permissions`
--
ALTER TABLE `model_has_permissions`
  ADD CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `model_has_roles`
--
ALTER TABLE `model_has_roles`
  ADD CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `otp_verifications`
--
ALTER TABLE `otp_verifications`
  ADD CONSTRAINT `otp_verifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `partner_inquiries`
--
ALTER TABLE `partner_inquiries`
  ADD CONSTRAINT `partner_inquiries_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `partner_inquiries_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD CONSTRAINT `payment_transactions_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payment_transactions_customer_user_id_foreign` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `providers`
--
ALTER TABLE `providers`
  ADD CONSTRAINT `providers_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `providers_owner_user_id_foreign` FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `providers_status_updated_by_foreign` FOREIGN KEY (`status_updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `providers_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `provider_bank_accounts`
--
ALTER TABLE `provider_bank_accounts`
  ADD CONSTRAINT `provider_bank_accounts_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `provider_documents`
--
ALTER TABLE `provider_documents`
  ADD CONSTRAINT `provider_documents_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `provider_documents_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `provider_roles`
--
ALTER TABLE `provider_roles`
  ADD CONSTRAINT `provider_roles_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `provider_roles_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `provider_settings`
--
ALTER TABLE `provider_settings`
  ADD CONSTRAINT `provider_settings_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `provider_users`
--
ALTER TABLE `provider_users`
  ADD CONSTRAINT `provider_users_invited_by_foreign` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `provider_users_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `provider_users_provider_role_id_foreign` FOREIGN KEY (`provider_role_id`) REFERENCES `provider_roles` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `provider_users_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `provider_users_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `refunds`
--
ALTER TABLE `refunds`
  ADD CONSTRAINT `refunds_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `refunds_cancellation_record_id_foreign` FOREIGN KEY (`cancellation_record_id`) REFERENCES `cancellation_records` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `refunds_payment_transaction_id_foreign` FOREIGN KEY (`payment_transaction_id`) REFERENCES `payment_transactions` (`id`);

--
-- Constraints for table `reserve_requests`
--
ALTER TABLE `reserve_requests`
  ADD CONSTRAINT `reserve_requests_assigned_provider_user_id_foreign` FOREIGN KEY (`assigned_provider_user_id`) REFERENCES `provider_users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reserve_requests_customer_user_id_foreign` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reserve_requests_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reserve_requests_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_has_permissions`
--
ALTER TABLE `role_has_permissions`
  ADD CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `support_tickets_assigned_admin_id_foreign` FOREIGN KEY (`assigned_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_tickets_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `support_tickets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD CONSTRAINT `system_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_favorites`
--
ALTER TABLE `user_favorites`
  ADD CONSTRAINT `user_favorites_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_favorites_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `workspaces`
--
ALTER TABLE `workspaces`
  ADD CONSTRAINT `workspaces_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `workspaces_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `workspace_categories` (`id`),
  ADD CONSTRAINT `workspaces_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`),
  ADD CONSTRAINT `workspaces_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `workspaces_locality_id_foreign` FOREIGN KEY (`locality_id`) REFERENCES `localities` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `workspaces_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `providers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `workspaces_subcategory_id_foreign` FOREIGN KEY (`subcategory_id`) REFERENCES `workspace_subcategories` (`id`),
  ADD CONSTRAINT `workspaces_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `workspace_amenities`
--
ALTER TABLE `workspace_amenities`
  ADD CONSTRAINT `workspace_amenities_amenity_id_foreign` FOREIGN KEY (`amenity_id`) REFERENCES `amenities` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `workspace_amenities_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `workspace_approval_histories`
--
ALTER TABLE `workspace_approval_histories`
  ADD CONSTRAINT `workspace_approval_histories_actor_user_id_foreign` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `workspace_approval_histories_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `workspace_floors`
--
ALTER TABLE `workspace_floors`
  ADD CONSTRAINT `workspace_floors_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `workspace_images`
--
ALTER TABLE `workspace_images`
  ADD CONSTRAINT `workspace_images_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `workspace_listing_configs`
--
ALTER TABLE `workspace_listing_configs`
  ADD CONSTRAINT `workspace_listing_configs_subcategory_id_foreign` FOREIGN KEY (`subcategory_id`) REFERENCES `workspace_subcategories` (`id`),
  ADD CONSTRAINT `workspace_listing_configs_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `workspace_reviews`
--
ALTER TABLE `workspace_reviews`
  ADD CONSTRAINT `workspace_reviews_moderated_by_foreign` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `workspace_reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `workspace_reviews_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `workspace_subcategories`
--
ALTER TABLE `workspace_subcategories`
  ADD CONSTRAINT `workspace_subcategories_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `workspace_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `workspace_working_hours`
--
ALTER TABLE `workspace_working_hours`
  ADD CONSTRAINT `workspace_working_hours_workspace_id_foreign` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
