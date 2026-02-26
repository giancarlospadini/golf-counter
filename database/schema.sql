-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: m-10.th.seeweb.it
-- Creato il: Feb 19, 2026 alle 16:33
-- Versione del server: 5.7.30
-- Versione PHP: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `waitless90172`
--

-- --------------------------------------------------------

--
-- Struttura della tabella `course_holes`
--

CREATE TABLE `course_holes` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `hole_number` int(11) NOT NULL,
  `par` int(11) NOT NULL,
  `yards` int(11) DEFAULT NULL,
  `meters` int(11) DEFAULT NULL,
  `handicap_index` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Struttura della tabella `course_photos`
--

CREATE TABLE `course_photos` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `photo_url` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `caption` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_primary` tinyint(1) DEFAULT '0',
  `display_order` int(11) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struttura della tabella `course_reviews`
--

CREATE TABLE `course_reviews` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `user_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rating` int(11) NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struttura della tabella `games`
--

CREATE TABLE `games` (
  `id` varchar(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `holes` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `status` enum('waiting','active','completed') DEFAULT 'waiting',
  `course_id` int(11) DEFAULT NULL,
  `course_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Struttura della tabella `golf_courses`
--

CREATE TABLE `golf_courses` (
  `id` int(11) NOT NULL,
  `external_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `photo_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` mediumtext COLLATE utf8mb4_unicode_ci,
  `facilities` mediumtext COLLATE utf8mb4_unicode_ci,
  `rating` decimal(3,2) DEFAULT NULL,
  `green_fee_min` decimal(10,2) DEFAULT NULL,
  `green_fee_max` decimal(10,2) DEFAULT NULL,
  `opening_hours` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_holes` tinyint(4) DEFAULT '18',
  `data_source` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'OSM',
  `data_quality_score` tinyint(4) DEFAULT NULL,
  `osm_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struttura della tabella `golf_holes`
--

CREATE TABLE `golf_holes` (
  `id` int(11) NOT NULL,
  `tee_id` int(11) NOT NULL,
  `hole_number` tinyint(4) NOT NULL,
  `par` tinyint(4) NOT NULL,
  `yards` int(11) DEFAULT NULL,
  `meters` int(11) DEFAULT NULL,
  `handicap` tinyint(4) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Struttura della tabella `golf_tees`
--

CREATE TABLE `golf_tees` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `tee_name` varchar(100) DEFAULT NULL,
  `tee_color` varchar(50) DEFAULT NULL,
  `slope_rating` decimal(4,1) DEFAULT NULL,
  `course_rating` decimal(4,1) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Struttura della tabella `players`
--

CREATE TABLE `players` (
  `id` int(11) NOT NULL,
  `game_id` varchar(36) NOT NULL,
  `name` varchar(255) NOT NULL,
  `position` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Struttura della tabella `scores`
--

CREATE TABLE `scores` (
  `id` int(11) NOT NULL,
  `game_id` varchar(36) NOT NULL,
  `player_id` int(11) NOT NULL,
  `hole_number` int(11) NOT NULL,
  `strokes` int(11) NOT NULL DEFAULT '0',
  `is_completed` tinyint(1) DEFAULT '0',
  `recorded_by` int(11) DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `hole_par` int(11) DEFAULT NULL,
  `hole_yards` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Indici per le tabelle scaricate
--

--
-- Indici per le tabelle `course_holes`
--
ALTER TABLE `course_holes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_course_hole` (`course_id`,`hole_number`),
  ADD KEY `idx_course_hole` (`course_id`,`hole_number`);

--
-- Indici per le tabelle `course_photos`
--
ALTER TABLE `course_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_photos_course` (`course_id`);

--
-- Indici per le tabelle `course_reviews`
--
ALTER TABLE `course_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reviews_course` (`course_id`);

--
-- Indici per le tabelle `games`
--
ALTER TABLE `games`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_games_id` (`id`);

--
-- Indici per le tabelle `golf_courses`
--
ALTER TABLE `golf_courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `external_id` (`external_id`),
  ADD KEY `idx_country` (`country`),
  ADD KEY `idx_state` (`state`),
  ADD KEY `idx_city` (`city`),
  ADD KEY `idx_location` (`latitude`,`longitude`),
  ADD KEY `idx_external_id` (`external_id`),
  ADD KEY `idx_course_rating` (`rating`),
  ADD KEY `idx_data_source` (`data_source`),
  ADD KEY `idx_osm_id` (`osm_id`),
  ADD KEY `idx_quality_score` (`data_quality_score`);

--
-- Indici per le tabelle `golf_holes`
--
ALTER TABLE `golf_holes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_hole` (`tee_id`,`hole_number`),
  ADD KEY `idx_tee` (`tee_id`);

--
-- Indici per le tabelle `golf_tees`
--
ALTER TABLE `golf_tees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_course` (`course_id`);

--
-- Indici per le tabelle `players`
--
ALTER TABLE `players`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_game_position` (`game_id`,`position`),
  ADD KEY `idx_players_game` (`game_id`);

--
-- Indici per le tabelle `scores`
--
ALTER TABLE `scores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_player_hole` (`game_id`,`player_id`,`hole_number`),
  ADD KEY `recorded_by` (`recorded_by`),
  ADD KEY `idx_scores_game` (`game_id`),
  ADD KEY `idx_scores_player` (`player_id`);

--
-- AUTO_INCREMENT per le tabelle scaricate
--

--
-- AUTO_INCREMENT per la tabella `course_holes`
--
ALTER TABLE `course_holes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT per la tabella `course_photos`
--
ALTER TABLE `course_photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT per la tabella `course_reviews`
--
ALTER TABLE `course_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT per la tabella `golf_courses`
--
ALTER TABLE `golf_courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT per la tabella `golf_holes`
--
ALTER TABLE `golf_holes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT per la tabella `golf_tees`
--
ALTER TABLE `golf_tees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT per la tabella `players`
--
ALTER TABLE `players`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT per la tabella `scores`
--
ALTER TABLE `scores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Limiti per le tabelle scaricate
--

--
-- Limiti per la tabella `course_holes`
--
ALTER TABLE `course_holes`
  ADD CONSTRAINT `course_holes_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `golf_courses` (`id`) ON DELETE CASCADE;

--
-- Limiti per la tabella `course_photos`
--
ALTER TABLE `course_photos`
  ADD CONSTRAINT `course_photos_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `golf_courses` (`id`) ON DELETE CASCADE;

--
-- Limiti per la tabella `course_reviews`
--
ALTER TABLE `course_reviews`
  ADD CONSTRAINT `course_reviews_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `golf_courses` (`id`) ON DELETE CASCADE;

--
-- Limiti per la tabella `golf_holes`
--
ALTER TABLE `golf_holes`
  ADD CONSTRAINT `golf_holes_ibfk_1` FOREIGN KEY (`tee_id`) REFERENCES `golf_tees` (`id`) ON DELETE CASCADE;

--
-- Limiti per la tabella `golf_tees`
--
ALTER TABLE `golf_tees`
  ADD CONSTRAINT `golf_tees_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `golf_courses` (`id`) ON DELETE CASCADE;

--
-- Limiti per la tabella `players`
--
ALTER TABLE `players`
  ADD CONSTRAINT `players_ibfk_1` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE;

--
-- Limiti per la tabella `scores`
--
ALTER TABLE `scores`
  ADD CONSTRAINT `scores_ibfk_1` FOREIGN KEY (`game_id`) REFERENCES `games` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `scores_ibfk_2` FOREIGN KEY (`player_id`) REFERENCES `players` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `scores_ibfk_3` FOREIGN KEY (`recorded_by`) REFERENCES `players` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
