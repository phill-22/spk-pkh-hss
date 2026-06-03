# BAHAN SKRIPSI
## Sistem Pendukung Keputusan Penentuan Penerima Bantuan Program Keluarga Harapan (PKH) Menggunakan Metode SAW dan VIKOR dengan Pembobotan ROC
### (Studi Kasus: Dinas Sosial Kabupaten Hulu Sungai Selatan)

---

# BAB I — PENDAHULUAN

## 1.1 Latar Belakang

> **Inti narasi yang harus dikembangkan:**

**Paragraf 1 — Konteks PKH Nasional:**
Program Keluarga Harapan (PKH) merupakan program bantuan sosial bersyarat yang diselenggarakan oleh Kementerian Sosial Republik Indonesia sejak tahun 2007. PKH bertujuan untuk meningkatkan kualitas hidup keluarga miskin dan rentan melalui pemberian bantuan tunai bersyarat di bidang pendidikan dan kesehatan. Berdasarkan data Kementerian Sosial tahun 2025, jumlah penerima PKH di Indonesia mencapai lebih dari 10 juta keluarga.

**Paragraf 2 — Kondisi di Dinas Sosial HSS:**
Dinas Sosial Kabupaten Hulu Sungai Selatan (HSS), Provinsi Kalimantan Selatan, merupakan instansi yang bertanggung jawab dalam proses seleksi dan penentuan calon penerima bantuan PKH di tingkat kabupaten. Saat ini, proses penentuan penerima PKH masih dilakukan secara manual oleh petugas dengan mengandalkan penilaian subjektif berdasarkan pengalaman dan intuisi.

**Paragraf 3 — Permasalahan:**
Proses manual tersebut menimbulkan beberapa permasalahan, di antaranya: (1) subjektivitas dalam penilaian yang dapat menyebabkan ketidakadilan, (2) tidak adanya standarisasi kriteria dan bobot yang jelas, (3) waktu proses yang lama, (4) kesulitan dalam mengaudit dan mempertanggungjawabkan keputusan, serta (5) tidak adanya mekanisme evaluasi untuk mengukur akurasi keputusan.

**Paragraf 4 — Solusi SPK:**
Sistem Pendukung Keputusan (SPK) merupakan sistem informasi berbasis komputer yang dirancang untuk membantu pengambil keputusan dalam menghadapi masalah semi-terstruktur. Dengan mengimplementasikan metode perhitungan yang tepat, SPK dapat menghasilkan rekomendasi yang objektif dan terukur.

**Paragraf 5 — Pemilihan Metode SAW + VIKOR + ROC:**
Metode SAW (Simple Additive Weighting) dipilih karena kesederhanaannya dan kemampuannya dalam menghitung nilai preferensi untuk setiap alternatif. Metode VIKOR (VIseKriterijumska Optimizacija I Kompromisno Resenje) dipilih sebagai pembanding karena kemampuannya menghasilkan solusi kompromi. Pembobotan menggunakan metode ROC (Rank Order Centroid) karena pendekatan ini praktis — hanya membutuhkan urutan ranking kriteria tanpa perlu perbandingan berpasangan.

**Paragraf 6 — Kesimpulan latar belakang:**
Berdasarkan uraian tersebut, penulis mengambil judul penelitian **"Sistem Pendukung Keputusan Penentuan Penerima Bantuan Program Keluarga Harapan (PKH) Menggunakan Metode SAW dan VIKOR dengan Pembobotan ROC (Studi Kasus: Dinas Sosial Kabupaten Hulu Sungai Selatan)"**.

---

## 1.2 Rumusan Masalah

1. Bagaimana merancang dan membangun Sistem Pendukung Keputusan berbasis web untuk menentukan penerima bantuan PKH di Dinas Sosial Kabupaten Hulu Sungai Selatan?
2. Bagaimana mengimplementasikan metode SAW dan VIKOR dengan pembobotan ROC dalam menentukan perangkingan calon penerima bantuan PKH?
3. Bagaimana mengukur tingkat akurasi rekomendasi sistem dibandingkan dengan keputusan manual yang diambil oleh Dinas Sosial?
4. Bagaimana hasil perbandingan akurasi antara metode SAW dan VIKOR dalam menentukan penerima bantuan PKH?

---

## 1.3 Batasan Masalah

1. Sistem dibangun berbasis web menggunakan bahasa pemrograman PHP Native (OOP) dan database MySQL
2. Metode SPK yang digunakan adalah **SAW (Simple Additive Weighting)** dan **VIKOR**, dengan pembobotan **ROC (Rank Order Centroid)**
3. Data yang digunakan adalah data calon penerima PKH di Dinas Sosial Kab. Hulu Sungai Selatan
4. Kriteria penilaian meliputi 6 kriteria: Penghasilan (C1), Kondisi Rumah (C2), Jumlah Tanggungan (C3), Material Dinding (C4), Material Lantai (C5), dan Status Pekerjaan (C6)
5. Sistem memiliki 3 level pengguna: Administrator, Petugas, dan Pimpinan
6. Evaluasi akurasi menggunakan metrik Exact Match, Top-N Match, dan Spearman Rank Correlation
7. Modul Computer Vision (deteksi otomatis kondisi rumah) tidak termasuk dalam lingkup penelitian ini
8. Sistem berjalan di lingkungan jaringan lokal (intranet) Dinas Sosial

---

## 1.4 Tujuan Penelitian

1. Merancang dan membangun Sistem Pendukung Keputusan berbasis web untuk menentukan penerima bantuan PKH pada Dinas Sosial Kabupaten Hulu Sungai Selatan
2. Mengimplementasikan metode SAW dan VIKOR dengan pembobotan ROC ke dalam sistem
3. Mengukur tingkat akurasi rekomendasi sistem terhadap keputusan manual Dinas Sosial menggunakan metrik Exact Match, Top-N Match, dan Spearman Rank Correlation
4. Membandingkan performa metode SAW dan VIKOR dalam menentukan penerima bantuan PKH

---

## 1.5 Manfaat Penelitian

### Manfaat Teoritis
1. Memberikan kontribusi ilmiah dalam penerapan kombinasi metode SAW, VIKOR, dan ROC pada bidang bantuan sosial
2. Menjadi referensi penelitian selanjutnya tentang evaluasi akurasi metode SPK menggunakan multiple metrics

