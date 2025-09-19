-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Sep 19, 2025 at 02:47 AM
-- Server version: 5.7.39
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pengaduan_warga`
--

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id`, `nama_kategori`, `deskripsi`, `created_at`) VALUES
(1, 'Infrastruktur', 'Pengaduan terkait jalan, jembatan, drainase', '2025-08-03 06:14:55'),
(2, 'Air Bersih', 'Masalah ketersediaan dan kualitas air bersih', '2025-08-03 06:14:55'),
(3, 'Kebersihan', 'Sampah, lingkungan, dan kebersihan wilayah', '2025-08-03 06:14:55'),
(4, 'Keamanan', 'Masalah keamanan dan ketertiban lingkungan', '2025-08-03 06:14:55'),
(5, 'Kesehatan', 'Fasilitas kesehatan dan lingkungan sehat', '2025-08-03 06:14:55'),
(6, 'Pendidikan', 'Fasilitas pendidikan dan pembelajaran', '2025-08-03 06:14:55'),
(7, 'Ekonomi', 'Bantuan ekonomi dan pemberdayaan masyarakat', '2025-08-03 06:14:55'),
(8, 'Lainnya', 'Pengaduan kategori lainnya', '2025-08-03 06:14:55'),
(9, 'Kriminal', 'Pencurian, Penikaman, Minum minuman Keras', '2025-08-29 14:13:36');

-- --------------------------------------------------------

--
-- Table structure for table `kepala_desa`
--

