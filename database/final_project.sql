-- Final Project Pemrograman Website (Modul 3-7)
-- Mahasiswa : Zalsabila Tun N (D121241082)
-- Domain P1 : Janji Temu Klinik (d1 = 2)
-- Batas  P2 : N = (8 mod 3) + 2 = 4 janji aktif per mahasiswa
-- Database  : db_fp_D121241082
-- Akun      : fp_1082 (SELECT, INSERT, UPDATE, DELETE)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+08:00";
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `janji_temu`;
DROP TABLE IF EXISTS `jadwal_praktik`;
DROP TABLE IF EXISTS `mahasiswa`;
DROP TABLE IF EXISTS `poli`;

SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- 1. Tabel Induk: poli
-- --------------------------------------------------------
CREATE TABLE `poli` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nama_poli` VARCHAR(100) NOT NULL,
  `gedung` VARCHAR(100) NOT NULL,
  `lantai` VARCHAR(30) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Tabel Item: jadwal_praktik
-- --------------------------------------------------------
CREATE TABLE `jadwal_praktik` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `poli_id` INT NOT NULL,
  `nama_jadwal` VARCHAR(120) NOT NULL,
  `nama_dokter` VARCHAR(100) NOT NULL,
  `hari_jam` VARCHAR(80) NOT NULL,
  `kuota` INT NOT NULL,
  `gambar` VARCHAR(100) NOT NULL DEFAULT 'poli-umum.webp',
  PRIMARY KEY (`id`),
  KEY `idx_jadwal_poli` (`poli_id`),
  CONSTRAINT `fk_jadwal_poli`
    FOREIGN KEY (`poli_id`) REFERENCES `poli` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Tabel Mahasiswa: mahasiswa
-- --------------------------------------------------------
CREATE TABLE `mahasiswa` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nim` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `prodi` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mahasiswa_nim` (`nim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Tabel Transaksi: janji_temu
-- --------------------------------------------------------
CREATE TABLE `janji_temu` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `jadwal_id` INT NOT NULL,
  `mahasiswa_id` INT NOT NULL,
  `keluhan` VARCHAR(255) NOT NULL,
  `tanggal_daftar` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('aktif', 'selesai') NOT NULL DEFAULT 'aktif',
  PRIMARY KEY (`id`),
  KEY `idx_janji_jadwal` (`jadwal_id`),
  KEY `idx_janji_mahasiswa` (`mahasiswa_id`),
  CONSTRAINT `fk_janji_jadwal`
    FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal_praktik` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT `fk_janji_mahasiswa`
    FOREIGN KEY (`mahasiswa_id`) REFERENCES `mahasiswa` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Data Uji: 3 baris poli (tabel induk)
-- --------------------------------------------------------
INSERT INTO `poli` (`id`, `nama_poli`, `gedung`, `lantai`) VALUES
(1, 'Poli Umum', 'Gedung Klinik Kampus A', 'Lantai 1'),
(2, 'Poli Gigi', 'Gedung Klinik Kampus A', 'Lantai 2'),
(3, 'Poli Kesehatan Mental & Konseling', 'Gedung Layanan Mahasiswa B', 'Lantai 2');

-- --------------------------------------------------------
-- Data Uji: 8 baris jadwal_praktik (tabel item)
-- Catatan:
--   - id = 3 memiliki kuota = 0 (menampilkan modifier BEM .kartu--habis)
--   - id = 6 belum pernah ditransaksikan (untuk uji LEFT JOIN di laporan.sql)
-- --------------------------------------------------------
INSERT INTO `jadwal_praktik` (`id`, `poli_id`, `nama_jadwal`, `nama_dokter`, `hari_jam`, `kuota`, `gambar`) VALUES
(1, 1, 'Konsultasi Umum Pagi', 'dr. Ahmad Fauzi', 'Senin & Rabu, 08:00 - 11:00', 5, 'poli-umum.webp'),
(2, 1, 'Pemeriksaan Umum Siang', 'dr. Ratna Sari', 'Selasa & Kamis, 13:00 - 16:00', 4, 'poli-umum.webp'),
(3, 1, 'Cek Kesehatan & Surat Sehat', 'dr. Hendra Wijaya', 'Jumat, 08:00 - 11:30', 0, 'poli-umum.webp'),
(4, 2, 'Pemeriksaan & Scaling Gigi', 'drg. Nurul Hidayah', 'Senin & Kamis, 09:00 - 12:00', 3, 'poli-gigi.webp'),
(5, 2, 'Tambal & Perawatan Gigi', 'drg. Budi Santoso', 'Rabu, 13:00 - 16:00', 4, 'poli-gigi.webp'),
(6, 2, 'Konsultasi Ortodonti Dasar', 'drg. Maya Kartika', 'Jumat, 13:30 - 16:00', 5, 'poli-gigi.webp'),
(7, 3, 'Konseling Akademik & Stres', 'Siti Rahmawati, M.Psi.', 'Senin & Selasa, 10:00 - 13:00', 3, 'poli-konseling.webp'),
(8, 3, 'Konseling Kesehatan Mental', 'Andi Pratama, M.Psi.', 'Kamis, 10:00 - 14:00', 4, 'poli-konseling.webp');

-- --------------------------------------------------------
-- Data Uji: 5 baris mahasiswa (termasuk Zalsabila Tun N - D121241082)
-- --------------------------------------------------------
INSERT INTO `mahasiswa` (`id`, `nim`, `nama`, `prodi`) VALUES
(1, 'D121241082', 'Zalsabila Tun N', 'Teknik Informatika'),
(2, 'D121241015', 'Muhammad Fajar', 'Teknik Informatika'),
(3, 'D121241033', 'Aulia Rahmadani', 'Sistem Informasi'),
(4, 'D121241058', 'Rizky Ramadhan', 'Teknik Elektro'),
(5, 'D121241071', 'Nadia Putri', 'Teknik Sipil');

-- --------------------------------------------------------
-- Data Uji: 8 baris janji_temu (tabel transaksi)
-- Catatan: jadwal_id = 6 sengaja belum pernah ditransaksikan.
-- --------------------------------------------------------
INSERT INTO `janji_temu` (`id`, `jadwal_id`, `mahasiswa_id`, `keluhan`, `tanggal_daftar`, `status`) VALUES
(1, 1, 1, 'Demam ringan dan pusing sejak kemarin sore', '2026-12-01 08:30:00', 'aktif'),
(2, 4, 1, 'Pembersihan karang gigi rutin semester ini', '2026-12-02 09:15:00', 'aktif'),
(3, 7, 1, 'Konsultasi manajemen waktu persiapan ujian akhir', '2026-12-03 10:00:00', 'selesai'),
(4, 2, 2, 'Batuk dan flu berlangsung selama tiga hari', '2026-12-03 13:20:00', 'aktif'),
(5, 5, 2, 'Gigi geraham kanan bawah terasa ngilu', '2026-12-04 14:00:00', 'selesai'),
(6, 3, 3, 'Pembuatan surat keterangan sehat untuk KKN', '2026-12-05 08:45:00', 'aktif'),
(7, 8, 4, 'Kesulitan tidur menjelang pekan evaluasi proyek', '2026-12-06 11:00:00', 'aktif'),
(8, 1, 5, 'Pemeriksaan tekanan darah dan kebugaran rutin', '2026-12-07 09:00:00', 'selesai');

-- --------------------------------------------------------
-- Referensi Pembuatan Akun Berhak Terbatas (dijalankan oleh admin/root):
--
-- CREATE USER IF NOT EXISTS 'fp_1082'@'localhost' IDENTIFIED BY 'ganti_dengan_sandi';
-- CREATE USER IF NOT EXISTS 'fp_1082'@'127.0.0.1' IDENTIFIED BY 'ganti_dengan_sandi';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON `db_fp_D121241082`.* TO 'fp_1082'@'localhost';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON `db_fp_D121241082`.* TO 'fp_1082'@'127.0.0.1';
-- FLUSH PRIVILEGES;
-- --------------------------------------------------------
