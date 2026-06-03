# Buku Panduan Pengguna (User Manual)

**Sistem Pendukung Keputusan (SPK) Kelayakan Penerima PKH - Hulu Sungai Selatan**
Sistem ini menggunakan struktur berbasis peran (*Role-Based Access Control*). Setiap pengguna memiliki tanggung jawab dan menu yang berbeda-beda agar pekerjaan terorganisir dengan baik.

### Data Login Bawaan (Default)
Silakan gunakan data berikut untuk masuk ke dalam sistem:
| Peran (Role) | Username | Password | Deskripsi Tugas |
|--------------|----------|----------|-----------------|
| **Administrator** | `admin` | `password123` | Mengelola periode, pengguna, dan struktur kriteria algoritma. |
| **Petugas Lapangan** | `petugas` | `password123` | Melakukan input data warga calon penerima dan menginput nilai survei. |
| **Pimpinan / Kades** | `pimpinan`| `password123` | Memantau Dashboard, memverifikasi kelayakan, dan mencetak laporan. |

---

## 1. Panduan Untuk Admin (Administrator)
Admin adalah teknisi sistem yang bertugas menyiapkan fondasi penilaian sebelum Petugas bisa bekerja.

### Membuat Periode Penilaian
Sistem tidak bisa digunakan untuk menginput calon penerima jika Periode belum dibuat.
1. Buka menu **Periode Penilaian**.
2. Klik tombol **Tambah Data**.
3. Masukkan Bulan dan Tahun (misal: Januari 2026).
4. **Penting:** Setelah ditambahkan, pastikan di bagian kotak merah *Header* (kanan atas layar), Anda telah memilih periode tersebut.

### Mengatur Kriteria & Bobot (Algoritma ROC)
1. Buka menu **Kriteria & Bobot** ➡️ Klik Tab **"Data Kriteria"**.
2. Di sini Admin bisa menambah/mengubah Kriteria (misal: Kondisi Rumah, Penghasilan, Pekerjaan).
3. **Mengatur Rangking:** Klik Tab **"Ranking ROC"**. Anda bisa melakukan *Drag-and-Drop* (tahan dan geser) kriteria ke atas atau ke bawah. Kriteria yang berada paling atas dianggap "Sangat Penting". Sistem akan otomatis menghitung persentase bobot ROC-nya!

### Mengatur Rule Engine (Aturan Penilaian)
1. Buka menu **Kriteria & Bobot** ➡️ Klik Tab **"Pengaturan Nilai"**.
2. Di sini Admin merancang konversi dari *Data Asli* ke *Skor SPK*.
3. Pilih apakah kriterianya berupa **Teks** (misal: "Bata", "Kayu") atau berupa **Angka/Rentang** (misal: "Penghasilan 0 - 500.000").
4. Tentukan skornya (Skor 1 Sangat Buruk, Skor 4 Sangat Baik).

---

## 2. Panduan Untuk Petugas Lapangan
Petugas bertugas mengoperasikan data di lapangan, mendaftarkan warga, dan melakukan penilaian survei.

### Memasukkan Data Calon Penerima
1. Pastikan Filter Periode di atas layar sudah sesuai (misal: Januari 2026).
2. Buka menu **Data Calon Penerima**.
3. Klik tombol **Tambah Data**.
4. Isi kelengkapan data diri berupa NIK, Nomor KK, Nama Kepala Keluarga, dan Alamat lengkap.

### Melakukan Input Nilai (Penilaian)
1. Buka menu **Input Nilai**.
2. Cari nama warga yang baru saja Anda tambahkan.
3. Klik tombol **Input/Edit Nilai** pada baris nama tersebut.
4. Masukkan data apa adanya (Data Mentah). Jika kriteria penghasilan, ketik langsung `400000` (tanpa titik). Jika kriteria kondisi, pilih dari *dropdown*.
5. Saat disimpan, sistem akan otomatis mengonversi data Anda menjadi nilai skor (1-5) berdasarkan pengaturan Admin!

### Melihat Proses Algoritma SAW & VIKOR
1. Buka menu **Perhitungan SAW / VIKOR**.
2. Anda bisa melihat proses perhitungan matematis yang dilakukan oleh sistem secara mendetail langkah demi langkah (Matriks Keputusan, Normalisasi SAW, hingga perankingan indeks VIKOR).

---

## 3. Panduan Untuk Pimpinan (Kepala Desa/Kadis)
Pimpinan bertugas sebagai penentu akhir kebijakan (Decision Maker) dan tidak direpotkan dengan urusan input data teknis.

### Melakukan Verifikasi Kelayakan (Approval)
1. Buka menu **Verifikasi Kelayakan**.
2. Pimpinan akan disajikan tabel yang sudah diurutkan (Ranking 1 artinya paling berhak mendapatkan bantuan).
3. Klik tombol aksi di sebelah kanan. Pimpinan bisa memilih untuk **Menyetujui**, **Menolak**, atau memberikan **Catatan Evaluasi** (Minta survei ulang).

### Memantau Akurasi (Evaluasi Sistem)
1. Buka menu **Evaluasi Sistem**.
2. Jika ada perbedaan antara hasil perhitungan sistem dengan keputusan lapangan, pimpinan bisa mengujinya di sini.
3. Sistem akan membandingkan seberapa akurat metode SAW dan metode VIKOR dalam mengurutkan warga yang layak.

### Mencetak Laporan PDF
1. Buka menu **Cetak Laporan**.
2. Pimpinan bisa mengunduh 3 jenis dokumen resmi berformat PDF:
   - **Laporan Ranking Hasil VIKOR:** Menampilkan daftar prioritas warga yang paling layak.
   - **Berita Acara Keputusan:** Menampilkan warga yang *Disetujui* beserta tempat tanda tangan basah pimpinan.
   - **Laporan Keseluruhan:** Membandingkan seluruh data antar-periode untuk arsip tahunan.
3. Laporan yang diunduh langsung diformat rapi dan siap untuk dicetak di kertas A4.
