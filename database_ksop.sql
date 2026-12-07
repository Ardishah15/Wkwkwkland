-- =====================================================================
-- DATABASE BARU: db_ksop_baru  (3 tabel: admin, layanan, antrean)
-- Sesuai menu dashboard: Dashboard, Data Pendaftaran, Nomor Antrian,
-- Laporan, Kelola Admin.
--
-- Database lama (db_ksop) tidak disentuh. Impor file ini di phpMyAdmin,
-- lalu ubah nama database di koneksi.php dan di file login menjadi db_ksop_baru.
-- =====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `db_ksop_baru` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_ksop_baru`;

-- ---------------------------------------------------------------------
-- Tabel admin  (menu Kelola Admin, login)
-- ---------------------------------------------------------------------
CREATE TABLE `admin` (
  `id_admin` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('super_admin','petugas') NOT NULL DEFAULT 'petugas',
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `terakhir_login` datetime DEFAULT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Tabel layanan  (pilihan keperluan di form antrean dan kolom Layanan)
-- ---------------------------------------------------------------------
CREATE TABLE `layanan` (
  `id_layanan` int(11) NOT NULL AUTO_INCREMENT,
  `nama_layanan` varchar(100) NOT NULL,
  `urutan_tampil` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_layanan`),
  UNIQUE KEY `uk_nama_layanan` (`nama_layanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Tabel antrean
--   Satu baris = satu orang yang mengambil nomor antrean = satu pendaftaran.
--   status             : proses antrean (menu Nomor Antrian)
--   status_verifikasi  : verifikasi pendaftaran (menu Data Pendaftaran, Dashboard)
--   tanggal_antre      : tanggal nomor berlaku (nomor reset A-001 tiap hari)
--   tanggal            : waktu antrean dibuat (menu Laporan)
-- ---------------------------------------------------------------------
CREATE TABLE `antrean` (
  `id_antrean` int(11) NOT NULL AUTO_INCREMENT,
  `kode` char(16) NOT NULL,
  `nomor_antrian` varchar(10) NOT NULL,
  `urutan` int(11) NOT NULL,
  `tanggal_antre` date NOT NULL,
  `nama` varchar(100) NOT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  `id_layanan` int(11) NOT NULL,
  `status` enum('menunggu','dipanggil','selesai','tidak_hadir') NOT NULL DEFAULT 'menunggu',
  `status_verifikasi` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `keterangan` varchar(255) DEFAULT NULL,
  `id_admin_verifikator` int(11) DEFAULT NULL,
  `tanggal_verifikasi` datetime DEFAULT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_antrean`),
  UNIQUE KEY `uk_kode` (`kode`),
  UNIQUE KEY `uk_nomor_harian` (`tanggal_antre`,`urutan`),
  KEY `idx_antre_status` (`tanggal_antre`,`status`),
  KEY `idx_verifikasi` (`status_verifikasi`,`tanggal_antre`),
  KEY `fk_antrean_layanan` (`id_layanan`),
  KEY `fk_antrean_admin` (`id_admin_verifikator`),
  CONSTRAINT `fk_antrean_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`) ON UPDATE CASCADE,
  CONSTRAINT `fk_antrean_admin` FOREIGN KEY (`id_admin_verifikator`) REFERENCES `admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Data
-- ---------------------------------------------------------------------

INSERT INTO `admin` (`id_admin`,`nama`,`username`,`password_hash`,`role`,`aktif`,`terakhir_login`,`dibuat_pada`) VALUES
(1, 'Admin KSOP', 'admin', '$2y$10$soENchF.rm0yUiH8Radym.Twn5LRHLITwYExOfSiobSp3uGHSEFfm', 'super_admin', 1, '2026-12-07 08:59:19', '2026-12-02 20:39:14'),
(2, 'Petugas Loket 1', 'loket1', '$2y$10$eiLkmnILzYbuuvFPqoUr0OQRNGLsoT6.oApbMpCKHfyoGjO6AvnIG', 'petugas', 1, NULL, '2026-12-02 20:39:14'),
(3, 'Petugas Loket 2', 'loket2', '$2y$10$vfXTJT6olSqtwQBARDdapuGKcH6m1g1h5J6wHZnPTo9lNXrUwnsH.', 'petugas', 1, NULL, '2026-12-02 20:39:14');

INSERT INTO `layanan` (`id_layanan`,`nama_layanan`,`urutan_tampil`) VALUES
(1, 'Pembuatan Buku Pelaut Baru', 1),
(2, 'Permohonan Sijil On/Off', 4),
(3, 'Pembuatan Masa Layar', 3),
(4, 'Perpanjangan Buku Pelaut', 2);

INSERT INTO `antrean` (`id_antrean`,`kode`,`nomor_antrian`,`urutan`,`tanggal_antre`,`nama`,`tanggal_lahir`,`alamat`,`no_telepon`,`id_layanan`,`status`,`status_verifikasi`,`keterangan`,`id_admin_verifikator`,`tanggal_verifikasi`,`tanggal`) VALUES
(1, 'a1b2c3d4e5f60001', 'A-001', 1, '2026-12-02', 'Joko Susilo', '1990-03-12', 'Kalipuro, Banyuwangi', NULL, 1, 'selesai', 'menunggu', NULL, NULL, NULL, '2026-12-02 07:40:00'),
(2, 'a1b2c3d4e5f60002', 'A-002', 2, '2026-12-02', 'Mega Puspita', '1995-07-21', 'Giri, Banyuwangi', NULL, 3, 'selesai', 'menunggu', NULL, NULL, NULL, '2026-12-02 07:52:00'),
(3, 'a1b2c3d4e5f60003', 'A-003', 3, '2026-12-02', 'Hadi Purnomo', '1988-11-02', 'Glagah, Banyuwangi', NULL, 2, 'selesai', 'menunggu', NULL, NULL, NULL, '2026-12-02 08:05:00'),
(4, 'a1b2c3d4e5f60004', 'A-004', 4, '2026-12-02', 'Ratna Sari', '1997-01-30', 'Rogojampi, Banyuwangi', NULL, 4, 'selesai', 'menunggu', NULL, NULL, NULL, '2026-12-02 08:20:00'),
(5, 'a1b2c3d4e5f60005', 'A-005', 5, '2026-12-02', 'Bambang Irawan', '1985-05-17', 'Muncar, Banyuwangi', NULL, 1, 'selesai', 'menunggu', NULL, NULL, NULL, '2026-12-02 08:34:00'),
(6, 'a1b2c3d4e5f60006', 'A-006', 6, '2026-12-02', 'Fitri Handayani', '1999-09-09', 'Genteng, Banyuwangi', NULL, 3, 'dipanggil', 'menunggu', NULL, NULL, NULL, '2026-12-02 08:47:00'),
(7, 'a1b2c3d4e5f60007', 'A-007', 7, '2026-12-02', 'Samsul Arifin', '1992-12-25', 'Srono, Banyuwangi', NULL, 2, 'menunggu', 'menunggu', NULL, NULL, NULL, '2026-12-02 09:01:00'),
(8, 'a1b2c3d4e5f60008', 'A-008', 8, '2026-12-02', 'Yanti Kusuma', '1994-04-04', 'Kabat, Banyuwangi', NULL, 1, 'menunggu', 'menunggu', NULL, NULL, NULL, '2026-12-02 09:15:00'),
(9, 'a1b2c3d4e5f60009', 'A-009', 9, '2026-12-02', 'Herman Syah', '1987-08-18', 'Wongsorejo, Banyuwangi', NULL, 4, 'menunggu', 'menunggu', NULL, NULL, NULL, '2026-12-02 09:28:00'),
(10, '866ee091b259e695', 'A-001', 1, '2026-12-03', 'Ardishah AR', '2017-06-13', 'kebalenan', NULL, 4, 'selesai', 'menunggu', NULL, NULL, NULL, '2026-12-02 22:09:22'),
(11, 'SIMe9614b57b190a', 'A-001', 1, '2026-07-03', 'Ahmad Fauzi', NULL, 'Kalipuro, Banyuwangi', '081234560001', 1, 'selesai', 'disetujui', NULL, 1, '2026-07-04 10:00:00', '2026-07-03 08:15:00'),
(12, 'SIM4e766e8ce41ed', 'A-001', 1, '2026-07-08', 'Budi Santoso', NULL, 'Giri, Banyuwangi', '081234560002', 3, 'selesai', 'disetujui', NULL, 1, '2026-07-09 11:30:00', '2026-07-08 09:20:00'),
(13, 'SIMe298b71dcfe94', 'A-001', 1, '2026-07-15', 'Rizky Pratama', NULL, 'Glagah, Banyuwangi', '081234560003', 2, 'selesai', 'disetujui', NULL, 2, '2026-07-16 09:10:00', '2026-07-15 10:05:00'),
(14, 'SIM9806d219dde2a', 'A-001', 1, '2026-07-21', 'Dewi Lestari', NULL, 'Rogojampi, Banyuwangi', '081234560004', 4, 'selesai', 'disetujui', NULL, 2, '2026-07-22 14:00:00', '2026-07-21 13:40:00'),
(15, 'SIM6af721f8153f9', 'A-001', 1, '2026-07-27', 'Hendra Wijaya', NULL, 'Muncar, Banyuwangi', '081234560005', 1, 'selesai', 'ditolak', 'Foto tidak sesuai ketentuan', 1, '2026-07-28 10:20:00', '2026-07-27 08:50:00'),
(16, 'SIM5be35c27d6858', 'A-001', 1, '2026-08-02', 'Siti Rahmawati', NULL, 'Genteng, Banyuwangi', '081234560006', 3, 'selesai', 'disetujui', NULL, 1, '2026-08-03 10:15:00', '2026-08-02 09:00:00'),
(17, 'SIM1c5aa4765b434', 'A-001', 1, '2026-08-09', 'Agus Setiawan', NULL, 'Srono, Banyuwangi', '081234560007', 2, 'selesai', 'disetujui', NULL, 2, '2026-08-10 09:45:00', '2026-08-09 10:30:00'),
(18, 'SIM08aed8acf1173', 'A-001', 1, '2026-08-14', 'Fajar Nugroho', NULL, 'Kabat, Banyuwangi', '081234560008', 1, 'selesai', 'disetujui', NULL, 1, '2026-08-15 13:00:00', '2026-08-14 08:25:00'),
(19, 'SIM29891e3854043', 'A-001', 1, '2026-08-20', 'Rina Anggraini', NULL, 'Kalipuro, Banyuwangi', '081234560009', 4, 'selesai', 'disetujui', NULL, 2, '2026-08-21 10:00:00', '2026-08-20 11:10:00'),
(20, 'SIM0c0d5cc66635a', 'A-001', 1, '2026-08-26', 'Doni Kurniawan', NULL, 'Wongsorejo, Banyuwangi', '081234560010', 3, 'selesai', 'ditolak', 'Dokumen masa layar tidak lengkap', 1, '2026-08-27 09:30:00', '2026-08-26 14:00:00'),
(21, 'SIM640810136d2b5', 'A-001', 1, '2026-09-04', 'Yusuf Hidayat', NULL, 'Giri, Banyuwangi', '081234560011', 1, 'selesai', 'disetujui', NULL, 1, '2026-09-05 10:10:00', '2026-09-04 08:40:00'),
(22, 'SIMff41e2ebf7bec', 'A-001', 1, '2026-09-11', 'Nur Aini', NULL, 'Glagah, Banyuwangi', '081234560012', 2, 'selesai', 'disetujui', NULL, 2, '2026-09-12 11:00:00', '2026-09-11 09:55:00'),
(23, 'SIM817d2eaf79a1b', 'A-001', 1, '2026-09-18', 'Bayu Saputra', NULL, 'Muncar, Banyuwangi', '081234560013', 4, 'selesai', 'disetujui', NULL, 1, '2026-09-19 09:40:00', '2026-09-18 10:20:00'),
(24, 'SIMb3dc55ffb996e', 'A-001', 1, '2026-09-25', 'Eko Prasetyo', NULL, 'Rogojampi, Banyuwangi', '081234560014', 1, 'selesai', 'ditolak', 'Data identitas tidak valid', 2, '2026-09-26 10:30:00', '2026-09-25 13:15:00'),
(25, 'SIMadc4e921e47a4', 'A-001', 1, '2026-10-02', 'Indra Gunawan', NULL, 'Kalipuro, Banyuwangi', '081234560015', 3, 'selesai', 'disetujui', NULL, 1, '2026-10-03 09:20:00', '2026-10-02 08:30:00'),
(26, 'SIMfa3fff1b59b68', 'A-001', 1, '2026-10-09', 'Putri Maharani', NULL, 'Genteng, Banyuwangi', '081234560016', 1, 'selesai', 'disetujui', NULL, 2, '2026-10-10 11:15:00', '2026-10-09 10:45:00'),
(27, 'SIMb4baeee0d571c', 'A-001', 1, '2026-10-16', 'Rudi Hartono', NULL, 'Srono, Banyuwangi', '081234560017', 2, 'selesai', 'disetujui', NULL, 1, '2026-10-17 10:05:00', '2026-10-16 09:10:00'),
(28, 'SIM926a28662c69c', 'A-001', 1, '2026-10-22', 'Wahyu Ramadhan', NULL, 'Kabat, Banyuwangi', '081234560018', 4, 'selesai', 'disetujui', NULL, 2, '2026-10-23 13:30:00', '2026-10-22 11:35:00'),
(29, 'SIM5cb33fb40c50e', 'A-001', 1, '2026-10-29', 'Galih Permana', NULL, 'Giri, Banyuwangi', '081234560019', 2, 'selesai', 'ditolak', 'Sijil sebelumnya belum di-off', 1, '2026-10-30 09:00:00', '2026-10-29 14:20:00'),
(30, 'SIMa9ab182c6bd45', 'A-001', 1, '2026-11-05', 'Arif Rahman', NULL, 'Glagah, Banyuwangi', '081234560020', 1, 'selesai', 'disetujui', NULL, 1, '2026-11-06 10:40:00', '2026-11-05 08:20:00'),
(31, 'SIMc157cb949bb8b', 'A-001', 1, '2026-11-12', 'Lina Marlina', NULL, 'Muncar, Banyuwangi', '081234560021', 3, 'selesai', 'disetujui', NULL, 2, '2026-11-13 11:20:00', '2026-11-12 09:35:00'),
(32, 'SIM1a2e293c0a0b4', 'A-001', 1, '2026-11-18', 'Teguh Wibowo', NULL, 'Rogojampi, Banyuwangi', '081234560022', 4, 'selesai', 'ditolak', 'Buku pelaut lama sudah kedaluwarsa > 1 tahun', 1, '2026-11-19 09:50:00', '2026-11-18 10:15:00'),
(33, 'SIM0007a1c000021', 'A-001', 1, '2026-11-24', 'Dimas Aditya', NULL, 'Kalipuro, Banyuwangi', '081234560023', 1, 'tidak_hadir', 'menunggu', NULL, NULL, NULL, '2026-11-24 08:45:00'),
(34, 'SIM0007a1c000022', 'A-001', 1, '2026-11-25', 'Sri Wahyuni', NULL, 'Genteng, Banyuwangi', '081234560024', 2, 'tidak_hadir', 'menunggu', NULL, NULL, NULL, '2026-11-25 10:10:00'),
(35, 'SIM0007a1c000023', 'A-001', 1, '2026-11-26', 'Andi Firmansyah', NULL, 'Wongsorejo, Banyuwangi', '081234560025', 3, 'selesai', 'disetujui', NULL, NULL, NULL, '2026-11-26 09:05:00'),
(42, '8921b7e756e474ea', 'A-002', 2, '2026-12-03', 'trias', '2022-02-05', 'ketapang', NULL, 4, 'tidak_hadir', 'menunggu', NULL, NULL, NULL, '2026-12-03 01:11:13'),
(43, '4cb2d3e4075e7be9', 'A-001', 1, '2026-12-07', 'septryasa', '2017-01-17', 'ketapang', NULL, 4, 'selesai', 'menunggu', NULL, NULL, NULL, '2026-12-05 21:10:52');

ALTER TABLE `antrean` AUTO_INCREMENT = 44;