### Manfaat Praktis
1. **Bagi Dinas Sosial HSS**: Menyediakan sistem yang membantu proses seleksi penerima PKH secara objektif, transparan, dan akuntabel
2. **Bagi Petugas**: Mempercepat dan mempermudah proses input data dan perhitungan
3. **Bagi Pimpinan**: Menyediakan dashboard visual dan laporan resmi untuk pengambilan keputusan
4. **Bagi Masyarakat**: Meningkatkan keadilan dalam distribusi bantuan PKH

---

## 1.6 Metode Penelitian

### 1.6.1 Metode Pengumpulan Data
1. **Observasi**: Mengamati secara langsung proses penentuan penerima PKH di Dinas Sosial HSS
2. **Wawancara**: Melakukan wawancara dengan Kepala Seksi dan petugas lapangan untuk memahami kriteria dan alur kerja
3. **Studi Dokumentasi**: Mengumpulkan data calon penerima, formulir penilaian, dan dokumen prosedur operasional standar

### 1.6.2 Metode Pengembangan Sistem
Menggunakan metode **Waterfall** dengan tahapan:
1. **Analisis Kebutuhan** → Identifikasi kebutuhan fungsional dan non-fungsional
2. **Perancangan Sistem** → Desain UML, database, dan antarmuka
3. **Implementasi** → Pengkodean menggunakan PHP, MySQL, HTML/CSS/JS
4. **Pengujian** → Black-box testing dan evaluasi akurasi
5. **Pemeliharaan** → Dokumentasi dan serah terima

### 1.6.3 Metode Analisis
- **Metode SAW** untuk perangkingan berbasis penjumlahan terbobot
- **Metode VIKOR** untuk perangkingan berbasis solusi kompromi
- **Metode ROC** untuk perhitungan bobot kriteria
- **Evaluasi Akurasi** menggunakan Exact Match, Top-N Match, dan Spearman Rank Correlation

---

## 1.7 Sistematika Penulisan

| BAB | Judul | Isi |
|:---:|-------|-----|
| I | PENDAHULUAN | Latar belakang, rumusan masalah, batasan masalah, tujuan, manfaat, metode, dan sistematika penulisan |
| II | TINJAUAN PUSTAKA | Landasan teori (SPK, SAW, VIKOR, ROC, PHP, MySQL, UML), penelitian terkait, dan profil Dinas Sosial HSS |
| III | ANALISIS DAN PERANCANGAN SISTEM | Analisis sistem berjalan, analisis kebutuhan, rancangan model (UML), rancangan basis data, dan rancangan antarmuka |
| IV | IMPLEMENTASI DAN PENGUJIAN | Spesifikasi sistem, langkah pembuatan, hasil tampilan, dan pengujian (black-box + evaluasi akurasi) |
| V | PENUTUP | Kesimpulan dan saran |

---

# BAB II — TINJAUAN PUSTAKA

## 2.1 Landasan Teori

> **Sub-bab yang harus dikembangkan:**

### 2.1.1 Sistem Pendukung Keputusan (SPK)
- Definisi SPK menurut Turban et al., Keen & Morton
- Komponen SPK: Data Management, Model Management, Dialog Management
- Karakteristik dan tujuan SPK
- Tahapan pengambilan keputusan: Intelligence, Design, Choice, Implementation

### 2.1.2 Metode SAW (Simple Additive Weighting)
- Definisi dan konsep dasar SAW (Fishburn, 1967; MacCrimmon, 1968)
- Langkah-langkah perhitungan:
  1. Menentukan kriteria (C) dan alternatif (A)
  2. Membuat matriks keputusan X
  3. Normalisasi matriks R:
     - Benefit: `r_ij = x_ij / max(x_ij)`
     - Cost: `r_ij = min(x_ij) / x_ij`
  4. Menghitung nilai preferensi: `V_i = Σ(w_j × r_ij)`
  5. Perangkingan berdasarkan V_i (descending)
- Kelebihan dan kekurangan SAW

### 2.1.3 Metode VIKOR
- Definisi dan konsep (Opricovic & Tzeng, 2004)
- Langkah-langkah perhitungan:
  1. Menentukan f* (nilai terbaik) dan f⁻ (nilai terburuk) per kriteria
  2. Menghitung Utility Measure (S): `S_i = Σ w_j × (f*_j - f_ij) / (f*_j - f⁻_j)`
  3. Menghitung Regret Measure (R): `R_i = max[w_j × (f*_j - f_ij) / (f*_j - f⁻_j)]`
  4. Menghitung Indeks VIKOR (Q): `Q_i = v(S_i - S*) / (S⁻ - S*) + (1-v)(R_i - R*) / (R⁻ - R*)`
  5. Parameter v = 0.5 (bobot strategi mayoritas)
  6. Perangkingan berdasarkan Q (ascending — terkecil terbaik)
  7. Pengecekan solusi kompromi:
     - **C1 (Acceptable Advantage)**: `Q(A₂) - Q(A₁) ≥ 1/(m-1)`
     - **C2 (Acceptable Stability)**: A₁ juga terbaik di S atau R
- Kelebihan VIKOR: menghasilkan solusi kompromi

### 2.1.4 Metode ROC (Rank Order Centroid)
- Definisi dan konsep (Barron & Barrett, 1996)
- Formula: `W_k = (1/n) × Σ(1/i) untuk i = k sampai n`
- Contoh perhitungan untuk n=6 kriteria
- Kelebihan: hanya butuh urutan ranking, bukan nilai perbandingan

### 2.1.5 Evaluasi Akurasi
- **Exact Match Percentage**: `EM = (jumlah ranking identik / total) × 100%`
- **Top-N Match**: overlap kelompok layak antara sistem dan manual
- **Spearman Rank Correlation**: `ρ = 1 - (6 × Σd²) / (n × (n²-1))`
  - ρ = 1 → korelasi sempurna
  - ρ = 0 → tidak berkorelasi
  - ρ = -1 → korelasi terbalik

### 2.1.6 PHP (Hypertext Preprocessor)
- Bahasa pemrograman server-side
- PHP 8.1+ dengan fitur OOP (Object-Oriented Programming)
- PDO (PHP Data Objects) untuk koneksi database yang aman

### 2.1.7 MySQL
- Sistem manajemen basis data relasional (RDBMS)
- Fitur: ACID compliance, foreign key, stored procedures

### 2.1.8 UML (Unified Modeling Language)
- Use Case Diagram
- Activity Diagram
- Sequence Diagram
- Class Diagram

### 2.1.9 Metode Waterfall
- Tahapan: Requirements → Design → Implementation → Testing → Maintenance

