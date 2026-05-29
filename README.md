# SPK Penentuan Penerima Bantuan PKH
### Dinas Sosial Kab. Hulu Sungai Selatan

Sistem Pendukung Keputusan (SPK) berbasis web untuk menyeleksi dan merekomendasikan calon penerima bantuan Program Keluarga Harapan (PKH). Sistem ini dibangun menggunakan metode **SAW (Simple Additive Weighting)** dengan pembobotan **ROC (Rank Order Centroid)**, dan dilengkapi dengan komparasi menggunakan metode **VIKOR** serta modul **Evaluasi Akurasi** untuk membandingkan hasil algoritma dengan keputusan manual (expert).

*Catatan: Modul Computer Vision (Roboflow) dinonaktifkan pada versi ini sesuai konfigurasi terakhir.*

---

## 🌟 Fitur Utama

1. **Manajemen Periode & Calon Penerima**: Data terstruktur berdasarkan bulan dan tahun, memudahkan pengarsipan dan pelacakan historis.
2. **Kriteria Dinamis & Bobot Otomatis (ROC)**: 
   - Anda dapat menambah, mengubah, atau menghapus kriteria. 
   - Bobot kriteria dihitung otomatis menggunakan metode ROC hanya dengan melakukan *drag-and-drop* urutan ranking kriteria.
3. **Perhitungan Ganda (SAW & VIKOR)**: Sistem secara otomatis menjalankan dua algoritma SPK dan menampilkan detail perhitungannya langkah demi langkah (*step-by-step* matriks).
4. **Evaluasi Akurasi**: Menghitung persentase kecocokan (*Exact Match*) antara rekomendasi sistem (SAW & VIKOR) dengan data keputusan manual Dinas Sosial.
5. **Dashboard Eksekutif**: Ringkasan data dalam bentuk visual (Chart.js) untuk pimpinan.
6. **Verifikasi Pimpinan & Cetak Laporan (PDF)**: Pimpinan dapat memverifikasi kelayakan, memberikan catatan, dan mencetak laporan resmi (Berita Acara) berformat PDF lengkap dengan kop surat.

---

## 🛠️ Persyaratan Sistem (System Requirements)

- **OS**: Windows / Linux / macOS
- **Web Server**: Apache / Nginx (Disarankan: XAMPP / Laragon)
- **PHP**: Versi 8.1 atau lebih baru (Menggunakan Native OOP PDO)
- **Database**: MySQL 8.0 atau MariaDB 10.x
- **Ekstensi PHP**: `pdo_mysql`, `mbstring`, `gd` (untuk PDF), `curl`

---

## 🚀 Panduan Instalasi (Installation Guide)

1. **Clone / Copy Repository**
   Letakkan folder project (`spk-pkh-hss`) ke dalam direktori root server Anda:
   - XAMPP: `C:\xampp\htdocs\spk-pkh-hss`
   - Laragon: `C:\laragon\www\spk-pkh-hss`

2. **Setup Database**
   - Buka phpMyAdmin (atau tool database manager Anda).
   - Buat database baru bernama `spk_pkh`.
   - Import file `database/spk_pkh.sql` ke dalam database tersebut.

3. **Konfigurasi Aplikasi**
   Buka file `config/app.php` dan sesuaikan pengaturan jika diperlukan (khususnya `APP_URL`).
   ```php
   // config/app.php
   define('APP_URL', 'http://localhost/spk-pkh-hss');
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'spk_pkh');
   ```

4. **Jalankan Aplikasi**
   Buka browser dan akses URL: `http://localhost/spk-pkh-hss`

---

## 🔐 Akses Login Default (Data Dummy)

Sistem memiliki sistem peran pengguna (*Role Based Access Control*). Gunakan kredensial berikut untuk login perdana:

| Role | Username | Password | Modul yang Dapat Diakses |
|------|----------|----------|---------------------------|
| **Admin** | `admin` | `password123` | Seluruh fitur teknis, manajemen pengguna, log aktivitas |
| **Petugas** | `petugas` | `password123` | Input kriteria, data calon, input nilai manual, lihat perhitungan |
| **Pimpinan** | `pimpinan` | `password123` | Dashboard, Verifikasi kelayakan, dan Cetak PDF laporan |

*(Note: Data dummy sebanyak 20 alternatif beserta nilai kriterianya telah di-seed secara otomatis ke dalam sistem).*

---

## 📖 Cara Penggunaan Ringkas (Workflow)

1. **Buat Periode Baru** *(Admin / Petugas)*: Masuk ke menu `Periode Penilaian` dan tambahkan bulan & tahun. Pastikan filter dropdown di *header* atas memilih periode tersebut.
2. **Siapkan Kriteria** *(Petugas)*: Buka `Kriteria & Bobot ROC`. Jika belum ada, tambahkan kriteria, lalu masuk ke submenu "Pengaturan Nilai" atau "Ranking" untuk menentukan urutan kepentingan kriteria agar sistem bisa menghitung bobotnya otomatis.
3. **Masukkan Calon Penerima** *(Petugas)*: Buka menu `Calon Penerima`, klik Tambah Data dan isi biodata. 
4. **Input Nilai** *(Petugas)*: Buka menu `Input Nilai Alternatif`. Masukkan skor/nilai mentah dari calon penerima untuk setiap kriteria.
5. **Cek Perhitungan** *(Admin / Petugas)*: Lihat hasilnya di menu `Perhitungan SAW` dan `Perhitungan VIKOR`. Anda bisa membandingkan keduanya di `Perbandingan Hasil`.
6. **Verifikasi** *(Pimpinan)*: Login sebagai Pimpinan, buka `Verifikasi Kelayakan`, pilih opsi Setuju/Tolak untuk masing-masing calon.
7. **Cetak Laporan** *(Semua Role)*: Buka menu `Laporan & Berita Acara` untuk mengekspor data ke dalam bentuk PDF.

---
**Dikembangkan untuk Dinas Sosial Kab. Hulu Sungai Selatan - 2026**
