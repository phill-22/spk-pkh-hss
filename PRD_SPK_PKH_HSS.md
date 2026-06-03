# Product Requirements Document (PRD)
## Sistem Pendukung Keputusan Penentuan Penerima Bantuan PKH
### Dinas Sosial Kabupaten Hulu Sungai Selatan

---

## 1. Ringkasan Produk (Product Overview)

| Atribut | Detail |
|---------|--------|
| **Nama Produk** | SPK Penentuan PKH (Sistem Pendukung Keputusan Penentuan Penerima Bantuan Program Keluarga Harapan) |
| **Versi** | 1.0.0 |
| **Platform** | Aplikasi Web (Browser-based) |
| **Teknologi** | PHP 8.1+ (Native OOP PDO), MySQL/MariaDB, HTML/CSS/JS, Chart.js |
| **Arsitektur** | Monolitik MVC-like (Classes + Pages + Includes) |
| **Target Pengguna** | Dinas Sosial Kabupaten Hulu Sungai Selatan |
| **Metode SPK** | SAW (Simple Additive Weighting) + VIKOR, dengan pembobotan ROC (Rank Order Centroid) |

---

## 2. Latar Belakang & Masalah

### 2.1 Latar Belakang
Program Keluarga Harapan (PKH) merupakan program bantuan sosial bersyarat dari pemerintah yang ditujukan kepada keluarga miskin dan rentan. Proses seleksi penerima PKH di Dinas Sosial Kab. Hulu Sungai Selatan selama ini masih dilakukan secara manual oleh petugas, sehingga rawan terhadap subjektivitas, inkonsistensi penilaian, dan memakan waktu yang lama.

### 2.2 Permasalahan
1. Proses penentuan penerima bantuan PKH masih bersifat subjektif dan manual
2. Belum ada standarisasi kriteria dan pembobotan dalam menilai kelayakan calon penerima
3. Tidak ada mekanisme evaluasi untuk mengukur akurasi keputusan yang diambil
4. Kesulitan dalam membuat laporan yang terstruktur dan akuntabel
5. Tidak ada sistem yang mendukung verifikasi berjenjang oleh pimpinan

### 2.3 Solusi
Membangun Sistem Pendukung Keputusan berbasis web yang mengimplementasikan metode **SAW** dan **VIKOR** dengan pembobotan **ROC** untuk menghasilkan perangkingan calon penerima PKH secara objektif, transparan, dan terukur.

---

## 3. Tujuan Produk

| # | Tujuan | Indikator Keberhasilan |
|---|--------|----------------------|
| 1 | Mengotomasi proses seleksi penerima PKH | Seluruh proses perhitungan berjalan otomatis setelah data diinput |
| 2 | Menghasilkan rekomendasi berbasis dua metode SPK (SAW & VIKOR) | Sistem menampilkan perangkingan dari kedua metode secara step-by-step |
| 3 | Menyediakan mekanisme evaluasi akurasi | Modul evaluasi menghitung Exact Match, Top-N Match, dan Spearman Correlation |
| 4 | Mendukung proses verifikasi berjenjang | Pimpinan dapat memverifikasi (Setuju/Tolak/Survei Ulang) per alternatif |
| 5 | Menghasilkan laporan resmi berformat PDF | Minimal 12 jenis laporan tersedia termasuk Berita Acara |

---

## 4. Aktor & Hak Akses (Role-Based Access Control)

### 4.1 Tabel Aktor

| Aktor | Kode Role | Deskripsi |
|-------|-----------|-----------|
| **Administrator** | `admin` | Mengelola seluruh fitur teknis sistem, termasuk manajemen pengguna, kriteria, dan log aktivitas |
| **Petugas** | `petugas` | Menginput data calon penerima, kriteria, nilai alternatif, dan melihat hasil perhitungan |
| **Pimpinan** | `pimpinan` | Melihat dashboard eksekutif, memverifikasi kelayakan calon penerima, dan mencetak laporan PDF |

### 4.2 Matriks Hak Akses

