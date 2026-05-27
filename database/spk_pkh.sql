-- phpMyAdmin SQL Dump
-- Database: spk_pkh
-- Generation Time: May 25, 2026

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `spk_pkh`
--
CREATE DATABASE IF NOT EXISTS `spk_pkh` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `spk_pkh`;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('admin','petugas','pimpinan') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert default admin (password: admin123)
INSERT INTO `users` (`username`, `password`, `nama_lengkap`, `role`) VALUES
('admin', '$2y$10$6ml8c.SINsa3IwdsTjO0sOiqcw30CMICYKff95qAoITLafJ45VNqK', 'Administrator Utama', 'admin'),
('petugas1', '$2y$10$6ml8c.SINsa3IwdsTjO0sOiqcw30CMICYKff95qAoITLafJ45VNqK', 'Petugas Lapangan', 'petugas'),
('pimpinan', '$2y$10$6ml8c.SINsa3IwdsTjO0sOiqcw30CMICYKff95qAoITLafJ45VNqK', 'Kepala Seksi', 'pimpinan');

-- --------------------------------------------------------

--
-- Table structure for table `periode`
--
CREATE TABLE `periode` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `bulan` tinyint(4) NOT NULL,
  `tahun` smallint(6) NOT NULL,
  `status` enum('aktif','selesai','arsip') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `bulan_tahun` (`bulan`,`tahun`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert default periode
INSERT INTO `periode` (`nama`, `bulan`, `tahun`, `status`) VALUES
('Periode Mei 2026', 5, 2026, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `kriteria`
--
CREATE TABLE `kriteria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `tipe` enum('benefit','cost') NOT NULL,
  `ranking` int(11) NOT NULL,
  `bobot` decimal(10,6) DEFAULT NULL,
  `tipe_input` enum('teks','angka','rupiah') DEFAULT 'angka',
  `keterangan` text DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert default criteria (ROC weights computed out-of-band for n=6)
-- W1=0.4083, W2=0.2417, W3=0.1583, W4=0.1028, W5=0.0611, W6=0.0278
INSERT INTO `kriteria` (`kode`, `nama`, `tipe`, `ranking`, `bobot`, `tipe_input`, `keterangan`) VALUES
('C1', 'Penghasilan', 'cost', 1, 0.408333, 'rupiah', 'Penghasilan bulanan keluarga (semakin kecil semakin baik)'),
('C2', 'Kondisi Rumah', 'benefit', 2, 0.241667, 'teks', 'Kondisi fisik rumah (dinilai manual)'),
('C3', 'Jumlah Tanggungan', 'benefit', 3, 0.158333, 'angka', 'Jumlah tanggungan anak/lansia (semakin banyak semakin baik)'),
('C4', 'Material Dinding', 'cost', 4, 0.102778, 'teks', 'Jenis material dinding (semakin jelek semakin baik / cost model)'),
('C5', 'Material Lantai', 'cost', 5, 0.061111, 'teks', 'Jenis material lantai (semakin jelek semakin baik / cost model)'),
('C6', 'Status Pekerjaan', 'cost', 6, 0.027778, 'teks', 'Tingkat kemapanan pekerjaan kepala keluarga');

-- --------------------------------------------------------

--
-- Table structure for table `alternatif`
--
CREATE TABLE `alternatif` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `periode_id` int(11) NOT NULL,
  `nik` varchar(20) NOT NULL,
  `nama_kk` varchar(100) NOT NULL,
  `alamat` text NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `periode_id` (`periode_id`),
  FOREIGN KEY (`periode_id`) REFERENCES `periode` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `foto_rumah`
--
CREATE TABLE `foto_rumah` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `alternatif_id` int(11) NOT NULL,
  `tipe_foto` enum('depan','samping','dalam','lainnya') NOT NULL,
  `nama_file` varchar(255) NOT NULL,
  `path_file` varchar(500) NOT NULL,
  `ukuran` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `alternatif_id` (`alternatif_id`),
  FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hasil_cv`
--
CREATE TABLE `hasil_cv` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `foto_id` int(11) NOT NULL,
  `alternatif_id` int(11) NOT NULL,
  `model_id` varchar(100) DEFAULT NULL,
  `label_kondisi` varchar(50) DEFAULT NULL,
  `label_dinding` varchar(50) DEFAULT NULL,
  `label_lantai` varchar(50) DEFAULT NULL,
  `confidence_kondisi` decimal(5,4) DEFAULT NULL,
  `confidence_dinding` decimal(5,4) DEFAULT NULL,
  `confidence_lantai` decimal(5,4) DEFAULT NULL,
  `skor_kondisi` tinyint(4) DEFAULT NULL,
  `skor_dinding` tinyint(4) DEFAULT NULL,
  `skor_lantai` tinyint(4) DEFAULT NULL,
  `raw_response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_response`)),
  `processed_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `foto_id` (`foto_id`),
  KEY `alternatif_id` (`alternatif_id`),
  FOREIGN KEY (`foto_id`) REFERENCES `foto_rumah` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sub_kriteria`
