-- =========================================================
-- database_ksop.sql
-- Database Pelayanan Jasa - KSOP Kelas III Tanjung Wangi
--
-- Cara pakai (phpMyAdmin):
--   1. Buka http://localhost/phpmyadmin
--   2. Klik tab "Import" -> pilih file ini -> klik "Import" / "Kirim"
--   Database "db_ksop" akan dibuat otomatis beserta isinya.
-- =========================================================

CREATE DATABASE IF NOT EXISTS db_ksop
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_ksop;

-- ---------------------------------------------------------
-- 1. Tabel layanan
-- ---------------------------------------------------------
DROP TABLE IF EXISTS antrean;
DROP TABLE IF EXISTS pendaftaran;
DROP TABLE IF EXISTS layanan;

CREATE TABLE layanan (
  id_layanan    INT AUTO_INCREMENT PRIMARY KEY,
  nama_layanan  VARCHAR(100) NOT NULL,
  urutan_tampil INT NOT NULL DEFAULT 0      -- urutan di form antrean
) ENGINE=InnoDB;

INSERT INTO layanan (id_layanan, nama_layanan, urutan_tampil) VALUES
(1, 'Pembuatan Buku Pelaut Online', 1),
(2, 'Sijil On/Off',                 4),
(3, 'Pembuatan Masa Layar',         3),
(4, 'Perpanjangan Buku Pelaut',     2);

-- ---------------------------------------------------------
-- 2. Tabel pendaftaran
--    status: menunggu / disetujui / ditolak
-- ---------------------------------------------------------
CREATE TABLE pendaftaran (
  id_pendaftaran     INT AUTO_INCREMENT PRIMARY KEY,
  nama               VARCHAR(100) NOT NULL,
  alamat             VARCHAR(255) NOT NULL,
  no_telepon         VARCHAR(20)  NOT NULL,
  id_layanan         INT NOT NULL,
  status             ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  keterangan         VARCHAR(255) NULL,          -- alasan jika ditolak
  tanggal_daftar     DATETIME NOT NULL,
  tanggal_verifikasi DATETIME NULL,
  FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan)
) ENGINE=InnoDB;

INSERT INTO pendaftaran
(nama, alamat, no_telepon, id_layanan, status, keterangan, tanggal_daftar, tanggal_verifikasi) VALUES
-- Juli 2026 : 4 disetujui, 1 ditolak
('Ahmad Fauzi',       'Kalipuro, Banyuwangi',  '081234560001', 1, 'disetujui', NULL, '2026-07-03 08:15:00', '2026-07-04 10:00:00'),
('Budi Santoso',      'Giri, Banyuwangi',      '081234560002', 3, 'disetujui', NULL, '2026-07-08 09:20:00', '2026-07-09 11:30:00'),
('Rizky Pratama',     'Glagah, Banyuwangi',    '081234560003', 2, 'disetujui', NULL, '2026-07-15 10:05:00', '2026-07-16 09:10:00'),
('Dewi Lestari',      'Rogojampi, Banyuwangi', '081234560004', 4, 'disetujui', NULL, '2026-07-21 13:40:00', '2026-07-22 14:00:00'),
('Hendra Wijaya',     'Muncar, Banyuwangi',    '081234560005', 1, 'ditolak',   'Foto tidak sesuai ketentuan', '2026-07-27 08:50:00', '2026-07-28 10:20:00'),

-- Agustus 2026 : 4 disetujui, 1 ditolak
('Siti Rahmawati',    'Genteng, Banyuwangi',   '081234560006', 3, 'disetujui', NULL, '2026-08-02 09:00:00', '2026-08-03 10:15:00'),
('Agus Setiawan',     'Srono, Banyuwangi',     '081234560007', 2, 'disetujui', NULL, '2026-08-09 10:30:00', '2026-08-10 09:45:00'),
('Fajar Nugroho',     'Kabat, Banyuwangi',     '081234560008', 1, 'disetujui', NULL, '2026-08-14 08:25:00', '2026-08-15 13:00:00'),
('Rina Anggraini',    'Kalipuro, Banyuwangi',  '081234560009', 4, 'disetujui', NULL, '2026-08-20 11:10:00', '2026-08-21 10:00:00'),
('Doni Kurniawan',    'Wongsorejo, Banyuwangi','081234560010', 3, 'ditolak',   'Dokumen masa layar tidak lengkap', '2026-08-26 14:00:00', '2026-08-27 09:30:00'),

-- September 2026 : 3 disetujui, 1 ditolak
('Yusuf Hidayat',     'Giri, Banyuwangi',      '081234560011', 1, 'disetujui', NULL, '2026-09-04 08:40:00', '2026-09-05 10:10:00'),
('Nur Aini',          'Glagah, Banyuwangi',    '081234560012', 2, 'disetujui', NULL, '2026-09-11 09:55:00', '2026-09-12 11:00:00'),
('Bayu Saputra',      'Muncar, Banyuwangi',    '081234560013', 4, 'disetujui', NULL, '2026-09-18 10:20:00', '2026-09-19 09:40:00'),
('Eko Prasetyo',      'Rogojampi, Banyuwangi', '081234560014', 1, 'ditolak',   'Data identitas tidak valid', '2026-09-25 13:15:00', '2026-09-26 10:30:00'),

