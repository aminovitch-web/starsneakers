-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: mysql-starsneakers.alwaysdata.net
-- Generation Time: Dec 17, 2026 at 09:39 AM
-- Server version: 11.8.10-MariaDB
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `starsneakers_database`
--

-- --------------------------------------------------------

--
-- Table structure for table `assess`
--

CREATE TABLE `assess` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `expertise_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assess`
--

INSERT INTO `assess` (`user_id`, `expertise_id`) VALUES
(62, 7),
(62, 8),
(62, 9),
(61, 10),
(61, 11),
(61, 12),
(61, 13),
(61, 14),
(61, 15),
(61, 16),
(61, 17),
(61, 18);

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `product_id` int(10) UNSIGNED DEFAULT NULL,
  `added_at` datetime NOT NULL DEFAULT current_timestamp(),
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `order_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `carts`
--

INSERT INTO `carts` (`id`, `user_id`, `product_id`, `added_at`, `quantity`, `order_id`) VALUES
(5, 62, 20, '2026-12-11 14:09:20', 1, NULL),
(6, 63, 7, '2026-12-11 14:10:48', 1, 1),
(8, 61, 17, '2026-12-14 09:57:21', 1, 2),
(9, 61, 16, '2026-12-14 14:33:38', 1, 3),
(10, 68, 20, '2026-12-14 16:12:57', 1, 4);

-- --------------------------------------------------------

--
-- Table structure for table `certificates`
--

CREATE TABLE `certificates` (
  `id` int(10) UNSIGNED NOT NULL,
  `accepted` tinyint(1) NOT NULL DEFAULT 0,
  `date` datetime NOT NULL DEFAULT current_timestamp(),
  `pdf_path` varchar(255) NOT NULL,
  `certificate_number` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `certificates`
--

INSERT INTO `certificates` (`id`, `accepted`, `date`, `pdf_path`, `certificate_number`) VALUES
(1, 0, '2026-12-07 12:00:25', '../public/certificates/SS-2026-0001.pdf', 'SS-2026-0001'),
(2, 0, '2026-12-07 14:29:03', '../public/certificates/SS-2026-0002.pdf', 'SS-2026-0002'),
(3, 0, '2026-12-07 14:41:33', '../public/certificates/SS-2026-0003.pdf', 'SS-2026-0003'),
(4, 0, '2026-12-07 14:45:33', '../public/certificates/SS-2026-0004.pdf', 'SS-2026-0004'),
(5, 0, '2026-12-09 11:37:19', '../public/certificates/SS-2026-0006.pdf', 'SS-2026-0006'),
(6, 0, '2026-12-11 11:06:17', 'storage/certificates/SS-2026-0008.pdf', 'SS-2026-0008'),
(7, 0, '2026-12-11 11:48:46', 'storage/certificates/SS-2026-0009.pdf', 'SS-2026-0009'),
(8, 0, '2026-12-14 15:53:36', 'storage/certificates/SS-2026-0010.pdf', 'SS-2026-0010'),
(9, 0, '2026-12-14 16:13:42', 'storage/certificates/SS-2026-0011.pdf', 'SS-2026-0011'),
(10, 0, '2026-12-14 16:20:32', 'storage/certificates/SS-2026-0012.pdf', 'SS-2026-0012'),
(11, 0, '2026-12-14 16:35:57', 'storage/certificates/SS-2026-0013.pdf', 'SS-2026-0013'),
(12, 0, '2026-12-14 16:46:12', 'storage/certificates/SS-2026-0014.pdf', 'SS-2026-0014'),
(13, 0, '2026-12-15 09:54:18', 'storage/certificates/SS-2026-0015.pdf', 'SS-2026-0015'),
(14, 0, '2026-12-15 16:33:20', 'storage/certificates/SS-2026-0016.pdf', 'SS-2026-0016'),
(15, 0, '2026-12-15 16:39:18', 'storage/certificates/SS-2026-0017.pdf', 'SS-2026-0017'),
(16, 0, '2026-12-15 16:44:39', 'storage/certificates/SS-2026-0018.pdf', 'SS-2026-0018');

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `id` int(10) UNSIGNED NOT NULL,
  `client_user_id` int(10) UNSIGNED DEFAULT NULL,
  `guest_name` varchar(201) DEFAULT NULL,
  `guest_email` varchar(254) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `status` enum('open','closed') NOT NULL DEFAULT 'open',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `client_user_id`, `guest_name`, `guest_email`, `subject`, `status`, `created_at`, `updated_at`) VALUES
(1, 66, NULL, NULL, 'aide Sneaker', 'closed', '2026-12-14 10:28:21', '2026-12-14 11:01:55'),
(2, 66, NULL, NULL, 'aide sneaker', 'closed', '2026-12-14 11:07:37', '2026-12-14 14:43:58'),
(3, NULL, 'Olivier Louis', 'jimia85@gmail.com', 'Informations sur une paire', 'open', '2026-12-14 15:24:46', '2026-12-14 15:24:46'),
(4, 68, NULL, NULL, 'Ma commande', 'open', '2026-12-14 16:11:40', '2026-12-14 16:35:13'),
(5, 70, NULL, NULL, 'erreur', 'open', '2026-12-14 16:43:15', '2026-12-14 16:43:15'),
(6, NULL, 'clemence bemba', 'anneclemencebemba@gmail.com', 'Certificat d’authenticité', 'open', '2026-12-15 09:12:42', '2026-12-15 10:05:37'),
(7, 70, NULL, NULL, 'aide', 'closed', '2026-12-15 16:27:08', '2026-12-15 16:28:51');

-- --------------------------------------------------------

--
-- Table structure for table `create`
--

CREATE TABLE `create` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expertise`
--

