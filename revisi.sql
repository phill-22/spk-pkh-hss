-- 1. Tabel User (Sesuai Tabel 3.3 proposal)
CREATE TABLE tbl_user (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100),
    role ENUM('Admin', 'Petugas', 'Pimpinan') NOT NULL
);

-- 2. Tabel Calon Penerima (Sesuai Tabel 3.4 proposal)
CREATE TABLE tbl_calon_penerima (
    id_calon INT AUTO_INCREMENT PRIMARY KEY,
    nik VARCHAR(16) NOT NULL,
    nama_calon VARCHAR(100) NOT NULL,
    alamat TEXT,
    -- (*) Ditambahkan untuk menampung data riil (keputusan manual instansi) 
    -- sebagai bahan uji akurasi sistem
    keputusan_manual_dinsos ENUM('Layak', 'Tidak Layak') 
);

-- 3. Tabel Kriteria (Sesuai Tabel 3.5 proposal)
CREATE TABLE tbl_kriteria (
    id_kriteria INT AUTO_INCREMENT PRIMARY KEY,
    kode_kriteria VARCHAR(10) NOT NULL,
    nama_kriteria VARCHAR(100) NOT NULL,
    atribut ENUM('Benefit', 'Cost') NOT NULL,
    -- (*) Bobot diletakkan di database agar mudah diubah (Fleksibel)
    bobot FLOAT NOT NULL 
);

-- 4. Tabel Nilai (Sesuai Tabel 3.6 proposal)
CREATE TABLE tbl_nilai (
    id_nilai INT AUTO_INCREMENT PRIMARY KEY,
    id_calon INT,
    id_kriteria INT,
    nilai_angka FLOAT,
    FOREIGN KEY (id_calon) REFERENCES tbl_calon_penerima(id_calon) ON DELETE CASCADE,
    FOREIGN KEY (id_kriteria) REFERENCES tbl_kriteria(id_kriteria) ON DELETE CASCADE
);

-- 5. Tabel Hasil (Sesuai Tabel 3.7 proposal)
CREATE TABLE tbl_hasil (
    id_hasil INT AUTO_INCREMENT PRIMARY KEY,
    id_calon INT,
    nilai_akhir_saw FLOAT,
    ranking_saw INT,
    -- (*) Kolom pembanding untuk menyimpan nilai metode silang (contoh: TOPSIS)
    nilai_akhir_pembanding FLOAT, 
    ranking_pembanding INT,
    tanggal_hitung DATE,
    FOREIGN KEY (id_calon) REFERENCES tbl_calon_penerima(id_calon) ON DELETE CASCADE
);

-- 6. Tabel Verifikasi (Sesuai Tabel 3.8 proposal)
CREATE TABLE tbl_verifikasi (
    id_verifikasi INT AUTO_INCREMENT PRIMARY KEY,
    id_hasil INT,
    id_user_pimpinan INT,
    status_verifikasi ENUM('Disetujui', 'Ditolak', 'Survey Ulang') NOT NULL,
    keterangan TEXT,
    tanggal_verifikasi DATE,
    FOREIGN KEY (id_hasil) REFERENCES tbl_hasil(id_hasil) ON DELETE CASCADE,
    FOREIGN KEY (id_user_pimpinan) REFERENCES tbl_user(id_user) ON DELETE SET NULL
);