| Modul / Fitur | Admin | Petugas | Pimpinan |
|---------------|:-----:|:-------:|:--------:|
| Dashboard Eksekutif | ✅ | ✅ | ✅ |
| Manajemen Pengguna | ✅ | ❌ | ❌ |
| Log Aktivitas | ✅ | ❌ | ❌ |
| Kriteria & Bobot ROC | ✅ | ✅ | 🔍 (lihat saja) |
| Pengaturan Penilaian (SubKriteria) | ✅ | ❌ | ❌ |
| Periode Penilaian | ✅ | ✅ | 🔍 (lihat saja) |
| Calon Penerima (Alternatif) | ✅ | ✅ | 🔍 (lihat saja) |
| Input Nilai Alternatif | ✅ | ✅ | ❌ |
| Perhitungan SAW | ✅ | ✅ | ❌ |
| Perhitungan VIKOR | ✅ | ✅ | ❌ |
| Perbandingan Hasil SAW vs VIKOR | ✅ | ✅ | ❌ |
| Evaluasi Akurasi | ✅ | ✅ | ✅ |
| Verifikasi Kelayakan | ✅ | ✅ | ✅ |
| Laporan & Berita Acara (PDF) | ✅ | ✅ | ✅ |
| Rangking Keseluruhan | ✅ | ✅ | ✅ |

---

## 5. Fitur & Spesifikasi Fungsional

### 5.1 Modul Autentikasi & Otorisasi
- **F-AUTH-01**: Login menggunakan username dan password (bcrypt hash)
- **F-AUTH-02**: Session-based authentication dengan PHP native session
- **F-AUTH-03**: Role-based access control (RBAC) dengan 3 role: admin, petugas, pimpinan
- **F-AUTH-04**: Redirect otomatis ke halaman login jika session expired
- **F-AUTH-05**: Pencatatan log aktivitas login/logout

### 5.2 Modul Dashboard Eksekutif
- **F-DASH-01**: Widget ringkasan: Total Calon Penerima, Disetujui Pimpinan, Menunggu Verifikasi, Akurasi VIKOR
- **F-DASH-02**: Doughnut chart status verifikasi (Disetujui/Ditolak/Menunggu) — Chart.js
- **F-DASH-03**: Bar chart perbandingan akurasi SAW vs VIKOR (Exact Match %)
- **F-DASH-04**: Bar chart tren calon penerima per bulan dengan filter tahun
- **F-DASH-05**: Tabel log aktivitas terbaru (5 terakhir)

### 5.3 Modul Manajemen Pengguna
- **F-USER-01**: CRUD pengguna (username, password, nama lengkap, role)
- **F-USER-02**: Hashing password dengan `PASSWORD_BCRYPT`
- **F-USER-03**: Hanya Admin yang dapat mengakses modul ini

### 5.4 Modul Periode Penilaian
- **F-PER-01**: CRUD periode penilaian (nama, bulan, tahun, status)
- **F-PER-02**: Status periode: aktif, selesai, arsip
- **F-PER-03**: Validasi duplikasi bulan+tahun (unique constraint)
- **F-PER-04**: Filter dropdown global di header untuk memilih periode aktif
- **F-PER-05**: Menampilkan jumlah alternatif per periode

### 5.5 Modul Kriteria & Bobot ROC
- **F-KRIT-01**: CRUD kriteria penilaian (kode, nama, tipe benefit/cost, tipe input, keterangan)
- **F-KRIT-02**: Ranking kriteria via drag-and-drop (sortable UI)
- **F-KRIT-03**: Perhitungan bobot otomatis menggunakan metode ROC: `W_k = (1/n) × Σ(1/i) untuk i dari k sampai n`
- **F-KRIT-04**: Re-kalkulasi bobot otomatis saat ranking berubah, kriteria ditambah/dihapus
- **F-KRIT-05**: Verifikasi bahwa total bobot = 1 (dengan toleransi 0.001)
- **F-KRIT-06**: Tampilan step-by-step formula perhitungan ROC
- **F-KRIT-07**: Toggle status aktif/nonaktif kriteria
- **F-KRIT-08**: Default 6 kriteria: Penghasilan (C1), Kondisi Rumah (C2), Jumlah Tanggungan (C3), Material Dinding (C4), Material Lantai (C5), Status Pekerjaan (C6)

### 5.6 Modul Pengaturan Penilaian (Sub-Kriteria / Rule Engine)
- **F-SUB-01**: Definisi aturan penilaian per kriteria (tipe: range angka atau teks)
- **F-SUB-02**: Rule engine untuk mapping raw data ke skor standar
- **F-SUB-03**: Dukungan tipe input: angka, teks, rupiah
- **F-SUB-04**: Konversi otomatis format Indonesia (Rp, titik, koma)

