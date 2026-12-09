-- PuestoPay full database: structure + demo users + sample data.
-- Creates the database puestopay_db for you. Run it from the SQL tab or the Import tab.
-- (On the live server, where you cannot create databases, delete the CREATE DATABASE and USE lines below
--  and import into the database you were given.)
-- Safe to import twice (tables are dropped and rebuilt). SAMPLE DATA ONLY.
-- Demo login password for every account: demo1234 (stored as a bcrypt hash)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;
START TRANSACTION;

DROP TABLE IF EXISTS `collectors`;
CREATE TABLE `collectors` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `contact_number` varchar(20) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `stall_id` int(10) UNSIGNED NOT NULL,
  `collector_id` int(10) UNSIGNED NOT NULL,
  `payment_date` date NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stalls`
--

DROP TABLE IF EXISTS `stalls`;
CREATE TABLE `stalls` (
  `id` int(10) UNSIGNED NOT NULL,
  `stall_number` varchar(20) NOT NULL,
  `vendor_name` varchar(100) NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `collector_id` int(10) UNSIGNED DEFAULT NULL,
  `start_date` date NOT NULL DEFAULT curdate(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('collector','supervisor') NOT NULL DEFAULT 'collector',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `collectors`
--
ALTER TABLE `collectors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_collectors_user_id` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_payments_stall_date` (`stall_id`,`payment_date`),
  ADD KEY `idx_payments_collector_date` (`collector_id`,`payment_date`),
  ADD KEY `idx_payments_date` (`payment_date`);

--
-- Indexes for table `stalls`
--
ALTER TABLE `stalls`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_stalls_stall_number` (`stall_number`),
  ADD KEY `idx_stalls_collector_id` (`collector_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_users_username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `collectors`
--
ALTER TABLE `collectors`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stalls`
--
ALTER TABLE `stalls`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `collectors`
--
ALTER TABLE `collectors`
  ADD CONSTRAINT `fk_collectors_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_collector` FOREIGN KEY (`collector_id`) REFERENCES `collectors` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_stall` FOREIGN KEY (`stall_id`) REFERENCES `stalls` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `stalls`
