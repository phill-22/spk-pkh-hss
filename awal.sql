CREATE DATABASE spk_pkh_hss;
USE spk_pkh_hss;

-- 1. TABEL USERS (Multi-user: admin, petugas, kasi)
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    level ENUM('admin', 'petugas', 'kasi') NOT NULL
);

-- 2. TABEL KRITERIA 
CREATE TABLE kriteria (
    id_kriteria INT AUTO_INCREMENT PRIMARY KEY,
    kode_kriteria VARCHAR(10) NOT NULL UNIQUE,
    nama_kriteria VARCHAR(100) NOT NULL,
    bobot DOUBLE NOT NULL,
    jenis ENUM('benefit', 'cost') NOT NULL
);

-- 3. TABEL CALON PENERIMA (Alternatif)
CREATE TABLE calon_penerima (
    id_calon INT AUTO_INCREMENT PRIMARY KEY,
    id_pendaftaran VARCHAR(20) NOT NULL UNIQUE,
    nama_kepala_keluarga VARCHAR(100) NOT NULL,
    nik VARCHAR(20) NOT NULL UNIQUE,
    alamat TEXT NOT NULL,
    keputusan_manual ENUM('Layak', 'Tidak Layak') DEFAULT NULL, -- Untuk validasi akurasi data real
    status_verifikasi ENUM('Pending', 'Disetujui', 'Ditolak') DEFAULT 'Pending'
);

-- 4. TABEL NILAI MATRIKS (Menghubungkan alternatif dengan kriteria)
CREATE TABLE nilai_alternatif (
    id_nilai INT AUTO_INCREMENT PRIMARY KEY,
    id_calon INT,
    id_kriteria INT,
    nilai DOUBLE NOT NULL,
    FOREIGN KEY (id_calon) REFERENCES calon_penerima(id_calon) ON DELETE CASCADE,
    FOREIGN KEY (id_kriteria) REFERENCES kriteria(id_kriteria) ON DELETE CASCADE
);

-- DATA AWAL SIMULASI (SEEDED DATA)
INSERT INTO users (username, password, nama_lengkap, level) VALUES
('admin', '$2y$10$v7g99XbM2W79m9YvOEmYmO1A.nEbeEshN6tG8pC6.9M3x9XjLgY0y', 'Muhammad Fajar R', 'admin'), -- pass: admin
('petugas', '$2y$10$v7g99XbM2W79m9YvOEmYmO1A.nEbeEshN6tG8pC6.9M3x9XjLgY0y', 'Petugas Lapangan', 'petugas'),
('kasi', '$2y$10$v7g99XbM2W79m9YvOEmYmO1A.nEbeEshN6tG8pC6.9M3x9XjLgY0y', 'Kepala Seksi Dinsos', 'kasi');

INSERT INTO kriteria (kode_kriteria, nama_kriteria, bobot, jenis) VALUES
('C1', 'Kondisi Ekonomi (Penghasilan)', 0.30, 'cost'),
('C2', 'Pekerjaan', 0.20, 'cost'),
('C3', 'Jumlah Tanggungan', 0.30, 'benefit'),
('C4', 'Kondisi Rumah', 0.20, 'benefit');