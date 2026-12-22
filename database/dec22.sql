-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 22, 2026 at 01:33 AM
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
-- Database: `subscription_based`
--

-- --------------------------------------------------------

--
-- Table structure for table `annotations`
--

CREATE TABLE `annotations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` bigint(20) UNSIGNED NOT NULL,
  `material_id` bigint(20) UNSIGNED NOT NULL,
  `page_number` int(10) UNSIGNED NOT NULL,
  `tool_type` enum('pen','highlighter','text','eraser','shape') NOT NULL,
  `color` varchar(30) DEFAULT '#000000',
  `stroke_width` decimal(6,2) DEFAULT 2.00,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`content`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `annotations`
--

INSERT INTO `annotations` (`id`, `teacher_id`, `material_id`, `page_number`, `tool_type`, `color`, `stroke_width`, `content`, `created_at`, `updated_at`) VALUES
(1, 2, 3, 1, 'highlighter', '#ff0000', 21.00, '{\"points\":[{\"x\":0.28594771241830064,\"y\":0.15997869318181818},{\"x\":0.28594771241830064,\"y\":0.16250394570707072},{\"x\":0.2908496732026144,\"y\":0.16250394570707072},{\"x\":0.2973856209150327,\"y\":0.16376657196969696},{\"x\":0.3088235294117647,\"y\":0.16376657196969696},{\"x\":0.32189542483660133,\"y\":0.16376657196969696},{\"x\":0.33986928104575165,\"y\":0.16376657196969696},{\"x\":0.35947712418300654,\"y\":0.16250394570707072},{\"x\":0.3872549019607843,\"y\":0.16250394570707072},{\"x\":0.41830065359477125,\"y\":0.16250394570707072},{\"x\":0.44607843137254904,\"y\":0.16250394570707072},{\"x\":0.4673202614379085,\"y\":0.16250394570707072},{\"x\":0.48366013071895425,\"y\":0.16250394570707072},{\"x\":0.4950980392156863,\"y\":0.16250394570707072},{\"x\":0.5032679738562091,\"y\":0.16250394570707072},{\"x\":0.511437908496732,\"y\":0.16124131944444445},{\"x\":0.5196078431372549,\"y\":0.15997869318181818},{\"x\":0.5277777777777778,\"y\":0.15997869318181818},{\"x\":0.5343137254901961,\"y\":0.1587160669191919},{\"x\":0.5392156862745098,\"y\":0.1587160669191919},{\"x\":0.5473856209150327,\"y\":0.1587160669191919},{\"x\":0.553921568627451,\"y\":0.1587160669191919},{\"x\":0.5588235294117647,\"y\":0.1587160669191919},{\"x\":0.5669934640522876,\"y\":0.1587160669191919},{\"x\":0.5718954248366013,\"y\":0.1587160669191919},{\"x\":0.5751633986928104,\"y\":0.1587160669191919},{\"x\":0.576797385620915,\"y\":0.1587160669191919},{\"x\":0.5784313725490197,\"y\":0.1587160669191919},{\"x\":0.5800653594771242,\"y\":0.1587160669191919},{\"x\":0.5816993464052288,\"y\":0.1587160669191919},{\"x\":0.5833333333333334,\"y\":0.1587160669191919},{\"x\":0.5882352941176471,\"y\":0.1587160669191919},{\"x\":0.5947712418300654,\"y\":0.15745344065656566},{\"x\":0.6045751633986928,\"y\":0.1561908143939394},{\"x\":0.6143790849673203,\"y\":0.15366556186868688},{\"x\":0.619281045751634,\"y\":0.1524029356060606},{\"x\":0.6225490196078431,\"y\":0.1524029356060606},{\"x\":0.6241830065359477,\"y\":0.15114030934343434},{\"x\":0.6258169934640523,\"y\":0.15114030934343434},{\"x\":0.6290849673202614,\"y\":0.1498776830808081},{\"x\":0.6323529411764706,\"y\":0.1498776830808081},{\"x\":0.6356209150326797,\"y\":0.1498776830808081},{\"x\":0.6372549019607843,\"y\":0.1498776830808081},{\"x\":0.6388888888888888,\"y\":0.14861505681818182},{\"x\":0.6405228758169934,\"y\":0.14861505681818182},{\"x\":0.6421568627450981,\"y\":0.14861505681818182},{\"x\":0.6437908496732027,\"y\":0.14861505681818182},{\"x\":0.6454248366013072,\"y\":0.14861505681818182},{\"x\":0.6470588235294118,\"y\":0.14861505681818182},{\"x\":0.6503267973856209,\"y\":0.14861505681818182},{\"x\":0.6519607843137255,\"y\":0.14861505681818182},{\"x\":0.6552287581699346,\"y\":0.14861505681818182},{\"x\":0.6584967320261438,\"y\":0.1498776830808081},{\"x\":0.6601307189542484,\"y\":0.1498776830808081},{\"x\":0.6633986928104575,\"y\":0.1498776830808081},{\"x\":0.6633986928104575,\"y\":0.15114030934343434},{\"x\":0.6650326797385621,\"y\":0.15114030934343434},{\"x\":0.6650326797385621,\"y\":0.1524029356060606}]}', '2026-12-19 09:31:13', '2026-12-19 09:31:13');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `category_name`, `description`, `status`, `created_at`) VALUES
(1, 'English', 'English language, reading, writing, and communication.', 'active', '2026-12-19 03:44:01'),
(2, 'Mathematics', 'Numbers, operations, problem solving, and mathematical concepts.', 'active', '2026-12-19 03:44:01'),
(3, 'Science', 'Science concepts, experiments, and discoveries.', 'active', '2026-12-19 03:44:01'),
(4, 'Filipino', 'Wika, pagbasa, pagsulat, at panitikan.', 'active', '2026-12-19 03:44:01'),
(5, 'Araling Panlipunan', 'History, geography, culture, and society.', 'active', '2026-12-19 03:44:01'),
(6, 'MAPEH', 'Music, Arts, Physical Education, and Health.', 'active', '2026-12-19 03:44:01'),
(7, 'Edukasyon sa Pagpapakatao', 'Values education and character development.', 'active', '2026-12-19 03:44:01'),
(8, 'Technology and Livelihood Education', 'Practical skills, technology, and livelihood education.', 'active', '2026-12-19 03:44:01'),
(9, 'Reading', 'Reading comprehension and literacy activities.', 'active', '2026-12-19 03:44:01'),
(10, 'General Knowledge', 'General learning activities and educational resources.', 'active', '2026-12-19 03:44:01');