### 2.1.10 Program Keluarga Harapan (PKH)
- Dasar hukum PKH
- Kriteria penerima PKH menurut peraturan pemerintah
- Komponen bantuan PKH

---

## 2.2 Penelitian Terkait

> **Format tabel perbandingan 5 penelitian terdahulu:**

| No | Peneliti (Tahun) | Judul | Metode | Hasil | Perbedaan dengan Penelitian Ini |
|----|-----------------|-------|--------|-------|-------------------------------|
| 1 | [Nama] (20XX) | Penerapan SAW dalam penentuan penerima bantuan sosial | SAW | Akurasi XX% | Tidak ada metode pembanding dan evaluasi akurasi |
| 2 | [Nama] (20XX) | SPK Penerima PKH menggunakan VIKOR | VIKOR | Akurasi XX% | Pembobotan manual, tidak ada evaluasi Spearman |
| 3 | [Nama] (20XX) | Implementasi ROC dan SAW untuk seleksi beasiswa | ROC + SAW | Bobot ROC efektif | Tidak menggunakan VIKOR sebagai pembanding |
| 4 | [Nama] (20XX) | Perbandingan SAW dan VIKOR dalam seleksi karyawan | SAW + VIKOR | VIKOR lebih konsisten | Domain berbeda, tidak ada modul verifikasi pimpinan |
| 5 | [Nama] (20XX) | SPK berbasis web untuk bantuan sosial | SAW | Sistem berjalan baik | Tidak ada evaluasi akurasi dan modul cetak laporan |

> ⚠️ *Tabel di atas harus diisi dengan 5 penelitian nyata yang relevan. Cari di Google Scholar, Sinta, atau repositori kampus.*

---

## 2.3 Profil Objek Penelitian

> **Sub-bab yang harus diisi:**

### 2.3.1 Sejarah Dinas Sosial Kab. Hulu Sungai Selatan
### 2.3.2 Visi dan Misi
### 2.3.3 Struktur Organisasi
### 2.3.4 Tugas Pokok dan Fungsi
### 2.3.5 Lokasi
- Jl. Brigjen H. Hasan Basry No. 5 Kandangan, Kalimantan Selatan
- Telp. (0517) 21059

---

# BAB III — ANALISIS DAN PERANCANGAN SISTEM

## 3.1 Analisis Sistem yang Berjalan

> **Narasi alur kerja manual saat ini:**

Proses penentuan penerima PKH yang sedang berjalan di Dinas Sosial Kab. HSS adalah:
1. Petugas lapangan mengumpulkan data calon penerima secara door-to-door
2. Data dikompilasi dalam lembar kerja (spreadsheet) secara manual
3. Petugas menilai kelayakan berdasarkan pengalaman dan observasi visual
4. Penilaian bersifat subjektif tanpa standar bobot yang jelas
5. Pimpinan mereview dan memutuskan berdasarkan rekapitulasi manual
6. Tidak ada mekanisme evaluasi akurasi keputusan

### Kelemahan Sistem Berjalan:
| No | Kelemahan | Dampak |
|----|-----------|--------|
| 1 | Penilaian subjektif | Potensi ketidakadilan |
| 2 | Tidak ada standarisasi bobot | Inkonsistensi antar petugas |
| 3 | Proses manual dan lambat | Keterlambatan distribusi bantuan |
| 4 | Tidak ada audit trail | Sulit mempertanggungjawabkan keputusan |
| 5 | Tidak ada evaluasi akurasi | Tidak diketahui seberapa tepat keputusan |

---

## 3.2 Analisis Kebutuhan Sistem

### 3.2.1 Kebutuhan Fungsional

| Kode | Kebutuhan | Prioritas |
|------|-----------|:---------:|
| KF-01 | Sistem harus mampu mengelola data pengguna dengan 3 level akses | Tinggi |
| KF-02 | Sistem harus mampu mengelola periode penilaian (CRUD) | Tinggi |
| KF-03 | Sistem harus mampu mengelola kriteria penilaian (CRUD + drag-ranking) | Tinggi |
| KF-04 | Sistem harus menghitung bobot kriteria otomatis menggunakan metode ROC | Tinggi |
| KF-05 | Sistem harus mampu mengelola data calon penerima (CRUD + import CSV) | Tinggi |
| KF-06 | Sistem harus mampu menerima input nilai alternatif per kriteria | Tinggi |
| KF-07 | Sistem harus mampu melakukan perhitungan SAW secara otomatis | Tinggi |
| KF-08 | Sistem harus mampu melakukan perhitungan VIKOR secara otomatis | Tinggi |
| KF-09 | Sistem harus menampilkan perbandingan ranking SAW vs VIKOR | Sedang |
| KF-10 | Sistem harus mampu menerima input keputusan manual dari expert | Sedang |
| KF-11 | Sistem harus menghitung evaluasi akurasi (Exact Match, Top-N, Spearman) | Tinggi |
| KF-12 | Sistem harus memungkinkan pimpinan memverifikasi kelayakan | Tinggi |
| KF-13 | Sistem harus mampu mencetak 12 jenis laporan berformat PDF | Sedang |
| KF-14 | Sistem harus menampilkan dashboard eksekutif dengan grafik | Sedang |
| KF-15 | Sistem harus mencatat log aktivitas pengguna | Rendah |

### 3.2.2 Kebutuhan Non-Fungsional

| Kode | Kebutuhan | Kategori |
|------|-----------|----------|
| KNF-01 | Password harus di-hash menggunakan bcrypt | Keamanan |
| KNF-02 | Query database harus menggunakan prepared statements | Keamanan |
| KNF-03 | Sistem harus responsif dan dapat diakses via browser modern | Usability |
| KNF-04 | Sistem harus dapat menampilkan perhitungan step-by-step | Usability |
| KNF-05 | Waktu respon halaman tidak lebih dari 3 detik | Performa |
| KNF-06 | Sistem harus memiliki tampilan yang profesional | Usability |

---

## 3.3 Rancangan Model Sistem

### 📊 PANDUAN DIAGRAM UML — JUMLAH DAN PENJELASAN

---

### 3.3.1 Use Case Diagram — **1 Diagram, 3 Aktor, 18 Use Case**

#### Alur Penjelasan Use Case Diagram:

```
Use Case Diagram menggambarkan interaksi antara aktor (pengguna) 
dengan fitur-fitur yang tersedia dalam sistem. Terdapat 3 aktor 
utama yaitu Admin, Petugas, dan Pimpinan yang masing-masing memiliki 
hak akses berbeda terhadap use case yang ada.
```

