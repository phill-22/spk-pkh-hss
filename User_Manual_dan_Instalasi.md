# Panduan Instalasi & Buku Panduan Pengguna (User Manual)
**Sistem Pendukung Keputusan (SPK) Kelayakan Penerima PKH - Hulu Sungai Selatan**

---

## BAGIAN 1: PANDUAN INSTALASI (Pindah Perangkat)
Jika Anda ingin memindahkan aplikasi ini ke laptop/komputer lain, ikuti langkah-langkah berikut:

### Persyaratan Sistem
- Web Server lokal: **XAMPP** atau **Laragon** (Rekomendasi PHP versi 8.0 ke atas).
- Database Server: **MySQL** atau **MariaDB**.

### Langkah-Langkah Pemindahan
1. **Pindahkan File Source Code**
   - *Copy* seluruh folder `spk-pkh-hss` dari perangkat ini (berada di `C:\laragon\www\` atau `C:\xampp\htdocs\`).
   - *Paste* folder tersebut ke dalam direktori `htdocs` (jika pakai XAMPP) atau `www` (jika pakai Laragon) di perangkat baru.

2. **Ekspor Database (Dari Perangkat Lama)**
   - Buka `http://localhost/phpmyadmin` di perangkat lama.
   - Pilih database `spk_pkh`.
   - Klik tab **Export**, biarkan pengaturan *default* (Format: SQL), lalu klik **Export/Go**. Anda akan mendapatkan file `spk_pkh.sql`.

3. **Impor Database (Di Perangkat Baru)**
   - Jalankan Apache dan MySQL di XAMPP/Laragon perangkat baru.
   - Buka `http://localhost/phpmyadmin`.
   - Buat database baru dengan nama: `spk_pkh`.
   - Pilih database tersebut, klik tab **Import**.
   - Pilih file `spk_pkh.sql` yang didapat dari langkah ke-2, lalu klik **Import/Go**.

4. **Penyesuaian Konfigurasi (Opsional)**
   - Jika *username* dan *password* database MySQL di perangkat baru berbeda dari default (user: `root`, password: *(kosong)*), buka file `config/database.php` menggunakan Notepad/VS Code dan sesuaikan baris berikut:
     ```php
     define('DB_USER', 'root'); // Ganti jika username berbeda
     define('DB_PASS', '');     // Ganti jika ada password
     ```

5. **Selesai!**
   - Akses aplikasi di browser perangkat baru melalui URL: `http://localhost/spk-pkh-hss`

---

## BAGIAN 2: BUKU PANDUAN PENGGUNA (USER MANUAL)

Sistem ini memiliki 3 hak akses pengguna: **Admin**, **Petugas**, dan **Pimpinan**. Setiap peran memiliki alur kerja masing-masing.

### Akun Bawaan (Default Login)
| Peran (Role) | Username | Password |
|--------------|----------|----------|
| Administrator | `admin` | `password123` |
| Petugas Lapangan | `petugas` | `password123` |
| Pimpinan / Kades | `pimpinan`| `password123` |

---

### A. Alur Kerja Admin (Administrator)
Admin bertugas menyiapkan fondasi penilaian sebelum petugas bisa bekerja.

1. **Membuat Periode Penilaian**
   - Menu: **Periode Penilaian** ➡️ Tambah Data.
   - Masukkan Bulan dan Tahun.
   - Pastikan di bagian atas layar (Header), Anda memilih periode yang baru dibuat agar data tidak tercampur dengan bulan lain.

2. **Mengatur Kriteria & Bobot (ROC)**
   - Menu: **Kriteria & Bobot** ➡️ Tab "Data Kriteria".
   - Admin bisa menambah/menghapus Kriteria penilaian.
   - **Penting:** Buka tab **"Ranking ROC"**. Anda bisa melakukan *Drag-and-Drop* (geser) kriteria untuk menentukan mana yang paling penting. Sistem akan otomatis menghitung ulang bobot persentasenya.

3. **Mengatur Aturan Penilaian (Rule Engine)**
   - Menu: **Kriteria & Bobot** ➡️ Tab "Pengaturan Nilai".
   - Di sini Admin mendefinisikan cara mengubah nilai mentah menjadi nilai angka.
   - Misal Kriteria Penghasilan: Atur rentang 0 - 500.000 menjadi skor 1.

---

### B. Alur Kerja Petugas Lapangan
Petugas bertugas memasukkan data warga dan memberikan penilaian.

1. **Memasukkan Data Calon Penerima**
   - Pastikan Periode di atas layar sudah benar.
   - Menu: **Data Calon Penerima** ➡️ Tambah Data.
   - Masukkan NIK, No KK, Nama Kepala Keluarga, dan Alamat.

2. **Memberikan Penilaian**
   - Menu: **Input Nilai**.
   - Cari nama warga yang baru ditambahkan. Anda bisa mengisi nilainya langsung di tabel atau mengklik tombol "Input/Edit".
   - Masukkan data mentah/aslinya (misal: Penghasilan = 400000). Sistem akan otomatis mengubahnya menjadi skor standar berdasarkan aturan Admin.

3. **Melihat Hasil Perhitungan (SAW & VIKOR)**
   - Menu: **Perhitungan SAW / VIKOR**.
   - Petugas bisa memantau proses perhitungan secara transparan (Mulai dari matriks awal, normalisasi, hingga skor akhir Q pada VIKOR).

---

### C. Alur Kerja Pimpinan
Pimpinan adalah penentu akhir kelayakan warga dan bertugas memantau kinerja.

1. **Verifikasi Kelayakan**
   - Menu: **Verifikasi Kelayakan**.
   - Pimpinan akan melihat daftar warga yang sudah diurutkan (Ranking 1 paling layak) berdasarkan perhitungan VIKOR.
   - Pimpinan menekan tombol **"Aksi"** untuk memilih **Setuju** atau **Tolak** (Bisa menyertakan catatan tambahan).

2. **Evaluasi Sistem (Melihat Akurasi)**
   - Menu: **Evaluasi Sistem**.
   - Fitur ini digunakan untuk membandingkan seberapa akurat mesin SAW dan VIKOR dibandingkan dengan data persetujuan asli di lapangan (*Exact Match*).

3. **Cetak Laporan**
   - Menu: **Cetak Laporan**.
   - Pimpinan dapat mengunduh laporan berformat PDF untuk:
     - Daftar Rangking Hasil VIKOR.
     - Laporan Evaluasi Akurasi.
     - Berita Acara Persetujuan.
     - Rekap Rangking Keseluruhan Antar Periode.

---

### D. Fitur Computer Vision (Masa Depan)
*Sistem ini telah dirancang untuk siap diintegrasikan dengan AI (Roboflow) untuk mendeteksi bahan dinding/lantai serta keparahan kerusakan dari foto secara otomatis.*
*(Saat ini fitur dinonaktifkan karena menunggu pembuatan Dataset Kustom dari pengguna. Lihat file `panduan_roboflow.md` untuk tata cara pembuatan dataset).*