### 5.7 Modul Calon Penerima (Alternatif)
- **F-ALT-01**: CRUD data calon penerima (NIK, Nama KK, Alamat, No. HP)
- **F-ALT-02**: Data terkait periode tertentu (relasi foreign key)
- **F-ALT-03**: Validasi NIK unik per periode
- **F-ALT-04**: Import data dari file CSV (dengan validasi header & duplikasi)
- **F-ALT-05**: Pencarian data (nama, NIK, alamat)
- **F-ALT-06**: Upload foto rumah (tipe: depan, samping, dalam, lainnya)

### 5.8 Modul Input Nilai Alternatif
- **F-NIL-01**: Input nilai mentah per alternatif per kriteria
- **F-NIL-02**: Auto-mapping nilai via rule engine SubKriteria
- **F-NIL-03**: Bulk input (satu alternatif, semua kriteria sekaligus)
- **F-NIL-04**: Validasi kelengkapan data sebelum perhitungan
- **F-NIL-05**: Dukungan sumber nilai: manual dan CV (Computer Vision — *dinonaktifkan*)
- **F-NIL-06**: Tampilan matriks keputusan awal (tabel silang alternatif × kriteria)

### 5.9 Modul Perhitungan SAW
- **F-SAW-01**: Perhitungan otomatis metode Simple Additive Weighting
- **F-SAW-02**: Langkah-langkah yang ditampilkan:
  - Matriks keputusan awal (X)
  - Min/Max per kriteria
  - Matriks normalisasi (R): benefit = x/max, cost = min/x
  - Matriks terbobot (V = R × W)
  - Nilai preferensi (Σ Vi)
  - Perangkingan (descending by preferensi)
- **F-SAW-03**: Simpan hasil ke tabel `hasil_saw`

### 5.10 Modul Perhitungan VIKOR
- **F-VIK-01**: Perhitungan otomatis metode VIKOR
- **F-VIK-02**: Langkah-langkah yang ditampilkan:
  - Menentukan f* (best) dan f- (worst) per kriteria
  - Menghitung nilai S (Utility Measure) dan R (Regret Measure)
  - Menghitung nilai Q (Indeks VIKOR): `Q = v(S-S*)/(S⁻-S*) + (1-v)(R-R*)/(R⁻-R*)`
  - Parameter v = 0.5 (default)
  - Perangkingan (ascending by Q — Q terkecil terbaik)
- **F-VIK-03**: Pengecekan kondisi solusi kompromi:
  - **C1 (Acceptable Advantage)**: Q(A₂) - Q(A₁) ≥ DQ, dimana DQ = 1/(m-1)
  - **C2 (Acceptable Stability)**: A₁ harus juga terbaik di S atau R
- **F-VIK-04**: Simpan hasil ke tabel `hasil_vikor`

### 5.11 Modul Perbandingan Hasil
- **F-COMP-01**: Tampilkan ranking SAW dan VIKOR berdampingan per alternatif
- **F-COMP-02**: Hitung selisih peringkat (|Rank SAW - Rank VIKOR|)

### 5.12 Modul Evaluasi Akurasi
- **F-EVAL-01**: Input data keputusan manual (ground truth) dari expert Dinas Sosial
- **F-EVAL-02**: Metrik evaluasi:
  - **Exact Match (%)**: % alternatif yang peringkatnya identik antara sistem dan manual
  - **Top-N Match (%)**: % overlap kelompok layak (top-N) sistem vs manual
  - **Spearman Rank Correlation (ρ)**: `ρ = 1 - (6 × Σdi²) / (n × (n²-1))`
- **F-EVAL-03**: Evaluasi terpisah untuk metode SAW dan VIKOR
- **F-EVAL-04**: Detail tabel perbandingan ranking per alternatif
- **F-EVAL-05**: Simpan hasil evaluasi ke tabel `evaluasi`

### 5.13 Modul Verifikasi Kelayakan
- **F-VER-01**: Daftar calon penerima beserta ranking SAW, VIKOR, dan nilai
- **F-VER-02**: Status verifikasi: Menunggu, Disetujui, Ditolak, Survei Ulang
- **F-VER-03**: Input catatan verifikasi per alternatif
- **F-VER-04**: Bulk approve (setujui otomatis Top-N teratas)
- **F-VER-05**: Filter berdasarkan status verifikasi
- **F-VER-06**: Statistik verifikasi (total, disetujui, ditolak, survei ulang, menunggu)
- **F-VER-07**: Pencatatan verifikator dan waktu verifikasi