CREATE TABLE `expertise` (
  `id` int(10) UNSIGNED NOT NULL,
  `brand` varchar(100) NOT NULL,
  `model` varchar(150) NOT NULL,
  `size` varchar(20) NOT NULL,
  `description` text NOT NULL,
  `status` enum('pending','in_progress','completed') NOT NULL,
  `result` enum('authentic','not_authentic') DEFAULT NULL,
  `observations` varchar(350) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expertise`
--

INSERT INTO `expertise` (`id`, `brand`, `model`, `size`, `description`, `status`, `result`, `observations`) VALUES
(1, 'nike', 'prototype destroy', '56', 'shaq', 'completed', NULL, NULL),
(2, 'adidas', 'patate', '51', 'C\'est de la patate', 'completed', NULL, NULL),
(3, 'fracas', 'tout', '32', 'bien reçu', 'completed', NULL, NULL),
(4, 'lucifer', 'hell', '32', 'bien reçu', 'completed', NULL, NULL),
(5, 'puma', '454', '46', 'en cours', 'completed', NULL, NULL),
(6, 'flash', 'batman', '45', 'niquel', 'completed', NULL, NULL),
(7, 'Nike', 'proto', '42', 'neuf', 'completed', 'not_authentic', 'fake'),
(8, 'toto', 'popo', '48', 'cool', 'completed', NULL, NULL),
(9, 'zike', 'plouc', '46', 'ouaich', 'completed', 'authentic', 'ok'),
(10, 'Nike', 'Air max', '44', 'occasion', 'completed', 'authentic', 'hum très bonne qualité'),
(11, 'Nike', 'Air Force', '41', 'air force Blanche', 'completed', 'authentic', 'good'),
(12, 'Supra', 'tk society', '47', 'Supra skater', 'completed', 'authentic', 'super'),
(13, 'nike', 'air', '41', 'nike neuf', 'completed', 'authentic', 'NICKEL'),
(14, 'Reebook', 'plat', '42', 'neuf', 'completed', 'authentic', 'ok'),
(15, 'Nike', 'Air force', '42', 'neuf', 'completed', 'authentic', 'Excellent'),
(16, 'Nike', 'air', '42', 'neuf', 'completed', 'authentic', 'parfait condition'),
(17, 'nike', 'air force', '41', 'neuf', 'completed', 'authentic', 'parfait'),
(18, 'Adidas', 'Air', '41', 'NEUF', 'completed', 'authentic', 'ok');

-- --------------------------------------------------------

--
-- Table structure for table `make`
--

CREATE TABLE `make` (
  `expertise_id` int(10) UNSIGNED NOT NULL,
  `certificate_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `make`
--

INSERT INTO `make` (`expertise_id`, `certificate_id`) VALUES
(8, 6),
(9, 7),
(10, 8),
(11, 9),
(12, 10),
(13, 11),
(14, 12),
(15, 13),
(16, 14),
(17, 15),
(18, 16);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `conversation_id` int(10) UNSIGNED NOT NULL,
  `sender_user_id` int(10) UNSIGNED DEFAULT NULL,
  `sender_name` varchar(201) DEFAULT NULL,
  `body` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `read_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `conversation_id`, `sender_user_id`, `sender_name`, `body`, `created_at`, `read_at`) VALUES
(1, 1, 66, NULL, 'je cherche une sneaker frank', '2026-12-14 10:28:21', NULL),
(2, 1, 61, NULL, 't\'en a de la chance mais j\'ai la flemme', '2026-12-14 10:28:57', NULL),
(3, 2, 66, NULL, 'sneaker frank', '2026-12-14 11:07:37', NULL),
(4, 2, 61, NULL, 'il y en a plus de sneakers pour toi', '2026-12-14 11:08:14', NULL),
(5, 2, 61, NULL, 'blalbla', '2026-12-14 11:24:40', NULL),
(6, 2, 61, NULL, 'arrete de me harceler voyou !!!', '2026-12-14 14:43:54', NULL),
(7, 3, NULL, 'Olivier Louis', 'test', '2026-12-14 15:24:46', NULL),
(8, 4, 68, NULL, 'jbjbfjbjfjrzbfjgrzjr', '2026-12-14 16:11:40', NULL),
(9, 4, 61, NULL, 'BWAARG ET OUAA §§§', '2026-12-14 16:35:13', NULL),
(10, 5, 70, NULL, 'test', '2026-12-14 16:43:15', NULL),
(11, 6, NULL, 'clemence bemba', 'ndnsnfjkjkdcjn', '2026-12-15 09:12:42', NULL),
(12, 6, 61, NULL, 'blarg', '2026-12-15 10:05:37', NULL),
(13, 7, 70, NULL, 'aide', '2026-12-15 16:27:08', NULL),
(14, 7, 61, NULL, 'j\'arrive mon enfant j\'ai des bonbons', '2026-12-15 16:28:30', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `order_number` varchar(50) NOT NULL,
  `order_date` datetime NOT NULL DEFAULT current_timestamp(),
  `total_amount` decimal(10,2) UNSIGNED NOT NULL,
  `status` enum('paid','pending') NOT NULL,
  `shipping_address` varchar(255) NOT NULL,
  `tracking_number` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `order_number`, `order_date`, `total_amount`, `status`, `shipping_address`, `tracking_number`) VALUES
(1, 63, 'SS-20261211131104-0CB7C6', '2026-12-11 14:11:04', 89.90, 'pending', 'bagdad', NULL),
(2, 61, 'SS-20261214085737-3DC8EB', '2026-12-14 09:57:30', 109.90, 'pending', '666', NULL),
(3, 61, 'SS-20261214133356-ADD839', '2026-12-14 14:33:55', 99.90, 'pending', '666', NULL),
(4, 68, 'SS-20261214151326-15A073', '2026-12-14 16:13:26', 54.90, 'pending', '14 rue normandie niemen 94310', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `players`
--

CREATE TABLE `players` (
  `id` int(10) UNSIGNED NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `image_pub` varchar(255) NOT NULL,
  `team_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `players`
--

INSERT INTO `players` (`id`, `last_name`, `first_name`, `image`, `image_pub`, `team_id`) VALUES
(1, 'Wembanyama', 'Victor', 'images/players/victor-wembanyama.webp', 'images/pubplayer\\victor-wembanyama.webp', 1),
(2, 'Parker', 'Tony', 'images/players/tony-parker.webp', 'images\\pubplayer\\tony-parker.webp', 1),
(3, 'Diaw', 'Boris', 'images/players/boris-diaw.webp', 'images\\pubplayer\\boris-diaw.webp', 1),
(4, 'Gobert', 'Rudy', 'images/players/rudy-gobert.webp', 'images\\pubplayer\\rudy-gobert.webp', 2),
(5, 'Noah', 'Joakim', 'images/players/joakim-noah.webp', 'images\\pubplayer\\joakim-noah.webp', 3),
(6, 'Batum', 'Nicolas', 'images/players/nicolas-batum.webp', 'images\\pubplayer\\nicolas-batum.webp', 4),
(7, 'Fournier', 'Evan', 'images/players/evan-fournier.webp', 'images\\pubplayer\\evan-fournier.webp', 5),
(8, 'Pietrus', 'Mickael', 'images/players/8a109085e6e36232dcce7fbe9ec042d9.jpg', 'images\\pubplayer\\mickael-pietrus.webp', 6),
(9, 'Turiaf', 'Ronny', 'images/players/ronny-turiaf.webp', 'images\\pubplayer\\ronny-turiaf.webp', 7),
(10, 'Mahinmi', 'Ian', 'images/players/ian-mahinmi.webp', 'images\\pubplayer\\ian-mahinmi.webp', 8),
(11, 'Beaubois', 'Rodrigue', 'images/players/dfae3d4862c55ef3ec5d88b5c3239cfb.png', 'images\\pubplayer\\rodrigue-beaubois.webp', 9),
(12, 'Luwawu-Cabarrot', 'Timothe', 'images/players/timothe-luwawu-cabarrot.webp', 'images\\pubplayer\\timothe-luwawu-cabarrot.webp', 10),
(13, 'Ntilikina', 'Frank', 'images/players/frank-ntilikina.webp', 'images\\pubplayer\\frank-ntilikina.webp', 11),
(14, 'Hayes', 'Killian', 'images/players/killian-hayes.webp', 'images\\pubplayer\\killian-hayes.webp', 12),
(15, 'Coulibaly', 'Bilal', 'images/players/bilal-coulibaly.webp', 'images\\pubplayer\\bilal-coulibaly.webp', 13),
(16, 'Sarr', 'Alexandre', 'images/players/alexandre-sarr.webp', 'images\\pubplayer\\alexandre-sarr.webp', 13),
(17, 'Dieng', 'Ousmane', 'images/players/ousmane-dieng.webp', 'images\\pubplayer\\ousmane-dieng.webp', 14),
(18, 'Maledon', 'Theo', 'images/players/theo-maledon.webp', 'images\\pubplayer\\theo-maledon.webp', 14),
(19, 'Ajinca', 'Alexis', 'images/players/alexis-ajinca.webp', 'images\\pubplayer\\alexis-ajinca.webp', 15),
(20, 'Diabate', 'Moussa', 'images/players/moussa-diabate.webp', 'images\\pubplayer\\moussa-diabate.webp', 16),
(21, 'Bolo', 'Basil', 'images/players/eeded0fdc771908e3e6d910f11e4dfc2.png', 'images/pubplayer/6b2352c23c510852e2766e7c863c3ce4.png', 2);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `size` varchar(20) NOT NULL,
  `color` varchar(80) NOT NULL,
  `brand` varchar(100) NOT NULL,
  `condition` enum('excellent','good','used') NOT NULL,
  `price` decimal(10,2) UNSIGNED NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `player_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `size`, `color`, `brand`, `condition`, `price`, `image`, `stock`, `description`, `created_at`, `is_active`, `player_id`) VALUES
(2, 'Basket concept - Victor Wembanyama', '47', 'Noir, vert et argent', 'Nike', 'excellent', 129.90, 'images/sneakers/victor-wembanyama.webp', 2, 'Modèle de démonstration noir et vert, inspiré par le visuel du joueur.', '2026-12-09 10:30:55', 1, 1),
(3, 'Basket concept - Tony Parker', '44', 'Blanc et noir', 'TP9', 'excellent', 99.90, 'images/sneakers/tony-parker.webp', 1, 'Modèle de démonstration blanc et noir avec marquage TP9 visible sur le visuel.', '2026-12-09 10:30:55', 1, 2),
(4, 'Basket concept - Boris Diaw', '45', 'Noir, blanc et argent', 'Nike', 'good', 84.90, 'images/sneakers/boris-diaw.webp', 1, 'Modèle de démonstration noir et argent, avec détails blancs.', '2026-12-09 10:30:55', 1, 3),
(5, 'Basket concept - Rudy Gobert', '48', 'Blanc, jaune et vert', 'Nike', 'excellent', 119.90, 'images/sneakers/rudy-gobert.webp', 2, 'Modèle de démonstration blanc avec détails jaunes et verts.', '2026-12-09 10:30:55', 1, 4),
(6, 'Basket concept - Joakim Noah', '46', 'Rouge et blanc', 'Le Coq Sportif', 'good', 79.90, 'images/sneakers/joakim-noah.webp', 1, 'Modèle de démonstration rouge et blanc avec logo visible sur le visuel.', '2026-12-09 10:30:55', 1, 5),
(7, 'Basket concept - Nicolas Batum', '45', 'Bleu et blanc', 'Star Sneakers', 'excellent', 89.90, 'images/sneakers/nicolas-batum.webp', 0, 'Modèle de démonstration de basketball, coloris bleu et blanc.', '2026-12-09 10:30:55', 1, 6),
(8, 'Basket concept - Evan Fournier', '44', 'Bleu, blanc et orange', 'Star Sneakers', 'good', 74.90, 'images/sneakers/evan-fournier.webp', 1, 'Modèle de démonstration de basketball, coloris bleu avec accents orange.', '2026-12-09 10:30:55', 1, 7),
(9, 'Basket concept - Mickael Pietrus', '45', 'Jaune et bleu', 'Star Sneakers', 'used', 59.90, 'images/sneakers/mickael-pietrus.webp', 1, 'Modèle de démonstration de basketball, coloris jaune et bleu.', '2026-12-09 10:30:55', 1, 8),
(10, 'Basket concept - Ronny Turiaf', '46', 'Violet et or', 'Star Sneakers', 'good', 69.90, 'images/sneakers/ronny-turiaf.webp', 1, 'Modèle de démonstration de basketball, coloris violet et or.', '2026-12-09 10:30:55', 1, 9),
(11, 'Basket concept - Ian Mahinmi', '46', 'Bleu marine et jaune', 'Star Sneakers', 'excellent', 89.90, 'images/sneakers/ian-mahinmi.webp', 1, 'Modèle de démonstration de basketball, coloris bleu marine et jaune.', '2026-12-09 10:30:55', 1, 10),
(12, 'Basket concept - Rodrigue Beaubois', '44', 'Bleu et blanc', 'Star Sneakers', 'good', 74.90, 'images/sneakers/rodrigue-beaubois.webp', 1, 'Modèle de démonstration de basketball, coloris bleu et blanc.', '2026-12-09 10:30:55', 1, 11),
(13, 'Basket concept - Timothe Luwawu-Cabarrot', '45', 'Noir et blanc', 'Star Sneakers', 'excellent', 89.90, 'images/sneakers/timothe-luwawu-cabarrot.webp', 1, 'Modèle de démonstration de basketball, coloris noir et blanc.', '2026-12-09 10:30:55', 1, 12),
(14, 'Basket concept - Frank Ntilikina', '44', 'Bleu, orange et blanc', 'Star Sneakers', 'good', 79.90, 'images/sneakers/frank-ntilikina.webp', 1, 'Modèle de démonstration de basketball, coloris bleu avec détails orange.', '2026-12-09 10:30:55', 1, 13),
(15, 'Basket concept - Killian Hayes', '44', 'Rouge, bleu et blanc', 'Star Sneakers', 'excellent', 89.90, 'images/sneakers/killian-hayes.webp', 1, 'Modèle de démonstration de basketball, coloris rouge, bleu et blanc.', '2026-12-09 10:30:55', 1, 14),
(16, 'Basket concept - Bilal Coulibaly', '45', 'Pastel multicolore et blanc', 'Star Sneakers', 'excellent', 99.90, 'images/sneakers/bilal-coulibaly.webp', 0, 'Modèle de démonstration aux tons pastel multicolores.', '2026-12-09 10:30:55', 1, 15),
(17, 'Basket concept - Alexandre Sarr', '47', 'Rose et noir', 'Decathlon', 'excellent', 109.90, 'images/sneakers/alexandre-sarr.webp', 0, 'Modèle de démonstration rose et noir avec logo visible sur le visuel.', '2026-12-09 10:30:55', 1, 16),
(18, 'Basket concept - Ousmane Dieng', '46', 'Bleu et orange', 'Star Sneakers', 'good', 99.90, 'images/sneakers/ousmane-dieng.webp', 1, 'Modèle de démonstration de basketball, coloris blue and orange', '2026-12-09 10:30:55', 1, 17),
(19, 'Basket concept - Theo Maledon', '44', 'Bleu, blanc et rouge', 'Star Sneakers', 'good', 74.90, 'images/sneakers/theo-maledon.webp', 1, 'Modèle de démonstration de basketball, coloris bleu, blanc et rouge.', '2026-12-09 10:30:55', 1, 18),
(20, 'Basket concept - Alexis Ajinca', '47', 'Bleu et blanc', 'Star Sneakers', 'used', 54.90, 'images/sneakers/alexis-ajinca.webp', 0, 'Modèle de démonstration de basketball, coloris bleu et blanc.', '2026-12-09 10:30:55', 1, 19),
(21, 'Basket concept - Moussa Diabate', '46', 'Vert et blanc', 'Star Sneakers', 'excellent', 89.90, 'images/sneakers/moussa-diabate.webp', 1, 'Modèle de démonstration de basketball, coloris vert et blanc.', '2026-12-09 10:30:55', 1, 20),
(33, 'raptor', '49', 'Black green', 'endgame', 'excellent', 2000.00, 'images/sneakers/08fe27032bb6adab1ca392f68fc868b2.png', 1, 'Il sont revenue d\'entre les morts, les dinosaures sont de retours !!', '2026-12-11 16:01:56', 1, 21);

-- --------------------------------------------------------

--
-- Table structure for table `request`
--

CREATE TABLE `request` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `expertise_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `request`
--

INSERT INTO `request` (`user_id`, `expertise_id`) VALUES
(50, 7),
(61, 8),
(63, 9),
(70, 10),
(70, 11),
(70, 12),
(70, 13),
(70, 14),
(70, 15),
(70, 16),
(70, 17),
(70, 18);

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `comment` text NOT NULL,
  `rating` tinyint(3) UNSIGNED DEFAULT NULL,
  `date` datetime NOT NULL DEFAULT current_timestamp(),
  `order_id` int(10) UNSIGNED DEFAULT NULL
) ;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `comment`, `rating`, `date`, `order_id`) VALUES
(1, 'cool', 5, '2026-12-11 14:13:01', 1),
(2, 'super chaussure', 5, '2026-12-14 09:57:52', 2),
(3, 'meilleur site pour avoir des sneakers dédicaces !', 5, '2026-12-14 16:14:21', 4);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` enum('content_creator','expert','admin','client') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`) VALUES
(5, 'content_creator'),
(4, 'expert'),
(2, 'admin'),
(3, 'client');

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teams`
--

INSERT INTO `teams` (`id`, `name`, `image`) VALUES
(1, 'San Antonio Spurs', 'images/teams/san-antonio-spurs.png'),
(2, 'Utah Jazz', 'images/teams/utah-jazz.png'),
(3, 'Chicago Bulls', 'images/teams/chicago-bulls.png'),
(4, 'Portland Trail Blazers', 'images/teams/portland-trail-blazers.png'),
(5, 'Orlando Magic', 'images/teams/orlando-magic.png'),
(6, 'Golden State Warriors', 'images/teams/golden-state-warriors.png'),
(7, 'Los Angeles Lakers', 'images/teams/los-angeles-lakers.png'),
(8, 'Indiana Pacers', 'images/teams/indiana-pacers.png'),
(9, 'Dallas Mavericks', 'images/teams/dallas-mavericks.png'),
(10, 'Brooklyn Nets', 'images/teams/brooklyn-nets.png'),
(11, 'New York Knicks', 'images/teams/new-york-knicks.png'),
(12, 'Detroit Pistons', 'images/teams/detroit-pistons.png'),
(13, 'Washington Wizards', 'images/teams/washington-wizards.png'),
(14, 'Oklahoma City Thunder', 'images/teams/oklahoma-city-thunder.png'),
(15, 'New Orleans Pelicans', 'images/teams/new-orleans-pelicans.png'),
(16, 'Charlotte Hornets', 'images/teams/charlotte-hornets.png');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `phone_number` varchar(30) DEFAULT NULL,
  `email` varchar(254) NOT NULL,
  `email_verification_date` datetime DEFAULT NULL,
  `verification_token` varchar(255) DEFAULT NULL,
  `token_expiration` datetime DEFAULT NULL,
  `role_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `last_name`, `first_name`, `address`, `password`, `phone_number`, `email`, `email_verification_date`, `verification_token`, `token_expiration`, `role_id`) VALUES
