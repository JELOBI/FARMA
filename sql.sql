-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: May 29, 2026 at 01:13 PM
-- Server version: 5.7.44-48
-- PHP Version: 8.2.31

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `nlinebb6_FARMA`
--

-- --------------------------------------------------------

--
-- Table structure for table `grupa`
--

CREATE TABLE `grupa` (
  `id_grupa` int(11) NOT NULL,
  `naziv` int(255) DEFAULT NULL,
  `opis` int(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `klasifikacija`
--

CREATE TABLE `klasifikacija` (
  `id_klasifikacija` int(11) NOT NULL,
  `naziv` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `opis` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ovca_new`
--

CREATE TABLE `ovca_new` (
  `cips` varchar(255) COLLATE utf8_unicode_ci NOT NULL,
  `redni_broj` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `interni_broj` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `spol` int(11) DEFAULT NULL,
  `broj_oca` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `broj_majke` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `datum_rodjenja` date DEFAULT NULL,
  `tezina_po_rodjenju` float DEFAULT NULL,
  `vrsta` int(11) DEFAULT NULL,
  `grupa` int(11) DEFAULT NULL,
  `broj_janjenja` int(11) DEFAULT NULL,
  `datumi_janjenja` date DEFAULT NULL,
  `zabiljeska` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `status` int(11) DEFAULT NULL,
  `porijeklo` int(11) DEFAULT NULL,
  `klasifikacija` int(11) DEFAULT NULL,
  `stala` int(11) DEFAULT NULL,
  `tor` int(11) DEFAULT NULL,
  `RFID` int(11) DEFAULT NULL,
  `uginuce` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `porijeklo`
--

CREATE TABLE `porijeklo` (
  `id_porijeklo` int(11) NOT NULL,
  `naziv` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `opis` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `spol`
--

CREATE TABLE `spol` (
  `id_spol` int(11) NOT NULL,
  `naziv` varchar(255) COLLATE utf8_unicode_ci NOT NULL,
  `opis` varchar(255) COLLATE utf8_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stala`
--

CREATE TABLE `stala` (
  `id_stala` int(11) NOT NULL,
  `naziv` varchar(255) COLLATE utf8_unicode_ci NOT NULL,
  `opis` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `status`
--

CREATE TABLE `status` (
  `id_status` int(11) NOT NULL,
  `naziv` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `opis` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tor`
--

CREATE TABLE `tor` (
  `id_tor` int(11) NOT NULL,
  `id_stala` int(11) NOT NULL,
  `naziv` varchar(255) COLLATE utf8_unicode_ci NOT NULL,
  `opis` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vrsta`
--

CREATE TABLE `vrsta` (
  `id_vrsta` int(11) NOT NULL,
  `naziv` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `opis` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `grupa`
--
ALTER TABLE `grupa`
  ADD PRIMARY KEY (`id_grupa`);

--
-- Indexes for table `klasifikacija`
--
ALTER TABLE `klasifikacija`
  ADD PRIMARY KEY (`id_klasifikacija`);

--
-- Indexes for table `ovca_new`
--
ALTER TABLE `ovca_new`
  ADD PRIMARY KEY (`cips`),
  ADD KEY `spol` (`spol`),
  ADD KEY `grupa` (`grupa`),
  ADD KEY `klasifikacija` (`klasifikacija`),
  ADD KEY `porijeklo` (`porijeklo`),
  ADD KEY `stala` (`stala`),
  ADD KEY `status` (`status`),
  ADD KEY `tor` (`tor`),
  ADD KEY `vrsta` (`vrsta`);

--
-- Indexes for table `porijeklo`
--
ALTER TABLE `porijeklo`
  ADD PRIMARY KEY (`id_porijeklo`);

--
-- Indexes for table `spol`
--
ALTER TABLE `spol`
  ADD PRIMARY KEY (`id_spol`);

--
-- Indexes for table `stala`
--
ALTER TABLE `stala`
  ADD PRIMARY KEY (`id_stala`);

--
-- Indexes for table `status`
--
ALTER TABLE `status`
  ADD PRIMARY KEY (`id_status`);

--
-- Indexes for table `tor`
--
ALTER TABLE `tor`
  ADD PRIMARY KEY (`id_tor`),
  ADD KEY `id_stala` (`id_stala`);

--
-- Indexes for table `vrsta`
--
ALTER TABLE `vrsta`
  ADD PRIMARY KEY (`id_vrsta`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `grupa`
--
ALTER TABLE `grupa`
  MODIFY `id_grupa` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `klasifikacija`
--
ALTER TABLE `klasifikacija`
  MODIFY `id_klasifikacija` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `porijeklo`
--
ALTER TABLE `porijeklo`
  MODIFY `id_porijeklo` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `spol`
--
ALTER TABLE `spol`
  MODIFY `id_spol` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stala`
--
ALTER TABLE `stala`
  MODIFY `id_stala` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `status`
--
ALTER TABLE `status`
  MODIFY `id_status` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tor`
--
ALTER TABLE `tor`
  MODIFY `id_tor` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vrsta`
--
ALTER TABLE `vrsta`
  MODIFY `id_vrsta` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ovca_new`
--
ALTER TABLE `ovca_new`
  ADD CONSTRAINT `ovca_new_ibfk_1` FOREIGN KEY (`spol`) REFERENCES `spol` (`id_spol`) ON DELETE SET NULL,
  ADD CONSTRAINT `ovca_new_ibfk_2` FOREIGN KEY (`vrsta`) REFERENCES `vrsta` (`id_vrsta`) ON DELETE SET NULL,
  ADD CONSTRAINT `ovca_new_ibfk_3` FOREIGN KEY (`grupa`) REFERENCES `grupa` (`id_grupa`) ON DELETE SET NULL,
  ADD CONSTRAINT `ovca_new_ibfk_4` FOREIGN KEY (`status`) REFERENCES `status` (`id_status`) ON DELETE SET NULL,
  ADD CONSTRAINT `ovca_new_ibfk_5` FOREIGN KEY (`porijeklo`) REFERENCES `porijeklo` (`id_porijeklo`) ON DELETE SET NULL,
  ADD CONSTRAINT `ovca_new_ibfk_6` FOREIGN KEY (`klasifikacija`) REFERENCES `klasifikacija` (`id_klasifikacija`) ON DELETE SET NULL,
  ADD CONSTRAINT `ovca_new_ibfk_7` FOREIGN KEY (`stala`) REFERENCES `stala` (`id_stala`) ON DELETE SET NULL,
  ADD CONSTRAINT `ovca_new_ibfk_8` FOREIGN KEY (`tor`) REFERENCES `tor` (`id_tor`) ON DELETE SET NULL;

--
-- Constraints for table `tor`
--
ALTER TABLE `tor`
  ADD CONSTRAINT `tor_ibfk_1` FOREIGN KEY (`id_stala`) REFERENCES `stala` (`id_stala`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;



--
-- Table structure for table `lijekovi`
--

CREATE TABLE `lijekovi` (
  `id_lijek` int(11) NOT NULL,
  `naziv` varchar(255) COLLATE utf8_unicode_ci NOT NULL,
  `opis` varchar(255) COLLATE utf8_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lijekovi_primjena`
--

CREATE TABLE `lijekovi_primjena` (
  `id_liek_primjena` int(11) NOT NULL,
  `id_lijek` int(11) NOT NULL,
  `id_ovca` varchar(255) COLLATE utf8_unicode_ci NOT NULL,
  `datum` date NOT NULL,
  `doza` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `napomena` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------


--
-- Indexes for dumped tables
--

--
-- Indexes for table `lijekovi`
--
ALTER TABLE `lijekovi`
  ADD PRIMARY KEY (`id_lijek`);

--
-- Indexes for table `lijekovi_primjena`
--
ALTER TABLE `lijekovi_primjena`
  ADD PRIMARY KEY (`id_liek_primjena`),
  ADD KEY `id_lijek` (`id_lijek`),
  ADD KEY `id_ovca` (`id_ovca`);


--
-- AUTO_INCREMENT for table `lijekovi`
--
ALTER TABLE `lijekovi`
  MODIFY `id_lijek` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lijekovi_primjena`
--
ALTER TABLE `lijekovi_primjena`
  MODIFY `id_liek_primjena` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `lijekovi_primjena`
--
ALTER TABLE `lijekovi_primjena`
  ADD CONSTRAINT `lijekovi_primjena_ibfk_1` FOREIGN KEY (`id_lijek`) REFERENCES `lijekovi` (`id_lijek`);

--
-- Constraints for table `ovca_new`
--
ALTER TABLE `ovca_new`
  ADD CONSTRAINT `ovca_new_ibfk_9` FOREIGN KEY (`cips`) REFERENCES `lijekovi_primjena` (`id_ovca`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- --------------------------------------------------------

--
-- Table structure for table `janjenja`
--

CREATE TABLE `janjenja` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `id_majka` varchar(255) COLLATE utf8_unicode_ci NOT NULL,
  `datum` date NOT NULL,
  `broj_janjadi` int(11) NOT NULL DEFAULT 1,
  `broj_mrtvih` int(11) NOT NULL DEFAULT 0,
  `napomena` varchar(255) COLLATE utf8_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Indexes for table `janjenja`
--
ALTER TABLE `janjenja`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_majka` (`id_majka`);

--
-- AUTO_INCREMENT for table `janjenja`
--
ALTER TABLE `janjenja`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for table `janjenja`
--
ALTER TABLE `janjenja`
  ADD CONSTRAINT `janjenja_ibfk_1` FOREIGN KEY (`id_majka`) REFERENCES `ovca_new` (`cips`) ON DELETE CASCADE;