### 5.14 Modul Laporan & Berita Acara (PDF)
- **F-LAP-01**: 12 jenis laporan yang dapat dicetak:

| No | Kode | Nama Laporan | Kategori |
|----|------|--------------|----------|
| 1 | LAP-SAW | Laporan Hasil Perhitungan SAW | Perhitungan |
| 2 | LAP-VIKOR | Laporan Hasil Perhitungan VIKOR | Perhitungan |
| 3 | LAP-EVAL | Laporan Evaluasi Akurasi Sistem | Evaluasi |
| 4 | LAP-BA | Berita Acara Penetapan Penerima PKH | Keputusan |
| 5 | LAP-TOLAK | Laporan Calon Penerima Ditolak | Verifikasi |
| 6 | LAP-SURVEI | Laporan Permintaan Survei Ulang | Verifikasi |
| 7 | LAP-MATRIKS | Laporan Matriks Keputusan Awal | Data |
| 8 | LAP-KOMP | Laporan Komparasi SAW vs VIKOR | Perhitungan |
| 9 | LAP-SOLUSI | Laporan Solusi Kompromi VIKOR | Perhitungan |
| 10 | LAP-MANUAL | Laporan Keputusan Manual (Ground Truth) | Evaluasi |
| 11 | LAP-STAT | Laporan Rekapitulasi Status Kelayakan | Keputusan |
| 12 | LAP-RIWAYAT | Laporan Riwayat Verifikasi | Verifikasi |

- **F-LAP-02**: Format laporan dengan kop surat resmi Dinas Sosial Kab. HSS
- **F-LAP-03**: Tanda tangan Kepala Dinas Sosial
- **F-LAP-04**: Footer timestamp otomatis
- **F-LAP-05**: Output PDF via Dompdf (fallback: HTML print-friendly via Ctrl+P)

### 5.15 Modul Log Aktivitas
- **F-LOG-01**: Pencatatan otomatis seluruh aktivitas pengguna (login, logout, CRUD)
- **F-LOG-02**: Data yang dicatat: user_id, aksi, keterangan, IP address, timestamp
- **F-LOG-03**: Tampilan daftar log dengan filter dan pagination

---

## 6. Arsitektur Teknis

### 6.1 Technology Stack

| Layer | Teknologi |
|-------|-----------|
| **Backend** | PHP 8.1+ (Native OOP, tanpa framework) |
| **Database** | MySQL 8.0 / MariaDB 10.x |
| **Database Abstraction** | PDO (PHP Data Objects) — Singleton Pattern |
| **Frontend** | HTML5, CSS3 (Custom), JavaScript (Vanilla) |
| **Charting** | Chart.js |
| **Font** | Google Fonts (Inter) |
| **Icons** | Font Awesome |
| **PDF Generation** | Dompdf (opsional) + Browser Print (fallback) |
| **Server** | Apache/Nginx (disarankan: XAMPP/Laragon) |

### 6.2 Struktur Direktori

```
spk-pkh-hss/
├── index.php                  # Halaman login (entry point)
├── logout.php                 # Handler logout
├── set_periode.php            # Handler set periode aktif via session
├── seed_data.php              # Seeder data dummy
├── config/
│   ├── app.php                # Konfigurasi aplikasi & helper
│   └── database.php           # Konfigurasi koneksi database (PDO)
├── classes/                   # Business Logic Layer (Model)
│   ├── Database.php           # Singleton PDO wrapper
│   ├── Auth.php               # Autentikasi & otorisasi
│   ├── Periode.php            # CRUD & logic periode
│   ├── Kriteria.php           # CRUD & logic kriteria
│   ├── SubKriteria.php        # Rule engine sub-kriteria
│   ├── ROC.php                # Perhitungan bobot ROC
│   ├── Alternatif.php         # CRUD calon penerima + CSV import
│   ├── NilaiAlternatif.php    # Input & matriks nilai
│   ├── SAW.php                # Algoritma SAW
│   ├── VIKOR.php              # Algoritma VIKOR
│   ├── Evaluasi.php           # Evaluasi akurasi
│   ├── Verifikasi.php         # Verifikasi kelayakan
│   └── Laporan.php            # Generator laporan HTML/PDF
├── includes/                  # Template partials
│   ├── header.php             # Header, navbar, periode selector
│   ├── sidebar.php            # Navigasi sidebar (role-based)
│   └── footer.php             # Footer
├── pages/                     # Presentation Layer (Views)
│   ├── dashboard.php
│   ├── users/
│   ├── log_aktivitas/
│   ├── kriteria/
│   ├── periode/
│   ├── alternatif/
│   ├── nilai/
│   ├── perhitungan/
│   ├── evaluasi/
│   ├── verifikasi/
│   └── laporan/
├── assets/                    # Static assets (CSS, JS, images)
├── uploads/                   # Upload foto rumah
├── database/
│   └── spk_pkh.sql            # Database schema + seed data
└── vendor/                    # Dompdf (optional dependency)
```