#### Daftar Use Case:

| No | Use Case | Admin | Petugas | Pimpinan |
|----|----------|:-----:|:-------:|:--------:|
| UC-01 | Login | ✅ | ✅ | ✅ |
| UC-02 | Logout | ✅ | ✅ | ✅ |
| UC-03 | Melihat Dashboard | ✅ | ✅ | ✅ |
| UC-04 | Mengelola Pengguna | ✅ | | |
| UC-05 | Melihat Log Aktivitas | ✅ | | |
| UC-06 | Mengelola Kriteria | ✅ | ✅ | |
| UC-07 | Mengatur Ranking & Bobot ROC | ✅ | ✅ | |
| UC-08 | Mengatur Penilaian SubKriteria | ✅ | | |
| UC-09 | Mengelola Periode | ✅ | ✅ | |
| UC-10 | Mengelola Calon Penerima | ✅ | ✅ | |
| UC-11 | Import Data CSV | ✅ | ✅ | |
| UC-12 | Menginput Nilai Alternatif | ✅ | ✅ | |
| UC-13 | Menjalankan Perhitungan SAW | ✅ | ✅ | |
| UC-14 | Menjalankan Perhitungan VIKOR | ✅ | ✅ | |
| UC-15 | Melihat Perbandingan Hasil | ✅ | ✅ | |
| UC-16 | Mengevaluasi Akurasi | ✅ | ✅ | ✅ |
| UC-17 | Memverifikasi Kelayakan | ✅ | ✅ | ✅ |
| UC-18 | Mencetak Laporan PDF | ✅ | ✅ | ✅ |

#### Narasi untuk Skripsi:
> Buatlah **1 diagram Use Case** besar yang menampilkan ketiga aktor (Admin, Petugas, Pimpinan) di sebelah kiri dan kanan sistem. Gunakan relasi `<<include>>` untuk hubungan Login → Dashboard, dan `<<extend>>` untuk fitur opsional seperti Import CSV yang meng-extend Mengelola Calon Penerima.

#### Relasi Khusus:
- UC-01 (Login) **<<include>>** UC-03 (Dashboard) — setelah login otomatis ke dashboard
- UC-10 (Mengelola Calon Penerima) **<<extend>>** UC-11 (Import CSV) — opsional
- UC-06 (Mengelola Kriteria) **<<include>>** UC-07 (Ranking & Bobot ROC) — ranking otomatis
- UC-13 (Perhitungan SAW) + UC-14 (Perhitungan VIKOR) **<<include>>** UC-15 (Perbandingan)

---

### 3.3.2 Activity Diagram — **7 Diagram**

#### Alur Penjelasan Activity Diagram:

```
Activity Diagram menggambarkan alur kerja (workflow) dari setiap proses 
utama dalam sistem. Setiap diagram menunjukkan langkah-langkah aktivitas 
yang dilakukan oleh aktor beserta kondisi percabangan (decision) dan 
penggabungan (merge/join) yang terjadi.
```

#### Daftar 7 Activity Diagram:

| No | Nama Activity Diagram | Aktor | Deskripsi Alur |
|----|----------------------|-------|----------------|
| **AD-01** | **Proses Login** | Semua | Start → Input Username & Password → Validasi Kredensial → [Valid?] → Ya: Set Session & Redirect Dashboard → End / Tidak: Tampilkan Error → Kembali ke Form |
| **AD-02** | **Proses Manajemen Kriteria & ROC** | Admin/Petugas | Start → Tampilkan Daftar Kriteria → [Aksi?] → Tambah/Edit/Hapus Kriteria → Simpan ke DB → Re-order Ranking → Hitung Bobot ROC Otomatis → Update Bobot di DB → Tampilkan Hasil → End |
| **AD-03** | **Proses Input Nilai Alternatif** | Admin/Petugas | Start → Pilih Periode → Pilih Alternatif → Tampilkan Form Nilai per Kriteria → Input Nilai Mentah → Mapping via Rule Engine SubKriteria → Simpan Nilai Ter-mapping ke DB → Cek Kelengkapan Data → End |
| **AD-04** | **Proses Perhitungan SAW** | Admin/Petugas | Start → Ambil Matriks Nilai → Hitung Min/Max per Kriteria → Normalisasi (Benefit/Cost) → Hitung Matriks Terbobot (V = R × W) → Hitung Nilai Preferensi (Σ V) → Urutkan Descending → Simpan Ranking ke DB → Tampilkan Step-by-Step → End |
| **AD-05** | **Proses Perhitungan VIKOR** | Admin/Petugas | Start → Ambil Matriks Nilai → Hitung f* dan f⁻ → Hitung S (Utility) → Hitung R (Regret) → Hitung Q (Indeks) → Urutkan Q Ascending → Cek Solusi Kompromi (C1 & C2) → Simpan ke DB → Tampilkan Step-by-Step → End |
| **AD-06** | **Proses Evaluasi Akurasi** | Admin/Petugas | Start → Ambil Ranking Sistem (SAW/VIKOR) → Ambil Ranking Manual → [Data Lengkap?] → Ya: Hitung Exact Match → Hitung Top-N Match → Hitung Spearman Correlation → Simpan Evaluasi → Tampilkan Hasil → End / Tidak: Tampilkan Peringatan → End |
| **AD-07** | **Proses Verifikasi & Cetak Laporan** | Pimpinan | Start → Login → Buka Verifikasi → Lihat Daftar + Ranking → [Per Alternatif] → Pilih Status (Setuju/Tolak/Survei Ulang) → Input Catatan → Simpan → [Selesai Semua?] → Ya: Buka Laporan → Pilih Jenis Laporan → Generate PDF → Cetak/Download → End |

#### Format Penulisan di Skripsi:
Setiap Activity Diagram harus disertai:
1. **Judul diagram**
2. **Deskripsi naratif** (1-2 paragraf)
3. **Gambar diagram** menggunakan swimlane (partition) jika melibatkan lebih dari 1 aktor
4. **Penjelasan** kondisi percabangan dan alur alternatif

---

### 3.3.3 Sequence Diagram — **6 Diagram**

#### Alur Penjelasan Sequence Diagram:

```
Sequence Diagram menggambarkan interaksi antar objek dalam sistem 
secara kronologis (urutan waktu). Setiap diagram menunjukkan pesan 
(message) yang dikirim dari satu objek ke objek lainnya, termasuk 
parameter dan return value.
```