CREATE TABLE `kepala_desa` (
  `id` int(11) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `foto` varchar(255) NOT NULL DEFAULT 'default-kades.jpg',
  `jabatan` varchar(100) NOT NULL DEFAULT 'Kepala Desa',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `kepala_desa`
--

INSERT INTO `kepala_desa` (`id`, `nama`, `foto`, `jabatan`, `created_at`, `updated_at`) VALUES
(1, 'Udung Hidayat', 'kepala_desa_1755799312.jpg', 'Kepala Desa Linggar', '2025-08-21 18:01:52', '2025-08-21 18:01:52');

-- --------------------------------------------------------

--
-- Table structure for table `kepala_dusun`
--

CREATE TABLE `kepala_dusun` (
  `id` int(11) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `foto` varchar(255) NOT NULL DEFAULT 'default-kadus.jpg',
  `dusun` varchar(100) NOT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `alamat` text,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `kepala_dusun`
--

INSERT INTO `kepala_dusun` (`id`, `nama`, `foto`, `dusun`, `no_telepon`, `alamat`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Redi, S.Pd.I', 'kepala_dusun_1755799558.jpg', 'Dusun I', '+62 895-3857-65945', 'RW 01-03', 'aktif', '2025-08-21 18:05:58', '2025-08-22 01:28:45'),
(2, 'Yana Supriatna', 'kepala_dusun_1755799592.jpg', 'Dusun II', '+62 831-0101-2491', 'RW 04-06', 'aktif', '2025-08-21 18:06:32', '2025-08-26 02:45:20'),
(3, 'II Sumirat', 'kepala_dusun_1755799672.jpg', 'Dusun III', '+62 852-2137-5428', 'RW 07-08, RW 10', 'aktif', '2025-08-21 18:07:52', '2025-08-26 02:45:53'),
(4, 'Yayat Ruhiyat', 'kepala_dusun_1755799708.jpg', 'Dusun IV', '+62 821-2139-4845', 'RW 09, RW 11-12', 'aktif', '2025-08-21 18:08:28', '2025-08-26 02:46:37');

-- --------------------------------------------------------

--
-- Table structure for table `pengaduan`
--

CREATE TABLE `pengaduan` (
  `id` int(11) NOT NULL,
  `nik` varchar(16) NOT NULL,
  `nomor_pengaduan` varchar(255) DEFAULT NULL,
  `nama_pelapor` varchar(100) NOT NULL,
  `alamat` text NOT NULL,
  `rt` varchar(5) NOT NULL,
  `rw` varchar(5) NOT NULL,
  `no_telepon` varchar(20) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `judul_pengaduan` varchar(200) NOT NULL,
  `isi_pengaduan` text NOT NULL,
  `file_lampiran` varchar(255) DEFAULT NULL,
  `status` enum('menunggu','diproses','selesai','ditolak') DEFAULT 'menunggu',
  `tanggapan` text,
  `admin_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `bukti_admin` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `pengaduan`
--

INSERT INTO `pengaduan` (`id`, `nik`, `nomor_pengaduan`, `nama_pelapor`, `alamat`, `rt`, `rw`, `no_telepon`, `kategori_id`, `judul_pengaduan`, `isi_pengaduan`, `file_lampiran`, `status`, `tanggapan`, `admin_id`, `created_at`, `updated_at`, `bukti_admin`) VALUES
(1, '3310050489023003', 'MAS/20250909/000001', 'RAMA', 'cikijing', '07', '04', '085624854162', 1, 'Rumah Ambruk', 'rumah ambaruk di daerah cikijing', 'pengaduan_1757386494.jpg', 'menunggu', NULL, NULL, '2025-09-09 02:54:54', '2025-09-09 02:54:54', NULL),
(2, '3310050242120006', 'MAS/20250909/000002', 'GOBLIN', 'Rancaekek', '01', '01', '085624854162', 1, 'Masalah Lingkungan', 'lingkungan seperti sampah masih menumpuk', 'pengaduan_1757387115.png', 'menunggu', NULL, NULL, '2025-09-09 03:05:15', '2025-09-09 03:05:15', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `role` enum('admin','kepala_dusun_1','kepala_dusun_2','kepala_dusun_3','kepala_dusun_4','kepala_desa') DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `role`, `password`, `nama_lengkap`, `created_at`) VALUES
(1, 'admin', 'admin', '$2y$10$B4RCd4z6Ghvku8aT0x0/tOtP.vFcDkGifGESi8DXveVDOAfoUF48m', 'admin\r\n', '2025-08-03 04:42:41'),
(2, 'KAD01', 'kepala_dusun_1', '$2y$10$CQTDo1FjwrR5PK7OLVJJmeGPceb2LjdylEOFvChh95gdrpitgfc/K', 'Redi, S.Pd.I', '2025-08-20 07:10:41'),
(3, 'KAD02', 'kepala_dusun_2', '$2y$10$nPTqOKn.b1/VKb95JPRH/OufCFM59kAo3gBjnGUbHL9Rrj.noI0Xy', 'Yana Supriatna ', '2025-08-20 07:10:41'),
(4, 'KAD03', 'kepala_dusun_3', '$2y$10$AwldOJnt8No5Ed2USeYoy.rKTIZUHJJ3JvX5liL/bWrsfYaeh0XKi', 'II Sumirat', '2025-08-20 07:10:41'),
(5, 'KAD04', 'kepala_dusun_4', '$2y$10$Bm0QCxMOaE7wlya3.r7fk.BlX3zjSThkVQz3uGPGwa75ldSKDO54W', 'Yayat Ruhiyat', '2025-08-20 07:10:41'),
(6, 'kepala_desa', 'kepala_desa', '$2y$10$jVh0FT7pDTJrj5r8gP0ib.QG0oACceyUD135E0OKGTXlTEW.tJaCC', 'Udung Hidayat', '2025-08-20 07:14:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kepala_desa`
--
ALTER TABLE `kepala_desa`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kepala_dusun`
--
ALTER TABLE `kepala_dusun`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_pengaduan` (`nomor_pengaduan`),
  ADD KEY `idx_kategori` (`kategori_id`),
  ADD KEY `idx_admin` (`admin_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `kepala_desa`
--
ALTER TABLE `kepala_desa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `kepala_dusun`
--
ALTER TABLE `kepala_dusun`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD CONSTRAINT `pengaduan_ibfk_1` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`),
  ADD CONSTRAINT `pengaduan_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
