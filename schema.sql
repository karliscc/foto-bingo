-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 21, 2026 at 11:32 PM
-- Server version: 10.6.23-MariaDB-0ubuntu0.22.04.1
-- PHP Version: 8.4.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `karki_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `bingo_games`
--

CREATE TABLE `bingo_games` (
  `id` int(11) NOT NULL,
  `game_hash` varchar(16) NOT NULL,
  `title` varchar(255) NOT NULL,
  `ai_location` varchar(255) DEFAULT NULL,
  `ai_theme` varchar(255) DEFAULT NULL,
  `ai_mood` varchar(100) DEFAULT NULL,
  `ai_season` varchar(50) DEFAULT NULL,
  `ai_audience` varchar(100) DEFAULT NULL,
  `ai_notes` text DEFAULT NULL,
  `status` enum('draft','active','finished') DEFAULT 'draft',
  `voting_open` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bingo_photos`
--

CREATE TABLE `bingo_photos` (
  `id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `user_hash` varchar(64) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `thumb_path` varchar(255) NOT NULL,
  `votes_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bingo_tasks`
--

CREATE TABLE `bingo_tasks` (
  `id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bingo_votes`
--

CREATE TABLE `bingo_votes` (
  `id` int(11) NOT NULL,
  `game_id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `voter_hash` varchar(64) NOT NULL,
  `photo_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bingo_games`
--
ALTER TABLE `bingo_games`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_game_hash` (`game_hash`);

--
-- Indexes for table `bingo_photos`
--
ALTER TABLE `bingo_photos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_task` (`game_id`,`task_id`,`user_hash`),
  ADD KEY `task_id` (`task_id`);

--
-- Indexes for table `bingo_tasks`
--
ALTER TABLE `bingo_tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `game_id` (`game_id`);

--
-- Indexes for table `bingo_votes`
--
ALTER TABLE `bingo_votes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_vote` (`game_id`,`task_id`,`voter_hash`),
  ADD KEY `task_id` (`task_id`),
  ADD KEY `photo_id` (`photo_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bingo_games`
--
ALTER TABLE `bingo_games`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bingo_photos`
--
ALTER TABLE `bingo_photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bingo_tasks`
--
ALTER TABLE `bingo_tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bingo_votes`
--
ALTER TABLE `bingo_votes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bingo_photos`
--
ALTER TABLE `bingo_photos`
  ADD CONSTRAINT `bingo_photos_ibfk_1` FOREIGN KEY (`game_id`) REFERENCES `bingo_games` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bingo_photos_ibfk_2` FOREIGN KEY (`task_id`) REFERENCES `bingo_tasks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bingo_tasks`
--
ALTER TABLE `bingo_tasks`
  ADD CONSTRAINT `bingo_tasks_ibfk_1` FOREIGN KEY (`game_id`) REFERENCES `bingo_games` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bingo_votes`
--
ALTER TABLE `bingo_votes`
  ADD CONSTRAINT `bingo_votes_ibfk_1` FOREIGN KEY (`game_id`) REFERENCES `bingo_games` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bingo_votes_ibfk_2` FOREIGN KEY (`task_id`) REFERENCES `bingo_tasks` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bingo_votes_ibfk_3` FOREIGN KEY (`photo_id`) REFERENCES `bingo_photos` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