-- --------------------------------------------------------

--
-- Table structure for table `levels`
--

CREATE TABLE `levels` (
  `id` int(10) UNSIGNED NOT NULL,
  `level_code` varchar(20) NOT NULL,
  `level_name` varchar(100) NOT NULL,
  `sort_order` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `levels`
--

INSERT INTO `levels` (`id`, `level_code`, `level_name`, `sort_order`, `description`, `status`, `created_at`) VALUES
(1, 'K', 'Kindergarten', 1, NULL, 'active', '2026-12-18 10:00:09'),
(2, '1', 'Grade 1', 2, NULL, 'active', '2026-12-18 10:00:09'),
(3, '2', 'Grade 2', 3, NULL, 'active', '2026-12-18 10:00:09'),
(4, '3', 'Grade 3', 4, NULL, 'active', '2026-12-18 10:00:09'),
(5, '4', 'Grade 4', 5, NULL, 'active', '2026-12-18 10:00:09'),
(6, '5', 'Grade 5', 6, NULL, 'active', '2026-12-18 10:00:09'),
(7, '6', 'Grade 6', 7, NULL, 'active', '2026-12-18 10:00:09'),
(8, '7', 'Grade 7', 8, NULL, 'active', '2026-12-18 10:00:09'),
(9, '8', 'Grade 8', 9, NULL, 'active', '2026-12-18 10:00:09'),
(10, '9', 'Grade 9', 10, NULL, 'active', '2026-12-18 10:00:09'),
(11, '10', 'Grade 10', 11, NULL, 'active', '2026-12-18 10:00:09'),
(12, '11', 'Grade 11', 12, NULL, 'active', '2026-12-18 10:00:09'),
(13, '12', 'Grade 12', 13, NULL, 'active', '2026-12-18 10:00:09'),
(14, '13', 'Level 13', 14, NULL, 'active', '2026-12-18 10:00:09'),
(15, '14', 'Level 14', 15, NULL, 'active', '2026-12-18 10:00:09'),
(16, '15', 'Level 15', 16, NULL, 'active', '2026-12-18 10:00:09');

-- --------------------------------------------------------

--
-- Table structure for table `level_categories`
--

CREATE TABLE `level_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `level_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `level_categories`
--

INSERT INTO `level_categories` (`id`, `level_id`, `category_id`, `created_at`) VALUES
(1, 1, 1, '2026-12-19 03:49:20'),
(2, 1, 2, '2026-12-19 03:49:20'),
(3, 1, 3, '2026-12-19 03:49:20'),
(4, 1, 4, '2026-12-19 03:49:20'),
(5, 1, 5, '2026-12-19 03:49:20'),
(6, 1, 6, '2026-12-19 03:49:20'),
(7, 1, 7, '2026-12-19 03:49:20'),
(8, 1, 8, '2026-12-19 03:49:20'),
(9, 1, 9, '2026-12-19 03:49:20'),
(10, 1, 10, '2026-12-19 03:49:20'),
(11, 2, 1, '2026-12-19 03:49:20'),
(12, 2, 2, '2026-12-19 03:49:20'),
(13, 2, 3, '2026-12-19 03:49:20'),
(14, 2, 4, '2026-12-19 03:49:20'),
(15, 2, 5, '2026-12-19 03:49:20'),
(16, 2, 6, '2026-12-19 03:49:20'),
(17, 2, 7, '2026-12-19 03:49:20'),
(18, 2, 8, '2026-12-19 03:49:20'),
(19, 2, 9, '2026-12-19 03:49:20'),
(20, 2, 10, '2026-12-19 03:49:20'),
(21, 3, 1, '2026-12-19 03:49:20'),
(22, 3, 2, '2026-12-19 03:49:20'),
(23, 3, 3, '2026-12-19 03:49:20'),
(24, 3, 4, '2026-12-19 03:49:20'),
(25, 3, 5, '2026-12-19 03:49:20'),
(26, 3, 6, '2026-12-19 03:49:20'),
(27, 3, 7, '2026-12-19 03:49:20'),
(28, 3, 8, '2026-12-19 03:49:20'),
(29, 3, 9, '2026-12-19 03:49:20'),
(30, 3, 10, '2026-12-19 03:49:20'),
(31, 4, 1, '2026-12-19 03:49:20'),
(32, 4, 2, '2026-12-19 03:49:20'),
(33, 4, 3, '2026-12-19 03:49:20'),
(34, 4, 4, '2026-12-19 03:49:20'),
(35, 4, 5, '2026-12-19 03:49:20'),
(36, 4, 6, '2026-12-19 03:49:20'),
(37, 4, 7, '2026-12-19 03:49:20'),
(38, 4, 8, '2026-12-19 03:49:20'),
(39, 4, 9, '2026-12-19 03:49:20'),
(40, 4, 10, '2026-12-19 03:49:20'),
(41, 5, 1, '2026-12-19 03:49:20'),
(42, 5, 2, '2026-12-19 03:49:20'),
(43, 5, 3, '2026-12-19 03:49:20'),
(44, 5, 4, '2026-12-19 03:49:20'),
(45, 5, 5, '2026-12-19 03:49:20'),
(46, 5, 6, '2026-12-19 03:49:20'),
(47, 5, 7, '2026-12-19 03:49:20'),
(48, 5, 8, '2026-12-19 03:49:20'),
(49, 5, 9, '2026-12-19 03:49:20'),
(50, 5, 10, '2026-12-19 03:49:20'),
(51, 6, 1, '2026-12-19 03:49:20'),
(52, 6, 2, '2026-12-19 03:49:20'),
(53, 6, 3, '2026-12-19 03:49:20'),
(54, 6, 4, '2026-12-19 03:49:20'),
(55, 6, 5, '2026-12-19 03:49:20'),
(56, 6, 6, '2026-12-19 03:49:20'),
(57, 6, 7, '2026-12-19 03:49:20'),
(58, 6, 8, '2026-12-19 03:49:20'),
(59, 6, 9, '2026-12-19 03:49:20'),
(60, 6, 10, '2026-12-19 03:49:20'),
(61, 7, 1, '2026-12-19 03:49:20'),
(62, 7, 2, '2026-12-19 03:49:20'),
(63, 7, 3, '2026-12-19 03:49:20'),
(64, 7, 4, '2026-12-19 03:49:20'),
(65, 7, 5, '2026-12-19 03:49:20'),
(66, 7, 6, '2026-12-19 03:49:20'),
(67, 7, 7, '2026-12-19 03:49:20'),
(68, 7, 8, '2026-12-19 03:49:20'),
(69, 7, 9, '2026-12-19 03:49:20'),
(70, 7, 10, '2026-12-19 03:49:20'),
(71, 8, 1, '2026-12-19 03:49:20'),
(72, 8, 2, '2026-12-19 03:49:20'),
(73, 8, 3, '2026-12-19 03:49:20'),
(74, 8, 4, '2026-12-19 03:49:20'),
(75, 8, 5, '2026-12-19 03:49:20'),
(76, 8, 6, '2026-12-19 03:49:20'),
(77, 8, 7, '2026-12-19 03:49:20'),
(78, 8, 8, '2026-12-19 03:49:20'),
(79, 8, 9, '2026-12-19 03:49:20'),
(80, 8, 10, '2026-12-19 03:49:20'),
(81, 9, 1, '2026-12-19 03:49:20'),
(82, 9, 2, '2026-12-19 03:49:20'),
(83, 9, 3, '2026-12-19 03:49:20'),
(84, 9, 4, '2026-12-19 03:49:20'),
(85, 9, 5, '2026-12-19 03:49:20'),
(86, 9, 6, '2026-12-19 03:49:20'),
(87, 9, 7, '2026-12-19 03:49:20'),
(88, 9, 8, '2026-12-19 03:49:20'),
(89, 9, 9, '2026-12-19 03:49:20'),
(90, 9, 10, '2026-12-19 03:49:20'),
(91, 10, 1, '2026-12-19 03:49:20'),
(92, 10, 2, '2026-12-19 03:49:20'),
(93, 10, 3, '2026-12-19 03:49:20'),
(94, 10, 4, '2026-12-19 03:49:20'),
(95, 10, 5, '2026-12-19 03:49:20'),
(96, 10, 6, '2026-12-19 03:49:20'),
(97, 10, 7, '2026-12-19 03:49:20'),
(98, 10, 8, '2026-12-19 03:49:20'),
(99, 10, 9, '2026-12-19 03:49:20'),
(100, 10, 10, '2026-12-19 03:49:20'),
(101, 11, 1, '2026-12-19 03:49:20'),
(102, 11, 2, '2026-12-19 03:49:20'),
(103, 11, 3, '2026-12-19 03:49:20'),
(104, 11, 4, '2026-12-19 03:49:20'),
(105, 11, 5, '2026-12-19 03:49:20'),
(106, 11, 6, '2026-12-19 03:49:20'),
(107, 11, 7, '2026-12-19 03:49:20'),
(108, 11, 8, '2026-12-19 03:49:20'),
(109, 11, 9, '2026-12-19 03:49:20'),
(110, 11, 10, '2026-12-19 03:49:20'),
(111, 12, 1, '2026-12-19 03:49:20'),
(112, 12, 2, '2026-12-19 03:49:20'),
(113, 12, 3, '2026-12-19 03:49:20'),
(114, 12, 4, '2026-12-19 03:49:20'),
(115, 12, 5, '2026-12-19 03:49:20'),
(116, 12, 6, '2026-12-19 03:49:20'),
(117, 12, 7, '2026-12-19 03:49:20'),
(118, 12, 8, '2026-12-19 03:49:20'),
(119, 12, 9, '2026-12-19 03:49:20'),
(120, 12, 10, '2026-12-19 03:49:20'),
(121, 13, 1, '2026-12-19 03:49:20'),
(122, 13, 2, '2026-12-19 03:49:20'),
(123, 13, 3, '2026-12-19 03:49:20'),
(124, 13, 4, '2026-12-19 03:49:20'),
(125, 13, 5, '2026-12-19 03:49:20'),
(126, 13, 6, '2026-12-19 03:49:20'),
(127, 13, 7, '2026-12-19 03:49:20'),
(128, 13, 8, '2026-12-19 03:49:20'),
(129, 13, 9, '2026-12-19 03:49:20'),
(130, 13, 10, '2026-12-19 03:49:20'),
(131, 14, 1, '2026-12-19 03:49:20'),
(132, 14, 2, '2026-12-19 03:49:20'),
(133, 14, 3, '2026-12-19 03:49:20'),
(134, 14, 4, '2026-12-19 03:49:20'),
(135, 14, 5, '2026-12-19 03:49:20'),
(136, 14, 6, '2026-12-19 03:49:20'),
(137, 14, 7, '2026-12-19 03:49:20'),
(138, 14, 8, '2026-12-19 03:49:20'),
(139, 14, 9, '2026-12-19 03:49:20'),
(140, 14, 10, '2026-12-19 03:49:20'),
(141, 15, 1, '2026-12-19 03:49:20'),
(142, 15, 2, '2026-12-19 03:49:20'),
(143, 15, 3, '2026-12-19 03:49:20'),
(144, 15, 4, '2026-12-19 03:49:20'),
(145, 15, 5, '2026-12-19 03:49:20'),
(146, 15, 6, '2026-12-19 03:49:20'),
(147, 15, 7, '2026-12-19 03:49:20'),
(148, 15, 8, '2026-12-19 03:49:20'),
(149, 15, 9, '2026-12-19 03:49:20'),
(150, 15, 10, '2026-12-19 03:49:20'),
(151, 16, 1, '2026-12-19 03:49:20'),
(152, 16, 2, '2026-12-19 03:49:20'),
(153, 16, 3, '2026-12-19 03:49:20'),
(154, 16, 4, '2026-12-19 03:49:20'),
(155, 16, 5, '2026-12-19 03:49:20'),
(156, 16, 6, '2026-12-19 03:49:20'),
(157, 16, 7, '2026-12-19 03:49:20'),
(158, 16, 8, '2026-12-19 03:49:20'),
(159, 16, 9, '2026-12-19 03:49:20'),
(160, 16, 10, '2026-12-19 03:49:20');

-- --------------------------------------------------------

--
-- Table structure for table `material_pages`
--

CREATE TABLE `material_pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `material_id` bigint(20) UNSIGNED NOT NULL,
  `page_number` int(10) UNSIGNED NOT NULL,
  `page_image` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `material_pages`
--

INSERT INTO `material_pages` (`id`, `material_id`, `page_number`, `page_image`, `created_at`) VALUES
(1, 3, 1, 'uploads/material_pages/material_3_f3a7762b7719/page-01.jpg', '2026-12-19 05:32:55'),
(2, 3, 2, 'uploads/material_pages/material_3_f3a7762b7719/page-02.jpg', '2026-12-19 05:32:55'),
(3, 3, 3, 'uploads/material_pages/material_3_f3a7762b7719/page-03.jpg', '2026-12-19 05:32:55'),
(4, 3, 4, 'uploads/material_pages/material_3_f3a7762b7719/page-04.jpg', '2026-12-19 05:32:55'),
(5, 3, 5, 'uploads/material_pages/material_3_f3a7762b7719/page-05.jpg', '2026-12-19 05:32:55'),
(6, 3, 6, 'uploads/material_pages/material_3_f3a7762b7719/page-06.jpg', '2026-12-19 05:32:55'),
(7, 3, 7, 'uploads/material_pages/material_3_f3a7762b7719/page-07.jpg', '2026-12-19 05:32:55'),
(8, 3, 8, 'uploads/material_pages/material_3_f3a7762b7719/page-08.jpg', '2026-12-19 05:32:55'),
(9, 3, 9, 'uploads/material_pages/material_3_f3a7762b7719/page-09.jpg', '2026-12-19 05:32:55'),
(10, 3, 10, 'uploads/material_pages/material_3_f3a7762b7719/page-10.jpg', '2026-12-19 05:32:55'),
(11, 3, 11, 'uploads/material_pages/material_3_f3a7762b7719/page-11.jpg', '2026-12-19 05:32:55'),
(12, 3, 12, 'uploads/material_pages/material_3_f3a7762b7719/page-12.jpg', '2026-12-19 05:32:55'),
(13, 3, 13, 'uploads/material_pages/material_3_f3a7762b7719/page-13.jpg', '2026-12-19 05:32:55'),
(14, 4, 1, 'uploads/material_pages/material_4_b42b827df7ab/page-01.jpg', '2026-12-19 09:39:55'),
(15, 4, 2, 'uploads/material_pages/material_4_b42b827df7ab/page-02.jpg', '2026-12-19 09:39:55'),
(16, 4, 3, 'uploads/material_pages/material_4_b42b827df7ab/page-03.jpg', '2026-12-19 09:39:55'),
(17, 4, 4, 'uploads/material_pages/material_4_b42b827df7ab/page-04.jpg', '2026-12-19 09:39:55'),
(18, 4, 5, 'uploads/material_pages/material_4_b42b827df7ab/page-05.jpg', '2026-12-19 09:39:55'),
(19, 4, 6, 'uploads/material_pages/material_4_b42b827df7ab/page-06.jpg', '2026-12-19 09:39:55'),
(20, 4, 7, 'uploads/material_pages/material_4_b42b827df7ab/page-07.jpg', '2026-12-19 09:39:55'),
(21, 4, 8, 'uploads/material_pages/material_4_b42b827df7ab/page-08.jpg', '2026-12-19 09:39:55'),
(22, 4, 9, 'uploads/material_pages/material_4_b42b827df7ab/page-09.jpg', '2026-12-19 09:39:55'),
(23, 4, 10, 'uploads/material_pages/material_4_b42b827df7ab/page-10.jpg', '2026-12-19 09:39:55'),
(24, 4, 11, 'uploads/material_pages/material_4_b42b827df7ab/page-11.jpg', '2026-12-19 09:39:55'),
(25, 4, 12, 'uploads/material_pages/material_4_b42b827df7ab/page-12.jpg', '2026-12-19 09:39:55'),
(26, 4, 13, 'uploads/material_pages/material_4_b42b827df7ab/page-13.jpg', '2026-12-19 09:39:55');

-- --------------------------------------------------------

--
-- Table structure for table `plan_levels`
--

CREATE TABLE `plan_levels` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `plan_id` int(10) UNSIGNED NOT NULL,
  `level_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reward_assets`
--

CREATE TABLE `reward_assets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reward_name` varchar(100) NOT NULL,
  `reward_type` enum('star','sticker','trophy','badge','other') NOT NULL,
  `image_path` varchar(500) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `uploaded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reward_assets`
--

INSERT INTO `reward_assets` (`id`, `reward_name`, `reward_type`, `image_path`, `description`, `status`, `uploaded_by`, `created_at`) VALUES
(2, 'Gold', 'star', 'uploads/rewards/00dd0497af9d36179e6c5e70e2fcf304.png', NULL, 'active', 1, '2026-12-22 00:16:31'),
(3, 'Silver', 'star', 'uploads/rewards/237d58dee018f7394d68c981d02aa178.jpg', NULL, 'active', 1, '2026-12-22 00:18:36');

-- --------------------------------------------------------

--
-- Table structure for table `reward_events`
--

CREATE TABLE `reward_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `session_id` bigint(20) UNSIGNED NOT NULL,
  `student_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reward_asset_id` bigint(20) UNSIGNED NOT NULL,
  `student_name` varchar(150) DEFAULT NULL,
  `message` varchar(255) DEFAULT NULL,
  `displayed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reward_events`
--

INSERT INTO `reward_events` (`id`, `session_id`, `student_id`, `reward_asset_id`, `student_name`, `message`, `displayed_at`) VALUES
(1, 1, 1, 2, 'joms', 'Keep it up!', '2026-12-22 08:19:17');

-- --------------------------------------------------------

--
-- Table structure for table `reward_sessions`
--

CREATE TABLE `reward_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` bigint(20) UNSIGNED NOT NULL,
  `session_title` varchar(150) DEFAULT NULL,
  `class_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reward_sessions`
--

INSERT INTO `reward_sessions` (`id`, `teacher_id`, `session_title`, `class_name`, `created_at`) VALUES
(1, 2, 'Reading Activity', 'Grade 11 - A', '2026-12-22 00:16:52');

-- --------------------------------------------------------

--
-- Table structure for table `reward_students`
--

CREATE TABLE `reward_students` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` bigint(20) UNSIGNED NOT NULL,
  `student_name` varchar(150) NOT NULL,
  `class_name` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reward_students`
--

INSERT INTO `reward_students` (`id`, `teacher_id`, `student_name`, `class_name`, `status`, `created_at`) VALUES
(1, 2, 'joms', 'Grade 11 - A', 'active', '2026-12-22 00:05:31');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_payments`
--

CREATE TABLE `subscription_payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(100) DEFAULT NULL,
  `transaction_reference` varchar(150) DEFAULT NULL,
  `proof_of_payment` varchar(500) DEFAULT NULL,
  `status` enum('pending','approved','rejected','refunded') NOT NULL DEFAULT 'pending',
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_plans`
--

CREATE TABLE `subscription_plans` (
  `id` int(10) UNSIGNED NOT NULL,
  `plan_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `billing_interval` enum('monthly','quarterly','yearly','lifetime') NOT NULL DEFAULT 'monthly',
  `duration_days` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `plan_name`, `description`, `price`, `billing_interval`, `duration_days`, `status`, `created_at`) VALUES