#### Daftar 6 Sequence Diagram:

| No | Nama Sequence Diagram | Objek yang Terlibat |
|----|----------------------|---------------------|
| **SD-01** | **Login** | Aktor → `index.php` → `Auth` → `Database` → `users` (tabel) |
| **SD-02** | **Kelola Kriteria & Hitung ROC** | Aktor → `kriteria/form.php` → `Kriteria` → `ROC` → `Database` → `kriteria` (tabel) |
| **SD-03** | **Input Nilai Alternatif** | Aktor → `nilai/index.php` → `NilaiAlternatif` → `SubKriteria` (mapValue) → `Database` → `nilai_alternatif` (tabel) |
| **SD-04** | **Perhitungan SAW** | Aktor → `perhitungan/saw.php` → `SAW` → `NilaiAlternatif` (getMatriks) → `Database` → `hasil_saw` (tabel) |
| **SD-05** | **Perhitungan VIKOR** | Aktor → `perhitungan/vikor.php` → `VIKOR` → `NilaiAlternatif` (getMatriks) → `Database` → `hasil_vikor` (tabel) |
| **SD-06** | **Verifikasi Kelayakan** | Pimpinan → `verifikasi/index.php` → `Verifikasi` → `Database` → `verifikasi` (tabel) |

#### Detail Pesan per Sequence Diagram:

**SD-04: Perhitungan SAW**
```
Aktor          → saw.php           : klik "Hitung SAW"
saw.php        → SAW               : calculate(periodeId)
SAW            → NilaiAlternatif   : getMatriksByPeriode(periodeId)
NilaiAlternatif → Database         : query("SELECT ... FROM alternatif")
Database       → NilaiAlternatif   : return data[]
NilaiAlternatif → Database         : query("SELECT ... FROM kriteria")
Database       → NilaiAlternatif   : return kriteria[]
NilaiAlternatif → Database         : query("SELECT ... FROM nilai_alternatif")
Database       → NilaiAlternatif   : return nilai[]
NilaiAlternatif → SAW              : return matriks{kriteria, data}
SAW            → SAW               : hitungMinMax()
SAW            → SAW               : normalisasi(benefit/cost)
SAW            → SAW               : hitungTerbobot(R × W)
SAW            → SAW               : hitungPreferensi(Σ V)
SAW            → SAW               : sortDescending()
SAW            → saw.php           : return hasil{kriteria, weights, minMax, hasil}
saw.php        → SAW               : saveResults(periodeId, hasil)
SAW            → Database          : query("DELETE FROM hasil_saw WHERE ...")
SAW            → Database          : query("INSERT INTO hasil_saw ...")
saw.php        → Aktor             : tampilkan step-by-step
```

---

### 3.3.4 Class Diagram — **1 Diagram, 13 Class**

#### Alur Penjelasan Class Diagram:

```
Class Diagram menggambarkan struktur statis sistem yang terdiri dari 
class-class beserta atribut, method, dan relasi antar class. Diagram 
ini merepresentasikan arsitektur backend (business logic) sistem.
```

#### Daftar 13 Class:

| No | Nama Class | Atribut | Method Utama | Stereotype |
|----|-----------|---------|--------------|------------|
| 1 | **Database** | -instance: Database, -pdo: PDO | +getInstance(), +query(), +lastInsertId() | `<<Singleton>>` |
| 2 | **Auth** | -db: Database | +login(), +logout(), +isLoggedIn(), +getRole(), +checkAccess(), +hashPassword(), +logActivity() | `<<Controller>>` |
| 3 | **Periode** | -db: Database | +getAll(), +getById(), +create(), +update(), +delete(), +getActive(), +count(), +namaBulan() | `<<Model>>` |
| 4 | **Kriteria** | -db: Database | +getAll(), +getActive(), +getById(), +create(), +update(), +delete(), +updateRankingOrder(), +recalculateROC(), +toggleStatus() | `<<Model>>` |
| 5 | **SubKriteria** | -db: Database | +getByKriteriaId(), +create(), +delete(), +mapValue() | `<<Model>>` |
| 6 | **ROC** | -db: Database | +calculateWeights(), +calculateAndSave(), +getStepByStep(), +verifyWeights() | `<<Algorithm>>` |
| 7 | **Alternatif** | -db: Database | +getAll(), +getById(), +create(), +update(), +delete(), +importCSV(), +getNilai() | `<<Model>>` |
| 8 | **NilaiAlternatif** | -db: Database | +getMatriksByPeriode(), +saveNilai(), +saveBulk(), +isDataLengkap() | `<<Model>>` |
| 9 | **SAW** | -db: Database, -nilaiModel: NilaiAlternatif | +calculate(), +saveResults() | `<<Algorithm>>` |
| 10 | **VIKOR** | -db: Database, -nilaiModel: NilaiAlternatif | +calculate(), +saveResults() | `<<Algorithm>>` |
| 11 | **Evaluasi** | -db: Database | +getDataManual(), +saveDataManual(), +evaluate(), +evaluateAndSave(), +spearmanCorrelation() | `<<Model>>` |
| 12 | **Verifikasi** | -db: Database | +getListForVerification(), +setStatus(), +bulkApprove(), +getStats() | `<<Model>>` |
| 13 | **Laporan** | -db: Database | +generateLaporanSAW(), +generateLaporanVIKOR(), +generateBeritaAcara(), +streamPDF() | `<<View>>` |

#### Relasi Antar Class:

```
Database ←——uses—— Auth, Periode, Kriteria, SubKriteria, ROC, 
                   Alternatif, NilaiAlternatif, SAW, VIKOR, 
                   Evaluasi, Verifikasi, Laporan

Kriteria ——uses——→ ROC (recalculateROC memanggil ROC.calculateAndSave)
NilaiAlternatif ——uses——→ SubKriteria (saveNilai memanggil SubKriteria.mapValue)
SAW ——uses——→ NilaiAlternatif (calculate memanggil getMatriksByPeriode)
VIKOR ——uses——→ NilaiAlternatif (calculate memanggil getMatriksByPeriode)
```

#### Relasi dalam Notasi UML:

| Class A | Relasi | Class B | Keterangan |
|---------|--------|---------|------------|
| Database | `<<singleton>>` | — | Self-referencing instance |
| Auth | dependency `..>` | Database | Menggunakan DB untuk query |
| Kriteria | dependency `..>` | ROC | Memanggil recalculate ROC |
| NilaiAlternatif | dependency `..>` | SubKriteria | Memanggil mapValue() |
| SAW | composition `*--` | NilaiAlternatif | Memiliki atribut nilaiModel |
| VIKOR | composition `*--` | NilaiAlternatif | Memiliki atribut nilaiModel |
| All Model Classes | dependency `..>` | Database | Semua class menggunakan Database |

---

### 📊 RINGKASAN JUMLAH DIAGRAM

| Jenis Diagram | Jumlah | Rincian |
|:-------------:|:------:|---------|
| **Use Case** | **1** | 1 diagram besar dengan 3 aktor dan 18 use case |
| **Activity** | **7** | AD-01 s.d AD-07 (Login, Kriteria ROC, Input Nilai, SAW, VIKOR, Evaluasi, Verifikasi) |
| **Sequence** | **6** | SD-01 s.d SD-06 (Login, Kriteria ROC, Input Nilai, SAW, VIKOR, Verifikasi) |
| **Class** | **1** | 1 diagram besar dengan 13 class beserta relasi |
| **TOTAL** | **15 Diagram** | |

---

## 3.4 Rancangan Basis Data

### 3.4.1 Daftar Tabel

| No | Nama Tabel | Jumlah Kolom | Fungsi |
|----|-----------|:------------:|--------|
| 1 | users | 5 | Data pengguna sistem |
| 2 | periode | 5 | Periode penilaian |
| 3 | kriteria | 9 | Kriteria dan bobot |
| 4 | sub_kriteria | 6 | Aturan penilaian |
| 5 | alternatif | 6 | Data calon penerima |
| 6 | foto_rumah | 6 | Foto rumah calon |
| 7 | hasil_cv | 14 | Hasil Computer Vision |
| 8 | nilai_alternatif | 5 | Nilai per alternatif per kriteria |
| 9 | hasil_saw | 5 | Hasil perhitungan SAW |
| 10 | hasil_vikor | 8 | Hasil perhitungan VIKOR |
| 11 | data_manual | 5 | Keputusan manual expert |
| 12 | evaluasi | 5 | Hasil evaluasi akurasi |
| 13 | verifikasi | 6 | Status verifikasi pimpinan |
| 14 | log_aktivitas | 5 | Log aktivitas pengguna |

### 3.4.2 Relasi Antar Tabel (ERD)

> **Buatkan ERD dengan relasi berikut:**

```
periode (1) ────── (M) alternatif
periode (1) ────── (M) hasil_saw
periode (1) ────── (M) hasil_vikor
periode (1) ────── (M) data_manual
periode (1) ────── (M) evaluasi
periode (1) ────── (M) verifikasi

kriteria (1) ────── (M) sub_kriteria
kriteria (1) ────── (M) nilai_alternatif

alternatif (1) ────── (M) foto_rumah
alternatif (1) ────── (M) hasil_cv
alternatif (1) ────── (M) nilai_alternatif
alternatif (1) ────── (M) hasil_saw
alternatif (1) ────── (M) hasil_vikor
alternatif (1) ────── (M) data_manual
alternatif (1) ────── (M) verifikasi

users (1) ────── (M) verifikasi (verified_by)
users (1) ────── (M) log_aktivitas (user_id)

foto_rumah (1) ────── (M) hasil_cv
```

### 3.4.3 Struktur Tabel Detail

> **Tuliskan struktur lengkap setiap tabel** (kolom, tipe data, constraint, keterangan). Referensi ada di file `database/spk_pkh.sql`.

---

## 3.5 Rancangan Antarmuka Masukan Sistem

> **Buatkan 8 wireframe/mockup untuk form input:**

| No | Nama Form | Elemen Input | Keterangan |
|----|----------|-------------|------------|
| 1 | Form Login | Username (text), Password (password), Tombol Login | Halaman awal sistem |
| 2 | Form Tambah Periode | Nama (text), Bulan (dropdown 1-12), Tahun (number), Status (dropdown) | CRUD periode |
| 3 | Form Tambah Kriteria | Kode (text), Nama (text), Tipe (dropdown: benefit/cost), Tipe Input (dropdown), Keterangan (textarea) | CRUD kriteria |
| 4 | Form Pengaturan Ranking | Drag-and-drop sortable list kriteria | Auto-hitung ROC |
| 5 | Form Tambah SubKriteria | Tipe Aturan (radio: range/teks), Batas Bawah/Atas (number), Teks (text), Nilai Mapping (number) | Rule engine |
| 6 | Form Tambah Calon Penerima | NIK (text), Nama KK (text), Alamat (textarea), No HP (text) | CRUD alternatif |
| 7 | Form Input Nilai | Matriks: Alternatif × Kriteria, tiap sel = input (number/dropdown) | Bulk input |
| 8 | Form Verifikasi | Status (dropdown: Disetujui/Ditolak/Survei Ulang), Catatan (textarea) | Per alternatif |

---

## 3.6 Rancangan Antarmuka Keluaran Sistem

> **Buatkan 8 wireframe/mockup untuk tampilan output:**

| No | Nama Output | Format | Konten Utama |
|----|------------|--------|-------------|
| 1 | Dashboard Eksekutif | HTML + Chart.js | Widget statistik, pie chart verifikasi, bar chart akurasi, trend line |
| 2 | Tabel Perhitungan SAW | HTML (step-by-step) | Matriks X, Min/Max, Matriks R, Matriks V, Preferensi, Ranking |
| 3 | Tabel Perhitungan VIKOR | HTML (step-by-step) | f*/f⁻, Matriks S, R, Q, Ranking, Status Kompromi |
| 4 | Tabel Perbandingan Hasil | HTML | Ranking SAW vs VIKOR side-by-side |
| 5 | Hasil Evaluasi Akurasi | HTML + Tabel | Exact Match %, Top-N Match %, Spearman ρ, Detail per alternatif |
| 6 | Laporan PDF (SAW/VIKOR) | PDF/HTML | Kop surat, tabel ranking, tanda tangan, footer timestamp |
| 7 | Berita Acara | PDF/HTML | Kop surat, isi berita acara, daftar penerima disetujui, TTD |
| 8 | Rangking Keseluruhan | HTML | Gabungan ranking SAW + VIKOR + status verifikasi per alternatif |

---

# BAB IV — IMPLEMENTASI DAN PENGUJIAN

## 4.1 Spesifikasi Sistem

### 4.1.1 Spesifikasi Perangkat Keras

