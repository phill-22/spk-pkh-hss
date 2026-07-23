# SPK Penentuan Penerima Bantuan PKH
### Dinas Sosial Kab. Hulu Sungai Selatan

Sistem Pendukung Keputusan (SPK) berbasis web untuk menyeleksi dan merekomendasikan calon penerima bantuan Program Keluarga Harapan (PKH). Sistem ini dibangun menggunakan metode **SAW (Simple Additive Weighting)**, dan dilengkapi dengan komparasi menggunakan metode **VIKOR**.

---

## 🌟 Fitur Utama

1. **Manajemen Periode & Calon Penerima**: Data terstruktur berdasarkan bulan dan tahun, memudahkan pengarsipan dan pelacakan historis. Petugas dapat mengelola warga berdasarkan wilayah tugas (Kecamatan/Desa).
2. **Kriteria Dinamis**: Anda dapat menambah, mengubah, atau menghapus kriteria penilaian beserta sub-kriteria dan tipe inputnya (angka, opsi, atau mata uang).
3. **Perhitungan Otomatis (SAW & VIKOR)**: Sistem secara otomatis menjalankan algoritma SPK dan menampilkan detail perhitungannya langkah demi langkah (*step-by-step* matriks).
4. **Dashboard Informatif**: Ringkasan data statistik dalam bentuk visual (Chart.js) untuk memantau *progress* verifikasi dan persebaran data.
5. **Verifikasi Pimpinan & Cetak Laporan (PDF)**: 
   - **Pimpinan** dapat memverifikasi kelayakan dan memberikan catatan.
   - Tersedia fitur cetak laporan resmi (Berita Acara, Laporan Calon Penerima, Hasil Verifikasi) berformat PDF lengkap dengan kop surat dan tanda tangan otomatis sesuai hak akses.
6. **Pop-up Notifikasi & Log Aktivitas**: Setiap aksi pengguna akan memunculkan pop-up notifikasi yang elegan, serta terekam ke dalam riwayat log sistem untuk menjaga rekam jejak.

---

## 🛠️ Persyaratan Sistem (System Requirements)

- **OS**: Windows / Linux / macOS
- **Web Server**: Apache / Nginx (Disarankan: XAMPP / Laragon)
- **PHP**: Versi 8.0 atau lebih baru (Menggunakan Native OOP PDO)
- **Database**: MySQL 8.0 atau MariaDB 10.x
- **Ekstensi PHP**: `pdo_mysql`, `mbstring`, `gd` (untuk render PDF), `curl`

---

## 🚀 Panduan Instalasi (Installation Guide)

1. **Clone / Copy Repository**
   Letakkan folder project (`spk-pkh-hss`) ke dalam direktori *root* server Anda:
   - XAMPP: `C:\xampp\htdocs\spk-pkh-hss`
   - Laragon: `C:\laragon\www\spk-pkh-hss`

2. **Setup Database**
   - Buka phpMyAdmin (atau *tool database manager* Anda).
   - Buat database baru bernama `spk_pkh`.
   - Lakukan *Import* file `database/spk_pkh.sql` ke dalam database tersebut.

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

## 🔐 Akses Login Default

Sistem menggunakan kontrol akses berbasis peran (*Role Based Access Control*).

| Role | Username | Password | Deskripsi Hak Akses |
|------|----------|----------|---------------------------|
| **Admin** | `admin` | `password123` | Seluruh fitur teknis, pengaturan sistem, pengguna, dan log |
| **Pimpinan** | `pimpinan` | `password123` | Memantau dashboard, verifikasi kelayakan, dan cetak laporan akhir |
| **Petugas** | `petugas` | `password123` | Input data calon penerima sesuai wilayah, input nilai mentah, dan cetak laporan data calon |

---

## 📖 Cara Penggunaan Ringkas (Workflow)

1. **Buat Periode Baru** *(Admin)*: Masuk ke menu `Periode Penilaian` dan tambahkan bulan & tahun. Pastikan filter *dropdown* di *header* atas memilih periode aktif tersebut.
2. **Siapkan Kriteria** *(Admin / Petugas)*: Buka menu `Kriteria`. Tambahkan kriteria beserta sub-kriteria atau rentang nilainya.
3. **Masukkan Calon Penerima** *(Petugas)*: Buka menu `Calon Penerima`, klik Tambah Data dan isi biodata warga sesuai wilayah tugas. 
4. **Input Nilai** *(Petugas)*: Buka menu `Input Nilai Alternatif`. Masukkan skor/nilai nyata dari calon penerima untuk setiap kriteria.
5. **Cetak Laporan Calon** *(Petugas)*: Petugas dapat mengecek hasil inputan di `Hasil Proses Nilai` dan langsung mencetak PDF laporan khusus petugas.
6. **Cek Perhitungan SPK** *(Admin / Pimpinan)*: Lihat hasilnya di menu `Perhitungan SAW` dan `Perhitungan VIKOR`. 
7. **Verifikasi** *(Pimpinan)*: Login sebagai Pimpinan, buka `Verifikasi Kelayakan`, lakukan evaluasi, lalu pilih opsi Setuju/Tolak kelayakan warga.
8. **Cetak Laporan Resmi** *(Pimpinan / Admin)*: Buka menu `Laporan` untuk mengekspor hasil akhir persetujuan ke dalam bentuk PDF resmi (Berita Acara).

---
**Dikembangkan untuk Dinas Sosial Kab. Hulu Sungai Selatan - 2026**
