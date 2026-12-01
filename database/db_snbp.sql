-- Database schema for Sistem Informasi Pemeringkatan SNBP
-- Dibuat untuk proyek praktikum dan pelatihan pengembangan sistem

CREATE DATABASE IF NOT EXISTS db_snbp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_snbp;

-- --------------------------------------------------------
-- Tabel Users (Admin/Guru Login)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'guru') NOT NULL DEFAULT 'guru',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Tabel Siswa
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS siswa (
    id VARCHAR(12) PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    jeniskelamin ENUM('Pria', 'Wanita') NOT NULL,
    alamat VARCHAR(500) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_siswa_nama (nama)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Tabel Nilai (Per Semester per Mata Pelajaran)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS nilai (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_siswa VARCHAR(12) NOT NULL,
    semester TINYINT UNSIGNED NOT NULL,
    mata_pelajaran VARCHAR(100) NOT NULL,
    nilai_angka DECIMAL(5,2) NOT NULL CHECK (nilai_angka >= 0 AND nilai_angka <= 100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_nilai_siswa FOREIGN KEY (id_siswa) REFERENCES siswa(id) ON DELETE CASCADE,
    CONSTRAINT uq_nilai UNIQUE (id_siswa, semester, mata_pelajaran),
    KEY idx_nilai_mapel (mata_pelajaran)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Tabel SNBP Score (Hasil Perhitungan Akhir)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS snbp_score (
    id_siswa VARCHAR(12) PRIMARY KEY,
    total_nilai DECIMAL(10,2) NOT NULL,
    predikat ENUM('Lulus', 'Tidak Lulus') NOT NULL DEFAULT 'Tidak Lulus',
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_sniswa FOREIGN KEY (id_siswa) REFERENCES siswa(id) ON DELETE CASCADE,
    KEY idx_snbp_score (predikat),
    KEY idx_snbp_total (total_nilai)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Index untuk optimasi query sudah didefinisikan di dalam
-- masing-masing CREATE TABLE agar import bersifat idempoten
-- dan kompatibel dengan MySQL 8 maupun MariaDB.
-- --------------------------------------------------------
-- Data Demo: Admin dan Siswa Contoh
-- --------------------------------------------------------
-- Login default: username = admin, password = admin123 (bcrypt hash)
INSERT INTO users (nama, username, password, role) VALUES
('Administrator', 'admin', '$2y$12$cRVvPjQK7S8iTZlMUV3ec.hDoIl9gu23MZjQeBrxEgi3AUDsmhF2K', 'admin')
ON DUPLICATE KEY UPDATE nama = VALUES(nama), password = VALUES(password), role = VALUES(role);

-- Siswa contoh (5 data)
INSERT INTO siswa (id, nama, jeniskelamin, alamat) VALUES
('S00001', 'Andi Wijaya', 'Pria', 'Jl. Merdeka No. 10, Bandung'),
('S00002', 'Putri Sari', 'Wanita', 'Jl. Pahlawan No. 5, Jakarta'),
('S00003', 'Budi Santoso', 'Pria', 'Jl. Sudirman No. 15, Surabaya'),
('S00004', 'Dewi Lestari', 'Wanita', 'Jl. Gajah Mada No. 20, Yogyakarta'),
('S00005', 'Raka Pratama', 'Pria', 'Jl. Diponegoro No. 8, Semarang')
ON DUPLICATE KEY UPDATE nama = VALUES(nama), jeniskelamin = VALUES(jeniskelamin), alamat = VALUES(alamat);

-- Nilai contoh per siswa (beberapa mata pelajaran per semester)
INSERT INTO nilai (id_siswa, semester, mata_pelajaran, nilai_angka) VALUES
-- S00001: 5 semester, rata-rata diharapkan >= 75 (Lulus)
('S00001', 1, 'Matematika', 85),
('S00001', 1, 'Fisika', 78),
('S00001', 2, 'Kimia', 70),
('S00001', 3, 'Bahasa Indonesia', 90),
('S00001', 4, 'Sejarah', 80),
('S00001', 5, 'PJK', 75),

-- S00002: Rata-rata di bawah 75 (Tidak Lulus)
('S00002', 1, 'Matematika', 60),
('S00002', 1, 'Fisika', 55),
('S00002', 2, 'Kimia', 65),
('S00002', 3, 'Bahasa Indonesia', 70),
('S00002', 4, 'Sejarah', 65),
('S00002', 5, 'PJK', 50),

-- S00003: Rata-rata di atas 75 (Lulus)
('S00003', 1, 'Matematika', 90),
('S00003', 1, 'Fisika', 85),
('S00003', 2, 'Kimia', 88),
('S00003', 3, 'Bahasa Indonesia', 92),
('S00003', 4, 'Sejarah', 80),
('S00003', 5, 'PJK', 85),

-- S00004: Rata-rata di bawah 75 (Tidak Lulus)
('S00004', 1, 'Matematika', 55),
('S00004', 1, 'Fisika', 60),
('S00004', 2, 'Kimia', 58),
('S00004', 3, 'Bahasa Indonesia', 65),
('S00004', 4, 'Sejarah', 55),
('S00004', 5, 'PJK', 45),

-- S00005: Rata-rata di atas 75 (Lulus)
('S00005', 1, 'Matematika', 78),
('S00005', 1, 'Fisika', 82),
('S00005', 2, 'Kimia', 75),
('S00005', 3, 'Bahasa Indonesia', 80),
('S00005', 4, 'Sejarah', 72),
('S00005', 5, 'PJK', 78)
ON DUPLICATE KEY UPDATE nilai_angka = VALUES(nilai_angka);