(50, 'sam', 'amine', NULL, '$2y$10$0qr.Z2I2ym0d4pmesJl9aedxxsC8XioHDNOXGNa4AololFEUwTLcq', NULL, 'amineossif75017@gmail.co', '2026-12-09 13:31:11', NULL, NULL, 3),
(51, 'olivier', 'fabien', '4 rue maurice bouchor', '$2y$10$SVu/gFQsdOogKIs1CDSzWOm7NzLai/CfvdaPtNKq3VHj3iIuWhiRa', '0629790228', 'fab.olivier@hotmail.fr', '2026-12-09 13:37:59', NULL, NULL, 4),
(61, 'dan', 'jimia', NULL, '$2y$10$UPOmg9WcnQZ4xZccENVQn.ahvgn5F9.3pEIvY8pVtuHhh9s7UkPvu', NULL, 'jimia85@gmail.com', '2026-12-09 15:04:44', NULL, NULL, 4),
(62, 'Test', 'Expert', NULL, '$2y$10$waqP8Zwg7/JuSNNI9dqdX.4Lb9Wv25CHhgmBiXLhTLWpe.MLztLta', NULL, 'expert.66b70af68f@example.test', '2026-12-11 10:04:19', NULL, NULL, 4),
(63, 'paul', 'popo', NULL, '$2y$10$WcxRA691lV3o6hHZOXkp2.Rf.y2SfXE1fLbcXSMDgFZkVHjcaSGqa', NULL, 'lkzfebs@mail123.tech', '2026-12-11 10:47:48', NULL, NULL, 3),
(64, 'Test', 'Content Creator', NULL, '$2y$10$TjEbmjI1b63YD1o7GbD0/O894T9eiwl2QgFtABGWZWjBK4.Twzvw.', NULL, 'content-creator.test.abf817d0fd@example.test', '2026-12-14 08:38:22', NULL, NULL, 5),
(65, 'Test', 'Expert', NULL, '$2y$10$5LmYxvnGWa4NgARP1dqjyuUBtXLdSooRxESkh2Gun9wzZzbuU38Fe', NULL, 'expert.test.abf817d0fd@example.test', '2026-12-14 08:38:22', NULL, NULL, 4),
(66, 'ossif', 'amine', NULL, '$2y$10$0AQF1GDG8vx3cqIIWaJ5CugXrRUaN91PonM7rVWmYX/YMOTl9vp4u', NULL, 'amineossif75017@gmail.com', '2026-12-14 09:23:11', NULL, NULL, 3),
(68, 'bemba', 'clemence', NULL, '$2y$10$2SwBHGAdl7WP/lJNDkbWD.wSW629CmRF2FIw.1lrWrDYEQckNYYmm', NULL, 'anneclemencebemba@gmail.com', '2026-12-14 15:10:13', NULL, NULL, 3),
(69, 'proto', 'robot', NULL, '$2y$10$Tn3h0s/HsVtOwbH4xolbMOGEcRymV9iTY.rCe9HvB3/Y.qXPy667m', NULL, 'hakodif927@gogoanim.com', '2026-12-14 14:01:55', NULL, NULL, 3),
(70, 'ossif', 'amine', NULL, '$2y$10$GsDm8Xf85knzWgxeqdJLIO2rShujV5wn61wq4YrRurjOMd8muT8LC', NULL, 'amineparis97x@gmail.com', '2026-12-14 14:51:40', NULL, NULL, 3);