-- Oktober 2026 : 4 disetujui, 1 ditolak
('Indra Gunawan',     'Kalipuro, Banyuwangi',  '081234560015', 3, 'disetujui', NULL, '2026-10-02 08:30:00', '2026-10-03 09:20:00'),
('Putri Maharani',    'Genteng, Banyuwangi',   '081234560016', 1, 'disetujui', NULL, '2026-10-09 10:45:00', '2026-10-10 11:15:00'),
('Rudi Hartono',      'Srono, Banyuwangi',     '081234560017', 2, 'disetujui', NULL, '2026-10-16 09:10:00', '2026-10-17 10:05:00'),
('Wahyu Ramadhan',    'Kabat, Banyuwangi',     '081234560018', 4, 'disetujui', NULL, '2026-10-22 11:35:00', '2026-10-23 13:30:00'),
('Galih Permana',     'Giri, Banyuwangi',      '081234560019', 2, 'ditolak',   'Sijil sebelumnya belum di-off', '2026-10-29 14:20:00', '2026-10-30 09:00:00'),

-- November 2026 : 2 disetujui, 1 ditolak, 3 menunggu verifikasi
('Arif Rahman',       'Glagah, Banyuwangi',    '081234560020', 1, 'disetujui', NULL, '2026-11-05 08:20:00', '2026-11-06 10:40:00'),
('Lina Marlina',      'Muncar, Banyuwangi',    '081234560021', 3, 'disetujui', NULL, '2026-11-12 09:35:00', '2026-11-13 11:20:00'),
('Teguh Wibowo',      'Rogojampi, Banyuwangi', '081234560022', 4, 'ditolak',   'Buku pelaut lama sudah kedaluwarsa > 1 tahun', '2026-11-18 10:15:00', '2026-11-19 09:50:00'),
('Dimas Aditya',      'Kalipuro, Banyuwangi',  '081234560023', 1, 'menunggu',  NULL, '2026-11-24 08:45:00', NULL),
('Sri Wahyuni',       'Genteng, Banyuwangi',   '081234560024', 2, 'menunggu',  NULL, '2026-11-25 10:10:00', NULL),
('Andi Firmansyah',   'Wongsorejo, Banyuwangi','081234560025', 3, 'menunggu',  NULL, '2026-11-26 09:05:00', NULL);

-- ---------------------------------------------------------
-- 3. Tabel antrean (diisi dari form antrean.php)
--    status: menunggu / dipanggil / selesai
--    Nomor antrean mulai lagi dari A-001 setiap hari (per tanggal_antre).
--    Data contoh memakai CURDATE() supaya selalu ada antrean "hari ini".
-- ---------------------------------------------------------
CREATE TABLE antrean (
  id_antrean    INT AUTO_INCREMENT PRIMARY KEY,
  kode          CHAR(16)     NOT NULL,          -- kode rahasia untuk link tiket
  nomor_antrian VARCHAR(10)  NOT NULL,          -- contoh: A-007
  urutan        INT          NOT NULL,          -- 7
  tanggal_antre DATE         NOT NULL,          -- hari kedatangan
  nama          VARCHAR(100) NOT NULL,
  tanggal_lahir DATE         NOT NULL,
  alamat        VARCHAR(255) NOT NULL,
  id_layanan    INT          NOT NULL,
  status        ENUM('menunggu','dipanggil','selesai') NOT NULL DEFAULT 'menunggu',
  tanggal       DATETIME     NOT NULL,          -- waktu form dikirim
  UNIQUE KEY uk_kode (kode),
  UNIQUE KEY uk_nomor_harian (tanggal_antre, urutan),
  FOREIGN KEY (id_layanan) REFERENCES layanan(id_layanan)
) ENGINE=InnoDB;

INSERT INTO antrean (kode, nomor_antrian, urutan, tanggal_antre, nama, tanggal_lahir, alamat, id_layanan, status, tanggal) VALUES
('a1b2c3d4e5f60001', 'A-001', 1, CURDATE(), 'Joko Susilo',     '1990-03-12', 'Kalipuro, Banyuwangi',   1, 'selesai',   CONCAT(CURDATE(), ' 07:40:00')),
('a1b2c3d4e5f60002', 'A-002', 2, CURDATE(), 'Mega Puspita',    '1995-07-21', 'Giri, Banyuwangi',       3, 'selesai',   CONCAT(CURDATE(), ' 07:52:00')),
('a1b2c3d4e5f60003', 'A-003', 3, CURDATE(), 'Hadi Purnomo',    '1988-11-02', 'Glagah, Banyuwangi',     2, 'selesai',   CONCAT(CURDATE(), ' 08:05:00')),
('a1b2c3d4e5f60004', 'A-004', 4, CURDATE(), 'Ratna Sari',      '1997-01-30', 'Rogojampi, Banyuwangi',  4, 'selesai',   CONCAT(CURDATE(), ' 08:20:00')),
('a1b2c3d4e5f60005', 'A-005', 5, CURDATE(), 'Bambang Irawan',  '1985-05-17', 'Muncar, Banyuwangi',     1, 'selesai',   CONCAT(CURDATE(), ' 08:34:00')),
('a1b2c3d4e5f60006', 'A-006', 6, CURDATE(), 'Fitri Handayani', '1999-09-09', 'Genteng, Banyuwangi',    3, 'dipanggil', CONCAT(CURDATE(), ' 08:47:00')),
('a1b2c3d4e5f60007', 'A-007', 7, CURDATE(), 'Samsul Arifin',   '1992-12-25', 'Srono, Banyuwangi',      2, 'menunggu',  CONCAT(CURDATE(), ' 09:01:00')),
('a1b2c3d4e5f60008', 'A-008', 8, CURDATE(), 'Yanti Kusuma',    '1994-04-04', 'Kabat, Banyuwangi',      1, 'menunggu',  CONCAT(CURDATE(), ' 09:15:00')),
('a1b2c3d4e5f60009', 'A-009', 9, CURDATE(), 'Herman Syah',     '1987-08-18', 'Wongsorejo, Banyuwangi', 4, 'menunggu',  CONCAT(CURDATE(), ' 09:28:00'));