### 6.3 Design Pattern yang Digunakan

| Pattern | Implementasi |
|---------|-------------|
| **Singleton** | `Database.php` — single PDO connection |
| **Active Record-like** | Setiap class di `classes/` mengenkapsulasi query SQL sendiri |
| **Template Method** | `Laporan.php` — `getBaseHtml()` + `endBaseHtml()` sebagai template |
| **Strategy** | SAW dan VIKOR sebagai dua strategi perhitungan terpisah |
| **Rule Engine** | `SubKriteria.php` — mapping raw input ke skor via aturan |

---

## 7. Rancangan Basis Data

### 7.1 Entity-Relationship

Sistem memiliki **12 tabel** utama:

| No | Tabel | Fungsi | Relasi |
|----|-------|--------|--------|
| 1 | `users` | Data pengguna sistem | – |
| 2 | `periode` | Periode penilaian (bulan+tahun) | – |
| 3 | `kriteria` | Kriteria penilaian | – |
| 4 | `sub_kriteria` | Aturan penilaian per kriteria | FK → kriteria |
| 5 | `alternatif` | Data calon penerima PKH | FK → periode |
| 6 | `foto_rumah` | Foto rumah calon penerima | FK → alternatif |
| 7 | `hasil_cv` | Hasil analisis Computer Vision | FK → foto_rumah, alternatif |
| 8 | `nilai_alternatif` | Nilai/skor per alternatif per kriteria | FK → alternatif, kriteria |
| 9 | `hasil_saw` | Hasil perhitungan SAW | FK → periode, alternatif |
| 10 | `hasil_vikor` | Hasil perhitungan VIKOR | FK → periode, alternatif |
| 11 | `data_manual` | Keputusan manual expert (ground truth) | FK → periode, alternatif |
| 12 | `evaluasi` | Hasil evaluasi akurasi | FK → periode |
| 13 | `verifikasi` | Status verifikasi pimpinan | FK → periode, alternatif, users |
| 14 | `log_aktivitas` | Log aktivitas pengguna | FK → users |

### 7.2 Struktur Tabel Kunci

#### Tabel `kriteria`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | INT(11) PK AI | Primary key |
| kode | VARCHAR(10) UNIQUE | Kode kriteria (C1, C2, ...) |
| nama | VARCHAR(100) | Nama kriteria |
| tipe | ENUM('benefit','cost') | Tipe kriteria |
| ranking | INT(11) | Urutan ranking untuk ROC |
| bobot | DECIMAL(10,6) | Bobot ROC (otomatis) |
| tipe_input | ENUM('teks','angka','rupiah') | Jenis input |
| status | ENUM('aktif','nonaktif') | Status kriteria |

#### Tabel `alternatif`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | INT(11) PK AI | Primary key |
| periode_id | INT(11) FK | Relasi ke periode |
| nik | VARCHAR(20) | NIK Kepala Keluarga |
| nama_kk | VARCHAR(100) | Nama Kepala Keluarga |
| alamat | TEXT | Alamat lengkap |
| no_hp | VARCHAR(20) | Nomor HP |

#### Tabel `hasil_vikor`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | INT(11) PK AI | Primary key |
| periode_id | INT(11) FK | Relasi ke periode |
| alternatif_id | INT(11) FK | Relasi ke alternatif |
| nilai_s | DECIMAL(10,6) | Utility Measure (S) |
| nilai_r | DECIMAL(10,6) | Regret Measure (R) |
| nilai_q | DECIMAL(10,6) | Indeks VIKOR (Q) |
| ranking | INT(11) | Peringkat |
| is_kompromi | TINYINT(1) | Apakah solusi kompromi |

---

## 8. Alur Kerja Utama (User Workflow)