-- --------------------------------------------------------

--
-- Table structure for table `wishlists`
--

CREATE TABLE `wishlists` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `added_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `wishlists`
--

INSERT INTO `wishlists` (`user_id`, `product_id`, `added_at`) VALUES
(61, 21, '2026-12-15 16:23:09'),
(61, 33, '2026-12-15 16:32:21'),
(65, 14, '2026-12-14 09:44:13'),
(66, 17, '2026-12-14 10:35:17'),
(70, 19, '2026-12-15 16:53:50'),
(70, 21, '2026-12-15 16:53:43');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assess`
--
ALTER TABLE `assess`
  ADD PRIMARY KEY (`user_id`,`expertise_id`),
  ADD KEY `expertise_id` (`expertise_id`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_carts_user_open` (`user_id`,`order_id`),
  ADD KEY `idx_carts_product` (`product_id`),
  ADD KEY `fk_carts_order` (`order_id`);

--
-- Indexes for table `certificates`
--
ALTER TABLE `certificates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `certificate_number` (`certificate_number`);

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conversations_client_updated` (`client_user_id`,`updated_at`),
  ADD KEY `idx_conversations_status_updated` (`status`,`updated_at`),
  ADD KEY `idx_conversations_guest_email` (`guest_email`);

--
-- Indexes for table `create`
--
ALTER TABLE `create`
  ADD PRIMARY KEY (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `expertise`
--
ALTER TABLE `expertise`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `make`
--
ALTER TABLE `make`
  ADD PRIMARY KEY (`expertise_id`,`certificate_id`),
  ADD KEY `certificate_id` (`certificate_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_messages_conversation_date` (`conversation_id`,`created_at`),
  ADD KEY `idx_messages_sender` (`sender_user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_orders_user_date` (`user_id`,`order_date`);

--
-- Indexes for table `players`
--
ALTER TABLE `players`
  ADD PRIMARY KEY (`id`),
  ADD KEY `team_id` (`team_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `player_id` (`player_id`);

--
-- Indexes for table `request`
--
ALTER TABLE `request`
  ADD PRIMARY KEY (`user_id`,`expertise_id`),
  ADD KEY `expertise_id` (`expertise_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`);

--
-- Indexes for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD PRIMARY KEY (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `certificates`
--
ALTER TABLE `certificates`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `expertise`
--
ALTER TABLE `expertise`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `players`
--
ALTER TABLE `players`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assess`
--
ALTER TABLE `assess`
  ADD CONSTRAINT `assess_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `assess_ibfk_2` FOREIGN KEY (`expertise_id`) REFERENCES `expertise` (`id`);

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `fk_carts_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_carts_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_carts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `fk_conversations_client` FOREIGN KEY (`client_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `create`
--
ALTER TABLE `create`
  ADD CONSTRAINT `create_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `create_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `make`
--
ALTER TABLE `make`
  ADD CONSTRAINT `make_ibfk_1` FOREIGN KEY (`expertise_id`) REFERENCES `expertise` (`id`),
  ADD CONSTRAINT `make_ibfk_2` FOREIGN KEY (`certificate_id`) REFERENCES `certificates` (`id`);

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_messages_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `players`
--
ALTER TABLE `players`
  ADD CONSTRAINT `players_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`);

--
-- Constraints for table `request`
--
ALTER TABLE `request`
  ADD CONSTRAINT `request_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `request_ibfk_2` FOREIGN KEY (`expertise_id`) REFERENCES `expertise` (`id`);

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD CONSTRAINT `wishlists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlists_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