| Komponen | Spesifikasi |
|----------|------------|
| Processor | Intel Core i3 atau setara (minimum) |
| RAM | 4 GB (minimum) |
| Penyimpanan | 500 MB (minimum, tanpa foto) |
| Koneksi | LAN / WiFi untuk akses lokal |

### 4.1.2 Spesifikasi Perangkat Lunak

| Komponen | Teknologi | Versi |
|----------|-----------|-------|
| Sistem Operasi | Windows 10/11 | – |
| Web Server | Apache (via Laragon) | 2.4+ |
| Bahasa Pemrograman | PHP Native OOP | 8.1+ |
| Database | MySQL / MariaDB | 8.0 / 10.x |
| Browser | Chrome / Firefox / Edge | Terbaru |
| Editor Kode | VS Code / Sublime Text | – |
| PDF Generator | Dompdf (opsional) | 2.x |
| Charting | Chart.js | 4.x |
| Font | Google Fonts (Inter) | – |
| Ikon | Font Awesome | 6.x |

---

## 4.2 Langkah-langkah Pembuatan Sistem

> **Jelaskan secara naratif langkah-langkah pengembangan:**

1. **Persiapan Lingkungan**: Install Laragon (Apache + PHP 8.1 + MySQL)
2. **Pembuatan Database**: Buat database `spk_pkh` dan import `spk_pkh.sql`
3. **Konfigurasi Aplikasi**: Setup `config/app.php` dan `config/database.php`
4. **Pembangunan Business Logic Layer**: Implementasi 13 class di folder `classes/`
5. **Pembangunan Presentation Layer**: Implementasi halaman-halaman di folder `pages/`
6. **Implementasi Algoritma SAW**: Koding class `SAW.php` dengan langkah normalisasi dan perhitungan preferensi
7. **Implementasi Algoritma VIKOR**: Koding class `VIKOR.php` dengan perhitungan S, R, Q, dan pengecekan solusi kompromi
8. **Implementasi Pembobotan ROC**: Koding class `ROC.php` dengan formula `W_k = (1/n) × Σ(1/i)`
9. **Implementasi Modul Evaluasi**: Koding class `Evaluasi.php` dengan 3 metrik evaluasi
10. **Pembuatan Laporan PDF**: Implementasi class `Laporan.php` dengan 12 template laporan
11. **Pengujian dan Debugging**: Black-box testing seluruh fitur
12. **Seeding Data Dummy**: 20 alternatif dengan nilai kriteria untuk demonstrasi

---

## 4.3 Hasil Tampilan Aplikasi

> **Screenshot setiap halaman utama:**

| No | Halaman | Deskripsi |
|----|---------|-----------|
| 1 | Halaman Login | Form login dengan username dan password |
| 2 | Dashboard Eksekutif | Widget statistik dan grafik Chart.js |
| 3 | Manajemen Pengguna | Tabel daftar pengguna + CRUD |
| 4 | Kriteria & Bobot ROC | Tabel kriteria + drag ranking + tampilan bobot |
| 5 | Pengaturan Penilaian | Form sub-kriteria / rule engine |
| 6 | Periode Penilaian | Tabel periode + CRUD |
| 7 | Calon Penerima | Tabel alternatif + form CRUD + import CSV |
| 8 | Input Nilai Alternatif | Matriks input nilai |
| 9 | Hasil Proses Nilai | Tabel matriks keputusan |
| 10 | Perhitungan SAW | Step-by-step: Matriks X → R → V → Preferensi → Ranking |
| 11 | Perhitungan VIKOR | Step-by-step: f*/f⁻ → S → R → Q → Ranking → Kompromi |
| 12 | Perbandingan Hasil | Tabel SAW vs VIKOR side-by-side |
| 13 | Evaluasi Akurasi | Input manual + hasil evaluasi (EM, Top-N, Spearman) |
| 14 | Verifikasi Kelayakan | Daftar + form verifikasi per alternatif |
| 15 | Laporan & Berita Acara | Daftar 12 jenis laporan + preview/cetak |
| 16 | Rangking Keseluruhan | Gabungan ranking semua metode |
| 17 | Log Aktivitas | Tabel riwayat aktivitas pengguna |
| 18 | Contoh Output PDF | Preview laporan dengan kop surat |

---

## 4.4 Pengujian

### 4.4.1 Pengujian Black-Box

> **Format tabel pengujian black-box:**

| No | Modul yang Diuji | Skenario Pengujian | Data Masukan | Hasil yang Diharapkan | Hasil Pengujian | Status |
|----|-----------------|-------------------|-------------|----------------------|----------------|:------:|
| 1 | Login | Login dengan kredensial valid | admin / admin123 | Redirect ke Dashboard | Sesuai | ✅ |
| 2 | Login | Login dengan password salah | admin / wrongpass | Pesan error "Username atau password salah!" | Sesuai | ✅ |
| 3 | Login | Akses halaman tanpa login | URL dashboard langsung | Redirect ke halaman login | Sesuai | ✅ |
| 4 | Periode | Tambah periode duplikat bulan+tahun | Mei 2026 (sudah ada) | Pesan error duplikasi | Sesuai | ✅ |
| 5 | Kriteria | Tambah kriteria baru | C7, Aset, Benefit | Data tersimpan, bobot ROC ter-update | Sesuai | ✅ |
| 6 | Kriteria | Drag-and-drop ranking | Pindahkan C3 ke posisi 1 | Ranking berubah, bobot ROC ter-recalculate | Sesuai | ✅ |
| 7 | Alternatif | Tambah alternatif dengan NIK duplikat | NIK yang sudah ada | Pesan error NIK sudah digunakan | Sesuai | ✅ |
| 8 | Import CSV | Import file CSV valid | File 20 baris data | 20 data berhasil diimport | Sesuai | ✅ |
| 9 | Input Nilai | Input nilai rupiah "Rp 1.500.000" | Rp 1.500.000 | Ter-mapping ke skor via rule engine | Sesuai | ✅ |
| 10 | Perhitungan SAW | Jalankan perhitungan SAW | Periode dengan data lengkap | Ranking dihasilkan dan tersimpan | Sesuai | ✅ |
| 11 | Perhitungan VIKOR | Jalankan perhitungan VIKOR | Periode dengan data lengkap | Ranking + solusi kompromi dihasilkan | Sesuai | ✅ |
| 12 | Evaluasi | Hitung evaluasi akurasi | Data manual 20 alternatif | Exact Match, Top-N, Spearman terhitung | Sesuai | ✅ |
| 13 | Verifikasi | Setujui calon penerima | Status = Disetujui, catatan | Status tersimpan dengan verifikator | Sesuai | ✅ |
| 14 | Laporan | Cetak laporan SAW PDF | Klik cetak | PDF ter-generate / HTML print-ready | Sesuai | ✅ |
| 15 | RBAC | Petugas akses Manajemen Pengguna | Login sebagai petugas | Pesan "Akses Ditolak" | Sesuai | ✅ |