```mermaid
flowchart TD
    A["1. Login ke Sistem"] --> B["2. Buat/Pilih Periode Penilaian"]
    B --> C["3. Setup Kriteria & Ranking ROC"]
    C --> D["4. Setup Aturan Penilaian SubKriteria"]
    D --> E["5. Input Data Calon Penerima"]
    E --> F["6. Input Nilai Alternatif per Kriteria"]
    F --> G["7. Jalankan Perhitungan SAW"]
    F --> H["8. Jalankan Perhitungan VIKOR"]
    G --> I["9. Bandingkan Hasil SAW vs VIKOR"]
    H --> I
    I --> J["10. Input Data Manual Expert"]
    J --> K["11. Jalankan Evaluasi Akurasi"]
    K --> L["12. Pimpinan Verifikasi Kelayakan"]
    L --> M["13. Cetak Laporan & Berita Acara PDF"]
```

---

## 9. Kebutuhan Non-Fungsional

| Aspek | Requirement |
|-------|-------------|
| **Keamanan** | Password di-hash dengan bcrypt, prepared statements (PDO) mencegah SQL injection, session-based auth |
| **Performa** | Mendukung 20+ alternatif per periode tanpa degradasi |
| **Usability** | UI responsif, drag-and-drop ranking, step-by-step perhitungan, dashboard visual |
| **Maintainability** | Kode terstruktur OOP, pemisahan logic (classes) dan view (pages) |
| **Portabilitas** | Cross-platform (Windows/Linux/macOS), dapat dijalankan di XAMPP/Laragon |
| **Auditability** | Log aktivitas lengkap dengan IP address dan timestamp |

---

## 10. Spesifikasi Sistem Minimum

| Komponen | Spesifikasi |
|----------|------------|
| **OS Server** | Windows / Linux / macOS |
| **Web Server** | Apache / Nginx |
| **PHP** | 8.1+ dengan ekstensi: pdo_mysql, mbstring, gd, curl |
| **Database** | MySQL 8.0 / MariaDB 10.x |
| **Browser** | Chrome, Firefox, Edge (versi terbaru) |
| **RAM Server** | Minimum 512 MB |
| **Disk** | Minimum 100 MB (tanpa foto) |

---

## 11. Kriteria Penilaian Default

| Kode | Kriteria | Tipe | Ranking ROC | Bobot (W) |
|------|----------|------|:-----------:|:---------:|
| C1 | Penghasilan | Cost | 1 | 0.408333 |
| C2 | Kondisi Rumah | Benefit | 2 | 0.241667 |
| C3 | Jumlah Tanggungan | Benefit | 3 | 0.158333 |
| C4 | Material Dinding | Cost | 4 | 0.102778 |
| C5 | Material Lantai | Cost | 5 | 0.061111 |
| C6 | Status Pekerjaan | Cost | 6 | 0.027778 |
| | | | **Total** | **1.000000** |

---

## 12. Batasan & Asumsi

### 12.1 Batasan
- Sistem berjalan di jaringan lokal (intranet) Dinas Sosial
- Modul Computer Vision (Roboflow) dinonaktifkan pada versi 1.0
- PDF generation optimal jika library Dompdf terinstal
- Data calon penerima bersifat per-periode (tidak lintas periode)

### 12.2 Asumsi
- Pengguna memiliki akses ke web browser modern
- Data kriteria dan sub-kriteria sudah ditentukan oleh Dinas Sosial
- Keputusan manual (ground truth) tersedia untuk evaluasi akurasi
- Petugas sudah terlatih dalam mengoperasikan sistem

---

## 13. Roadmap & Versi Selanjutnya (Future Enhancement)

| Fitur | Versi Target |
|-------|:------------:|
| Aktivasi modul Computer Vision (Roboflow) untuk deteksi kondisi rumah | v2.0 |
| Integrasi dengan Data Terpadu Kesejahteraan Sosial (DTKS) | v2.0 |
| Notifikasi email/WA untuk pimpinan saat data siap verifikasi | v2.0 |
| Multi-periode comparison dashboard | v2.0 |
| Export data ke Excel/CSV | v1.5 |
| Responsive mobile-first redesign | v1.5 |
| Two-factor authentication (2FA) | v2.0 |

---

*Dokumen ini disusun berdasarkan analisis source code aplikasi SPK-PKH-HSS versi 1.0.0 — Juni 2026*