(1, 'Monthly Plan', '30 days access to teaching materials.', 199.00, 'monthly', 30, 'active', '2026-12-18 11:11:42'),
(2, 'Quarterly Plan', '90 days access to teaching materials.', 499.00, 'quarterly', 90, 'active', '2026-12-18 11:11:42'),
(3, 'Annual Plan', '365 days access to teaching materials.', 1499.00, 'yearly', 365, 'active', '2026-12-18 11:11:42');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` longtext DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `updated_at`) VALUES
(1, 'system_name', 'Subscription Based', '2026-12-20 01:03:14'),
(2, 'system_description', 'Teaching Materials and Subscription Management System', '2026-12-20 01:03:14'),
(3, 'school_name', '', '2026-12-20 01:03:14'),
(4, 'school_address', '', '2026-12-20 01:03:14'),
(5, 'school_email', '', '2026-12-20 01:03:14'),
(6, 'school_contact', '', '2026-12-20 01:03:14'),
(7, 'subscription_enabled', '1', '2026-12-20 01:03:14'),
(8, 'default_subscription_days', '30', '2026-12-20 01:03:14'),
(9, 'default_subscription_price', '0', '2026-12-20 01:03:14'),
(10, 'gcash_account_name', 'Creator', '2026-12-20 01:03:14'),
(11, 'gcash_number', '09010120542', '2026-12-20 01:03:14'),
(12, 'gcash_instructions', 'Send your payment through GCash and enter your reference number. Upload a screenshot of your payment before submitting your subscription request.', '2026-12-20 01:03:14'),
(13, 'default_access_type', 'subscription', '2026-12-20 01:03:14'),
(14, 'max_upload_size_mb', '50', '2026-12-20 01:03:14'),
(15, 'timezone', 'Asia/Manila', '2026-12-20 01:03:14'),
(16, 'maintenance_mode', '0', '2026-12-20 01:03:14');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_level_access`
--

