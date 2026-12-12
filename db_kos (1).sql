-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 19, 2026 at 03:39 PM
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
-- Database: `db_kos`
--

-- --------------------------------------------------------

--
-- Table structure for table `kamar`
--

CREATE TABLE `kamar` (
  `id` int(11) NOT NULL,
  `nomor_kamar` varchar(10) NOT NULL,
  `tipe` enum('standar','deluxe','vip') NOT NULL DEFAULT 'standar',
  `harga_per_bulan` decimal(10,2) NOT NULL,
  `status` enum('tersedia','terisi','maintenance') NOT NULL DEFAULT 'tersedia',
  `fasilitas` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kamar`
--

INSERT INTO `kamar` (`id`, `nomor_kamar`, `tipe`, `harga_per_bulan`, `status`, `fasilitas`, `created_at`) VALUES
(1, 'A01', 'standar', 800000.00, 'terisi', 'Kasur, lemari, kipas angin', '2026-06-16 20:14:58'),
(2, 'A02', 'standar', 800000.00, 'tersedia', 'Kasur, lemari, kipas angin', '2026-06-16 20:14:58'),
(3, 'B01', 'deluxe', 1200000.00, 'terisi', 'Kasur, lemari, AC, TV, kamar mandi dalam', '2026-06-16 20:14:58'),
(4, 'B02', 'deluxe', 1200000.00, 'terisi', 'Kasur, lemari, AC, TV, kamar mandi dalam', '2026-06-16 20:14:58'),
(5, 'C01', 'vip', 1800000.00, 'tersedia', 'Kasur, lemari, AC, TV, dapur kecil, kamar mandi dalam', '2026-06-16 20:14:58');

-- --------------------------------------------------------

--
-- Table structure for table `komplain`
--

CREATE TABLE `komplain` (
  `id` int(11) NOT NULL,
  `penghuni_id` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `deskripsi` text NOT NULL,
  `status` enum('pending','diproses','selesai') NOT NULL DEFAULT 'pending',
  `ditangani_oleh` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `komplain`
--

INSERT INTO `komplain` (`id`, `penghuni_id`, `judul`, `deskripsi`, `status`, `ditangani_oleh`, `created_at`, `updated_at`) VALUES
(1, 1, 'AC tidak dingin', 'AC di kamar B01 sudah 3 hari tidak dingin', 'selesai', 1, '2026-06-16 20:14:58', '2026-06-16 21:28:01'),
(2, 2, 'Kran kamar mandi bocor', 'Kran kamar mandi menetes terus sejak kemarin', 'selesai', 1, '2026-06-16 20:14:58', '2026-06-16 21:27:59');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id` int(11) NOT NULL,
  `tagihan_id` int(11) NOT NULL,
  `jumlah` decimal(10,2) NOT NULL,
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `status` enum('pending','dikonfirmasi','ditolak') NOT NULL DEFAULT 'pending',
  `dikonfirmasi_oleh` int(11) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `tgl_bayar` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id`, `tagihan_id`, `jumlah`, `bukti_transfer`, `status`, `dikonfirmasi_oleh`, `catatan`, `tgl_bayar`) VALUES
(1, 2, 1200000.00, 'uploads/bukti_doni_juni.jpg', 'pending', NULL, NULL, '2026-06-16 20:14:58'),
(2, 3, 1200000.00, 'uploads/bukti_sari_juni.jpg', 'dikonfirmasi', 1, NULL, '2026-06-16 20:14:58'),
(3, 4, 800000.00, 'uploads/bukti_rina_mei.jpg', 'dikonfirmasi', 1, NULL, '2026-06-16 20:14:58');

-- --------------------------------------------------------

--
-- Table structure for table `penghuni`
--

CREATE TABLE `penghuni` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `kamar_id` int(11) NOT NULL,
  `no_ktp` varchar(20) DEFAULT NULL,
  `no_hp` varchar(15) NOT NULL,
  `tgl_masuk` date NOT NULL,
  `tgl_keluar` date DEFAULT NULL,
  `status` enum('aktif','keluar') NOT NULL DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penghuni`
--

INSERT INTO `penghuni` (`id`, `user_id`, `kamar_id`, `no_ktp`, `no_hp`, `tgl_masuk`, `tgl_keluar`, `status`) VALUES
(1, 2, 1, '3578011234560001', '081234567890', '2025-01-01', NULL, 'aktif'),
(2, 3, 3, '3578011234560002', '081234567891', '2025-02-01', NULL, 'aktif'),
(3, 4, 4, '3578011234560003', '081234567892', '2025-03-01', NULL, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `tagihan`
--

CREATE TABLE `tagihan` (
  `id` int(11) NOT NULL,
  `penghuni_id` int(11) NOT NULL,
  `bulan_tagihan` varchar(7) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `status` enum('belum_bayar','menunggu_konfirmasi','lunas') NOT NULL DEFAULT 'belum_bayar',
  `jatuh_tempo` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tagihan`
--

INSERT INTO `tagihan` (`id`, `penghuni_id`, `bulan_tagihan`, `total`, `status`, `jatuh_tempo`, `created_at`) VALUES
(1, 1, '2025-06', 800000.00, 'belum_bayar', '2025-06-10', '2026-06-16 20:14:58'),
(2, 2, '2025-06', 1200000.00, 'menunggu_konfirmasi', '2025-06-10', '2026-06-16 20:14:58'),
(3, 3, '2025-06', 1200000.00, 'lunas', '2025-06-10', '2026-06-16 20:14:58'),
(4, 1, '2025-05', 800000.00, 'lunas', '2025-05-10', '2026-06-16 20:14:58');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','penghuni') NOT NULL DEFAULT 'penghuni',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permohonan_kamar`
--

CREATE TABLE `permohonan_kamar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kamar_id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `no_hp` varchar(15) NOT NULL,
  `tgl_masuk` date NOT NULL,
  `status` enum('pending','disetujui','ditolak') NOT NULL DEFAULT 'pending',
  `processed_by` int(11) DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `kamar_id` (`kamar_id`),
  KEY `status_created_at` (`status`,`created_at`),
  KEY `processed_by` (`processed_by`),
  CONSTRAINT `permohonan_kamar_ibfk_1` FOREIGN KEY (`kamar_id`) REFERENCES `kamar` (`id`),
  CONSTRAINT `permohonan_kamar_ibfk_2` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Budi Santoso', 'admin@kos.com', '$2y$10$XfL88fEcJxHrQb79IR4IKu7Um2B63GGc8Y5V8DI6AgVqe8GYN/gme', 'admin', '2026-06-16 20:14:58'),
(2, 'Rina Wulandari', 'rina@gmail.com', '$2y$10$/FHaiEX.BUV.4q1CZRoHm.jGMCnSORLLqbMyqx7.MGZJHtDgI1WOa', 'penghuni', '2026-06-16 20:14:58'),
(3, 'Doni Prasetyo', 'doni@gmail.com', '$2y$10$/FHaiEX.BUV.4q1CZRoHm.jGMCnSORLLqbMyqx7.MGZJHtDgI1WOa', 'penghuni', '2026-06-16 20:14:58'),
(4, 'Sari Dewi', 'sari@gmail.com', '$2y$10$/FHaiEX.BUV.4q1CZRoHm.jGMCnSORLLqbMyqx7.MGZJHtDgI1WOa', 'penghuni', '2026-06-16 20:14:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `kamar`
--
ALTER TABLE `kamar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_kamar` (`nomor_kamar`);

--
-- Indexes for table `komplain`
--
ALTER TABLE `komplain`
  ADD PRIMARY KEY (`id`),
  ADD KEY `penghuni_id` (`penghuni_id`),
  ADD KEY `ditangani_oleh` (`ditangani_oleh`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tagihan_id` (`tagihan_id`),
  ADD KEY `dikonfirmasi_oleh` (`dikonfirmasi_oleh`);

--
-- Indexes for table `penghuni`
--
ALTER TABLE `penghuni`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_ktp` (`no_ktp`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `kamar_id` (`kamar_id`);

--
-- Indexes for table `tagihan`
--
ALTER TABLE `tagihan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_tagihan` (`penghuni_id`,`bulan_tagihan`);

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
-- AUTO_INCREMENT for table `kamar`
--
ALTER TABLE `kamar`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `komplain`
--
ALTER TABLE `komplain`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `penghuni`
--
ALTER TABLE `penghuni`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tagihan`
--
ALTER TABLE `tagihan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `komplain`
--
ALTER TABLE `komplain`
  ADD CONSTRAINT `komplain_ibfk_1` FOREIGN KEY (`penghuni_id`) REFERENCES `penghuni` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `komplain_ibfk_2` FOREIGN KEY (`ditangani_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`tagihan_id`) REFERENCES `tagihan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pembayaran_ibfk_2` FOREIGN KEY (`dikonfirmasi_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `penghuni`
--
ALTER TABLE `penghuni`
  ADD CONSTRAINT `penghuni_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `penghuni_ibfk_2` FOREIGN KEY (`kamar_id`) REFERENCES `kamar` (`id`);

--
-- Constraints for table `tagihan`
--
ALTER TABLE `tagihan`
  ADD CONSTRAINT `tagihan_ibfk_1` FOREIGN KEY (`penghuni_id`) REFERENCES `penghuni` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