--
CREATE TABLE `sub_kriteria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kriteria_id` int(11) NOT NULL,
  `tipe_aturan` enum('range','teks') NOT NULL,
  `batas_bawah` decimal(10,2) DEFAULT NULL,
  `batas_atas` decimal(10,2) DEFAULT NULL,
  `teks` varchar(100) DEFAULT NULL,
  `nilai` float NOT NULL,
  PRIMARY KEY (`id`),
  KEY `kriteria_id` (`kriteria_id`),
  FOREIGN KEY (`kriteria_id`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `nilai_alternatif`
--
CREATE TABLE `nilai_alternatif` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `alternatif_id` int(11) NOT NULL,
  `kriteria_id` int(11) NOT NULL,
  `raw_data` varchar(255) DEFAULT NULL,
  `nilai` float NOT NULL,
  `sumber_nilai` enum('manual','cv') DEFAULT 'manual',
  PRIMARY KEY (`id`),
  UNIQUE KEY `alt_krit` (`alternatif_id`,`kriteria_id`),
  KEY `kriteria_id` (`kriteria_id`),
  FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`kriteria_id`) REFERENCES `kriteria` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hasil_saw`
--
CREATE TABLE `hasil_saw` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `periode_id` int(11) NOT NULL,
  `alternatif_id` int(11) NOT NULL,
  `nilai_preferensi` decimal(10,6) NOT NULL,
  `ranking` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `periode_id` (`periode_id`),
  KEY `alternatif_id` (`alternatif_id`),
  FOREIGN KEY (`periode_id`) REFERENCES `periode` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hasil_vikor`
--
CREATE TABLE `hasil_vikor` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `periode_id` int(11) NOT NULL,
  `alternatif_id` int(11) NOT NULL,
  `nilai_s` decimal(10,6) NOT NULL,
  `nilai_r` decimal(10,6) NOT NULL,
  `nilai_q` decimal(10,6) NOT NULL,
  `ranking` int(11) NOT NULL,
  `is_kompromi` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `periode_id` (`periode_id`),
  KEY `alternatif_id` (`alternatif_id`),
  FOREIGN KEY (`periode_id`) REFERENCES `periode` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `data_manual`
--
CREATE TABLE `data_manual` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `periode_id` int(11) NOT NULL,
  `alternatif_id` int(11) NOT NULL,
  `ranking_manual` int(11) NOT NULL,
  `status_penerima` enum('layak','tidak_layak') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `periode_id` (`periode_id`),
  KEY `alternatif_id` (`alternatif_id`),
  FOREIGN KEY (`periode_id`) REFERENCES `periode` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `evaluasi`
--
CREATE TABLE `evaluasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `periode_id` int(11) NOT NULL,
  `metode` enum('SAW','VIKOR') NOT NULL,
  `exact_match_pct` decimal(5,2) NOT NULL,
  `top_n_match_pct` decimal(5,2) NOT NULL,
  `spearman_correlation` decimal(6,4) NOT NULL,
  `calculated_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `periode_id` (`periode_id`),
  FOREIGN KEY (`periode_id`) REFERENCES `periode` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `verifikasi`
--
CREATE TABLE `verifikasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `periode_id` int(11) NOT NULL,
  `alternatif_id` int(11) NOT NULL,
  `status` enum('menunggu','disetujui','ditolak','survei_ulang') DEFAULT 'menunggu',
  `catatan` text DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `periode_id` (`periode_id`),
  KEY `alternatif_id` (`alternatif_id`),
  KEY `verified_by` (`verified_by`),
  FOREIGN KEY (`periode_id`) REFERENCES `periode` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--
CREATE TABLE `log_aktivitas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `aksi` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