CREATE TABLE `teacher_level_access` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` bigint(20) UNSIGNED NOT NULL,
  `level_id` int(10) UNSIGNED NOT NULL,
  `granted_by` bigint(20) UNSIGNED NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teacher_material_access`
--

CREATE TABLE `teacher_material_access` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` bigint(20) UNSIGNED NOT NULL,
  `material_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('active','restricted') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `teacher_subscriptions`
--

CREATE TABLE `teacher_subscriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `teacher_id` bigint(20) UNSIGNED NOT NULL,
  `plan_id` int(10) UNSIGNED NOT NULL,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `status` enum('pending','active','expired','cancelled') NOT NULL DEFAULT 'pending',
  `payment_status` enum('unpaid','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `gcash_reference_number` varchar(100) DEFAULT NULL,
  `payment_proof_path` varchar(255) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teacher_subscriptions`
--

INSERT INTO `teacher_subscriptions` (`id`, `teacher_id`, `plan_id`, `start_date`, `end_date`, `status`, `payment_status`, `approved_by`, `approved_at`, `created_at`, `updated_at`, `gcash_reference_number`, `payment_proof_path`, `submitted_at`) VALUES
(1, 2, 1, '2026-12-20 02:13:54', '2027-01-20 02:13:54', 'active', 'paid', 1, '2026-12-20 09:13:54', '2026-12-20 01:13:54', '2026-12-20 23:31:49', '0999123', 'upload/subscription_payments/960296e6ecf4fc4a2990829c2d7976e3.png', '2026-12-20 09:13:18'),
(2, 3, 2, '2026-12-21 00:27:50', '2027-03-21 00:27:50', 'active', 'paid', 1, '2026-12-21 07:27:50', '2026-12-20 23:27:19', '2026-12-20 23:27:50', '5234213423', 'upload/subscription_payments/f8fc174eca02411d77cd57c45ed2854a.jpg', '2026-12-21 07:27:19');