### 4.4.2 Pengujian Evaluasi Akurasi

> **Contoh hasil evaluasi (isi dengan data aktual):**

| Metode | Exact Match (%) | Top-N Match (%) | Spearman Correlation (ρ) |
|--------|:---------------:|:---------------:|:------------------------:|
| SAW | XX.XX% | XX.XX% | 0.XXXX |
| VIKOR | XX.XX% | XX.XX% | 0.XXXX |

> **Interpretasi:**
> - Jika ρ > 0.7 → Korelasi kuat (sistem sangat sesuai dengan keputusan manual)
> - Jika 0.4 ≤ ρ ≤ 0.7 → Korelasi sedang
> - Jika ρ < 0.4 → Korelasi lemah

---

# BAB V — PENUTUP

## 5.1 Kesimpulan

> **Poin-poin kesimpulan:**

1. Telah berhasil dirancang dan dibangun Sistem Pendukung Keputusan berbasis web untuk menentukan penerima bantuan PKH pada Dinas Sosial Kabupaten Hulu Sungai Selatan menggunakan bahasa pemrograman PHP 8.1 OOP dan database MySQL
2. Metode SAW dan VIKOR berhasil diimplementasikan dengan pembobotan ROC yang dihitung secara otomatis berdasarkan ranking kriteria. Sistem menampilkan langkah perhitungan secara step-by-step (matriks X → R → V → Preferensi untuk SAW, dan f*/f⁻ → S → R → Q → Kompromi untuk VIKOR)
3. Evaluasi akurasi menunjukkan bahwa metode [SAW/VIKOR] memiliki tingkat kecocokan sebesar [XX%] Exact Match dan korelasi Spearman sebesar [X.XXXX] terhadap keputusan manual Dinas Sosial, yang mengindikasikan [tingkat korelasi]
4. Berdasarkan perbandingan, metode [VIKOR/SAW] menunjukkan performa yang lebih baik dalam hal [aspek] dibandingkan metode [SAW/VIKOR]
5. Pengujian black-box menunjukkan bahwa seluruh fitur sistem berjalan sesuai dengan kebutuhan fungsional yang telah ditentukan

## 5.2 Saran

1. Mengaktifkan modul Computer Vision (Roboflow) untuk mendeteksi kondisi rumah secara otomatis dari foto, sehingga mengurangi subjektivitas penilaian visual
2. Mengintegrasikan sistem dengan Data Terpadu Kesejahteraan Sosial (DTKS) milik Kementerian Sosial untuk validasi data calon penerima
3. Menambahkan fitur notifikasi (email/WhatsApp) untuk memberitahu pimpinan saat data siap diverifikasi
4. Mengembangkan fitur perbandingan lintas periode untuk menganalisis tren kelayakan penerima PKH dari waktu ke waktu
5. Menambahkan metode SPK lain (seperti TOPSIS atau AHP) sebagai pembanding tambahan
6. Mengembangkan versi mobile-responsive agar petugas lapangan dapat menginput data langsung dari perangkat mobile

---

# BAGIAN AKHIR

## DAFTAR PUSTAKA

> **Format APA 7th Edition — Minimal 15 referensi:**

```
[1]  Fishburn, P. C. (1967). Additive Utilities with Incomplete Product Set: Application to 
     Priorities and Assignments. Operations Research Society of America.

[2]  MacCrimmon, K. R. (1968). Decision Making Among Multiple-Attribute Alternatives: A Survey 
     and Consolidated Approach. RAND Corporation.

[3]  Opricovic, S., & Tzeng, G. H. (2004). Compromise solution by MCDM methods: A comparative 
     analysis of VIKOR and TOPSIS. European Journal of Operational Research, 156(2), 445–455.

[4]  Barron, F. H., & Barrett, B. E. (1996). Decision quality using ranked attribute weights. 
     Management Science, 42(11), 1515–1523.

[5]  Turban, E., Aronson, J. E., & Liang, T. P. (2005). Decision Support Systems and Intelligent 
     Systems (7th ed.). Pearson Prentice Hall.

[6]  Kusumadewi, S., Hartati, S., Harjoko, A., & Wardoyo, R. (2006). Fuzzy Multi-Attribute 
     Decision Making (Fuzzy MADM). Graha Ilmu.

[7]  – [15] [Tambahkan referensi jurnal nasional/internasional, buku, dan penelitian terkait]
```

> ⚠️ *Lengkapi minimal 15 referensi dari jurnal SINTA, IEEE, Scopus, dan buku teks.*

---

## LAMPIRAN

> **Daftar lampiran yang harus dilampirkan:**

| No | Lampiran | Keterangan |
|----|----------|------------|
| 1 | Surat Izin Penelitian | Dari kampus ke Dinas Sosial HSS |
| 2 | Surat Balasan Penelitian | Dari Dinas Sosial HSS |
| 3 | Source Code Utama | Class SAW.php, VIKOR.php, ROC.php, Evaluasi.php |
| 4 | Database Schema | File spk_pkh.sql lengkap |
| 5 | Screenshot Aplikasi | Semua halaman sistem |
| 6 | Tabel Data Calon Penerima | Data 20 alternatif yang digunakan |
| 7 | Tabel Kriteria & Bobot ROC | 6 kriteria beserta bobot |
| 8 | Tabel Perhitungan Manual SAW | Perhitungan step-by-step secara manual |
| 9 | Tabel Perhitungan Manual VIKOR | Perhitungan step-by-step secara manual |
| 10 | Hasil Evaluasi Akurasi | Tabel detail perbandingan ranking |
| 11 | Contoh Output Laporan PDF | Berita Acara yang sudah dicetak |
| 12 | Kuesioner / Form Wawancara | Pertanyaan yang diajukan ke narasumber |
| 13 | Kartu Bimbingan | Bukti bimbingan dosen |

---

*Dokumen bahan skripsi ini disusun berdasarkan analisis source code aplikasi SPK-PKH-HSS v1.0.0 — Juni 2026*
