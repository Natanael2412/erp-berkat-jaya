-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 19, 2026 at 06:57 AM
-- Server version: 8.4.3
-- PHP Version: 8.4.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `erp_berkat_jaya`
--

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('asset','liability','equity','revenue','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `normal_balance` enum('debit','credit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_cash` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`id`, `code`, `name`, `type`, `normal_balance`, `is_cash`, `is_active`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, '5-1300', 'Beban Write-off Persediaan', 'expense', 'debit', 0, 1, '2026-12-18 19:06:15', '2026-12-18 19:06:15', NULL),
(2, '1-1400', 'Piutang Usaha', 'asset', 'debit', 0, 1, '2026-12-18 19:06:16', '2026-12-18 19:06:16', NULL),
(3, '3-1100', 'Modal Pemilik', 'equity', 'credit', 0, 1, '2026-12-18 19:06:16', '2026-12-18 19:06:16', NULL),
(4, '1-1100', 'Kas', 'asset', 'debit', 1, 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(5, '1-1200', 'Bank', 'asset', 'debit', 1, 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(6, '1-1300', 'Persediaan Barang Dagang', 'asset', 'debit', 0, 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(7, '2-1100', 'Utang Usaha', 'liability', 'credit', 0, 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(8, '3-1200', 'Prive', 'equity', 'debit', 0, 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(9, '3-1300', 'Laba Ditahan', 'equity', 'credit', 0, 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(10, '4-1100', 'Penjualan', 'revenue', 'credit', 0, 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(11, '4-1200', 'Retur & Potongan Penjualan', 'revenue', 'debit', 0, 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(12, '5-1100', 'Harga Pokok Penjualan', 'expense', 'debit', 0, 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(13, '5-1200', 'Selisih Persediaan', 'expense', 'debit', 0, 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(14, '6-1100', 'Beban Operasional', 'expense', 'debit', 0, 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auditable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `auditable_id` bigint UNSIGNED NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `description`, `ip_address`, `created_at`) VALUES
(1, NULL, 'created', 'App\\Models\\User', 1, NULL, '{\"id\": 1, \"name\": \"Pemilik Toko\", \"role\": \"owner\", \"email\": \"owner@toko.com\", \"is_active\": true, \"email_verified_at\": \"2026-12-19 02:06:18\"}', 'Menambahkan Pengguna Pemilik Toko', NULL, '2026-12-18 19:06:18'),
(2, NULL, 'created', 'App\\Models\\User', 2, NULL, '{\"id\": 2, \"name\": \"Admin Gudang\", \"role\": \"admin\", \"email\": \"admin@toko.com\", \"is_active\": true, \"email_verified_at\": \"2026-12-19 02:06:18\"}', 'Menambahkan Pengguna Admin Gudang', NULL, '2026-12-18 19:06:18'),
(3, NULL, 'created', 'App\\Models\\User', 3, NULL, '{\"id\": 3, \"name\": \"Kasir Toko\", \"role\": \"cashier\", \"email\": \"kasir@toko.com\", \"is_active\": true, \"email_verified_at\": \"2026-12-19 02:06:18\"}', 'Menambahkan Pengguna Kasir Toko', NULL, '2026-12-18 19:06:19'),
(4, NULL, 'created', 'App\\Models\\User', 4, NULL, '{\"id\": 4, \"name\": \"Kasir Shift Siang\", \"role\": \"cashier\", \"email\": \"kasir2@toko.com\", \"is_active\": true, \"email_verified_at\": \"2026-12-19 02:06:19\"}', 'Menambahkan Pengguna Kasir Shift Siang', NULL, '2026-12-18 19:06:19'),
(5, NULL, 'created', 'App\\Models\\Account', 4, NULL, '{\"id\": 4, \"code\": \"1-1100\", \"name\": \"Kas\", \"type\": \"asset\", \"is_cash\": true, \"is_active\": true, \"normal_balance\": \"debit\"}', 'Menambahkan Bagan Akun (COA) 1-1100', NULL, '2026-12-18 19:06:19'),
(6, NULL, 'created', 'App\\Models\\Account', 5, NULL, '{\"id\": 5, \"code\": \"1-1200\", \"name\": \"Bank\", \"type\": \"asset\", \"is_cash\": true, \"is_active\": true, \"normal_balance\": \"debit\"}', 'Menambahkan Bagan Akun (COA) 1-1200', NULL, '2026-12-18 19:06:19'),
(7, NULL, 'created', 'App\\Models\\Account', 6, NULL, '{\"id\": 6, \"code\": \"1-1300\", \"name\": \"Persediaan Barang Dagang\", \"type\": \"asset\", \"is_cash\": false, \"is_active\": true, \"normal_balance\": \"debit\"}', 'Menambahkan Bagan Akun (COA) 1-1300', NULL, '2026-12-18 19:06:19'),
(8, NULL, 'created', 'App\\Models\\Account', 7, NULL, '{\"id\": 7, \"code\": \"2-1100\", \"name\": \"Utang Usaha\", \"type\": \"liability\", \"is_cash\": false, \"is_active\": true, \"normal_balance\": \"credit\"}', 'Menambahkan Bagan Akun (COA) 2-1100', NULL, '2026-12-18 19:06:19'),
(9, NULL, 'created', 'App\\Models\\Account', 8, NULL, '{\"id\": 8, \"code\": \"3-1200\", \"name\": \"Prive\", \"type\": \"equity\", \"is_cash\": false, \"is_active\": true, \"normal_balance\": \"debit\"}', 'Menambahkan Bagan Akun (COA) 3-1200', NULL, '2026-12-18 19:06:19'),
(10, NULL, 'created', 'App\\Models\\Account', 9, NULL, '{\"id\": 9, \"code\": \"3-1300\", \"name\": \"Laba Ditahan\", \"type\": \"equity\", \"is_cash\": false, \"is_active\": true, \"normal_balance\": \"credit\"}', 'Menambahkan Bagan Akun (COA) 3-1300', NULL, '2026-12-18 19:06:19'),
(11, NULL, 'created', 'App\\Models\\Account', 10, NULL, '{\"id\": 10, \"code\": \"4-1100\", \"name\": \"Penjualan\", \"type\": \"revenue\", \"is_cash\": false, \"is_active\": true, \"normal_balance\": \"credit\"}', 'Menambahkan Bagan Akun (COA) 4-1100', NULL, '2026-12-18 19:06:19'),
(12, NULL, 'created', 'App\\Models\\Account', 11, NULL, '{\"id\": 11, \"code\": \"4-1200\", \"name\": \"Retur & Potongan Penjualan\", \"type\": \"revenue\", \"is_cash\": false, \"is_active\": true, \"normal_balance\": \"debit\"}', 'Menambahkan Bagan Akun (COA) 4-1200', NULL, '2026-12-18 19:06:19'),
(13, NULL, 'created', 'App\\Models\\Account', 12, NULL, '{\"id\": 12, \"code\": \"5-1100\", \"name\": \"Harga Pokok Penjualan\", \"type\": \"expense\", \"is_cash\": false, \"is_active\": true, \"normal_balance\": \"debit\"}', 'Menambahkan Bagan Akun (COA) 5-1100', NULL, '2026-12-18 19:06:19'),
(14, NULL, 'created', 'App\\Models\\Account', 13, NULL, '{\"id\": 13, \"code\": \"5-1200\", \"name\": \"Selisih Persediaan\", \"type\": \"expense\", \"is_cash\": false, \"is_active\": true, \"normal_balance\": \"debit\"}', 'Menambahkan Bagan Akun (COA) 5-1200', NULL, '2026-12-18 19:06:19'),
(15, NULL, 'created', 'App\\Models\\Account', 14, NULL, '{\"id\": 14, \"code\": \"6-1100\", \"name\": \"Beban Operasional\", \"type\": \"expense\", \"is_cash\": false, \"is_active\": true, \"normal_balance\": \"debit\"}', 'Menambahkan Bagan Akun (COA) 6-1100', NULL, '2026-12-18 19:06:19'),
(16, NULL, 'created', 'App\\Models\\Unit', 1, NULL, '{\"id\": 1, \"code\": \"PCS\", \"name\": \"Pcs\", \"allows_decimal\": false}', 'Menambahkan Master Satuan PCS', NULL, '2026-12-18 19:06:19'),
(17, NULL, 'created', 'App\\Models\\Unit', 2, NULL, '{\"id\": 2, \"code\": \"M\", \"name\": \"Meter\", \"allows_decimal\": false}', 'Menambahkan Master Satuan M', NULL, '2026-12-18 19:06:19'),
(18, NULL, 'created', 'App\\Models\\Unit', 3, NULL, '{\"id\": 3, \"code\": \"ROLL\", \"name\": \"Roll\", \"allows_decimal\": false}', 'Menambahkan Master Satuan ROLL', NULL, '2026-12-18 19:06:19'),
(19, NULL, 'created', 'App\\Models\\Unit', 4, NULL, '{\"id\": 4, \"code\": \"BOX\", \"name\": \"Box\", \"allows_decimal\": false}', 'Menambahkan Master Satuan BOX', NULL, '2026-12-18 19:06:19'),
(20, NULL, 'created', 'App\\Models\\Unit', 5, NULL, '{\"id\": 5, \"code\": \"DUS\", \"name\": \"Dus\", \"allows_decimal\": false}', 'Menambahkan Master Satuan DUS', NULL, '2026-12-18 19:06:19'),
(21, NULL, 'created', 'App\\Models\\Unit', 6, NULL, '{\"id\": 6, \"code\": \"PAK\", \"name\": \"Pak\", \"allows_decimal\": false}', 'Menambahkan Master Satuan PAK', NULL, '2026-12-18 19:06:19'),
(22, NULL, 'created', 'App\\Models\\Unit', 7, NULL, '{\"id\": 7, \"code\": \"LSN\", \"name\": \"Lusin\", \"allows_decimal\": false}', 'Menambahkan Master Satuan LSN', NULL, '2026-12-18 19:06:19'),
(23, NULL, 'created', 'App\\Models\\Unit', 8, NULL, '{\"id\": 8, \"code\": \"UNIT\", \"name\": \"Unit\", \"allows_decimal\": false}', 'Menambahkan Master Satuan UNIT', NULL, '2026-12-18 19:06:19'),
(24, NULL, 'created', 'App\\Models\\Supplier', 1, NULL, '{\"id\": 1, \"code\": \"SUP-001\", \"name\": \"PT Sinar Kabel Nusantara\", \"phone\": \"024-7601122\", \"address\": \"Kawasan Industri Terboyo, Semarang\", \"is_active\": true}', 'Menambahkan Supplier SUP-001', NULL, '2026-12-18 19:06:19'),
(25, NULL, 'created', 'App\\Models\\Supplier', 2, NULL, '{\"id\": 2, \"code\": \"SUP-002\", \"name\": \"PT Schneider Elektrik Jateng\", \"phone\": \"024-8412233\", \"address\": \"Jl. Pemuda, Semarang Tengah\", \"is_active\": true}', 'Menambahkan Supplier SUP-002', NULL, '2026-12-18 19:06:19'),
(26, NULL, 'created', 'App\\Models\\Supplier', 3, NULL, '{\"id\": 3, \"code\": \"SUP-003\", \"name\": \"CV Cahaya Lampu Makmur\", \"phone\": \"021-8899003\", \"address\": \"Pulogadung, Jakarta Timur\", \"is_active\": true}', 'Menambahkan Supplier SUP-003', NULL, '2026-12-18 19:06:19'),
(27, NULL, 'created', 'App\\Models\\Supplier', 4, NULL, '{\"id\": 4, \"code\": \"SUP-004\", \"name\": \"UD Broco & Uticon Sentosa\", \"phone\": \"021-6623344\", \"address\": \"Mangga Dua, Jakarta Barat\", \"is_active\": true}', 'Menambahkan Supplier SUP-004', NULL, '2026-12-18 19:06:19'),
(28, NULL, 'created', 'App\\Models\\Supplier', 5, NULL, '{\"id\": 5, \"code\": \"SUP-005\", \"name\": \"CV Bintang Instalasi Teknik\", \"phone\": \"024-3547788\", \"address\": \"Jl. MT Haryono, Semarang\", \"is_active\": true}', 'Menambahkan Supplier SUP-005', NULL, '2026-12-18 19:06:19'),
(29, NULL, 'created', 'App\\Models\\Supplier', 6, NULL, '{\"id\": 6, \"code\": \"SUP-006\", \"name\": \"PT Megah Peralatan Listrik\", \"phone\": \"031-7788990\", \"address\": \"Margomulyo, Surabaya\", \"is_active\": true}', 'Menambahkan Supplier SUP-006', NULL, '2026-12-18 19:06:19'),
(30, 1, 'created', 'App\\Models\\Product', 1, NULL, '{\"id\": 1, \"sku\": \"KBL-NYM-2X15\", \"name\": \"Kabel NYM 2x1.5 mm² Eterna\", \"is_active\": true, \"min_stock\": 100, \"base_unit_id\": 2}', 'Menambahkan Produk KBL-NYM-2X15', NULL, '2026-11-30 01:00:00'),
(31, 1, 'created', 'App\\Models\\ProductUnit', 1, NULL, '{\"id\": 1, \"unit_id\": 2, \"is_active\": true, \"product_id\": 1, \"selling_price\": 7500, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #1', NULL, '2026-11-30 01:00:00'),
(32, 1, 'created', 'App\\Models\\ProductUnit', 2, NULL, '{\"id\": 2, \"unit_id\": 3, \"is_active\": true, \"product_id\": 1, \"selling_price\": 350000, \"conversion_factor\": 50, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #2', NULL, '2026-11-30 01:00:00'),
(33, 1, 'created', 'App\\Models\\Product', 2, NULL, '{\"id\": 2, \"sku\": \"KBL-NYM-2X25\", \"name\": \"Kabel NYM 2x2.5 mm² Eterna\", \"is_active\": true, \"min_stock\": 100, \"base_unit_id\": 2}', 'Menambahkan Produk KBL-NYM-2X25', NULL, '2026-11-30 01:00:00'),
(34, 1, 'created', 'App\\Models\\ProductUnit', 3, NULL, '{\"id\": 3, \"unit_id\": 2, \"is_active\": true, \"product_id\": 2, \"selling_price\": 10500, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #3', NULL, '2026-11-30 01:00:00'),
(35, 1, 'created', 'App\\Models\\ProductUnit', 4, NULL, '{\"id\": 4, \"unit_id\": 3, \"is_active\": true, \"product_id\": 2, \"selling_price\": 495000, \"conversion_factor\": 50, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #4', NULL, '2026-11-30 01:00:00'),
(36, 1, 'created', 'App\\Models\\Product', 3, NULL, '{\"id\": 3, \"sku\": \"KBL-NYM-3X15\", \"name\": \"Kabel NYM 3x1.5 mm² Supreme\", \"is_active\": true, \"min_stock\": 100, \"base_unit_id\": 2}', 'Menambahkan Produk KBL-NYM-3X15', NULL, '2026-11-30 01:00:00'),
(37, 1, 'created', 'App\\Models\\ProductUnit', 5, NULL, '{\"id\": 5, \"unit_id\": 2, \"is_active\": true, \"product_id\": 3, \"selling_price\": 9800, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #5', NULL, '2026-11-30 01:00:00'),
(38, 1, 'created', 'App\\Models\\ProductUnit', 6, NULL, '{\"id\": 6, \"unit_id\": 3, \"is_active\": true, \"product_id\": 3, \"selling_price\": 465000, \"conversion_factor\": 50, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #6', NULL, '2026-11-30 01:00:00'),
(39, 1, 'created', 'App\\Models\\Product', 4, NULL, '{\"id\": 4, \"sku\": \"KBL-NYM-3X25\", \"name\": \"Kabel NYM 3x2.5 mm² Supreme\", \"is_active\": true, \"min_stock\": 100, \"base_unit_id\": 2}', 'Menambahkan Produk KBL-NYM-3X25', NULL, '2026-11-30 01:00:00'),
(40, 1, 'created', 'App\\Models\\ProductUnit', 7, NULL, '{\"id\": 7, \"unit_id\": 2, \"is_active\": true, \"product_id\": 4, \"selling_price\": 12500, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #7', NULL, '2026-11-30 01:00:00'),
(41, 1, 'created', 'App\\Models\\ProductUnit', 8, NULL, '{\"id\": 8, \"unit_id\": 3, \"is_active\": true, \"product_id\": 4, \"selling_price\": 590000, \"conversion_factor\": 50, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #8', NULL, '2026-11-30 01:00:00'),
(42, 1, 'created', 'App\\Models\\Product', 5, NULL, '{\"id\": 5, \"sku\": \"KBL-NYA-1X15\", \"name\": \"Kabel NYA 1.5 mm² Tunggal Merah/Biru\", \"is_active\": true, \"min_stock\": 100, \"base_unit_id\": 2}', 'Menambahkan Produk KBL-NYA-1X15', NULL, '2026-11-30 01:00:00'),
(43, 1, 'created', 'App\\Models\\ProductUnit', 9, NULL, '{\"id\": 9, \"unit_id\": 2, \"is_active\": true, \"product_id\": 5, \"selling_price\": 3800, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #9', NULL, '2026-11-30 01:00:00'),
(44, 1, 'created', 'App\\Models\\ProductUnit', 10, NULL, '{\"id\": 10, \"unit_id\": 3, \"is_active\": true, \"product_id\": 5, \"selling_price\": 345000, \"conversion_factor\": 100, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #10', NULL, '2026-11-30 01:00:00'),
(45, 1, 'created', 'App\\Models\\Product', 6, NULL, '{\"id\": 6, \"sku\": \"KBL-NYYHY-2X075\", \"name\": \"Kabel NYYHY 2x0.75 mm² Serabut Hitam\", \"is_active\": true, \"min_stock\": 50, \"base_unit_id\": 2}', 'Menambahkan Produk KBL-NYYHY-2X075', NULL, '2026-11-30 01:00:00'),
(46, 1, 'created', 'App\\Models\\ProductUnit', 11, NULL, '{\"id\": 11, \"unit_id\": 2, \"is_active\": true, \"product_id\": 6, \"selling_price\": 6500, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #11', NULL, '2026-11-30 01:00:00'),
(47, 1, 'created', 'App\\Models\\ProductUnit', 12, NULL, '{\"id\": 12, \"unit_id\": 3, \"is_active\": true, \"product_id\": 6, \"selling_price\": 305000, \"conversion_factor\": 50, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #12', NULL, '2026-11-30 01:00:00'),
(48, 1, 'created', 'App\\Models\\Product', 7, NULL, '{\"id\": 7, \"sku\": \"LMP-LED-7W\", \"name\": \"Lampu LED Philips MyCare 7W Putih\", \"is_active\": true, \"min_stock\": 24, \"base_unit_id\": 1}', 'Menambahkan Produk LMP-LED-7W', NULL, '2026-11-30 01:00:00'),
(49, 1, 'created', 'App\\Models\\ProductUnit', 13, NULL, '{\"id\": 13, \"unit_id\": 1, \"is_active\": true, \"product_id\": 7, \"selling_price\": 29000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #13', NULL, '2026-11-30 01:00:00'),
(50, 1, 'created', 'App\\Models\\ProductUnit', 14, NULL, '{\"id\": 14, \"unit_id\": 4, \"is_active\": true, \"product_id\": 7, \"selling_price\": 324000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #14', NULL, '2026-11-30 01:00:00'),
(51, 1, 'created', 'App\\Models\\Product', 8, NULL, '{\"id\": 8, \"sku\": \"LMP-LED-10W\", \"name\": \"Lampu LED Philips MyCare 10W Putih\", \"is_active\": true, \"min_stock\": 24, \"base_unit_id\": 1}', 'Menambahkan Produk LMP-LED-10W', NULL, '2026-11-30 01:00:00'),
(52, 1, 'created', 'App\\Models\\ProductUnit', 15, NULL, '{\"id\": 15, \"unit_id\": 1, \"is_active\": true, \"product_id\": 8, \"selling_price\": 36000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #15', NULL, '2026-11-30 01:00:00'),
(53, 1, 'created', 'App\\Models\\ProductUnit', 16, NULL, '{\"id\": 16, \"unit_id\": 4, \"is_active\": true, \"product_id\": 8, \"selling_price\": 408000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #16', NULL, '2026-11-30 01:00:00'),
(54, 1, 'created', 'App\\Models\\Product', 9, NULL, '{\"id\": 9, \"sku\": \"LMP-LED-12W\", \"name\": \"Lampu LED Philips MyCare 12W Putih\", \"is_active\": true, \"min_stock\": 24, \"base_unit_id\": 1}', 'Menambahkan Produk LMP-LED-12W', NULL, '2026-11-30 01:00:00'),
(55, 1, 'created', 'App\\Models\\ProductUnit', 17, NULL, '{\"id\": 17, \"unit_id\": 1, \"is_active\": true, \"product_id\": 9, \"selling_price\": 42000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #17', NULL, '2026-11-30 01:00:00'),
(56, 1, 'created', 'App\\Models\\ProductUnit', 18, NULL, '{\"id\": 18, \"unit_id\": 4, \"is_active\": true, \"product_id\": 9, \"selling_price\": 480000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #18', NULL, '2026-11-30 01:00:00'),
(57, 1, 'created', 'App\\Models\\Product', 10, NULL, '{\"id\": 10, \"sku\": \"LMP-LED-19W\", \"name\": \"Lampu LED Philips TrueForce 19W\", \"is_active\": true, \"min_stock\": 12, \"base_unit_id\": 1}', 'Menambahkan Produk LMP-LED-19W', NULL, '2026-11-30 01:00:00'),
(58, 1, 'created', 'App\\Models\\ProductUnit', 19, NULL, '{\"id\": 19, \"unit_id\": 1, \"is_active\": true, \"product_id\": 10, \"selling_price\": 72000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #19', NULL, '2026-11-30 01:00:00'),
(59, 1, 'created', 'App\\Models\\ProductUnit', 20, NULL, '{\"id\": 20, \"unit_id\": 5, \"is_active\": true, \"product_id\": 10, \"selling_price\": 816000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #20', NULL, '2026-11-30 01:00:00'),
(60, 1, 'created', 'App\\Models\\Product', 11, NULL, '{\"id\": 11, \"sku\": \"LMP-HNC-15W\", \"name\": \"Lampu LED Hannochs Nova 15W\", \"is_active\": true, \"min_stock\": 24, \"base_unit_id\": 1}', 'Menambahkan Produk LMP-HNC-15W', NULL, '2026-11-30 01:00:00'),
(61, 1, 'created', 'App\\Models\\ProductUnit', 21, NULL, '{\"id\": 21, \"unit_id\": 1, \"is_active\": true, \"product_id\": 11, \"selling_price\": 38000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #21', NULL, '2026-11-30 01:00:00'),
(62, 1, 'created', 'App\\Models\\ProductUnit', 22, NULL, '{\"id\": 22, \"unit_id\": 4, \"is_active\": true, \"product_id\": 11, \"selling_price\": 432000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #22', NULL, '2026-11-30 01:00:00'),
(63, 1, 'created', 'App\\Models\\Product', 12, NULL, '{\"id\": 12, \"sku\": \"LMP-PNL-12W\", \"name\": \"Lampu Downlight LED Panel Inbow 12W\", \"is_active\": true, \"min_stock\": 15, \"base_unit_id\": 1}', 'Menambahkan Produk LMP-PNL-12W', NULL, '2026-11-30 01:00:00'),
(64, 1, 'created', 'App\\Models\\ProductUnit', 23, NULL, '{\"id\": 23, \"unit_id\": 1, \"is_active\": true, \"product_id\": 12, \"selling_price\": 55000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #23', NULL, '2026-11-30 01:00:00'),
(65, 1, 'created', 'App\\Models\\ProductUnit', 24, NULL, '{\"id\": 24, \"unit_id\": 4, \"is_active\": true, \"product_id\": 12, \"selling_price\": 520000, \"conversion_factor\": 10, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #24', NULL, '2026-11-30 01:00:00'),
(66, 1, 'created', 'App\\Models\\Product', 13, NULL, '{\"id\": 13, \"sku\": \"LMP-TL-18W\", \"name\": \"Lampu TL LED Ecofit 18W 120cm\", \"is_active\": true, \"min_stock\": 20, \"base_unit_id\": 1}', 'Menambahkan Produk LMP-TL-18W', NULL, '2026-11-30 01:00:00'),
(67, 1, 'created', 'App\\Models\\ProductUnit', 25, NULL, '{\"id\": 25, \"unit_id\": 1, \"is_active\": true, \"product_id\": 13, \"selling_price\": 48000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #25', NULL, '2026-11-30 01:00:00'),
(68, 1, 'created', 'App\\Models\\ProductUnit', 26, NULL, '{\"id\": 26, \"unit_id\": 5, \"is_active\": true, \"product_id\": 13, \"selling_price\": 900000, \"conversion_factor\": 20, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #26', NULL, '2026-11-30 01:00:00'),
(69, 1, 'created', 'App\\Models\\Product', 14, NULL, '{\"id\": 14, \"sku\": \"LMP-SRT-50W\", \"name\": \"Lampu Sorot Floodlight LED 50W IP65\", \"is_active\": true, \"min_stock\": 12, \"base_unit_id\": 1}', 'Menambahkan Produk LMP-SRT-50W', NULL, '2026-11-30 01:00:00'),
(70, 1, 'created', 'App\\Models\\ProductUnit', 27, NULL, '{\"id\": 27, \"unit_id\": 1, \"is_active\": true, \"product_id\": 14, \"selling_price\": 135000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #27', NULL, '2026-11-30 01:00:00'),
(71, 1, 'created', 'App\\Models\\ProductUnit', 28, NULL, '{\"id\": 28, \"unit_id\": 5, \"is_active\": true, \"product_id\": 14, \"selling_price\": 1280000, \"conversion_factor\": 10, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #28', NULL, '2026-11-30 01:00:00'),
(72, 1, 'created', 'App\\Models\\Product', 15, NULL, '{\"id\": 15, \"sku\": \"LMP-FIT-1210\", \"name\": \"Fitting Plafon Broco 1210 Cream\", \"is_active\": true, \"min_stock\": 24, \"base_unit_id\": 1}', 'Menambahkan Produk LMP-FIT-1210', NULL, '2026-11-30 01:00:00'),
(73, 1, 'created', 'App\\Models\\ProductUnit', 29, NULL, '{\"id\": 29, \"unit_id\": 1, \"is_active\": true, \"product_id\": 15, \"selling_price\": 14000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #29', NULL, '2026-11-30 01:00:00'),
(74, 1, 'created', 'App\\Models\\ProductUnit', 30, NULL, '{\"id\": 30, \"unit_id\": 4, \"is_active\": true, \"product_id\": 15, \"selling_price\": 156000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #30', NULL, '2026-11-30 01:00:00'),
(75, 1, 'created', 'App\\Models\\Product', 16, NULL, '{\"id\": 16, \"sku\": \"MCB-SCH-4A\", \"name\": \"MCB Schneider Domae 4A 1P\", \"is_active\": true, \"min_stock\": 12, \"base_unit_id\": 1}', 'Menambahkan Produk MCB-SCH-4A', NULL, '2026-11-30 01:00:00'),
(76, 1, 'created', 'App\\Models\\ProductUnit', 31, NULL, '{\"id\": 31, \"unit_id\": 1, \"is_active\": true, \"product_id\": 16, \"selling_price\": 64000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #31', NULL, '2026-11-30 01:00:00'),
(77, 1, 'created', 'App\\Models\\ProductUnit', 32, NULL, '{\"id\": 32, \"unit_id\": 4, \"is_active\": true, \"product_id\": 16, \"selling_price\": 732000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #32', NULL, '2026-11-30 01:00:00'),
(78, 1, 'created', 'App\\Models\\Product', 17, NULL, '{\"id\": 17, \"sku\": \"MCB-SCH-6A\", \"name\": \"MCB Schneider Domae 6A 1P\", \"is_active\": true, \"min_stock\": 12, \"base_unit_id\": 1}', 'Menambahkan Produk MCB-SCH-6A', NULL, '2026-11-30 01:00:00'),
(79, 1, 'created', 'App\\Models\\ProductUnit', 33, NULL, '{\"id\": 33, \"unit_id\": 1, \"is_active\": true, \"product_id\": 17, \"selling_price\": 65000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #33', NULL, '2026-11-30 01:00:00'),
(80, 1, 'created', 'App\\Models\\ProductUnit', 34, NULL, '{\"id\": 34, \"unit_id\": 4, \"is_active\": true, \"product_id\": 17, \"selling_price\": 744000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #34', NULL, '2026-11-30 01:00:00'),
(81, 1, 'created', 'App\\Models\\Product', 18, NULL, '{\"id\": 18, \"sku\": \"MCB-SCH-10A\", \"name\": \"MCB Schneider Domae 10A 1P\", \"is_active\": true, \"min_stock\": 12, \"base_unit_id\": 1}', 'Menambahkan Produk MCB-SCH-10A', NULL, '2026-11-30 01:00:00'),
(82, 1, 'created', 'App\\Models\\ProductUnit', 35, NULL, '{\"id\": 35, \"unit_id\": 1, \"is_active\": true, \"product_id\": 18, \"selling_price\": 68000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #35', NULL, '2026-11-30 01:00:00'),
(83, 1, 'created', 'App\\Models\\ProductUnit', 36, NULL, '{\"id\": 36, \"unit_id\": 4, \"is_active\": true, \"product_id\": 18, \"selling_price\": 780000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #36', NULL, '2026-11-30 01:00:00'),
(84, 1, 'created', 'App\\Models\\Product', 19, NULL, '{\"id\": 19, \"sku\": \"MCB-SCH-16A\", \"name\": \"MCB Schneider Domae 16A 1P\", \"is_active\": true, \"min_stock\": 12, \"base_unit_id\": 1}', 'Menambahkan Produk MCB-SCH-16A', NULL, '2026-11-30 01:00:00'),
(85, 1, 'created', 'App\\Models\\ProductUnit', 37, NULL, '{\"id\": 37, \"unit_id\": 1, \"is_active\": true, \"product_id\": 19, \"selling_price\": 69000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #37', NULL, '2026-11-30 01:00:00'),
(86, 1, 'created', 'App\\Models\\ProductUnit', 38, NULL, '{\"id\": 38, \"unit_id\": 4, \"is_active\": true, \"product_id\": 19, \"selling_price\": 792000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #38', NULL, '2026-11-30 01:00:00'),
(87, 1, 'created', 'App\\Models\\Product', 20, NULL, '{\"id\": 20, \"sku\": \"MCB-SCH-20A\", \"name\": \"MCB Schneider Domae 20A 1P\", \"is_active\": true, \"min_stock\": 12, \"base_unit_id\": 1}', 'Menambahkan Produk MCB-SCH-20A', NULL, '2026-11-30 01:00:00'),
(88, 1, 'created', 'App\\Models\\ProductUnit', 39, NULL, '{\"id\": 39, \"unit_id\": 1, \"is_active\": true, \"product_id\": 20, \"selling_price\": 72000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #39', NULL, '2026-11-30 01:00:00'),
(89, 1, 'created', 'App\\Models\\ProductUnit', 40, NULL, '{\"id\": 40, \"unit_id\": 4, \"is_active\": true, \"product_id\": 20, \"selling_price\": 828000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #40', NULL, '2026-11-30 01:00:00'),
(90, 1, 'created', 'App\\Models\\Product', 21, NULL, '{\"id\": 21, \"sku\": \"MCB-ELCB-25A\", \"name\": \"ELCB Schneider Domae 25A 30mA\", \"is_active\": true, \"min_stock\": 8, \"base_unit_id\": 1}', 'Menambahkan Produk MCB-ELCB-25A', NULL, '2026-11-30 01:00:00'),
(91, 1, 'created', 'App\\Models\\ProductUnit', 41, NULL, '{\"id\": 41, \"unit_id\": 1, \"is_active\": true, \"product_id\": 21, \"selling_price\": 385000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #41', NULL, '2026-11-30 01:00:00'),
(92, 1, 'created', 'App\\Models\\ProductUnit', 42, NULL, '{\"id\": 42, \"unit_id\": 4, \"is_active\": true, \"product_id\": 21, \"selling_price\": 2220000, \"conversion_factor\": 6, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #42', NULL, '2026-11-30 01:00:00'),
(93, 1, 'created', 'App\\Models\\Product', 22, NULL, '{\"id\": 22, \"sku\": \"MCB-BOX-4G\", \"name\": \"Box MCB 4 Grup Inbow Presto\", \"is_active\": true, \"min_stock\": 10, \"base_unit_id\": 1}', 'Menambahkan Produk MCB-BOX-4G', NULL, '2026-11-30 01:00:00'),
(94, 1, 'created', 'App\\Models\\ProductUnit', 43, NULL, '{\"id\": 43, \"unit_id\": 1, \"is_active\": true, \"product_id\": 22, \"selling_price\": 35000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #43', NULL, '2026-11-30 01:00:00'),
(95, 1, 'created', 'App\\Models\\ProductUnit', 44, NULL, '{\"id\": 44, \"unit_id\": 5, \"is_active\": true, \"product_id\": 22, \"selling_price\": 330000, \"conversion_factor\": 10, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #44', NULL, '2026-11-30 01:00:00'),
(96, 1, 'created', 'App\\Models\\Product', 23, NULL, '{\"id\": 23, \"sku\": \"SKL-BRC-01\", \"name\": \"Saklar Tunggal Inbow Broco Galleo\", \"is_active\": true, \"min_stock\": 20, \"base_unit_id\": 1}', 'Menambahkan Produk SKL-BRC-01', NULL, '2026-11-30 01:00:00'),
(97, 1, 'created', 'App\\Models\\ProductUnit', 45, NULL, '{\"id\": 45, \"unit_id\": 1, \"is_active\": true, \"product_id\": 23, \"selling_price\": 19000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #45', NULL, '2026-11-30 01:00:00'),
(98, 1, 'created', 'App\\Models\\ProductUnit', 46, NULL, '{\"id\": 46, \"unit_id\": 4, \"is_active\": true, \"product_id\": 23, \"selling_price\": 175000, \"conversion_factor\": 10, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #46', NULL, '2026-11-30 01:00:00'),
(99, 1, 'created', 'App\\Models\\Product', 24, NULL, '{\"id\": 24, \"sku\": \"SKL-BRC-02\", \"name\": \"Saklar Seri / Ganda Inbow Broco Galleo\", \"is_active\": true, \"min_stock\": 20, \"base_unit_id\": 1}', 'Menambahkan Produk SKL-BRC-02', NULL, '2026-11-30 01:00:00'),
(100, 1, 'created', 'App\\Models\\ProductUnit', 47, NULL, '{\"id\": 47, \"unit_id\": 1, \"is_active\": true, \"product_id\": 24, \"selling_price\": 24000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #47', NULL, '2026-11-30 01:00:00'),
(101, 1, 'created', 'App\\Models\\ProductUnit', 48, NULL, '{\"id\": 48, \"unit_id\": 4, \"is_active\": true, \"product_id\": 24, \"selling_price\": 225000, \"conversion_factor\": 10, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #48', NULL, '2026-11-30 01:00:00'),
(102, 1, 'created', 'App\\Models\\Product', 25, NULL, '{\"id\": 25, \"sku\": \"STK-BRC-01\", \"name\": \"Stop Kontak Inbow CP Broco Galleo\", \"is_active\": true, \"min_stock\": 20, \"base_unit_id\": 1}', 'Menambahkan Produk STK-BRC-01', NULL, '2026-11-30 01:00:00'),
(103, 1, 'created', 'App\\Models\\ProductUnit', 49, NULL, '{\"id\": 49, \"unit_id\": 1, \"is_active\": true, \"product_id\": 25, \"selling_price\": 23000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #49', NULL, '2026-11-30 01:00:00'),
(104, 1, 'created', 'App\\Models\\ProductUnit', 50, NULL, '{\"id\": 50, \"unit_id\": 4, \"is_active\": true, \"product_id\": 25, \"selling_price\": 215000, \"conversion_factor\": 10, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #50', NULL, '2026-11-30 01:00:00'),
(105, 1, 'created', 'App\\Models\\Product', 26, NULL, '{\"id\": 26, \"sku\": \"STK-UTC-4L\", \"name\": \"Stop Kontak 4 Lubang + Kabel 3m Uticon\", \"is_active\": true, \"min_stock\": 12, \"base_unit_id\": 1}', 'Menambahkan Produk STK-UTC-4L', NULL, '2026-11-30 01:00:00'),
(106, 1, 'created', 'App\\Models\\ProductUnit', 51, NULL, '{\"id\": 51, \"unit_id\": 1, \"is_active\": true, \"product_id\": 26, \"selling_price\": 62000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #51', NULL, '2026-11-30 01:00:00'),
(107, 1, 'created', 'App\\Models\\ProductUnit', 52, NULL, '{\"id\": 52, \"unit_id\": 5, \"is_active\": true, \"product_id\": 26, \"selling_price\": 708000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #52', NULL, '2026-11-30 01:00:00'),
(108, 1, 'created', 'App\\Models\\Product', 27, NULL, '{\"id\": 27, \"sku\": \"STK-UTC-6L\", \"name\": \"Stop Kontak 6 Lubang Saklar Individu Uticon\", \"is_active\": true, \"min_stock\": 12, \"base_unit_id\": 1}', 'Menambahkan Produk STK-UTC-6L', NULL, '2026-11-30 01:00:00'),
(109, 1, 'created', 'App\\Models\\ProductUnit', 53, NULL, '{\"id\": 53, \"unit_id\": 1, \"is_active\": true, \"product_id\": 27, \"selling_price\": 95000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #53', NULL, '2026-11-30 01:00:00'),
(110, 1, 'created', 'App\\Models\\ProductUnit', 54, NULL, '{\"id\": 54, \"unit_id\": 5, \"is_active\": true, \"product_id\": 27, \"selling_price\": 910000, \"conversion_factor\": 10, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #54', NULL, '2026-11-30 01:00:00'),
(111, 1, 'created', 'App\\Models\\Product', 28, NULL, '{\"id\": 28, \"sku\": \"STK-ARD-BRC\", \"name\": \"Steker Arde Bulat Broco\", \"is_active\": true, \"min_stock\": 20, \"base_unit_id\": 1}', 'Menambahkan Produk STK-ARD-BRC', NULL, '2026-11-30 01:00:00'),
(112, 1, 'created', 'App\\Models\\ProductUnit', 55, NULL, '{\"id\": 55, \"unit_id\": 1, \"is_active\": true, \"product_id\": 28, \"selling_price\": 13000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #55', NULL, '2026-11-30 01:00:00'),
(113, 1, 'created', 'App\\Models\\ProductUnit', 56, NULL, '{\"id\": 56, \"unit_id\": 4, \"is_active\": true, \"product_id\": 28, \"selling_price\": 240000, \"conversion_factor\": 20, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #56', NULL, '2026-11-30 01:00:00'),
(114, 1, 'created', 'App\\Models\\Product', 29, NULL, '{\"id\": 29, \"sku\": \"STK-TM3-UTC\", \"name\": \"Steker T-Multi 3 Arah Uticon\", \"is_active\": true, \"min_stock\": 12, \"base_unit_id\": 1}', 'Menambahkan Produk STK-TM3-UTC', NULL, '2026-11-30 01:00:00'),
(115, 1, 'created', 'App\\Models\\ProductUnit', 57, NULL, '{\"id\": 57, \"unit_id\": 1, \"is_active\": true, \"product_id\": 29, \"selling_price\": 25000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #57', NULL, '2026-11-30 01:00:00'),
(116, 1, 'created', 'App\\Models\\ProductUnit', 58, NULL, '{\"id\": 58, \"unit_id\": 4, \"is_active\": true, \"product_id\": 29, \"selling_price\": 282000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #58', NULL, '2026-11-30 01:00:00'),
(117, 1, 'created', 'App\\Models\\Product', 30, NULL, '{\"id\": 30, \"sku\": \"AKS-PIP-20\", \"name\": \"Pipa Conduit PVC 20mm 2.9m Clipsal\", \"is_active\": true, \"min_stock\": 25, \"base_unit_id\": 1}', 'Menambahkan Produk AKS-PIP-20', NULL, '2026-11-30 01:00:00'),
(118, 1, 'created', 'App\\Models\\ProductUnit', 59, NULL, '{\"id\": 59, \"unit_id\": 1, \"is_active\": true, \"product_id\": 30, \"selling_price\": 16500, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #59', NULL, '2026-11-30 01:00:00'),
(119, 1, 'created', 'App\\Models\\ProductUnit', 60, NULL, '{\"id\": 60, \"unit_id\": 6, \"is_active\": true, \"product_id\": 30, \"selling_price\": 387500, \"conversion_factor\": 25, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #60', NULL, '2026-11-30 01:00:00'),
(120, 1, 'created', 'App\\Models\\Product', 31, NULL, '{\"id\": 31, \"sku\": \"AKS-KLM-20\", \"name\": \"Klem Pipa Conduit 20mm\", \"is_active\": true, \"min_stock\": 50, \"base_unit_id\": 1}', 'Menambahkan Produk AKS-KLM-20', NULL, '2026-11-30 01:00:00'),
(121, 1, 'created', 'App\\Models\\ProductUnit', 61, NULL, '{\"id\": 61, \"unit_id\": 1, \"is_active\": true, \"product_id\": 31, \"selling_price\": 1500, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #61', NULL, '2026-11-30 01:00:00'),
(122, 1, 'created', 'App\\Models\\ProductUnit', 62, NULL, '{\"id\": 62, \"unit_id\": 6, \"is_active\": true, \"product_id\": 31, \"selling_price\": 65000, \"conversion_factor\": 50, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #62', NULL, '2026-11-30 01:00:00'),
(123, 1, 'created', 'App\\Models\\Product', 32, NULL, '{\"id\": 32, \"sku\": \"AKS-INB-PVC\", \"name\": \"Inbow Dus / Mangkok Saklar PVC\", \"is_active\": true, \"min_stock\": 40, \"base_unit_id\": 1}', 'Menambahkan Produk AKS-INB-PVC', NULL, '2026-11-30 01:00:00'),
(124, 1, 'created', 'App\\Models\\ProductUnit', 63, NULL, '{\"id\": 63, \"unit_id\": 1, \"is_active\": true, \"product_id\": 32, \"selling_price\": 3500, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #63', NULL, '2026-11-30 01:00:00'),
(125, 1, 'created', 'App\\Models\\ProductUnit', 64, NULL, '{\"id\": 64, \"unit_id\": 6, \"is_active\": true, \"product_id\": 32, \"selling_price\": 60000, \"conversion_factor\": 20, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #64', NULL, '2026-11-30 01:00:00'),
(126, 1, 'created', 'App\\Models\\Product', 33, NULL, '{\"id\": 33, \"sku\": \"AKS-ISO-NTO\", \"name\": \"Isolasi Listrik Nitto Hitam 3/4\\\"\", \"is_active\": true, \"min_stock\": 24, \"base_unit_id\": 1}', 'Menambahkan Produk AKS-ISO-NTO', NULL, '2026-11-30 01:00:00'),
(127, 1, 'created', 'App\\Models\\ProductUnit', 65, NULL, '{\"id\": 65, \"unit_id\": 1, \"is_active\": true, \"product_id\": 33, \"selling_price\": 11000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #65', NULL, '2026-11-30 01:00:00'),
(128, 1, 'created', 'App\\Models\\ProductUnit', 66, NULL, '{\"id\": 66, \"unit_id\": 7, \"is_active\": true, \"product_id\": 33, \"selling_price\": 120000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #66', NULL, '2026-11-30 01:00:00'),
(129, 1, 'created', 'App\\Models\\Product', 34, NULL, '{\"id\": 34, \"sku\": \"AKS-TIE-20\", \"name\": \"Cable Ties Nylon 20cm Putih\", \"is_active\": true, \"min_stock\": 15, \"base_unit_id\": 1}', 'Menambahkan Produk AKS-TIE-20', NULL, '2026-11-30 01:00:00'),
(130, 1, 'created', 'App\\Models\\ProductUnit', 67, NULL, '{\"id\": 67, \"unit_id\": 1, \"is_active\": true, \"product_id\": 34, \"selling_price\": 14000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #67', NULL, '2026-11-30 01:00:00'),
(131, 1, 'created', 'App\\Models\\ProductUnit', 68, NULL, '{\"id\": 68, \"unit_id\": 6, \"is_active\": true, \"product_id\": 34, \"selling_price\": 128000, \"conversion_factor\": 10, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #68', NULL, '2026-11-30 01:00:00'),
(132, 1, 'created', 'App\\Models\\Product', 35, NULL, '{\"id\": 35, \"sku\": \"AKS-TSP-TKR\", \"name\": \"Tespen Listrik Standar Tekiro\", \"is_active\": true, \"min_stock\": 12, \"base_unit_id\": 1}', 'Menambahkan Produk AKS-TSP-TKR', NULL, '2026-11-30 01:00:00'),
(133, 1, 'created', 'App\\Models\\ProductUnit', 69, NULL, '{\"id\": 69, \"unit_id\": 1, \"is_active\": true, \"product_id\": 35, \"selling_price\": 18000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #69', NULL, '2026-11-30 01:00:00'),
(134, 1, 'created', 'App\\Models\\ProductUnit', 70, NULL, '{\"id\": 70, \"unit_id\": 7, \"is_active\": true, \"product_id\": 35, \"selling_price\": 198000, \"conversion_factor\": 12, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #70', NULL, '2026-11-30 01:00:00'),
(135, 1, 'created', 'App\\Models\\Product', 36, NULL, '{\"id\": 36, \"sku\": \"PRL-EXH-10\", \"name\": \"Exhaust Fan Dinding 10\\\" Maspion\", \"is_active\": true, \"min_stock\": 8, \"base_unit_id\": 8}', 'Menambahkan Produk PRL-EXH-10', NULL, '2026-11-30 01:00:00'),
(136, 1, 'created', 'App\\Models\\ProductUnit', 71, NULL, '{\"id\": 71, \"unit_id\": 8, \"is_active\": true, \"product_id\": 36, \"selling_price\": 245000, \"conversion_factor\": 1, \"is_default_purchase\": false}', 'Menambahkan Satuan Produk #71', NULL, '2026-11-30 01:00:00'),
(137, 1, 'created', 'App\\Models\\ProductUnit', 72, NULL, '{\"id\": 72, \"unit_id\": 5, \"is_active\": true, \"product_id\": 36, \"selling_price\": 940000, \"conversion_factor\": 4, \"is_default_purchase\": true}', 'Menambahkan Satuan Produk #72', NULL, '2026-11-30 01:00:00'),
(138, 1, 'created', 'App\\Models\\OpeningBalanceItem', 1, NULL, '{\"id\": 1, \"notes\": \"Saldo kas fisik toko per 30 Nov 2026\", \"amount\": 45000000, \"status\": \"draft\", \"item_type\": \"cash_bank\", \"account_id\": 4, \"created_by\": 1, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #1', NULL, '2026-11-30 10:00:00'),
(139, 1, 'created', 'App\\Models\\OpeningBalanceItem', 2, NULL, '{\"id\": 2, \"notes\": \"Saldo rekening BCA operasional per 30 Nov 2026\", \"amount\": 185000000, \"status\": \"draft\", \"item_type\": \"cash_bank\", \"account_id\": 5, \"created_by\": 1, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #2', NULL, '2026-11-30 10:00:00'),
(140, 1, 'created', 'App\\Models\\OpeningBalanceItem', 3, NULL, '{\"id\": 3, \"qty\": 200, \"notes\": \"4 rol awal @ 50m\", \"amount\": 1040000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 5200, \"account_id\": 6, \"created_by\": 1, \"product_id\": 1, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #3', NULL, '2026-11-30 10:00:00'),
(141, 1, 'created', 'App\\Models\\OpeningBalanceItem', 4, NULL, '{\"id\": 4, \"qty\": 150, \"notes\": \"3 rol awal @ 50m\", \"amount\": 1110000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 7400, \"account_id\": 6, \"created_by\": 1, \"product_id\": 2, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #4', NULL, '2026-11-30 10:00:00'),
(142, 1, 'created', 'App\\Models\\OpeningBalanceItem', 5, NULL, '{\"id\": 5, \"qty\": 150, \"notes\": \"3 rol awal @ 50m\", \"amount\": 1035000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 6900, \"account_id\": 6, \"created_by\": 1, \"product_id\": 3, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #5', NULL, '2026-11-30 10:00:00'),
(143, 1, 'created', 'App\\Models\\OpeningBalanceItem', 6, NULL, '{\"id\": 6, \"qty\": 200, \"notes\": \"4 rol awal @ 50m\", \"amount\": 1720000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 8600, \"account_id\": 6, \"created_by\": 1, \"product_id\": 4, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #6', NULL, '2026-11-30 10:00:00'),
(144, 1, 'created', 'App\\Models\\OpeningBalanceItem', 7, NULL, '{\"id\": 7, \"qty\": 300, \"notes\": \"3 rol awal @ 100m\", \"amount\": 750000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 2500, \"account_id\": 6, \"created_by\": 1, \"product_id\": 5, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #7', NULL, '2026-11-30 10:00:00'),
(145, 1, 'created', 'App\\Models\\OpeningBalanceItem', 8, NULL, '{\"id\": 8, \"qty\": 150, \"notes\": \"3 rol awal @ 50m\", \"amount\": 660000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 4400, \"account_id\": 6, \"created_by\": 1, \"product_id\": 6, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #8', NULL, '2026-11-30 10:00:00'),
(146, 1, 'created', 'App\\Models\\OpeningBalanceItem', 9, NULL, '{\"id\": 9, \"qty\": 72, \"notes\": \"Stok awal 6 box (72 pcs)\", \"amount\": 1440000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 20000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 7, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #9', NULL, '2026-11-30 10:00:00'),
(147, 1, 'created', 'App\\Models\\OpeningBalanceItem', 10, NULL, '{\"id\": 10, \"qty\": 60, \"notes\": \"Stok awal 5 box (60 pcs)\", \"amount\": 1500000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 25000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 8, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #10', NULL, '2026-11-30 10:00:00'),
(148, 1, 'created', 'App\\Models\\OpeningBalanceItem', 11, NULL, '{\"id\": 11, \"qty\": 72, \"notes\": \"Stok awal 6 box (72 pcs)\", \"amount\": 2052000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 28500, \"account_id\": 6, \"created_by\": 1, \"product_id\": 9, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #11', NULL, '2026-11-30 10:00:00'),
(149, 1, 'created', 'App\\Models\\OpeningBalanceItem', 12, NULL, '{\"id\": 12, \"qty\": 36, \"notes\": \"Stok awal 3 dus (36 pcs)\", \"amount\": 1800000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 50000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 10, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #12', NULL, '2026-11-30 10:00:00'),
(150, 1, 'created', 'App\\Models\\OpeningBalanceItem', 13, NULL, '{\"id\": 13, \"qty\": 60, \"notes\": \"Stok awal 5 box (60 pcs)\", \"amount\": 1560000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 26000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 11, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #13', NULL, '2026-11-30 10:00:00'),
(151, 1, 'created', 'App\\Models\\OpeningBalanceItem', 14, NULL, '{\"id\": 14, \"qty\": 40, \"notes\": \"Stok awal 4 box (40 pcs)\", \"amount\": 1520000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 38000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 12, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #14', NULL, '2026-11-30 10:00:00'),
(152, 1, 'created', 'App\\Models\\OpeningBalanceItem', 15, NULL, '{\"id\": 15, \"qty\": 40, \"notes\": \"Stok awal 2 dus (40 pcs)\", \"amount\": 1320000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 33000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 13, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #15', NULL, '2026-11-30 10:00:00'),
(153, 1, 'created', 'App\\Models\\OpeningBalanceItem', 16, NULL, '{\"id\": 16, \"qty\": 20, \"notes\": \"Stok awal 2 dus (20 pcs)\", \"amount\": 1840000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 92000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 14, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #16', NULL, '2026-11-30 10:00:00'),
(154, 1, 'created', 'App\\Models\\OpeningBalanceItem', 17, NULL, '{\"id\": 17, \"qty\": 84, \"notes\": \"Stok awal 7 box (84 pcs)\", \"amount\": 798000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 9500, \"account_id\": 6, \"created_by\": 1, \"product_id\": 15, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #17', NULL, '2026-11-30 10:00:00'),
(155, 1, 'created', 'App\\Models\\OpeningBalanceItem', 18, NULL, '{\"id\": 18, \"qty\": 36, \"notes\": \"Stok awal 3 box (36 pcs)\", \"amount\": 1584000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 44000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 16, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #18', NULL, '2026-11-30 10:00:00'),
(156, 1, 'created', 'App\\Models\\OpeningBalanceItem', 19, NULL, '{\"id\": 19, \"qty\": 48, \"notes\": \"Stok awal 4 box (48 pcs)\", \"amount\": 2160000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 45000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 17, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #19', NULL, '2026-11-30 10:00:00'),
(157, 1, 'created', 'App\\Models\\OpeningBalanceItem', 20, NULL, '{\"id\": 20, \"qty\": 48, \"notes\": \"Stok awal 4 box (48 pcs)\", \"amount\": 2232000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 46500, \"account_id\": 6, \"created_by\": 1, \"product_id\": 18, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #20', NULL, '2026-11-30 10:00:00'),
(158, 1, 'created', 'App\\Models\\OpeningBalanceItem', 21, NULL, '{\"id\": 21, \"qty\": 36, \"notes\": \"Stok awal 3 box (36 pcs)\", \"amount\": 1710000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 47500, \"account_id\": 6, \"created_by\": 1, \"product_id\": 19, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #21', NULL, '2026-11-30 10:00:00'),
(159, 1, 'created', 'App\\Models\\OpeningBalanceItem', 22, NULL, '{\"id\": 22, \"qty\": 36, \"notes\": \"Stok awal 3 box (36 pcs)\", \"amount\": 1782000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 49500, \"account_id\": 6, \"created_by\": 1, \"product_id\": 20, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #22', NULL, '2026-11-30 10:00:00'),
(160, 1, 'created', 'App\\Models\\OpeningBalanceItem', 23, NULL, '{\"id\": 23, \"qty\": 20, \"notes\": \"Stok awal 20 pcs\", \"amount\": 5500000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 275000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 21, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #23', NULL, '2026-11-30 10:00:00'),
(161, 1, 'created', 'App\\Models\\OpeningBalanceItem', 24, NULL, '{\"id\": 24, \"qty\": 30, \"notes\": \"Stok awal 3 dus (30 pcs)\", \"amount\": 690000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 23000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 22, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #24', NULL, '2026-11-30 10:00:00'),
(162, 1, 'created', 'App\\Models\\OpeningBalanceItem', 25, NULL, '{\"id\": 25, \"qty\": 70, \"notes\": \"Stok awal 7 box (70 pcs)\", \"amount\": 875000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 12500, \"account_id\": 6, \"created_by\": 1, \"product_id\": 23, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #25', NULL, '2026-11-30 10:00:00'),
(163, 1, 'created', 'App\\Models\\OpeningBalanceItem', 26, NULL, '{\"id\": 26, \"qty\": 60, \"notes\": \"Stok awal 6 box (60 pcs)\", \"amount\": 960000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 16000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 24, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #26', NULL, '2026-11-30 10:00:00'),
(164, 1, 'created', 'App\\Models\\OpeningBalanceItem', 27, NULL, '{\"id\": 27, \"qty\": 70, \"notes\": \"Stok awal 7 box (70 pcs)\", \"amount\": 1050000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 15000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 25, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #27', NULL, '2026-11-30 10:00:00'),
(165, 1, 'created', 'App\\Models\\OpeningBalanceItem', 28, NULL, '{\"id\": 28, \"qty\": 36, \"notes\": \"Stok awal 3 dus (36 pcs)\", \"amount\": 1548000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 43000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 26, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #28', NULL, '2026-11-30 10:00:00'),
(166, 1, 'created', 'App\\Models\\OpeningBalanceItem', 29, NULL, '{\"id\": 29, \"qty\": 20, \"notes\": \"Stok awal 2 dus (20 pcs)\", \"amount\": 1320000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 66000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 27, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #29', NULL, '2026-11-30 10:00:00'),
(167, 1, 'created', 'App\\Models\\OpeningBalanceItem', 30, NULL, '{\"id\": 30, \"qty\": 80, \"notes\": \"Stok awal 4 box (80 pcs)\", \"amount\": 680000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 8500, \"account_id\": 6, \"created_by\": 1, \"product_id\": 28, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #30', NULL, '2026-11-30 10:00:00'),
(168, 1, 'created', 'App\\Models\\OpeningBalanceItem', 31, NULL, '{\"id\": 31, \"qty\": 48, \"notes\": \"Stok awal 4 box (48 pcs)\", \"amount\": 816000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 17000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 29, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #31', NULL, '2026-11-30 10:00:00'),
(169, 1, 'created', 'App\\Models\\OpeningBalanceItem', 32, NULL, '{\"id\": 32, \"qty\": 100, \"notes\": \"Stok awal 4 pak (100 pcs)\", \"amount\": 1100000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 11000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 30, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #32', NULL, '2026-11-30 10:00:00');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `description`, `ip_address`, `created_at`) VALUES
(170, 1, 'created', 'App\\Models\\OpeningBalanceItem', 33, NULL, '{\"id\": 33, \"qty\": 120, \"notes\": \"Stok awal 120 pcs\", \"amount\": 108000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 900, \"account_id\": 6, \"created_by\": 1, \"product_id\": 31, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #33', NULL, '2026-11-30 10:00:00'),
(171, 1, 'created', 'App\\Models\\OpeningBalanceItem', 34, NULL, '{\"id\": 34, \"qty\": 120, \"notes\": \"Stok awal 6 pak (120 pcs)\", \"amount\": 252000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 2100, \"account_id\": 6, \"created_by\": 1, \"product_id\": 32, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #34', NULL, '2026-11-30 10:00:00'),
(172, 1, 'created', 'App\\Models\\OpeningBalanceItem', 35, NULL, '{\"id\": 35, \"qty\": 96, \"notes\": \"Stok awal 8 lusin (96 pcs)\", \"amount\": 691200, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 7200, \"account_id\": 6, \"created_by\": 1, \"product_id\": 33, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #35', NULL, '2026-11-30 10:00:00'),
(173, 1, 'created', 'App\\Models\\OpeningBalanceItem', 36, NULL, '{\"id\": 36, \"qty\": 60, \"notes\": \"Stok awal 6 pak (60 pcs)\", \"amount\": 540000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 9000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 34, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #36', NULL, '2026-11-30 10:00:00'),
(174, 1, 'created', 'App\\Models\\OpeningBalanceItem', 37, NULL, '{\"id\": 37, \"qty\": 48, \"notes\": \"Stok awal 4 lusin (48 pcs)\", \"amount\": 576000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 12000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 35, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #37', NULL, '2026-11-30 10:00:00'),
(175, 1, 'created', 'App\\Models\\OpeningBalanceItem', 38, NULL, '{\"id\": 38, \"qty\": 20, \"notes\": \"Stok awal 5 dus (20 unit)\", \"amount\": 3440000, \"status\": \"draft\", \"item_type\": \"inventory\", \"unit_cost\": 172000, \"account_id\": 6, \"created_by\": 1, \"product_id\": 36, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0}', 'Menambahkan Saldo Awal #38', NULL, '2026-11-30 10:00:00'),
(176, 1, 'created', 'App\\Models\\OpeningBalanceItem', 39, NULL, '{\"id\": 39, \"notes\": \"Sisa tagihan kabel rol nota lama November 2026\", \"amount\": 9500000, \"status\": \"draft\", \"due_date\": \"2026-12-22\", \"item_type\": \"payable\", \"account_id\": 7, \"created_by\": 1, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0, \"supplier_id\": 1, \"reference_number\": \"INV-OLD-2026-101\"}', 'Menambahkan Saldo Awal #39', NULL, '2026-11-30 10:00:00'),
(177, 1, 'created', 'App\\Models\\OpeningBalanceItem', 40, NULL, '{\"id\": 40, \"notes\": \"Sisa tagihan MCB & panel Schneider nota lama\", \"amount\": 7800000, \"status\": \"draft\", \"due_date\": \"2026-12-26\", \"item_type\": \"payable\", \"account_id\": 7, \"created_by\": 1, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0, \"supplier_id\": 2, \"reference_number\": \"INV-OLD-2026-108\"}', 'Menambahkan Saldo Awal #40', NULL, '2026-11-30 10:00:00'),
(178, 1, 'created', 'App\\Models\\OpeningBalanceItem', 41, NULL, '{\"id\": 41, \"notes\": \"Sisa tagihan lampu LED nota lama November 2026\", \"amount\": 6200000, \"status\": \"draft\", \"due_date\": \"2026-12-05\", \"item_type\": \"payable\", \"account_id\": 7, \"created_by\": 1, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0, \"supplier_id\": 3, \"reference_number\": \"INV-OLD-2026-112\"}', 'Menambahkan Saldo Awal #41', NULL, '2026-11-30 10:00:00'),
(179, 1, 'created', 'App\\Models\\OpeningBalanceItem', 42, NULL, '{\"id\": 42, \"notes\": \"Sisa tagihan saklar & stop kontak Broco/Uticon\", \"amount\": 5000000, \"status\": \"draft\", \"due_date\": \"2026-12-10\", \"item_type\": \"payable\", \"account_id\": 7, \"created_by\": 1, \"cutoff_date\": \"2026-11-30\", \"paid_amount\": 0, \"supplier_id\": 4, \"reference_number\": \"INV-OLD-2026-115\"}', 'Menambahkan Saldo Awal #42', NULL, '2026-11-30 10:00:00'),
(180, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 3, '{\"product_batch_id\": null}', '{\"product_batch_id\": 1}', 'Mengubah Saldo Awal #3', NULL, '2026-11-30 10:00:00'),
(181, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 4, '{\"product_batch_id\": null}', '{\"product_batch_id\": 5}', 'Mengubah Saldo Awal #4', NULL, '2026-11-30 10:00:00'),
(182, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 5, '{\"product_batch_id\": null}', '{\"product_batch_id\": 8}', 'Mengubah Saldo Awal #5', NULL, '2026-11-30 10:00:00'),
(183, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 6, '{\"product_batch_id\": null}', '{\"product_batch_id\": 11}', 'Mengubah Saldo Awal #6', NULL, '2026-11-30 10:00:00'),
(184, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 7, '{\"product_batch_id\": null}', '{\"product_batch_id\": 15}', 'Mengubah Saldo Awal #7', NULL, '2026-11-30 10:00:00'),
(185, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 8, '{\"product_batch_id\": null}', '{\"product_batch_id\": 18}', 'Mengubah Saldo Awal #8', NULL, '2026-11-30 10:00:00'),
(186, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 9, '{\"product_batch_id\": null}', '{\"product_batch_id\": 21}', 'Mengubah Saldo Awal #9', NULL, '2026-11-30 10:00:00'),
(187, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 10, '{\"product_batch_id\": null}', '{\"product_batch_id\": 22}', 'Mengubah Saldo Awal #10', NULL, '2026-11-30 10:00:00'),
(188, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 11, '{\"product_batch_id\": null}', '{\"product_batch_id\": 23}', 'Mengubah Saldo Awal #11', NULL, '2026-11-30 10:00:00'),
(189, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 12, '{\"product_batch_id\": null}', '{\"product_batch_id\": 24}', 'Mengubah Saldo Awal #12', NULL, '2026-11-30 10:00:00'),
(190, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 13, '{\"product_batch_id\": null}', '{\"product_batch_id\": 25}', 'Mengubah Saldo Awal #13', NULL, '2026-11-30 10:00:00'),
(191, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 14, '{\"product_batch_id\": null}', '{\"product_batch_id\": 26}', 'Mengubah Saldo Awal #14', NULL, '2026-11-30 10:00:00'),
(192, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 15, '{\"product_batch_id\": null}', '{\"product_batch_id\": 27}', 'Mengubah Saldo Awal #15', NULL, '2026-11-30 10:00:00'),
(193, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 16, '{\"product_batch_id\": null}', '{\"product_batch_id\": 28}', 'Mengubah Saldo Awal #16', NULL, '2026-11-30 10:00:00'),
(194, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 17, '{\"product_batch_id\": null}', '{\"product_batch_id\": 29}', 'Mengubah Saldo Awal #17', NULL, '2026-11-30 10:00:00'),
(195, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 18, '{\"product_batch_id\": null}', '{\"product_batch_id\": 30}', 'Mengubah Saldo Awal #18', NULL, '2026-11-30 10:00:00'),
(196, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 19, '{\"product_batch_id\": null}', '{\"product_batch_id\": 31}', 'Mengubah Saldo Awal #19', NULL, '2026-11-30 10:00:00'),
(197, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 20, '{\"product_batch_id\": null}', '{\"product_batch_id\": 32}', 'Mengubah Saldo Awal #20', NULL, '2026-11-30 10:00:00'),
(198, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 21, '{\"product_batch_id\": null}', '{\"product_batch_id\": 33}', 'Mengubah Saldo Awal #21', NULL, '2026-11-30 10:00:00'),
(199, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 22, '{\"product_batch_id\": null}', '{\"product_batch_id\": 34}', 'Mengubah Saldo Awal #22', NULL, '2026-11-30 10:00:00'),
(200, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 23, '{\"product_batch_id\": null}', '{\"product_batch_id\": 35}', 'Mengubah Saldo Awal #23', NULL, '2026-11-30 10:00:00'),
(201, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 24, '{\"product_batch_id\": null}', '{\"product_batch_id\": 36}', 'Mengubah Saldo Awal #24', NULL, '2026-11-30 10:00:00'),
(202, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 25, '{\"product_batch_id\": null}', '{\"product_batch_id\": 37}', 'Mengubah Saldo Awal #25', NULL, '2026-11-30 10:00:00'),
(203, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 26, '{\"product_batch_id\": null}', '{\"product_batch_id\": 38}', 'Mengubah Saldo Awal #26', NULL, '2026-11-30 10:00:00'),
(204, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 27, '{\"product_batch_id\": null}', '{\"product_batch_id\": 39}', 'Mengubah Saldo Awal #27', NULL, '2026-11-30 10:00:00'),
(205, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 28, '{\"product_batch_id\": null}', '{\"product_batch_id\": 40}', 'Mengubah Saldo Awal #28', NULL, '2026-11-30 10:00:00'),
(206, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 29, '{\"product_batch_id\": null}', '{\"product_batch_id\": 41}', 'Mengubah Saldo Awal #29', NULL, '2026-11-30 10:00:00'),
(207, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 30, '{\"product_batch_id\": null}', '{\"product_batch_id\": 42}', 'Mengubah Saldo Awal #30', NULL, '2026-11-30 10:00:00'),
(208, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 31, '{\"product_batch_id\": null}', '{\"product_batch_id\": 43}', 'Mengubah Saldo Awal #31', NULL, '2026-11-30 10:00:00'),
(209, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 32, '{\"product_batch_id\": null}', '{\"product_batch_id\": 44}', 'Mengubah Saldo Awal #32', NULL, '2026-11-30 10:00:00'),
(210, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 33, '{\"product_batch_id\": null}', '{\"product_batch_id\": 45}', 'Mengubah Saldo Awal #33', NULL, '2026-11-30 10:00:00'),
(211, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 34, '{\"product_batch_id\": null}', '{\"product_batch_id\": 46}', 'Mengubah Saldo Awal #34', NULL, '2026-11-30 10:00:00'),
(212, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 35, '{\"product_batch_id\": null}', '{\"product_batch_id\": 47}', 'Mengubah Saldo Awal #35', NULL, '2026-11-30 10:00:00'),
(213, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 36, '{\"product_batch_id\": null}', '{\"product_batch_id\": 48}', 'Mengubah Saldo Awal #36', NULL, '2026-11-30 10:00:00'),
(214, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 37, '{\"product_batch_id\": null}', '{\"product_batch_id\": 49}', 'Mengubah Saldo Awal #37', NULL, '2026-11-30 10:00:00'),
(215, 1, 'updated', 'App\\Models\\OpeningBalanceItem', 38, '{\"product_batch_id\": null}', '{\"product_batch_id\": 50}', 'Mengubah Saldo Awal #38', NULL, '2026-11-30 10:00:00'),
(216, 1, 'created', 'App\\Models\\Journal', 1, NULL, '{\"id\": 1, \"source_id\": null, \"created_by\": 1, \"description\": \"Saldo Awal Sistem per 2026-11-30\", \"source_type\": \"opening_balance\", \"journal_date\": \"2026-11-30\", \"template_type\": null, \"journal_number\": \"OB-202611-0001\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum OB-202611-0001', NULL, '2026-11-30 10:00:00'),
(217, 1, 'locked', 'App\\Models\\Journal', 1, '{\"status\": \"draft\"}', '{\"status\": \"locked\", \"cutoff_date\": \"2026-11-30\", \"items_count\": 42, \"journal_number\": \"OB-202611-0001\"}', 'Kunci Saldo Awal (OB-202611-0001) cut-off 2026-11-30', NULL, '2026-11-30 10:00:00'),
(218, 1, 'created', 'App\\Models\\PurchaseOrder', 1, NULL, '{\"id\": 1, \"notes\": \"Restok Lampu LED Philips & Hannochs awal Desember (harga beli naik)\", \"status\": \"open\", \"po_number\": \"PO-202612-0001\", \"created_by\": 1, \"order_date\": \"2026-12-01\", \"supplier_id\": 3}', 'Menambahkan Purchase Order PO-202612-0001', NULL, '2026-12-01 01:20:00'),
(219, 2, 'created', 'App\\Models\\GoodsReceipt', 1, NULL, '{\"id\": 1, \"notes\": \"Penerimaan penuh PO #1 CV Cahaya Lampu Makmur\", \"gr_number\": \"GR-202612-0001\", \"received_by\": 2, \"receipt_date\": \"2026-12-01\", \"purchase_order_id\": 1}', 'Menambahkan Penerimaan Barang (GR) GR-202612-0001', NULL, '2026-12-01 03:00:00'),
(220, 2, 'created', 'App\\Models\\Journal', 2, NULL, '{\"id\": 2, \"source_id\": 1, \"created_by\": 2, \"description\": \"Penerimaan barang GR-202612-0001 atas PO-202612-0001\", \"source_type\": \"App\\\\Models\\\\GoodsReceipt\", \"journal_date\": \"2026-12-01\", \"template_type\": null, \"journal_number\": \"JU-202612-0001\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0001', NULL, '2026-12-01 03:00:00'),
(221, 2, 'updated', 'App\\Models\\PurchaseOrder', 1, '{\"status\": \"open\"}', '{\"status\": \"completed\"}', 'Mengubah Purchase Order PO-202612-0001', NULL, '2026-12-01 03:00:00'),
(222, 3, 'created', 'App\\Models\\Sale', 1, NULL, '{\"id\": 1, \"status\": \"completed\", \"sale_date\": \"2026-12-01 09:30:00\", \"cashier_id\": 3, \"amount_paid\": 350000, \"invoice_number\": \"INV-202612-0001\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0001', NULL, '2026-12-01 02:30:00'),
(223, 3, 'created', 'App\\Models\\Journal', 3, NULL, '{\"id\": 3, \"source_id\": 1, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0001 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-01\", \"template_type\": null, \"journal_number\": \"JU-202612-0002\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0002', NULL, '2026-12-01 02:30:00'),
(224, 3, 'created', 'App\\Models\\Sale', 2, NULL, '{\"id\": 2, \"status\": \"completed\", \"sale_date\": \"2026-12-01 11:20:00\", \"cashier_id\": 3, \"amount_paid\": 1052500, \"invoice_number\": \"INV-202612-0002\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261201-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0002', NULL, '2026-12-01 04:20:00'),
(225, 3, 'created', 'App\\Models\\Journal', 4, NULL, '{\"id\": 4, \"source_id\": 2, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0002 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-01\", \"template_type\": null, \"journal_number\": \"JU-202612-0003\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0003', NULL, '2026-12-01 04:20:00'),
(226, 2, 'upload_proof', 'App\\Models\\Sale', 2, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0002.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0002', NULL, '2026-12-01 10:15:00'),
(227, 4, 'created', 'App\\Models\\Sale', 3, NULL, '{\"id\": 3, \"status\": \"completed\", \"sale_date\": \"2026-12-01 14:10:00\", \"cashier_id\": 4, \"amount_paid\": 350000, \"invoice_number\": \"INV-202612-0003\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0003', NULL, '2026-12-01 07:10:00'),
(228, 4, 'created', 'App\\Models\\Journal', 5, NULL, '{\"id\": 5, \"source_id\": 3, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0003 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-01\", \"template_type\": null, \"journal_number\": \"JU-202612-0004\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0004', NULL, '2026-12-01 07:10:00'),
(229, 4, 'created', 'App\\Models\\Sale', 4, NULL, '{\"id\": 4, \"status\": \"completed\", \"sale_date\": \"2026-12-01 16:05:00\", \"cashier_id\": 4, \"amount_paid\": 653000, \"invoice_number\": \"INV-202612-0004\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261201-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0004', NULL, '2026-12-01 09:05:00'),
(230, 4, 'created', 'App\\Models\\Journal', 6, NULL, '{\"id\": 6, \"source_id\": 4, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0004 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-01\", \"template_type\": null, \"journal_number\": \"JU-202612-0005\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0005', NULL, '2026-12-01 09:05:00'),
(231, 1, 'upload_proof', 'App\\Models\\Sale', 4, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0004.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0004', NULL, '2026-12-01 10:15:00'),
(232, 1, 'created', 'App\\Models\\Journal', 7, NULL, '{\"id\": 7, \"source_id\": 41, \"created_by\": 1, \"description\": \"Pelunasan utang awal CV Cahaya Lampu Makmur (INV-OLD-2026-112): Pelunasan penuh utang nota lama CV Cahaya Lampu\", \"source_type\": \"App\\\\Models\\\\OpeningBalanceItem\", \"journal_date\": \"2026-12-02\", \"template_type\": null, \"journal_number\": \"JU-202612-0006\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0006', NULL, '2026-12-02 01:40:00'),
(233, 1, 'settled', 'App\\Models\\OpeningBalanceItem', 41, '{\"paid_amount\": 0}', '{\"paid_amount\": 6200000, \"journal_number\": \"JU-202612-0006\"}', 'Pelunasan utang awal CV Cahaya Lampu Makmur (INV-OLD-2026-112) sebesar Rp 6.200.000', NULL, '2026-12-02 01:40:00'),
(234, 2, 'created', 'App\\Models\\PurchaseReturn', 1, NULL, '{\"id\": 1, \"reason\": \"4 pcs bohlam Philips 12W redup saat tes QC, potong utang PO\", \"status\": \"completed\", \"created_by\": 2, \"return_date\": \"2026-12-02\", \"return_number\": \"RB-202612-0001\", \"settlement_type\": \"debt_cut\", \"goods_receipt_id\": 1, \"purchase_order_id\": 1, \"refund_account_id\": null}', 'Menambahkan Retur Pembelian RB-202612-0001', NULL, '2026-12-02 02:45:00'),
(235, 2, 'created', 'App\\Models\\Journal', 8, NULL, '{\"id\": 8, \"source_id\": 1, \"created_by\": 2, \"description\": \"Retur pembelian (potong utang) RB-202612-0001 atas PO-202612-0001\", \"source_type\": \"App\\\\Models\\\\PurchaseReturn\", \"journal_date\": \"2026-12-02\", \"template_type\": null, \"journal_number\": \"JU-202612-0007\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0007', NULL, '2026-12-02 02:45:00'),
(236, 3, 'created', 'App\\Models\\Sale', 5, NULL, '{\"id\": 5, \"status\": \"completed\", \"sale_date\": \"2026-12-02 09:50:00\", \"cashier_id\": 3, \"amount_paid\": 350000, \"invoice_number\": \"INV-202612-0005\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0005', NULL, '2026-12-02 02:50:00'),
(237, 3, 'created', 'App\\Models\\Journal', 9, NULL, '{\"id\": 9, \"source_id\": 5, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0005 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-02\", \"template_type\": null, \"journal_number\": \"JU-202612-0008\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0008', NULL, '2026-12-02 02:50:00'),
(238, 3, 'created', 'App\\Models\\Sale', 6, NULL, '{\"id\": 6, \"status\": \"completed\", \"sale_date\": \"2026-12-02 11:45:00\", \"cashier_id\": 3, \"amount_paid\": 1668000, \"invoice_number\": \"INV-202612-0006\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-MDR-20261202-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0006', NULL, '2026-12-02 04:45:00'),
(239, 3, 'created', 'App\\Models\\Journal', 10, NULL, '{\"id\": 10, \"source_id\": 6, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0006 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-02\", \"template_type\": null, \"journal_number\": \"JU-202612-0009\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0009', NULL, '2026-12-02 04:45:00'),
(240, 2, 'upload_proof', 'App\\Models\\Sale', 6, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0006.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0006', NULL, '2026-12-02 10:15:00'),
(241, 4, 'created', 'App\\Models\\Sale', 7, NULL, '{\"id\": 7, \"status\": \"completed\", \"sale_date\": \"2026-12-02 14:20:00\", \"cashier_id\": 4, \"amount_paid\": 350000, \"invoice_number\": \"INV-202612-0007\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0007', NULL, '2026-12-02 07:20:00'),
(242, 4, 'created', 'App\\Models\\Journal', 11, NULL, '{\"id\": 11, \"source_id\": 7, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0007 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-02\", \"template_type\": null, \"journal_number\": \"JU-202612-0010\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0010', NULL, '2026-12-02 07:20:00'),
(243, 4, 'created', 'App\\Models\\Sale', 8, NULL, '{\"id\": 8, \"status\": \"completed\", \"sale_date\": \"2026-12-02 16:00:00\", \"cashier_id\": 4, \"amount_paid\": 296000, \"invoice_number\": \"INV-202612-0008\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261202-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0008', NULL, '2026-12-02 09:00:00'),
(244, 4, 'created', 'App\\Models\\Journal', 12, NULL, '{\"id\": 12, \"source_id\": 8, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0008 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-02\", \"template_type\": null, \"journal_number\": \"JU-202612-0011\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0011', NULL, '2026-12-02 09:00:00'),
(245, 1, 'upload_proof', 'App\\Models\\Sale', 8, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0008.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0008', NULL, '2026-12-02 10:15:00'),
(246, 1, 'created', 'App\\Models\\Journal', 13, NULL, '{\"id\": 13, \"source_id\": null, \"created_by\": 1, \"description\": \"Tagihan listrik, air & internet ruko Desember 2026\", \"source_type\": \"manual\", \"journal_date\": \"2026-12-02\", \"template_type\": \"expense\", \"journal_number\": \"JU-202612-0012\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0012', NULL, '2026-12-02 09:45:00'),
(247, 1, 'created', 'App\\Models\\PurchaseOrder', 2, NULL, '{\"id\": 2, \"notes\": \"Restok kabel NYM Eterna/Supreme & pipa conduit Clipsal\", \"status\": \"open\", \"po_number\": \"PO-202612-0002\", \"created_by\": 1, \"order_date\": \"2026-12-03\", \"supplier_id\": 1}', 'Menambahkan Purchase Order PO-202612-0002', NULL, '2026-12-03 01:25:00'),
(248, 2, 'created', 'App\\Models\\GoodsReceipt', 2, NULL, '{\"id\": 2, \"notes\": \"Penerimaan penuh PO #2 PT Sinar Kabel Nusantara\", \"gr_number\": \"GR-202612-0002\", \"received_by\": 2, \"receipt_date\": \"2026-12-03\", \"purchase_order_id\": 2}', 'Menambahkan Penerimaan Barang (GR) GR-202612-0002', NULL, '2026-12-03 02:50:00'),
(249, 2, 'created', 'App\\Models\\Journal', 14, NULL, '{\"id\": 14, \"source_id\": 2, \"created_by\": 2, \"description\": \"Penerimaan barang GR-202612-0002 atas PO-202612-0002\", \"source_type\": \"App\\\\Models\\\\GoodsReceipt\", \"journal_date\": \"2026-12-03\", \"template_type\": null, \"journal_number\": \"JU-202612-0013\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0013', NULL, '2026-12-03 02:50:00'),
(250, 2, 'updated', 'App\\Models\\PurchaseOrder', 2, '{\"status\": \"open\"}', '{\"status\": \"completed\"}', 'Mengubah Purchase Order PO-202612-0002', NULL, '2026-12-03 02:50:00'),
(251, 1, 'created', 'App\\Models\\SupplierPayment', 1, NULL, '{\"id\": 1, \"notes\": \"Pelunasan PO #1 CV Cahaya Lampu Makmur\", \"amount\": 4782000, \"account_id\": 5, \"created_by\": 1, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0001-20261203.png\", \"payment_date\": \"2026-12-03\", \"payment_number\": \"BYR-202612-0001\", \"purchase_order_id\": 1}', 'Menambahkan Pembayaran Supplier BYR-202612-0001', NULL, '2026-12-03 03:30:00'),
(252, 1, 'created', 'App\\Models\\Journal', 15, NULL, '{\"id\": 15, \"source_id\": 1, \"created_by\": 1, \"description\": \"Pembayaran utang PO-202612-0001 (BYR-202612-0001)\", \"source_type\": \"App\\\\Models\\\\SupplierPayment\", \"journal_date\": \"2026-12-03\", \"template_type\": null, \"journal_number\": \"JU-202612-0014\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0014', NULL, '2026-12-03 03:30:00'),
(253, 1, 'upload_proof', 'App\\Models\\SupplierPayment', 1, '{\"proof_path\": null}', '{\"amount\": 4782000, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0001-20261203.png\"}', 'Upload bukti pembayaran supplier untuk PO-202612-0001', NULL, '2026-12-03 03:30:00'),
(254, 3, 'created', 'App\\Models\\Sale', 9, NULL, '{\"id\": 9, \"status\": \"completed\", \"sale_date\": \"2026-12-03 09:40:00\", \"cashier_id\": 3, \"amount_paid\": 350000, \"invoice_number\": \"INV-202612-0009\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0009', NULL, '2026-12-03 02:40:00'),
(255, 3, 'created', 'App\\Models\\Journal', 16, NULL, '{\"id\": 16, \"source_id\": 9, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0009 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-03\", \"template_type\": null, \"journal_number\": \"JU-202612-0015\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0015', NULL, '2026-12-03 02:40:00'),
(256, 3, 'created', 'App\\Models\\Sale', 10, NULL, '{\"id\": 10, \"status\": \"completed\", \"sale_date\": \"2026-12-03 11:15:00\", \"cashier_id\": 3, \"amount_paid\": 830000, \"invoice_number\": \"INV-202612-0010\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261203-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0010', NULL, '2026-12-03 04:15:00'),
(257, 3, 'created', 'App\\Models\\Journal', 17, NULL, '{\"id\": 17, \"source_id\": 10, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0010 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-03\", \"template_type\": null, \"journal_number\": \"JU-202612-0016\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0016', NULL, '2026-12-03 04:15:00'),
(258, 2, 'upload_proof', 'App\\Models\\Sale', 10, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0010.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0010', NULL, '2026-12-03 10:15:00'),
(259, 4, 'created', 'App\\Models\\Sale', 11, NULL, '{\"id\": 11, \"status\": \"completed\", \"sale_date\": \"2026-12-03 13:10:00\", \"cashier_id\": 4, \"amount_paid\": 400000, \"invoice_number\": \"INV-202612-0011\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0011', NULL, '2026-12-03 06:10:00'),
(260, 4, 'created', 'App\\Models\\Journal', 18, NULL, '{\"id\": 18, \"source_id\": 11, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0011 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-03\", \"template_type\": null, \"journal_number\": \"JU-202612-0017\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0017', NULL, '2026-12-03 06:10:00'),
(261, 1, 'created', 'App\\Models\\Journal', 19, NULL, '{\"id\": 19, \"source_id\": 11, \"created_by\": 1, \"description\": \"Batal penjualan INV-202612-0011: Pelanggan salah spesifikasi ampere MCB, nota dibatalkan\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-03\", \"template_type\": null, \"journal_number\": \"JU-202612-0018\", \"reversal_of_id\": 18}', 'Menambahkan Jurnal Umum JU-202612-0018', NULL, '2026-12-03 06:40:00'),
(262, 1, 'voided', 'App\\Models\\Sale', 11, '{\"status\": \"completed\"}', '{\"status\": \"void\", \"void_reason\": \"Pelanggan salah spesifikasi ampere MCB, nota dibatalkan\"}', 'Void penjualan INV-202612-0011: Pelanggan salah spesifikasi ampere MCB, nota dibatalkan', NULL, '2026-12-03 06:40:00'),
(263, 4, 'created', 'App\\Models\\Sale', 12, NULL, '{\"id\": 12, \"status\": \"completed\", \"sale_date\": \"2026-12-03 14:40:00\", \"cashier_id\": 4, \"amount_paid\": 1020000, \"invoice_number\": \"INV-202612-0012\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261203-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0012', NULL, '2026-12-03 07:40:00'),
(264, 4, 'created', 'App\\Models\\Journal', 20, NULL, '{\"id\": 20, \"source_id\": 12, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0012 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-03\", \"template_type\": null, \"journal_number\": \"JU-202612-0019\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0019', NULL, '2026-12-03 07:40:00'),
(265, 1, 'upload_proof', 'App\\Models\\Sale', 12, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0012.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0012', NULL, '2026-12-03 10:15:00'),
(266, 4, 'created', 'App\\Models\\Sale', 13, NULL, '{\"id\": 13, \"status\": \"completed\", \"sale_date\": \"2026-12-03 16:15:00\", \"cashier_id\": 4, \"amount_paid\": 200000, \"invoice_number\": \"INV-202612-0013\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0013', NULL, '2026-12-03 09:15:00'),
(267, 4, 'created', 'App\\Models\\Journal', 21, NULL, '{\"id\": 21, \"source_id\": 13, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0013 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-03\", \"template_type\": null, \"journal_number\": \"JU-202612-0020\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0020', NULL, '2026-12-03 09:15:00'),
(268, 1, 'created', 'App\\Models\\Journal', 22, NULL, '{\"id\": 22, \"source_id\": null, \"created_by\": 1, \"description\": \"Setoran tambahan modal kerja akhir tahun dari pemilik toko\", \"source_type\": \"manual\", \"journal_date\": \"2026-12-04\", \"template_type\": \"capital\", \"journal_number\": \"JU-202612-0021\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0021', NULL, '2026-12-04 01:45:00'),
(269, 3, 'created', 'App\\Models\\Sale', 14, NULL, '{\"id\": 14, \"status\": \"completed\", \"sale_date\": \"2026-12-04 09:30:00\", \"cashier_id\": 3, \"amount_paid\": 450000, \"invoice_number\": \"INV-202612-0014\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0014', NULL, '2026-12-04 02:30:00'),
(270, 3, 'created', 'App\\Models\\Journal', 23, NULL, '{\"id\": 23, \"source_id\": 14, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0014 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-04\", \"template_type\": null, \"journal_number\": \"JU-202612-0022\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0022', NULL, '2026-12-04 02:30:00'),
(271, 3, 'created', 'App\\Models\\Sale', 15, NULL, '{\"id\": 15, \"status\": \"completed\", \"sale_date\": \"2026-12-04 11:30:00\", \"cashier_id\": 3, \"amount_paid\": 1004000, \"invoice_number\": \"INV-202612-0015\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BNI-20261204-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0015', NULL, '2026-12-04 04:30:00'),
(272, 3, 'created', 'App\\Models\\Journal', 24, NULL, '{\"id\": 24, \"source_id\": 15, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0015 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-04\", \"template_type\": null, \"journal_number\": \"JU-202612-0023\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0023', NULL, '2026-12-04 04:30:00'),
(273, 2, 'upload_proof', 'App\\Models\\Sale', 15, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0015.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0015', NULL, '2026-12-04 10:15:00'),
(274, 4, 'created', 'App\\Models\\Sale', 16, NULL, '{\"id\": 16, \"status\": \"completed\", \"sale_date\": \"2026-12-04 14:15:00\", \"cashier_id\": 4, \"amount_paid\": 550000, \"invoice_number\": \"INV-202612-0016\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0016', NULL, '2026-12-04 07:15:00'),
(275, 4, 'created', 'App\\Models\\Journal', 25, NULL, '{\"id\": 25, \"source_id\": 16, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0016 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-04\", \"template_type\": null, \"journal_number\": \"JU-202612-0024\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0024', NULL, '2026-12-04 07:15:00'),
(276, 4, 'created', 'App\\Models\\Sale', 17, NULL, '{\"id\": 17, \"status\": \"completed\", \"sale_date\": \"2026-12-04 16:00:00\", \"cashier_id\": 4, \"amount_paid\": 544000, \"invoice_number\": \"INV-202612-0017\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261204-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0017', NULL, '2026-12-04 09:00:00'),
(277, 4, 'created', 'App\\Models\\Journal', 26, NULL, '{\"id\": 26, \"source_id\": 17, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0017 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-04\", \"template_type\": null, \"journal_number\": \"JU-202612-0025\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0025', NULL, '2026-12-04 09:00:00'),
(278, 1, 'upload_proof', 'App\\Models\\Sale', 17, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0017.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0017', NULL, '2026-12-04 10:15:00'),
(279, 1, 'created', 'App\\Models\\PurchaseOrder', 3, NULL, '{\"id\": 3, \"notes\": \"Restok MCB Schneider Domae 6A, 10A, 16A (tarif distributor baru)\", \"status\": \"open\", \"po_number\": \"PO-202612-0003\", \"created_by\": 1, \"order_date\": \"2026-12-05\", \"supplier_id\": 2}', 'Menambahkan Purchase Order PO-202612-0003', NULL, '2026-12-05 01:30:00'),
(280, 2, 'created', 'App\\Models\\GoodsReceipt', 3, NULL, '{\"id\": 3, \"notes\": \"Penerimaan penuh PO #3 PT Schneider Elektrik Jateng\", \"gr_number\": \"GR-202612-0003\", \"received_by\": 2, \"receipt_date\": \"2026-12-05\", \"purchase_order_id\": 3}', 'Menambahkan Penerimaan Barang (GR) GR-202612-0003', NULL, '2026-12-05 02:50:00'),
(281, 2, 'created', 'App\\Models\\Journal', 27, NULL, '{\"id\": 27, \"source_id\": 3, \"created_by\": 2, \"description\": \"Penerimaan barang GR-202612-0003 atas PO-202612-0003\", \"source_type\": \"App\\\\Models\\\\GoodsReceipt\", \"journal_date\": \"2026-12-05\", \"template_type\": null, \"journal_number\": \"JU-202612-0026\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0026', NULL, '2026-12-05 02:50:00'),
(282, 2, 'updated', 'App\\Models\\PurchaseOrder', 3, '{\"status\": \"open\"}', '{\"status\": \"completed\"}', 'Mengubah Purchase Order PO-202612-0003', NULL, '2026-12-05 02:50:00'),
(283, 1, 'updated', 'App\\Models\\ProductUnit', 35, '{\"selling_price\": \"68000.00\"}', '{\"selling_price\": 71000}', 'Mengubah Satuan Produk #35', NULL, '2026-12-05 03:20:00'),
(284, 1, 'price_changed', 'App\\Models\\Product', 18, '{\"base_selling_price\": 68000}', '{\"base_selling_price\": 71000}', 'Ubah harga jual satuan dasar MCB-SCH-10A dari Rp 68.000 menjadi Rp 71.000', NULL, '2026-12-05 03:20:00'),
(285, 1, 'updated', 'App\\Models\\ProductUnit', 36, '{\"selling_price\": \"780000.00\"}', '{\"selling_price\": 816000}', 'Mengubah Satuan Produk #36', NULL, '2026-12-05 03:20:00'),
(286, 1, 'price_changed', 'App\\Models\\Product', 18, '{\"unit_id\": 4, \"selling_price\": 780000}', '{\"unit_id\": 4, \"selling_price\": 816000}', 'Ubah harga jual satuan konversi MCB-SCH-10A dari Rp 780.000 menjadi Rp 816.000', NULL, '2026-12-05 03:20:00'),
(287, 1, 'created', 'App\\Models\\SupplierPayment', 2, NULL, '{\"id\": 2, \"notes\": \"Pelunasan PO #2 PT Sinar Kabel Nusantara\", \"amount\": 4090000, \"account_id\": 5, \"created_by\": 1, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0002-20261205.png\", \"payment_date\": \"2026-12-05\", \"payment_number\": \"BYR-202612-0002\", \"purchase_order_id\": 2}', 'Menambahkan Pembayaran Supplier BYR-202612-0002', NULL, '2026-12-05 03:45:00'),
(288, 1, 'created', 'App\\Models\\Journal', 28, NULL, '{\"id\": 28, \"source_id\": 2, \"created_by\": 1, \"description\": \"Pembayaran utang PO-202612-0002 (BYR-202612-0002)\", \"source_type\": \"App\\\\Models\\\\SupplierPayment\", \"journal_date\": \"2026-12-05\", \"template_type\": null, \"journal_number\": \"JU-202612-0027\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0027', NULL, '2026-12-05 03:45:00'),
(289, 1, 'upload_proof', 'App\\Models\\SupplierPayment', 2, '{\"proof_path\": null}', '{\"amount\": 4090000, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0002-20261205.png\"}', 'Upload bukti pembayaran supplier untuk PO-202612-0002', NULL, '2026-12-05 03:45:00'),
(290, 3, 'created', 'App\\Models\\Sale', 18, NULL, '{\"id\": 18, \"status\": \"completed\", \"sale_date\": \"2026-12-05 11:10:00\", \"cashier_id\": 3, \"amount_paid\": 900000, \"invoice_number\": \"INV-202612-0018\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0018', NULL, '2026-12-05 04:10:00'),
(291, 3, 'created', 'App\\Models\\Journal', 29, NULL, '{\"id\": 29, \"source_id\": 18, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0018 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-05\", \"template_type\": null, \"journal_number\": \"JU-202612-0028\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0028', NULL, '2026-12-05 04:10:00'),
(292, 3, 'created', 'App\\Models\\Sale', 19, NULL, '{\"id\": 19, \"status\": \"completed\", \"sale_date\": \"2026-12-05 12:30:00\", \"cashier_id\": 3, \"amount_paid\": 702500, \"invoice_number\": \"INV-202612-0019\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261205-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0019', NULL, '2026-12-05 05:30:00'),
(293, 3, 'created', 'App\\Models\\Journal', 30, NULL, '{\"id\": 30, \"source_id\": 19, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0019 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-05\", \"template_type\": null, \"journal_number\": \"JU-202612-0029\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0029', NULL, '2026-12-05 05:30:00'),
(294, 2, 'upload_proof', 'App\\Models\\Sale', 19, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0019.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0019', NULL, '2026-12-05 10:15:00'),
(295, 4, 'created', 'App\\Models\\Sale', 20, NULL, '{\"id\": 20, \"status\": \"completed\", \"sale_date\": \"2026-12-05 14:50:00\", \"cashier_id\": 4, \"amount_paid\": 350000, \"invoice_number\": \"INV-202612-0020\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0020', NULL, '2026-12-05 07:50:00'),
(296, 4, 'created', 'App\\Models\\Journal', 31, NULL, '{\"id\": 31, \"source_id\": 20, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0020 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-05\", \"template_type\": null, \"journal_number\": \"JU-202612-0030\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0030', NULL, '2026-12-05 07:50:00'),
(297, 4, 'created', 'App\\Models\\Sale', 21, NULL, '{\"id\": 21, \"status\": \"completed\", \"sale_date\": \"2026-12-05 16:20:00\", \"cashier_id\": 4, \"amount_paid\": 502000, \"invoice_number\": \"INV-202612-0021\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261205-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0021', NULL, '2026-12-05 09:20:00'),
(298, 4, 'created', 'App\\Models\\Journal', 32, NULL, '{\"id\": 32, \"source_id\": 21, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0021 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-05\", \"template_type\": null, \"journal_number\": \"JU-202612-0031\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0031', NULL, '2026-12-05 09:20:00'),
(299, 1, 'upload_proof', 'App\\Models\\Sale', 21, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0021.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0021', NULL, '2026-12-05 10:15:00'),
(300, 2, 'created', 'App\\Models\\Journal', 33, NULL, '{\"id\": 33, \"source_id\": 9, \"created_by\": 2, \"description\": \"Write-off stok LMP-LED-12W - Lampu LED Philips MyCare 12W Putih (4 Pcs): 4 pcs lampu LED Philips 12W pecah saat penataan rak display\", \"source_type\": \"App\\\\Models\\\\Product\", \"journal_date\": \"2026-12-06\", \"template_type\": null, \"journal_number\": \"JU-202612-0032\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0032', NULL, '2026-12-06 02:00:00'),
(301, 2, 'write_off', 'App\\Models\\Product', 9, NULL, '{\"reason\": \"4 pcs lampu LED Philips 12W pecah saat penataan rak display\", \"qty_cut\": 4, \"loss_value\": 119812.5, \"batches_affected\": 1}', 'Write-off stok LMP-LED-12W (4 Pcs): 4 pcs lampu LED Philips 12W pecah saat penataan rak display', NULL, '2026-12-06 02:00:00'),
(302, 3, 'created', 'App\\Models\\Sale', 22, NULL, '{\"id\": 22, \"status\": \"completed\", \"sale_date\": \"2026-12-06 09:45:00\", \"cashier_id\": 3, \"amount_paid\": 250000, \"invoice_number\": \"INV-202612-0022\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0022', NULL, '2026-12-06 02:45:00'),
(303, 3, 'created', 'App\\Models\\Journal', 34, NULL, '{\"id\": 34, \"source_id\": 22, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0022 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-06\", \"template_type\": null, \"journal_number\": \"JU-202612-0033\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0033', NULL, '2026-12-06 02:45:00'),
(304, 3, 'created', 'App\\Models\\Sale', 23, NULL, '{\"id\": 23, \"status\": \"completed\", \"sale_date\": \"2026-12-06 11:30:00\", \"cashier_id\": 3, \"amount_paid\": 822000, \"invoice_number\": \"INV-202612-0023\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BRI-20261206-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0023', NULL, '2026-12-06 04:30:00'),
(305, 3, 'created', 'App\\Models\\Journal', 35, NULL, '{\"id\": 35, \"source_id\": 23, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0023 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-06\", \"template_type\": null, \"journal_number\": \"JU-202612-0034\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0034', NULL, '2026-12-06 04:30:00'),
(306, 2, 'upload_proof', 'App\\Models\\Sale', 23, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0023.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0023', NULL, '2026-12-06 10:15:00'),
(307, 4, 'created', 'App\\Models\\Sale', 24, NULL, '{\"id\": 24, \"status\": \"completed\", \"sale_date\": \"2026-12-06 14:05:00\", \"cashier_id\": 4, \"amount_paid\": 1700000, \"invoice_number\": \"INV-202612-0024\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0024', NULL, '2026-12-06 07:05:00'),
(308, 4, 'created', 'App\\Models\\Journal', 36, NULL, '{\"id\": 36, \"source_id\": 24, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0024 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-06\", \"template_type\": null, \"journal_number\": \"JU-202612-0035\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0035', NULL, '2026-12-06 07:05:00'),
(309, 4, 'created', 'App\\Models\\Sale', 25, NULL, '{\"id\": 25, \"status\": \"completed\", \"sale_date\": \"2026-12-06 15:50:00\", \"cashier_id\": 4, \"amount_paid\": 250000, \"invoice_number\": \"INV-202612-0025\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0025', NULL, '2026-12-06 08:50:00'),
(310, 4, 'created', 'App\\Models\\Journal', 37, NULL, '{\"id\": 37, \"source_id\": 25, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0025 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-06\", \"template_type\": null, \"journal_number\": \"JU-202612-0036\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0036', NULL, '2026-12-06 08:50:00'),
(311, 1, 'created', 'App\\Models\\Journal', 38, NULL, '{\"id\": 38, \"source_id\": null, \"created_by\": 1, \"description\": \"Pembelian ATK, kertas struk thermal & perlengkapan packing\", \"source_type\": \"manual\", \"journal_date\": \"2026-12-06\", \"template_type\": \"expense\", \"journal_number\": \"JU-202612-0037\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0037', NULL, '2026-12-06 09:40:00'),
(312, 1, 'created', 'App\\Models\\PurchaseOrder', 4, NULL, '{\"id\": 4, \"notes\": \"Restok saklar Broco Galleo & stop kontak Uticon\", \"status\": \"open\", \"po_number\": \"PO-202612-0004\", \"created_by\": 1, \"order_date\": \"2026-12-07\", \"supplier_id\": 4}', 'Menambahkan Purchase Order PO-202612-0004', NULL, '2026-12-07 01:25:00'),
(313, 2, 'created', 'App\\Models\\GoodsReceipt', 4, NULL, '{\"id\": 4, \"notes\": \"Penerimaan penuh PO #4 UD Broco & Uticon Sentosa\", \"gr_number\": \"GR-202612-0004\", \"received_by\": 2, \"receipt_date\": \"2026-12-07\", \"purchase_order_id\": 4}', 'Menambahkan Penerimaan Barang (GR) GR-202612-0004', NULL, '2026-12-07 02:45:00'),
(314, 2, 'created', 'App\\Models\\Journal', 39, NULL, '{\"id\": 39, \"source_id\": 4, \"created_by\": 2, \"description\": \"Penerimaan barang GR-202612-0004 atas PO-202612-0004\", \"source_type\": \"App\\\\Models\\\\GoodsReceipt\", \"journal_date\": \"2026-12-07\", \"template_type\": null, \"journal_number\": \"JU-202612-0038\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0038', NULL, '2026-12-07 02:45:00'),
(315, 2, 'updated', 'App\\Models\\PurchaseOrder', 4, '{\"status\": \"open\"}', '{\"status\": \"completed\"}', 'Mengubah Purchase Order PO-202612-0004', NULL, '2026-12-07 02:45:00'),
(316, 1, 'created', 'App\\Models\\SupplierPayment', 3, NULL, '{\"id\": 3, \"notes\": \"Pelunasan PO #3 PT Schneider Elektrik Jateng\", \"amount\": 7086000, \"account_id\": 5, \"created_by\": 1, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0003-20261207.png\", \"payment_date\": \"2026-12-07\", \"payment_number\": \"BYR-202612-0003\", \"purchase_order_id\": 3}', 'Menambahkan Pembayaran Supplier BYR-202612-0003', NULL, '2026-12-07 03:30:00'),
(317, 1, 'created', 'App\\Models\\Journal', 40, NULL, '{\"id\": 40, \"source_id\": 3, \"created_by\": 1, \"description\": \"Pembayaran utang PO-202612-0003 (BYR-202612-0003)\", \"source_type\": \"App\\\\Models\\\\SupplierPayment\", \"journal_date\": \"2026-12-07\", \"template_type\": null, \"journal_number\": \"JU-202612-0039\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0039', NULL, '2026-12-07 03:30:00'),
(318, 1, 'upload_proof', 'App\\Models\\SupplierPayment', 3, '{\"proof_path\": null}', '{\"amount\": 7086000, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0003-20261207.png\"}', 'Upload bukti pembayaran supplier untuk PO-202612-0003', NULL, '2026-12-07 03:30:00'),
(319, 3, 'created', 'App\\Models\\Sale', 26, NULL, '{\"id\": 26, \"status\": \"completed\", \"sale_date\": \"2026-12-07 11:05:00\", \"cashier_id\": 3, \"amount_paid\": 600000, \"invoice_number\": \"INV-202612-0026\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0026', NULL, '2026-12-07 04:05:00'),
(320, 3, 'created', 'App\\Models\\Journal', 41, NULL, '{\"id\": 41, \"source_id\": 26, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0026 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-07\", \"template_type\": null, \"journal_number\": \"JU-202612-0040\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0040', NULL, '2026-12-07 04:05:00'),
(321, 3, 'created', 'App\\Models\\Sale', 27, NULL, '{\"id\": 27, \"status\": \"completed\", \"sale_date\": \"2026-12-07 12:40:00\", \"cashier_id\": 3, \"amount_paid\": 991000, \"invoice_number\": \"INV-202612-0027\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261207-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0027', NULL, '2026-12-07 05:40:00'),
(322, 3, 'created', 'App\\Models\\Journal', 42, NULL, '{\"id\": 42, \"source_id\": 27, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0027 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-07\", \"template_type\": null, \"journal_number\": \"JU-202612-0041\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0041', NULL, '2026-12-07 05:40:00'),
(323, 2, 'upload_proof', 'App\\Models\\Sale', 27, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0027.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0027', NULL, '2026-12-07 10:15:00'),
(324, 4, 'created', 'App\\Models\\Sale', 28, NULL, '{\"id\": 28, \"status\": \"completed\", \"sale_date\": \"2026-12-07 14:25:00\", \"cashier_id\": 4, \"amount_paid\": 300000, \"invoice_number\": \"INV-202612-0028\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0028', NULL, '2026-12-07 07:25:00'),
(325, 4, 'created', 'App\\Models\\Journal', 43, NULL, '{\"id\": 43, \"source_id\": 28, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0028 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-07\", \"template_type\": null, \"journal_number\": \"JU-202612-0042\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0042', NULL, '2026-12-07 07:25:00');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `description`, `ip_address`, `created_at`) VALUES
(326, 4, 'created', 'App\\Models\\Sale', 29, NULL, '{\"id\": 29, \"status\": \"completed\", \"sale_date\": \"2026-12-07 15:55:00\", \"cashier_id\": 4, \"amount_paid\": 1385000, \"invoice_number\": \"INV-202612-0029\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261207-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0029', NULL, '2026-12-07 08:55:00'),
(327, 4, 'created', 'App\\Models\\Journal', 44, NULL, '{\"id\": 44, \"source_id\": 29, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0029 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-07\", \"template_type\": null, \"journal_number\": \"JU-202612-0043\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0043', NULL, '2026-12-07 08:55:00'),
(328, 1, 'upload_proof', 'App\\Models\\Sale', 29, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0029.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0029', NULL, '2026-12-07 10:15:00'),
(329, 1, 'created', 'App\\Models\\Journal', 45, NULL, '{\"id\": 45, \"source_id\": null, \"created_by\": 1, \"description\": \"Setoran uang tunai kasir minggu ke-1 ke Bank BCA\", \"source_type\": \"manual\", \"journal_date\": \"2026-12-07\", \"template_type\": \"transfer\", \"journal_number\": \"JU-202612-0044\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0044', NULL, '2026-12-07 09:45:00'),
(330, 1, 'created', 'App\\Models\\Journal', 46, NULL, '{\"id\": 46, \"source_id\": 42, \"created_by\": 1, \"description\": \"Pelunasan utang awal UD Broco & Uticon Sentosa (INV-OLD-2026-115): Pelunasan penuh utang nota lama UD Broco & Uticon\", \"source_type\": \"App\\\\Models\\\\OpeningBalanceItem\", \"journal_date\": \"2026-12-08\", \"template_type\": null, \"journal_number\": \"JU-202612-0045\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0045', NULL, '2026-12-08 01:40:00'),
(331, 1, 'settled', 'App\\Models\\OpeningBalanceItem', 42, '{\"paid_amount\": 0}', '{\"paid_amount\": 5000000, \"journal_number\": \"JU-202612-0045\"}', 'Pelunasan utang awal UD Broco & Uticon Sentosa (INV-OLD-2026-115) sebesar Rp 5.000.000', NULL, '2026-12-08 01:40:00'),
(332, 1, 'created', 'App\\Models\\PurchaseReturn', 2, NULL, '{\"id\": 2, \"reason\": \"1 box MCB 6A kemasan segel terbuka, supplier transfer refund ke rekening Bank\", \"status\": \"completed\", \"created_by\": 1, \"return_date\": \"2026-12-08\", \"return_number\": \"RB-202612-0002\", \"settlement_type\": \"refund\", \"goods_receipt_id\": 3, \"purchase_order_id\": 3, \"refund_account_id\": 5}', 'Menambahkan Retur Pembelian RB-202612-0002', NULL, '2026-12-08 02:20:00'),
(333, 1, 'created', 'App\\Models\\Journal', 47, NULL, '{\"id\": 47, \"source_id\": 2, \"created_by\": 1, \"description\": \"Retur pembelian (refund dana) RB-202612-0002 atas PO-202612-0003\", \"source_type\": \"App\\\\Models\\\\PurchaseReturn\", \"journal_date\": \"2026-12-08\", \"template_type\": null, \"journal_number\": \"JU-202612-0046\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0046', NULL, '2026-12-08 02:20:00'),
(334, 2, 'created', 'App\\Models\\PurchaseReturn', 3, NULL, '{\"id\": 3, \"reason\": \"6 pcs stop kontak CP Broco pegas penutup longgar, tukar barang 1:1\", \"status\": \"pending_replacement\", \"created_by\": 2, \"return_date\": \"2026-12-08\", \"return_number\": \"RB-202612-0003\", \"settlement_type\": \"replacement\", \"goods_receipt_id\": 4, \"purchase_order_id\": 4, \"refund_account_id\": null}', 'Menambahkan Retur Pembelian RB-202612-0003', NULL, '2026-12-08 03:00:00'),
(335, 1, 'updated', 'App\\Models\\ProductUnit', 49, '{\"selling_price\": \"23000.00\"}', '{\"selling_price\": 24500}', 'Mengubah Satuan Produk #49', NULL, '2026-12-08 03:35:00'),
(336, 1, 'price_changed', 'App\\Models\\Product', 25, '{\"base_selling_price\": 23000}', '{\"base_selling_price\": 24500}', 'Ubah harga jual satuan dasar STK-BRC-01 dari Rp 23.000 menjadi Rp 24.500', NULL, '2026-12-08 03:35:00'),
(337, 1, 'updated', 'App\\Models\\ProductUnit', 50, '{\"selling_price\": \"215000.00\"}', '{\"selling_price\": 230000}', 'Mengubah Satuan Produk #50', NULL, '2026-12-08 03:35:00'),
(338, 1, 'price_changed', 'App\\Models\\Product', 25, '{\"unit_id\": 4, \"selling_price\": 215000}', '{\"unit_id\": 4, \"selling_price\": 230000}', 'Ubah harga jual satuan konversi STK-BRC-01 dari Rp 215.000 menjadi Rp 230.000', NULL, '2026-12-08 03:35:00'),
(339, 3, 'created', 'App\\Models\\Sale', 30, NULL, '{\"id\": 30, \"status\": \"completed\", \"sale_date\": \"2026-12-08 11:15:00\", \"cashier_id\": 3, \"amount_paid\": 450000, \"invoice_number\": \"INV-202612-0030\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0030', NULL, '2026-12-08 04:15:00'),
(340, 3, 'created', 'App\\Models\\Journal', 48, NULL, '{\"id\": 48, \"source_id\": 30, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0030 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-08\", \"template_type\": null, \"journal_number\": \"JU-202612-0047\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0047', NULL, '2026-12-08 04:15:00'),
(341, 3, 'created', 'App\\Models\\Sale', 31, NULL, '{\"id\": 31, \"status\": \"completed\", \"sale_date\": \"2026-12-08 12:50:00\", \"cashier_id\": 3, \"amount_paid\": 592500, \"invoice_number\": \"INV-202612-0031\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261208-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0031', NULL, '2026-12-08 05:50:00'),
(342, 3, 'created', 'App\\Models\\Journal', 49, NULL, '{\"id\": 49, \"source_id\": 31, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0031 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-08\", \"template_type\": null, \"journal_number\": \"JU-202612-0048\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0048', NULL, '2026-12-08 05:50:00'),
(343, 2, 'upload_proof', 'App\\Models\\Sale', 31, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0031.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0031', NULL, '2026-12-08 10:15:00'),
(344, 4, 'created', 'App\\Models\\Sale', 32, NULL, '{\"id\": 32, \"status\": \"completed\", \"sale_date\": \"2026-12-08 14:30:00\", \"cashier_id\": 4, \"amount_paid\": 400000, \"invoice_number\": \"INV-202612-0032\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0032', NULL, '2026-12-08 07:30:00'),
(345, 4, 'created', 'App\\Models\\Journal', 50, NULL, '{\"id\": 50, \"source_id\": 32, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0032 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-08\", \"template_type\": null, \"journal_number\": \"JU-202612-0049\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0049', NULL, '2026-12-08 07:30:00'),
(346, 4, 'created', 'App\\Models\\Sale', 33, NULL, '{\"id\": 33, \"status\": \"completed\", \"sale_date\": \"2026-12-08 16:10:00\", \"cashier_id\": 4, \"amount_paid\": 650000, \"invoice_number\": \"INV-202612-0033\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0033', NULL, '2026-12-08 09:10:00'),
(347, 4, 'created', 'App\\Models\\Journal', 51, NULL, '{\"id\": 51, \"source_id\": 33, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0033 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-08\", \"template_type\": null, \"journal_number\": \"JU-202612-0050\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0050', NULL, '2026-12-08 09:10:00'),
(348, 1, 'created', 'App\\Models\\PurchaseOrder', 5, NULL, '{\"id\": 5, \"notes\": \"Restok aksesoris instalasi & isolasi Nitto harga promo grosir\", \"status\": \"open\", \"po_number\": \"PO-202612-0005\", \"created_by\": 1, \"order_date\": \"2026-12-09\", \"supplier_id\": 5}', 'Menambahkan Purchase Order PO-202612-0005', NULL, '2026-12-09 01:30:00'),
(349, 2, 'created', 'App\\Models\\GoodsReceipt', 5, NULL, '{\"id\": 5, \"notes\": \"Penerimaan penuh PO #5 CV Bintang Instalasi Teknik\", \"gr_number\": \"GR-202612-0005\", \"received_by\": 2, \"receipt_date\": \"2026-12-09\", \"purchase_order_id\": 5}', 'Menambahkan Penerimaan Barang (GR) GR-202612-0005', NULL, '2026-12-09 02:45:00'),
(350, 2, 'created', 'App\\Models\\Journal', 52, NULL, '{\"id\": 52, \"source_id\": 5, \"created_by\": 2, \"description\": \"Penerimaan barang GR-202612-0005 atas PO-202612-0005\", \"source_type\": \"App\\\\Models\\\\GoodsReceipt\", \"journal_date\": \"2026-12-09\", \"template_type\": null, \"journal_number\": \"JU-202612-0051\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0051', NULL, '2026-12-09 02:45:00'),
(351, 2, 'updated', 'App\\Models\\PurchaseOrder', 5, '{\"status\": \"open\"}', '{\"status\": \"completed\"}', 'Mengubah Purchase Order PO-202612-0005', NULL, '2026-12-09 02:45:00'),
(352, 1, 'created', 'App\\Models\\SupplierPayment', 4, NULL, '{\"id\": 4, \"notes\": \"Pelunasan PO #4 UD Broco & Uticon Sentosa\", \"amount\": 3330000, \"account_id\": 5, \"created_by\": 1, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0004-20261209.png\", \"payment_date\": \"2026-12-09\", \"payment_number\": \"BYR-202612-0004\", \"purchase_order_id\": 4}', 'Menambahkan Pembayaran Supplier BYR-202612-0004', NULL, '2026-12-09 03:25:00'),
(353, 1, 'created', 'App\\Models\\Journal', 53, NULL, '{\"id\": 53, \"source_id\": 4, \"created_by\": 1, \"description\": \"Pembayaran utang PO-202612-0004 (BYR-202612-0004)\", \"source_type\": \"App\\\\Models\\\\SupplierPayment\", \"journal_date\": \"2026-12-09\", \"template_type\": null, \"journal_number\": \"JU-202612-0052\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0052', NULL, '2026-12-09 03:25:00'),
(354, 1, 'upload_proof', 'App\\Models\\SupplierPayment', 4, '{\"proof_path\": null}', '{\"amount\": 3330000, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0004-20261209.png\"}', 'Upload bukti pembayaran supplier untuk PO-202612-0004', NULL, '2026-12-09 03:25:00'),
(355, 3, 'created', 'App\\Models\\Sale', 34, NULL, '{\"id\": 34, \"status\": \"completed\", \"sale_date\": \"2026-12-09 10:50:00\", \"cashier_id\": 3, \"amount_paid\": 300000, \"invoice_number\": \"INV-202612-0034\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0034', NULL, '2026-12-09 03:50:00'),
(356, 3, 'created', 'App\\Models\\Journal', 54, NULL, '{\"id\": 54, \"source_id\": 34, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0034 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-09\", \"template_type\": null, \"journal_number\": \"JU-202612-0053\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0053', NULL, '2026-12-09 03:50:00'),
(357, 3, 'created', 'App\\Models\\Sale', 35, NULL, '{\"id\": 35, \"status\": \"completed\", \"sale_date\": \"2026-12-09 11:45:00\", \"cashier_id\": 3, \"amount_paid\": 405000, \"invoice_number\": \"INV-202612-0035\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-CANCEL-20261209\"}', 'Menambahkan Penjualan (POS) INV-202612-0035', NULL, '2026-12-09 04:45:00'),
(358, 3, 'created', 'App\\Models\\Journal', 55, NULL, '{\"id\": 55, \"source_id\": 35, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0035 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-09\", \"template_type\": null, \"journal_number\": \"JU-202612-0054\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0054', NULL, '2026-12-09 04:45:00'),
(359, 1, 'created', 'App\\Models\\Journal', 56, NULL, '{\"id\": 56, \"source_id\": 35, \"created_by\": 1, \"description\": \"Batal penjualan INV-202612-0035: Kontraktor membatalkan pesanan karena revisi RAB proyek\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-09\", \"template_type\": null, \"journal_number\": \"JU-202612-0055\", \"reversal_of_id\": 55}', 'Menambahkan Jurnal Umum JU-202612-0055', NULL, '2026-12-09 05:10:00'),
(360, 1, 'voided', 'App\\Models\\Sale', 35, '{\"status\": \"completed\"}', '{\"status\": \"void\", \"void_reason\": \"Kontraktor membatalkan pesanan karena revisi RAB proyek\"}', 'Void penjualan INV-202612-0035: Kontraktor membatalkan pesanan karena revisi RAB proyek', NULL, '2026-12-09 05:10:00'),
(361, 4, 'created', 'App\\Models\\Sale', 36, NULL, '{\"id\": 36, \"status\": \"completed\", \"sale_date\": \"2026-12-09 13:20:00\", \"cashier_id\": 4, \"amount_paid\": 816000, \"invoice_number\": \"INV-202612-0036\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261209-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0036', NULL, '2026-12-09 06:20:00'),
(362, 4, 'created', 'App\\Models\\Journal', 57, NULL, '{\"id\": 57, \"source_id\": 36, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0036 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-09\", \"template_type\": null, \"journal_number\": \"JU-202612-0056\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0056', NULL, '2026-12-09 06:20:00'),
(363, 1, 'upload_proof', 'App\\Models\\Sale', 36, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0036.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0036', NULL, '2026-12-09 10:15:00'),
(364, 4, 'created', 'App\\Models\\Sale', 37, NULL, '{\"id\": 37, \"status\": \"completed\", \"sale_date\": \"2026-12-09 14:55:00\", \"cashier_id\": 4, \"amount_paid\": 567000, \"invoice_number\": \"INV-202612-0037\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-MDR-20261209-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0037', NULL, '2026-12-09 07:55:00'),
(365, 4, 'created', 'App\\Models\\Journal', 58, NULL, '{\"id\": 58, \"source_id\": 37, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0037 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-09\", \"template_type\": null, \"journal_number\": \"JU-202612-0057\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0057', NULL, '2026-12-09 07:55:00'),
(366, 1, 'upload_proof', 'App\\Models\\Sale', 37, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0037.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0037', NULL, '2026-12-09 10:15:00'),
(367, 4, 'created', 'App\\Models\\Sale', 38, NULL, '{\"id\": 38, \"status\": \"completed\", \"sale_date\": \"2026-12-09 16:15:00\", \"cashier_id\": 4, \"amount_paid\": 400000, \"invoice_number\": \"INV-202612-0038\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261209-03\"}', 'Menambahkan Penjualan (POS) INV-202612-0038', NULL, '2026-12-09 09:15:00'),
(368, 4, 'created', 'App\\Models\\Journal', 59, NULL, '{\"id\": 59, \"source_id\": 38, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0038 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-09\", \"template_type\": null, \"journal_number\": \"JU-202612-0058\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0058', NULL, '2026-12-09 09:15:00'),
(369, 1, 'upload_proof', 'App\\Models\\Sale', 38, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0038.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0038', NULL, '2026-12-09 10:15:00'),
(370, 2, 'confirm_replacement', 'App\\Models\\PurchaseReturn', 3, '{\"status\": \"pending_replacement\"}', '{\"status\": \"completed\"}', 'Konfirmasi barang pengganti diterima untuk retur RB-202612-0003', NULL, '2026-12-10 02:10:00'),
(371, 3, 'created', 'App\\Models\\Sale', 39, NULL, '{\"id\": 39, \"status\": \"completed\", \"sale_date\": \"2026-12-10 10:15:00\", \"cashier_id\": 3, \"amount_paid\": 400000, \"invoice_number\": \"INV-202612-0039\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0039', NULL, '2026-12-10 03:15:00'),
(372, 3, 'created', 'App\\Models\\Journal', 60, NULL, '{\"id\": 60, \"source_id\": 39, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0039 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-10\", \"template_type\": null, \"journal_number\": \"JU-202612-0059\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0059', NULL, '2026-12-10 03:15:00'),
(373, 3, 'created', 'App\\Models\\Sale', 40, NULL, '{\"id\": 40, \"status\": \"completed\", \"sale_date\": \"2026-12-10 12:10:00\", \"cashier_id\": 3, \"amount_paid\": 842000, \"invoice_number\": \"INV-202612-0040\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261210-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0040', NULL, '2026-12-10 05:10:00'),
(374, 3, 'created', 'App\\Models\\Journal', 61, NULL, '{\"id\": 61, \"source_id\": 40, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0040 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-10\", \"template_type\": null, \"journal_number\": \"JU-202612-0060\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0060', NULL, '2026-12-10 05:10:00'),
(375, 2, 'upload_proof', 'App\\Models\\Sale', 40, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0040.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0040', NULL, '2026-12-10 10:15:00'),
(376, 4, 'created', 'App\\Models\\Sale', 41, NULL, '{\"id\": 41, \"status\": \"completed\", \"sale_date\": \"2026-12-10 14:20:00\", \"cashier_id\": 4, \"amount_paid\": 600000, \"invoice_number\": \"INV-202612-0041\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0041', NULL, '2026-12-10 07:20:00'),
(377, 4, 'created', 'App\\Models\\Journal', 62, NULL, '{\"id\": 62, \"source_id\": 41, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0041 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-10\", \"template_type\": null, \"journal_number\": \"JU-202612-0061\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0061', NULL, '2026-12-10 07:20:00'),
(378, 4, 'created', 'App\\Models\\Sale', 42, NULL, '{\"id\": 42, \"status\": \"completed\", \"sale_date\": \"2026-12-10 15:50:00\", \"cashier_id\": 4, \"amount_paid\": 1788000, \"invoice_number\": \"INV-202612-0042\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261210-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0042', NULL, '2026-12-10 08:50:00'),
(379, 4, 'created', 'App\\Models\\Journal', 63, NULL, '{\"id\": 63, \"source_id\": 42, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0042 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-10\", \"template_type\": null, \"journal_number\": \"JU-202612-0062\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0062', NULL, '2026-12-10 08:50:00'),
(380, 1, 'upload_proof', 'App\\Models\\Sale', 42, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0042.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0042', NULL, '2026-12-10 10:15:00'),
(381, 1, 'created', 'App\\Models\\Journal', 64, NULL, '{\"id\": 64, \"source_id\": null, \"created_by\": 1, \"description\": \"Iuran kebersihan, keamanan ruko & servis armada kirim\", \"source_type\": \"manual\", \"journal_date\": \"2026-12-10\", \"template_type\": \"expense\", \"journal_number\": \"JU-202612-0063\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0063', NULL, '2026-12-10 09:40:00'),
(382, 1, 'created', 'App\\Models\\PurchaseOrder', 6, NULL, '{\"id\": 6, \"notes\": \"Restok downlight panel, lampu TL LED & box MCB Presto\", \"status\": \"open\", \"po_number\": \"PO-202612-0006\", \"created_by\": 1, \"order_date\": \"2026-12-11\", \"supplier_id\": 6}', 'Menambahkan Purchase Order PO-202612-0006', NULL, '2026-12-11 01:25:00'),
(383, 2, 'created', 'App\\Models\\GoodsReceipt', 6, NULL, '{\"id\": 6, \"notes\": \"Penerimaan penuh PO #6 PT Megah Peralatan Listrik\", \"gr_number\": \"GR-202612-0006\", \"received_by\": 2, \"receipt_date\": \"2026-12-11\", \"purchase_order_id\": 6}', 'Menambahkan Penerimaan Barang (GR) GR-202612-0006', NULL, '2026-12-11 02:40:00'),
(384, 2, 'created', 'App\\Models\\Journal', 65, NULL, '{\"id\": 65, \"source_id\": 6, \"created_by\": 2, \"description\": \"Penerimaan barang GR-202612-0006 atas PO-202612-0006\", \"source_type\": \"App\\\\Models\\\\GoodsReceipt\", \"journal_date\": \"2026-12-11\", \"template_type\": null, \"journal_number\": \"JU-202612-0064\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0064', NULL, '2026-12-11 02:40:00'),
(385, 2, 'updated', 'App\\Models\\PurchaseOrder', 6, '{\"status\": \"open\"}', '{\"status\": \"completed\"}', 'Mengubah Purchase Order PO-202612-0006', NULL, '2026-12-11 02:40:00'),
(386, 1, 'created', 'App\\Models\\SupplierPayment', 5, NULL, '{\"id\": 5, \"notes\": \"Pelunasan PO #5 CV Bintang Instalasi Teknik\", \"amount\": 1455600, \"account_id\": 5, \"created_by\": 1, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0005-20261211.png\", \"payment_date\": \"2026-12-11\", \"payment_number\": \"BYR-202612-0005\", \"purchase_order_id\": 5}', 'Menambahkan Pembayaran Supplier BYR-202612-0005', NULL, '2026-12-11 03:15:00'),
(387, 1, 'created', 'App\\Models\\Journal', 66, NULL, '{\"id\": 66, \"source_id\": 5, \"created_by\": 1, \"description\": \"Pembayaran utang PO-202612-0005 (BYR-202612-0005)\", \"source_type\": \"App\\\\Models\\\\SupplierPayment\", \"journal_date\": \"2026-12-11\", \"template_type\": null, \"journal_number\": \"JU-202612-0065\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0065', NULL, '2026-12-11 03:15:00'),
(388, 1, 'upload_proof', 'App\\Models\\SupplierPayment', 5, '{\"proof_path\": null}', '{\"amount\": 1455600, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0005-20261211.png\"}', 'Upload bukti pembayaran supplier untuk PO-202612-0005', NULL, '2026-12-11 03:15:00'),
(389, 2, 'created', 'App\\Models\\Journal', 67, NULL, '{\"id\": 67, \"source_id\": 4, \"created_by\": 2, \"description\": \"Write-off batch KBL-NYM-2X15-ROL004 (3 Meter): Sisa potongan ujung rol kabel 3m isolasi lecet tidak layak jual\", \"source_type\": \"App\\\\Models\\\\ProductBatch\", \"journal_date\": \"2026-12-11\", \"template_type\": null, \"journal_number\": \"JU-202612-0066\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0066', NULL, '2026-12-11 03:45:00'),
(390, 2, 'write_off', 'App\\Models\\Product', 1, '{\"batch_sku\": \"KBL-NYM-2X15-ROL004\", \"remaining_qty\": 3}', '{\"reason\": \"Sisa potongan ujung rol kabel 3m isolasi lecet tidak layak jual\", \"qty_cut\": 3, \"batch_sku\": \"KBL-NYM-2X15-ROL004\", \"loss_value\": 16433.33, \"remaining_qty\": 0}', 'Write-off batch KBL-NYM-2X15-ROL004 (3 Meter): Sisa potongan ujung rol kabel 3m isolasi lecet tidak layak jual', NULL, '2026-12-11 03:45:00'),
(391, 3, 'created', 'App\\Models\\Sale', 43, NULL, '{\"id\": 43, \"status\": \"completed\", \"sale_date\": \"2026-12-11 11:20:00\", \"cashier_id\": 3, \"amount_paid\": 450000, \"invoice_number\": \"INV-202612-0043\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0043', NULL, '2026-12-11 04:20:00'),
(392, 3, 'created', 'App\\Models\\Journal', 68, NULL, '{\"id\": 68, \"source_id\": 43, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0043 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-11\", \"template_type\": null, \"journal_number\": \"JU-202612-0067\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0067', NULL, '2026-12-11 04:20:00'),
(393, 3, 'created', 'App\\Models\\Sale', 44, NULL, '{\"id\": 44, \"status\": \"completed\", \"sale_date\": \"2026-12-11 13:05:00\", \"cashier_id\": 3, \"amount_paid\": 580000, \"invoice_number\": \"INV-202612-0044\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261211-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0044', NULL, '2026-12-11 06:05:00'),
(394, 3, 'created', 'App\\Models\\Journal', 69, NULL, '{\"id\": 69, \"source_id\": 44, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0044 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-11\", \"template_type\": null, \"journal_number\": \"JU-202612-0068\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0068', NULL, '2026-12-11 06:05:00'),
(395, 2, 'upload_proof', 'App\\Models\\Sale', 44, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0044.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0044', NULL, '2026-12-11 10:15:00'),
(396, 4, 'created', 'App\\Models\\Sale', 45, NULL, '{\"id\": 45, \"status\": \"completed\", \"sale_date\": \"2026-12-11 14:40:00\", \"cashier_id\": 4, \"amount_paid\": 400000, \"invoice_number\": \"INV-202612-0045\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0045', NULL, '2026-12-11 07:40:00'),
(397, 4, 'created', 'App\\Models\\Journal', 70, NULL, '{\"id\": 70, \"source_id\": 45, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0045 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-11\", \"template_type\": null, \"journal_number\": \"JU-202612-0069\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0069', NULL, '2026-12-11 07:40:00'),
(398, 4, 'created', 'App\\Models\\Sale', 46, NULL, '{\"id\": 46, \"status\": \"completed\", \"sale_date\": \"2026-12-11 16:15:00\", \"cashier_id\": 4, \"amount_paid\": 1250000, \"invoice_number\": \"INV-202612-0046\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0046', NULL, '2026-12-11 09:15:00'),
(399, 4, 'created', 'App\\Models\\Journal', 71, NULL, '{\"id\": 71, \"source_id\": 46, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0046 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-11\", \"template_type\": null, \"journal_number\": \"JU-202612-0070\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0070', NULL, '2026-12-11 09:15:00'),
(400, 1, 'created', 'App\\Models\\PurchaseOrder', 7, NULL, '{\"id\": 7, \"notes\": \"Order cable ties 20cm (dibatalkan karena stok gudang masih mencukupi)\", \"status\": \"open\", \"po_number\": \"PO-202612-0007\", \"created_by\": 1, \"order_date\": \"2026-12-12\", \"supplier_id\": 5}', 'Menambahkan Purchase Order PO-202612-0007', NULL, '2026-12-12 01:30:00'),
(401, 1, 'updated', 'App\\Models\\PurchaseOrder', 7, '{\"status\": \"open\"}', '{\"status\": \"cancelled\"}', 'Mengubah Purchase Order PO-202612-0007', NULL, '2026-12-12 02:05:00'),
(402, 2, 'created', 'App\\Models\\PurchaseReturn', 4, NULL, '{\"id\": 4, \"reason\": \"4 pcs downlight LED driver kedip, diajukan tukar barang 1:1\", \"status\": \"pending_replacement\", \"created_by\": 2, \"return_date\": \"2026-12-12\", \"return_number\": \"RB-202612-0004\", \"settlement_type\": \"replacement\", \"goods_receipt_id\": 6, \"purchase_order_id\": 6, \"refund_account_id\": null}', 'Menambahkan Retur Pembelian RB-202612-0004', NULL, '2026-12-12 02:45:00'),
(403, 3, 'created', 'App\\Models\\Sale', 47, NULL, '{\"id\": 47, \"status\": \"completed\", \"sale_date\": \"2026-12-12 10:30:00\", \"cashier_id\": 3, \"amount_paid\": 300000, \"invoice_number\": \"INV-202612-0047\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0047', NULL, '2026-12-12 03:30:00'),
(404, 3, 'created', 'App\\Models\\Journal', 72, NULL, '{\"id\": 72, \"source_id\": 47, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0047 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-12\", \"template_type\": null, \"journal_number\": \"JU-202612-0071\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0071', NULL, '2026-12-12 03:30:00'),
(405, 3, 'created', 'App\\Models\\Sale', 48, NULL, '{\"id\": 48, \"status\": \"completed\", \"sale_date\": \"2026-12-12 12:15:00\", \"cashier_id\": 3, \"amount_paid\": 864000, \"invoice_number\": \"INV-202612-0048\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BNI-20261212-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0048', NULL, '2026-12-12 05:15:00'),
(406, 3, 'created', 'App\\Models\\Journal', 73, NULL, '{\"id\": 73, \"source_id\": 48, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0048 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-12\", \"template_type\": null, \"journal_number\": \"JU-202612-0072\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0072', NULL, '2026-12-12 05:15:00'),
(407, 2, 'upload_proof', 'App\\Models\\Sale', 48, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0048.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0048', NULL, '2026-12-12 10:15:00'),
(408, 4, 'created', 'App\\Models\\Sale', 49, NULL, '{\"id\": 49, \"status\": \"completed\", \"sale_date\": \"2026-12-12 14:30:00\", \"cashier_id\": 4, \"amount_paid\": 300000, \"invoice_number\": \"INV-202612-0049\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0049', NULL, '2026-12-12 07:30:00'),
(409, 4, 'created', 'App\\Models\\Journal', 74, NULL, '{\"id\": 74, \"source_id\": 49, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0049 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-12\", \"template_type\": null, \"journal_number\": \"JU-202612-0073\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0073', NULL, '2026-12-12 07:30:00'),
(410, 4, 'created', 'App\\Models\\Sale', 50, NULL, '{\"id\": 50, \"status\": \"completed\", \"sale_date\": \"2026-12-12 16:05:00\", \"cashier_id\": 4, \"amount_paid\": 665000, \"invoice_number\": \"INV-202612-0050\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261212-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0050', NULL, '2026-12-12 09:05:00'),
(411, 4, 'created', 'App\\Models\\Journal', 75, NULL, '{\"id\": 75, \"source_id\": 50, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0050 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-12\", \"template_type\": null, \"journal_number\": \"JU-202612-0074\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0074', NULL, '2026-12-12 09:05:00'),
(412, 1, 'upload_proof', 'App\\Models\\Sale', 50, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0050.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0050', NULL, '2026-12-12 10:15:00'),
(413, 1, 'created', 'App\\Models\\PurchaseOrder', 8, NULL, '{\"id\": 8, \"notes\": \"Restok kabel NYM 2x2.5 & NYA 1.5 tunggal\", \"status\": \"open\", \"po_number\": \"PO-202612-0008\", \"created_by\": 1, \"order_date\": \"2026-12-13\", \"supplier_id\": 1}', 'Menambahkan Purchase Order PO-202612-0008', NULL, '2026-12-13 01:30:00'),
(414, 2, 'created', 'App\\Models\\GoodsReceipt', 7, NULL, '{\"id\": 7, \"notes\": \"Penerimaan penuh PO #7 PT Sinar Kabel Nusantara\", \"gr_number\": \"GR-202612-0007\", \"received_by\": 2, \"receipt_date\": \"2026-12-13\", \"purchase_order_id\": 8}', 'Menambahkan Penerimaan Barang (GR) GR-202612-0007', NULL, '2026-12-13 02:45:00'),
(415, 2, 'created', 'App\\Models\\Journal', 76, NULL, '{\"id\": 76, \"source_id\": 7, \"created_by\": 2, \"description\": \"Penerimaan barang GR-202612-0007 atas PO-202612-0008\", \"source_type\": \"App\\\\Models\\\\GoodsReceipt\", \"journal_date\": \"2026-12-13\", \"template_type\": null, \"journal_number\": \"JU-202612-0075\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0075', NULL, '2026-12-13 02:45:00'),
(416, 2, 'updated', 'App\\Models\\PurchaseOrder', 8, '{\"status\": \"open\"}', '{\"status\": \"completed\"}', 'Mengubah Purchase Order PO-202612-0008', NULL, '2026-12-13 02:45:00'),
(417, 1, 'created', 'App\\Models\\SupplierPayment', 6, NULL, '{\"id\": 6, \"notes\": \"Pembayaran termin 1 PO #6 PT Megah Peralatan Listrik\", \"amount\": 2000000, \"account_id\": 5, \"created_by\": 1, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0006-20261213.png\", \"payment_date\": \"2026-12-13\", \"payment_number\": \"BYR-202612-0006\", \"purchase_order_id\": 6}', 'Menambahkan Pembayaran Supplier BYR-202612-0006', NULL, '2026-12-13 03:25:00'),
(418, 1, 'created', 'App\\Models\\Journal', 77, NULL, '{\"id\": 77, \"source_id\": 6, \"created_by\": 1, \"description\": \"Pembayaran utang PO-202612-0006 (BYR-202612-0006)\", \"source_type\": \"App\\\\Models\\\\SupplierPayment\", \"journal_date\": \"2026-12-13\", \"template_type\": null, \"journal_number\": \"JU-202612-0076\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0076', NULL, '2026-12-13 03:25:00'),
(419, 1, 'upload_proof', 'App\\Models\\SupplierPayment', 6, '{\"proof_path\": null}', '{\"amount\": 2000000, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0006-20261213.png\"}', 'Upload bukti pembayaran supplier untuk PO-202612-0006', NULL, '2026-12-13 03:25:00'),
(420, 3, 'created', 'App\\Models\\Sale', 51, NULL, '{\"id\": 51, \"status\": \"completed\", \"sale_date\": \"2026-12-13 10:50:00\", \"cashier_id\": 3, \"amount_paid\": 450000, \"invoice_number\": \"INV-202612-0051\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0051', NULL, '2026-12-13 03:50:00'),
(421, 3, 'created', 'App\\Models\\Journal', 78, NULL, '{\"id\": 78, \"source_id\": 51, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0051 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-13\", \"template_type\": null, \"journal_number\": \"JU-202612-0077\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0077', NULL, '2026-12-13 03:50:00'),
(422, 3, 'created', 'App\\Models\\Sale', 52, NULL, '{\"id\": 52, \"status\": \"completed\", \"sale_date\": \"2026-12-13 12:35:00\", \"cashier_id\": 3, \"amount_paid\": 1063000, \"invoice_number\": \"INV-202612-0052\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261213-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0052', NULL, '2026-12-13 05:35:00'),
(423, 3, 'created', 'App\\Models\\Journal', 79, NULL, '{\"id\": 79, \"source_id\": 52, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0052 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-13\", \"template_type\": null, \"journal_number\": \"JU-202612-0078\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0078', NULL, '2026-12-13 05:35:00'),
(424, 2, 'upload_proof', 'App\\Models\\Sale', 52, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0052.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0052', NULL, '2026-12-13 10:15:00'),
(425, 4, 'created', 'App\\Models\\Sale', 53, NULL, '{\"id\": 53, \"status\": \"completed\", \"sale_date\": \"2026-12-13 14:40:00\", \"cashier_id\": 4, \"amount_paid\": 350000, \"invoice_number\": \"INV-202612-0053\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0053', NULL, '2026-12-13 07:40:00'),
(426, 4, 'created', 'App\\Models\\Journal', 80, NULL, '{\"id\": 80, \"source_id\": 53, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0053 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-13\", \"template_type\": null, \"journal_number\": \"JU-202612-0079\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0079', NULL, '2026-12-13 07:40:00'),
(427, 4, 'created', 'App\\Models\\Sale', 54, NULL, '{\"id\": 54, \"status\": \"completed\", \"sale_date\": \"2026-12-13 16:15:00\", \"cashier_id\": 4, \"amount_paid\": 350000, \"invoice_number\": \"INV-202612-0054\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0054', NULL, '2026-12-13 09:15:00'),
(428, 4, 'created', 'App\\Models\\Journal', 81, NULL, '{\"id\": 81, \"source_id\": 54, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0054 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-13\", \"template_type\": null, \"journal_number\": \"JU-202612-0080\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0080', NULL, '2026-12-13 09:15:00'),
(429, 1, 'created', 'App\\Models\\Journal', 82, NULL, '{\"id\": 82, \"source_id\": 39, \"created_by\": 1, \"description\": \"Pelunasan utang awal PT Sinar Kabel Nusantara (INV-OLD-2026-101): Cicilan 1 utang nota lama PT Sinar Kabel Nusantara\", \"source_type\": \"App\\\\Models\\\\OpeningBalanceItem\", \"journal_date\": \"2026-12-14\", \"template_type\": null, \"journal_number\": \"JU-202612-0081\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0081', NULL, '2026-12-14 01:40:00'),
(430, 1, 'settled', 'App\\Models\\OpeningBalanceItem', 39, '{\"paid_amount\": 0}', '{\"paid_amount\": 4500000, \"journal_number\": \"JU-202612-0081\"}', 'Pelunasan utang awal PT Sinar Kabel Nusantara (INV-OLD-2026-101) sebesar Rp 4.500.000', NULL, '2026-12-14 01:40:00'),
(431, 1, 'convert_settlement', 'App\\Models\\PurchaseReturn', 4, '{\"status\": \"pending_replacement\", \"settlement_type\": \"replacement\"}', '{\"status\": \"completed\", \"settlement_type\": \"debt_cut\", \"refund_account_id\": null}', 'Konversi retur RB-202612-0004 dari Tukar Barang ke Potong Utang Supplier', NULL, '2026-12-14 02:30:00'),
(432, 1, 'created', 'App\\Models\\Journal', 83, NULL, '{\"id\": 83, \"source_id\": 4, \"created_by\": 1, \"description\": \"Penyelesaian retur RB-202612-0004 (potong utang) atas PO-202612-0006\", \"source_type\": \"App\\\\Models\\\\PurchaseReturn\", \"journal_date\": \"2026-12-14\", \"template_type\": null, \"journal_number\": \"JU-202612-0082\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0082', NULL, '2026-12-14 02:30:00'),
(433, 1, 'updated', 'App\\Models\\ProductUnit', 3, '{\"selling_price\": \"10500.00\"}', '{\"selling_price\": 11000}', 'Mengubah Satuan Produk #3', NULL, '2026-12-14 03:05:00'),
(434, 1, 'price_changed', 'App\\Models\\Product', 2, '{\"base_selling_price\": 10500}', '{\"base_selling_price\": 11000}', 'Ubah harga jual satuan dasar KBL-NYM-2X25 dari Rp 10.500 menjadi Rp 11.000', NULL, '2026-12-14 03:05:00'),
(435, 1, 'updated', 'App\\Models\\ProductUnit', 4, '{\"selling_price\": \"495000.00\"}', '{\"selling_price\": 520000}', 'Mengubah Satuan Produk #4', NULL, '2026-12-14 03:05:00'),
(436, 1, 'price_changed', 'App\\Models\\Product', 2, '{\"unit_id\": 3, \"selling_price\": 495000}', '{\"unit_id\": 3, \"selling_price\": 520000}', 'Ubah harga jual satuan konversi KBL-NYM-2X25 dari Rp 495.000 menjadi Rp 520.000', NULL, '2026-12-14 03:05:00'),
(437, 3, 'created', 'App\\Models\\Sale', 55, NULL, '{\"id\": 55, \"status\": \"completed\", \"sale_date\": \"2026-12-14 10:45:00\", \"cashier_id\": 3, \"amount_paid\": 550000, \"invoice_number\": \"INV-202612-0055\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0055', NULL, '2026-12-14 03:45:00'),
(438, 3, 'created', 'App\\Models\\Journal', 84, NULL, '{\"id\": 84, \"source_id\": 55, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0055 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-14\", \"template_type\": null, \"journal_number\": \"JU-202612-0083\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0083', NULL, '2026-12-14 03:45:00'),
(439, 3, 'created', 'App\\Models\\Sale', 56, NULL, '{\"id\": 56, \"status\": \"completed\", \"sale_date\": \"2026-12-14 12:25:00\", \"cashier_id\": 3, \"amount_paid\": 1334000, \"invoice_number\": \"INV-202612-0056\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-MDR-20261214-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0056', NULL, '2026-12-14 05:25:00'),
(440, 3, 'created', 'App\\Models\\Journal', 85, NULL, '{\"id\": 85, \"source_id\": 56, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0056 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-14\", \"template_type\": null, \"journal_number\": \"JU-202612-0084\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0084', NULL, '2026-12-14 05:25:00'),
(441, 2, 'upload_proof', 'App\\Models\\Sale', 56, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0056.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0056', NULL, '2026-12-14 10:15:00'),
(442, 4, 'created', 'App\\Models\\Sale', 57, NULL, '{\"id\": 57, \"status\": \"completed\", \"sale_date\": \"2026-12-14 14:30:00\", \"cashier_id\": 4, \"amount_paid\": 200000, \"invoice_number\": \"INV-202612-0057\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0057', NULL, '2026-12-14 07:30:00'),
(443, 4, 'created', 'App\\Models\\Journal', 86, NULL, '{\"id\": 86, \"source_id\": 57, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0057 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-14\", \"template_type\": null, \"journal_number\": \"JU-202612-0085\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0085', NULL, '2026-12-14 07:30:00'),
(444, 4, 'created', 'App\\Models\\Sale', 58, NULL, '{\"id\": 58, \"status\": \"completed\", \"sale_date\": \"2026-12-14 16:00:00\", \"cashier_id\": 4, \"amount_paid\": 572000, \"invoice_number\": \"INV-202612-0058\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261214-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0058', NULL, '2026-12-14 09:00:00'),
(445, 4, 'created', 'App\\Models\\Journal', 87, NULL, '{\"id\": 87, \"source_id\": 58, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0058 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-14\", \"template_type\": null, \"journal_number\": \"JU-202612-0086\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0086', NULL, '2026-12-14 09:00:00'),
(446, 1, 'upload_proof', 'App\\Models\\Sale', 58, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0058.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0058', NULL, '2026-12-14 10:15:00'),
(447, 1, 'created', 'App\\Models\\Journal', 88, NULL, '{\"id\": 88, \"source_id\": null, \"created_by\": 1, \"description\": \"Setoran uang tunai kasir minggu ke-2 ke Bank BCA\", \"source_type\": \"manual\", \"journal_date\": \"2026-12-14\", \"template_type\": \"transfer\", \"journal_number\": \"JU-202612-0087\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0087', NULL, '2026-12-14 09:45:00'),
(448, 1, 'created', 'App\\Models\\PurchaseOrder', 9, NULL, '{\"id\": 9, \"notes\": \"Restok Lampu LED Philips 10W & TrueForce 19W pertengahan Desember\", \"status\": \"open\", \"po_number\": \"PO-202612-0009\", \"created_by\": 1, \"order_date\": \"2026-12-15\", \"supplier_id\": 3}', 'Menambahkan Purchase Order PO-202612-0009', NULL, '2026-12-15 01:25:00'),
(449, 2, 'created', 'App\\Models\\GoodsReceipt', 8, NULL, '{\"id\": 8, \"notes\": \"Penerimaan penuh PO #8 CV Cahaya Lampu Makmur\", \"gr_number\": \"GR-202612-0008\", \"received_by\": 2, \"receipt_date\": \"2026-12-15\", \"purchase_order_id\": 9}', 'Menambahkan Penerimaan Barang (GR) GR-202612-0008', NULL, '2026-12-15 02:40:00'),
(450, 2, 'created', 'App\\Models\\Journal', 89, NULL, '{\"id\": 89, \"source_id\": 8, \"created_by\": 2, \"description\": \"Penerimaan barang GR-202612-0008 atas PO-202612-0009\", \"source_type\": \"App\\\\Models\\\\GoodsReceipt\", \"journal_date\": \"2026-12-15\", \"template_type\": null, \"journal_number\": \"JU-202612-0088\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0088', NULL, '2026-12-15 02:40:00'),
(451, 2, 'updated', 'App\\Models\\PurchaseOrder', 9, '{\"status\": \"open\"}', '{\"status\": \"completed\"}', 'Mengubah Purchase Order PO-202612-0009', NULL, '2026-12-15 02:40:00'),
(452, 1, 'created', 'App\\Models\\SupplierPayment', 7, NULL, '{\"id\": 7, \"notes\": \"Pembayaran DP termin 1 PO #7 PT Sinar Kabel Nusantara\", \"amount\": 1200000, \"account_id\": 5, \"created_by\": 1, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0008-20261215.png\", \"payment_date\": \"2026-12-15\", \"payment_number\": \"BYR-202612-0007\", \"purchase_order_id\": 8}', 'Menambahkan Pembayaran Supplier BYR-202612-0007', NULL, '2026-12-15 03:15:00'),
(453, 1, 'created', 'App\\Models\\Journal', 90, NULL, '{\"id\": 90, \"source_id\": 7, \"created_by\": 1, \"description\": \"Pembayaran utang PO-202612-0008 (BYR-202612-0007)\", \"source_type\": \"App\\\\Models\\\\SupplierPayment\", \"journal_date\": \"2026-12-15\", \"template_type\": null, \"journal_number\": \"JU-202612-0089\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0089', NULL, '2026-12-15 03:15:00'),
(454, 1, 'upload_proof', 'App\\Models\\SupplierPayment', 7, '{\"proof_path\": null}', '{\"amount\": 1200000, \"proof_path\": \"payment-proofs/suppliers/bukti-po-202612-0008-20261215.png\"}', 'Upload bukti pembayaran supplier untuk PO-202612-0008', NULL, '2026-12-15 03:15:00'),
(455, 2, 'created', 'App\\Models\\Journal', 91, NULL, '{\"id\": 91, \"source_id\": 33, \"created_by\": 2, \"description\": \"Write-off stok AKS-ISO-NTO - Isolasi Listrik Nitto Hitam 3/4\\\" (5 Pcs): 5 pcs isolasi Nitto lem kering karena penyimpanan lembab\", \"source_type\": \"App\\\\Models\\\\Product\", \"journal_date\": \"2026-12-15\", \"template_type\": null, \"journal_number\": \"JU-202612-0090\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0090', NULL, '2026-12-15 03:50:00'),
(456, 2, 'write_off', 'App\\Models\\Product', 33, NULL, '{\"reason\": \"5 pcs isolasi Nitto lem kering karena penyimpanan lembab\", \"qty_cut\": 5, \"loss_value\": 34305.89, \"batches_affected\": 1}', 'Write-off stok AKS-ISO-NTO (5 Pcs): 5 pcs isolasi Nitto lem kering karena penyimpanan lembab', NULL, '2026-12-15 03:50:00'),
(457, 3, 'created', 'App\\Models\\Sale', 59, NULL, '{\"id\": 59, \"status\": \"completed\", \"sale_date\": \"2026-12-15 11:20:00\", \"cashier_id\": 3, \"amount_paid\": 450000, \"invoice_number\": \"INV-202612-0059\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0059', NULL, '2026-12-15 04:20:00'),
(458, 3, 'created', 'App\\Models\\Journal', 92, NULL, '{\"id\": 92, \"source_id\": 59, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0059 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-15\", \"template_type\": null, \"journal_number\": \"JU-202612-0091\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0091', NULL, '2026-12-15 04:20:00'),
(459, 3, 'created', 'App\\Models\\Sale', 60, NULL, '{\"id\": 60, \"status\": \"completed\", \"sale_date\": \"2026-12-15 13:05:00\", \"cashier_id\": 3, \"amount_paid\": 768000, \"invoice_number\": \"INV-202612-0060\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261215-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0060', NULL, '2026-12-15 06:05:00'),
(460, 3, 'created', 'App\\Models\\Journal', 93, NULL, '{\"id\": 93, \"source_id\": 60, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0060 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-15\", \"template_type\": null, \"journal_number\": \"JU-202612-0092\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0092', NULL, '2026-12-15 06:05:00'),
(461, 2, 'upload_proof', 'App\\Models\\Sale', 60, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0060.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0060', NULL, '2026-12-15 10:15:00'),
(462, 4, 'created', 'App\\Models\\Sale', 61, NULL, '{\"id\": 61, \"status\": \"completed\", \"sale_date\": \"2026-12-15 14:40:00\", \"cashier_id\": 4, \"amount_paid\": 850000, \"invoice_number\": \"INV-202612-0061\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0061', NULL, '2026-12-15 07:40:00'),
(463, 4, 'created', 'App\\Models\\Journal', 94, NULL, '{\"id\": 94, \"source_id\": 61, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0061 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-15\", \"template_type\": null, \"journal_number\": \"JU-202612-0093\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0093', NULL, '2026-12-15 07:40:00'),
(464, 4, 'created', 'App\\Models\\Sale', 62, NULL, '{\"id\": 62, \"status\": \"completed\", \"sale_date\": \"2026-12-15 16:05:00\", \"cashier_id\": 4, \"amount_paid\": 472000, \"invoice_number\": \"INV-202612-0062\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261215-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0062', NULL, '2026-12-15 09:05:00');
INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `description`, `ip_address`, `created_at`) VALUES
(465, 4, 'created', 'App\\Models\\Journal', 95, NULL, '{\"id\": 95, \"source_id\": 62, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0062 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-15\", \"template_type\": null, \"journal_number\": \"JU-202612-0094\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0094', NULL, '2026-12-15 09:05:00'),
(466, 1, 'upload_proof', 'App\\Models\\Sale', 62, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0062.png\", \"payment_method\": \"qris\"}', 'Upload bukti QRIS untuk INV-202612-0062', NULL, '2026-12-15 10:15:00'),
(467, 1, 'created', 'App\\Models\\Journal', 96, NULL, '{\"id\": 96, \"source_id\": null, \"created_by\": 1, \"description\": \"Uang makan, transport & insentif mingguan kasir & gudang\", \"source_type\": \"manual\", \"journal_date\": \"2026-12-15\", \"template_type\": \"expense\", \"journal_number\": \"JU-202612-0095\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0095', NULL, '2026-12-15 09:45:00'),
(468, 1, 'created', 'App\\Models\\PurchaseOrder', 10, NULL, '{\"id\": 10, \"notes\": \"Restok MCB Schneider 10A & 4A (kenaikan harga batch Desember ke-2)\", \"status\": \"open\", \"po_number\": \"PO-202612-0010\", \"created_by\": 1, \"order_date\": \"2026-12-16\", \"supplier_id\": 2}', 'Menambahkan Purchase Order PO-202612-0010', NULL, '2026-12-16 01:25:00'),
(469, 2, 'created', 'App\\Models\\GoodsReceipt', 9, NULL, '{\"id\": 9, \"notes\": \"Penerimaan penuh PO #9 PT Schneider Elektrik Jateng\", \"gr_number\": \"GR-202612-0009\", \"received_by\": 2, \"receipt_date\": \"2026-12-16\", \"purchase_order_id\": 10}', 'Menambahkan Penerimaan Barang (GR) GR-202612-0009', NULL, '2026-12-16 02:40:00'),
(470, 2, 'created', 'App\\Models\\Journal', 97, NULL, '{\"id\": 97, \"source_id\": 9, \"created_by\": 2, \"description\": \"Penerimaan barang GR-202612-0009 atas PO-202612-0010\", \"source_type\": \"App\\\\Models\\\\GoodsReceipt\", \"journal_date\": \"2026-12-16\", \"template_type\": null, \"journal_number\": \"JU-202612-0096\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0096', NULL, '2026-12-16 02:40:00'),
(471, 2, 'updated', 'App\\Models\\PurchaseOrder', 10, '{\"status\": \"open\"}', '{\"status\": \"completed\"}', 'Mengubah Purchase Order PO-202612-0010', NULL, '2026-12-16 02:40:00'),
(472, 3, 'created', 'App\\Models\\Sale', 63, NULL, '{\"id\": 63, \"status\": \"completed\", \"sale_date\": \"2026-12-16 10:20:00\", \"cashier_id\": 3, \"amount_paid\": 750000, \"invoice_number\": \"INV-202612-0063\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0063', NULL, '2026-12-16 03:20:00'),
(473, 3, 'created', 'App\\Models\\Journal', 98, NULL, '{\"id\": 98, \"source_id\": 63, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0063 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-16\", \"template_type\": null, \"journal_number\": \"JU-202612-0097\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0097', NULL, '2026-12-16 03:20:00'),
(474, 3, 'created', 'App\\Models\\Sale', 64, NULL, '{\"id\": 64, \"status\": \"completed\", \"sale_date\": \"2026-12-16 11:45:00\", \"cashier_id\": 3, \"amount_paid\": 520000, \"invoice_number\": \"INV-202612-0064\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261216-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0064', NULL, '2026-12-16 04:45:00'),
(475, 3, 'created', 'App\\Models\\Journal', 99, NULL, '{\"id\": 99, \"source_id\": 64, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0064 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-16\", \"template_type\": null, \"journal_number\": \"JU-202612-0098\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0098', NULL, '2026-12-16 04:45:00'),
(476, 2, 'upload_proof', 'App\\Models\\Sale', 64, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0064.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0064', NULL, '2026-12-16 10:15:00'),
(477, 4, 'created', 'App\\Models\\Sale', 65, NULL, '{\"id\": 65, \"status\": \"completed\", \"sale_date\": \"2026-12-16 13:15:00\", \"cashier_id\": 4, \"amount_paid\": 550000, \"invoice_number\": \"INV-202612-0065\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0065', NULL, '2026-12-16 06:15:00'),
(478, 4, 'created', 'App\\Models\\Journal', 100, NULL, '{\"id\": 100, \"source_id\": 65, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0065 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-16\", \"template_type\": null, \"journal_number\": \"JU-202612-0099\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0099', NULL, '2026-12-16 06:15:00'),
(479, 1, 'created', 'App\\Models\\Journal', 101, NULL, '{\"id\": 101, \"source_id\": 65, \"created_by\": 1, \"description\": \"Batal penjualan INV-202612-0065: Kasir salah input jumlah MCB 10A, diganti transaksi baru\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-16\", \"template_type\": null, \"journal_number\": \"JU-202612-0100\", \"reversal_of_id\": 100}', 'Menambahkan Jurnal Umum JU-202612-0100', NULL, '2026-12-16 06:50:00'),
(480, 1, 'voided', 'App\\Models\\Sale', 65, '{\"status\": \"completed\"}', '{\"status\": \"void\", \"void_reason\": \"Kasir salah input jumlah MCB 10A, diganti transaksi baru\"}', 'Void penjualan INV-202612-0065: Kasir salah input jumlah MCB 10A, diganti transaksi baru', NULL, '2026-12-16 06:50:00'),
(481, 4, 'created', 'App\\Models\\Sale', 66, NULL, '{\"id\": 66, \"status\": \"completed\", \"sale_date\": \"2026-12-16 14:40:00\", \"cashier_id\": 4, \"amount_paid\": 1345000, \"invoice_number\": \"INV-202612-0066\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261216-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0066', NULL, '2026-12-16 07:40:00'),
(482, 4, 'created', 'App\\Models\\Journal', 102, NULL, '{\"id\": 102, \"source_id\": 66, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0066 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-16\", \"template_type\": null, \"journal_number\": \"JU-202612-0101\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0101', NULL, '2026-12-16 07:40:00'),
(483, 4, 'created', 'App\\Models\\Sale', 67, NULL, '{\"id\": 67, \"status\": \"completed\", \"sale_date\": \"2026-12-16 16:10:00\", \"cashier_id\": 4, \"amount_paid\": 500000, \"invoice_number\": \"INV-202612-0067\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0067', NULL, '2026-12-16 09:10:00'),
(484, 4, 'created', 'App\\Models\\Journal', 103, NULL, '{\"id\": 103, \"source_id\": 67, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0067 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-16\", \"template_type\": null, \"journal_number\": \"JU-202612-0102\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0102', NULL, '2026-12-16 09:10:00'),
(485, 1, 'created', 'App\\Models\\PurchaseOrder', 11, NULL, '{\"id\": 11, \"notes\": \"Restok saklar ganda Broco & steker arde (pengiriman bertahap)\", \"status\": \"open\", \"po_number\": \"PO-202612-0011\", \"created_by\": 1, \"order_date\": \"2026-12-17\", \"supplier_id\": 4}', 'Menambahkan Purchase Order PO-202612-0011', NULL, '2026-12-17 01:30:00'),
(486, 2, 'created', 'App\\Models\\GoodsReceipt', 10, NULL, '{\"id\": 10, \"notes\": \"Penerimaan parsial PO #10: 1 box saklar ganda pecah ditolak saat QC\", \"gr_number\": \"GR-202612-0010\", \"received_by\": 2, \"receipt_date\": \"2026-12-17\", \"purchase_order_id\": 11}', 'Menambahkan Penerimaan Barang (GR) GR-202612-0010', NULL, '2026-12-17 02:50:00'),
(487, 2, 'created', 'App\\Models\\Journal', 104, NULL, '{\"id\": 104, \"source_id\": 10, \"created_by\": 2, \"description\": \"Penerimaan barang GR-202612-0010 atas PO-202612-0011\", \"source_type\": \"App\\\\Models\\\\GoodsReceipt\", \"journal_date\": \"2026-12-17\", \"template_type\": null, \"journal_number\": \"JU-202612-0103\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0103', NULL, '2026-12-17 02:50:00'),
(488, 2, 'updated', 'App\\Models\\PurchaseOrder', 11, '{\"status\": \"open\"}', '{\"status\": \"partial\"}', 'Mengubah Purchase Order PO-202612-0011', NULL, '2026-12-17 02:50:00'),
(489, 2, 'created', 'App\\Models\\PurchaseReturn', 5, NULL, '{\"id\": 5, \"reason\": \"5 pcs MCB 4A tuas pengaman seret, menunggu pengiriman barang pengganti 1:1\", \"status\": \"pending_replacement\", \"created_by\": 2, \"return_date\": \"2026-12-17\", \"return_number\": \"RB-202612-0005\", \"settlement_type\": \"replacement\", \"goods_receipt_id\": 9, \"purchase_order_id\": 10, \"refund_account_id\": null}', 'Menambahkan Retur Pembelian RB-202612-0005', NULL, '2026-12-17 03:30:00'),
(490, 3, 'created', 'App\\Models\\Sale', 68, NULL, '{\"id\": 68, \"status\": \"completed\", \"sale_date\": \"2026-12-17 11:15:00\", \"cashier_id\": 3, \"amount_paid\": 500000, \"invoice_number\": \"INV-202612-0068\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0068', NULL, '2026-12-17 04:15:00'),
(491, 3, 'created', 'App\\Models\\Journal', 105, NULL, '{\"id\": 105, \"source_id\": 68, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0068 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-17\", \"template_type\": null, \"journal_number\": \"JU-202612-0104\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0104', NULL, '2026-12-17 04:15:00'),
(492, 3, 'created', 'App\\Models\\Sale', 69, NULL, '{\"id\": 69, \"status\": \"completed\", \"sale_date\": \"2026-12-17 12:55:00\", \"cashier_id\": 3, \"amount_paid\": 843000, \"invoice_number\": \"INV-202612-0069\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BRI-20261217-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0069', NULL, '2026-12-17 05:55:00'),
(493, 3, 'created', 'App\\Models\\Journal', 106, NULL, '{\"id\": 106, \"source_id\": 69, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0069 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-17\", \"template_type\": null, \"journal_number\": \"JU-202612-0105\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0105', NULL, '2026-12-17 05:55:00'),
(494, 2, 'upload_proof', 'App\\Models\\Sale', 69, '{\"payment_proof\": null}', '{\"payment_proof\": \"payment-proofs/sales/INV-202612-0069.png\", \"payment_method\": \"transfer\"}', 'Upload bukti Transfer Bank untuk INV-202612-0069', NULL, '2026-12-17 10:15:00'),
(495, 4, 'created', 'App\\Models\\Sale', 70, NULL, '{\"id\": 70, \"status\": \"completed\", \"sale_date\": \"2026-12-17 14:35:00\", \"cashier_id\": 4, \"amount_paid\": 850000, \"invoice_number\": \"INV-202612-0070\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0070', NULL, '2026-12-17 07:35:00'),
(496, 4, 'created', 'App\\Models\\Journal', 107, NULL, '{\"id\": 107, \"source_id\": 70, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0070 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-17\", \"template_type\": null, \"journal_number\": \"JU-202612-0106\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0106', NULL, '2026-12-17 07:35:00'),
(497, 4, 'created', 'App\\Models\\Sale', 71, NULL, '{\"id\": 71, \"status\": \"completed\", \"sale_date\": \"2026-12-17 16:00:00\", \"cashier_id\": 4, \"amount_paid\": 444000, \"invoice_number\": \"INV-202612-0071\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261217-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0071', NULL, '2026-12-17 09:00:00'),
(498, 4, 'created', 'App\\Models\\Journal', 108, NULL, '{\"id\": 108, \"source_id\": 71, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0071 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-17\", \"template_type\": null, \"journal_number\": \"JU-202612-0107\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0107', NULL, '2026-12-17 09:00:00'),
(499, 1, 'created', 'App\\Models\\Journal', 109, NULL, '{\"id\": 109, \"source_id\": null, \"created_by\": 1, \"description\": \"Pengambilan prive pemilik toko Desember 2026\", \"source_type\": \"manual\", \"journal_date\": \"2026-12-17\", \"template_type\": \"drawing\", \"journal_number\": \"JU-202612-0108\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0108', NULL, '2026-12-17 09:45:00'),
(500, 3, 'created', 'App\\Models\\Sale', 72, NULL, '{\"id\": 72, \"status\": \"completed\", \"sale_date\": \"2026-12-18 09:30:00\", \"cashier_id\": 3, \"amount_paid\": 450000, \"invoice_number\": \"INV-202612-0072\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0072', NULL, '2026-12-18 02:30:00'),
(501, 3, 'created', 'App\\Models\\Journal', 110, NULL, '{\"id\": 110, \"source_id\": 72, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0072 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-18\", \"template_type\": null, \"journal_number\": \"JU-202612-0109\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0109', NULL, '2026-12-18 02:30:00'),
(502, 3, 'created', 'App\\Models\\Sale', 73, NULL, '{\"id\": 73, \"status\": \"completed\", \"sale_date\": \"2026-12-18 11:35:00\", \"cashier_id\": 3, \"amount_paid\": 912000, \"invoice_number\": \"INV-202612-0073\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261218-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0073', NULL, '2026-12-18 04:35:00'),
(503, 3, 'created', 'App\\Models\\Journal', 111, NULL, '{\"id\": 111, \"source_id\": 73, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0073 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-18\", \"template_type\": null, \"journal_number\": \"JU-202612-0110\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0110', NULL, '2026-12-18 04:35:00'),
(504, 4, 'created', 'App\\Models\\Sale', 74, NULL, '{\"id\": 74, \"status\": \"completed\", \"sale_date\": \"2026-12-18 14:15:00\", \"cashier_id\": 4, \"amount_paid\": 1050000, \"invoice_number\": \"INV-202612-0074\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0074', NULL, '2026-12-18 07:15:00'),
(505, 4, 'created', 'App\\Models\\Journal', 112, NULL, '{\"id\": 112, \"source_id\": 74, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0074 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-18\", \"template_type\": null, \"journal_number\": \"JU-202612-0111\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0111', NULL, '2026-12-18 07:15:00'),
(506, 4, 'created', 'App\\Models\\Sale', 75, NULL, '{\"id\": 75, \"status\": \"completed\", \"sale_date\": \"2026-12-18 16:00:00\", \"cashier_id\": 4, \"amount_paid\": 379500, \"invoice_number\": \"INV-202612-0075\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261218-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0075', NULL, '2026-12-18 09:00:00'),
(507, 4, 'created', 'App\\Models\\Journal', 113, NULL, '{\"id\": 113, \"source_id\": 75, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0075 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-18\", \"template_type\": null, \"journal_number\": \"JU-202612-0112\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0112', NULL, '2026-12-18 09:00:00'),
(508, 1, 'created', 'App\\Models\\Journal', 114, NULL, '{\"id\": 114, \"source_id\": null, \"created_by\": 1, \"description\": \"Gaji pokok & tunjangan staf kasir dan gudang Desember 2026\", \"source_type\": \"manual\", \"journal_date\": \"2026-12-18\", \"template_type\": \"expense\", \"journal_number\": \"JU-202612-0113\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0113', NULL, '2026-12-18 09:50:00'),
(509, 1, 'created', 'App\\Models\\PurchaseOrder', 12, NULL, '{\"id\": 12, \"notes\": \"Restok barang stok menipis: lampu sorot 50W & exhaust fan Maspion\", \"status\": \"open\", \"po_number\": \"PO-202612-0012\", \"created_by\": 1, \"order_date\": \"2026-12-19\", \"supplier_id\": 6}', 'Menambahkan Purchase Order PO-202612-0012', NULL, '2026-12-18 18:01:19'),
(510, 3, 'created', 'App\\Models\\Sale', 76, NULL, '{\"id\": 76, \"status\": \"completed\", \"sale_date\": \"2026-12-19 01:13:19\", \"cashier_id\": 3, \"amount_paid\": 600000, \"invoice_number\": \"INV-202612-0076\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0076', NULL, '2026-12-18 18:13:19'),
(511, 3, 'created', 'App\\Models\\Journal', 115, NULL, '{\"id\": 115, \"source_id\": 76, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0076 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-19\", \"template_type\": null, \"journal_number\": \"JU-202612-0114\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0114', NULL, '2026-12-18 18:13:19'),
(512, 3, 'created', 'App\\Models\\Sale', 77, NULL, '{\"id\": 77, \"status\": \"completed\", \"sale_date\": \"2026-12-19 01:25:19\", \"cashier_id\": 3, \"amount_paid\": 886000, \"invoice_number\": \"INV-202612-0077\", \"payment_method\": \"qris\", \"payment_reference\": \"QRIS-20261219-01\"}', 'Menambahkan Penjualan (POS) INV-202612-0077', NULL, '2026-12-18 18:25:19'),
(513, 3, 'created', 'App\\Models\\Journal', 116, NULL, '{\"id\": 116, \"source_id\": 77, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0077 (QRIS)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-19\", \"template_type\": null, \"journal_number\": \"JU-202612-0115\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0115', NULL, '2026-12-18 18:25:19'),
(514, 3, 'created', 'App\\Models\\Sale', 78, NULL, '{\"id\": 78, \"status\": \"completed\", \"sale_date\": \"2026-12-19 01:37:19\", \"cashier_id\": 3, \"amount_paid\": 300000, \"invoice_number\": \"INV-202612-0078\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0078', NULL, '2026-12-18 18:37:19'),
(515, 3, 'created', 'App\\Models\\Journal', 117, NULL, '{\"id\": 117, \"source_id\": 78, \"created_by\": 3, \"description\": \"Penjualan INV-202612-0078 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-19\", \"template_type\": null, \"journal_number\": \"JU-202612-0116\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0116', NULL, '2026-12-18 18:37:19'),
(516, 4, 'created', 'App\\Models\\Sale', 79, NULL, '{\"id\": 79, \"status\": \"completed\", \"sale_date\": \"2026-12-19 01:49:19\", \"cashier_id\": 4, \"amount_paid\": 896500, \"invoice_number\": \"INV-202612-0079\", \"payment_method\": \"transfer\", \"payment_reference\": \"TRF-BCA-20261219-02\"}', 'Menambahkan Penjualan (POS) INV-202612-0079', NULL, '2026-12-18 18:49:19'),
(517, 4, 'created', 'App\\Models\\Journal', 118, NULL, '{\"id\": 118, \"source_id\": 79, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0079 (Transfer Bank)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-19\", \"template_type\": null, \"journal_number\": \"JU-202612-0117\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0117', NULL, '2026-12-18 18:49:19'),
(518, 4, 'created', 'App\\Models\\Sale', 80, NULL, '{\"id\": 80, \"status\": \"completed\", \"sale_date\": \"2026-12-19 02:01:19\", \"cashier_id\": 4, \"amount_paid\": 600000, \"invoice_number\": \"INV-202612-0080\", \"payment_method\": \"cash\", \"payment_reference\": null}', 'Menambahkan Penjualan (POS) INV-202612-0080', NULL, '2026-12-18 19:01:19'),
(519, 4, 'created', 'App\\Models\\Journal', 119, NULL, '{\"id\": 119, \"source_id\": 80, \"created_by\": 4, \"description\": \"Penjualan INV-202612-0080 (Tunai)\", \"source_type\": \"App\\\\Models\\\\Sale\", \"journal_date\": \"2026-12-19\", \"template_type\": null, \"journal_number\": \"JU-202612-0118\", \"reversal_of_id\": null}', 'Menambahkan Jurnal Umum JU-202612-0118', NULL, '2026-12-18 19:01:19');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `document_sequences`
--

CREATE TABLE `document_sequences` (
  `id` bigint UNSIGNED NOT NULL,
  `prefix` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `period` varchar(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_number` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_sequences`
--

INSERT INTO `document_sequences` (`id`, `prefix`, `period`, `last_number`, `created_at`, `updated_at`) VALUES
(1, 'OB', '202611', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(2, 'PO', '202612', 12, '2026-12-01 01:20:00', '2026-12-18 18:01:19'),
(3, 'GR', '202612', 10, '2026-12-01 03:00:00', '2026-12-17 02:50:00'),
(4, 'JU', '202612', 118, '2026-12-01 03:00:00', '2026-12-18 19:01:19'),
(5, 'INV', '202612', 80, '2026-12-01 02:30:00', '2026-12-18 19:01:19'),
(14, 'RB', '202612', 5, '2026-12-02 02:45:00', '2026-12-17 03:30:00'),
(28, 'BYR', '202612', 7, '2026-12-03 03:30:00', '2026-12-15 03:15:00');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `goods_receipts`
--

CREATE TABLE `goods_receipts` (
  `id` bigint UNSIGNED NOT NULL,
  `gr_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purchase_order_id` bigint UNSIGNED NOT NULL,
  `receipt_date` date NOT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `received_by` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `goods_receipts`
--

INSERT INTO `goods_receipts` (`id`, `gr_number`, `purchase_order_id`, `receipt_date`, `notes`, `received_by`, `created_at`, `updated_at`) VALUES
(1, 'GR-202612-0001', 1, '2026-12-01', 'Penerimaan penuh PO #1 CV Cahaya Lampu Makmur', 2, '2026-12-01 03:00:00', '2026-12-01 03:00:00'),
(2, 'GR-202612-0002', 2, '2026-12-03', 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara', 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(3, 'GR-202612-0003', 3, '2026-12-05', 'Penerimaan penuh PO #3 PT Schneider Elektrik Jateng', 2, '2026-12-05 02:50:00', '2026-12-05 02:50:00'),
(4, 'GR-202612-0004', 4, '2026-12-07', 'Penerimaan penuh PO #4 UD Broco & Uticon Sentosa', 2, '2026-12-07 02:45:00', '2026-12-07 02:45:00'),
(5, 'GR-202612-0005', 5, '2026-12-09', 'Penerimaan penuh PO #5 CV Bintang Instalasi Teknik', 2, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(6, 'GR-202612-0006', 6, '2026-12-11', 'Penerimaan penuh PO #6 PT Megah Peralatan Listrik', 2, '2026-12-11 02:40:00', '2026-12-11 02:40:00'),
(7, 'GR-202612-0007', 8, '2026-12-13', 'Penerimaan penuh PO #7 PT Sinar Kabel Nusantara', 2, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(8, 'GR-202612-0008', 9, '2026-12-15', 'Penerimaan penuh PO #8 CV Cahaya Lampu Makmur', 2, '2026-12-15 02:40:00', '2026-12-15 02:40:00'),
(9, 'GR-202612-0009', 10, '2026-12-16', 'Penerimaan penuh PO #9 PT Schneider Elektrik Jateng', 2, '2026-12-16 02:40:00', '2026-12-16 02:40:00'),
(10, 'GR-202612-0010', 11, '2026-12-17', 'Penerimaan parsial PO #10: 1 box saklar ganda pecah ditolak saat QC', 2, '2026-12-17 02:50:00', '2026-12-17 02:50:00');

-- --------------------------------------------------------

--
-- Table structure for table `goods_receipt_items`
--

CREATE TABLE `goods_receipt_items` (
  `id` bigint UNSIGNED NOT NULL,
  `goods_receipt_id` bigint UNSIGNED NOT NULL,
  `purchase_order_item_id` bigint UNSIGNED NOT NULL,
  `qty_received` decimal(15,4) NOT NULL,
  `qty_rejected` decimal(15,4) NOT NULL DEFAULT '0.0000',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `goods_receipt_items`
--

INSERT INTO `goods_receipt_items` (`id`, `goods_receipt_id`, `purchase_order_item_id`, `qty_received`, `qty_rejected`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 6.0000, 0.0000, '2026-12-01 03:00:00', '2026-12-01 03:00:00'),
(2, 1, 2, 5.0000, 0.0000, '2026-12-01 03:00:00', '2026-12-01 03:00:00'),
(3, 1, 3, 4.0000, 0.0000, '2026-12-01 03:00:00', '2026-12-01 03:00:00'),
(4, 2, 4, 5.0000, 0.0000, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(5, 2, 5, 4.0000, 0.0000, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(6, 2, 6, 3.0000, 0.0000, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(7, 3, 7, 5.0000, 0.0000, '2026-12-05 02:50:00', '2026-12-05 02:50:00'),
(8, 3, 8, 4.0000, 0.0000, '2026-12-05 02:50:00', '2026-12-05 02:50:00'),
(9, 3, 9, 3.0000, 0.0000, '2026-12-05 02:50:00', '2026-12-05 02:50:00'),
(10, 4, 10, 6.0000, 0.0000, '2026-12-07 02:45:00', '2026-12-07 02:45:00'),
(11, 4, 11, 6.0000, 0.0000, '2026-12-07 02:45:00', '2026-12-07 02:45:00'),
(12, 4, 12, 3.0000, 0.0000, '2026-12-07 02:45:00', '2026-12-07 02:45:00'),
(13, 5, 13, 8.0000, 0.0000, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(14, 5, 14, 4.0000, 0.0000, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(15, 5, 15, 5.0000, 0.0000, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(16, 5, 16, 3.0000, 0.0000, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(17, 6, 17, 4.0000, 0.0000, '2026-12-11 02:40:00', '2026-12-11 02:40:00'),
(18, 6, 18, 3.0000, 0.0000, '2026-12-11 02:40:00', '2026-12-11 02:40:00'),
(19, 6, 19, 3.0000, 0.0000, '2026-12-11 02:40:00', '2026-12-11 02:40:00'),
(20, 7, 21, 4.0000, 0.0000, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(21, 7, 22, 3.0000, 0.0000, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(22, 8, 23, 5.0000, 0.0000, '2026-12-15 02:40:00', '2026-12-15 02:40:00'),
(23, 8, 24, 3.0000, 0.0000, '2026-12-15 02:40:00', '2026-12-15 02:40:00'),
(24, 9, 25, 4.0000, 0.0000, '2026-12-16 02:40:00', '2026-12-16 02:40:00'),
(25, 9, 26, 3.0000, 0.0000, '2026-12-16 02:40:00', '2026-12-16 02:40:00'),
(26, 10, 27, 4.0000, 1.0000, '2026-12-17 02:50:00', '2026-12-17 02:50:00'),
(27, 10, 28, 2.0000, 0.0000, '2026-12-17 02:50:00', '2026-12-17 02:50:00');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `journals`
--

CREATE TABLE `journals` (
  `id` bigint UNSIGNED NOT NULL,
  `journal_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `journal_date` date NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint UNSIGNED DEFAULT NULL,
  `reversal_of_id` bigint UNSIGNED DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `journals`
--

INSERT INTO `journals` (`id`, `journal_number`, `journal_date`, `description`, `template_type`, `source_type`, `source_id`, `reversal_of_id`, `created_by`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 'OB-202611-0001', '2026-11-30', 'Saldo Awal Sistem per 2026-11-30', NULL, 'opening_balance', NULL, NULL, 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', NULL),
(2, 'JU-202612-0001', '2026-12-01', 'Penerimaan barang GR-202612-0001 atas PO-202612-0001', NULL, 'App\\Models\\GoodsReceipt', 1, NULL, 2, '2026-12-01 03:00:00', '2026-12-01 03:00:00', NULL),
(3, 'JU-202612-0002', '2026-12-01', 'Penjualan INV-202612-0001 (Tunai)', NULL, 'App\\Models\\Sale', 1, NULL, 3, '2026-12-01 02:30:00', '2026-12-01 02:30:00', NULL),
(4, 'JU-202612-0003', '2026-12-01', 'Penjualan INV-202612-0002 (Transfer Bank)', NULL, 'App\\Models\\Sale', 2, NULL, 3, '2026-12-01 04:20:00', '2026-12-01 04:20:00', NULL),
(5, 'JU-202612-0004', '2026-12-01', 'Penjualan INV-202612-0003 (Tunai)', NULL, 'App\\Models\\Sale', 3, NULL, 4, '2026-12-01 07:10:00', '2026-12-01 07:10:00', NULL),
(6, 'JU-202612-0005', '2026-12-01', 'Penjualan INV-202612-0004 (QRIS)', NULL, 'App\\Models\\Sale', 4, NULL, 4, '2026-12-01 09:05:00', '2026-12-01 09:05:00', NULL),
(7, 'JU-202612-0006', '2026-12-02', 'Pelunasan utang awal CV Cahaya Lampu Makmur (INV-OLD-2026-112): Pelunasan penuh utang nota lama CV Cahaya Lampu', NULL, 'App\\Models\\OpeningBalanceItem', 41, NULL, 1, '2026-12-02 01:40:00', '2026-12-02 01:40:00', NULL),
(8, 'JU-202612-0007', '2026-12-02', 'Retur pembelian (potong utang) RB-202612-0001 atas PO-202612-0001', NULL, 'App\\Models\\PurchaseReturn', 1, NULL, 2, '2026-12-02 02:45:00', '2026-12-02 02:45:00', NULL),
(9, 'JU-202612-0008', '2026-12-02', 'Penjualan INV-202612-0005 (Tunai)', NULL, 'App\\Models\\Sale', 5, NULL, 3, '2026-12-02 02:50:00', '2026-12-02 02:50:00', NULL),
(10, 'JU-202612-0009', '2026-12-02', 'Penjualan INV-202612-0006 (Transfer Bank)', NULL, 'App\\Models\\Sale', 6, NULL, 3, '2026-12-02 04:45:00', '2026-12-02 04:45:00', NULL),
(11, 'JU-202612-0010', '2026-12-02', 'Penjualan INV-202612-0007 (Tunai)', NULL, 'App\\Models\\Sale', 7, NULL, 4, '2026-12-02 07:20:00', '2026-12-02 07:20:00', NULL),
(12, 'JU-202612-0011', '2026-12-02', 'Penjualan INV-202612-0008 (QRIS)', NULL, 'App\\Models\\Sale', 8, NULL, 4, '2026-12-02 09:00:00', '2026-12-02 09:00:00', NULL),
(13, 'JU-202612-0012', '2026-12-02', 'Tagihan listrik, air & internet ruko Desember 2026', 'expense', 'manual', NULL, NULL, 1, '2026-12-02 09:45:00', '2026-12-02 09:45:00', NULL),
(14, 'JU-202612-0013', '2026-12-03', 'Penerimaan barang GR-202612-0002 atas PO-202612-0002', NULL, 'App\\Models\\GoodsReceipt', 2, NULL, 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00', NULL),
(15, 'JU-202612-0014', '2026-12-03', 'Pembayaran utang PO-202612-0001 (BYR-202612-0001)', NULL, 'App\\Models\\SupplierPayment', 1, NULL, 1, '2026-12-03 03:30:00', '2026-12-03 03:30:00', NULL),
(16, 'JU-202612-0015', '2026-12-03', 'Penjualan INV-202612-0009 (Tunai)', NULL, 'App\\Models\\Sale', 9, NULL, 3, '2026-12-03 02:40:00', '2026-12-03 02:40:00', NULL),
(17, 'JU-202612-0016', '2026-12-03', 'Penjualan INV-202612-0010 (Transfer Bank)', NULL, 'App\\Models\\Sale', 10, NULL, 3, '2026-12-03 04:15:00', '2026-12-03 04:15:00', NULL),
(18, 'JU-202612-0017', '2026-12-03', 'Penjualan INV-202612-0011 (Tunai)', NULL, 'App\\Models\\Sale', 11, NULL, 4, '2026-12-03 06:10:00', '2026-12-03 06:10:00', NULL),
(19, 'JU-202612-0018', '2026-12-03', 'Batal penjualan INV-202612-0011: Pelanggan salah spesifikasi ampere MCB, nota dibatalkan', NULL, 'App\\Models\\Sale', 11, 18, 1, '2026-12-03 06:40:00', '2026-12-03 06:40:00', NULL),
(20, 'JU-202612-0019', '2026-12-03', 'Penjualan INV-202612-0012 (QRIS)', NULL, 'App\\Models\\Sale', 12, NULL, 4, '2026-12-03 07:40:00', '2026-12-03 07:40:00', NULL),
(21, 'JU-202612-0020', '2026-12-03', 'Penjualan INV-202612-0013 (Tunai)', NULL, 'App\\Models\\Sale', 13, NULL, 4, '2026-12-03 09:15:00', '2026-12-03 09:15:00', NULL),
(22, 'JU-202612-0021', '2026-12-04', 'Setoran tambahan modal kerja akhir tahun dari pemilik toko', 'capital', 'manual', NULL, NULL, 1, '2026-12-04 01:45:00', '2026-12-04 01:45:00', NULL),
(23, 'JU-202612-0022', '2026-12-04', 'Penjualan INV-202612-0014 (Tunai)', NULL, 'App\\Models\\Sale', 14, NULL, 3, '2026-12-04 02:30:00', '2026-12-04 02:30:00', NULL),
(24, 'JU-202612-0023', '2026-12-04', 'Penjualan INV-202612-0015 (Transfer Bank)', NULL, 'App\\Models\\Sale', 15, NULL, 3, '2026-12-04 04:30:00', '2026-12-04 04:30:00', NULL),
(25, 'JU-202612-0024', '2026-12-04', 'Penjualan INV-202612-0016 (Tunai)', NULL, 'App\\Models\\Sale', 16, NULL, 4, '2026-12-04 07:15:00', '2026-12-04 07:15:00', NULL),
(26, 'JU-202612-0025', '2026-12-04', 'Penjualan INV-202612-0017 (QRIS)', NULL, 'App\\Models\\Sale', 17, NULL, 4, '2026-12-04 09:00:00', '2026-12-04 09:00:00', NULL),
(27, 'JU-202612-0026', '2026-12-05', 'Penerimaan barang GR-202612-0003 atas PO-202612-0003', NULL, 'App\\Models\\GoodsReceipt', 3, NULL, 2, '2026-12-05 02:50:00', '2026-12-05 02:50:00', NULL),
(28, 'JU-202612-0027', '2026-12-05', 'Pembayaran utang PO-202612-0002 (BYR-202612-0002)', NULL, 'App\\Models\\SupplierPayment', 2, NULL, 1, '2026-12-05 03:45:00', '2026-12-05 03:45:00', NULL),
(29, 'JU-202612-0028', '2026-12-05', 'Penjualan INV-202612-0018 (Tunai)', NULL, 'App\\Models\\Sale', 18, NULL, 3, '2026-12-05 04:10:00', '2026-12-05 04:10:00', NULL),
(30, 'JU-202612-0029', '2026-12-05', 'Penjualan INV-202612-0019 (Transfer Bank)', NULL, 'App\\Models\\Sale', 19, NULL, 3, '2026-12-05 05:30:00', '2026-12-05 05:30:00', NULL),
(31, 'JU-202612-0030', '2026-12-05', 'Penjualan INV-202612-0020 (Tunai)', NULL, 'App\\Models\\Sale', 20, NULL, 4, '2026-12-05 07:50:00', '2026-12-05 07:50:00', NULL),
(32, 'JU-202612-0031', '2026-12-05', 'Penjualan INV-202612-0021 (QRIS)', NULL, 'App\\Models\\Sale', 21, NULL, 4, '2026-12-05 09:20:00', '2026-12-05 09:20:00', NULL),
(33, 'JU-202612-0032', '2026-12-06', 'Write-off stok LMP-LED-12W - Lampu LED Philips MyCare 12W Putih (4 Pcs): 4 pcs lampu LED Philips 12W pecah saat penataan rak display', NULL, 'App\\Models\\Product', 9, NULL, 2, '2026-12-06 02:00:00', '2026-12-06 02:00:00', NULL),
(34, 'JU-202612-0033', '2026-12-06', 'Penjualan INV-202612-0022 (Tunai)', NULL, 'App\\Models\\Sale', 22, NULL, 3, '2026-12-06 02:45:00', '2026-12-06 02:45:00', NULL),
(35, 'JU-202612-0034', '2026-12-06', 'Penjualan INV-202612-0023 (Transfer Bank)', NULL, 'App\\Models\\Sale', 23, NULL, 3, '2026-12-06 04:30:00', '2026-12-06 04:30:00', NULL),
(36, 'JU-202612-0035', '2026-12-06', 'Penjualan INV-202612-0024 (Tunai)', NULL, 'App\\Models\\Sale', 24, NULL, 4, '2026-12-06 07:05:00', '2026-12-06 07:05:00', NULL),
(37, 'JU-202612-0036', '2026-12-06', 'Penjualan INV-202612-0025 (Tunai)', NULL, 'App\\Models\\Sale', 25, NULL, 4, '2026-12-06 08:50:00', '2026-12-06 08:50:00', NULL),
(38, 'JU-202612-0037', '2026-12-06', 'Pembelian ATK, kertas struk thermal & perlengkapan packing', 'expense', 'manual', NULL, NULL, 1, '2026-12-06 09:40:00', '2026-12-06 09:40:00', NULL),
(39, 'JU-202612-0038', '2026-12-07', 'Penerimaan barang GR-202612-0004 atas PO-202612-0004', NULL, 'App\\Models\\GoodsReceipt', 4, NULL, 2, '2026-12-07 02:45:00', '2026-12-07 02:45:00', NULL),
(40, 'JU-202612-0039', '2026-12-07', 'Pembayaran utang PO-202612-0003 (BYR-202612-0003)', NULL, 'App\\Models\\SupplierPayment', 3, NULL, 1, '2026-12-07 03:30:00', '2026-12-07 03:30:00', NULL),
(41, 'JU-202612-0040', '2026-12-07', 'Penjualan INV-202612-0026 (Tunai)', NULL, 'App\\Models\\Sale', 26, NULL, 3, '2026-12-07 04:05:00', '2026-12-07 04:05:00', NULL),
(42, 'JU-202612-0041', '2026-12-07', 'Penjualan INV-202612-0027 (Transfer Bank)', NULL, 'App\\Models\\Sale', 27, NULL, 3, '2026-12-07 05:40:00', '2026-12-07 05:40:00', NULL),
(43, 'JU-202612-0042', '2026-12-07', 'Penjualan INV-202612-0028 (Tunai)', NULL, 'App\\Models\\Sale', 28, NULL, 4, '2026-12-07 07:25:00', '2026-12-07 07:25:00', NULL),
(44, 'JU-202612-0043', '2026-12-07', 'Penjualan INV-202612-0029 (QRIS)', NULL, 'App\\Models\\Sale', 29, NULL, 4, '2026-12-07 08:55:00', '2026-12-07 08:55:00', NULL),
(45, 'JU-202612-0044', '2026-12-07', 'Setoran uang tunai kasir minggu ke-1 ke Bank BCA', 'transfer', 'manual', NULL, NULL, 1, '2026-12-07 09:45:00', '2026-12-07 09:45:00', NULL),
(46, 'JU-202612-0045', '2026-12-08', 'Pelunasan utang awal UD Broco & Uticon Sentosa (INV-OLD-2026-115): Pelunasan penuh utang nota lama UD Broco & Uticon', NULL, 'App\\Models\\OpeningBalanceItem', 42, NULL, 1, '2026-12-08 01:40:00', '2026-12-08 01:40:00', NULL),
(47, 'JU-202612-0046', '2026-12-08', 'Retur pembelian (refund dana) RB-202612-0002 atas PO-202612-0003', NULL, 'App\\Models\\PurchaseReturn', 2, NULL, 1, '2026-12-08 02:20:00', '2026-12-08 02:20:00', NULL),
(48, 'JU-202612-0047', '2026-12-08', 'Penjualan INV-202612-0030 (Tunai)', NULL, 'App\\Models\\Sale', 30, NULL, 3, '2026-12-08 04:15:00', '2026-12-08 04:15:00', NULL),
(49, 'JU-202612-0048', '2026-12-08', 'Penjualan INV-202612-0031 (Transfer Bank)', NULL, 'App\\Models\\Sale', 31, NULL, 3, '2026-12-08 05:50:00', '2026-12-08 05:50:00', NULL),
(50, 'JU-202612-0049', '2026-12-08', 'Penjualan INV-202612-0032 (Tunai)', NULL, 'App\\Models\\Sale', 32, NULL, 4, '2026-12-08 07:30:00', '2026-12-08 07:30:00', NULL),
(51, 'JU-202612-0050', '2026-12-08', 'Penjualan INV-202612-0033 (Tunai)', NULL, 'App\\Models\\Sale', 33, NULL, 4, '2026-12-08 09:10:00', '2026-12-08 09:10:00', NULL),
(52, 'JU-202612-0051', '2026-12-09', 'Penerimaan barang GR-202612-0005 atas PO-202612-0005', NULL, 'App\\Models\\GoodsReceipt', 5, NULL, 2, '2026-12-09 02:45:00', '2026-12-09 02:45:00', NULL),
(53, 'JU-202612-0052', '2026-12-09', 'Pembayaran utang PO-202612-0004 (BYR-202612-0004)', NULL, 'App\\Models\\SupplierPayment', 4, NULL, 1, '2026-12-09 03:25:00', '2026-12-09 03:25:00', NULL),
(54, 'JU-202612-0053', '2026-12-09', 'Penjualan INV-202612-0034 (Tunai)', NULL, 'App\\Models\\Sale', 34, NULL, 3, '2026-12-09 03:50:00', '2026-12-09 03:50:00', NULL),
(55, 'JU-202612-0054', '2026-12-09', 'Penjualan INV-202612-0035 (Transfer Bank)', NULL, 'App\\Models\\Sale', 35, NULL, 3, '2026-12-09 04:45:00', '2026-12-09 04:45:00', NULL),
(56, 'JU-202612-0055', '2026-12-09', 'Batal penjualan INV-202612-0035: Kontraktor membatalkan pesanan karena revisi RAB proyek', NULL, 'App\\Models\\Sale', 35, 55, 1, '2026-12-09 05:10:00', '2026-12-09 05:10:00', NULL),
(57, 'JU-202612-0056', '2026-12-09', 'Penjualan INV-202612-0036 (QRIS)', NULL, 'App\\Models\\Sale', 36, NULL, 4, '2026-12-09 06:20:00', '2026-12-09 06:20:00', NULL),
(58, 'JU-202612-0057', '2026-12-09', 'Penjualan INV-202612-0037 (Transfer Bank)', NULL, 'App\\Models\\Sale', 37, NULL, 4, '2026-12-09 07:55:00', '2026-12-09 07:55:00', NULL),
(59, 'JU-202612-0058', '2026-12-09', 'Penjualan INV-202612-0038 (QRIS)', NULL, 'App\\Models\\Sale', 38, NULL, 4, '2026-12-09 09:15:00', '2026-12-09 09:15:00', NULL),
(60, 'JU-202612-0059', '2026-12-10', 'Penjualan INV-202612-0039 (Tunai)', NULL, 'App\\Models\\Sale', 39, NULL, 3, '2026-12-10 03:15:00', '2026-12-10 03:15:00', NULL),
(61, 'JU-202612-0060', '2026-12-10', 'Penjualan INV-202612-0040 (Transfer Bank)', NULL, 'App\\Models\\Sale', 40, NULL, 3, '2026-12-10 05:10:00', '2026-12-10 05:10:00', NULL),
(62, 'JU-202612-0061', '2026-12-10', 'Penjualan INV-202612-0041 (Tunai)', NULL, 'App\\Models\\Sale', 41, NULL, 4, '2026-12-10 07:20:00', '2026-12-10 07:20:00', NULL),
(63, 'JU-202612-0062', '2026-12-10', 'Penjualan INV-202612-0042 (QRIS)', NULL, 'App\\Models\\Sale', 42, NULL, 4, '2026-12-10 08:50:00', '2026-12-10 08:50:00', NULL),
(64, 'JU-202612-0063', '2026-12-10', 'Iuran kebersihan, keamanan ruko & servis armada kirim', 'expense', 'manual', NULL, NULL, 1, '2026-12-10 09:40:00', '2026-12-10 09:40:00', NULL),
(65, 'JU-202612-0064', '2026-12-11', 'Penerimaan barang GR-202612-0006 atas PO-202612-0006', NULL, 'App\\Models\\GoodsReceipt', 6, NULL, 2, '2026-12-11 02:40:00', '2026-12-11 02:40:00', NULL),
(66, 'JU-202612-0065', '2026-12-11', 'Pembayaran utang PO-202612-0005 (BYR-202612-0005)', NULL, 'App\\Models\\SupplierPayment', 5, NULL, 1, '2026-12-11 03:15:00', '2026-12-11 03:15:00', NULL),
(67, 'JU-202612-0066', '2026-12-11', 'Write-off batch KBL-NYM-2X15-ROL004 (3 Meter): Sisa potongan ujung rol kabel 3m isolasi lecet tidak layak jual', NULL, 'App\\Models\\ProductBatch', 4, NULL, 2, '2026-12-11 03:45:00', '2026-12-11 03:45:00', NULL),
(68, 'JU-202612-0067', '2026-12-11', 'Penjualan INV-202612-0043 (Tunai)', NULL, 'App\\Models\\Sale', 43, NULL, 3, '2026-12-11 04:20:00', '2026-12-11 04:20:00', NULL),
(69, 'JU-202612-0068', '2026-12-11', 'Penjualan INV-202612-0044 (Transfer Bank)', NULL, 'App\\Models\\Sale', 44, NULL, 3, '2026-12-11 06:05:00', '2026-12-11 06:05:00', NULL),
(70, 'JU-202612-0069', '2026-12-11', 'Penjualan INV-202612-0045 (Tunai)', NULL, 'App\\Models\\Sale', 45, NULL, 4, '2026-12-11 07:40:00', '2026-12-11 07:40:00', NULL),
(71, 'JU-202612-0070', '2026-12-11', 'Penjualan INV-202612-0046 (Tunai)', NULL, 'App\\Models\\Sale', 46, NULL, 4, '2026-12-11 09:15:00', '2026-12-11 09:15:00', NULL),
(72, 'JU-202612-0071', '2026-12-12', 'Penjualan INV-202612-0047 (Tunai)', NULL, 'App\\Models\\Sale', 47, NULL, 3, '2026-12-12 03:30:00', '2026-12-12 03:30:00', NULL),
(73, 'JU-202612-0072', '2026-12-12', 'Penjualan INV-202612-0048 (Transfer Bank)', NULL, 'App\\Models\\Sale', 48, NULL, 3, '2026-12-12 05:15:00', '2026-12-12 05:15:00', NULL),
(74, 'JU-202612-0073', '2026-12-12', 'Penjualan INV-202612-0049 (Tunai)', NULL, 'App\\Models\\Sale', 49, NULL, 4, '2026-12-12 07:30:00', '2026-12-12 07:30:00', NULL),
(75, 'JU-202612-0074', '2026-12-12', 'Penjualan INV-202612-0050 (QRIS)', NULL, 'App\\Models\\Sale', 50, NULL, 4, '2026-12-12 09:05:00', '2026-12-12 09:05:00', NULL),
(76, 'JU-202612-0075', '2026-12-13', 'Penerimaan barang GR-202612-0007 atas PO-202612-0008', NULL, 'App\\Models\\GoodsReceipt', 7, NULL, 2, '2026-12-13 02:45:00', '2026-12-13 02:45:00', NULL),
(77, 'JU-202612-0076', '2026-12-13', 'Pembayaran utang PO-202612-0006 (BYR-202612-0006)', NULL, 'App\\Models\\SupplierPayment', 6, NULL, 1, '2026-12-13 03:25:00', '2026-12-13 03:25:00', NULL),
(78, 'JU-202612-0077', '2026-12-13', 'Penjualan INV-202612-0051 (Tunai)', NULL, 'App\\Models\\Sale', 51, NULL, 3, '2026-12-13 03:50:00', '2026-12-13 03:50:00', NULL),
(79, 'JU-202612-0078', '2026-12-13', 'Penjualan INV-202612-0052 (Transfer Bank)', NULL, 'App\\Models\\Sale', 52, NULL, 3, '2026-12-13 05:35:00', '2026-12-13 05:35:00', NULL),
(80, 'JU-202612-0079', '2026-12-13', 'Penjualan INV-202612-0053 (Tunai)', NULL, 'App\\Models\\Sale', 53, NULL, 4, '2026-12-13 07:40:00', '2026-12-13 07:40:00', NULL),
(81, 'JU-202612-0080', '2026-12-13', 'Penjualan INV-202612-0054 (Tunai)', NULL, 'App\\Models\\Sale', 54, NULL, 4, '2026-12-13 09:15:00', '2026-12-13 09:15:00', NULL),
(82, 'JU-202612-0081', '2026-12-14', 'Pelunasan utang awal PT Sinar Kabel Nusantara (INV-OLD-2026-101): Cicilan 1 utang nota lama PT Sinar Kabel Nusantara', NULL, 'App\\Models\\OpeningBalanceItem', 39, NULL, 1, '2026-12-14 01:40:00', '2026-12-14 01:40:00', NULL),
(83, 'JU-202612-0082', '2026-12-14', 'Penyelesaian retur RB-202612-0004 (potong utang) atas PO-202612-0006', NULL, 'App\\Models\\PurchaseReturn', 4, NULL, 1, '2026-12-14 02:30:00', '2026-12-14 02:30:00', NULL),
(84, 'JU-202612-0083', '2026-12-14', 'Penjualan INV-202612-0055 (Tunai)', NULL, 'App\\Models\\Sale', 55, NULL, 3, '2026-12-14 03:45:00', '2026-12-14 03:45:00', NULL),
(85, 'JU-202612-0084', '2026-12-14', 'Penjualan INV-202612-0056 (Transfer Bank)', NULL, 'App\\Models\\Sale', 56, NULL, 3, '2026-12-14 05:25:00', '2026-12-14 05:25:00', NULL),
(86, 'JU-202612-0085', '2026-12-14', 'Penjualan INV-202612-0057 (Tunai)', NULL, 'App\\Models\\Sale', 57, NULL, 4, '2026-12-14 07:30:00', '2026-12-14 07:30:00', NULL),
(87, 'JU-202612-0086', '2026-12-14', 'Penjualan INV-202612-0058 (QRIS)', NULL, 'App\\Models\\Sale', 58, NULL, 4, '2026-12-14 09:00:00', '2026-12-14 09:00:00', NULL),
(88, 'JU-202612-0087', '2026-12-14', 'Setoran uang tunai kasir minggu ke-2 ke Bank BCA', 'transfer', 'manual', NULL, NULL, 1, '2026-12-14 09:45:00', '2026-12-14 09:45:00', NULL),
(89, 'JU-202612-0088', '2026-12-15', 'Penerimaan barang GR-202612-0008 atas PO-202612-0009', NULL, 'App\\Models\\GoodsReceipt', 8, NULL, 2, '2026-12-15 02:40:00', '2026-12-15 02:40:00', NULL),
(90, 'JU-202612-0089', '2026-12-15', 'Pembayaran utang PO-202612-0008 (BYR-202612-0007)', NULL, 'App\\Models\\SupplierPayment', 7, NULL, 1, '2026-12-15 03:15:00', '2026-12-15 03:15:00', NULL),
(91, 'JU-202612-0090', '2026-12-15', 'Write-off stok AKS-ISO-NTO - Isolasi Listrik Nitto Hitam 3/4\" (5 Pcs): 5 pcs isolasi Nitto lem kering karena penyimpanan lembab', NULL, 'App\\Models\\Product', 33, NULL, 2, '2026-12-15 03:50:00', '2026-12-15 03:50:00', NULL),
(92, 'JU-202612-0091', '2026-12-15', 'Penjualan INV-202612-0059 (Tunai)', NULL, 'App\\Models\\Sale', 59, NULL, 3, '2026-12-15 04:20:00', '2026-12-15 04:20:00', NULL),
(93, 'JU-202612-0092', '2026-12-15', 'Penjualan INV-202612-0060 (Transfer Bank)', NULL, 'App\\Models\\Sale', 60, NULL, 3, '2026-12-15 06:05:00', '2026-12-15 06:05:00', NULL),
(94, 'JU-202612-0093', '2026-12-15', 'Penjualan INV-202612-0061 (Tunai)', NULL, 'App\\Models\\Sale', 61, NULL, 4, '2026-12-15 07:40:00', '2026-12-15 07:40:00', NULL),
(95, 'JU-202612-0094', '2026-12-15', 'Penjualan INV-202612-0062 (QRIS)', NULL, 'App\\Models\\Sale', 62, NULL, 4, '2026-12-15 09:05:00', '2026-12-15 09:05:00', NULL),
(96, 'JU-202612-0095', '2026-12-15', 'Uang makan, transport & insentif mingguan kasir & gudang', 'expense', 'manual', NULL, NULL, 1, '2026-12-15 09:45:00', '2026-12-15 09:45:00', NULL),
(97, 'JU-202612-0096', '2026-12-16', 'Penerimaan barang GR-202612-0009 atas PO-202612-0010', NULL, 'App\\Models\\GoodsReceipt', 9, NULL, 2, '2026-12-16 02:40:00', '2026-12-16 02:40:00', NULL),
(98, 'JU-202612-0097', '2026-12-16', 'Penjualan INV-202612-0063 (Tunai)', NULL, 'App\\Models\\Sale', 63, NULL, 3, '2026-12-16 03:20:00', '2026-12-16 03:20:00', NULL),
(99, 'JU-202612-0098', '2026-12-16', 'Penjualan INV-202612-0064 (Transfer Bank)', NULL, 'App\\Models\\Sale', 64, NULL, 3, '2026-12-16 04:45:00', '2026-12-16 04:45:00', NULL),
(100, 'JU-202612-0099', '2026-12-16', 'Penjualan INV-202612-0065 (Tunai)', NULL, 'App\\Models\\Sale', 65, NULL, 4, '2026-12-16 06:15:00', '2026-12-16 06:15:00', NULL),
(101, 'JU-202612-0100', '2026-12-16', 'Batal penjualan INV-202612-0065: Kasir salah input jumlah MCB 10A, diganti transaksi baru', NULL, 'App\\Models\\Sale', 65, 100, 1, '2026-12-16 06:50:00', '2026-12-16 06:50:00', NULL),
(102, 'JU-202612-0101', '2026-12-16', 'Penjualan INV-202612-0066 (QRIS)', NULL, 'App\\Models\\Sale', 66, NULL, 4, '2026-12-16 07:40:00', '2026-12-16 07:40:00', NULL),
(103, 'JU-202612-0102', '2026-12-16', 'Penjualan INV-202612-0067 (Tunai)', NULL, 'App\\Models\\Sale', 67, NULL, 4, '2026-12-16 09:10:00', '2026-12-16 09:10:00', NULL),
(104, 'JU-202612-0103', '2026-12-17', 'Penerimaan barang GR-202612-0010 atas PO-202612-0011', NULL, 'App\\Models\\GoodsReceipt', 10, NULL, 2, '2026-12-17 02:50:00', '2026-12-17 02:50:00', NULL),
(105, 'JU-202612-0104', '2026-12-17', 'Penjualan INV-202612-0068 (Tunai)', NULL, 'App\\Models\\Sale', 68, NULL, 3, '2026-12-17 04:15:00', '2026-12-17 04:15:00', NULL),
(106, 'JU-202612-0105', '2026-12-17', 'Penjualan INV-202612-0069 (Transfer Bank)', NULL, 'App\\Models\\Sale', 69, NULL, 3, '2026-12-17 05:55:00', '2026-12-17 05:55:00', NULL),
(107, 'JU-202612-0106', '2026-12-17', 'Penjualan INV-202612-0070 (Tunai)', NULL, 'App\\Models\\Sale', 70, NULL, 4, '2026-12-17 07:35:00', '2026-12-17 07:35:00', NULL),
(108, 'JU-202612-0107', '2026-12-17', 'Penjualan INV-202612-0071 (QRIS)', NULL, 'App\\Models\\Sale', 71, NULL, 4, '2026-12-17 09:00:00', '2026-12-17 09:00:00', NULL),
(109, 'JU-202612-0108', '2026-12-17', 'Pengambilan prive pemilik toko Desember 2026', 'drawing', 'manual', NULL, NULL, 1, '2026-12-17 09:45:00', '2026-12-17 09:45:00', NULL),
(110, 'JU-202612-0109', '2026-12-18', 'Penjualan INV-202612-0072 (Tunai)', NULL, 'App\\Models\\Sale', 72, NULL, 3, '2026-12-18 02:30:00', '2026-12-18 02:30:00', NULL),
(111, 'JU-202612-0110', '2026-12-18', 'Penjualan INV-202612-0073 (Transfer Bank)', NULL, 'App\\Models\\Sale', 73, NULL, 3, '2026-12-18 04:35:00', '2026-12-18 04:35:00', NULL),
(112, 'JU-202612-0111', '2026-12-18', 'Penjualan INV-202612-0074 (Tunai)', NULL, 'App\\Models\\Sale', 74, NULL, 4, '2026-12-18 07:15:00', '2026-12-18 07:15:00', NULL),
(113, 'JU-202612-0112', '2026-12-18', 'Penjualan INV-202612-0075 (QRIS)', NULL, 'App\\Models\\Sale', 75, NULL, 4, '2026-12-18 09:00:00', '2026-12-18 09:00:00', NULL),
(114, 'JU-202612-0113', '2026-12-18', 'Gaji pokok & tunjangan staf kasir dan gudang Desember 2026', 'expense', 'manual', NULL, NULL, 1, '2026-12-18 09:50:00', '2026-12-18 09:50:00', NULL),
(115, 'JU-202612-0114', '2026-12-19', 'Penjualan INV-202612-0076 (Tunai)', NULL, 'App\\Models\\Sale', 76, NULL, 3, '2026-12-18 18:13:19', '2026-12-18 18:13:19', NULL),
(116, 'JU-202612-0115', '2026-12-19', 'Penjualan INV-202612-0077 (QRIS)', NULL, 'App\\Models\\Sale', 77, NULL, 3, '2026-12-18 18:25:19', '2026-12-18 18:25:19', NULL),
(117, 'JU-202612-0116', '2026-12-19', 'Penjualan INV-202612-0078 (Tunai)', NULL, 'App\\Models\\Sale', 78, NULL, 3, '2026-12-18 18:37:19', '2026-12-18 18:37:19', NULL),
(118, 'JU-202612-0117', '2026-12-19', 'Penjualan INV-202612-0079 (Transfer Bank)', NULL, 'App\\Models\\Sale', 79, NULL, 4, '2026-12-18 18:49:19', '2026-12-18 18:49:19', NULL),
(119, 'JU-202612-0118', '2026-12-19', 'Penjualan INV-202612-0080 (Tunai)', NULL, 'App\\Models\\Sale', 80, NULL, 4, '2026-12-18 19:01:19', '2026-12-18 19:01:19', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `journal_lines`
--

CREATE TABLE `journal_lines` (
  `id` bigint UNSIGNED NOT NULL,
  `journal_id` bigint UNSIGNED NOT NULL,
  `account_id` bigint UNSIGNED NOT NULL,
  `debit` decimal(18,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(18,2) NOT NULL DEFAULT '0.00',
  `memo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `journal_lines`
--

INSERT INTO `journal_lines` (`id`, `journal_id`, `account_id`, `debit`, `credit`, `memo`, `created_at`, `updated_at`) VALUES
(1, 1, 4, 45000000.00, 0.00, 'Saldo kas fisik toko per 30 Nov 2026', '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(2, 1, 5, 185000000.00, 0.00, 'Saldo rekening BCA operasional per 30 Nov 2026', '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(3, 1, 6, 49759200.00, 0.00, 'Saldo awal persediaan barang dagang', '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(4, 1, 7, 0.00, 28500000.00, 'Saldo awal utang usaha', '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(5, 1, 3, 0.00, 251259200.00, 'Modal awal penyeimbang', '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(6, 2, 6, 4908000.00, 0.00, NULL, '2026-12-01 03:00:00', '2026-12-01 03:00:00'),
(7, 2, 7, 0.00, 4908000.00, NULL, '2026-12-01 03:00:00', '2026-12-01 03:00:00'),
(8, 3, 4, 302000.00, 0.00, 'Penerimaan penjualan', '2026-12-01 02:30:00', '2026-12-01 02:30:00'),
(9, 3, 10, 0.00, 302000.00, 'Pendapatan penjualan', '2026-12-01 02:30:00', '2026-12-01 02:30:00'),
(10, 3, 12, 205800.00, 0.00, 'Harga pokok penjualan', '2026-12-01 02:30:00', '2026-12-01 02:30:00'),
(11, 3, 6, 0.00, 205800.00, 'Pengurangan persediaan', '2026-12-01 02:30:00', '2026-12-01 02:30:00'),
(12, 4, 5, 1052500.00, 0.00, 'Penerimaan penjualan', '2026-12-01 04:20:00', '2026-12-01 04:20:00'),
(13, 4, 10, 0.00, 1052500.00, 'Pendapatan penjualan', '2026-12-01 04:20:00', '2026-12-01 04:20:00'),
(14, 4, 12, 755000.00, 0.00, 'Harga pokok penjualan', '2026-12-01 04:20:00', '2026-12-01 04:20:00'),
(15, 4, 6, 0.00, 755000.00, 'Pengurangan persediaan', '2026-12-01 04:20:00', '2026-12-01 04:20:00'),
(16, 5, 4, 339000.00, 0.00, 'Penerimaan penjualan', '2026-12-01 07:10:00', '2026-12-01 07:10:00'),
(17, 5, 10, 0.00, 339000.00, 'Pendapatan penjualan', '2026-12-01 07:10:00', '2026-12-01 07:10:00'),
(18, 5, 12, 219400.00, 0.00, 'Harga pokok penjualan', '2026-12-01 07:10:00', '2026-12-01 07:10:00'),
(19, 5, 6, 0.00, 219400.00, 'Pengurangan persediaan', '2026-12-01 07:10:00', '2026-12-01 07:10:00'),
(20, 6, 5, 653000.00, 0.00, 'Penerimaan penjualan', '2026-12-01 09:05:00', '2026-12-01 09:05:00'),
(21, 6, 10, 0.00, 653000.00, 'Pendapatan penjualan', '2026-12-01 09:05:00', '2026-12-01 09:05:00'),
(22, 6, 12, 448000.00, 0.00, 'Harga pokok penjualan', '2026-12-01 09:05:00', '2026-12-01 09:05:00'),
(23, 6, 6, 0.00, 448000.00, 'Pengurangan persediaan', '2026-12-01 09:05:00', '2026-12-01 09:05:00'),
(24, 7, 7, 6200000.00, 0.00, NULL, '2026-12-02 01:40:00', '2026-12-02 01:40:00'),
(25, 7, 5, 0.00, 6200000.00, NULL, '2026-12-02 01:40:00', '2026-12-02 01:40:00'),
(26, 8, 7, 126000.00, 0.00, NULL, '2026-12-02 02:45:00', '2026-12-02 02:45:00'),
(27, 8, 6, 0.00, 126000.00, NULL, '2026-12-02 02:45:00', '2026-12-02 02:45:00'),
(28, 9, 4, 332000.00, 0.00, 'Penerimaan penjualan', '2026-12-02 02:50:00', '2026-12-02 02:50:00'),
(29, 9, 10, 0.00, 332000.00, 'Pendapatan penjualan', '2026-12-02 02:50:00', '2026-12-02 02:50:00'),
(30, 9, 12, 230000.00, 0.00, 'Harga pokok penjualan', '2026-12-02 02:50:00', '2026-12-02 02:50:00'),
(31, 9, 6, 0.00, 230000.00, 'Pengurangan persediaan', '2026-12-02 02:50:00', '2026-12-02 02:50:00'),
(32, 10, 5, 1668000.00, 0.00, 'Penerimaan penjualan', '2026-12-02 04:45:00', '2026-12-02 04:45:00'),
(33, 10, 10, 0.00, 1668000.00, 'Pendapatan penjualan', '2026-12-02 04:45:00', '2026-12-02 04:45:00'),
(34, 10, 12, 1173000.00, 0.00, 'Harga pokok penjualan', '2026-12-02 04:45:00', '2026-12-02 04:45:00'),
(35, 10, 6, 0.00, 1173000.00, 'Pengurangan persediaan', '2026-12-02 04:45:00', '2026-12-02 04:45:00'),
(36, 11, 4, 341000.00, 0.00, 'Penerimaan penjualan', '2026-12-02 07:20:00', '2026-12-02 07:20:00'),
(37, 11, 10, 0.00, 341000.00, 'Pendapatan penjualan', '2026-12-02 07:20:00', '2026-12-02 07:20:00'),
(38, 11, 12, 223500.00, 0.00, 'Harga pokok penjualan', '2026-12-02 07:20:00', '2026-12-02 07:20:00'),
(39, 11, 6, 0.00, 223500.00, 'Pengurangan persediaan', '2026-12-02 07:20:00', '2026-12-02 07:20:00'),
(40, 12, 5, 296000.00, 0.00, 'Penerimaan penjualan', '2026-12-02 09:00:00', '2026-12-02 09:00:00'),
(41, 12, 10, 0.00, 296000.00, 'Pendapatan penjualan', '2026-12-02 09:00:00', '2026-12-02 09:00:00'),
(42, 12, 12, 196000.00, 0.00, 'Harga pokok penjualan', '2026-12-02 09:00:00', '2026-12-02 09:00:00'),
(43, 12, 6, 0.00, 196000.00, 'Pengurangan persediaan', '2026-12-02 09:00:00', '2026-12-02 09:00:00'),
(44, 13, 14, 1450000.00, 0.00, 'Tagihan listrik, air & internet ruko Desember 2026', '2026-12-02 09:45:00', '2026-12-02 09:45:00'),
(45, 13, 5, 0.00, 1450000.00, 'Tagihan listrik, air & internet ruko Desember 2026', '2026-12-02 09:45:00', '2026-12-02 09:45:00'),
(46, 14, 6, 4090000.01, 0.00, NULL, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(47, 14, 7, 0.00, 4090000.00, NULL, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(48, 14, 13, 0.00, 0.01, 'Pembulatan HPP rata-rata', '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(49, 15, 7, 4782000.00, 0.00, NULL, '2026-12-03 03:30:00', '2026-12-03 03:30:00'),
(50, 15, 5, 0.00, 4782000.00, NULL, '2026-12-03 03:30:00', '2026-12-03 03:30:00'),
(51, 16, 4, 316000.00, 0.00, 'Penerimaan penjualan', '2026-12-03 02:40:00', '2026-12-03 02:40:00'),
(52, 16, 10, 0.00, 316000.00, 'Pendapatan penjualan', '2026-12-03 02:40:00', '2026-12-03 02:40:00'),
(53, 16, 12, 218000.00, 0.00, 'Harga pokok penjualan', '2026-12-03 02:40:00', '2026-12-03 02:40:00'),
(54, 16, 6, 0.00, 218000.00, 'Pengurangan persediaan', '2026-12-03 02:40:00', '2026-12-03 02:40:00'),
(55, 17, 5, 830000.00, 0.00, 'Penerimaan penjualan', '2026-12-03 04:15:00', '2026-12-03 04:15:00'),
(56, 17, 10, 0.00, 830000.00, 'Pendapatan penjualan', '2026-12-03 04:15:00', '2026-12-03 04:15:00'),
(57, 17, 12, 633326.39, 0.00, 'Harga pokok penjualan', '2026-12-03 04:15:00', '2026-12-03 04:15:00'),
(58, 17, 6, 0.00, 633326.39, 'Pengurangan persediaan', '2026-12-03 04:15:00', '2026-12-03 04:15:00'),
(59, 18, 4, 355000.00, 0.00, 'Penerimaan penjualan', '2026-12-03 06:10:00', '2026-12-03 06:10:00'),
(60, 18, 10, 0.00, 355000.00, 'Pendapatan penjualan', '2026-12-03 06:10:00', '2026-12-03 06:10:00'),
(61, 18, 12, 242500.00, 0.00, 'Harga pokok penjualan', '2026-12-03 06:10:00', '2026-12-03 06:10:00'),
(62, 18, 6, 0.00, 242500.00, 'Pengurangan persediaan', '2026-12-03 06:10:00', '2026-12-03 06:10:00'),
(63, 19, 4, 0.00, 355000.00, 'Pembalik: Penerimaan penjualan', '2026-12-03 06:40:00', '2026-12-03 06:40:00'),
(64, 19, 10, 355000.00, 0.00, 'Pembalik: Pendapatan penjualan', '2026-12-03 06:40:00', '2026-12-03 06:40:00'),
(65, 19, 12, 0.00, 242500.00, 'Pembalik: Harga pokok penjualan', '2026-12-03 06:40:00', '2026-12-03 06:40:00'),
(66, 19, 6, 242500.00, 0.00, 'Pembalik: Pengurangan persediaan', '2026-12-03 06:40:00', '2026-12-03 06:40:00'),
(67, 20, 5, 1020000.00, 0.00, 'Penerimaan penjualan', '2026-12-03 07:40:00', '2026-12-03 07:40:00'),
(68, 20, 10, 0.00, 1020000.00, 'Pendapatan penjualan', '2026-12-03 07:40:00', '2026-12-03 07:40:00'),
(69, 20, 12, 714000.00, 0.00, 'Harga pokok penjualan', '2026-12-03 07:40:00', '2026-12-03 07:40:00'),
(70, 20, 6, 0.00, 714000.00, 'Pengurangan persediaan', '2026-12-03 07:40:00', '2026-12-03 07:40:00'),
(71, 21, 4, 156000.00, 0.00, 'Penerimaan penjualan', '2026-12-03 09:15:00', '2026-12-03 09:15:00'),
(72, 21, 10, 0.00, 156000.00, 'Pendapatan penjualan', '2026-12-03 09:15:00', '2026-12-03 09:15:00'),
(73, 21, 12, 103200.00, 0.00, 'Harga pokok penjualan', '2026-12-03 09:15:00', '2026-12-03 09:15:00'),
(74, 21, 6, 0.00, 103200.00, 'Pengurangan persediaan', '2026-12-03 09:15:00', '2026-12-03 09:15:00'),
(75, 22, 5, 25000000.00, 0.00, 'Setoran tambahan modal kerja akhir tahun dari pemilik toko', '2026-12-04 01:45:00', '2026-12-04 01:45:00'),
(76, 22, 3, 0.00, 25000000.00, 'Setoran tambahan modal kerja akhir tahun dari pemilik toko', '2026-12-04 01:45:00', '2026-12-04 01:45:00'),
(77, 23, 4, 414000.00, 0.00, 'Penerimaan penjualan', '2026-12-04 02:30:00', '2026-12-04 02:30:00'),
(78, 23, 10, 0.00, 414000.00, 'Pendapatan penjualan', '2026-12-04 02:30:00', '2026-12-04 02:30:00'),
(79, 23, 12, 285000.00, 0.00, 'Harga pokok penjualan', '2026-12-04 02:30:00', '2026-12-04 02:30:00'),
(80, 23, 6, 0.00, 285000.00, 'Pengurangan persediaan', '2026-12-04 02:30:00', '2026-12-04 02:30:00'),
(81, 24, 5, 1004000.00, 0.00, 'Penerimaan penjualan', '2026-12-04 04:30:00', '2026-12-04 04:30:00'),
(82, 24, 10, 0.00, 1004000.00, 'Pendapatan penjualan', '2026-12-04 04:30:00', '2026-12-04 04:30:00'),
(83, 24, 12, 731000.00, 0.00, 'Harga pokok penjualan', '2026-12-04 04:30:00', '2026-12-04 04:30:00'),
(84, 24, 6, 0.00, 731000.00, 'Pengurangan persediaan', '2026-12-04 04:30:00', '2026-12-04 04:30:00'),
(85, 25, 4, 522000.00, 0.00, 'Penerimaan penjualan', '2026-12-04 07:15:00', '2026-12-04 07:15:00'),
(86, 25, 10, 0.00, 522000.00, 'Pendapatan penjualan', '2026-12-04 07:15:00', '2026-12-04 07:15:00'),
(87, 25, 12, 354000.00, 0.00, 'Harga pokok penjualan', '2026-12-04 07:15:00', '2026-12-04 07:15:00'),
(88, 25, 6, 0.00, 354000.00, 'Pengurangan persediaan', '2026-12-04 07:15:00', '2026-12-04 07:15:00'),
(89, 26, 5, 544000.00, 0.00, 'Penerimaan penjualan', '2026-12-04 09:00:00', '2026-12-04 09:00:00'),
(90, 26, 10, 0.00, 544000.00, 'Pendapatan penjualan', '2026-12-04 09:00:00', '2026-12-04 09:00:00'),
(91, 26, 12, 376000.00, 0.00, 'Harga pokok penjualan', '2026-12-04 09:00:00', '2026-12-04 09:00:00'),
(92, 26, 6, 0.00, 376000.00, 'Pengurangan persediaan', '2026-12-04 09:00:00', '2026-12-04 09:00:00'),
(93, 27, 6, 7086000.00, 0.00, NULL, '2026-12-05 02:50:00', '2026-12-05 02:50:00'),
(94, 27, 7, 0.00, 7086000.00, NULL, '2026-12-05 02:50:00', '2026-12-05 02:50:00'),
(95, 28, 7, 4090000.00, 0.00, NULL, '2026-12-05 03:45:00', '2026-12-05 03:45:00'),
(96, 28, 5, 0.00, 4090000.00, NULL, '2026-12-05 03:45:00', '2026-12-05 03:45:00'),
(97, 29, 4, 856000.00, 0.00, 'Penerimaan penjualan', '2026-12-05 04:10:00', '2026-12-05 04:10:00'),
(98, 29, 10, 0.00, 856000.00, 'Pendapatan penjualan', '2026-12-05 04:10:00', '2026-12-05 04:10:00'),
(99, 29, 12, 595882.35, 0.00, 'Harga pokok penjualan', '2026-12-05 04:10:00', '2026-12-05 04:10:00'),
(100, 29, 6, 0.00, 595882.35, 'Pengurangan persediaan', '2026-12-05 04:10:00', '2026-12-05 04:10:00'),
(101, 30, 5, 702500.00, 0.00, 'Penerimaan penjualan', '2026-12-05 05:30:00', '2026-12-05 05:30:00'),
(102, 30, 10, 0.00, 702500.00, 'Pendapatan penjualan', '2026-12-05 05:30:00', '2026-12-05 05:30:00'),
(103, 30, 12, 497000.00, 0.00, 'Harga pokok penjualan', '2026-12-05 05:30:00', '2026-12-05 05:30:00'),
(104, 30, 6, 0.00, 497000.00, 'Pengurangan persediaan', '2026-12-05 05:30:00', '2026-12-05 05:30:00'),
(105, 31, 4, 346000.00, 0.00, 'Penerimaan penjualan', '2026-12-05 07:50:00', '2026-12-05 07:50:00'),
(106, 31, 10, 0.00, 346000.00, 'Pendapatan penjualan', '2026-12-05 07:50:00', '2026-12-05 07:50:00'),
(107, 31, 12, 235000.00, 0.00, 'Harga pokok penjualan', '2026-12-05 07:50:00', '2026-12-05 07:50:00'),
(108, 31, 6, 0.00, 235000.00, 'Pengurangan persediaan', '2026-12-05 07:50:00', '2026-12-05 07:50:00'),
(109, 32, 5, 502000.00, 0.00, 'Penerimaan penjualan', '2026-12-05 09:20:00', '2026-12-05 09:20:00'),
(110, 32, 10, 0.00, 502000.00, 'Pendapatan penjualan', '2026-12-05 09:20:00', '2026-12-05 09:20:00'),
(111, 32, 12, 343000.00, 0.00, 'Harga pokok penjualan', '2026-12-05 09:20:00', '2026-12-05 09:20:00'),
(112, 32, 6, 0.00, 343000.00, 'Pengurangan persediaan', '2026-12-05 09:20:00', '2026-12-05 09:20:00'),
(113, 33, 1, 119812.50, 0.00, NULL, '2026-12-06 02:00:00', '2026-12-06 02:00:00'),
(114, 33, 6, 0.00, 119812.50, NULL, '2026-12-06 02:00:00', '2026-12-06 02:00:00'),
(115, 34, 4, 230000.00, 0.00, 'Penerimaan penjualan', '2026-12-06 02:45:00', '2026-12-06 02:45:00'),
(116, 34, 10, 0.00, 230000.00, 'Pendapatan penjualan', '2026-12-06 02:45:00', '2026-12-06 02:45:00'),
(117, 34, 12, 156000.00, 0.00, 'Harga pokok penjualan', '2026-12-06 02:45:00', '2026-12-06 02:45:00'),
(118, 34, 6, 0.00, 156000.00, 'Pengurangan persediaan', '2026-12-06 02:45:00', '2026-12-06 02:45:00'),
(119, 35, 5, 822000.00, 0.00, 'Penerimaan penjualan', '2026-12-06 04:30:00', '2026-12-06 04:30:00'),
(120, 35, 10, 0.00, 822000.00, 'Pendapatan penjualan', '2026-12-06 04:30:00', '2026-12-06 04:30:00'),
(121, 35, 12, 600260.87, 0.00, 'Harga pokok penjualan', '2026-12-06 04:30:00', '2026-12-06 04:30:00'),
(122, 35, 6, 0.00, 600260.87, 'Pengurangan persediaan', '2026-12-06 04:30:00', '2026-12-06 04:30:00'),
(123, 36, 4, 1680000.00, 0.00, 'Penerimaan penjualan', '2026-12-06 07:05:00', '2026-12-06 07:05:00'),
(124, 36, 10, 0.00, 1680000.00, 'Pendapatan penjualan', '2026-12-06 07:05:00', '2026-12-06 07:05:00'),
(125, 36, 12, 1192000.00, 0.00, 'Harga pokok penjualan', '2026-12-06 07:05:00', '2026-12-06 07:05:00'),
(126, 36, 6, 0.00, 1192000.00, 'Pengurangan persediaan', '2026-12-06 07:05:00', '2026-12-06 07:05:00'),
(127, 37, 4, 235000.00, 0.00, 'Penerimaan penjualan', '2026-12-06 08:50:00', '2026-12-06 08:50:00'),
(128, 37, 10, 0.00, 235000.00, 'Pendapatan penjualan', '2026-12-06 08:50:00', '2026-12-06 08:50:00'),
(129, 37, 12, 155400.00, 0.00, 'Harga pokok penjualan', '2026-12-06 08:50:00', '2026-12-06 08:50:00'),
(130, 37, 6, 0.00, 155400.00, 'Pengurangan persediaan', '2026-12-06 08:50:00', '2026-12-06 08:50:00'),
(131, 38, 14, 680000.00, 0.00, 'Pembelian ATK, kertas struk thermal & perlengkapan packing', '2026-12-06 09:40:00', '2026-12-06 09:40:00'),
(132, 38, 4, 0.00, 680000.00, 'Pembelian ATK, kertas struk thermal & perlengkapan packing', '2026-12-06 09:40:00', '2026-12-06 09:40:00'),
(133, 39, 6, 3330000.00, 0.00, NULL, '2026-12-07 02:45:00', '2026-12-07 02:45:00'),
(134, 39, 7, 0.00, 3330000.00, NULL, '2026-12-07 02:45:00', '2026-12-07 02:45:00'),
(135, 40, 7, 7086000.00, 0.00, NULL, '2026-12-07 03:30:00', '2026-12-07 03:30:00'),
(136, 40, 5, 0.00, 7086000.00, NULL, '2026-12-07 03:30:00', '2026-12-07 03:30:00'),
(137, 41, 4, 552000.00, 0.00, 'Penerimaan penjualan', '2026-12-07 04:05:00', '2026-12-07 04:05:00'),
(138, 41, 10, 0.00, 552000.00, 'Pendapatan penjualan', '2026-12-07 04:05:00', '2026-12-07 04:05:00'),
(139, 41, 12, 389625.00, 0.00, 'Harga pokok penjualan', '2026-12-07 04:05:00', '2026-12-07 04:05:00'),
(140, 41, 6, 0.00, 389625.00, 'Pengurangan persediaan', '2026-12-07 04:05:00', '2026-12-07 04:05:00'),
(141, 42, 5, 991000.00, 0.00, 'Penerimaan penjualan', '2026-12-07 05:40:00', '2026-12-07 05:40:00'),
(142, 42, 10, 0.00, 991000.00, 'Pendapatan penjualan', '2026-12-07 05:40:00', '2026-12-07 05:40:00'),
(143, 42, 12, 726995.94, 0.00, 'Harga pokok penjualan', '2026-12-07 05:40:00', '2026-12-07 05:40:00'),
(144, 42, 6, 0.00, 726995.94, 'Pengurangan persediaan', '2026-12-07 05:40:00', '2026-12-07 05:40:00'),
(145, 43, 4, 268000.00, 0.00, 'Penerimaan penjualan', '2026-12-07 07:25:00', '2026-12-07 07:25:00'),
(146, 43, 10, 0.00, 268000.00, 'Pendapatan penjualan', '2026-12-07 07:25:00', '2026-12-07 07:25:00'),
(147, 43, 12, 186000.00, 0.00, 'Harga pokok penjualan', '2026-12-07 07:25:00', '2026-12-07 07:25:00'),
(148, 43, 6, 0.00, 186000.00, 'Pengurangan persediaan', '2026-12-07 07:25:00', '2026-12-07 07:25:00'),
(149, 44, 5, 1385000.00, 0.00, 'Penerimaan penjualan', '2026-12-07 08:55:00', '2026-12-07 08:55:00'),
(150, 44, 10, 0.00, 1385000.00, 'Pendapatan penjualan', '2026-12-07 08:55:00', '2026-12-07 08:55:00'),
(151, 44, 12, 964000.00, 0.00, 'Harga pokok penjualan', '2026-12-07 08:55:00', '2026-12-07 08:55:00'),
(152, 44, 6, 0.00, 964000.00, 'Pengurangan persediaan', '2026-12-07 08:55:00', '2026-12-07 08:55:00'),
(153, 45, 5, 12000000.00, 0.00, 'Setoran uang tunai kasir minggu ke-1 ke Bank BCA', '2026-12-07 09:45:00', '2026-12-07 09:45:00'),
(154, 45, 4, 0.00, 12000000.00, 'Setoran uang tunai kasir minggu ke-1 ke Bank BCA', '2026-12-07 09:45:00', '2026-12-07 09:45:00'),
(155, 46, 7, 5000000.00, 0.00, NULL, '2026-12-08 01:40:00', '2026-12-08 01:40:00'),
(156, 46, 5, 0.00, 5000000.00, NULL, '2026-12-08 01:40:00', '2026-12-08 01:40:00'),
(157, 47, 5, 564000.00, 0.00, NULL, '2026-12-08 02:20:00', '2026-12-08 02:20:00'),
(158, 47, 6, 0.00, 564000.00, NULL, '2026-12-08 02:20:00', '2026-12-08 02:20:00'),
(159, 48, 4, 402000.00, 0.00, 'Penerimaan penjualan', '2026-12-08 04:15:00', '2026-12-08 04:15:00'),
(160, 48, 10, 0.00, 402000.00, 'Pendapatan penjualan', '2026-12-08 04:15:00', '2026-12-08 04:15:00'),
(161, 48, 12, 282000.00, 0.00, 'Harga pokok penjualan', '2026-12-08 04:15:00', '2026-12-08 04:15:00'),
(162, 48, 6, 0.00, 282000.00, 'Pengurangan persediaan', '2026-12-08 04:15:00', '2026-12-08 04:15:00'),
(163, 49, 5, 592500.00, 0.00, 'Penerimaan penjualan', '2026-12-08 05:50:00', '2026-12-08 05:50:00'),
(164, 49, 10, 0.00, 592500.00, 'Pendapatan penjualan', '2026-12-08 05:50:00', '2026-12-08 05:50:00'),
(165, 49, 12, 415000.00, 0.00, 'Harga pokok penjualan', '2026-12-08 05:50:00', '2026-12-08 05:50:00'),
(166, 49, 6, 0.00, 415000.00, 'Pengurangan persediaan', '2026-12-08 05:50:00', '2026-12-08 05:50:00'),
(167, 50, 4, 389000.00, 0.00, 'Penerimaan penjualan', '2026-12-08 07:30:00', '2026-12-08 07:30:00'),
(168, 50, 10, 0.00, 389000.00, 'Pendapatan penjualan', '2026-12-08 07:30:00', '2026-12-08 07:30:00'),
(169, 50, 12, 266000.00, 0.00, 'Harga pokok penjualan', '2026-12-08 07:30:00', '2026-12-08 07:30:00'),
(170, 50, 6, 0.00, 266000.00, 'Pengurangan persediaan', '2026-12-08 07:30:00', '2026-12-08 07:30:00'),
(171, 51, 4, 618000.00, 0.00, 'Penerimaan penjualan', '2026-12-08 09:10:00', '2026-12-08 09:10:00'),
(172, 51, 10, 0.00, 618000.00, 'Pendapatan penjualan', '2026-12-08 09:10:00', '2026-12-08 09:10:00'),
(173, 51, 12, 426000.00, 0.00, 'Harga pokok penjualan', '2026-12-08 09:10:00', '2026-12-08 09:10:00'),
(174, 51, 6, 0.00, 426000.00, 'Pengurangan persediaan', '2026-12-08 09:10:00', '2026-12-08 09:10:00'),
(175, 52, 6, 1455600.01, 0.00, NULL, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(176, 52, 7, 0.00, 1455600.00, NULL, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(177, 52, 13, 0.00, 0.01, 'Pembulatan HPP rata-rata', '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(178, 53, 7, 3330000.00, 0.00, NULL, '2026-12-09 03:25:00', '2026-12-09 03:25:00'),
(179, 53, 5, 0.00, 3330000.00, NULL, '2026-12-09 03:25:00', '2026-12-09 03:25:00'),
(180, 54, 4, 252000.00, 0.00, 'Penerimaan penjualan', '2026-12-09 03:50:00', '2026-12-09 03:50:00'),
(181, 54, 10, 0.00, 252000.00, 'Pendapatan penjualan', '2026-12-09 03:50:00', '2026-12-09 03:50:00'),
(182, 54, 12, 161611.77, 0.00, 'Harga pokok penjualan', '2026-12-09 03:50:00', '2026-12-09 03:50:00'),
(183, 54, 6, 0.00, 161611.77, 'Pengurangan persediaan', '2026-12-09 03:50:00', '2026-12-09 03:50:00'),
(184, 55, 5, 405000.00, 0.00, 'Penerimaan penjualan', '2026-12-09 04:45:00', '2026-12-09 04:45:00'),
(185, 55, 10, 0.00, 405000.00, 'Pendapatan penjualan', '2026-12-09 04:45:00', '2026-12-09 04:45:00'),
(186, 55, 12, 286274.11, 0.00, 'Harga pokok penjualan', '2026-12-09 04:45:00', '2026-12-09 04:45:00'),
(187, 55, 6, 0.00, 286274.11, 'Pengurangan persediaan', '2026-12-09 04:45:00', '2026-12-09 04:45:00'),
(188, 56, 5, 0.00, 405000.00, 'Pembalik: Penerimaan penjualan', '2026-12-09 05:10:00', '2026-12-09 05:10:00'),
(189, 56, 10, 405000.00, 0.00, 'Pembalik: Pendapatan penjualan', '2026-12-09 05:10:00', '2026-12-09 05:10:00'),
(190, 56, 12, 0.00, 286274.11, 'Pembalik: Harga pokok penjualan', '2026-12-09 05:10:00', '2026-12-09 05:10:00'),
(191, 56, 6, 286274.11, 0.00, 'Pembalik: Pengurangan persediaan', '2026-12-09 05:10:00', '2026-12-09 05:10:00'),
(192, 57, 5, 816000.00, 0.00, 'Penerimaan penjualan', '2026-12-09 06:20:00', '2026-12-09 06:20:00'),
(193, 57, 10, 0.00, 816000.00, 'Pendapatan penjualan', '2026-12-09 06:20:00', '2026-12-09 06:20:00'),
(194, 57, 12, 573741.97, 0.00, 'Harga pokok penjualan', '2026-12-09 06:20:00', '2026-12-09 06:20:00'),
(195, 57, 6, 0.00, 573741.97, 'Pengurangan persediaan', '2026-12-09 06:20:00', '2026-12-09 06:20:00'),
(196, 58, 5, 567000.00, 0.00, 'Penerimaan penjualan', '2026-12-09 07:55:00', '2026-12-09 07:55:00'),
(197, 58, 10, 0.00, 567000.00, 'Pendapatan penjualan', '2026-12-09 07:55:00', '2026-12-09 07:55:00'),
(198, 58, 12, 395600.00, 0.00, 'Harga pokok penjualan', '2026-12-09 07:55:00', '2026-12-09 07:55:00'),
(199, 58, 6, 0.00, 395600.00, 'Pengurangan persediaan', '2026-12-09 07:55:00', '2026-12-09 07:55:00'),
(200, 59, 5, 400000.00, 0.00, 'Penerimaan penjualan', '2026-12-09 09:15:00', '2026-12-09 09:15:00'),
(201, 59, 10, 0.00, 400000.00, 'Pendapatan penjualan', '2026-12-09 09:15:00', '2026-12-09 09:15:00'),
(202, 59, 12, 276000.00, 0.00, 'Harga pokok penjualan', '2026-12-09 09:15:00', '2026-12-09 09:15:00'),
(203, 59, 6, 0.00, 276000.00, 'Pengurangan persediaan', '2026-12-09 09:15:00', '2026-12-09 09:15:00'),
(204, 60, 4, 396500.00, 0.00, 'Penerimaan penjualan', '2026-12-10 03:15:00', '2026-12-10 03:15:00'),
(205, 60, 10, 0.00, 396500.00, 'Pendapatan penjualan', '2026-12-10 03:15:00', '2026-12-10 03:15:00'),
(206, 60, 12, 284900.27, 0.00, 'Harga pokok penjualan', '2026-12-10 03:15:00', '2026-12-10 03:15:00'),
(207, 60, 6, 0.00, 284900.27, 'Pengurangan persediaan', '2026-12-10 03:15:00', '2026-12-10 03:15:00'),
(208, 61, 5, 842000.00, 0.00, 'Penerimaan penjualan', '2026-12-10 05:10:00', '2026-12-10 05:10:00'),
(209, 61, 10, 0.00, 842000.00, 'Pendapatan penjualan', '2026-12-10 05:10:00', '2026-12-10 05:10:00'),
(210, 61, 12, 575000.00, 0.00, 'Harga pokok penjualan', '2026-12-10 05:10:00', '2026-12-10 05:10:00'),
(211, 61, 6, 0.00, 575000.00, 'Pengurangan persediaan', '2026-12-10 05:10:00', '2026-12-10 05:10:00'),
(212, 62, 4, 581000.00, 0.00, 'Penerimaan penjualan', '2026-12-10 07:20:00', '2026-12-10 07:20:00'),
(213, 62, 10, 0.00, 581000.00, 'Pendapatan penjualan', '2026-12-10 07:20:00', '2026-12-10 07:20:00'),
(214, 62, 12, 395726.69, 0.00, 'Harga pokok penjualan', '2026-12-10 07:20:00', '2026-12-10 07:20:00'),
(215, 62, 6, 0.00, 395726.69, 'Pengurangan persediaan', '2026-12-10 07:20:00', '2026-12-10 07:20:00'),
(216, 63, 5, 1788000.00, 0.00, 'Penerimaan penjualan', '2026-12-10 08:50:00', '2026-12-10 08:50:00'),
(217, 63, 10, 0.00, 1788000.00, 'Pendapatan penjualan', '2026-12-10 08:50:00', '2026-12-10 08:50:00'),
(218, 63, 12, 1272000.00, 0.00, 'Harga pokok penjualan', '2026-12-10 08:50:00', '2026-12-10 08:50:00'),
(219, 63, 6, 0.00, 1272000.00, 'Pengurangan persediaan', '2026-12-10 08:50:00', '2026-12-10 08:50:00'),
(220, 64, 14, 950000.00, 0.00, 'Iuran kebersihan, keamanan ruko & servis armada kirim', '2026-12-10 09:40:00', '2026-12-10 09:40:00'),
(221, 64, 4, 0.00, 950000.00, 'Iuran kebersihan, keamanan ruko & servis armada kirim', '2026-12-10 09:40:00', '2026-12-10 09:40:00'),
(222, 65, 6, 4270000.00, 0.00, NULL, '2026-12-11 02:40:00', '2026-12-11 02:40:00'),
(223, 65, 7, 0.00, 4270000.00, NULL, '2026-12-11 02:40:00', '2026-12-11 02:40:00'),
(224, 66, 7, 1455600.00, 0.00, NULL, '2026-12-11 03:15:00', '2026-12-11 03:15:00'),
(225, 66, 5, 0.00, 1455600.00, NULL, '2026-12-11 03:15:00', '2026-12-11 03:15:00'),
(226, 67, 1, 16433.33, 0.00, NULL, '2026-12-11 03:45:00', '2026-12-11 03:45:00'),
(227, 67, 6, 0.00, 16433.33, NULL, '2026-12-11 03:45:00', '2026-12-11 03:45:00'),
(228, 68, 4, 444000.00, 0.00, 'Penerimaan penjualan', '2026-12-11 04:20:00', '2026-12-11 04:20:00'),
(229, 68, 10, 0.00, 444000.00, 'Pendapatan penjualan', '2026-12-11 04:20:00', '2026-12-11 04:20:00'),
(230, 68, 12, 312000.00, 0.00, 'Harga pokok penjualan', '2026-12-11 04:20:00', '2026-12-11 04:20:00'),
(231, 68, 6, 0.00, 312000.00, 'Pengurangan persediaan', '2026-12-11 04:20:00', '2026-12-11 04:20:00'),
(232, 69, 5, 580000.00, 0.00, 'Penerimaan penjualan', '2026-12-11 06:05:00', '2026-12-11 06:05:00'),
(233, 69, 10, 0.00, 580000.00, 'Pendapatan penjualan', '2026-12-11 06:05:00', '2026-12-11 06:05:00'),
(234, 69, 12, 429990.59, 0.00, 'Harga pokok penjualan', '2026-12-11 06:05:00', '2026-12-11 06:05:00'),
(235, 69, 6, 0.00, 429990.59, 'Pengurangan persediaan', '2026-12-11 06:05:00', '2026-12-11 06:05:00'),
(236, 70, 4, 370000.00, 0.00, 'Penerimaan penjualan', '2026-12-11 07:40:00', '2026-12-11 07:40:00'),
(237, 70, 10, 0.00, 370000.00, 'Pendapatan penjualan', '2026-12-11 07:40:00', '2026-12-11 07:40:00'),
(238, 70, 12, 238500.00, 0.00, 'Harga pokok penjualan', '2026-12-11 07:40:00', '2026-12-11 07:40:00'),
(239, 70, 6, 0.00, 238500.00, 'Pengurangan persediaan', '2026-12-11 07:40:00', '2026-12-11 07:40:00'),
(240, 71, 4, 1236000.00, 0.00, 'Penerimaan penjualan', '2026-12-11 09:15:00', '2026-12-11 09:15:00'),
(241, 71, 10, 0.00, 1236000.00, 'Pendapatan penjualan', '2026-12-11 09:15:00', '2026-12-11 09:15:00'),
(242, 71, 12, 864000.00, 0.00, 'Harga pokok penjualan', '2026-12-11 09:15:00', '2026-12-11 09:15:00'),
(243, 71, 6, 0.00, 864000.00, 'Pengurangan persediaan', '2026-12-11 09:15:00', '2026-12-11 09:15:00'),
(244, 72, 4, 252000.00, 0.00, 'Penerimaan penjualan', '2026-12-12 03:30:00', '2026-12-12 03:30:00'),
(245, 72, 10, 0.00, 252000.00, 'Pendapatan penjualan', '2026-12-12 03:30:00', '2026-12-12 03:30:00'),
(246, 72, 12, 172137.93, 0.00, 'Harga pokok penjualan', '2026-12-12 03:30:00', '2026-12-12 03:30:00'),
(247, 72, 6, 0.00, 172137.93, 'Pengurangan persediaan', '2026-12-12 03:30:00', '2026-12-12 03:30:00'),
(248, 73, 5, 864000.00, 0.00, 'Penerimaan penjualan', '2026-12-12 05:15:00', '2026-12-12 05:15:00'),
(249, 73, 10, 0.00, 864000.00, 'Pendapatan penjualan', '2026-12-12 05:15:00', '2026-12-12 05:15:00'),
(250, 73, 12, 623437.50, 0.00, 'Harga pokok penjualan', '2026-12-12 05:15:00', '2026-12-12 05:15:00'),
(251, 73, 6, 0.00, 623437.50, 'Pengurangan persediaan', '2026-12-12 05:15:00', '2026-12-12 05:15:00'),
(252, 74, 4, 292500.00, 0.00, 'Penerimaan penjualan', '2026-12-12 07:30:00', '2026-12-12 07:30:00'),
(253, 74, 10, 0.00, 292500.00, 'Pendapatan penjualan', '2026-12-12 07:30:00', '2026-12-12 07:30:00'),
(254, 74, 12, 195000.00, 0.00, 'Harga pokok penjualan', '2026-12-12 07:30:00', '2026-12-12 07:30:00'),
(255, 74, 6, 0.00, 195000.00, 'Pengurangan persediaan', '2026-12-12 07:30:00', '2026-12-12 07:30:00'),
(256, 75, 5, 665000.00, 0.00, 'Penerimaan penjualan', '2026-12-12 09:05:00', '2026-12-12 09:05:00'),
(257, 75, 10, 0.00, 665000.00, 'Pendapatan penjualan', '2026-12-12 09:05:00', '2026-12-12 09:05:00'),
(258, 75, 12, 459553.47, 0.00, 'Harga pokok penjualan', '2026-12-12 09:05:00', '2026-12-12 09:05:00'),
(259, 75, 6, 0.00, 459553.47, 'Pengurangan persediaan', '2026-12-12 09:05:00', '2026-12-12 09:05:00'),
(260, 76, 6, 2390000.01, 0.00, NULL, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(261, 76, 7, 0.00, 2390000.00, NULL, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(262, 76, 13, 0.00, 0.01, 'Pembulatan HPP rata-rata', '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(263, 77, 7, 2000000.00, 0.00, NULL, '2026-12-13 03:25:00', '2026-12-13 03:25:00'),
(264, 77, 5, 0.00, 2000000.00, NULL, '2026-12-13 03:25:00', '2026-12-13 03:25:00'),
(265, 78, 4, 408000.00, 0.00, 'Penerimaan penjualan', '2026-12-13 03:50:00', '2026-12-13 03:50:00'),
(266, 78, 10, 0.00, 408000.00, 'Pendapatan penjualan', '2026-12-13 03:50:00', '2026-12-13 03:50:00'),
(267, 78, 12, 297000.00, 0.00, 'Harga pokok penjualan', '2026-12-13 03:50:00', '2026-12-13 03:50:00'),
(268, 78, 6, 0.00, 297000.00, 'Pengurangan persediaan', '2026-12-13 03:50:00', '2026-12-13 03:50:00'),
(269, 79, 5, 1063000.00, 0.00, 'Penerimaan penjualan', '2026-12-13 05:35:00', '2026-12-13 05:35:00'),
(270, 79, 10, 0.00, 1063000.00, 'Pendapatan penjualan', '2026-12-13 05:35:00', '2026-12-13 05:35:00'),
(271, 79, 12, 783507.35, 0.00, 'Harga pokok penjualan', '2026-12-13 05:35:00', '2026-12-13 05:35:00'),
(272, 79, 6, 0.00, 783507.35, 'Pengurangan persediaan', '2026-12-13 05:35:00', '2026-12-13 05:35:00'),
(273, 80, 4, 350000.00, 0.00, 'Penerimaan penjualan', '2026-12-13 07:40:00', '2026-12-13 07:40:00'),
(274, 80, 10, 0.00, 350000.00, 'Pendapatan penjualan', '2026-12-13 07:40:00', '2026-12-13 07:40:00'),
(275, 80, 12, 237000.00, 0.00, 'Harga pokok penjualan', '2026-12-13 07:40:00', '2026-12-13 07:40:00'),
(276, 80, 6, 0.00, 237000.00, 'Pengurangan persediaan', '2026-12-13 07:40:00', '2026-12-13 07:40:00'),
(277, 81, 4, 339000.00, 0.00, 'Penerimaan penjualan', '2026-12-13 09:15:00', '2026-12-13 09:15:00'),
(278, 81, 10, 0.00, 339000.00, 'Pendapatan penjualan', '2026-12-13 09:15:00', '2026-12-13 09:15:00'),
(279, 81, 12, 221661.02, 0.00, 'Harga pokok penjualan', '2026-12-13 09:15:00', '2026-12-13 09:15:00'),
(280, 81, 6, 0.00, 221661.02, 'Pengurangan persediaan', '2026-12-13 09:15:00', '2026-12-13 09:15:00'),
(281, 82, 7, 4500000.00, 0.00, NULL, '2026-12-14 01:40:00', '2026-12-14 01:40:00'),
(282, 82, 5, 0.00, 4500000.00, NULL, '2026-12-14 01:40:00', '2026-12-14 01:40:00'),
(283, 83, 7, 160000.00, 0.00, NULL, '2026-12-14 02:30:00', '2026-12-14 02:30:00'),
(284, 83, 6, 0.00, 160000.00, NULL, '2026-12-14 02:30:00', '2026-12-14 02:30:00'),
(285, 84, 4, 546000.00, 0.00, 'Penerimaan penjualan', '2026-12-14 03:45:00', '2026-12-14 03:45:00'),
(286, 84, 10, 0.00, 546000.00, 'Pendapatan penjualan', '2026-12-14 03:45:00', '2026-12-14 03:45:00'),
(287, 84, 12, 384750.00, 0.00, 'Harga pokok penjualan', '2026-12-14 03:45:00', '2026-12-14 03:45:00'),
(288, 84, 6, 0.00, 384750.00, 'Pengurangan persediaan', '2026-12-14 03:45:00', '2026-12-14 03:45:00'),
(289, 85, 5, 1334000.00, 0.00, 'Penerimaan penjualan', '2026-12-14 05:25:00', '2026-12-14 05:25:00'),
(290, 85, 10, 0.00, 1334000.00, 'Pendapatan penjualan', '2026-12-14 05:25:00', '2026-12-14 05:25:00'),
(291, 85, 12, 996660.40, 0.00, 'Harga pokok penjualan', '2026-12-14 05:25:00', '2026-12-14 05:25:00'),
(292, 85, 6, 0.00, 996660.40, 'Pengurangan persediaan', '2026-12-14 05:25:00', '2026-12-14 05:25:00'),
(293, 86, 4, 165000.00, 0.00, 'Penerimaan penjualan', '2026-12-14 07:30:00', '2026-12-14 07:30:00'),
(294, 86, 10, 0.00, 165000.00, 'Pendapatan penjualan', '2026-12-14 07:30:00', '2026-12-14 07:30:00'),
(295, 86, 12, 109334.11, 0.00, 'Harga pokok penjualan', '2026-12-14 07:30:00', '2026-12-14 07:30:00'),
(296, 86, 6, 0.00, 109334.11, 'Pengurangan persediaan', '2026-12-14 07:30:00', '2026-12-14 07:30:00'),
(297, 87, 5, 572000.00, 0.00, 'Penerimaan penjualan', '2026-12-14 09:00:00', '2026-12-14 09:00:00'),
(298, 87, 10, 0.00, 572000.00, 'Pendapatan penjualan', '2026-12-14 09:00:00', '2026-12-14 09:00:00'),
(299, 87, 12, 392000.00, 0.00, 'Harga pokok penjualan', '2026-12-14 09:00:00', '2026-12-14 09:00:00'),
(300, 87, 6, 0.00, 392000.00, 'Pengurangan persediaan', '2026-12-14 09:00:00', '2026-12-14 09:00:00'),
(301, 88, 5, 15000000.00, 0.00, 'Setoran uang tunai kasir minggu ke-2 ke Bank BCA', '2026-12-14 09:45:00', '2026-12-14 09:45:00'),
(302, 88, 4, 0.00, 15000000.00, 'Setoran uang tunai kasir minggu ke-2 ke Bank BCA', '2026-12-14 09:45:00', '2026-12-14 09:45:00'),
(303, 89, 6, 3480000.00, 0.00, NULL, '2026-12-15 02:40:00', '2026-12-15 02:40:00'),
(304, 89, 7, 0.00, 3480000.00, NULL, '2026-12-15 02:40:00', '2026-12-15 02:40:00'),
(305, 90, 7, 1200000.00, 0.00, NULL, '2026-12-15 03:15:00', '2026-12-15 03:15:00'),
(306, 90, 5, 0.00, 1200000.00, NULL, '2026-12-15 03:15:00', '2026-12-15 03:15:00'),
(307, 91, 1, 34305.89, 0.00, NULL, '2026-12-15 03:50:00', '2026-12-15 03:50:00'),
(308, 91, 6, 0.00, 34305.89, NULL, '2026-12-15 03:50:00', '2026-12-15 03:50:00'),
(309, 92, 4, 415000.00, 0.00, 'Penerimaan penjualan', '2026-12-15 04:20:00', '2026-12-15 04:20:00'),
(310, 92, 10, 0.00, 415000.00, 'Pendapatan penjualan', '2026-12-15 04:20:00', '2026-12-15 04:20:00'),
(311, 92, 12, 294505.75, 0.00, 'Harga pokok penjualan', '2026-12-15 04:20:00', '2026-12-15 04:20:00'),
(312, 92, 6, 0.00, 294505.75, 'Pengurangan persediaan', '2026-12-15 04:20:00', '2026-12-15 04:20:00'),
(313, 93, 5, 768000.00, 0.00, 'Penerimaan penjualan', '2026-12-15 06:05:00', '2026-12-15 06:05:00'),
(314, 93, 10, 0.00, 768000.00, 'Pendapatan penjualan', '2026-12-15 06:05:00', '2026-12-15 06:05:00'),
(315, 93, 12, 563625.00, 0.00, 'Harga pokok penjualan', '2026-12-15 06:05:00', '2026-12-15 06:05:00'),
(316, 93, 6, 0.00, 563625.00, 'Pengurangan persediaan', '2026-12-15 06:05:00', '2026-12-15 06:05:00'),
(317, 94, 4, 840000.00, 0.00, 'Penerimaan penjualan', '2026-12-15 07:40:00', '2026-12-15 07:40:00'),
(318, 94, 10, 0.00, 840000.00, 'Pendapatan penjualan', '2026-12-15 07:40:00', '2026-12-15 07:40:00'),
(319, 94, 12, 583411.77, 0.00, 'Harga pokok penjualan', '2026-12-15 07:40:00', '2026-12-15 07:40:00'),
(320, 94, 6, 0.00, 583411.77, 'Pengurangan persediaan', '2026-12-15 07:40:00', '2026-12-15 07:40:00'),
(321, 95, 5, 472000.00, 0.00, 'Penerimaan penjualan', '2026-12-15 09:05:00', '2026-12-15 09:05:00'),
(322, 95, 10, 0.00, 472000.00, 'Pendapatan penjualan', '2026-12-15 09:05:00', '2026-12-15 09:05:00'),
(323, 95, 12, 326000.00, 0.00, 'Harga pokok penjualan', '2026-12-15 09:05:00', '2026-12-15 09:05:00'),
(324, 95, 6, 0.00, 326000.00, 'Pengurangan persediaan', '2026-12-15 09:05:00', '2026-12-15 09:05:00'),
(325, 96, 14, 2250000.00, 0.00, 'Uang makan, transport & insentif mingguan kasir & gudang', '2026-12-15 09:45:00', '2026-12-15 09:45:00'),
(326, 96, 4, 0.00, 2250000.00, 'Uang makan, transport & insentif mingguan kasir & gudang', '2026-12-15 09:45:00', '2026-12-15 09:45:00'),
(327, 97, 6, 4212000.01, 0.00, NULL, '2026-12-16 02:40:00', '2026-12-16 02:40:00'),
(328, 97, 7, 0.00, 4212000.00, NULL, '2026-12-16 02:40:00', '2026-12-16 02:40:00'),
(329, 97, 13, 0.00, 0.01, 'Pembulatan HPP rata-rata', '2026-12-16 02:40:00', '2026-12-16 02:40:00'),
(330, 98, 4, 714000.00, 0.00, 'Penerimaan penjualan', '2026-12-16 03:20:00', '2026-12-16 03:20:00'),
(331, 98, 10, 0.00, 714000.00, 'Pendapatan penjualan', '2026-12-16 03:20:00', '2026-12-16 03:20:00'),
(332, 98, 12, 507577.54, 0.00, 'Harga pokok penjualan', '2026-12-16 03:20:00', '2026-12-16 03:20:00'),
(333, 98, 6, 0.00, 507577.54, 'Pengurangan persediaan', '2026-12-16 03:20:00', '2026-12-16 03:20:00'),
(334, 99, 5, 520000.00, 0.00, 'Penerimaan penjualan', '2026-12-16 04:45:00', '2026-12-16 04:45:00'),
(335, 99, 10, 0.00, 520000.00, 'Pendapatan penjualan', '2026-12-16 04:45:00', '2026-12-16 04:45:00'),
(336, 99, 12, 351521.74, 0.00, 'Harga pokok penjualan', '2026-12-16 04:45:00', '2026-12-16 04:45:00'),
(337, 99, 6, 0.00, 351521.74, 'Pengurangan persediaan', '2026-12-16 04:45:00', '2026-12-16 04:45:00'),
(338, 100, 4, 523000.00, 0.00, 'Penerimaan penjualan', '2026-12-16 06:15:00', '2026-12-16 06:15:00'),
(339, 100, 10, 0.00, 523000.00, 'Pendapatan penjualan', '2026-12-16 06:15:00', '2026-12-16 06:15:00'),
(340, 100, 12, 377793.79, 0.00, 'Harga pokok penjualan', '2026-12-16 06:15:00', '2026-12-16 06:15:00'),
(341, 100, 6, 0.00, 377793.79, 'Pengurangan persediaan', '2026-12-16 06:15:00', '2026-12-16 06:15:00'),
(342, 101, 4, 0.00, 523000.00, 'Pembalik: Penerimaan penjualan', '2026-12-16 06:50:00', '2026-12-16 06:50:00'),
(343, 101, 10, 523000.00, 0.00, 'Pembalik: Pendapatan penjualan', '2026-12-16 06:50:00', '2026-12-16 06:50:00'),
(344, 101, 12, 0.00, 377793.79, 'Pembalik: Harga pokok penjualan', '2026-12-16 06:50:00', '2026-12-16 06:50:00'),
(345, 101, 6, 377793.79, 0.00, 'Pembalik: Pengurangan persediaan', '2026-12-16 06:50:00', '2026-12-16 06:50:00'),
(346, 102, 5, 1345000.00, 0.00, 'Penerimaan penjualan', '2026-12-16 07:40:00', '2026-12-16 07:40:00'),
(347, 102, 10, 0.00, 1345000.00, 'Pendapatan penjualan', '2026-12-16 07:40:00', '2026-12-16 07:40:00'),
(348, 102, 12, 957000.00, 0.00, 'Harga pokok penjualan', '2026-12-16 07:40:00', '2026-12-16 07:40:00'),
(349, 102, 6, 0.00, 957000.00, 'Pengurangan persediaan', '2026-12-16 07:40:00', '2026-12-16 07:40:00'),
(350, 103, 4, 454000.00, 0.00, 'Penerimaan penjualan', '2026-12-16 09:10:00', '2026-12-16 09:10:00'),
(351, 103, 10, 0.00, 454000.00, 'Pendapatan penjualan', '2026-12-16 09:10:00', '2026-12-16 09:10:00'),
(352, 103, 12, 306000.00, 0.00, 'Harga pokok penjualan', '2026-12-16 09:10:00', '2026-12-16 09:10:00'),
(353, 103, 6, 0.00, 306000.00, 'Pengurangan persediaan', '2026-12-16 09:10:00', '2026-12-16 09:10:00'),
(354, 104, 6, 835000.00, 0.00, NULL, '2026-12-17 02:50:00', '2026-12-17 02:50:00'),
(355, 104, 7, 0.00, 835000.00, NULL, '2026-12-17 02:50:00', '2026-12-17 02:50:00'),
(356, 105, 4, 492000.00, 0.00, 'Penerimaan penjualan', '2026-12-17 04:15:00', '2026-12-17 04:15:00'),
(357, 105, 10, 0.00, 492000.00, 'Pendapatan penjualan', '2026-12-17 04:15:00', '2026-12-17 04:15:00'),
(358, 105, 12, 368250.00, 0.00, 'Harga pokok penjualan', '2026-12-17 04:15:00', '2026-12-17 04:15:00'),
(359, 105, 6, 0.00, 368250.00, 'Pengurangan persediaan', '2026-12-17 04:15:00', '2026-12-17 04:15:00'),
(360, 106, 5, 843000.00, 0.00, 'Penerimaan penjualan', '2026-12-17 05:55:00', '2026-12-17 05:55:00'),
(361, 106, 10, 0.00, 843000.00, 'Pendapatan penjualan', '2026-12-17 05:55:00', '2026-12-17 05:55:00'),
(362, 106, 12, 605582.56, 0.00, 'Harga pokok penjualan', '2026-12-17 05:55:00', '2026-12-17 05:55:00'),
(363, 106, 6, 0.00, 605582.56, 'Pengurangan persediaan', '2026-12-17 05:55:00', '2026-12-17 05:55:00'),
(364, 107, 4, 843000.00, 0.00, 'Penerimaan penjualan', '2026-12-17 07:35:00', '2026-12-17 07:35:00'),
(365, 107, 10, 0.00, 843000.00, 'Pendapatan penjualan', '2026-12-17 07:35:00', '2026-12-17 07:35:00'),
(366, 107, 12, 588000.00, 0.00, 'Harga pokok penjualan', '2026-12-17 07:35:00', '2026-12-17 07:35:00'),
(367, 107, 6, 0.00, 588000.00, 'Pengurangan persediaan', '2026-12-17 07:35:00', '2026-12-17 07:35:00'),
(368, 108, 5, 444000.00, 0.00, 'Penerimaan penjualan', '2026-12-17 09:00:00', '2026-12-17 09:00:00'),
(369, 108, 10, 0.00, 444000.00, 'Pendapatan penjualan', '2026-12-17 09:00:00', '2026-12-17 09:00:00'),
(370, 108, 12, 312853.45, 0.00, 'Harga pokok penjualan', '2026-12-17 09:00:00', '2026-12-17 09:00:00'),
(371, 108, 6, 0.00, 312853.45, 'Pengurangan persediaan', '2026-12-17 09:00:00', '2026-12-17 09:00:00'),
(372, 109, 8, 5000000.00, 0.00, 'Pengambilan prive pemilik toko Desember 2026', '2026-12-17 09:45:00', '2026-12-17 09:45:00'),
(373, 109, 5, 0.00, 5000000.00, 'Pengambilan prive pemilik toko Desember 2026', '2026-12-17 09:45:00', '2026-12-17 09:45:00'),
(374, 110, 4, 431000.00, 0.00, 'Penerimaan penjualan', '2026-12-18 02:30:00', '2026-12-18 02:30:00'),
(375, 110, 10, 0.00, 431000.00, 'Pendapatan penjualan', '2026-12-18 02:30:00', '2026-12-18 02:30:00'),
(376, 110, 12, 283270.76, 0.00, 'Harga pokok penjualan', '2026-12-18 02:30:00', '2026-12-18 02:30:00'),
(377, 110, 6, 0.00, 283270.76, 'Pengurangan persediaan', '2026-12-18 02:30:00', '2026-12-18 02:30:00'),
(378, 111, 5, 912000.00, 0.00, 'Penerimaan penjualan', '2026-12-18 04:35:00', '2026-12-18 04:35:00'),
(379, 111, 10, 0.00, 912000.00, 'Pendapatan penjualan', '2026-12-18 04:35:00', '2026-12-18 04:35:00'),
(380, 111, 12, 668747.85, 0.00, 'Harga pokok penjualan', '2026-12-18 04:35:00', '2026-12-18 04:35:00'),
(381, 111, 6, 0.00, 668747.85, 'Pengurangan persediaan', '2026-12-18 04:35:00', '2026-12-18 04:35:00'),
(382, 112, 4, 1044000.00, 0.00, 'Penerimaan penjualan', '2026-12-18 07:15:00', '2026-12-18 07:15:00'),
(383, 112, 10, 0.00, 1044000.00, 'Pendapatan penjualan', '2026-12-18 07:15:00', '2026-12-18 07:15:00'),
(384, 112, 12, 726481.93, 0.00, 'Harga pokok penjualan', '2026-12-18 07:15:00', '2026-12-18 07:15:00'),
(385, 112, 6, 0.00, 726481.93, 'Pengurangan persediaan', '2026-12-18 07:15:00', '2026-12-18 07:15:00'),
(386, 113, 5, 379500.00, 0.00, 'Penerimaan penjualan', '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(387, 113, 10, 0.00, 379500.00, 'Pendapatan penjualan', '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(388, 113, 12, 266709.16, 0.00, 'Harga pokok penjualan', '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(389, 113, 6, 0.00, 266709.16, 'Pengurangan persediaan', '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(390, 114, 14, 8500000.00, 0.00, 'Gaji pokok & tunjangan staf kasir dan gudang Desember 2026', '2026-12-18 09:50:00', '2026-12-18 09:50:00'),
(391, 114, 5, 0.00, 8500000.00, 'Gaji pokok & tunjangan staf kasir dan gudang Desember 2026', '2026-12-18 09:50:00', '2026-12-18 09:50:00'),
(392, 115, 4, 564000.00, 0.00, 'Penerimaan penjualan', '2026-12-18 18:13:19', '2026-12-18 18:13:19'),
(393, 115, 10, 0.00, 564000.00, 'Pendapatan penjualan', '2026-12-18 18:13:19', '2026-12-18 18:13:19'),
(394, 115, 12, 390000.00, 0.00, 'Harga pokok penjualan', '2026-12-18 18:13:19', '2026-12-18 18:13:19'),
(395, 115, 6, 0.00, 390000.00, 'Pengurangan persediaan', '2026-12-18 18:13:19', '2026-12-18 18:13:19'),
(396, 116, 5, 886000.00, 0.00, 'Penerimaan penjualan', '2026-12-18 18:25:19', '2026-12-18 18:25:19'),
(397, 116, 10, 0.00, 886000.00, 'Pendapatan penjualan', '2026-12-18 18:25:19', '2026-12-18 18:25:19'),
(398, 116, 12, 625577.54, 0.00, 'Harga pokok penjualan', '2026-12-18 18:25:19', '2026-12-18 18:25:19'),
(399, 116, 6, 0.00, 625577.54, 'Pengurangan persediaan', '2026-12-18 18:25:19', '2026-12-18 18:25:19'),
(400, 117, 4, 280000.00, 0.00, 'Penerimaan penjualan', '2026-12-18 18:37:19', '2026-12-18 18:37:19'),
(401, 117, 10, 0.00, 280000.00, 'Pendapatan penjualan', '2026-12-18 18:37:19', '2026-12-18 18:37:19'),
(402, 117, 12, 183167.06, 0.00, 'Harga pokok penjualan', '2026-12-18 18:37:19', '2026-12-18 18:37:19'),
(403, 117, 6, 0.00, 183167.06, 'Pengurangan persediaan', '2026-12-18 18:37:19', '2026-12-18 18:37:19'),
(404, 118, 5, 896500.00, 0.00, 'Penerimaan penjualan', '2026-12-18 18:49:19', '2026-12-18 18:49:19'),
(405, 118, 10, 0.00, 896500.00, 'Pendapatan penjualan', '2026-12-18 18:49:19', '2026-12-18 18:49:19'),
(406, 118, 12, 634625.00, 0.00, 'Harga pokok penjualan', '2026-12-18 18:49:19', '2026-12-18 18:49:19'),
(407, 118, 6, 0.00, 634625.00, 'Pengurangan persediaan', '2026-12-18 18:49:19', '2026-12-18 18:49:19'),
(408, 119, 4, 579000.00, 0.00, 'Penerimaan penjualan', '2026-12-18 19:01:19', '2026-12-18 19:01:19'),
(409, 119, 10, 0.00, 579000.00, 'Pendapatan penjualan', '2026-12-18 19:01:19', '2026-12-18 19:01:19'),
(410, 119, 12, 392000.00, 0.00, 'Harga pokok penjualan', '2026-12-18 19:01:19', '2026-12-18 19:01:19'),
(411, 119, 6, 0.00, 392000.00, 'Pengurangan persediaan', '2026-12-18 19:01:19', '2026-12-18 19:01:19');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_10_07_000001_create_master_data_tables', 1),
(5, '2026_10_07_000002_create_accounting_tables', 1),
(6, '2026_10_07_000003_create_purchasing_tables', 1),
(7, '2026_10_07_000004_create_sales_inventory_cash_tables', 1),
(8, '2026_10_29_000001_add_allows_decimal_to_units_table', 1),
(9, '2026_11_09_000001_create_product_batches_table', 1),
(10, '2026_12_03_000001_sync_erd_columns', 1),
(11, '2026_12_05_000001_drop_cash_transactions_table', 1),
(12, '2026_12_10_000001_apply_post_review_revisions', 1),
(13, '2026_12_11_000001_add_audit_trail_and_sale_payment_proofs', 1);

-- --------------------------------------------------------

--
-- Table structure for table `opening_balance_items`
--

CREATE TABLE `opening_balance_items` (
  `id` bigint UNSIGNED NOT NULL,
  `cutoff_date` date NOT NULL,
  `status` enum('draft','locked') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `item_type` enum('cash_bank','other_asset','inventory','payable','receivable') COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_id` bigint UNSIGNED DEFAULT NULL,
  `product_id` bigint UNSIGNED DEFAULT NULL,
  `product_batch_id` bigint UNSIGNED DEFAULT NULL,
  `supplier_id` bigint UNSIGNED DEFAULT NULL,
  `counterparty_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_number` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `qty` int DEFAULT NULL,
  `unit_cost` decimal(18,4) DEFAULT NULL,
  `amount` decimal(18,2) NOT NULL DEFAULT '0.00',
  `paid_amount` decimal(18,2) NOT NULL DEFAULT '0.00',
  `journal_id` bigint UNSIGNED DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `locked_at` datetime DEFAULT NULL,
  `locked_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `opening_balance_items`
--

INSERT INTO `opening_balance_items` (`id`, `cutoff_date`, `status`, `item_type`, `account_id`, `product_id`, `product_batch_id`, `supplier_id`, `counterparty_name`, `reference_number`, `due_date`, `qty`, `unit_cost`, `amount`, `paid_amount`, `journal_id`, `notes`, `created_by`, `locked_at`, `locked_by`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, '2026-11-30', 'locked', 'cash_bank', 4, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 45000000.00, 0.00, 1, 'Saldo kas fisik toko per 30 Nov 2026', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(2, '2026-11-30', 'locked', 'cash_bank', 5, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 185000000.00, 0.00, 1, 'Saldo rekening BCA operasional per 30 Nov 2026', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(3, '2026-11-30', 'locked', 'inventory', 6, 1, 1, NULL, NULL, NULL, NULL, 200, 5200.0000, 1040000.00, 0.00, 1, '4 rol awal @ 50m', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(4, '2026-11-30', 'locked', 'inventory', 6, 2, 5, NULL, NULL, NULL, NULL, 150, 7400.0000, 1110000.00, 0.00, 1, '3 rol awal @ 50m', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(5, '2026-11-30', 'locked', 'inventory', 6, 3, 8, NULL, NULL, NULL, NULL, 150, 6900.0000, 1035000.00, 0.00, 1, '3 rol awal @ 50m', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(6, '2026-11-30', 'locked', 'inventory', 6, 4, 11, NULL, NULL, NULL, NULL, 200, 8600.0000, 1720000.00, 0.00, 1, '4 rol awal @ 50m', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(7, '2026-11-30', 'locked', 'inventory', 6, 5, 15, NULL, NULL, NULL, NULL, 300, 2500.0000, 750000.00, 0.00, 1, '3 rol awal @ 100m', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(8, '2026-11-30', 'locked', 'inventory', 6, 6, 18, NULL, NULL, NULL, NULL, 150, 4400.0000, 660000.00, 0.00, 1, '3 rol awal @ 50m', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(9, '2026-11-30', 'locked', 'inventory', 6, 7, 21, NULL, NULL, NULL, NULL, 72, 20000.0000, 1440000.00, 0.00, 1, 'Stok awal 6 box (72 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(10, '2026-11-30', 'locked', 'inventory', 6, 8, 22, NULL, NULL, NULL, NULL, 60, 25000.0000, 1500000.00, 0.00, 1, 'Stok awal 5 box (60 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(11, '2026-11-30', 'locked', 'inventory', 6, 9, 23, NULL, NULL, NULL, NULL, 72, 28500.0000, 2052000.00, 0.00, 1, 'Stok awal 6 box (72 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(12, '2026-11-30', 'locked', 'inventory', 6, 10, 24, NULL, NULL, NULL, NULL, 36, 50000.0000, 1800000.00, 0.00, 1, 'Stok awal 3 dus (36 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(13, '2026-11-30', 'locked', 'inventory', 6, 11, 25, NULL, NULL, NULL, NULL, 60, 26000.0000, 1560000.00, 0.00, 1, 'Stok awal 5 box (60 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(14, '2026-11-30', 'locked', 'inventory', 6, 12, 26, NULL, NULL, NULL, NULL, 40, 38000.0000, 1520000.00, 0.00, 1, 'Stok awal 4 box (40 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(15, '2026-11-30', 'locked', 'inventory', 6, 13, 27, NULL, NULL, NULL, NULL, 40, 33000.0000, 1320000.00, 0.00, 1, 'Stok awal 2 dus (40 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(16, '2026-11-30', 'locked', 'inventory', 6, 14, 28, NULL, NULL, NULL, NULL, 20, 92000.0000, 1840000.00, 0.00, 1, 'Stok awal 2 dus (20 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(17, '2026-11-30', 'locked', 'inventory', 6, 15, 29, NULL, NULL, NULL, NULL, 84, 9500.0000, 798000.00, 0.00, 1, 'Stok awal 7 box (84 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(18, '2026-11-30', 'locked', 'inventory', 6, 16, 30, NULL, NULL, NULL, NULL, 36, 44000.0000, 1584000.00, 0.00, 1, 'Stok awal 3 box (36 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(19, '2026-11-30', 'locked', 'inventory', 6, 17, 31, NULL, NULL, NULL, NULL, 48, 45000.0000, 2160000.00, 0.00, 1, 'Stok awal 4 box (48 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(20, '2026-11-30', 'locked', 'inventory', 6, 18, 32, NULL, NULL, NULL, NULL, 48, 46500.0000, 2232000.00, 0.00, 1, 'Stok awal 4 box (48 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(21, '2026-11-30', 'locked', 'inventory', 6, 19, 33, NULL, NULL, NULL, NULL, 36, 47500.0000, 1710000.00, 0.00, 1, 'Stok awal 3 box (36 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(22, '2026-11-30', 'locked', 'inventory', 6, 20, 34, NULL, NULL, NULL, NULL, 36, 49500.0000, 1782000.00, 0.00, 1, 'Stok awal 3 box (36 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(23, '2026-11-30', 'locked', 'inventory', 6, 21, 35, NULL, NULL, NULL, NULL, 20, 275000.0000, 5500000.00, 0.00, 1, 'Stok awal 20 pcs', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(24, '2026-11-30', 'locked', 'inventory', 6, 22, 36, NULL, NULL, NULL, NULL, 30, 23000.0000, 690000.00, 0.00, 1, 'Stok awal 3 dus (30 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(25, '2026-11-30', 'locked', 'inventory', 6, 23, 37, NULL, NULL, NULL, NULL, 70, 12500.0000, 875000.00, 0.00, 1, 'Stok awal 7 box (70 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(26, '2026-11-30', 'locked', 'inventory', 6, 24, 38, NULL, NULL, NULL, NULL, 60, 16000.0000, 960000.00, 0.00, 1, 'Stok awal 6 box (60 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(27, '2026-11-30', 'locked', 'inventory', 6, 25, 39, NULL, NULL, NULL, NULL, 70, 15000.0000, 1050000.00, 0.00, 1, 'Stok awal 7 box (70 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(28, '2026-11-30', 'locked', 'inventory', 6, 26, 40, NULL, NULL, NULL, NULL, 36, 43000.0000, 1548000.00, 0.00, 1, 'Stok awal 3 dus (36 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(29, '2026-11-30', 'locked', 'inventory', 6, 27, 41, NULL, NULL, NULL, NULL, 20, 66000.0000, 1320000.00, 0.00, 1, 'Stok awal 2 dus (20 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(30, '2026-11-30', 'locked', 'inventory', 6, 28, 42, NULL, NULL, NULL, NULL, 80, 8500.0000, 680000.00, 0.00, 1, 'Stok awal 4 box (80 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(31, '2026-11-30', 'locked', 'inventory', 6, 29, 43, NULL, NULL, NULL, NULL, 48, 17000.0000, 816000.00, 0.00, 1, 'Stok awal 4 box (48 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(32, '2026-11-30', 'locked', 'inventory', 6, 30, 44, NULL, NULL, NULL, NULL, 100, 11000.0000, 1100000.00, 0.00, 1, 'Stok awal 4 pak (100 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(33, '2026-11-30', 'locked', 'inventory', 6, 31, 45, NULL, NULL, NULL, NULL, 120, 900.0000, 108000.00, 0.00, 1, 'Stok awal 120 pcs', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(34, '2026-11-30', 'locked', 'inventory', 6, 32, 46, NULL, NULL, NULL, NULL, 120, 2100.0000, 252000.00, 0.00, 1, 'Stok awal 6 pak (120 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(35, '2026-11-30', 'locked', 'inventory', 6, 33, 47, NULL, NULL, NULL, NULL, 96, 7200.0000, 691200.00, 0.00, 1, 'Stok awal 8 lusin (96 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(36, '2026-11-30', 'locked', 'inventory', 6, 34, 48, NULL, NULL, NULL, NULL, 60, 9000.0000, 540000.00, 0.00, 1, 'Stok awal 6 pak (60 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(37, '2026-11-30', 'locked', 'inventory', 6, 35, 49, NULL, NULL, NULL, NULL, 48, 12000.0000, 576000.00, 0.00, 1, 'Stok awal 4 lusin (48 pcs)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(38, '2026-11-30', 'locked', 'inventory', 6, 36, 50, NULL, NULL, NULL, NULL, 20, 172000.0000, 3440000.00, 0.00, 1, 'Stok awal 5 dus (20 unit)', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(39, '2026-11-30', 'locked', 'payable', 7, NULL, NULL, 1, NULL, 'INV-OLD-2026-101', '2026-12-22', NULL, NULL, 9500000.00, 4500000.00, 1, 'Sisa tagihan kabel rol nota lama November 2026', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-12-14 01:40:00', 1),
(40, '2026-11-30', 'locked', 'payable', 7, NULL, NULL, 2, NULL, 'INV-OLD-2026-108', '2026-12-26', NULL, NULL, 7800000.00, 0.00, 1, 'Sisa tagihan MCB & panel Schneider nota lama', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00', 1),
(41, '2026-11-30', 'locked', 'payable', 7, NULL, NULL, 3, NULL, 'INV-OLD-2026-112', '2026-12-05', NULL, NULL, 6200000.00, 6200000.00, 1, 'Sisa tagihan lampu LED nota lama November 2026', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-12-02 01:40:00', 1),
(42, '2026-11-30', 'locked', 'payable', 7, NULL, NULL, 4, NULL, 'INV-OLD-2026-115', '2026-12-10', NULL, NULL, 5000000.00, 5000000.00, 1, 'Sisa tagihan saklar & stop kontak Broco/Uticon', 1, '2026-11-30 17:00:00', 1, '2026-11-30 10:00:00', '2026-12-08 01:40:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint UNSIGNED NOT NULL,
  `sku` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `base_unit_id` bigint UNSIGNED NOT NULL,
  `min_stock` decimal(15,4) NOT NULL DEFAULT '0.0000',
  `current_stock` decimal(15,4) NOT NULL DEFAULT '0.0000',
  `current_hpp` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `sku`, `name`, `base_unit_id`, `min_stock`, `current_stock`, `current_hpp`, `is_active`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 'KBL-NYM-2X15', 'Kabel NYM 2x1.5 mm² Eterna', 2, 100.0000, 245.0000, 5477.7778, 1, '2026-11-30 01:00:00', '2026-12-18 09:00:00', 4),
(2, 'KBL-NYM-2X25', 'Kabel NYM 2x2.5 mm² Eterna', 2, 100.0000, 245.0000, 7712.5000, 1, '2026-11-30 01:00:00', '2026-12-17 05:55:00', 3),
(3, 'KBL-NYM-3X15', 'Kabel NYM 3x1.5 mm² Supreme', 2, 100.0000, 115.0000, 6900.0000, 1, '2026-11-30 01:00:00', '2026-12-18 02:30:00', 3),
(4, 'KBL-NYM-3X25', 'Kabel NYM 3x2.5 mm² Supreme', 2, 100.0000, 220.0000, 8920.0000, 1, '2026-11-30 01:00:00', '2026-12-18 18:49:19', 4),
(5, 'KBL-NYA-1X15', 'Kabel NYA 1.5 mm² Tunggal Merah/Biru', 2, 100.0000, 410.0000, 2630.4348, 1, '2026-11-30 01:00:00', '2026-12-16 04:45:00', 3),
(6, 'KBL-NYYHY-2X075', 'Kabel NYYHY 2x0.75 mm² Serabut Hitam', 2, 50.0000, 85.0000, 4400.0000, 1, '2026-11-30 01:00:00', '2026-12-18 18:37:19', 3),
(7, 'LMP-LED-7W', 'Lampu LED Philips MyCare 7W Putih', 1, 24.0000, 80.0000, 20000.0000, 1, '2026-11-30 01:00:00', '2026-12-18 18:13:19', 3),
(8, 'LMP-LED-10W', 'Lampu LED Philips MyCare 10W Putih', 1, 24.0000, 84.0000, 25937.5000, 1, '2026-11-30 01:00:00', '2026-12-17 04:15:00', 3),
(9, 'LMP-LED-12W', 'Lampu LED Philips MyCare 12W Putih', 1, 24.0000, 56.0000, 29953.1250, 1, '2026-11-30 01:00:00', '2026-12-18 18:49:19', 4),
(10, 'LMP-LED-19W', 'Lampu LED Philips TrueForce 19W', 1, 12.0000, 52.0000, 51551.7241, 1, '2026-11-30 01:00:00', '2026-12-18 04:35:00', 3),
(11, 'LMP-HNC-15W', 'Lampu LED Hannochs Nova 15W', 1, 24.0000, 72.0000, 27000.0000, 1, '2026-11-30 01:00:00', '2026-12-18 18:13:19', 3),
(12, 'LMP-PNL-12W', 'Lampu Downlight LED Panel Inbow 12W', 1, 15.0000, 52.0000, 39125.0000, 1, '2026-11-30 01:00:00', '2026-12-17 09:00:00', 4),
(13, 'LMP-TL-18W', 'Lampu TL LED Ecofit 18W 120cm', 1, 20.0000, 70.0000, 33000.0000, 1, '2026-11-30 01:00:00', '2026-12-16 09:10:00', 4),
(14, 'LMP-SRT-50W', 'Lampu Sorot Floodlight LED 50W IP65', 1, 12.0000, 9.0000, 92000.0000, 1, '2026-11-30 01:00:00', '2026-12-18 18:25:19', 3),
(15, 'LMP-FIT-1210', 'Fitting Plafon Broco 1210 Cream', 1, 24.0000, 52.0000, 9500.0000, 1, '2026-11-30 01:00:00', '2026-12-17 04:15:00', 3),
(16, 'MCB-SCH-4A', 'MCB Schneider Domae 4A 1P', 1, 12.0000, 58.0000, 44562.5000, 1, '2026-11-30 01:00:00', '2026-12-18 07:15:00', 4),
(17, 'MCB-SCH-6A', 'MCB Schneider Domae 6A 1P', 1, 12.0000, 44.0000, 45888.3666, 1, '2026-11-30 01:00:00', '2026-12-18 07:15:00', 4),
(18, 'MCB-SCH-10A', 'MCB Schneider Domae 10A 1P', 1, 12.0000, 90.0000, 51596.2567, 1, '2026-11-30 01:00:00', '2026-12-18 18:25:19', 3),
(19, 'MCB-SCH-16A', 'MCB Schneider Domae 16A 1P', 1, 12.0000, 48.0000, 47500.0000, 1, '2026-11-30 01:00:00', '2026-12-18 19:01:19', 4),
(20, 'MCB-SCH-20A', 'MCB Schneider Domae 20A 1P', 1, 12.0000, 24.0000, 49500.0000, 1, '2026-11-30 01:00:00', '2026-12-16 03:20:00', 3),
(21, 'MCB-ELCB-25A', 'ELCB Schneider Domae 25A 30mA', 1, 8.0000, 6.0000, 275000.0000, 1, '2026-11-30 01:00:00', '2026-12-16 07:40:00', 4),
(22, 'MCB-BOX-4G', 'Box MCB 4 Grup Inbow Presto', 1, 10.0000, 41.0000, 23000.0000, 1, '2026-11-30 01:00:00', '2026-12-18 07:15:00', 4),
(23, 'SKL-BRC-01', 'Saklar Tunggal Inbow Broco Galleo', 1, 20.0000, 82.0000, 13017.2414, 1, '2026-11-30 01:00:00', '2026-12-17 09:00:00', 4),
(24, 'SKL-BRC-02', 'Saklar Seri / Ganda Inbow Broco Galleo', 1, 20.0000, 60.0000, 16220.5882, 1, '2026-11-30 01:00:00', '2026-12-18 09:00:00', 4),
(25, 'STK-BRC-01', 'Stop Kontak Inbow CP Broco Galleo', 1, 20.0000, 84.0000, 15610.1695, 1, '2026-11-30 01:00:00', '2026-12-18 02:30:00', 3),
(26, 'STK-UTC-4L', 'Stop Kontak 4 Lubang + Kabel 3m Uticon', 1, 12.0000, 48.0000, 43000.0000, 1, '2026-11-30 01:00:00', '2026-12-18 18:49:19', 4),
(27, 'STK-UTC-6L', 'Stop Kontak 6 Lubang Saklar Individu Uticon', 1, 12.0000, 8.0000, 66000.0000, 1, '2026-11-30 01:00:00', '2026-12-18 18:25:19', 3),
(28, 'STK-ARD-BRC', 'Steker Arde Bulat Broco', 1, 20.0000, 76.0000, 8500.0000, 1, '2026-11-30 01:00:00', '2026-12-18 18:13:19', 3),
(29, 'STK-TM3-UTC', 'Steker T-Multi 3 Arah Uticon', 1, 12.0000, 28.0000, 17000.0000, 1, '2026-11-30 01:00:00', '2026-12-18 19:01:19', 4),
(30, 'AKS-PIP-20', 'Pipa Conduit PVC 20mm 2.9m Clipsal', 1, 25.0000, 85.0000, 11000.0000, 1, '2026-11-30 01:00:00', '2026-12-16 04:45:00', 3),
(31, 'AKS-KLM-20', 'Klem Pipa Conduit 20mm', 1, 50.0000, 180.0000, 900.0000, 1, '2026-11-30 01:00:00', '2026-12-18 19:01:19', 4),
(32, 'AKS-INB-PVC', 'Inbow Dus / Mangkok Saklar PVC', 1, 40.0000, 136.0000, 2100.0000, 1, '2026-11-30 01:00:00', '2026-12-18 19:01:19', 4),
(33, 'AKS-ISO-NTO', 'Isolasi Listrik Nitto Hitam 3/4\"', 1, 24.0000, 125.0000, 6861.1765, 1, '2026-11-30 01:00:00', '2026-12-18 18:37:19', 3),
(34, 'AKS-TIE-20', 'Cable Ties Nylon 20cm Putih', 1, 15.0000, 40.0000, 9000.0000, 1, '2026-11-30 01:00:00', '2026-12-18 18:37:19', 3),
(35, 'AKS-TSP-TKR', 'Tespen Listrik Standar Tekiro', 1, 12.0000, 60.0000, 12000.0000, 1, '2026-11-30 01:00:00', '2026-12-17 07:35:00', 4),
(36, 'PRL-EXH-10', 'Exhaust Fan Dinding 10\" Maspion', 8, 8.0000, 6.0000, 172000.0000, 1, '2026-11-30 01:00:00', '2026-12-17 07:35:00', 4);

-- --------------------------------------------------------

--
-- Table structure for table `product_batches`
--

CREATE TABLE `product_batches` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `source_type` enum('goods_receipt','opening_balance','adjustment') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'goods_receipt',
  `goods_receipt_id` bigint UNSIGNED DEFAULT NULL,
  `purchase_order_item_id` bigint UNSIGNED DEFAULT NULL,
  `batch_sku` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `initial_qty` int NOT NULL,
  `remaining_qty` int NOT NULL,
  `quarantined_qty` int NOT NULL DEFAULT '0',
  `unit_cost` decimal(18,4) NOT NULL DEFAULT '0.0000',
  `received_date` date DEFAULT NULL,
  `status` enum('active','exhausted','written_off') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `written_off_at` datetime DEFAULT NULL,
  `written_off_by` bigint UNSIGNED DEFAULT NULL,
  `write_off_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_batches`
--

INSERT INTO `product_batches` (`id`, `product_id`, `source_type`, `goods_receipt_id`, `purchase_order_item_id`, `batch_sku`, `initial_qty`, `remaining_qty`, `quarantined_qty`, `unit_cost`, `received_date`, `status`, `written_off_at`, `written_off_by`, `write_off_reason`, `created_at`, `updated_at`) VALUES
(1, 1, 'opening_balance', NULL, NULL, 'KBL-NYM-2X15-ROL001', 50, 0, 0, 5200.0000, '2026-11-30', 'exhausted', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-03 04:15:00'),
(2, 1, 'opening_balance', NULL, NULL, 'KBL-NYM-2X15-ROL002', 50, 0, 0, 5200.0000, '2026-11-30', 'exhausted', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-11 06:05:00'),
(3, 1, 'opening_balance', NULL, NULL, 'KBL-NYM-2X15-ROL003', 50, 20, 0, 5200.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-15 04:20:00'),
(4, 1, 'opening_balance', NULL, NULL, 'KBL-NYM-2X15-ROL004', 50, 0, 0, 5200.0000, '2026-11-30', 'written_off', '2026-12-11 10:45:00', 2, 'Sisa potongan ujung rol kabel 3m isolasi lecet tidak layak jual', '2026-11-30 10:00:00', '2026-12-11 03:45:00'),
(5, 2, 'opening_balance', NULL, NULL, 'KBL-NYM-2X25-ROL001', 50, 20, 0, 7400.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-05 05:30:00'),
(6, 2, 'opening_balance', NULL, NULL, 'KBL-NYM-2X25-ROL002', 50, 0, 0, 7400.0000, '2026-11-30', 'exhausted', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-13 05:35:00'),
(7, 2, 'opening_balance', NULL, NULL, 'KBL-NYM-2X25-ROL003', 50, 25, 0, 7400.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-17 05:55:00'),
(8, 3, 'opening_balance', NULL, NULL, 'KBL-NYM-3X15-ROL001', 50, 15, 0, 6900.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 02:30:00'),
(9, 3, 'opening_balance', NULL, NULL, 'KBL-NYM-3X15-ROL002', 50, 50, 0, 6900.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(10, 3, 'opening_balance', NULL, NULL, 'KBL-NYM-3X15-ROL003', 50, 50, 0, 6900.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(11, 4, 'opening_balance', NULL, NULL, 'KBL-NYM-3X25-ROL001', 50, 0, 0, 8600.0000, '2026-11-30', 'exhausted', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 18:49:19'),
(12, 4, 'opening_balance', NULL, NULL, 'KBL-NYM-3X25-ROL002', 50, 0, 0, 8600.0000, '2026-11-30', 'exhausted', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-04 04:30:00'),
(13, 4, 'opening_balance', NULL, NULL, 'KBL-NYM-3X25-ROL003', 50, 20, 0, 8600.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-09 07:55:00'),
(14, 4, 'opening_balance', NULL, NULL, 'KBL-NYM-3X25-ROL004', 50, 0, 0, 8600.0000, '2026-11-30', 'exhausted', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-14 05:25:00'),
(15, 5, 'opening_balance', NULL, NULL, 'KBL-NYA-1X15-ROL001', 100, 10, 0, 2500.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-16 04:45:00'),
(16, 5, 'opening_balance', NULL, NULL, 'KBL-NYA-1X15-ROL002', 100, 0, 0, 2500.0000, '2026-11-30', 'exhausted', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-08 05:50:00'),
(17, 5, 'opening_balance', NULL, NULL, 'KBL-NYA-1X15-ROL003', 100, 100, 0, 2500.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(18, 6, 'opening_balance', NULL, NULL, 'KBL-NYYHY-2X075-ROL001', 50, 5, 0, 4400.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-12 07:30:00'),
(19, 6, 'opening_balance', NULL, NULL, 'KBL-NYYHY-2X075-ROL002', 50, 30, 0, 4400.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 18:37:19'),
(20, 6, 'opening_balance', NULL, NULL, 'KBL-NYYHY-2X075-ROL003', 50, 50, 0, 4400.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(21, 7, 'opening_balance', NULL, NULL, 'LMP-LED-7W-BCH001', 72, 32, 0, 20000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 18:13:19'),
(22, 8, 'opening_balance', NULL, NULL, 'LMP-LED-10W-BCH001', 60, 24, 0, 25000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-17 04:15:00'),
(23, 9, 'opening_balance', NULL, NULL, 'LMP-LED-12W-BCH001', 72, 0, 0, 28500.0000, '2026-11-30', 'exhausted', '2026-12-06 09:00:00', 2, '4 pcs lampu LED Philips 12W pecah saat penataan rak display', '2026-11-30 10:00:00', '2026-12-18 04:35:00'),
(24, 10, 'opening_balance', NULL, NULL, 'LMP-LED-19W-BCH001', 36, 16, 0, 50000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 04:35:00'),
(25, 11, 'opening_balance', NULL, NULL, 'LMP-HNC-15W-BCH001', 60, 12, 0, 26000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 18:13:19'),
(26, 12, 'opening_balance', NULL, NULL, 'LMP-PNL-12W-BCH001', 40, 16, 0, 38000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-17 09:00:00'),
(27, 13, 'opening_balance', NULL, NULL, 'LMP-TL-18W-BCH001', 40, 10, 0, 33000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-16 09:10:00'),
(28, 14, 'opening_balance', NULL, NULL, 'LMP-SRT-50W-BCH001', 20, 9, 0, 92000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 18:25:19'),
(29, 15, 'opening_balance', NULL, NULL, 'LMP-FIT-1210-BCH001', 84, 52, 0, 9500.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-17 04:15:00'),
(30, 16, 'opening_balance', NULL, NULL, 'MCB-SCH-4A-BCH001', 36, 22, 0, 44000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 07:15:00'),
(31, 17, 'opening_balance', NULL, NULL, 'MCB-SCH-6A-BCH001', 48, 8, 0, 45000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 07:15:00'),
(32, 18, 'opening_balance', NULL, NULL, 'MCB-SCH-10A-BCH001', 48, 0, 0, 46500.0000, '2026-11-30', 'exhausted', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-16 03:20:00'),
(33, 19, 'opening_balance', NULL, NULL, 'MCB-SCH-16A-BCH001', 36, 12, 0, 47500.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 19:01:19'),
(34, 20, 'opening_balance', NULL, NULL, 'MCB-SCH-20A-BCH001', 36, 24, 0, 49500.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-16 03:20:00'),
(35, 21, 'opening_balance', NULL, NULL, 'MCB-ELCB-25A-BCH001', 20, 6, 0, 275000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-16 07:40:00'),
(36, 22, 'opening_balance', NULL, NULL, 'MCB-BOX-4G-BCH001', 30, 11, 0, 23000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 07:15:00'),
(37, 23, 'opening_balance', NULL, NULL, 'SKL-BRC-01-BCH001', 70, 22, 0, 12500.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-17 09:00:00'),
(38, 24, 'opening_balance', NULL, NULL, 'SKL-BRC-02-BCH001', 60, 30, 0, 16000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 09:00:00'),
(39, 25, 'opening_balance', NULL, NULL, 'STK-BRC-01-BCH001', 70, 24, 0, 15000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 02:30:00'),
(40, 26, 'opening_balance', NULL, NULL, 'STK-UTC-4L-BCH001', 36, 12, 0, 43000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 18:49:19'),
(41, 27, 'opening_balance', NULL, NULL, 'STK-UTC-6L-BCH001', 20, 8, 0, 66000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 18:25:19'),
(42, 28, 'opening_balance', NULL, NULL, 'STK-ARD-BRC-BCH001', 80, 36, 0, 8500.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 18:13:19'),
(43, 29, 'opening_balance', NULL, NULL, 'STK-TM3-UTC-BCH001', 48, 28, 0, 17000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 19:01:19'),
(44, 30, 'opening_balance', NULL, NULL, 'AKS-PIP-20-BCH001', 100, 10, 0, 11000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-16 04:45:00'),
(45, 31, 'opening_balance', NULL, NULL, 'AKS-KLM-20-BCH001', 120, 0, 0, 900.0000, '2026-11-30', 'exhausted', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-14 07:30:00'),
(46, 32, 'opening_balance', NULL, NULL, 'AKS-INB-PVC-BCH001', 120, 36, 0, 2100.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 19:01:19'),
(47, 33, 'opening_balance', NULL, NULL, 'AKS-ISO-NTO-BCH001', 96, 29, 0, 7200.0000, '2026-11-30', 'active', '2026-12-15 10:50:00', 2, '5 pcs isolasi Nitto lem kering karena penyimpanan lembab', '2026-11-30 10:00:00', '2026-12-18 18:37:19'),
(48, 34, 'opening_balance', NULL, NULL, 'AKS-TIE-20-BCH001', 60, 40, 0, 9000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-18 18:37:19'),
(49, 35, 'opening_balance', NULL, NULL, 'AKS-TSP-TKR-BCH001', 48, 24, 0, 12000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-17 07:35:00'),
(50, 36, 'opening_balance', NULL, NULL, 'PRL-EXH-10-BCH001', 20, 6, 0, 172000.0000, '2026-11-30', 'active', NULL, NULL, NULL, '2026-11-30 10:00:00', '2026-12-17 07:35:00'),
(51, 9, 'goods_receipt', 1, 1, 'LMP-LED-12W-BCH002', 72, 56, 0, 31500.0000, '2026-12-01', 'active', NULL, NULL, NULL, '2026-12-01 03:00:00', '2026-12-18 18:49:19'),
(52, 11, 'goods_receipt', 1, 2, 'LMP-HNC-15W-BCH002', 60, 60, 0, 28000.0000, '2026-12-01', 'active', NULL, NULL, NULL, '2026-12-01 03:00:00', '2026-12-01 03:00:00'),
(53, 7, 'goods_receipt', 1, 3, 'LMP-LED-7W-BCH002', 48, 48, 0, 20000.0000, '2026-12-01', 'active', NULL, NULL, NULL, '2026-12-01 03:00:00', '2026-12-01 03:00:00'),
(54, 1, 'goods_receipt', 2, 4, 'KBL-NYM-2X15-ROL005', 50, 25, 0, 5700.0000, '2026-12-03', 'active', NULL, NULL, NULL, '2026-12-03 02:50:00', '2026-12-18 09:00:00'),
(55, 1, 'goods_receipt', 2, 4, 'KBL-NYM-2X15-ROL006', 50, 50, 0, 5700.0000, '2026-12-03', 'active', NULL, NULL, NULL, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(56, 1, 'goods_receipt', 2, 4, 'KBL-NYM-2X15-ROL007', 50, 50, 0, 5700.0000, '2026-12-03', 'active', NULL, NULL, NULL, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(57, 1, 'goods_receipt', 2, 4, 'KBL-NYM-2X15-ROL008', 50, 50, 0, 5700.0000, '2026-12-03', 'active', NULL, NULL, NULL, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(58, 1, 'goods_receipt', 2, 4, 'KBL-NYM-2X15-ROL009', 50, 50, 0, 5700.0000, '2026-12-03', 'active', NULL, NULL, NULL, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(59, 4, 'goods_receipt', 2, 5, 'KBL-NYM-3X25-ROL005', 50, 50, 0, 9200.0000, '2026-12-03', 'active', NULL, NULL, NULL, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(60, 4, 'goods_receipt', 2, 5, 'KBL-NYM-3X25-ROL006', 50, 50, 0, 9200.0000, '2026-12-03', 'active', NULL, NULL, NULL, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(61, 4, 'goods_receipt', 2, 5, 'KBL-NYM-3X25-ROL007', 50, 50, 0, 9200.0000, '2026-12-03', 'active', NULL, NULL, NULL, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(62, 4, 'goods_receipt', 2, 5, 'KBL-NYM-3X25-ROL008', 50, 50, 0, 9200.0000, '2026-12-03', 'active', NULL, NULL, NULL, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(63, 30, 'goods_receipt', 2, 6, 'AKS-PIP-20-BCH002', 75, 75, 0, 11000.0000, '2026-12-03', 'active', NULL, NULL, NULL, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(64, 18, 'goods_receipt', 3, 7, 'MCB-SCH-10A-BCH002', 60, 42, 0, 52000.0000, '2026-12-05', 'active', NULL, NULL, NULL, '2026-12-05 02:50:00', '2026-12-18 18:25:19'),
(65, 17, 'goods_receipt', 3, 8, 'MCB-SCH-6A-BCH002', 48, 36, 0, 47000.0000, '2026-12-05', 'active', NULL, NULL, NULL, '2026-12-05 02:50:00', '2026-12-08 02:20:00'),
(66, 19, 'goods_receipt', 3, 9, 'MCB-SCH-16A-BCH002', 36, 36, 0, 47500.0000, '2026-12-05', 'active', NULL, NULL, NULL, '2026-12-05 02:50:00', '2026-12-05 02:50:00'),
(67, 23, 'goods_receipt', 4, 10, 'SKL-BRC-01-BCH002', 60, 60, 0, 13500.0000, '2026-12-07', 'active', NULL, NULL, NULL, '2026-12-07 02:45:00', '2026-12-07 02:45:00'),
(68, 25, 'goods_receipt', 4, 11, 'STK-BRC-01-BCH002', 60, 60, 0, 16200.0000, '2026-12-07', 'active', NULL, NULL, NULL, '2026-12-07 02:45:00', '2026-12-10 02:10:00'),
(69, 26, 'goods_receipt', 4, 12, 'STK-UTC-4L-BCH002', 36, 36, 0, 43000.0000, '2026-12-07', 'active', NULL, NULL, NULL, '2026-12-07 02:45:00', '2026-12-07 02:45:00'),
(70, 33, 'goods_receipt', 5, 13, 'AKS-ISO-NTO-BCH002', 96, 96, 0, 6600.0000, '2026-12-09', 'active', NULL, NULL, NULL, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(71, 31, 'goods_receipt', 5, 14, 'AKS-KLM-20-BCH002', 200, 180, 0, 900.0000, '2026-12-09', 'active', NULL, NULL, NULL, '2026-12-09 02:45:00', '2026-12-18 19:01:19'),
(72, 32, 'goods_receipt', 5, 15, 'AKS-INB-PVC-BCH002', 100, 100, 0, 2100.0000, '2026-12-09', 'active', NULL, NULL, NULL, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(73, 35, 'goods_receipt', 5, 16, 'AKS-TSP-TKR-BCH002', 36, 36, 0, 12000.0000, '2026-12-09', 'active', NULL, NULL, NULL, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(74, 12, 'goods_receipt', 6, 17, 'LMP-PNL-12W-BCH002', 40, 36, 0, 40000.0000, '2026-12-11', 'active', NULL, NULL, NULL, '2026-12-11 02:40:00', '2026-12-14 02:30:00'),
(75, 13, 'goods_receipt', 6, 18, 'LMP-TL-18W-BCH002', 60, 60, 0, 33000.0000, '2026-12-11', 'active', NULL, NULL, NULL, '2026-12-11 02:40:00', '2026-12-11 02:40:00'),
(76, 22, 'goods_receipt', 6, 19, 'MCB-BOX-4G-BCH002', 30, 30, 0, 23000.0000, '2026-12-11', 'active', NULL, NULL, NULL, '2026-12-11 02:40:00', '2026-12-11 02:40:00'),
(77, 2, 'goods_receipt', 7, 21, 'KBL-NYM-2X25-ROL004', 50, 50, 0, 7900.0000, '2026-12-13', 'active', NULL, NULL, NULL, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(78, 2, 'goods_receipt', 7, 21, 'KBL-NYM-2X25-ROL005', 50, 50, 0, 7900.0000, '2026-12-13', 'active', NULL, NULL, NULL, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(79, 2, 'goods_receipt', 7, 21, 'KBL-NYM-2X25-ROL006', 50, 50, 0, 7900.0000, '2026-12-13', 'active', NULL, NULL, NULL, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(80, 2, 'goods_receipt', 7, 21, 'KBL-NYM-2X25-ROL007', 50, 50, 0, 7900.0000, '2026-12-13', 'active', NULL, NULL, NULL, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(81, 5, 'goods_receipt', 7, 22, 'KBL-NYA-1X15-ROL004', 100, 100, 0, 2700.0000, '2026-12-13', 'active', NULL, NULL, NULL, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(82, 5, 'goods_receipt', 7, 22, 'KBL-NYA-1X15-ROL005', 100, 100, 0, 2700.0000, '2026-12-13', 'active', NULL, NULL, NULL, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(83, 5, 'goods_receipt', 7, 22, 'KBL-NYA-1X15-ROL006', 100, 100, 0, 2700.0000, '2026-12-13', 'active', NULL, NULL, NULL, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(84, 8, 'goods_receipt', 8, 23, 'LMP-LED-10W-BCH002', 60, 60, 0, 26500.0000, '2026-12-15', 'active', NULL, NULL, NULL, '2026-12-15 02:40:00', '2026-12-15 02:40:00'),
(85, 10, 'goods_receipt', 8, 24, 'LMP-LED-19W-BCH002', 36, 36, 0, 52500.0000, '2026-12-15', 'active', NULL, NULL, NULL, '2026-12-15 02:40:00', '2026-12-15 02:40:00'),
(86, 18, 'goods_receipt', 9, 25, 'MCB-SCH-10A-BCH003', 48, 48, 0, 54000.0000, '2026-12-16', 'active', NULL, NULL, NULL, '2026-12-16 02:40:00', '2026-12-16 02:40:00'),
(87, 16, 'goods_receipt', 9, 26, 'MCB-SCH-4A-BCH002', 36, 36, 5, 45000.0000, '2026-12-16', 'active', NULL, NULL, NULL, '2026-12-16 02:40:00', '2026-12-17 03:30:00'),
(88, 24, 'goods_receipt', 10, 27, 'SKL-BRC-02-BCH002', 30, 30, 0, 16500.0000, '2026-12-17', 'active', NULL, NULL, NULL, '2026-12-17 02:50:00', '2026-12-17 02:50:00'),
(89, 28, 'goods_receipt', 10, 28, 'STK-ARD-BRC-BCH002', 40, 40, 0, 8500.0000, '2026-12-17', 'active', NULL, NULL, NULL, '2026-12-17 02:50:00', '2026-12-17 02:50:00');

-- --------------------------------------------------------

--
-- Table structure for table `product_units`
--

CREATE TABLE `product_units` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `unit_id` bigint UNSIGNED NOT NULL,
  `conversion_factor` decimal(15,4) NOT NULL,
  `selling_price` decimal(18,2) NOT NULL DEFAULT '0.00',
  `is_default_purchase` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_units`
--

INSERT INTO `product_units` (`id`, `product_id`, `unit_id`, `conversion_factor`, `selling_price`, `is_default_purchase`, `is_active`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 1, 2, 1.0000, 7500.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(2, 1, 3, 50.0000, 350000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(3, 2, 2, 1.0000, 11000.00, 0, 1, '2026-11-30 01:00:00', '2026-12-14 03:05:00', 1),
(4, 2, 3, 50.0000, 520000.00, 1, 1, '2026-11-30 01:00:00', '2026-12-14 03:05:00', 1),
(5, 3, 2, 1.0000, 9800.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(6, 3, 3, 50.0000, 465000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(7, 4, 2, 1.0000, 12500.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(8, 4, 3, 50.0000, 590000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(9, 5, 2, 1.0000, 3800.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(10, 5, 3, 100.0000, 345000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(11, 6, 2, 1.0000, 6500.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(12, 6, 3, 50.0000, 305000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(13, 7, 1, 1.0000, 29000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(14, 7, 4, 12.0000, 324000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(15, 8, 1, 1.0000, 36000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(16, 8, 4, 12.0000, 408000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(17, 9, 1, 1.0000, 42000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(18, 9, 4, 12.0000, 480000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(19, 10, 1, 1.0000, 72000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(20, 10, 5, 12.0000, 816000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(21, 11, 1, 1.0000, 38000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(22, 11, 4, 12.0000, 432000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(23, 12, 1, 1.0000, 55000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(24, 12, 4, 10.0000, 520000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(25, 13, 1, 1.0000, 48000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(26, 13, 5, 20.0000, 900000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(27, 14, 1, 1.0000, 135000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(28, 14, 5, 10.0000, 1280000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(29, 15, 1, 1.0000, 14000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(30, 15, 4, 12.0000, 156000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(31, 16, 1, 1.0000, 64000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(32, 16, 4, 12.0000, 732000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(33, 17, 1, 1.0000, 65000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(34, 17, 4, 12.0000, 744000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(35, 18, 1, 1.0000, 71000.00, 0, 1, '2026-11-30 01:00:00', '2026-12-05 03:20:00', 1),
(36, 18, 4, 12.0000, 816000.00, 1, 1, '2026-11-30 01:00:00', '2026-12-05 03:20:00', 1),
(37, 19, 1, 1.0000, 69000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(38, 19, 4, 12.0000, 792000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(39, 20, 1, 1.0000, 72000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(40, 20, 4, 12.0000, 828000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(41, 21, 1, 1.0000, 385000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(42, 21, 4, 6.0000, 2220000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(43, 22, 1, 1.0000, 35000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(44, 22, 5, 10.0000, 330000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(45, 23, 1, 1.0000, 19000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(46, 23, 4, 10.0000, 175000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(47, 24, 1, 1.0000, 24000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(48, 24, 4, 10.0000, 225000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(49, 25, 1, 1.0000, 24500.00, 0, 1, '2026-11-30 01:00:00', '2026-12-08 03:35:00', 1),
(50, 25, 4, 10.0000, 230000.00, 1, 1, '2026-11-30 01:00:00', '2026-12-08 03:35:00', 1),
(51, 26, 1, 1.0000, 62000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(52, 26, 5, 12.0000, 708000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(53, 27, 1, 1.0000, 95000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(54, 27, 5, 10.0000, 910000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(55, 28, 1, 1.0000, 13000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(56, 28, 4, 20.0000, 240000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(57, 29, 1, 1.0000, 25000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(58, 29, 4, 12.0000, 282000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(59, 30, 1, 1.0000, 16500.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(60, 30, 6, 25.0000, 387500.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(61, 31, 1, 1.0000, 1500.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(62, 31, 6, 50.0000, 65000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(63, 32, 1, 1.0000, 3500.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(64, 32, 6, 20.0000, 60000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(65, 33, 1, 1.0000, 11000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(66, 33, 7, 12.0000, 120000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(67, 34, 1, 1.0000, 14000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(68, 34, 6, 10.0000, 128000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(69, 35, 1, 1.0000, 18000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(70, 35, 7, 12.0000, 198000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(71, 36, 8, 1.0000, 245000.00, 0, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL),
(72, 36, 5, 4.0000, 940000.00, 1, 1, '2026-11-30 01:00:00', '2026-11-30 01:00:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` bigint UNSIGNED NOT NULL,
  `po_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_id` bigint UNSIGNED NOT NULL,
  `order_date` date NOT NULL,
  `status` enum('open','partial','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `po_number`, `supplier_id`, `order_date`, `status`, `notes`, `created_by`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 'PO-202612-0001', 3, '2026-12-01', 'completed', 'Restok Lampu LED Philips & Hannochs awal Desember (harga beli naik)', 1, '2026-12-01 01:20:00', '2026-12-01 03:00:00', 2),
(2, 'PO-202612-0002', 1, '2026-12-03', 'completed', 'Restok kabel NYM Eterna/Supreme & pipa conduit Clipsal', 1, '2026-12-03 01:25:00', '2026-12-03 02:50:00', 2),
(3, 'PO-202612-0003', 2, '2026-12-05', 'completed', 'Restok MCB Schneider Domae 6A, 10A, 16A (tarif distributor baru)', 1, '2026-12-05 01:30:00', '2026-12-05 02:50:00', 2),
(4, 'PO-202612-0004', 4, '2026-12-07', 'completed', 'Restok saklar Broco Galleo & stop kontak Uticon', 1, '2026-12-07 01:25:00', '2026-12-07 02:45:00', 2),
(5, 'PO-202612-0005', 5, '2026-12-09', 'completed', 'Restok aksesoris instalasi & isolasi Nitto harga promo grosir', 1, '2026-12-09 01:30:00', '2026-12-09 02:45:00', 2),
(6, 'PO-202612-0006', 6, '2026-12-11', 'completed', 'Restok downlight panel, lampu TL LED & box MCB Presto', 1, '2026-12-11 01:25:00', '2026-12-11 02:40:00', 2),
(7, 'PO-202612-0007', 5, '2026-12-12', 'cancelled', 'Order cable ties 20cm (dibatalkan karena stok gudang masih mencukupi)', 1, '2026-12-12 01:30:00', '2026-12-12 02:05:00', 1),
(8, 'PO-202612-0008', 1, '2026-12-13', 'completed', 'Restok kabel NYM 2x2.5 & NYA 1.5 tunggal', 1, '2026-12-13 01:30:00', '2026-12-13 02:45:00', 2),
(9, 'PO-202612-0009', 3, '2026-12-15', 'completed', 'Restok Lampu LED Philips 10W & TrueForce 19W pertengahan Desember', 1, '2026-12-15 01:25:00', '2026-12-15 02:40:00', 2),
(10, 'PO-202612-0010', 2, '2026-12-16', 'completed', 'Restok MCB Schneider 10A & 4A (kenaikan harga batch Desember ke-2)', 1, '2026-12-16 01:25:00', '2026-12-16 02:40:00', 2),
(11, 'PO-202612-0011', 4, '2026-12-17', 'partial', 'Restok saklar ganda Broco & steker arde (pengiriman bertahap)', 1, '2026-12-17 01:30:00', '2026-12-17 02:50:00', 2),
(12, 'PO-202612-0012', 6, '2026-12-19', 'open', 'Restok barang stok menipis: lampu sorot 50W & exhaust fan Maspion', 1, '2026-12-18 18:01:19', '2026-12-18 18:01:19', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `purchase_order_items`
--

CREATE TABLE `purchase_order_items` (
  `id` bigint UNSIGNED NOT NULL,
  `purchase_order_id` bigint UNSIGNED NOT NULL,
  `product_unit_id` bigint UNSIGNED NOT NULL,
  `conversion_factor` decimal(15,4) NOT NULL,
  `qty_ordered` decimal(15,4) NOT NULL,
  `unit_price` decimal(18,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_order_items`
--

INSERT INTO `purchase_order_items` (`id`, `purchase_order_id`, `product_unit_id`, `conversion_factor`, `qty_ordered`, `unit_price`, `created_at`, `updated_at`) VALUES
(1, 1, 18, 12.0000, 6.0000, 378000.00, '2026-12-01 01:20:00', '2026-12-01 01:20:00'),
(2, 1, 22, 12.0000, 5.0000, 336000.00, '2026-12-01 01:20:00', '2026-12-01 01:20:00'),
(3, 1, 14, 12.0000, 4.0000, 240000.00, '2026-12-01 01:20:00', '2026-12-01 01:20:00'),
(4, 2, 2, 50.0000, 5.0000, 285000.00, '2026-12-03 01:25:00', '2026-12-03 01:25:00'),
(5, 2, 8, 50.0000, 4.0000, 460000.00, '2026-12-03 01:25:00', '2026-12-03 01:25:00'),
(6, 2, 60, 25.0000, 3.0000, 275000.00, '2026-12-03 01:25:00', '2026-12-03 01:25:00'),
(7, 3, 36, 12.0000, 5.0000, 624000.00, '2026-12-05 01:30:00', '2026-12-05 01:30:00'),
(8, 3, 34, 12.0000, 4.0000, 564000.00, '2026-12-05 01:30:00', '2026-12-05 01:30:00'),
(9, 3, 38, 12.0000, 3.0000, 570000.00, '2026-12-05 01:30:00', '2026-12-05 01:30:00'),
(10, 4, 46, 10.0000, 6.0000, 135000.00, '2026-12-07 01:25:00', '2026-12-07 01:25:00'),
(11, 4, 50, 10.0000, 6.0000, 162000.00, '2026-12-07 01:25:00', '2026-12-07 01:25:00'),
(12, 4, 52, 12.0000, 3.0000, 516000.00, '2026-12-07 01:25:00', '2026-12-07 01:25:00'),
(13, 5, 66, 12.0000, 8.0000, 79200.00, '2026-12-09 01:30:00', '2026-12-09 01:30:00'),
(14, 5, 62, 50.0000, 4.0000, 45000.00, '2026-12-09 01:30:00', '2026-12-09 01:30:00'),
(15, 5, 64, 20.0000, 5.0000, 42000.00, '2026-12-09 01:30:00', '2026-12-09 01:30:00'),
(16, 5, 70, 12.0000, 3.0000, 144000.00, '2026-12-09 01:30:00', '2026-12-09 01:30:00'),
(17, 6, 24, 10.0000, 4.0000, 400000.00, '2026-12-11 01:25:00', '2026-12-11 01:25:00'),
(18, 6, 26, 20.0000, 3.0000, 660000.00, '2026-12-11 01:25:00', '2026-12-11 01:25:00'),
(19, 6, 44, 10.0000, 3.0000, 230000.00, '2026-12-11 01:25:00', '2026-12-11 01:25:00'),
(20, 7, 68, 10.0000, 5.0000, 92000.00, '2026-12-12 01:30:00', '2026-12-12 01:30:00'),
(21, 8, 4, 50.0000, 4.0000, 395000.00, '2026-12-13 01:30:00', '2026-12-13 01:30:00'),
(22, 8, 10, 100.0000, 3.0000, 270000.00, '2026-12-13 01:30:00', '2026-12-13 01:30:00'),
(23, 9, 16, 12.0000, 5.0000, 318000.00, '2026-12-15 01:25:00', '2026-12-15 01:25:00'),
(24, 9, 20, 12.0000, 3.0000, 630000.00, '2026-12-15 01:25:00', '2026-12-15 01:25:00'),
(25, 10, 36, 12.0000, 4.0000, 648000.00, '2026-12-16 01:25:00', '2026-12-16 01:25:00'),
(26, 10, 32, 12.0000, 3.0000, 540000.00, '2026-12-16 01:25:00', '2026-12-16 01:25:00'),
(27, 11, 48, 10.0000, 5.0000, 165000.00, '2026-12-17 01:30:00', '2026-12-17 01:30:00'),
(28, 11, 56, 20.0000, 4.0000, 170000.00, '2026-12-17 01:30:00', '2026-12-17 01:30:00'),
(29, 12, 28, 10.0000, 3.0000, 940000.00, '2026-12-18 18:01:19', '2026-12-18 18:01:19'),
(30, 12, 72, 4.0000, 4.0000, 700000.00, '2026-12-18 18:01:19', '2026-12-18 18:01:19');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_returns`
--

CREATE TABLE `purchase_returns` (
  `id` bigint UNSIGNED NOT NULL,
  `return_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purchase_order_id` bigint UNSIGNED NOT NULL,
  `goods_receipt_id` bigint UNSIGNED DEFAULT NULL,
  `return_date` date NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `settlement_type` enum('debt_cut','refund','replacement') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'debt_cut',
  `status` enum('completed','pending_replacement') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `refund_account_id` bigint UNSIGNED DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `resolved_by` bigint UNSIGNED DEFAULT NULL,
  `created_by` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_returns`
--

INSERT INTO `purchase_returns` (`id`, `return_number`, `purchase_order_id`, `goods_receipt_id`, `return_date`, `reason`, `settlement_type`, `status`, `refund_account_id`, `resolved_at`, `resolved_by`, `created_by`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 'RB-202612-0001', 1, 1, '2026-12-02', '4 pcs bohlam Philips 12W redup saat tes QC, potong utang PO', 'debt_cut', 'completed', NULL, NULL, NULL, 2, '2026-12-02 02:45:00', '2026-12-02 02:45:00', NULL),
(2, 'RB-202612-0002', 3, 3, '2026-12-08', '1 box MCB 6A kemasan segel terbuka, supplier transfer refund ke rekening Bank', 'refund', 'completed', 5, NULL, NULL, 1, '2026-12-08 02:20:00', '2026-12-08 02:20:00', NULL),
(3, 'RB-202612-0003', 4, 4, '2026-12-08', '6 pcs stop kontak CP Broco pegas penutup longgar, tukar barang 1:1', 'replacement', 'completed', NULL, '2026-12-10 09:10:00', 2, 2, '2026-12-08 03:00:00', '2026-12-10 02:10:00', 2),
(4, 'RB-202612-0004', 6, 6, '2026-12-12', '4 pcs downlight LED driver kedip, diajukan tukar barang 1:1', 'debt_cut', 'completed', NULL, '2026-12-14 09:30:00', 1, 2, '2026-12-12 02:45:00', '2026-12-14 02:30:00', 1),
(5, 'RB-202612-0005', 10, 9, '2026-12-17', '5 pcs MCB 4A tuas pengaman seret, menunggu pengiriman barang pengganti 1:1', 'replacement', 'pending_replacement', NULL, NULL, NULL, 2, '2026-12-17 03:30:00', '2026-12-17 03:30:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `purchase_return_items`
--

CREATE TABLE `purchase_return_items` (
  `id` bigint UNSIGNED NOT NULL,
  `purchase_return_id` bigint UNSIGNED NOT NULL,
  `purchase_order_item_id` bigint UNSIGNED NOT NULL,
  `product_batch_id` bigint UNSIGNED DEFAULT NULL,
  `product_unit_id` bigint UNSIGNED DEFAULT NULL,
  `conversion_factor` decimal(15,4) NOT NULL DEFAULT '1.0000',
  `qty` decimal(15,4) NOT NULL,
  `qty_base` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchase_return_items`
--

INSERT INTO `purchase_return_items` (`id`, `purchase_return_id`, `purchase_order_item_id`, `product_batch_id`, `product_unit_id`, `conversion_factor`, `qty`, `qty_base`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 51, 17, 1.0000, 4.0000, 4, '2026-12-02 02:45:00', '2026-12-02 02:45:00'),
(2, 2, 8, 65, 34, 12.0000, 1.0000, 12, '2026-12-08 02:20:00', '2026-12-08 02:20:00'),
(3, 3, 11, 68, 49, 1.0000, 6.0000, 6, '2026-12-08 03:00:00', '2026-12-08 03:00:00'),
(4, 4, 17, 74, 23, 1.0000, 4.0000, 4, '2026-12-12 02:45:00', '2026-12-12 02:45:00'),
(5, 5, 26, 87, 31, 1.0000, 5.0000, 5, '2026-12-17 03:30:00', '2026-12-17 03:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` bigint UNSIGNED NOT NULL,
  `invoice_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sale_date` datetime NOT NULL,
  `cashier_id` bigint UNSIGNED NOT NULL,
  `payment_method` enum('cash','transfer','qris') COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_reference` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_proof` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_proof_uploaded_by` bigint UNSIGNED DEFAULT NULL,
  `payment_proof_uploaded_at` timestamp NULL DEFAULT NULL,
  `amount_paid` decimal(18,2) NOT NULL,
  `status` enum('completed','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `voided_at` datetime DEFAULT NULL,
  `voided_by` bigint UNSIGNED DEFAULT NULL,
  `void_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `invoice_number`, `sale_date`, `cashier_id`, `payment_method`, `payment_reference`, `payment_proof`, `payment_proof_uploaded_by`, `payment_proof_uploaded_at`, `amount_paid`, `status`, `voided_at`, `voided_by`, `void_reason`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 'INV-202612-0001', '2026-12-01 09:30:00', 3, 'cash', NULL, NULL, NULL, NULL, 350000.00, 'completed', NULL, NULL, NULL, '2026-12-01 02:30:00', '2026-12-01 02:30:00', NULL),
(2, 'INV-202612-0002', '2026-12-01 11:20:00', 3, 'transfer', 'TRF-BCA-20261201-01', 'payment-proofs/sales/INV-202612-0002.png', 2, '2026-12-01 10:15:00', 1052500.00, 'completed', NULL, NULL, NULL, '2026-12-01 04:20:00', '2026-12-01 10:15:00', 2),
(3, 'INV-202612-0003', '2026-12-01 14:10:00', 4, 'cash', NULL, NULL, NULL, NULL, 350000.00, 'completed', NULL, NULL, NULL, '2026-12-01 07:10:00', '2026-12-01 07:10:00', NULL),
(4, 'INV-202612-0004', '2026-12-01 16:05:00', 4, 'qris', 'QRIS-20261201-02', 'payment-proofs/sales/INV-202612-0004.png', 1, '2026-12-01 10:15:00', 653000.00, 'completed', NULL, NULL, NULL, '2026-12-01 09:05:00', '2026-12-01 10:15:00', 1),
(5, 'INV-202612-0005', '2026-12-02 09:50:00', 3, 'cash', NULL, NULL, NULL, NULL, 350000.00, 'completed', NULL, NULL, NULL, '2026-12-02 02:50:00', '2026-12-02 02:50:00', NULL),
(6, 'INV-202612-0006', '2026-12-02 11:45:00', 3, 'transfer', 'TRF-MDR-20261202-01', 'payment-proofs/sales/INV-202612-0006.png', 2, '2026-12-02 10:15:00', 1668000.00, 'completed', NULL, NULL, NULL, '2026-12-02 04:45:00', '2026-12-02 10:15:00', 2),
(7, 'INV-202612-0007', '2026-12-02 14:20:00', 4, 'cash', NULL, NULL, NULL, NULL, 350000.00, 'completed', NULL, NULL, NULL, '2026-12-02 07:20:00', '2026-12-02 07:20:00', NULL),
(8, 'INV-202612-0008', '2026-12-02 16:00:00', 4, 'qris', 'QRIS-20261202-02', 'payment-proofs/sales/INV-202612-0008.png', 1, '2026-12-02 10:15:00', 296000.00, 'completed', NULL, NULL, NULL, '2026-12-02 09:00:00', '2026-12-02 10:15:00', 1),
(9, 'INV-202612-0009', '2026-12-03 09:40:00', 3, 'cash', NULL, NULL, NULL, NULL, 350000.00, 'completed', NULL, NULL, NULL, '2026-12-03 02:40:00', '2026-12-03 02:40:00', NULL),
(10, 'INV-202612-0010', '2026-12-03 11:15:00', 3, 'transfer', 'TRF-BCA-20261203-01', 'payment-proofs/sales/INV-202612-0010.png', 2, '2026-12-03 10:15:00', 830000.00, 'completed', NULL, NULL, NULL, '2026-12-03 04:15:00', '2026-12-03 10:15:00', 2),
(11, 'INV-202612-0011', '2026-12-03 13:10:00', 4, 'cash', NULL, NULL, NULL, NULL, 400000.00, 'void', '2026-12-03 13:40:00', 1, 'Pelanggan salah spesifikasi ampere MCB, nota dibatalkan', '2026-12-03 06:10:00', '2026-12-03 06:40:00', 1),
(12, 'INV-202612-0012', '2026-12-03 14:40:00', 4, 'qris', 'QRIS-20261203-02', 'payment-proofs/sales/INV-202612-0012.png', 1, '2026-12-03 10:15:00', 1020000.00, 'completed', NULL, NULL, NULL, '2026-12-03 07:40:00', '2026-12-03 10:15:00', 1),
(13, 'INV-202612-0013', '2026-12-03 16:15:00', 4, 'cash', NULL, NULL, NULL, NULL, 200000.00, 'completed', NULL, NULL, NULL, '2026-12-03 09:15:00', '2026-12-03 09:15:00', NULL),
(14, 'INV-202612-0014', '2026-12-04 09:30:00', 3, 'cash', NULL, NULL, NULL, NULL, 450000.00, 'completed', NULL, NULL, NULL, '2026-12-04 02:30:00', '2026-12-04 02:30:00', NULL),
(15, 'INV-202612-0015', '2026-12-04 11:30:00', 3, 'transfer', 'TRF-BNI-20261204-01', 'payment-proofs/sales/INV-202612-0015.png', 2, '2026-12-04 10:15:00', 1004000.00, 'completed', NULL, NULL, NULL, '2026-12-04 04:30:00', '2026-12-04 10:15:00', 2),
(16, 'INV-202612-0016', '2026-12-04 14:15:00', 4, 'cash', NULL, NULL, NULL, NULL, 550000.00, 'completed', NULL, NULL, NULL, '2026-12-04 07:15:00', '2026-12-04 07:15:00', NULL),
(17, 'INV-202612-0017', '2026-12-04 16:00:00', 4, 'qris', 'QRIS-20261204-02', 'payment-proofs/sales/INV-202612-0017.png', 1, '2026-12-04 10:15:00', 544000.00, 'completed', NULL, NULL, NULL, '2026-12-04 09:00:00', '2026-12-04 10:15:00', 1),
(18, 'INV-202612-0018', '2026-12-05 11:10:00', 3, 'cash', NULL, NULL, NULL, NULL, 900000.00, 'completed', NULL, NULL, NULL, '2026-12-05 04:10:00', '2026-12-05 04:10:00', NULL),
(19, 'INV-202612-0019', '2026-12-05 12:30:00', 3, 'transfer', 'TRF-BCA-20261205-01', 'payment-proofs/sales/INV-202612-0019.png', 2, '2026-12-05 10:15:00', 702500.00, 'completed', NULL, NULL, NULL, '2026-12-05 05:30:00', '2026-12-05 10:15:00', 2),
(20, 'INV-202612-0020', '2026-12-05 14:50:00', 4, 'cash', NULL, NULL, NULL, NULL, 350000.00, 'completed', NULL, NULL, NULL, '2026-12-05 07:50:00', '2026-12-05 07:50:00', NULL),
(21, 'INV-202612-0021', '2026-12-05 16:20:00', 4, 'qris', 'QRIS-20261205-02', 'payment-proofs/sales/INV-202612-0021.png', 1, '2026-12-05 10:15:00', 502000.00, 'completed', NULL, NULL, NULL, '2026-12-05 09:20:00', '2026-12-05 10:15:00', 1),
(22, 'INV-202612-0022', '2026-12-06 09:45:00', 3, 'cash', NULL, NULL, NULL, NULL, 250000.00, 'completed', NULL, NULL, NULL, '2026-12-06 02:45:00', '2026-12-06 02:45:00', NULL),
(23, 'INV-202612-0023', '2026-12-06 11:30:00', 3, 'transfer', 'TRF-BRI-20261206-01', 'payment-proofs/sales/INV-202612-0023.png', 2, '2026-12-06 10:15:00', 822000.00, 'completed', NULL, NULL, NULL, '2026-12-06 04:30:00', '2026-12-06 10:15:00', 2),
(24, 'INV-202612-0024', '2026-12-06 14:05:00', 4, 'cash', NULL, NULL, NULL, NULL, 1700000.00, 'completed', NULL, NULL, NULL, '2026-12-06 07:05:00', '2026-12-06 07:05:00', NULL),
(25, 'INV-202612-0025', '2026-12-06 15:50:00', 4, 'cash', NULL, NULL, NULL, NULL, 250000.00, 'completed', NULL, NULL, NULL, '2026-12-06 08:50:00', '2026-12-06 08:50:00', NULL),
(26, 'INV-202612-0026', '2026-12-07 11:05:00', 3, 'cash', NULL, NULL, NULL, NULL, 600000.00, 'completed', NULL, NULL, NULL, '2026-12-07 04:05:00', '2026-12-07 04:05:00', NULL),
(27, 'INV-202612-0027', '2026-12-07 12:40:00', 3, 'transfer', 'TRF-BCA-20261207-01', 'payment-proofs/sales/INV-202612-0027.png', 2, '2026-12-07 10:15:00', 991000.00, 'completed', NULL, NULL, NULL, '2026-12-07 05:40:00', '2026-12-07 10:15:00', 2),
(28, 'INV-202612-0028', '2026-12-07 14:25:00', 4, 'cash', NULL, NULL, NULL, NULL, 300000.00, 'completed', NULL, NULL, NULL, '2026-12-07 07:25:00', '2026-12-07 07:25:00', NULL),
(29, 'INV-202612-0029', '2026-12-07 15:55:00', 4, 'qris', 'QRIS-20261207-02', 'payment-proofs/sales/INV-202612-0029.png', 1, '2026-12-07 10:15:00', 1385000.00, 'completed', NULL, NULL, NULL, '2026-12-07 08:55:00', '2026-12-07 10:15:00', 1),
(30, 'INV-202612-0030', '2026-12-08 11:15:00', 3, 'cash', NULL, NULL, NULL, NULL, 450000.00, 'completed', NULL, NULL, NULL, '2026-12-08 04:15:00', '2026-12-08 04:15:00', NULL),
(31, 'INV-202612-0031', '2026-12-08 12:50:00', 3, 'transfer', 'TRF-BCA-20261208-01', 'payment-proofs/sales/INV-202612-0031.png', 2, '2026-12-08 10:15:00', 592500.00, 'completed', NULL, NULL, NULL, '2026-12-08 05:50:00', '2026-12-08 10:15:00', 2),
(32, 'INV-202612-0032', '2026-12-08 14:30:00', 4, 'cash', NULL, NULL, NULL, NULL, 400000.00, 'completed', NULL, NULL, NULL, '2026-12-08 07:30:00', '2026-12-08 07:30:00', NULL),
(33, 'INV-202612-0033', '2026-12-08 16:10:00', 4, 'cash', NULL, NULL, NULL, NULL, 650000.00, 'completed', NULL, NULL, NULL, '2026-12-08 09:10:00', '2026-12-08 09:10:00', NULL),
(34, 'INV-202612-0034', '2026-12-09 10:50:00', 3, 'cash', NULL, NULL, NULL, NULL, 300000.00, 'completed', NULL, NULL, NULL, '2026-12-09 03:50:00', '2026-12-09 03:50:00', NULL),
(35, 'INV-202612-0035', '2026-12-09 11:45:00', 3, 'transfer', 'TRF-CANCEL-20261209', NULL, NULL, NULL, 405000.00, 'void', '2026-12-09 12:10:00', 1, 'Kontraktor membatalkan pesanan karena revisi RAB proyek', '2026-12-09 04:45:00', '2026-12-09 05:10:00', 1),
(36, 'INV-202612-0036', '2026-12-09 13:20:00', 4, 'qris', 'QRIS-20261209-01', 'payment-proofs/sales/INV-202612-0036.png', 1, '2026-12-09 10:15:00', 816000.00, 'completed', NULL, NULL, NULL, '2026-12-09 06:20:00', '2026-12-09 10:15:00', 1),
(37, 'INV-202612-0037', '2026-12-09 14:55:00', 4, 'transfer', 'TRF-MDR-20261209-02', 'payment-proofs/sales/INV-202612-0037.png', 1, '2026-12-09 10:15:00', 567000.00, 'completed', NULL, NULL, NULL, '2026-12-09 07:55:00', '2026-12-09 10:15:00', 1),
(38, 'INV-202612-0038', '2026-12-09 16:15:00', 4, 'qris', 'QRIS-20261209-03', 'payment-proofs/sales/INV-202612-0038.png', 1, '2026-12-09 10:15:00', 400000.00, 'completed', NULL, NULL, NULL, '2026-12-09 09:15:00', '2026-12-09 10:15:00', 1),
(39, 'INV-202612-0039', '2026-12-10 10:15:00', 3, 'cash', NULL, NULL, NULL, NULL, 400000.00, 'completed', NULL, NULL, NULL, '2026-12-10 03:15:00', '2026-12-10 03:15:00', NULL),
(40, 'INV-202612-0040', '2026-12-10 12:10:00', 3, 'transfer', 'TRF-BCA-20261210-01', 'payment-proofs/sales/INV-202612-0040.png', 2, '2026-12-10 10:15:00', 842000.00, 'completed', NULL, NULL, NULL, '2026-12-10 05:10:00', '2026-12-10 10:15:00', 2),
(41, 'INV-202612-0041', '2026-12-10 14:20:00', 4, 'cash', NULL, NULL, NULL, NULL, 600000.00, 'completed', NULL, NULL, NULL, '2026-12-10 07:20:00', '2026-12-10 07:20:00', NULL),
(42, 'INV-202612-0042', '2026-12-10 15:50:00', 4, 'qris', 'QRIS-20261210-02', 'payment-proofs/sales/INV-202612-0042.png', 1, '2026-12-10 10:15:00', 1788000.00, 'completed', NULL, NULL, NULL, '2026-12-10 08:50:00', '2026-12-10 10:15:00', 1),
(43, 'INV-202612-0043', '2026-12-11 11:20:00', 3, 'cash', NULL, NULL, NULL, NULL, 450000.00, 'completed', NULL, NULL, NULL, '2026-12-11 04:20:00', '2026-12-11 04:20:00', NULL),
(44, 'INV-202612-0044', '2026-12-11 13:05:00', 3, 'transfer', 'TRF-BCA-20261211-01', 'payment-proofs/sales/INV-202612-0044.png', 2, '2026-12-11 10:15:00', 580000.00, 'completed', NULL, NULL, NULL, '2026-12-11 06:05:00', '2026-12-11 10:15:00', 2),
(45, 'INV-202612-0045', '2026-12-11 14:40:00', 4, 'cash', NULL, NULL, NULL, NULL, 400000.00, 'completed', NULL, NULL, NULL, '2026-12-11 07:40:00', '2026-12-11 07:40:00', NULL),
(46, 'INV-202612-0046', '2026-12-11 16:15:00', 4, 'cash', NULL, NULL, NULL, NULL, 1250000.00, 'completed', NULL, NULL, NULL, '2026-12-11 09:15:00', '2026-12-11 09:15:00', NULL),
(47, 'INV-202612-0047', '2026-12-12 10:30:00', 3, 'cash', NULL, NULL, NULL, NULL, 300000.00, 'completed', NULL, NULL, NULL, '2026-12-12 03:30:00', '2026-12-12 03:30:00', NULL),
(48, 'INV-202612-0048', '2026-12-12 12:15:00', 3, 'transfer', 'TRF-BNI-20261212-01', 'payment-proofs/sales/INV-202612-0048.png', 2, '2026-12-12 10:15:00', 864000.00, 'completed', NULL, NULL, NULL, '2026-12-12 05:15:00', '2026-12-12 10:15:00', 2),
(49, 'INV-202612-0049', '2026-12-12 14:30:00', 4, 'cash', NULL, NULL, NULL, NULL, 300000.00, 'completed', NULL, NULL, NULL, '2026-12-12 07:30:00', '2026-12-12 07:30:00', NULL),
(50, 'INV-202612-0050', '2026-12-12 16:05:00', 4, 'qris', 'QRIS-20261212-02', 'payment-proofs/sales/INV-202612-0050.png', 1, '2026-12-12 10:15:00', 665000.00, 'completed', NULL, NULL, NULL, '2026-12-12 09:05:00', '2026-12-12 10:15:00', 1),
(51, 'INV-202612-0051', '2026-12-13 10:50:00', 3, 'cash', NULL, NULL, NULL, NULL, 450000.00, 'completed', NULL, NULL, NULL, '2026-12-13 03:50:00', '2026-12-13 03:50:00', NULL),
(52, 'INV-202612-0052', '2026-12-13 12:35:00', 3, 'transfer', 'TRF-BCA-20261213-01', 'payment-proofs/sales/INV-202612-0052.png', 2, '2026-12-13 10:15:00', 1063000.00, 'completed', NULL, NULL, NULL, '2026-12-13 05:35:00', '2026-12-13 10:15:00', 2),
(53, 'INV-202612-0053', '2026-12-13 14:40:00', 4, 'cash', NULL, NULL, NULL, NULL, 350000.00, 'completed', NULL, NULL, NULL, '2026-12-13 07:40:00', '2026-12-13 07:40:00', NULL),
(54, 'INV-202612-0054', '2026-12-13 16:15:00', 4, 'cash', NULL, NULL, NULL, NULL, 350000.00, 'completed', NULL, NULL, NULL, '2026-12-13 09:15:00', '2026-12-13 09:15:00', NULL),
(55, 'INV-202612-0055', '2026-12-14 10:45:00', 3, 'cash', NULL, NULL, NULL, NULL, 550000.00, 'completed', NULL, NULL, NULL, '2026-12-14 03:45:00', '2026-12-14 03:45:00', NULL),
(56, 'INV-202612-0056', '2026-12-14 12:25:00', 3, 'transfer', 'TRF-MDR-20261214-01', 'payment-proofs/sales/INV-202612-0056.png', 2, '2026-12-14 10:15:00', 1334000.00, 'completed', NULL, NULL, NULL, '2026-12-14 05:25:00', '2026-12-14 10:15:00', 2),
(57, 'INV-202612-0057', '2026-12-14 14:30:00', 4, 'cash', NULL, NULL, NULL, NULL, 200000.00, 'completed', NULL, NULL, NULL, '2026-12-14 07:30:00', '2026-12-14 07:30:00', NULL),
(58, 'INV-202612-0058', '2026-12-14 16:00:00', 4, 'qris', 'QRIS-20261214-02', 'payment-proofs/sales/INV-202612-0058.png', 1, '2026-12-14 10:15:00', 572000.00, 'completed', NULL, NULL, NULL, '2026-12-14 09:00:00', '2026-12-14 10:15:00', 1),
(59, 'INV-202612-0059', '2026-12-15 11:20:00', 3, 'cash', NULL, NULL, NULL, NULL, 450000.00, 'completed', NULL, NULL, NULL, '2026-12-15 04:20:00', '2026-12-15 04:20:00', NULL),
(60, 'INV-202612-0060', '2026-12-15 13:05:00', 3, 'transfer', 'TRF-BCA-20261215-01', 'payment-proofs/sales/INV-202612-0060.png', 2, '2026-12-15 10:15:00', 768000.00, 'completed', NULL, NULL, NULL, '2026-12-15 06:05:00', '2026-12-15 10:15:00', 2),
(61, 'INV-202612-0061', '2026-12-15 14:40:00', 4, 'cash', NULL, NULL, NULL, NULL, 850000.00, 'completed', NULL, NULL, NULL, '2026-12-15 07:40:00', '2026-12-15 07:40:00', NULL),
(62, 'INV-202612-0062', '2026-12-15 16:05:00', 4, 'qris', 'QRIS-20261215-02', 'payment-proofs/sales/INV-202612-0062.png', 1, '2026-12-15 10:15:00', 472000.00, 'completed', NULL, NULL, NULL, '2026-12-15 09:05:00', '2026-12-15 10:15:00', 1),
(63, 'INV-202612-0063', '2026-12-16 10:20:00', 3, 'cash', NULL, NULL, NULL, NULL, 750000.00, 'completed', NULL, NULL, NULL, '2026-12-16 03:20:00', '2026-12-16 03:20:00', NULL),
(64, 'INV-202612-0064', '2026-12-16 11:45:00', 3, 'transfer', 'TRF-BCA-20261216-01', 'payment-proofs/sales/INV-202612-0064.png', 2, '2026-12-16 10:15:00', 520000.00, 'completed', NULL, NULL, NULL, '2026-12-16 04:45:00', '2026-12-16 10:15:00', 2),
(65, 'INV-202612-0065', '2026-12-16 13:15:00', 4, 'cash', NULL, NULL, NULL, NULL, 550000.00, 'void', '2026-12-16 13:50:00', 1, 'Kasir salah input jumlah MCB 10A, diganti transaksi baru', '2026-12-16 06:15:00', '2026-12-16 06:50:00', 1),
(66, 'INV-202612-0066', '2026-12-16 14:40:00', 4, 'qris', 'QRIS-20261216-02', NULL, NULL, NULL, 1345000.00, 'completed', NULL, NULL, NULL, '2026-12-16 07:40:00', '2026-12-16 07:40:00', NULL),
(67, 'INV-202612-0067', '2026-12-16 16:10:00', 4, 'cash', NULL, NULL, NULL, NULL, 500000.00, 'completed', NULL, NULL, NULL, '2026-12-16 09:10:00', '2026-12-16 09:10:00', NULL),
(68, 'INV-202612-0068', '2026-12-17 11:15:00', 3, 'cash', NULL, NULL, NULL, NULL, 500000.00, 'completed', NULL, NULL, NULL, '2026-12-17 04:15:00', '2026-12-17 04:15:00', NULL),
(69, 'INV-202612-0069', '2026-12-17 12:55:00', 3, 'transfer', 'TRF-BRI-20261217-01', 'payment-proofs/sales/INV-202612-0069.png', 2, '2026-12-17 10:15:00', 843000.00, 'completed', NULL, NULL, NULL, '2026-12-17 05:55:00', '2026-12-17 10:15:00', 2),
(70, 'INV-202612-0070', '2026-12-17 14:35:00', 4, 'cash', NULL, NULL, NULL, NULL, 850000.00, 'completed', NULL, NULL, NULL, '2026-12-17 07:35:00', '2026-12-17 07:35:00', NULL),
(71, 'INV-202612-0071', '2026-12-17 16:00:00', 4, 'qris', 'QRIS-20261217-02', NULL, NULL, NULL, 444000.00, 'completed', NULL, NULL, NULL, '2026-12-17 09:00:00', '2026-12-17 09:00:00', NULL),
(72, 'INV-202612-0072', '2026-12-18 09:30:00', 3, 'cash', NULL, NULL, NULL, NULL, 450000.00, 'completed', NULL, NULL, NULL, '2026-12-18 02:30:00', '2026-12-18 02:30:00', NULL),
(73, 'INV-202612-0073', '2026-12-18 11:35:00', 3, 'transfer', 'TRF-BCA-20261218-01', NULL, NULL, NULL, 912000.00, 'completed', NULL, NULL, NULL, '2026-12-18 04:35:00', '2026-12-18 04:35:00', NULL),
(74, 'INV-202612-0074', '2026-12-18 14:15:00', 4, 'cash', NULL, NULL, NULL, NULL, 1050000.00, 'completed', NULL, NULL, NULL, '2026-12-18 07:15:00', '2026-12-18 07:15:00', NULL),
(75, 'INV-202612-0075', '2026-12-18 16:00:00', 4, 'qris', 'QRIS-20261218-02', NULL, NULL, NULL, 379500.00, 'completed', NULL, NULL, NULL, '2026-12-18 09:00:00', '2026-12-18 09:00:00', NULL),
(76, 'INV-202612-0076', '2026-12-19 01:13:19', 3, 'cash', NULL, NULL, NULL, NULL, 600000.00, 'completed', NULL, NULL, NULL, '2026-12-18 18:13:19', '2026-12-18 18:13:19', NULL),
(77, 'INV-202612-0077', '2026-12-19 01:25:19', 3, 'qris', 'QRIS-20261219-01', NULL, NULL, NULL, 886000.00, 'completed', NULL, NULL, NULL, '2026-12-18 18:25:19', '2026-12-18 18:25:19', NULL),
(78, 'INV-202612-0078', '2026-12-19 01:37:19', 3, 'cash', NULL, NULL, NULL, NULL, 300000.00, 'completed', NULL, NULL, NULL, '2026-12-18 18:37:19', '2026-12-18 18:37:19', NULL),
(79, 'INV-202612-0079', '2026-12-19 01:49:19', 4, 'transfer', 'TRF-BCA-20261219-02', NULL, NULL, NULL, 896500.00, 'completed', NULL, NULL, NULL, '2026-12-18 18:49:19', '2026-12-18 18:49:19', NULL),
(80, 'INV-202612-0080', '2026-12-19 02:01:19', 4, 'cash', NULL, NULL, NULL, NULL, 600000.00, 'completed', NULL, NULL, NULL, '2026-12-18 19:01:19', '2026-12-18 19:01:19', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` bigint UNSIGNED NOT NULL,
  `sale_id` bigint UNSIGNED NOT NULL,
  `product_unit_id` bigint UNSIGNED NOT NULL,
  `product_batch_id` bigint UNSIGNED DEFAULT NULL,
  `conversion_factor` decimal(15,4) NOT NULL,
  `qty` decimal(15,4) NOT NULL,
  `unit_price` decimal(18,2) NOT NULL,
  `hpp_at_sale` decimal(18,4) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_unit_id`, `product_batch_id`, `conversion_factor`, `qty`, `unit_price`, `hpp_at_sale`, `created_at`, `updated_at`) VALUES
(1, 1, 13, 21, 1.0000, 6.0000, 29000.00, 20000.0000, '2026-12-01 02:30:00', '2026-12-01 02:30:00'),
(2, 1, 29, 29, 1.0000, 6.0000, 14000.00, 9500.0000, '2026-12-01 02:30:00', '2026-12-01 02:30:00'),
(3, 1, 65, 47, 1.0000, 4.0000, 11000.00, 7200.0000, '2026-12-01 02:30:00', '2026-12-01 02:30:00'),
(4, 2, 18, 23, 12.0000, 1.0000, 480000.00, 30000.0000, '2026-12-01 04:20:00', '2026-12-01 04:20:00'),
(5, 2, 7, 11, 1.0000, 25.0000, 12500.00, 8600.0000, '2026-12-01 04:20:00', '2026-12-01 04:20:00'),
(6, 2, 33, 31, 1.0000, 4.0000, 65000.00, 45000.0000, '2026-12-01 04:20:00', '2026-12-01 04:20:00'),
(7, 3, 45, 37, 1.0000, 8.0000, 19000.00, 12500.0000, '2026-12-01 07:10:00', '2026-12-01 07:10:00'),
(8, 3, 49, 39, 1.0000, 6.0000, 23000.00, 15000.0000, '2026-12-01 07:10:00', '2026-12-01 07:10:00'),
(9, 3, 63, 46, 1.0000, 14.0000, 3500.00, 2100.0000, '2026-12-01 07:10:00', '2026-12-01 07:10:00'),
(10, 4, 27, 28, 1.0000, 3.0000, 135000.00, 92000.0000, '2026-12-01 09:05:00', '2026-12-01 09:05:00'),
(11, 4, 51, 40, 1.0000, 4.0000, 62000.00, 43000.0000, '2026-12-01 09:05:00', '2026-12-01 09:05:00'),
(12, 5, 21, 25, 1.0000, 6.0000, 38000.00, 27000.0000, '2026-12-02 02:50:00', '2026-12-02 02:50:00'),
(13, 5, 55, 42, 1.0000, 8.0000, 13000.00, 8500.0000, '2026-12-02 02:50:00', '2026-12-02 02:50:00'),
(14, 6, 41, 35, 1.0000, 3.0000, 385000.00, 275000.0000, '2026-12-02 04:45:00', '2026-12-02 04:45:00'),
(15, 6, 35, 32, 1.0000, 6.0000, 68000.00, 46500.0000, '2026-12-02 04:45:00', '2026-12-02 04:45:00'),
(16, 6, 43, 36, 1.0000, 3.0000, 35000.00, 23000.0000, '2026-12-02 04:45:00', '2026-12-02 04:45:00'),
(17, 7, 59, 44, 1.0000, 15.0000, 16500.00, 11000.0000, '2026-12-02 07:20:00', '2026-12-02 07:20:00'),
(18, 7, 61, 45, 1.0000, 25.0000, 1500.00, 900.0000, '2026-12-02 07:20:00', '2026-12-02 07:20:00'),
(19, 7, 67, 48, 1.0000, 4.0000, 14000.00, 9000.0000, '2026-12-02 07:20:00', '2026-12-02 07:20:00'),
(20, 8, 9, 15, 1.0000, 40.0000, 3800.00, 2500.0000, '2026-12-02 09:00:00', '2026-12-02 09:00:00'),
(21, 8, 47, 38, 1.0000, 6.0000, 24000.00, 16000.0000, '2026-12-02 09:00:00', '2026-12-02 09:00:00'),
(22, 9, 15, 22, 1.0000, 6.0000, 36000.00, 25000.0000, '2026-12-03 02:40:00', '2026-12-03 02:40:00'),
(23, 9, 57, 43, 1.0000, 4.0000, 25000.00, 17000.0000, '2026-12-03 02:40:00', '2026-12-03 02:40:00'),
(24, 10, 2, 1, 50.0000, 1.0000, 350000.00, 5477.7778, '2026-12-03 04:15:00', '2026-12-03 04:15:00'),
(25, 10, 18, 23, 12.0000, 1.0000, 480000.00, 29953.1250, '2026-12-03 04:15:00', '2026-12-03 04:15:00'),
(26, 11, 33, 31, 1.0000, 4.0000, 65000.00, 45000.0000, '2026-12-03 06:10:00', '2026-12-03 06:10:00'),
(27, 11, 45, 37, 1.0000, 5.0000, 19000.00, 12500.0000, '2026-12-03 06:10:00', '2026-12-03 06:10:00'),
(28, 12, 71, 50, 1.0000, 3.0000, 245000.00, 172000.0000, '2026-12-03 07:40:00', '2026-12-03 07:40:00'),
(29, 12, 53, 41, 1.0000, 3.0000, 95000.00, 66000.0000, '2026-12-03 07:40:00', '2026-12-03 07:40:00'),
(30, 13, 69, 49, 1.0000, 5.0000, 18000.00, 12000.0000, '2026-12-03 09:15:00', '2026-12-03 09:15:00'),
(31, 13, 65, 47, 1.0000, 6.0000, 11000.00, 7200.0000, '2026-12-03 09:15:00', '2026-12-03 09:15:00'),
(32, 14, 23, 26, 1.0000, 6.0000, 55000.00, 38000.0000, '2026-12-04 02:30:00', '2026-12-04 02:30:00'),
(33, 14, 29, 29, 1.0000, 6.0000, 14000.00, 9500.0000, '2026-12-04 02:30:00', '2026-12-04 02:30:00'),
(34, 15, 8, 12, 50.0000, 1.0000, 590000.00, 8920.0000, '2026-12-04 04:30:00', '2026-12-04 04:30:00'),
(35, 15, 37, 33, 1.0000, 6.0000, 69000.00, 47500.0000, '2026-12-04 04:30:00', '2026-12-04 04:30:00'),
(36, 16, 25, 27, 1.0000, 8.0000, 48000.00, 33000.0000, '2026-12-04 07:15:00', '2026-12-04 07:15:00'),
(37, 16, 49, 39, 1.0000, 6.0000, 23000.00, 15000.0000, '2026-12-04 07:15:00', '2026-12-04 07:15:00'),
(38, 17, 19, 24, 1.0000, 4.0000, 72000.00, 50000.0000, '2026-12-04 09:00:00', '2026-12-04 09:00:00'),
(39, 17, 31, 30, 1.0000, 4.0000, 64000.00, 44000.0000, '2026-12-04 09:00:00', '2026-12-04 09:00:00'),
(40, 18, 35, 32, 1.0000, 8.0000, 71000.00, 49735.2941, '2026-12-05 04:10:00', '2026-12-05 04:10:00'),
(41, 18, 39, 34, 1.0000, 4.0000, 72000.00, 49500.0000, '2026-12-05 04:10:00', '2026-12-05 04:10:00'),
(42, 19, 3, 5, 1.0000, 30.0000, 10500.00, 7400.0000, '2026-12-05 05:30:00', '2026-12-05 05:30:00'),
(43, 19, 60, 44, 25.0000, 1.0000, 387500.00, 11000.0000, '2026-12-05 05:30:00', '2026-12-05 05:30:00'),
(44, 20, 13, 21, 1.0000, 8.0000, 29000.00, 20000.0000, '2026-12-05 07:50:00', '2026-12-05 07:50:00'),
(45, 20, 45, 37, 1.0000, 6.0000, 19000.00, 12500.0000, '2026-12-05 07:50:00', '2026-12-05 07:50:00'),
(46, 21, 51, 40, 1.0000, 6.0000, 62000.00, 43000.0000, '2026-12-05 09:20:00', '2026-12-05 09:20:00'),
(47, 21, 55, 42, 1.0000, 10.0000, 13000.00, 8500.0000, '2026-12-05 09:20:00', '2026-12-05 09:20:00'),
(48, 22, 11, 18, 1.0000, 20.0000, 6500.00, 4400.0000, '2026-12-06 02:45:00', '2026-12-06 02:45:00'),
(49, 22, 57, 43, 1.0000, 4.0000, 25000.00, 17000.0000, '2026-12-06 02:45:00', '2026-12-06 02:45:00'),
(50, 23, 22, 25, 12.0000, 1.0000, 432000.00, 27000.0000, '2026-12-06 04:30:00', '2026-12-06 04:30:00'),
(51, 23, 33, 31, 1.0000, 6.0000, 65000.00, 46043.4783, '2026-12-06 04:30:00', '2026-12-06 04:30:00'),
(52, 24, 41, 35, 1.0000, 4.0000, 385000.00, 275000.0000, '2026-12-06 07:05:00', '2026-12-06 07:05:00'),
(53, 24, 43, 36, 1.0000, 4.0000, 35000.00, 23000.0000, '2026-12-06 07:05:00', '2026-12-06 07:05:00'),
(54, 25, 61, 45, 1.0000, 30.0000, 1500.00, 900.0000, '2026-12-06 08:50:00', '2026-12-06 08:50:00'),
(55, 25, 63, 46, 1.0000, 20.0000, 3500.00, 2100.0000, '2026-12-06 08:50:00', '2026-12-06 08:50:00'),
(56, 25, 66, 47, 12.0000, 1.0000, 120000.00, 7200.0000, '2026-12-06 08:50:00', '2026-12-06 08:50:00'),
(57, 26, 17, 23, 1.0000, 8.0000, 42000.00, 29953.1250, '2026-12-07 04:05:00', '2026-12-07 04:05:00'),
(58, 26, 15, 22, 1.0000, 6.0000, 36000.00, 25000.0000, '2026-12-07 04:05:00', '2026-12-07 04:05:00'),
(59, 27, 36, 32, 12.0000, 1.0000, 816000.00, 49735.2941, '2026-12-07 05:40:00', '2026-12-07 05:40:00'),
(60, 27, 46, 37, 10.0000, 1.0000, 175000.00, 13017.2414, '2026-12-07 05:40:00', '2026-12-07 05:40:00'),
(61, 28, 5, 8, 1.0000, 20.0000, 9800.00, 6900.0000, '2026-12-07 07:25:00', '2026-12-07 07:25:00'),
(62, 28, 69, 49, 1.0000, 4.0000, 18000.00, 12000.0000, '2026-12-07 07:25:00', '2026-12-07 07:25:00'),
(63, 29, 27, 28, 1.0000, 3.0000, 135000.00, 92000.0000, '2026-12-07 08:55:00', '2026-12-07 08:55:00'),
(64, 29, 71, 50, 1.0000, 4.0000, 245000.00, 172000.0000, '2026-12-07 08:55:00', '2026-12-07 08:55:00'),
(65, 30, 13, 21, 1.0000, 6.0000, 29000.00, 20000.0000, '2026-12-08 04:15:00', '2026-12-08 04:15:00'),
(66, 30, 21, 25, 1.0000, 6.0000, 38000.00, 27000.0000, '2026-12-08 04:15:00', '2026-12-08 04:15:00'),
(67, 31, 10, 16, 100.0000, 1.0000, 345000.00, 2500.0000, '2026-12-08 05:50:00', '2026-12-08 05:50:00'),
(68, 31, 59, 44, 1.0000, 15.0000, 16500.00, 11000.0000, '2026-12-08 05:50:00', '2026-12-08 05:50:00'),
(69, 32, 53, 41, 1.0000, 3.0000, 95000.00, 66000.0000, '2026-12-08 07:30:00', '2026-12-08 07:30:00'),
(70, 32, 55, 42, 1.0000, 8.0000, 13000.00, 8500.0000, '2026-12-08 07:30:00', '2026-12-08 07:30:00'),
(71, 33, 23, 26, 1.0000, 6.0000, 55000.00, 38000.0000, '2026-12-08 09:10:00', '2026-12-08 09:10:00'),
(72, 33, 25, 27, 1.0000, 6.0000, 48000.00, 33000.0000, '2026-12-08 09:10:00', '2026-12-08 09:10:00'),
(73, 34, 65, 47, 1.0000, 10.0000, 11000.00, 6861.1765, '2026-12-09 03:50:00', '2026-12-09 03:50:00'),
(74, 34, 67, 48, 1.0000, 5.0000, 14000.00, 9000.0000, '2026-12-09 03:50:00', '2026-12-09 03:50:00'),
(75, 34, 69, 49, 1.0000, 4.0000, 18000.00, 12000.0000, '2026-12-09 03:50:00', '2026-12-09 03:50:00'),
(76, 35, 46, 37, 10.0000, 1.0000, 175000.00, 13017.2414, '2026-12-09 04:45:00', '2026-12-09 04:45:00'),
(77, 35, 50, 39, 10.0000, 1.0000, 230000.00, 15610.1695, '2026-12-09 04:45:00', '2026-12-09 04:45:00'),
(78, 36, 33, 31, 1.0000, 6.0000, 65000.00, 45888.3666, '2026-12-09 06:20:00', '2026-12-09 06:20:00'),
(79, 36, 35, 32, 1.0000, 6.0000, 71000.00, 49735.2941, '2026-12-09 06:20:00', '2026-12-09 06:20:00'),
(80, 37, 7, 13, 1.0000, 30.0000, 12500.00, 8920.0000, '2026-12-09 07:55:00', '2026-12-09 07:55:00'),
(81, 37, 47, 38, 1.0000, 8.0000, 24000.00, 16000.0000, '2026-12-09 07:55:00', '2026-12-09 07:55:00'),
(82, 38, 19, 24, 1.0000, 4.0000, 72000.00, 50000.0000, '2026-12-09 09:15:00', '2026-12-09 09:15:00'),
(83, 38, 29, 29, 1.0000, 8.0000, 14000.00, 9500.0000, '2026-12-09 09:15:00', '2026-12-09 09:15:00'),
(84, 39, 1, 4, 1.0000, 47.0000, 7500.00, 5477.7778, '2026-12-10 03:15:00', '2026-12-10 03:15:00'),
(85, 39, 65, 47, 1.0000, 4.0000, 11000.00, 6861.1765, '2026-12-10 03:15:00', '2026-12-10 03:15:00'),
(86, 40, 37, 33, 1.0000, 6.0000, 69000.00, 47500.0000, '2026-12-10 05:10:00', '2026-12-10 05:10:00'),
(87, 40, 39, 34, 1.0000, 4.0000, 72000.00, 49500.0000, '2026-12-10 05:10:00', '2026-12-10 05:10:00'),
(88, 40, 43, 36, 1.0000, 4.0000, 35000.00, 23000.0000, '2026-12-10 05:10:00', '2026-12-10 05:10:00'),
(89, 41, 17, 23, 1.0000, 8.0000, 42000.00, 29953.1250, '2026-12-10 07:20:00', '2026-12-10 07:20:00'),
(90, 41, 49, 39, 1.0000, 10.0000, 24500.00, 15610.1695, '2026-12-10 07:20:00', '2026-12-10 07:20:00'),
(91, 42, 41, 35, 1.0000, 4.0000, 385000.00, 275000.0000, '2026-12-10 08:50:00', '2026-12-10 08:50:00'),
(92, 42, 51, 40, 1.0000, 4.0000, 62000.00, 43000.0000, '2026-12-10 08:50:00', '2026-12-10 08:50:00'),
(93, 43, 15, 22, 1.0000, 6.0000, 36000.00, 25000.0000, '2026-12-11 04:20:00', '2026-12-11 04:20:00'),
(94, 43, 21, 25, 1.0000, 6.0000, 38000.00, 27000.0000, '2026-12-11 04:20:00', '2026-12-11 04:20:00'),
(95, 44, 2, 2, 50.0000, 1.0000, 350000.00, 5477.7778, '2026-12-11 06:05:00', '2026-12-11 06:05:00'),
(96, 44, 50, 39, 10.0000, 1.0000, 230000.00, 15610.1695, '2026-12-11 06:05:00', '2026-12-11 06:05:00'),
(97, 45, 59, 44, 1.0000, 15.0000, 16500.00, 11000.0000, '2026-12-11 07:40:00', '2026-12-11 07:40:00'),
(98, 45, 61, 45, 1.0000, 35.0000, 1500.00, 900.0000, '2026-12-11 07:40:00', '2026-12-11 07:40:00'),
(99, 45, 63, 46, 1.0000, 20.0000, 3500.00, 2100.0000, '2026-12-11 07:40:00', '2026-12-11 07:40:00'),
(100, 46, 71, 50, 1.0000, 4.0000, 245000.00, 172000.0000, '2026-12-11 09:15:00', '2026-12-11 09:15:00'),
(101, 46, 31, 30, 1.0000, 4.0000, 64000.00, 44000.0000, '2026-12-11 09:15:00', '2026-12-11 09:15:00'),
(102, 47, 45, 37, 1.0000, 8.0000, 19000.00, 13017.2414, '2026-12-12 03:30:00', '2026-12-12 03:30:00'),
(103, 47, 57, 43, 1.0000, 4.0000, 25000.00, 17000.0000, '2026-12-12 03:30:00', '2026-12-12 03:30:00'),
(104, 48, 18, 23, 12.0000, 1.0000, 480000.00, 29953.1250, '2026-12-12 05:15:00', '2026-12-12 05:15:00'),
(105, 48, 25, 27, 1.0000, 8.0000, 48000.00, 33000.0000, '2026-12-12 05:15:00', '2026-12-12 05:15:00'),
(106, 49, 11, 18, 1.0000, 25.0000, 6500.00, 4400.0000, '2026-12-12 07:30:00', '2026-12-12 07:30:00'),
(107, 49, 55, 42, 1.0000, 10.0000, 13000.00, 8500.0000, '2026-12-12 07:30:00', '2026-12-12 07:30:00'),
(108, 50, 27, 28, 1.0000, 3.0000, 135000.00, 92000.0000, '2026-12-12 09:05:00', '2026-12-12 09:05:00'),
(109, 50, 33, 31, 1.0000, 4.0000, 65000.00, 45888.3666, '2026-12-12 09:05:00', '2026-12-12 09:05:00'),
(110, 51, 14, 21, 12.0000, 1.0000, 324000.00, 20000.0000, '2026-12-13 03:50:00', '2026-12-13 03:50:00'),
(111, 51, 29, 29, 1.0000, 6.0000, 14000.00, 9500.0000, '2026-12-13 03:50:00', '2026-12-13 03:50:00'),
(112, 52, 4, 6, 50.0000, 1.0000, 495000.00, 7712.5000, '2026-12-13 05:35:00', '2026-12-13 05:35:00'),
(113, 52, 35, 32, 1.0000, 8.0000, 71000.00, 49735.2941, '2026-12-13 05:35:00', '2026-12-13 05:35:00'),
(114, 53, 53, 41, 1.0000, 2.0000, 95000.00, 66000.0000, '2026-12-13 07:40:00', '2026-12-13 07:40:00'),
(115, 53, 69, 49, 1.0000, 5.0000, 18000.00, 12000.0000, '2026-12-13 07:40:00', '2026-12-13 07:40:00'),
(116, 53, 67, 48, 1.0000, 5.0000, 14000.00, 9000.0000, '2026-12-13 07:40:00', '2026-12-13 07:40:00'),
(117, 54, 47, 38, 1.0000, 8.0000, 24000.00, 16000.0000, '2026-12-13 09:15:00', '2026-12-13 09:15:00'),
(118, 54, 49, 39, 1.0000, 6.0000, 24500.00, 15610.1695, '2026-12-13 09:15:00', '2026-12-13 09:15:00'),
(119, 55, 23, 26, 1.0000, 6.0000, 55000.00, 39125.0000, '2026-12-14 03:45:00', '2026-12-14 03:45:00'),
(120, 55, 15, 22, 1.0000, 6.0000, 36000.00, 25000.0000, '2026-12-14 03:45:00', '2026-12-14 03:45:00'),
(121, 56, 8, 14, 50.0000, 1.0000, 590000.00, 8920.0000, '2026-12-14 05:25:00', '2026-12-14 05:25:00'),
(122, 56, 34, 31, 12.0000, 1.0000, 744000.00, 45888.3666, '2026-12-14 05:25:00', '2026-12-14 05:25:00'),
(123, 57, 66, 47, 12.0000, 1.0000, 120000.00, 6861.1765, '2026-12-14 07:30:00', '2026-12-14 07:30:00'),
(124, 57, 61, 45, 1.0000, 30.0000, 1500.00, 900.0000, '2026-12-14 07:30:00', '2026-12-14 07:30:00'),
(125, 58, 19, 24, 1.0000, 6.0000, 72000.00, 50000.0000, '2026-12-14 09:00:00', '2026-12-14 09:00:00'),
(126, 58, 43, 36, 1.0000, 4.0000, 35000.00, 23000.0000, '2026-12-14 09:00:00', '2026-12-14 09:00:00'),
(127, 59, 1, 3, 1.0000, 30.0000, 7500.00, 5477.7778, '2026-12-15 04:20:00', '2026-12-15 04:20:00'),
(128, 59, 45, 37, 1.0000, 10.0000, 19000.00, 13017.2414, '2026-12-15 04:20:00', '2026-12-15 04:20:00'),
(129, 60, 22, 25, 12.0000, 1.0000, 432000.00, 27000.0000, '2026-12-15 06:05:00', '2026-12-15 06:05:00'),
(130, 60, 17, 23, 1.0000, 8.0000, 42000.00, 29953.1250, '2026-12-15 06:05:00', '2026-12-15 06:05:00'),
(131, 61, 35, 32, 1.0000, 6.0000, 71000.00, 49735.2941, '2026-12-15 07:40:00', '2026-12-15 07:40:00'),
(132, 61, 37, 33, 1.0000, 6.0000, 69000.00, 47500.0000, '2026-12-15 07:40:00', '2026-12-15 07:40:00'),
(133, 62, 51, 40, 1.0000, 6.0000, 62000.00, 43000.0000, '2026-12-15 09:05:00', '2026-12-15 09:05:00'),
(134, 62, 57, 43, 1.0000, 4.0000, 25000.00, 17000.0000, '2026-12-15 09:05:00', '2026-12-15 09:05:00'),
(135, 63, 35, NULL, 1.0000, 6.0000, 71000.00, 51596.2567, '2026-12-16 03:20:00', '2026-12-16 03:20:00'),
(136, 63, 39, 34, 1.0000, 4.0000, 72000.00, 49500.0000, '2026-12-16 03:20:00', '2026-12-16 03:20:00'),
(137, 64, 9, 15, 1.0000, 50.0000, 3800.00, 2630.4348, '2026-12-16 04:45:00', '2026-12-16 04:45:00'),
(138, 64, 59, 44, 1.0000, 20.0000, 16500.00, 11000.0000, '2026-12-16 04:45:00', '2026-12-16 04:45:00'),
(139, 65, 35, 64, 1.0000, 5.0000, 71000.00, 51596.2567, '2026-12-16 06:15:00', '2026-12-16 06:15:00'),
(140, 65, 17, 23, 1.0000, 4.0000, 42000.00, 29953.1250, '2026-12-16 06:15:00', '2026-12-16 06:15:00'),
(141, 66, 41, 35, 1.0000, 3.0000, 385000.00, 275000.0000, '2026-12-16 07:40:00', '2026-12-16 07:40:00'),
(142, 66, 53, 41, 1.0000, 2.0000, 95000.00, 66000.0000, '2026-12-16 07:40:00', '2026-12-16 07:40:00'),
(143, 67, 25, 27, 1.0000, 8.0000, 48000.00, 33000.0000, '2026-12-16 09:10:00', '2026-12-16 09:10:00'),
(144, 67, 63, 46, 1.0000, 20.0000, 3500.00, 2100.0000, '2026-12-16 09:10:00', '2026-12-16 09:10:00'),
(145, 68, 16, 22, 12.0000, 1.0000, 408000.00, 25937.5000, '2026-12-17 04:15:00', '2026-12-17 04:15:00'),
(146, 68, 29, 29, 1.0000, 6.0000, 14000.00, 9500.0000, '2026-12-17 04:15:00', '2026-12-17 04:15:00'),
(147, 69, 3, 7, 1.0000, 25.0000, 11000.00, 7712.5000, '2026-12-17 05:55:00', '2026-12-17 05:55:00'),
(148, 69, 35, 64, 1.0000, 8.0000, 71000.00, 51596.2567, '2026-12-17 05:55:00', '2026-12-17 05:55:00'),
(149, 70, 71, 50, 1.0000, 3.0000, 245000.00, 172000.0000, '2026-12-17 07:35:00', '2026-12-17 07:35:00'),
(150, 70, 69, 49, 1.0000, 6.0000, 18000.00, 12000.0000, '2026-12-17 07:35:00', '2026-12-17 07:35:00'),
(151, 71, 23, 26, 1.0000, 6.0000, 55000.00, 39125.0000, '2026-12-17 09:00:00', '2026-12-17 09:00:00'),
(152, 71, 45, 37, 1.0000, 6.0000, 19000.00, 13017.2414, '2026-12-17 09:00:00', '2026-12-17 09:00:00'),
(153, 72, 5, 8, 1.0000, 15.0000, 9800.00, 6900.0000, '2026-12-18 02:30:00', '2026-12-18 02:30:00'),
(154, 72, 49, 39, 1.0000, 8.0000, 24500.00, 15610.1695, '2026-12-18 02:30:00', '2026-12-18 02:30:00'),
(155, 72, 65, 47, 1.0000, 8.0000, 11000.00, 6861.1765, '2026-12-18 02:30:00', '2026-12-18 02:30:00'),
(156, 73, 18, NULL, 12.0000, 1.0000, 480000.00, 29953.1250, '2026-12-18 04:35:00', '2026-12-18 04:35:00'),
(157, 73, 19, 24, 1.0000, 6.0000, 72000.00, 51551.7241, '2026-12-18 04:35:00', '2026-12-18 04:35:00'),
(158, 74, 33, 31, 1.0000, 8.0000, 65000.00, 45888.3666, '2026-12-18 07:15:00', '2026-12-18 07:15:00'),
(159, 74, 31, 30, 1.0000, 6.0000, 64000.00, 44562.5000, '2026-12-18 07:15:00', '2026-12-18 07:15:00'),
(160, 74, 43, 36, 1.0000, 4.0000, 35000.00, 23000.0000, '2026-12-18 07:15:00', '2026-12-18 07:15:00'),
(161, 75, 1, 54, 1.0000, 25.0000, 7500.00, 5477.7778, '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(162, 75, 47, 38, 1.0000, 8.0000, 24000.00, 16220.5882, '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(163, 76, 13, 21, 1.0000, 8.0000, 29000.00, 20000.0000, '2026-12-18 18:13:19', '2026-12-18 18:13:19'),
(164, 76, 21, 25, 1.0000, 6.0000, 38000.00, 27000.0000, '2026-12-18 18:13:19', '2026-12-18 18:13:19'),
(165, 76, 55, 42, 1.0000, 8.0000, 13000.00, 8500.0000, '2026-12-18 18:13:19', '2026-12-18 18:13:19'),
(166, 77, 27, 28, 1.0000, 2.0000, 135000.00, 92000.0000, '2026-12-18 18:25:19', '2026-12-18 18:25:19'),
(167, 77, 53, 41, 1.0000, 2.0000, 95000.00, 66000.0000, '2026-12-18 18:25:19', '2026-12-18 18:25:19'),
(168, 77, 35, 64, 1.0000, 6.0000, 71000.00, 51596.2567, '2026-12-18 18:25:19', '2026-12-18 18:25:19'),
(169, 78, 11, 19, 1.0000, 20.0000, 6500.00, 4400.0000, '2026-12-18 18:37:19', '2026-12-18 18:37:19'),
(170, 78, 67, 48, 1.0000, 6.0000, 14000.00, 9000.0000, '2026-12-18 18:37:19', '2026-12-18 18:37:19'),
(171, 78, 65, 47, 1.0000, 6.0000, 11000.00, 6861.1765, '2026-12-18 18:37:19', '2026-12-18 18:37:19'),
(172, 79, 7, 11, 1.0000, 25.0000, 12500.00, 8920.0000, '2026-12-18 18:49:19', '2026-12-18 18:49:19'),
(173, 79, 17, 51, 1.0000, 8.0000, 42000.00, 29953.1250, '2026-12-18 18:49:19', '2026-12-18 18:49:19'),
(174, 79, 51, 40, 1.0000, 4.0000, 62000.00, 43000.0000, '2026-12-18 18:49:19', '2026-12-18 18:49:19'),
(175, 80, 37, 33, 1.0000, 6.0000, 69000.00, 47500.0000, '2026-12-18 19:01:19', '2026-12-18 19:01:19'),
(176, 80, 57, 43, 1.0000, 4.0000, 25000.00, 17000.0000, '2026-12-18 19:01:19', '2026-12-18 19:01:19'),
(177, 80, 61, 71, 1.0000, 20.0000, 1500.00, 900.0000, '2026-12-18 19:01:19', '2026-12-18 19:01:19'),
(178, 80, 63, 46, 1.0000, 10.0000, 3500.00, 2100.0000, '2026-12-18 19:01:19', '2026-12-18 19:01:19');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `product_batch_id` bigint UNSIGNED DEFAULT NULL,
  `movement_date` datetime NOT NULL,
  `type` enum('opening','purchase','purchase_return','sale','sale_void','write_off') COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint UNSIGNED DEFAULT NULL,
  `qty_in` decimal(15,4) NOT NULL DEFAULT '0.0000',
  `qty_out` decimal(15,4) NOT NULL DEFAULT '0.0000',
  `unit_cost` decimal(18,4) NOT NULL,
  `balance_qty` decimal(15,4) NOT NULL,
  `balance_hpp` decimal(18,4) NOT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `product_id`, `product_batch_id`, `movement_date`, `type`, `source_type`, `source_id`, `qty_in`, `qty_out`, `unit_cost`, `balance_qty`, `balance_hpp`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 3, 50.0000, 0.0000, 5200.0000, 50.0000, 5200.0000, '4 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(2, 1, 2, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 3, 50.0000, 0.0000, 5200.0000, 100.0000, 5200.0000, '4 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(3, 1, 3, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 3, 50.0000, 0.0000, 5200.0000, 150.0000, 5200.0000, '4 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(4, 1, 4, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 3, 50.0000, 0.0000, 5200.0000, 200.0000, 5200.0000, '4 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(5, 2, 5, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 4, 50.0000, 0.0000, 7400.0000, 50.0000, 7400.0000, '3 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(6, 2, 6, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 4, 50.0000, 0.0000, 7400.0000, 100.0000, 7400.0000, '3 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(7, 2, 7, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 4, 50.0000, 0.0000, 7400.0000, 150.0000, 7400.0000, '3 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(8, 3, 8, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 5, 50.0000, 0.0000, 6900.0000, 50.0000, 6900.0000, '3 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(9, 3, 9, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 5, 50.0000, 0.0000, 6900.0000, 100.0000, 6900.0000, '3 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(10, 3, 10, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 5, 50.0000, 0.0000, 6900.0000, 150.0000, 6900.0000, '3 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(11, 4, 11, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 6, 50.0000, 0.0000, 8600.0000, 50.0000, 8600.0000, '4 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(12, 4, 12, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 6, 50.0000, 0.0000, 8600.0000, 100.0000, 8600.0000, '4 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(13, 4, 13, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 6, 50.0000, 0.0000, 8600.0000, 150.0000, 8600.0000, '4 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(14, 4, 14, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 6, 50.0000, 0.0000, 8600.0000, 200.0000, 8600.0000, '4 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(15, 5, 15, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 7, 100.0000, 0.0000, 2500.0000, 100.0000, 2500.0000, '3 rol awal @ 100m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(16, 5, 16, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 7, 100.0000, 0.0000, 2500.0000, 200.0000, 2500.0000, '3 rol awal @ 100m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(17, 5, 17, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 7, 100.0000, 0.0000, 2500.0000, 300.0000, 2500.0000, '3 rol awal @ 100m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(18, 6, 18, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 8, 50.0000, 0.0000, 4400.0000, 50.0000, 4400.0000, '3 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(19, 6, 19, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 8, 50.0000, 0.0000, 4400.0000, 100.0000, 4400.0000, '3 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(20, 6, 20, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 8, 50.0000, 0.0000, 4400.0000, 150.0000, 4400.0000, '3 rol awal @ 50m', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(21, 7, 21, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 9, 72.0000, 0.0000, 20000.0000, 72.0000, 20000.0000, 'Stok awal 6 box (72 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(22, 8, 22, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 10, 60.0000, 0.0000, 25000.0000, 60.0000, 25000.0000, 'Stok awal 5 box (60 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(23, 9, 23, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 11, 72.0000, 0.0000, 28500.0000, 72.0000, 28500.0000, 'Stok awal 6 box (72 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(24, 10, 24, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 12, 36.0000, 0.0000, 50000.0000, 36.0000, 50000.0000, 'Stok awal 3 dus (36 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(25, 11, 25, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 13, 60.0000, 0.0000, 26000.0000, 60.0000, 26000.0000, 'Stok awal 5 box (60 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(26, 12, 26, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 14, 40.0000, 0.0000, 38000.0000, 40.0000, 38000.0000, 'Stok awal 4 box (40 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(27, 13, 27, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 15, 40.0000, 0.0000, 33000.0000, 40.0000, 33000.0000, 'Stok awal 2 dus (40 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(28, 14, 28, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 16, 20.0000, 0.0000, 92000.0000, 20.0000, 92000.0000, 'Stok awal 2 dus (20 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(29, 15, 29, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 17, 84.0000, 0.0000, 9500.0000, 84.0000, 9500.0000, 'Stok awal 7 box (84 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(30, 16, 30, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 18, 36.0000, 0.0000, 44000.0000, 36.0000, 44000.0000, 'Stok awal 3 box (36 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(31, 17, 31, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 19, 48.0000, 0.0000, 45000.0000, 48.0000, 45000.0000, 'Stok awal 4 box (48 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(32, 18, 32, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 20, 48.0000, 0.0000, 46500.0000, 48.0000, 46500.0000, 'Stok awal 4 box (48 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(33, 19, 33, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 21, 36.0000, 0.0000, 47500.0000, 36.0000, 47500.0000, 'Stok awal 3 box (36 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(34, 20, 34, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 22, 36.0000, 0.0000, 49500.0000, 36.0000, 49500.0000, 'Stok awal 3 box (36 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(35, 21, 35, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 23, 20.0000, 0.0000, 275000.0000, 20.0000, 275000.0000, 'Stok awal 20 pcs', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(36, 22, 36, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 24, 30.0000, 0.0000, 23000.0000, 30.0000, 23000.0000, 'Stok awal 3 dus (30 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(37, 23, 37, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 25, 70.0000, 0.0000, 12500.0000, 70.0000, 12500.0000, 'Stok awal 7 box (70 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(38, 24, 38, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 26, 60.0000, 0.0000, 16000.0000, 60.0000, 16000.0000, 'Stok awal 6 box (60 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(39, 25, 39, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 27, 70.0000, 0.0000, 15000.0000, 70.0000, 15000.0000, 'Stok awal 7 box (70 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(40, 26, 40, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 28, 36.0000, 0.0000, 43000.0000, 36.0000, 43000.0000, 'Stok awal 3 dus (36 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(41, 27, 41, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 29, 20.0000, 0.0000, 66000.0000, 20.0000, 66000.0000, 'Stok awal 2 dus (20 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(42, 28, 42, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 30, 80.0000, 0.0000, 8500.0000, 80.0000, 8500.0000, 'Stok awal 4 box (80 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(43, 29, 43, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 31, 48.0000, 0.0000, 17000.0000, 48.0000, 17000.0000, 'Stok awal 4 box (48 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(44, 30, 44, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 32, 100.0000, 0.0000, 11000.0000, 100.0000, 11000.0000, 'Stok awal 4 pak (100 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(45, 31, 45, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 33, 120.0000, 0.0000, 900.0000, 120.0000, 900.0000, 'Stok awal 120 pcs', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(46, 32, 46, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 34, 120.0000, 0.0000, 2100.0000, 120.0000, 2100.0000, 'Stok awal 6 pak (120 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(47, 33, 47, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 35, 96.0000, 0.0000, 7200.0000, 96.0000, 7200.0000, 'Stok awal 8 lusin (96 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(48, 34, 48, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 36, 60.0000, 0.0000, 9000.0000, 60.0000, 9000.0000, 'Stok awal 6 pak (60 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(49, 35, 49, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 37, 48.0000, 0.0000, 12000.0000, 48.0000, 12000.0000, 'Stok awal 4 lusin (48 pcs)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(50, 36, 50, '2026-11-30 17:00:00', 'opening', 'App\\Models\\OpeningBalanceItem', 38, 20.0000, 0.0000, 172000.0000, 20.0000, 172000.0000, 'Stok awal 5 dus (20 unit)', 1, '2026-11-30 10:00:00', '2026-11-30 10:00:00'),
(51, 9, 51, '2026-12-01 10:00:00', 'purchase', 'App\\Models\\GoodsReceipt', 1, 72.0000, 0.0000, 31500.0000, 144.0000, 30000.0000, 'Penerimaan penuh PO #1 CV Cahaya Lampu Makmur', 2, '2026-12-01 03:00:00', '2026-12-01 03:00:00'),
(52, 11, 52, '2026-12-01 10:00:00', 'purchase', 'App\\Models\\GoodsReceipt', 1, 60.0000, 0.0000, 28000.0000, 120.0000, 27000.0000, 'Penerimaan penuh PO #1 CV Cahaya Lampu Makmur', 2, '2026-12-01 03:00:00', '2026-12-01 03:00:00'),
(53, 7, 53, '2026-12-01 10:00:00', 'purchase', 'App\\Models\\GoodsReceipt', 1, 48.0000, 0.0000, 20000.0000, 120.0000, 20000.0000, 'Penerimaan penuh PO #1 CV Cahaya Lampu Makmur', 2, '2026-12-01 03:00:00', '2026-12-01 03:00:00'),
(54, 7, 21, '2026-12-01 09:30:00', 'sale', 'App\\Models\\Sale', 1, 0.0000, 6.0000, 20000.0000, 114.0000, 20000.0000, NULL, 3, '2026-12-01 02:30:00', '2026-12-01 02:30:00'),
(55, 15, 29, '2026-12-01 09:30:00', 'sale', 'App\\Models\\Sale', 1, 0.0000, 6.0000, 9500.0000, 78.0000, 9500.0000, NULL, 3, '2026-12-01 02:30:00', '2026-12-01 02:30:00'),
(56, 33, 47, '2026-12-01 09:30:00', 'sale', 'App\\Models\\Sale', 1, 0.0000, 4.0000, 7200.0000, 92.0000, 7200.0000, NULL, 3, '2026-12-01 02:30:00', '2026-12-01 02:30:00'),
(57, 9, 23, '2026-12-01 11:20:00', 'sale', 'App\\Models\\Sale', 2, 0.0000, 12.0000, 30000.0000, 132.0000, 30000.0000, NULL, 3, '2026-12-01 04:20:00', '2026-12-01 04:20:00'),
(58, 4, 11, '2026-12-01 11:20:00', 'sale', 'App\\Models\\Sale', 2, 0.0000, 25.0000, 8600.0000, 175.0000, 8600.0000, NULL, 3, '2026-12-01 04:20:00', '2026-12-01 04:20:00'),
(59, 17, 31, '2026-12-01 11:20:00', 'sale', 'App\\Models\\Sale', 2, 0.0000, 4.0000, 45000.0000, 44.0000, 45000.0000, NULL, 3, '2026-12-01 04:20:00', '2026-12-01 04:20:00'),
(60, 23, 37, '2026-12-01 14:10:00', 'sale', 'App\\Models\\Sale', 3, 0.0000, 8.0000, 12500.0000, 62.0000, 12500.0000, NULL, 4, '2026-12-01 07:10:00', '2026-12-01 07:10:00'),
(61, 25, 39, '2026-12-01 14:10:00', 'sale', 'App\\Models\\Sale', 3, 0.0000, 6.0000, 15000.0000, 64.0000, 15000.0000, NULL, 4, '2026-12-01 07:10:00', '2026-12-01 07:10:00'),
(62, 32, 46, '2026-12-01 14:10:00', 'sale', 'App\\Models\\Sale', 3, 0.0000, 14.0000, 2100.0000, 106.0000, 2100.0000, NULL, 4, '2026-12-01 07:10:00', '2026-12-01 07:10:00'),
(63, 14, 28, '2026-12-01 16:05:00', 'sale', 'App\\Models\\Sale', 4, 0.0000, 3.0000, 92000.0000, 17.0000, 92000.0000, NULL, 4, '2026-12-01 09:05:00', '2026-12-01 09:05:00'),
(64, 26, 40, '2026-12-01 16:05:00', 'sale', 'App\\Models\\Sale', 4, 0.0000, 4.0000, 43000.0000, 32.0000, 43000.0000, NULL, 4, '2026-12-01 09:05:00', '2026-12-01 09:05:00'),
(65, 9, 51, '2026-12-02 09:45:00', 'purchase_return', 'App\\Models\\PurchaseReturn', 1, 0.0000, 4.0000, 31500.0000, 128.0000, 29953.1250, '4 pcs bohlam Philips 12W redup saat tes QC, potong utang PO', 2, '2026-12-02 02:45:00', '2026-12-02 02:45:00'),
(66, 11, 25, '2026-12-02 09:50:00', 'sale', 'App\\Models\\Sale', 5, 0.0000, 6.0000, 27000.0000, 114.0000, 27000.0000, NULL, 3, '2026-12-02 02:50:00', '2026-12-02 02:50:00'),
(67, 28, 42, '2026-12-02 09:50:00', 'sale', 'App\\Models\\Sale', 5, 0.0000, 8.0000, 8500.0000, 72.0000, 8500.0000, NULL, 3, '2026-12-02 02:50:00', '2026-12-02 02:50:00'),
(68, 21, 35, '2026-12-02 11:45:00', 'sale', 'App\\Models\\Sale', 6, 0.0000, 3.0000, 275000.0000, 17.0000, 275000.0000, NULL, 3, '2026-12-02 04:45:00', '2026-12-02 04:45:00'),
(69, 18, 32, '2026-12-02 11:45:00', 'sale', 'App\\Models\\Sale', 6, 0.0000, 6.0000, 46500.0000, 42.0000, 46500.0000, NULL, 3, '2026-12-02 04:45:00', '2026-12-02 04:45:00'),
(70, 22, 36, '2026-12-02 11:45:00', 'sale', 'App\\Models\\Sale', 6, 0.0000, 3.0000, 23000.0000, 27.0000, 23000.0000, NULL, 3, '2026-12-02 04:45:00', '2026-12-02 04:45:00'),
(71, 30, 44, '2026-12-02 14:20:00', 'sale', 'App\\Models\\Sale', 7, 0.0000, 15.0000, 11000.0000, 85.0000, 11000.0000, NULL, 4, '2026-12-02 07:20:00', '2026-12-02 07:20:00'),
(72, 31, 45, '2026-12-02 14:20:00', 'sale', 'App\\Models\\Sale', 7, 0.0000, 25.0000, 900.0000, 95.0000, 900.0000, NULL, 4, '2026-12-02 07:20:00', '2026-12-02 07:20:00'),
(73, 34, 48, '2026-12-02 14:20:00', 'sale', 'App\\Models\\Sale', 7, 0.0000, 4.0000, 9000.0000, 56.0000, 9000.0000, NULL, 4, '2026-12-02 07:20:00', '2026-12-02 07:20:00'),
(74, 5, 15, '2026-12-02 16:00:00', 'sale', 'App\\Models\\Sale', 8, 0.0000, 40.0000, 2500.0000, 260.0000, 2500.0000, NULL, 4, '2026-12-02 09:00:00', '2026-12-02 09:00:00'),
(75, 24, 38, '2026-12-02 16:00:00', 'sale', 'App\\Models\\Sale', 8, 0.0000, 6.0000, 16000.0000, 54.0000, 16000.0000, NULL, 4, '2026-12-02 09:00:00', '2026-12-02 09:00:00'),
(76, 1, 54, '2026-12-03 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 2, 50.0000, 0.0000, 5700.0000, 250.0000, 5300.0000, 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara', 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(77, 1, 55, '2026-12-03 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 2, 50.0000, 0.0000, 5700.0000, 300.0000, 5366.6667, 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara', 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(78, 1, 56, '2026-12-03 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 2, 50.0000, 0.0000, 5700.0000, 350.0000, 5414.2857, 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara', 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(79, 1, 57, '2026-12-03 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 2, 50.0000, 0.0000, 5700.0000, 400.0000, 5450.0000, 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara', 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(80, 1, 58, '2026-12-03 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 2, 50.0000, 0.0000, 5700.0000, 450.0000, 5477.7778, 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara', 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(81, 4, 59, '2026-12-03 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 2, 50.0000, 0.0000, 9200.0000, 225.0000, 8733.3333, 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara', 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(82, 4, 60, '2026-12-03 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 2, 50.0000, 0.0000, 9200.0000, 275.0000, 8818.1818, 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara', 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(83, 4, 61, '2026-12-03 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 2, 50.0000, 0.0000, 9200.0000, 325.0000, 8876.9231, 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara', 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(84, 4, 62, '2026-12-03 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 2, 50.0000, 0.0000, 9200.0000, 375.0000, 8920.0000, 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara', 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(85, 30, 63, '2026-12-03 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 2, 75.0000, 0.0000, 11000.0000, 160.0000, 11000.0000, 'Penerimaan penuh PO #2 PT Sinar Kabel Nusantara', 2, '2026-12-03 02:50:00', '2026-12-03 02:50:00'),
(86, 8, 22, '2026-12-03 09:40:00', 'sale', 'App\\Models\\Sale', 9, 0.0000, 6.0000, 25000.0000, 54.0000, 25000.0000, NULL, 3, '2026-12-03 02:40:00', '2026-12-03 02:40:00'),
(87, 29, 43, '2026-12-03 09:40:00', 'sale', 'App\\Models\\Sale', 9, 0.0000, 4.0000, 17000.0000, 44.0000, 17000.0000, NULL, 3, '2026-12-03 02:40:00', '2026-12-03 02:40:00'),
(88, 1, 1, '2026-12-03 11:15:00', 'sale', 'App\\Models\\Sale', 10, 0.0000, 50.0000, 5477.7778, 400.0000, 5477.7778, NULL, 3, '2026-12-03 04:15:00', '2026-12-03 04:15:00'),
(89, 9, 23, '2026-12-03 11:15:00', 'sale', 'App\\Models\\Sale', 10, 0.0000, 12.0000, 29953.1250, 116.0000, 29953.1250, NULL, 3, '2026-12-03 04:15:00', '2026-12-03 04:15:00'),
(90, 17, 31, '2026-12-03 13:10:00', 'sale', 'App\\Models\\Sale', 11, 0.0000, 4.0000, 45000.0000, 40.0000, 45000.0000, NULL, 4, '2026-12-03 06:10:00', '2026-12-03 06:10:00'),
(91, 23, 37, '2026-12-03 13:10:00', 'sale', 'App\\Models\\Sale', 11, 0.0000, 5.0000, 12500.0000, 57.0000, 12500.0000, NULL, 4, '2026-12-03 06:10:00', '2026-12-03 06:10:00'),
(92, 17, 31, '2026-12-03 13:40:00', 'sale_void', 'App\\Models\\Sale', 11, 4.0000, 0.0000, 45000.0000, 44.0000, 45000.0000, 'Void INV-202612-0011: Pelanggan salah spesifikasi ampere MCB, nota dibatalkan', 1, '2026-12-03 06:40:00', '2026-12-03 06:40:00'),
(93, 23, 37, '2026-12-03 13:40:00', 'sale_void', 'App\\Models\\Sale', 11, 5.0000, 0.0000, 12500.0000, 62.0000, 12500.0000, 'Void INV-202612-0011: Pelanggan salah spesifikasi ampere MCB, nota dibatalkan', 1, '2026-12-03 06:40:00', '2026-12-03 06:40:00'),
(94, 36, 50, '2026-12-03 14:40:00', 'sale', 'App\\Models\\Sale', 12, 0.0000, 3.0000, 172000.0000, 17.0000, 172000.0000, NULL, 4, '2026-12-03 07:40:00', '2026-12-03 07:40:00'),
(95, 27, 41, '2026-12-03 14:40:00', 'sale', 'App\\Models\\Sale', 12, 0.0000, 3.0000, 66000.0000, 17.0000, 66000.0000, NULL, 4, '2026-12-03 07:40:00', '2026-12-03 07:40:00'),
(96, 35, 49, '2026-12-03 16:15:00', 'sale', 'App\\Models\\Sale', 13, 0.0000, 5.0000, 12000.0000, 43.0000, 12000.0000, NULL, 4, '2026-12-03 09:15:00', '2026-12-03 09:15:00'),
(97, 33, 47, '2026-12-03 16:15:00', 'sale', 'App\\Models\\Sale', 13, 0.0000, 6.0000, 7200.0000, 86.0000, 7200.0000, NULL, 4, '2026-12-03 09:15:00', '2026-12-03 09:15:00'),
(98, 12, 26, '2026-12-04 09:30:00', 'sale', 'App\\Models\\Sale', 14, 0.0000, 6.0000, 38000.0000, 34.0000, 38000.0000, NULL, 3, '2026-12-04 02:30:00', '2026-12-04 02:30:00'),
(99, 15, 29, '2026-12-04 09:30:00', 'sale', 'App\\Models\\Sale', 14, 0.0000, 6.0000, 9500.0000, 72.0000, 9500.0000, NULL, 3, '2026-12-04 02:30:00', '2026-12-04 02:30:00'),
(100, 4, 12, '2026-12-04 11:30:00', 'sale', 'App\\Models\\Sale', 15, 0.0000, 50.0000, 8920.0000, 325.0000, 8920.0000, NULL, 3, '2026-12-04 04:30:00', '2026-12-04 04:30:00'),
(101, 19, 33, '2026-12-04 11:30:00', 'sale', 'App\\Models\\Sale', 15, 0.0000, 6.0000, 47500.0000, 30.0000, 47500.0000, NULL, 3, '2026-12-04 04:30:00', '2026-12-04 04:30:00'),
(102, 13, 27, '2026-12-04 14:15:00', 'sale', 'App\\Models\\Sale', 16, 0.0000, 8.0000, 33000.0000, 32.0000, 33000.0000, NULL, 4, '2026-12-04 07:15:00', '2026-12-04 07:15:00'),
(103, 25, 39, '2026-12-04 14:15:00', 'sale', 'App\\Models\\Sale', 16, 0.0000, 6.0000, 15000.0000, 58.0000, 15000.0000, NULL, 4, '2026-12-04 07:15:00', '2026-12-04 07:15:00'),
(104, 10, 24, '2026-12-04 16:00:00', 'sale', 'App\\Models\\Sale', 17, 0.0000, 4.0000, 50000.0000, 32.0000, 50000.0000, NULL, 4, '2026-12-04 09:00:00', '2026-12-04 09:00:00'),
(105, 16, 30, '2026-12-04 16:00:00', 'sale', 'App\\Models\\Sale', 17, 0.0000, 4.0000, 44000.0000, 32.0000, 44000.0000, NULL, 4, '2026-12-04 09:00:00', '2026-12-04 09:00:00'),
(106, 18, 64, '2026-12-05 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 3, 60.0000, 0.0000, 52000.0000, 102.0000, 49735.2941, 'Penerimaan penuh PO #3 PT Schneider Elektrik Jateng', 2, '2026-12-05 02:50:00', '2026-12-05 02:50:00'),
(107, 17, 65, '2026-12-05 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 3, 48.0000, 0.0000, 47000.0000, 92.0000, 46043.4783, 'Penerimaan penuh PO #3 PT Schneider Elektrik Jateng', 2, '2026-12-05 02:50:00', '2026-12-05 02:50:00'),
(108, 19, 66, '2026-12-05 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 3, 36.0000, 0.0000, 47500.0000, 66.0000, 47500.0000, 'Penerimaan penuh PO #3 PT Schneider Elektrik Jateng', 2, '2026-12-05 02:50:00', '2026-12-05 02:50:00'),
(109, 18, 32, '2026-12-05 11:10:00', 'sale', 'App\\Models\\Sale', 18, 0.0000, 8.0000, 49735.2941, 94.0000, 49735.2941, NULL, 3, '2026-12-05 04:10:00', '2026-12-05 04:10:00'),
(110, 20, 34, '2026-12-05 11:10:00', 'sale', 'App\\Models\\Sale', 18, 0.0000, 4.0000, 49500.0000, 32.0000, 49500.0000, NULL, 3, '2026-12-05 04:10:00', '2026-12-05 04:10:00'),
(111, 2, 5, '2026-12-05 12:30:00', 'sale', 'App\\Models\\Sale', 19, 0.0000, 30.0000, 7400.0000, 120.0000, 7400.0000, NULL, 3, '2026-12-05 05:30:00', '2026-12-05 05:30:00'),
(112, 30, 44, '2026-12-05 12:30:00', 'sale', 'App\\Models\\Sale', 19, 0.0000, 25.0000, 11000.0000, 135.0000, 11000.0000, NULL, 3, '2026-12-05 05:30:00', '2026-12-05 05:30:00'),
(113, 7, 21, '2026-12-05 14:50:00', 'sale', 'App\\Models\\Sale', 20, 0.0000, 8.0000, 20000.0000, 106.0000, 20000.0000, NULL, 4, '2026-12-05 07:50:00', '2026-12-05 07:50:00'),
(114, 23, 37, '2026-12-05 14:50:00', 'sale', 'App\\Models\\Sale', 20, 0.0000, 6.0000, 12500.0000, 56.0000, 12500.0000, NULL, 4, '2026-12-05 07:50:00', '2026-12-05 07:50:00'),
(115, 26, 40, '2026-12-05 16:20:00', 'sale', 'App\\Models\\Sale', 21, 0.0000, 6.0000, 43000.0000, 26.0000, 43000.0000, NULL, 4, '2026-12-05 09:20:00', '2026-12-05 09:20:00'),
(116, 28, 42, '2026-12-05 16:20:00', 'sale', 'App\\Models\\Sale', 21, 0.0000, 10.0000, 8500.0000, 62.0000, 8500.0000, NULL, 4, '2026-12-05 09:20:00', '2026-12-05 09:20:00'),
(117, 9, 23, '2026-12-06 09:00:00', 'write_off', 'App\\Models\\ProductBatch', 23, 0.0000, 4.0000, 29953.1250, 112.0000, 29953.1250, '4 pcs lampu LED Philips 12W pecah saat penataan rak display', 2, '2026-12-06 02:00:00', '2026-12-06 02:00:00'),
(118, 6, 18, '2026-12-06 09:45:00', 'sale', 'App\\Models\\Sale', 22, 0.0000, 20.0000, 4400.0000, 130.0000, 4400.0000, NULL, 3, '2026-12-06 02:45:00', '2026-12-06 02:45:00'),
(119, 29, 43, '2026-12-06 09:45:00', 'sale', 'App\\Models\\Sale', 22, 0.0000, 4.0000, 17000.0000, 40.0000, 17000.0000, NULL, 3, '2026-12-06 02:45:00', '2026-12-06 02:45:00'),
(120, 11, 25, '2026-12-06 11:30:00', 'sale', 'App\\Models\\Sale', 23, 0.0000, 12.0000, 27000.0000, 102.0000, 27000.0000, NULL, 3, '2026-12-06 04:30:00', '2026-12-06 04:30:00'),
(121, 17, 31, '2026-12-06 11:30:00', 'sale', 'App\\Models\\Sale', 23, 0.0000, 6.0000, 46043.4783, 86.0000, 46043.4783, NULL, 3, '2026-12-06 04:30:00', '2026-12-06 04:30:00'),
(122, 21, 35, '2026-12-06 14:05:00', 'sale', 'App\\Models\\Sale', 24, 0.0000, 4.0000, 275000.0000, 13.0000, 275000.0000, NULL, 4, '2026-12-06 07:05:00', '2026-12-06 07:05:00'),
(123, 22, 36, '2026-12-06 14:05:00', 'sale', 'App\\Models\\Sale', 24, 0.0000, 4.0000, 23000.0000, 23.0000, 23000.0000, NULL, 4, '2026-12-06 07:05:00', '2026-12-06 07:05:00'),
(124, 31, 45, '2026-12-06 15:50:00', 'sale', 'App\\Models\\Sale', 25, 0.0000, 30.0000, 900.0000, 65.0000, 900.0000, NULL, 4, '2026-12-06 08:50:00', '2026-12-06 08:50:00'),
(125, 32, 46, '2026-12-06 15:50:00', 'sale', 'App\\Models\\Sale', 25, 0.0000, 20.0000, 2100.0000, 86.0000, 2100.0000, NULL, 4, '2026-12-06 08:50:00', '2026-12-06 08:50:00'),
(126, 33, 47, '2026-12-06 15:50:00', 'sale', 'App\\Models\\Sale', 25, 0.0000, 12.0000, 7200.0000, 74.0000, 7200.0000, NULL, 4, '2026-12-06 08:50:00', '2026-12-06 08:50:00'),
(127, 23, 67, '2026-12-07 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 4, 60.0000, 0.0000, 13500.0000, 116.0000, 13017.2414, 'Penerimaan penuh PO #4 UD Broco & Uticon Sentosa', 2, '2026-12-07 02:45:00', '2026-12-07 02:45:00'),
(128, 25, 68, '2026-12-07 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 4, 60.0000, 0.0000, 16200.0000, 118.0000, 15610.1695, 'Penerimaan penuh PO #4 UD Broco & Uticon Sentosa', 2, '2026-12-07 02:45:00', '2026-12-07 02:45:00'),
(129, 26, 69, '2026-12-07 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 4, 36.0000, 0.0000, 43000.0000, 62.0000, 43000.0000, 'Penerimaan penuh PO #4 UD Broco & Uticon Sentosa', 2, '2026-12-07 02:45:00', '2026-12-07 02:45:00'),
(130, 9, 23, '2026-12-07 11:05:00', 'sale', 'App\\Models\\Sale', 26, 0.0000, 8.0000, 29953.1250, 104.0000, 29953.1250, NULL, 3, '2026-12-07 04:05:00', '2026-12-07 04:05:00'),
(131, 8, 22, '2026-12-07 11:05:00', 'sale', 'App\\Models\\Sale', 26, 0.0000, 6.0000, 25000.0000, 48.0000, 25000.0000, NULL, 3, '2026-12-07 04:05:00', '2026-12-07 04:05:00'),
(132, 18, 32, '2026-12-07 12:40:00', 'sale', 'App\\Models\\Sale', 27, 0.0000, 12.0000, 49735.2941, 82.0000, 49735.2941, NULL, 3, '2026-12-07 05:40:00', '2026-12-07 05:40:00'),
(133, 23, 37, '2026-12-07 12:40:00', 'sale', 'App\\Models\\Sale', 27, 0.0000, 10.0000, 13017.2414, 106.0000, 13017.2414, NULL, 3, '2026-12-07 05:40:00', '2026-12-07 05:40:00'),
(134, 3, 8, '2026-12-07 14:25:00', 'sale', 'App\\Models\\Sale', 28, 0.0000, 20.0000, 6900.0000, 130.0000, 6900.0000, NULL, 4, '2026-12-07 07:25:00', '2026-12-07 07:25:00'),
(135, 35, 49, '2026-12-07 14:25:00', 'sale', 'App\\Models\\Sale', 28, 0.0000, 4.0000, 12000.0000, 39.0000, 12000.0000, NULL, 4, '2026-12-07 07:25:00', '2026-12-07 07:25:00'),
(136, 14, 28, '2026-12-07 15:55:00', 'sale', 'App\\Models\\Sale', 29, 0.0000, 3.0000, 92000.0000, 14.0000, 92000.0000, NULL, 4, '2026-12-07 08:55:00', '2026-12-07 08:55:00'),
(137, 36, 50, '2026-12-07 15:55:00', 'sale', 'App\\Models\\Sale', 29, 0.0000, 4.0000, 172000.0000, 13.0000, 172000.0000, NULL, 4, '2026-12-07 08:55:00', '2026-12-07 08:55:00'),
(138, 17, 65, '2026-12-08 09:20:00', 'purchase_return', 'App\\Models\\PurchaseReturn', 2, 0.0000, 12.0000, 47000.0000, 74.0000, 45888.3666, '1 box MCB 6A kemasan segel terbuka, supplier transfer refund ke rekening Bank', 1, '2026-12-08 02:20:00', '2026-12-08 02:20:00'),
(139, 7, 21, '2026-12-08 11:15:00', 'sale', 'App\\Models\\Sale', 30, 0.0000, 6.0000, 20000.0000, 100.0000, 20000.0000, NULL, 3, '2026-12-08 04:15:00', '2026-12-08 04:15:00'),
(140, 11, 25, '2026-12-08 11:15:00', 'sale', 'App\\Models\\Sale', 30, 0.0000, 6.0000, 27000.0000, 96.0000, 27000.0000, NULL, 3, '2026-12-08 04:15:00', '2026-12-08 04:15:00'),
(141, 5, 16, '2026-12-08 12:50:00', 'sale', 'App\\Models\\Sale', 31, 0.0000, 100.0000, 2500.0000, 160.0000, 2500.0000, NULL, 3, '2026-12-08 05:50:00', '2026-12-08 05:50:00'),
(142, 30, 44, '2026-12-08 12:50:00', 'sale', 'App\\Models\\Sale', 31, 0.0000, 15.0000, 11000.0000, 120.0000, 11000.0000, NULL, 3, '2026-12-08 05:50:00', '2026-12-08 05:50:00'),
(143, 27, 41, '2026-12-08 14:30:00', 'sale', 'App\\Models\\Sale', 32, 0.0000, 3.0000, 66000.0000, 14.0000, 66000.0000, NULL, 4, '2026-12-08 07:30:00', '2026-12-08 07:30:00'),
(144, 28, 42, '2026-12-08 14:30:00', 'sale', 'App\\Models\\Sale', 32, 0.0000, 8.0000, 8500.0000, 54.0000, 8500.0000, NULL, 4, '2026-12-08 07:30:00', '2026-12-08 07:30:00'),
(145, 12, 26, '2026-12-08 16:10:00', 'sale', 'App\\Models\\Sale', 33, 0.0000, 6.0000, 38000.0000, 28.0000, 38000.0000, NULL, 4, '2026-12-08 09:10:00', '2026-12-08 09:10:00'),
(146, 13, 27, '2026-12-08 16:10:00', 'sale', 'App\\Models\\Sale', 33, 0.0000, 6.0000, 33000.0000, 26.0000, 33000.0000, NULL, 4, '2026-12-08 09:10:00', '2026-12-08 09:10:00'),
(147, 33, 70, '2026-12-09 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 5, 96.0000, 0.0000, 6600.0000, 170.0000, 6861.1765, 'Penerimaan penuh PO #5 CV Bintang Instalasi Teknik', 2, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(148, 31, 71, '2026-12-09 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 5, 200.0000, 0.0000, 900.0000, 265.0000, 900.0000, 'Penerimaan penuh PO #5 CV Bintang Instalasi Teknik', 2, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(149, 32, 72, '2026-12-09 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 5, 100.0000, 0.0000, 2100.0000, 186.0000, 2100.0000, 'Penerimaan penuh PO #5 CV Bintang Instalasi Teknik', 2, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(150, 35, 73, '2026-12-09 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 5, 36.0000, 0.0000, 12000.0000, 75.0000, 12000.0000, 'Penerimaan penuh PO #5 CV Bintang Instalasi Teknik', 2, '2026-12-09 02:45:00', '2026-12-09 02:45:00'),
(151, 33, 47, '2026-12-09 10:50:00', 'sale', 'App\\Models\\Sale', 34, 0.0000, 10.0000, 6861.1765, 160.0000, 6861.1765, NULL, 3, '2026-12-09 03:50:00', '2026-12-09 03:50:00'),
(152, 34, 48, '2026-12-09 10:50:00', 'sale', 'App\\Models\\Sale', 34, 0.0000, 5.0000, 9000.0000, 51.0000, 9000.0000, NULL, 3, '2026-12-09 03:50:00', '2026-12-09 03:50:00'),
(153, 35, 49, '2026-12-09 10:50:00', 'sale', 'App\\Models\\Sale', 34, 0.0000, 4.0000, 12000.0000, 71.0000, 12000.0000, NULL, 3, '2026-12-09 03:50:00', '2026-12-09 03:50:00'),
(154, 23, 37, '2026-12-09 11:45:00', 'sale', 'App\\Models\\Sale', 35, 0.0000, 10.0000, 13017.2414, 96.0000, 13017.2414, NULL, 3, '2026-12-09 04:45:00', '2026-12-09 04:45:00'),
(155, 25, 39, '2026-12-09 11:45:00', 'sale', 'App\\Models\\Sale', 35, 0.0000, 10.0000, 15610.1695, 108.0000, 15610.1695, NULL, 3, '2026-12-09 04:45:00', '2026-12-09 04:45:00'),
(156, 23, 37, '2026-12-09 12:10:00', 'sale_void', 'App\\Models\\Sale', 35, 10.0000, 0.0000, 13017.2414, 106.0000, 13017.2414, 'Void INV-202612-0035: Kontraktor membatalkan pesanan karena revisi RAB proyek', 1, '2026-12-09 05:10:00', '2026-12-09 05:10:00'),
(157, 25, 39, '2026-12-09 12:10:00', 'sale_void', 'App\\Models\\Sale', 35, 10.0000, 0.0000, 15610.1695, 118.0000, 15610.1695, 'Void INV-202612-0035: Kontraktor membatalkan pesanan karena revisi RAB proyek', 1, '2026-12-09 05:10:00', '2026-12-09 05:10:00'),
(158, 17, 31, '2026-12-09 13:20:00', 'sale', 'App\\Models\\Sale', 36, 0.0000, 6.0000, 45888.3666, 68.0000, 45888.3666, NULL, 4, '2026-12-09 06:20:00', '2026-12-09 06:20:00'),
(159, 18, 32, '2026-12-09 13:20:00', 'sale', 'App\\Models\\Sale', 36, 0.0000, 6.0000, 49735.2941, 76.0000, 49735.2941, NULL, 4, '2026-12-09 06:20:00', '2026-12-09 06:20:00'),
(160, 4, 13, '2026-12-09 14:55:00', 'sale', 'App\\Models\\Sale', 37, 0.0000, 30.0000, 8920.0000, 295.0000, 8920.0000, NULL, 4, '2026-12-09 07:55:00', '2026-12-09 07:55:00'),
(161, 24, 38, '2026-12-09 14:55:00', 'sale', 'App\\Models\\Sale', 37, 0.0000, 8.0000, 16000.0000, 46.0000, 16000.0000, NULL, 4, '2026-12-09 07:55:00', '2026-12-09 07:55:00'),
(162, 10, 24, '2026-12-09 16:15:00', 'sale', 'App\\Models\\Sale', 38, 0.0000, 4.0000, 50000.0000, 28.0000, 50000.0000, NULL, 4, '2026-12-09 09:15:00', '2026-12-09 09:15:00'),
(163, 15, 29, '2026-12-09 16:15:00', 'sale', 'App\\Models\\Sale', 38, 0.0000, 8.0000, 9500.0000, 64.0000, 9500.0000, NULL, 4, '2026-12-09 09:15:00', '2026-12-09 09:15:00'),
(164, 1, 4, '2026-12-10 10:15:00', 'sale', 'App\\Models\\Sale', 39, 0.0000, 47.0000, 5477.7778, 353.0000, 5477.7778, NULL, 3, '2026-12-10 03:15:00', '2026-12-10 03:15:00'),
(165, 33, 47, '2026-12-10 10:15:00', 'sale', 'App\\Models\\Sale', 39, 0.0000, 4.0000, 6861.1765, 156.0000, 6861.1765, NULL, 3, '2026-12-10 03:15:00', '2026-12-10 03:15:00'),
(166, 19, 33, '2026-12-10 12:10:00', 'sale', 'App\\Models\\Sale', 40, 0.0000, 6.0000, 47500.0000, 60.0000, 47500.0000, NULL, 3, '2026-12-10 05:10:00', '2026-12-10 05:10:00'),
(167, 20, 34, '2026-12-10 12:10:00', 'sale', 'App\\Models\\Sale', 40, 0.0000, 4.0000, 49500.0000, 28.0000, 49500.0000, NULL, 3, '2026-12-10 05:10:00', '2026-12-10 05:10:00'),
(168, 22, 36, '2026-12-10 12:10:00', 'sale', 'App\\Models\\Sale', 40, 0.0000, 4.0000, 23000.0000, 19.0000, 23000.0000, NULL, 3, '2026-12-10 05:10:00', '2026-12-10 05:10:00'),
(169, 9, 23, '2026-12-10 14:20:00', 'sale', 'App\\Models\\Sale', 41, 0.0000, 8.0000, 29953.1250, 96.0000, 29953.1250, NULL, 4, '2026-12-10 07:20:00', '2026-12-10 07:20:00'),
(170, 25, 39, '2026-12-10 14:20:00', 'sale', 'App\\Models\\Sale', 41, 0.0000, 10.0000, 15610.1695, 108.0000, 15610.1695, NULL, 4, '2026-12-10 07:20:00', '2026-12-10 07:20:00'),
(171, 21, 35, '2026-12-10 15:50:00', 'sale', 'App\\Models\\Sale', 42, 0.0000, 4.0000, 275000.0000, 9.0000, 275000.0000, NULL, 4, '2026-12-10 08:50:00', '2026-12-10 08:50:00'),
(172, 26, 40, '2026-12-10 15:50:00', 'sale', 'App\\Models\\Sale', 42, 0.0000, 4.0000, 43000.0000, 58.0000, 43000.0000, NULL, 4, '2026-12-10 08:50:00', '2026-12-10 08:50:00'),
(173, 12, 74, '2026-12-11 09:40:00', 'purchase', 'App\\Models\\GoodsReceipt', 6, 40.0000, 0.0000, 40000.0000, 68.0000, 39176.4706, 'Penerimaan penuh PO #6 PT Megah Peralatan Listrik', 2, '2026-12-11 02:40:00', '2026-12-11 02:40:00'),
(174, 13, 75, '2026-12-11 09:40:00', 'purchase', 'App\\Models\\GoodsReceipt', 6, 60.0000, 0.0000, 33000.0000, 86.0000, 33000.0000, 'Penerimaan penuh PO #6 PT Megah Peralatan Listrik', 2, '2026-12-11 02:40:00', '2026-12-11 02:40:00'),
(175, 22, 76, '2026-12-11 09:40:00', 'purchase', 'App\\Models\\GoodsReceipt', 6, 30.0000, 0.0000, 23000.0000, 49.0000, 23000.0000, 'Penerimaan penuh PO #6 PT Megah Peralatan Listrik', 2, '2026-12-11 02:40:00', '2026-12-11 02:40:00'),
(176, 1, 4, '2026-12-11 10:45:00', 'write_off', 'App\\Models\\ProductBatch', 4, 0.0000, 3.0000, 5477.7778, 350.0000, 5477.7778, 'Sisa potongan ujung rol kabel 3m isolasi lecet tidak layak jual', 2, '2026-12-11 03:45:00', '2026-12-11 03:45:00'),
(177, 8, 22, '2026-12-11 11:20:00', 'sale', 'App\\Models\\Sale', 43, 0.0000, 6.0000, 25000.0000, 42.0000, 25000.0000, NULL, 3, '2026-12-11 04:20:00', '2026-12-11 04:20:00'),
(178, 11, 25, '2026-12-11 11:20:00', 'sale', 'App\\Models\\Sale', 43, 0.0000, 6.0000, 27000.0000, 90.0000, 27000.0000, NULL, 3, '2026-12-11 04:20:00', '2026-12-11 04:20:00'),
(179, 1, 2, '2026-12-11 13:05:00', 'sale', 'App\\Models\\Sale', 44, 0.0000, 50.0000, 5477.7778, 300.0000, 5477.7778, NULL, 3, '2026-12-11 06:05:00', '2026-12-11 06:05:00'),
(180, 25, 39, '2026-12-11 13:05:00', 'sale', 'App\\Models\\Sale', 44, 0.0000, 10.0000, 15610.1695, 98.0000, 15610.1695, NULL, 3, '2026-12-11 06:05:00', '2026-12-11 06:05:00'),
(181, 30, 44, '2026-12-11 14:40:00', 'sale', 'App\\Models\\Sale', 45, 0.0000, 15.0000, 11000.0000, 105.0000, 11000.0000, NULL, 4, '2026-12-11 07:40:00', '2026-12-11 07:40:00'),
(182, 31, 45, '2026-12-11 14:40:00', 'sale', 'App\\Models\\Sale', 45, 0.0000, 35.0000, 900.0000, 230.0000, 900.0000, NULL, 4, '2026-12-11 07:40:00', '2026-12-11 07:40:00'),
(183, 32, 46, '2026-12-11 14:40:00', 'sale', 'App\\Models\\Sale', 45, 0.0000, 20.0000, 2100.0000, 166.0000, 2100.0000, NULL, 4, '2026-12-11 07:40:00', '2026-12-11 07:40:00'),
(184, 36, 50, '2026-12-11 16:15:00', 'sale', 'App\\Models\\Sale', 46, 0.0000, 4.0000, 172000.0000, 9.0000, 172000.0000, NULL, 4, '2026-12-11 09:15:00', '2026-12-11 09:15:00'),
(185, 16, 30, '2026-12-11 16:15:00', 'sale', 'App\\Models\\Sale', 46, 0.0000, 4.0000, 44000.0000, 28.0000, 44000.0000, NULL, 4, '2026-12-11 09:15:00', '2026-12-11 09:15:00'),
(186, 23, 37, '2026-12-12 10:30:00', 'sale', 'App\\Models\\Sale', 47, 0.0000, 8.0000, 13017.2414, 98.0000, 13017.2414, NULL, 3, '2026-12-12 03:30:00', '2026-12-12 03:30:00'),
(187, 29, 43, '2026-12-12 10:30:00', 'sale', 'App\\Models\\Sale', 47, 0.0000, 4.0000, 17000.0000, 36.0000, 17000.0000, NULL, 3, '2026-12-12 03:30:00', '2026-12-12 03:30:00'),
(188, 9, 23, '2026-12-12 12:15:00', 'sale', 'App\\Models\\Sale', 48, 0.0000, 12.0000, 29953.1250, 84.0000, 29953.1250, NULL, 3, '2026-12-12 05:15:00', '2026-12-12 05:15:00'),
(189, 13, 27, '2026-12-12 12:15:00', 'sale', 'App\\Models\\Sale', 48, 0.0000, 8.0000, 33000.0000, 78.0000, 33000.0000, NULL, 3, '2026-12-12 05:15:00', '2026-12-12 05:15:00'),
(190, 6, 18, '2026-12-12 14:30:00', 'sale', 'App\\Models\\Sale', 49, 0.0000, 25.0000, 4400.0000, 105.0000, 4400.0000, NULL, 4, '2026-12-12 07:30:00', '2026-12-12 07:30:00'),
(191, 28, 42, '2026-12-12 14:30:00', 'sale', 'App\\Models\\Sale', 49, 0.0000, 10.0000, 8500.0000, 44.0000, 8500.0000, NULL, 4, '2026-12-12 07:30:00', '2026-12-12 07:30:00'),
(192, 14, 28, '2026-12-12 16:05:00', 'sale', 'App\\Models\\Sale', 50, 0.0000, 3.0000, 92000.0000, 11.0000, 92000.0000, NULL, 4, '2026-12-12 09:05:00', '2026-12-12 09:05:00'),
(193, 17, 31, '2026-12-12 16:05:00', 'sale', 'App\\Models\\Sale', 50, 0.0000, 4.0000, 45888.3666, 64.0000, 45888.3666, NULL, 4, '2026-12-12 09:05:00', '2026-12-12 09:05:00'),
(194, 2, 77, '2026-12-13 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 7, 50.0000, 0.0000, 7900.0000, 170.0000, 7547.0588, 'Penerimaan penuh PO #7 PT Sinar Kabel Nusantara', 2, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(195, 2, 78, '2026-12-13 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 7, 50.0000, 0.0000, 7900.0000, 220.0000, 7627.2727, 'Penerimaan penuh PO #7 PT Sinar Kabel Nusantara', 2, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(196, 2, 79, '2026-12-13 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 7, 50.0000, 0.0000, 7900.0000, 270.0000, 7677.7778, 'Penerimaan penuh PO #7 PT Sinar Kabel Nusantara', 2, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(197, 2, 80, '2026-12-13 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 7, 50.0000, 0.0000, 7900.0000, 320.0000, 7712.5000, 'Penerimaan penuh PO #7 PT Sinar Kabel Nusantara', 2, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(198, 5, 81, '2026-12-13 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 7, 100.0000, 0.0000, 2700.0000, 260.0000, 2576.9231, 'Penerimaan penuh PO #7 PT Sinar Kabel Nusantara', 2, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(199, 5, 82, '2026-12-13 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 7, 100.0000, 0.0000, 2700.0000, 360.0000, 2611.1111, 'Penerimaan penuh PO #7 PT Sinar Kabel Nusantara', 2, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(200, 5, 83, '2026-12-13 09:45:00', 'purchase', 'App\\Models\\GoodsReceipt', 7, 100.0000, 0.0000, 2700.0000, 460.0000, 2630.4348, 'Penerimaan penuh PO #7 PT Sinar Kabel Nusantara', 2, '2026-12-13 02:45:00', '2026-12-13 02:45:00'),
(201, 7, 21, '2026-12-13 10:50:00', 'sale', 'App\\Models\\Sale', 51, 0.0000, 12.0000, 20000.0000, 88.0000, 20000.0000, NULL, 3, '2026-12-13 03:50:00', '2026-12-13 03:50:00'),
(202, 15, 29, '2026-12-13 10:50:00', 'sale', 'App\\Models\\Sale', 51, 0.0000, 6.0000, 9500.0000, 58.0000, 9500.0000, NULL, 3, '2026-12-13 03:50:00', '2026-12-13 03:50:00'),
(203, 2, 6, '2026-12-13 12:35:00', 'sale', 'App\\Models\\Sale', 52, 0.0000, 50.0000, 7712.5000, 270.0000, 7712.5000, NULL, 3, '2026-12-13 05:35:00', '2026-12-13 05:35:00'),
(204, 18, 32, '2026-12-13 12:35:00', 'sale', 'App\\Models\\Sale', 52, 0.0000, 8.0000, 49735.2941, 68.0000, 49735.2941, NULL, 3, '2026-12-13 05:35:00', '2026-12-13 05:35:00'),
(205, 27, 41, '2026-12-13 14:40:00', 'sale', 'App\\Models\\Sale', 53, 0.0000, 2.0000, 66000.0000, 12.0000, 66000.0000, NULL, 4, '2026-12-13 07:40:00', '2026-12-13 07:40:00'),
(206, 35, 49, '2026-12-13 14:40:00', 'sale', 'App\\Models\\Sale', 53, 0.0000, 5.0000, 12000.0000, 66.0000, 12000.0000, NULL, 4, '2026-12-13 07:40:00', '2026-12-13 07:40:00'),
(207, 34, 48, '2026-12-13 14:40:00', 'sale', 'App\\Models\\Sale', 53, 0.0000, 5.0000, 9000.0000, 46.0000, 9000.0000, NULL, 4, '2026-12-13 07:40:00', '2026-12-13 07:40:00'),
(208, 24, 38, '2026-12-13 16:15:00', 'sale', 'App\\Models\\Sale', 54, 0.0000, 8.0000, 16000.0000, 38.0000, 16000.0000, NULL, 4, '2026-12-13 09:15:00', '2026-12-13 09:15:00'),
(209, 25, 39, '2026-12-13 16:15:00', 'sale', 'App\\Models\\Sale', 54, 0.0000, 6.0000, 15610.1695, 92.0000, 15610.1695, NULL, 4, '2026-12-13 09:15:00', '2026-12-13 09:15:00'),
(210, 12, 74, '2026-12-14 09:30:00', 'purchase_return', 'App\\Models\\PurchaseReturn', 4, 0.0000, 4.0000, 40000.0000, 64.0000, 39125.0000, 'Konversi retur RB-202612-0004 ke Potong Utang Supplier', 1, '2026-12-14 02:30:00', '2026-12-14 02:30:00'),
(211, 12, 26, '2026-12-14 10:45:00', 'sale', 'App\\Models\\Sale', 55, 0.0000, 6.0000, 39125.0000, 58.0000, 39125.0000, NULL, 3, '2026-12-14 03:45:00', '2026-12-14 03:45:00'),
(212, 8, 22, '2026-12-14 10:45:00', 'sale', 'App\\Models\\Sale', 55, 0.0000, 6.0000, 25000.0000, 36.0000, 25000.0000, NULL, 3, '2026-12-14 03:45:00', '2026-12-14 03:45:00'),
(213, 4, 14, '2026-12-14 12:25:00', 'sale', 'App\\Models\\Sale', 56, 0.0000, 50.0000, 8920.0000, 245.0000, 8920.0000, NULL, 3, '2026-12-14 05:25:00', '2026-12-14 05:25:00'),
(214, 17, 31, '2026-12-14 12:25:00', 'sale', 'App\\Models\\Sale', 56, 0.0000, 12.0000, 45888.3666, 52.0000, 45888.3666, NULL, 3, '2026-12-14 05:25:00', '2026-12-14 05:25:00'),
(215, 33, 47, '2026-12-14 14:30:00', 'sale', 'App\\Models\\Sale', 57, 0.0000, 12.0000, 6861.1765, 144.0000, 6861.1765, NULL, 4, '2026-12-14 07:30:00', '2026-12-14 07:30:00'),
(216, 31, 45, '2026-12-14 14:30:00', 'sale', 'App\\Models\\Sale', 57, 0.0000, 30.0000, 900.0000, 200.0000, 900.0000, NULL, 4, '2026-12-14 07:30:00', '2026-12-14 07:30:00'),
(217, 10, 24, '2026-12-14 16:00:00', 'sale', 'App\\Models\\Sale', 58, 0.0000, 6.0000, 50000.0000, 22.0000, 50000.0000, NULL, 4, '2026-12-14 09:00:00', '2026-12-14 09:00:00'),
(218, 22, 36, '2026-12-14 16:00:00', 'sale', 'App\\Models\\Sale', 58, 0.0000, 4.0000, 23000.0000, 45.0000, 23000.0000, NULL, 4, '2026-12-14 09:00:00', '2026-12-14 09:00:00'),
(219, 8, 84, '2026-12-15 09:40:00', 'purchase', 'App\\Models\\GoodsReceipt', 8, 60.0000, 0.0000, 26500.0000, 96.0000, 25937.5000, 'Penerimaan penuh PO #8 CV Cahaya Lampu Makmur', 2, '2026-12-15 02:40:00', '2026-12-15 02:40:00'),
(220, 10, 85, '2026-12-15 09:40:00', 'purchase', 'App\\Models\\GoodsReceipt', 8, 36.0000, 0.0000, 52500.0000, 58.0000, 51551.7241, 'Penerimaan penuh PO #8 CV Cahaya Lampu Makmur', 2, '2026-12-15 02:40:00', '2026-12-15 02:40:00'),
(221, 33, 47, '2026-12-15 10:50:00', 'write_off', 'App\\Models\\ProductBatch', 47, 0.0000, 5.0000, 6861.1765, 139.0000, 6861.1765, '5 pcs isolasi Nitto lem kering karena penyimpanan lembab', 2, '2026-12-15 03:50:00', '2026-12-15 03:50:00'),
(222, 1, 3, '2026-12-15 11:20:00', 'sale', 'App\\Models\\Sale', 59, 0.0000, 30.0000, 5477.7778, 270.0000, 5477.7778, NULL, 3, '2026-12-15 04:20:00', '2026-12-15 04:20:00'),
(223, 23, 37, '2026-12-15 11:20:00', 'sale', 'App\\Models\\Sale', 59, 0.0000, 10.0000, 13017.2414, 88.0000, 13017.2414, NULL, 3, '2026-12-15 04:20:00', '2026-12-15 04:20:00'),
(224, 11, 25, '2026-12-15 13:05:00', 'sale', 'App\\Models\\Sale', 60, 0.0000, 12.0000, 27000.0000, 78.0000, 27000.0000, NULL, 3, '2026-12-15 06:05:00', '2026-12-15 06:05:00'),
(225, 9, 23, '2026-12-15 13:05:00', 'sale', 'App\\Models\\Sale', 60, 0.0000, 8.0000, 29953.1250, 76.0000, 29953.1250, NULL, 3, '2026-12-15 06:05:00', '2026-12-15 06:05:00'),
(226, 18, 32, '2026-12-15 14:40:00', 'sale', 'App\\Models\\Sale', 61, 0.0000, 6.0000, 49735.2941, 62.0000, 49735.2941, NULL, 4, '2026-12-15 07:40:00', '2026-12-15 07:40:00'),
(227, 19, 33, '2026-12-15 14:40:00', 'sale', 'App\\Models\\Sale', 61, 0.0000, 6.0000, 47500.0000, 54.0000, 47500.0000, NULL, 4, '2026-12-15 07:40:00', '2026-12-15 07:40:00'),
(228, 26, 40, '2026-12-15 16:05:00', 'sale', 'App\\Models\\Sale', 62, 0.0000, 6.0000, 43000.0000, 52.0000, 43000.0000, NULL, 4, '2026-12-15 09:05:00', '2026-12-15 09:05:00'),
(229, 29, 43, '2026-12-15 16:05:00', 'sale', 'App\\Models\\Sale', 62, 0.0000, 4.0000, 17000.0000, 32.0000, 17000.0000, NULL, 4, '2026-12-15 09:05:00', '2026-12-15 09:05:00'),
(230, 18, 86, '2026-12-16 09:40:00', 'purchase', 'App\\Models\\GoodsReceipt', 9, 48.0000, 0.0000, 54000.0000, 110.0000, 51596.2567, 'Penerimaan penuh PO #9 PT Schneider Elektrik Jateng', 2, '2026-12-16 02:40:00', '2026-12-16 02:40:00'),
(231, 16, 87, '2026-12-16 09:40:00', 'purchase', 'App\\Models\\GoodsReceipt', 9, 36.0000, 0.0000, 45000.0000, 64.0000, 44562.5000, 'Penerimaan penuh PO #9 PT Schneider Elektrik Jateng', 2, '2026-12-16 02:40:00', '2026-12-16 02:40:00'),
(232, 18, 32, '2026-12-16 10:20:00', 'sale', 'App\\Models\\Sale', 63, 0.0000, 2.0000, 51596.2567, 108.0000, 51596.2567, NULL, 3, '2026-12-16 03:20:00', '2026-12-16 03:20:00'),
(233, 18, 64, '2026-12-16 10:20:00', 'sale', 'App\\Models\\Sale', 63, 0.0000, 4.0000, 51596.2567, 104.0000, 51596.2567, NULL, 3, '2026-12-16 03:20:00', '2026-12-16 03:20:00'),
(234, 20, 34, '2026-12-16 10:20:00', 'sale', 'App\\Models\\Sale', 63, 0.0000, 4.0000, 49500.0000, 24.0000, 49500.0000, NULL, 3, '2026-12-16 03:20:00', '2026-12-16 03:20:00'),
(235, 5, 15, '2026-12-16 11:45:00', 'sale', 'App\\Models\\Sale', 64, 0.0000, 50.0000, 2630.4348, 410.0000, 2630.4348, NULL, 3, '2026-12-16 04:45:00', '2026-12-16 04:45:00'),
(236, 30, 44, '2026-12-16 11:45:00', 'sale', 'App\\Models\\Sale', 64, 0.0000, 20.0000, 11000.0000, 85.0000, 11000.0000, NULL, 3, '2026-12-16 04:45:00', '2026-12-16 04:45:00'),
(237, 18, 64, '2026-12-16 13:15:00', 'sale', 'App\\Models\\Sale', 65, 0.0000, 5.0000, 51596.2567, 99.0000, 51596.2567, NULL, 4, '2026-12-16 06:15:00', '2026-12-16 06:15:00'),
(238, 9, 23, '2026-12-16 13:15:00', 'sale', 'App\\Models\\Sale', 65, 0.0000, 4.0000, 29953.1250, 72.0000, 29953.1250, NULL, 4, '2026-12-16 06:15:00', '2026-12-16 06:15:00'),
(239, 18, 64, '2026-12-16 13:50:00', 'sale_void', 'App\\Models\\Sale', 65, 5.0000, 0.0000, 51596.2567, 104.0000, 51596.2567, 'Void INV-202612-0065: Kasir salah input jumlah MCB 10A, diganti transaksi baru', 1, '2026-12-16 06:50:00', '2026-12-16 06:50:00'),
(240, 9, 23, '2026-12-16 13:50:00', 'sale_void', 'App\\Models\\Sale', 65, 4.0000, 0.0000, 29953.1250, 76.0000, 29953.1250, 'Void INV-202612-0065: Kasir salah input jumlah MCB 10A, diganti transaksi baru', 1, '2026-12-16 06:50:00', '2026-12-16 06:50:00'),
(241, 21, 35, '2026-12-16 14:40:00', 'sale', 'App\\Models\\Sale', 66, 0.0000, 3.0000, 275000.0000, 6.0000, 275000.0000, NULL, 4, '2026-12-16 07:40:00', '2026-12-16 07:40:00'),
(242, 27, 41, '2026-12-16 14:40:00', 'sale', 'App\\Models\\Sale', 66, 0.0000, 2.0000, 66000.0000, 10.0000, 66000.0000, NULL, 4, '2026-12-16 07:40:00', '2026-12-16 07:40:00'),
(243, 13, 27, '2026-12-16 16:10:00', 'sale', 'App\\Models\\Sale', 67, 0.0000, 8.0000, 33000.0000, 70.0000, 33000.0000, NULL, 4, '2026-12-16 09:10:00', '2026-12-16 09:10:00'),
(244, 32, 46, '2026-12-16 16:10:00', 'sale', 'App\\Models\\Sale', 67, 0.0000, 20.0000, 2100.0000, 146.0000, 2100.0000, NULL, 4, '2026-12-16 09:10:00', '2026-12-16 09:10:00'),
(245, 24, 88, '2026-12-17 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 10, 30.0000, 0.0000, 16500.0000, 68.0000, 16220.5882, 'Penerimaan parsial PO #10: 1 box saklar ganda pecah ditolak saat QC', 2, '2026-12-17 02:50:00', '2026-12-17 02:50:00'),
(246, 28, 89, '2026-12-17 09:50:00', 'purchase', 'App\\Models\\GoodsReceipt', 10, 40.0000, 0.0000, 8500.0000, 84.0000, 8500.0000, 'Penerimaan parsial PO #10: 1 box saklar ganda pecah ditolak saat QC', 2, '2026-12-17 02:50:00', '2026-12-17 02:50:00'),
(247, 8, 22, '2026-12-17 11:15:00', 'sale', 'App\\Models\\Sale', 68, 0.0000, 12.0000, 25937.5000, 84.0000, 25937.5000, NULL, 3, '2026-12-17 04:15:00', '2026-12-17 04:15:00'),
(248, 15, 29, '2026-12-17 11:15:00', 'sale', 'App\\Models\\Sale', 68, 0.0000, 6.0000, 9500.0000, 52.0000, 9500.0000, NULL, 3, '2026-12-17 04:15:00', '2026-12-17 04:15:00'),
(249, 2, 7, '2026-12-17 12:55:00', 'sale', 'App\\Models\\Sale', 69, 0.0000, 25.0000, 7712.5000, 245.0000, 7712.5000, NULL, 3, '2026-12-17 05:55:00', '2026-12-17 05:55:00'),
(250, 18, 64, '2026-12-17 12:55:00', 'sale', 'App\\Models\\Sale', 69, 0.0000, 8.0000, 51596.2567, 96.0000, 51596.2567, NULL, 3, '2026-12-17 05:55:00', '2026-12-17 05:55:00'),
(251, 36, 50, '2026-12-17 14:35:00', 'sale', 'App\\Models\\Sale', 70, 0.0000, 3.0000, 172000.0000, 6.0000, 172000.0000, NULL, 4, '2026-12-17 07:35:00', '2026-12-17 07:35:00'),
(252, 35, 49, '2026-12-17 14:35:00', 'sale', 'App\\Models\\Sale', 70, 0.0000, 6.0000, 12000.0000, 60.0000, 12000.0000, NULL, 4, '2026-12-17 07:35:00', '2026-12-17 07:35:00'),
(253, 12, 26, '2026-12-17 16:00:00', 'sale', 'App\\Models\\Sale', 71, 0.0000, 6.0000, 39125.0000, 52.0000, 39125.0000, NULL, 4, '2026-12-17 09:00:00', '2026-12-17 09:00:00'),
(254, 23, 37, '2026-12-17 16:00:00', 'sale', 'App\\Models\\Sale', 71, 0.0000, 6.0000, 13017.2414, 82.0000, 13017.2414, NULL, 4, '2026-12-17 09:00:00', '2026-12-17 09:00:00'),
(255, 3, 8, '2026-12-18 09:30:00', 'sale', 'App\\Models\\Sale', 72, 0.0000, 15.0000, 6900.0000, 115.0000, 6900.0000, NULL, 3, '2026-12-18 02:30:00', '2026-12-18 02:30:00'),
(256, 25, 39, '2026-12-18 09:30:00', 'sale', 'App\\Models\\Sale', 72, 0.0000, 8.0000, 15610.1695, 84.0000, 15610.1695, NULL, 3, '2026-12-18 02:30:00', '2026-12-18 02:30:00'),
(257, 33, 47, '2026-12-18 09:30:00', 'sale', 'App\\Models\\Sale', 72, 0.0000, 8.0000, 6861.1765, 131.0000, 6861.1765, NULL, 3, '2026-12-18 02:30:00', '2026-12-18 02:30:00'),
(258, 9, 23, '2026-12-18 11:35:00', 'sale', 'App\\Models\\Sale', 73, 0.0000, 8.0000, 29953.1250, 68.0000, 29953.1250, NULL, 3, '2026-12-18 04:35:00', '2026-12-18 04:35:00'),
(259, 9, 51, '2026-12-18 11:35:00', 'sale', 'App\\Models\\Sale', 73, 0.0000, 4.0000, 29953.1250, 64.0000, 29953.1250, NULL, 3, '2026-12-18 04:35:00', '2026-12-18 04:35:00');
INSERT INTO `stock_movements` (`id`, `product_id`, `product_batch_id`, `movement_date`, `type`, `source_type`, `source_id`, `qty_in`, `qty_out`, `unit_cost`, `balance_qty`, `balance_hpp`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(260, 10, 24, '2026-12-18 11:35:00', 'sale', 'App\\Models\\Sale', 73, 0.0000, 6.0000, 51551.7241, 52.0000, 51551.7241, NULL, 3, '2026-12-18 04:35:00', '2026-12-18 04:35:00'),
(261, 17, 31, '2026-12-18 14:15:00', 'sale', 'App\\Models\\Sale', 74, 0.0000, 8.0000, 45888.3666, 44.0000, 45888.3666, NULL, 4, '2026-12-18 07:15:00', '2026-12-18 07:15:00'),
(262, 16, 30, '2026-12-18 14:15:00', 'sale', 'App\\Models\\Sale', 74, 0.0000, 6.0000, 44562.5000, 58.0000, 44562.5000, NULL, 4, '2026-12-18 07:15:00', '2026-12-18 07:15:00'),
(263, 22, 36, '2026-12-18 14:15:00', 'sale', 'App\\Models\\Sale', 74, 0.0000, 4.0000, 23000.0000, 41.0000, 23000.0000, NULL, 4, '2026-12-18 07:15:00', '2026-12-18 07:15:00'),
(264, 1, 54, '2026-12-18 16:00:00', 'sale', 'App\\Models\\Sale', 75, 0.0000, 25.0000, 5477.7778, 245.0000, 5477.7778, NULL, 4, '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(265, 24, 38, '2026-12-18 16:00:00', 'sale', 'App\\Models\\Sale', 75, 0.0000, 8.0000, 16220.5882, 60.0000, 16220.5882, NULL, 4, '2026-12-18 09:00:00', '2026-12-18 09:00:00'),
(266, 7, 21, '2026-12-19 01:13:19', 'sale', 'App\\Models\\Sale', 76, 0.0000, 8.0000, 20000.0000, 80.0000, 20000.0000, NULL, 3, '2026-12-18 18:13:19', '2026-12-18 18:13:19'),
(267, 11, 25, '2026-12-19 01:13:19', 'sale', 'App\\Models\\Sale', 76, 0.0000, 6.0000, 27000.0000, 72.0000, 27000.0000, NULL, 3, '2026-12-18 18:13:19', '2026-12-18 18:13:19'),
(268, 28, 42, '2026-12-19 01:13:19', 'sale', 'App\\Models\\Sale', 76, 0.0000, 8.0000, 8500.0000, 76.0000, 8500.0000, NULL, 3, '2026-12-18 18:13:19', '2026-12-18 18:13:19'),
(269, 14, 28, '2026-12-19 01:25:19', 'sale', 'App\\Models\\Sale', 77, 0.0000, 2.0000, 92000.0000, 9.0000, 92000.0000, NULL, 3, '2026-12-18 18:25:19', '2026-12-18 18:25:19'),
(270, 27, 41, '2026-12-19 01:25:19', 'sale', 'App\\Models\\Sale', 77, 0.0000, 2.0000, 66000.0000, 8.0000, 66000.0000, NULL, 3, '2026-12-18 18:25:19', '2026-12-18 18:25:19'),
(271, 18, 64, '2026-12-19 01:25:19', 'sale', 'App\\Models\\Sale', 77, 0.0000, 6.0000, 51596.2567, 90.0000, 51596.2567, NULL, 3, '2026-12-18 18:25:19', '2026-12-18 18:25:19'),
(272, 6, 19, '2026-12-19 01:37:19', 'sale', 'App\\Models\\Sale', 78, 0.0000, 20.0000, 4400.0000, 85.0000, 4400.0000, NULL, 3, '2026-12-18 18:37:19', '2026-12-18 18:37:19'),
(273, 34, 48, '2026-12-19 01:37:19', 'sale', 'App\\Models\\Sale', 78, 0.0000, 6.0000, 9000.0000, 40.0000, 9000.0000, NULL, 3, '2026-12-18 18:37:19', '2026-12-18 18:37:19'),
(274, 33, 47, '2026-12-19 01:37:19', 'sale', 'App\\Models\\Sale', 78, 0.0000, 6.0000, 6861.1765, 125.0000, 6861.1765, NULL, 3, '2026-12-18 18:37:19', '2026-12-18 18:37:19'),
(275, 4, 11, '2026-12-19 01:49:19', 'sale', 'App\\Models\\Sale', 79, 0.0000, 25.0000, 8920.0000, 220.0000, 8920.0000, NULL, 4, '2026-12-18 18:49:19', '2026-12-18 18:49:19'),
(276, 9, 51, '2026-12-19 01:49:19', 'sale', 'App\\Models\\Sale', 79, 0.0000, 8.0000, 29953.1250, 56.0000, 29953.1250, NULL, 4, '2026-12-18 18:49:19', '2026-12-18 18:49:19'),
(277, 26, 40, '2026-12-19 01:49:19', 'sale', 'App\\Models\\Sale', 79, 0.0000, 4.0000, 43000.0000, 48.0000, 43000.0000, NULL, 4, '2026-12-18 18:49:19', '2026-12-18 18:49:19'),
(278, 19, 33, '2026-12-19 02:01:19', 'sale', 'App\\Models\\Sale', 80, 0.0000, 6.0000, 47500.0000, 48.0000, 47500.0000, NULL, 4, '2026-12-18 19:01:19', '2026-12-18 19:01:19'),
(279, 29, 43, '2026-12-19 02:01:19', 'sale', 'App\\Models\\Sale', 80, 0.0000, 4.0000, 17000.0000, 28.0000, 17000.0000, NULL, 4, '2026-12-18 19:01:19', '2026-12-18 19:01:19'),
(280, 31, 71, '2026-12-19 02:01:19', 'sale', 'App\\Models\\Sale', 80, 0.0000, 20.0000, 900.0000, 180.0000, 900.0000, NULL, 4, '2026-12-18 19:01:19', '2026-12-18 19:01:19'),
(281, 32, 46, '2026-12-19 02:01:19', 'sale', 'App\\Models\\Sale', 80, 0.0000, 10.0000, 2100.0000, 136.0000, 2100.0000, NULL, 4, '2026-12-18 19:01:19', '2026-12-18 19:01:19');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `code`, `name`, `phone`, `address`, `is_active`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 'SUP-001', 'PT Sinar Kabel Nusantara', '024-7601122', 'Kawasan Industri Terboyo, Semarang', 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(2, 'SUP-002', 'PT Schneider Elektrik Jateng', '024-8412233', 'Jl. Pemuda, Semarang Tengah', 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(3, 'SUP-003', 'CV Cahaya Lampu Makmur', '021-8899003', 'Pulogadung, Jakarta Timur', 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(4, 'SUP-004', 'UD Broco & Uticon Sentosa', '021-6623344', 'Mangga Dua, Jakarta Barat', 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(5, 'SUP-005', 'CV Bintang Instalasi Teknik', '024-3547788', 'Jl. MT Haryono, Semarang', 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(6, 'SUP-006', 'PT Megah Peralatan Listrik', '031-7788990', 'Margomulyo, Surabaya', 1, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `supplier_payments`
--

CREATE TABLE `supplier_payments` (
  `id` bigint UNSIGNED NOT NULL,
  `payment_number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purchase_order_id` bigint UNSIGNED NOT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(18,2) NOT NULL,
  `account_id` bigint UNSIGNED NOT NULL,
  `proof_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `supplier_payments`
--

INSERT INTO `supplier_payments` (`id`, `payment_number`, `purchase_order_id`, `payment_date`, `amount`, `account_id`, `proof_path`, `notes`, `created_by`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 'BYR-202612-0001', 1, '2026-12-03', 4782000.00, 5, 'payment-proofs/suppliers/bukti-po-202612-0001-20261203.png', 'Pelunasan PO #1 CV Cahaya Lampu Makmur', 1, '2026-12-03 03:30:00', '2026-12-03 03:30:00', NULL),
(2, 'BYR-202612-0002', 2, '2026-12-05', 4090000.00, 5, 'payment-proofs/suppliers/bukti-po-202612-0002-20261205.png', 'Pelunasan PO #2 PT Sinar Kabel Nusantara', 1, '2026-12-05 03:45:00', '2026-12-05 03:45:00', NULL),
(3, 'BYR-202612-0003', 3, '2026-12-07', 7086000.00, 5, 'payment-proofs/suppliers/bukti-po-202612-0003-20261207.png', 'Pelunasan PO #3 PT Schneider Elektrik Jateng', 1, '2026-12-07 03:30:00', '2026-12-07 03:30:00', NULL),
(4, 'BYR-202612-0004', 4, '2026-12-09', 3330000.00, 5, 'payment-proofs/suppliers/bukti-po-202612-0004-20261209.png', 'Pelunasan PO #4 UD Broco & Uticon Sentosa', 1, '2026-12-09 03:25:00', '2026-12-09 03:25:00', NULL),
(5, 'BYR-202612-0005', 5, '2026-12-11', 1455600.00, 5, 'payment-proofs/suppliers/bukti-po-202612-0005-20261211.png', 'Pelunasan PO #5 CV Bintang Instalasi Teknik', 1, '2026-12-11 03:15:00', '2026-12-11 03:15:00', NULL),
(6, 'BYR-202612-0006', 6, '2026-12-13', 2000000.00, 5, 'payment-proofs/suppliers/bukti-po-202612-0006-20261213.png', 'Pembayaran termin 1 PO #6 PT Megah Peralatan Listrik', 1, '2026-12-13 03:25:00', '2026-12-13 03:25:00', NULL),
(7, 'BYR-202612-0007', 8, '2026-12-15', 1200000.00, 5, 'payment-proofs/suppliers/bukti-po-202612-0008-20261215.png', 'Pembayaran DP termin 1 PO #7 PT Sinar Kabel Nusantara', 1, '2026-12-15 03:15:00', '2026-12-15 03:15:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `units`
--

CREATE TABLE `units` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `allows_decimal` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `units`
--

INSERT INTO `units` (`id`, `code`, `name`, `allows_decimal`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 'PCS', 'Pcs', 0, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(2, 'M', 'Meter', 0, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(3, 'ROLL', 'Roll', 0, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(4, 'BOX', 'Box', 0, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(5, 'DUS', 'Dus', 0, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(6, 'PAK', 'Pak', 0, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(7, 'LSN', 'Lusin', 0, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(8, 'UNIT', 'Unit', 0, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('owner','admin','cashier') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cashier',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `role`, `is_active`, `remember_token`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 'Pemilik Toko', 'owner@toko.com', '2026-12-18 19:06:18', '$2y$12$5ZHxm3v3kYKNxlZZKNb99OXveDa0925CnFJvEPbTS3y4AXw5VoMb2', 'owner', 1, NULL, '2026-12-18 19:06:18', '2026-12-18 19:06:18', NULL),
(2, 'Admin Gudang', 'admin@toko.com', '2026-12-18 19:06:18', '$2y$12$7mraYQMa64CHQp9.anNiE.kErkSNmxXDCb.iITkj/JPHu.yxsnFda', 'admin', 1, NULL, '2026-12-18 19:06:18', '2026-12-18 19:06:18', NULL),
(3, 'Kasir Toko', 'kasir@toko.com', '2026-12-18 19:06:18', '$2y$12$97jLi.o44E/E8Gj8cw77NOy9L8C4o0oDdt9B.D.0QxVsOb1k7JzAy', 'cashier', 1, NULL, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL),
(4, 'Kasir Shift Siang', 'kasir2@toko.com', '2026-12-18 19:06:19', '$2y$12$gYf6dmvnn7i4w7V.IsTT6uWI/z3JtgR5jEiKAytk61Mk61izbipjC', 'cashier', 1, NULL, '2026-12-18 19:06:19', '2026-12-18 19:06:19', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `accounts_code_unique` (`code`),
  ADD KEY `accounts_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_logs_auditable_type_auditable_id_index` (`auditable_type`,`auditable_id`),
  ADD KEY `audit_logs_user_id_index` (`user_id`),
  ADD KEY `audit_logs_created_at_index` (`created_at`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `document_sequences`
--
ALTER TABLE `document_sequences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `document_sequences_prefix_period_unique` (`prefix`,`period`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indexes for table `goods_receipts`
--
ALTER TABLE `goods_receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `goods_receipts_gr_number_unique` (`gr_number`),
  ADD KEY `goods_receipts_purchase_order_id_foreign` (`purchase_order_id`),
  ADD KEY `goods_receipts_received_by_foreign` (`received_by`);

--
-- Indexes for table `goods_receipt_items`
--
ALTER TABLE `goods_receipt_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `goods_receipt_items_goods_receipt_id_foreign` (`goods_receipt_id`),
  ADD KEY `goods_receipt_items_purchase_order_item_id_foreign` (`purchase_order_item_id`);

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
-- Indexes for table `journals`
--
ALTER TABLE `journals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `journals_journal_number_unique` (`journal_number`),
  ADD KEY `journals_source_type_source_id_index` (`source_type`,`source_id`),
  ADD KEY `journals_reversal_of_id_foreign` (`reversal_of_id`),
  ADD KEY `journals_created_by_foreign` (`created_by`),
  ADD KEY `journals_journal_date_index` (`journal_date`),
  ADD KEY `journals_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `journal_lines_journal_id_foreign` (`journal_id`),
  ADD KEY `journal_lines_account_id_foreign` (`account_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `opening_balance_items`
--
ALTER TABLE `opening_balance_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `opening_balance_items_account_id_foreign` (`account_id`),
  ADD KEY `opening_balance_items_product_id_foreign` (`product_id`),
  ADD KEY `opening_balance_items_product_batch_id_foreign` (`product_batch_id`),
  ADD KEY `opening_balance_items_supplier_id_foreign` (`supplier_id`),
  ADD KEY `opening_balance_items_journal_id_foreign` (`journal_id`),
  ADD KEY `opening_balance_items_created_by_foreign` (`created_by`),
  ADD KEY `opening_balance_items_locked_by_foreign` (`locked_by`),
  ADD KEY `opening_balance_items_status_item_type_index` (`status`,`item_type`),
  ADD KEY `opening_balance_items_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `products_sku_unique` (`sku`),
  ADD KEY `products_base_unit_id_foreign` (`base_unit_id`),
  ADD KEY `products_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `product_batches`
--
ALTER TABLE `product_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_batches_batch_sku_unique` (`batch_sku`),
  ADD KEY `product_batches_goods_receipt_id_foreign` (`goods_receipt_id`),
  ADD KEY `product_batches_purchase_order_item_id_foreign` (`purchase_order_item_id`),
  ADD KEY `product_batches_product_id_remaining_qty_index` (`product_id`,`remaining_qty`),
  ADD KEY `product_batches_written_off_by_foreign` (`written_off_by`);

--
-- Indexes for table `product_units`
--
ALTER TABLE `product_units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_units_product_id_unit_id_unique` (`product_id`,`unit_id`),
  ADD KEY `product_units_unit_id_foreign` (`unit_id`),
  ADD KEY `product_units_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `purchase_orders_po_number_unique` (`po_number`),
  ADD KEY `purchase_orders_supplier_id_foreign` (`supplier_id`),
  ADD KEY `purchase_orders_created_by_foreign` (`created_by`),
  ADD KEY `purchase_orders_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_order_items_purchase_order_id_foreign` (`purchase_order_id`),
  ADD KEY `purchase_order_items_product_unit_id_foreign` (`product_unit_id`);

--
-- Indexes for table `purchase_returns`
--
ALTER TABLE `purchase_returns`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `purchase_returns_return_number_unique` (`return_number`),
  ADD KEY `purchase_returns_purchase_order_id_foreign` (`purchase_order_id`),
  ADD KEY `purchase_returns_created_by_foreign` (`created_by`),
  ADD KEY `purchase_returns_goods_receipt_id_foreign` (`goods_receipt_id`),
  ADD KEY `purchase_returns_refund_account_id_foreign` (`refund_account_id`),
  ADD KEY `purchase_returns_resolved_by_foreign` (`resolved_by`),
  ADD KEY `purchase_returns_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `purchase_return_items`
--
ALTER TABLE `purchase_return_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_return_items_purchase_return_id_foreign` (`purchase_return_id`),
  ADD KEY `purchase_return_items_purchase_order_item_id_foreign` (`purchase_order_item_id`),
  ADD KEY `purchase_return_items_product_batch_id_foreign` (`product_batch_id`),
  ADD KEY `purchase_return_items_product_unit_id_foreign` (`product_unit_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sales_invoice_number_unique` (`invoice_number`),
  ADD KEY `sales_cashier_id_foreign` (`cashier_id`),
  ADD KEY `sales_voided_by_foreign` (`voided_by`),
  ADD KEY `sales_sale_date_index` (`sale_date`),
  ADD KEY `sales_updated_by_foreign` (`updated_by`),
  ADD KEY `sales_payment_proof_uploaded_by_foreign` (`payment_proof_uploaded_by`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_items_sale_id_foreign` (`sale_id`),
  ADD KEY `sale_items_product_unit_id_foreign` (`product_unit_id`),
  ADD KEY `sale_items_product_batch_id_foreign` (`product_batch_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `stock_movements_product_id_foreign` (`product_id`),
  ADD KEY `stock_movements_source_type_source_id_index` (`source_type`,`source_id`),
  ADD KEY `stock_movements_created_by_foreign` (`created_by`),
  ADD KEY `stock_movements_product_batch_id_foreign` (`product_batch_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `suppliers_code_unique` (`code`),
  ADD KEY `suppliers_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `supplier_payments`
--
ALTER TABLE `supplier_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `supplier_payments_payment_number_unique` (`payment_number`),
  ADD KEY `supplier_payments_purchase_order_id_foreign` (`purchase_order_id`),
  ADD KEY `supplier_payments_account_id_foreign` (`account_id`),
  ADD KEY `supplier_payments_created_by_foreign` (`created_by`),
  ADD KEY `supplier_payments_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `units`
--
ALTER TABLE `units`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `units_code_unique` (`code`),
  ADD KEY `units_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD KEY `users_updated_by_foreign` (`updated_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=520;

--
-- AUTO_INCREMENT for table `document_sequences`
--
ALTER TABLE `document_sequences`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=234;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `goods_receipts`
--
ALTER TABLE `goods_receipts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `goods_receipt_items`
--
ALTER TABLE `goods_receipt_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `journals`
--
ALTER TABLE `journals`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=120;

--
-- AUTO_INCREMENT for table `journal_lines`
--
ALTER TABLE `journal_lines`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=412;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `opening_balance_items`
--
ALTER TABLE `opening_balance_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `product_batches`
--
ALTER TABLE `product_batches`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=90;

--
-- AUTO_INCREMENT for table `product_units`
--
ALTER TABLE `product_units`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `purchase_returns`
--
ALTER TABLE `purchase_returns`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `purchase_return_items`
--
ALTER TABLE `purchase_return_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=179;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=282;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `supplier_payments`
--
ALTER TABLE `supplier_payments`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `units`
--
ALTER TABLE `units`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `accounts`
--
ALTER TABLE `accounts`
  ADD CONSTRAINT `accounts_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `goods_receipts`
--
ALTER TABLE `goods_receipts`
  ADD CONSTRAINT `goods_receipts_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `goods_receipts_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `goods_receipt_items`
--
ALTER TABLE `goods_receipt_items`
  ADD CONSTRAINT `goods_receipt_items_goods_receipt_id_foreign` FOREIGN KEY (`goods_receipt_id`) REFERENCES `goods_receipts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `goods_receipt_items_purchase_order_item_id_foreign` FOREIGN KEY (`purchase_order_item_id`) REFERENCES `purchase_order_items` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `journals`
--
ALTER TABLE `journals`
  ADD CONSTRAINT `journals_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `journals_reversal_of_id_foreign` FOREIGN KEY (`reversal_of_id`) REFERENCES `journals` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `journals_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `journal_lines`
--
ALTER TABLE `journal_lines`
  ADD CONSTRAINT `journal_lines_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `journal_lines_journal_id_foreign` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `opening_balance_items`
--
ALTER TABLE `opening_balance_items`
  ADD CONSTRAINT `opening_balance_items_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `opening_balance_items_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `opening_balance_items_journal_id_foreign` FOREIGN KEY (`journal_id`) REFERENCES `journals` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `opening_balance_items_locked_by_foreign` FOREIGN KEY (`locked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `opening_balance_items_product_batch_id_foreign` FOREIGN KEY (`product_batch_id`) REFERENCES `product_batches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `opening_balance_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `opening_balance_items_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `opening_balance_items_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_base_unit_id_foreign` FOREIGN KEY (`base_unit_id`) REFERENCES `units` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `products_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_batches`
--
ALTER TABLE `product_batches`
  ADD CONSTRAINT `product_batches_goods_receipt_id_foreign` FOREIGN KEY (`goods_receipt_id`) REFERENCES `goods_receipts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `product_batches_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_batches_purchase_order_item_id_foreign` FOREIGN KEY (`purchase_order_item_id`) REFERENCES `purchase_order_items` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `product_batches_written_off_by_foreign` FOREIGN KEY (`written_off_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `product_units`
--
ALTER TABLE `product_units`
  ADD CONSTRAINT `product_units_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `product_units_unit_id_foreign` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `product_units_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `purchase_orders_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `purchase_orders_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `purchase_order_items`
--
ALTER TABLE `purchase_order_items`
  ADD CONSTRAINT `purchase_order_items_product_unit_id_foreign` FOREIGN KEY (`product_unit_id`) REFERENCES `product_units` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `purchase_order_items_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_returns`
--
ALTER TABLE `purchase_returns`
  ADD CONSTRAINT `purchase_returns_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `purchase_returns_goods_receipt_id_foreign` FOREIGN KEY (`goods_receipt_id`) REFERENCES `goods_receipts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `purchase_returns_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `purchase_returns_refund_account_id_foreign` FOREIGN KEY (`refund_account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `purchase_returns_resolved_by_foreign` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `purchase_returns_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `purchase_return_items`
--
ALTER TABLE `purchase_return_items`
  ADD CONSTRAINT `purchase_return_items_product_batch_id_foreign` FOREIGN KEY (`product_batch_id`) REFERENCES `product_batches` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `purchase_return_items_product_unit_id_foreign` FOREIGN KEY (`product_unit_id`) REFERENCES `product_units` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `purchase_return_items_purchase_order_item_id_foreign` FOREIGN KEY (`purchase_order_item_id`) REFERENCES `purchase_order_items` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `purchase_return_items_purchase_return_id_foreign` FOREIGN KEY (`purchase_return_id`) REFERENCES `purchase_returns` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_cashier_id_foreign` FOREIGN KEY (`cashier_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `sales_payment_proof_uploaded_by_foreign` FOREIGN KEY (`payment_proof_uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sales_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sales_voided_by_foreign` FOREIGN KEY (`voided_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `sale_items_product_batch_id_foreign` FOREIGN KEY (`product_batch_id`) REFERENCES `product_batches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sale_items_product_unit_id_foreign` FOREIGN KEY (`product_unit_id`) REFERENCES `product_units` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `sale_items_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD CONSTRAINT `stock_movements_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_movements_product_batch_id_foreign` FOREIGN KEY (`product_batch_id`) REFERENCES `product_batches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD CONSTRAINT `suppliers_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `supplier_payments`
--
ALTER TABLE `supplier_payments`
  ADD CONSTRAINT `supplier_payments_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `supplier_payments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `supplier_payments_purchase_order_id_foreign` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `supplier_payments_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `units`
--
ALTER TABLE `units`
  ADD CONSTRAINT `units_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