-- --------------------------------------------------------

--
-- Table structure for table `teaching_materials`
--

CREATE TABLE `teaching_materials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `level_category_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `material_type` enum('book','pdf','worksheet','presentation','other') NOT NULL DEFAULT 'book',
  `file_path` varchar(500) NOT NULL,
  `cover_image` varchar(500) DEFAULT NULL,
  `original_filename` varchar(255) DEFAULT NULL,
  `file_size` bigint(20) UNSIGNED DEFAULT NULL,
  `total_pages` int(10) UNSIGNED DEFAULT 0,
  `access_type` enum('subscription','free') NOT NULL DEFAULT 'subscription',
  `status` enum('published','draft','archived') NOT NULL DEFAULT 'draft',
  `uploaded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teaching_materials`
--

INSERT INTO `teaching_materials` (`id`, `level_category_id`, `title`, `description`, `material_type`, `file_path`, `cover_image`, `original_filename`, `file_size`, `total_pages`, `access_type`, `status`, `uploaded_by`, `created_at`, `updated_at`) VALUES
(3, 1, 'trial_02', 'trial_02', 'pdf', 'uploads/materials/36c68ad705104d6c66b5b7d53b77d362.pdf', 'uploads/covers/4a91f0dd922661294ad6f4d1023c2637.png', 'The_Crown_of_Shadows_Production_Master.pdf', 662779, 13, 'free', 'published', 1, '2026-12-19 05:32:54', '2026-12-19 05:32:54'),
(4, 6, 'Subscribe', 'Subscribe', 'pdf', 'uploads/materials/76545caaac57811055557defdb592ee7.pdf', 'uploads/covers/4a2da4b81e42578e2ba035d091c545f6.png', 'The_Crown_of_Shadows_Production_Master.pdf', 662779, 13, 'subscription', 'published', 1, '2026-12-19 09:39:51', '2026-12-19 09:39:51');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','teacher') NOT NULL DEFAULT 'teacher',
  `profile_image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `email_verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `profile_image`, `status`, `email_verified_at`, `created_at`, `updated_at`) VALUES