--
ALTER TABLE `stalls`
  ADD CONSTRAINT `fk_stalls_collector` FOREIGN KEY (`collector_id`) REFERENCES `collectors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- Users
INSERT INTO `users` (`id`,`username`,`password_hash`,`role`) VALUES
(1,'supervisor','$2b$12$CcQI5k68C505D8A85av9m.P8r01qiel/H0lbyNxL/OEoGdfmh..y2','supervisor'),
(2,'collector1','$2b$12$CcQI5k68C505D8A85av9m.P8r01qiel/H0lbyNxL/OEoGdfmh..y2','collector'),
(3,'collector2','$2b$12$CcQI5k68C505D8A85av9m.P8r01qiel/H0lbyNxL/OEoGdfmh..y2','collector'),
(4,'collector3','$2b$12$CcQI5k68C505D8A85av9m.P8r01qiel/H0lbyNxL/OEoGdfmh..y2','collector');

-- Collectors
INSERT INTO `collectors` (`id`,`user_id`,`full_name`,`contact_number`) VALUES
(1,2,'Maria Santos','0917-123-4567'),
(2,3,'Jose Reyes','0918-765-4321'),
(3,4,'Ana Dela Cruz','0929-555-0183');

-- Stalls (start 9 days ago so arrears appear)
INSERT INTO `stalls` (`id`,`stall_number`,`vendor_name`,`daily_rate`,`collector_id`,`start_date`) VALUES
(1,'A-01','Aling Nena (Vegetables)',50.00,1,DATE_SUB(CURDATE(),INTERVAL 9 DAY)),
(2,'A-02','Mang Tonyo (Fish)',80.00,1,DATE_SUB(CURDATE(),INTERVAL 9 DAY)),
(3,'A-03','Ate Lita (Fruits)',60.00,1,DATE_SUB(CURDATE(),INTERVAL 9 DAY)),
(4,'A-04','Kuya Rey (Dried Fish)',70.00,1,DATE_SUB(CURDATE(),INTERVAL 9 DAY)),
(5,'B-01','Lola Pacing (Rice)',60.00,2,DATE_SUB(CURDATE(),INTERVAL 9 DAY)),
(6,'B-02','Kuya Ben (Meat)',100.00,2,DATE_SUB(CURDATE(),INTERVAL 9 DAY)),
(7,'B-03','Ate Mila (Poultry)',90.00,2,DATE_SUB(CURDATE(),INTERVAL 9 DAY)),
(8,'B-04','Mang Pedro (Eggs)',40.00,2,DATE_SUB(CURDATE(),INTERVAL 9 DAY)),
(9,'C-01','Aling Rosa (Spices)',45.00,3,DATE_SUB(CURDATE(),INTERVAL 9 DAY)),
(10,'C-02','Tita Baby (Snacks)',35.00,3,DATE_SUB(CURDATE(),INTERVAL 9 DAY)),
(11,'C-03','Kuya Jun (Vegetables)',50.00,3,DATE_SUB(CURDATE(),INTERVAL 9 DAY)),
(12,'C-04','Ate Grace (Fabrics)',55.00,NULL,DATE_SUB(CURDATE(),INTERVAL 9 DAY));

-- Payments (unique per stall + day)
INSERT INTO `payments` (`stall_id`,`collector_id`,`payment_date`,`amount`) VALUES
(1,1,DATE_SUB(CURDATE(),INTERVAL 0 DAY),50.00),
(1,1,DATE_SUB(CURDATE(),INTERVAL 1 DAY),50.00),
(1,1,DATE_SUB(CURDATE(),INTERVAL 2 DAY),50.00),
(1,1,DATE_SUB(CURDATE(),INTERVAL 3 DAY),50.00),
(1,1,DATE_SUB(CURDATE(),INTERVAL 4 DAY),50.00),
(1,1,DATE_SUB(CURDATE(),INTERVAL 5 DAY),50.00),
(1,1,DATE_SUB(CURDATE(),INTERVAL 6 DAY),50.00),
(1,1,DATE_SUB(CURDATE(),INTERVAL 7 DAY),50.00),
(1,1,DATE_SUB(CURDATE(),INTERVAL 8 DAY),50.00),
(1,1,DATE_SUB(CURDATE(),INTERVAL 9 DAY),50.00),
(2,1,DATE_SUB(CURDATE(),INTERVAL 1 DAY),80.00),
(2,1,DATE_SUB(CURDATE(),INTERVAL 2 DAY),80.00),
(2,1,DATE_SUB(CURDATE(),INTERVAL 4 DAY),80.00),
(2,1,DATE_SUB(CURDATE(),INTERVAL 5 DAY),80.00),
(2,1,DATE_SUB(CURDATE(),INTERVAL 6 DAY),80.00),
(2,1,DATE_SUB(CURDATE(),INTERVAL 7 DAY),80.00),
(2,1,DATE_SUB(CURDATE(),INTERVAL 8 DAY),80.00),
(2,1,DATE_SUB(CURDATE(),INTERVAL 9 DAY),80.00),
(3,1,DATE_SUB(CURDATE(),INTERVAL 0 DAY),60.00),
(3,1,DATE_SUB(CURDATE(),INTERVAL 1 DAY),60.00),
(3,1,DATE_SUB(CURDATE(),INTERVAL 3 DAY),60.00),
(3,1,DATE_SUB(CURDATE(),INTERVAL 4 DAY),60.00),
(3,1,DATE_SUB(CURDATE(),INTERVAL 6 DAY),60.00),
(3,1,DATE_SUB(CURDATE(),INTERVAL 7 DAY),60.00),
(3,1,DATE_SUB(CURDATE(),INTERVAL 8 DAY),60.00),
(3,1,DATE_SUB(CURDATE(),INTERVAL 9 DAY),60.00),
(4,1,DATE_SUB(CURDATE(),INTERVAL 3 DAY),70.00),
(4,1,DATE_SUB(CURDATE(),INTERVAL 4 DAY),70.00),
(4,1,DATE_SUB(CURDATE(),INTERVAL 5 DAY),70.00),
(4,1,DATE_SUB(CURDATE(),INTERVAL 6 DAY),70.00),
(4,1,DATE_SUB(CURDATE(),INTERVAL 7 DAY),70.00),
(4,1,DATE_SUB(CURDATE(),INTERVAL 8 DAY),70.00),
(4,1,DATE_SUB(CURDATE(),INTERVAL 9 DAY),70.00),
(5,2,DATE_SUB(CURDATE(),INTERVAL 0 DAY),60.00),
(5,2,DATE_SUB(CURDATE(),INTERVAL 2 DAY),60.00),
(5,2,DATE_SUB(CURDATE(),INTERVAL 3 DAY),60.00),
(5,2,DATE_SUB(CURDATE(),INTERVAL 4 DAY),60.00),
(5,2,DATE_SUB(CURDATE(),INTERVAL 5 DAY),60.00),
(5,2,DATE_SUB(CURDATE(),INTERVAL 6 DAY),60.00),
(5,2,DATE_SUB(CURDATE(),INTERVAL 7 DAY),60.00),
(5,2,DATE_SUB(CURDATE(),INTERVAL 8 DAY),60.00),
(5,2,DATE_SUB(CURDATE(),INTERVAL 9 DAY),60.00),
(6,2,DATE_SUB(CURDATE(),INTERVAL 0 DAY),100.00),
(6,2,DATE_SUB(CURDATE(),INTERVAL 1 DAY),100.00),
(6,2,DATE_SUB(CURDATE(),INTERVAL 2 DAY),100.00),
(6,2,DATE_SUB(CURDATE(),INTERVAL 3 DAY),100.00),
(6,2,DATE_SUB(CURDATE(),INTERVAL 5 DAY),100.00),
(6,2,DATE_SUB(CURDATE(),INTERVAL 6 DAY),100.00),
(6,2,DATE_SUB(CURDATE(),INTERVAL 7 DAY),100.00),
(6,2,DATE_SUB(CURDATE(),INTERVAL 8 DAY),100.00),
(6,2,DATE_SUB(CURDATE(),INTERVAL 9 DAY),100.00),
(7,2,DATE_SUB(CURDATE(),INTERVAL 5 DAY),90.00),
(7,2,DATE_SUB(CURDATE(),INTERVAL 6 DAY),90.00),
(7,2,DATE_SUB(CURDATE(),INTERVAL 7 DAY),90.00),
(7,2,DATE_SUB(CURDATE(),INTERVAL 8 DAY),90.00),
(7,2,DATE_SUB(CURDATE(),INTERVAL 9 DAY),90.00),
(8,2,DATE_SUB(CURDATE(),INTERVAL 0 DAY),40.00),
(8,2,DATE_SUB(CURDATE(),INTERVAL 1 DAY),40.00),
(8,2,DATE_SUB(CURDATE(),INTERVAL 2 DAY),40.00),
(8,2,DATE_SUB(CURDATE(),INTERVAL 3 DAY),40.00),
(8,2,DATE_SUB(CURDATE(),INTERVAL 4 DAY),40.00),
(8,2,DATE_SUB(CURDATE(),INTERVAL 5 DAY),40.00),
(8,2,DATE_SUB(CURDATE(),INTERVAL 6 DAY),40.00),
(8,2,DATE_SUB(CURDATE(),INTERVAL 7 DAY),40.00),
(8,2,DATE_SUB(CURDATE(),INTERVAL 8 DAY),40.00),
(8,2,DATE_SUB(CURDATE(),INTERVAL 9 DAY),40.00),
(9,3,DATE_SUB(CURDATE(),INTERVAL 1 DAY),45.00),
(9,3,DATE_SUB(CURDATE(),INTERVAL 3 DAY),45.00),
(9,3,DATE_SUB(CURDATE(),INTERVAL 4 DAY),45.00),
(9,3,DATE_SUB(CURDATE(),INTERVAL 5 DAY),45.00),
(9,3,DATE_SUB(CURDATE(),INTERVAL 6 DAY),45.00),
(9,3,DATE_SUB(CURDATE(),INTERVAL 7 DAY),45.00),
(9,3,DATE_SUB(CURDATE(),INTERVAL 8 DAY),45.00),
(9,3,DATE_SUB(CURDATE(),INTERVAL 9 DAY),45.00),
(10,3,DATE_SUB(CURDATE(),INTERVAL 0 DAY),35.00),
(10,3,DATE_SUB(CURDATE(),INTERVAL 1 DAY),35.00),
(10,3,DATE_SUB(CURDATE(),INTERVAL 2 DAY),35.00),
(10,3,DATE_SUB(CURDATE(),INTERVAL 3 DAY),35.00),
(10,3,DATE_SUB(CURDATE(),INTERVAL 4 DAY),35.00),
(10,3,DATE_SUB(CURDATE(),INTERVAL 5 DAY),35.00),
(10,3,DATE_SUB(CURDATE(),INTERVAL 7 DAY),35.00),
(10,3,DATE_SUB(CURDATE(),INTERVAL 8 DAY),35.00),
(10,3,DATE_SUB(CURDATE(),INTERVAL 9 DAY),35.00),
(11,3,DATE_SUB(CURDATE(),INTERVAL 0 DAY),50.00),
(11,3,DATE_SUB(CURDATE(),INTERVAL 2 DAY),50.00),
(11,3,DATE_SUB(CURDATE(),INTERVAL 4 DAY),50.00),
(11,3,DATE_SUB(CURDATE(),INTERVAL 6 DAY),50.00),
(11,3,DATE_SUB(CURDATE(),INTERVAL 7 DAY),50.00),
(11,3,DATE_SUB(CURDATE(),INTERVAL 8 DAY),50.00),
(11,3,DATE_SUB(CURDATE(),INTERVAL 9 DAY),50.00);

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;