(1, 'System Administrator', 'admin@gmail.com', '$2y$12$9YYLnJuxFaxCIECaoe3FYuKIg8gDoCOn/k76cjn.IgUI96T7T/Jja', 'admin', NULL, 'active', NULL, '2026-12-18 10:01:39', '2026-12-18 10:01:39'),
(2, 'Jomar Basco', 'jomar@gmail.com', '$2y$12$AQHLKT7UQl641LPOrQ8UUO6QvZeL3/pG9GtGgx5t1jIGVTiG/Ru.G', 'teacher', NULL, 'active', NULL, '2026-12-18 10:01:39', '2026-12-19 03:56:11'),
(3, 'Menchie Mateo', 'menchie@gmail.com', '$2y$12$AQHLKT7UQl641LPOrQ8UUO6QvZeL3/pG9GtGgx5t1jIGVTiG/Ru.G', 'teacher', NULL, 'active', NULL, '2026-12-18 10:01:39', '2026-12-19 03:56:17');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `annotations`
--
ALTER TABLE `annotations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `material_id` (`material_id`),
  ADD KEY `idx_teacher_material_page` (`teacher_id`,`material_id`,`page_number`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `levels`
--
ALTER TABLE `levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `level_code` (`level_code`);

--
-- Indexes for table `level_categories`
--
ALTER TABLE `level_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_level_category` (`level_id`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `material_pages`
--
ALTER TABLE `material_pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_material_page` (`material_id`,`page_number`);

--
-- Indexes for table `plan_levels`
--
ALTER TABLE `plan_levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_plan_level` (`plan_id`,`level_id`),
  ADD KEY `level_id` (`level_id`);

--
-- Indexes for table `reward_assets`
--
ALTER TABLE `reward_assets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `reward_events`
--
ALTER TABLE `reward_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `session_id` (`session_id`),
  ADD KEY `reward_asset_id` (`reward_asset_id`),
  ADD KEY `idx_reward_events_student` (`student_id`);

--
-- Indexes for table `reward_sessions`
--
ALTER TABLE `reward_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `reward_students`
--
ALTER TABLE `reward_students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reward_students_teacher` (`teacher_id`),
  ADD KEY `idx_reward_students_class` (`class_name`);

--
-- Indexes for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subscription_id` (`subscription_id`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `teacher_level_access`
--
ALTER TABLE `teacher_level_access`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_teacher_level` (`teacher_id`,`level_id`),
  ADD KEY `level_id` (`level_id`),
  ADD KEY `granted_by` (`granted_by`);

--
-- Indexes for table `teacher_material_access`
--
ALTER TABLE `teacher_material_access`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_teacher_material` (`teacher_id`,`material_id`),
  ADD KEY `fk_tma_material` (`material_id`);

--
-- Indexes for table `teacher_subscriptions`
--
ALTER TABLE `teacher_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `plan_id` (`plan_id`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `idx_teacher_subscription` (`teacher_id`,`status`),
  ADD KEY `idx_subscription_dates` (`start_date`,`end_date`);

--
-- Indexes for table `teaching_materials`
--
ALTER TABLE `teaching_materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uploaded_by` (`uploaded_by`),
  ADD KEY `idx_material_status` (`status`),
  ADD KEY `idx_material_category` (`level_category_id`);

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
-- AUTO_INCREMENT for table `annotations`
--
ALTER TABLE `annotations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `levels`
--
ALTER TABLE `levels`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `level_categories`
--
ALTER TABLE `level_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=161;

--
-- AUTO_INCREMENT for table `material_pages`
--
ALTER TABLE `material_pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `plan_levels`
--
ALTER TABLE `plan_levels`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reward_assets`
--
ALTER TABLE `reward_assets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `reward_events`
--
ALTER TABLE `reward_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reward_sessions`
--
ALTER TABLE `reward_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reward_students`
--
ALTER TABLE `reward_students`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `teacher_level_access`
--
ALTER TABLE `teacher_level_access`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teacher_material_access`
--
ALTER TABLE `teacher_material_access`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `teacher_subscriptions`
--
ALTER TABLE `teacher_subscriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `teaching_materials`
--
ALTER TABLE `teaching_materials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `annotations`
--
ALTER TABLE `annotations`
  ADD CONSTRAINT `annotations_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `annotations_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `teaching_materials` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `level_categories`
--
ALTER TABLE `level_categories`
  ADD CONSTRAINT `level_categories_ibfk_1` FOREIGN KEY (`level_id`) REFERENCES `levels` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `level_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `material_pages`
--
ALTER TABLE `material_pages`
  ADD CONSTRAINT `material_pages_ibfk_1` FOREIGN KEY (`material_id`) REFERENCES `teaching_materials` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `plan_levels`
--
ALTER TABLE `plan_levels`
  ADD CONSTRAINT `plan_levels_ibfk_1` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `plan_levels_ibfk_2` FOREIGN KEY (`level_id`) REFERENCES `levels` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reward_assets`
--
ALTER TABLE `reward_assets`
  ADD CONSTRAINT `reward_assets_ibfk_1` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `reward_events`
--
ALTER TABLE `reward_events`
  ADD CONSTRAINT `reward_events_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `reward_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reward_events_ibfk_2` FOREIGN KEY (`reward_asset_id`) REFERENCES `reward_assets` (`id`);

--
-- Constraints for table `reward_sessions`
--
ALTER TABLE `reward_sessions`
  ADD CONSTRAINT `reward_sessions_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscription_payments`
--
ALTER TABLE `subscription_payments`
  ADD CONSTRAINT `subscription_payments_ibfk_1` FOREIGN KEY (`subscription_id`) REFERENCES `teacher_subscriptions` (`id`),
  ADD CONSTRAINT `subscription_payments_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `teacher_level_access`
--
ALTER TABLE `teacher_level_access`
  ADD CONSTRAINT `teacher_level_access_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `teacher_level_access_ibfk_2` FOREIGN KEY (`level_id`) REFERENCES `levels` (`id`),
  ADD CONSTRAINT `teacher_level_access_ibfk_3` FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `teacher_material_access`
--
ALTER TABLE `teacher_material_access`
  ADD CONSTRAINT `fk_tma_material` FOREIGN KEY (`material_id`) REFERENCES `teaching_materials` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tma_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `teacher_subscriptions`
--
ALTER TABLE `teacher_subscriptions`
  ADD CONSTRAINT `teacher_subscriptions_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `teacher_subscriptions_ibfk_2` FOREIGN KEY (`plan_id`) REFERENCES `subscription_plans` (`id`),
  ADD CONSTRAINT `teacher_subscriptions_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `teaching_materials`
--
ALTER TABLE `teaching_materials`
  ADD CONSTRAINT `teaching_materials_ibfk_1` FOREIGN KEY (`level_category_id`) REFERENCES `level_categories` (`id`),
  ADD CONSTRAINT `teaching_materials_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
