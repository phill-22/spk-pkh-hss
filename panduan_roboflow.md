# Buku Panduan Lengkap: Membuat & Melatih AI Roboflow untuk SPK PKH

Dokumen ini adalah panduan *A-to-Z* (Dari Nol hingga Selesai) untuk membangun model kecerdasan buatan (*Computer Vision*) Anda sendiri menggunakan platform Roboflow. Model ini nantinya akan bertugas sebagai "Mata Virtual" bagi aplikasi SPK untuk menilai kelayakan rumah warga.

---

## TAHAP 1: Persiapan Dataset (Pengumpulan Foto Lapangan)
AI belajar dari pengalaman (data). Semakin banyak variasi foto yang Anda berikan, semakin pintar AI tersebut mengenali kondisi rumah yang sesungguhnya.

1. **Siapkan Kamera**: Gunakan kamera HP standar. Pastikan lensa bersih agar gambar tidak buram.
2. **Kumpulkan Foto Asli**: Targetkan mengumpulkan minimal **150 - 300 foto** rumah warga di Hulu Sungai Selatan.
3. **Variasi Pengambilan Gambar**:
   - **Sudut**: Ambil tampak depan utuh, tampak samping, dan zoom pada bagian dinding/lantai.
   - **Kondisi Cuaca**: Fotolah di saat cerah, mendung, dan sore hari agar AI terbiasa dengan berbagai pencahayaan.
   - **Kondisi Objek**: Cari variasi rumah (rumah baru, rumah tua, rumah rusak sebagian, rumah hampir roboh).

---

## TAHAP 2: Membuat Project di Roboflow
1. Buka browser dan akses [app.roboflow.com](https://app.roboflow.com/).
2. Buat akun gratis (Sign Up) menggunakan email Anda.
3. Setelah masuk Dashboard, klik tombol ungu **"Create New Project"**.
4. **Project Type**: Pilih **Object Detection (Bounding Box)**. Ini wajib agar kita bisa menandai lokasi kerusakan di dalam foto.
5. **What are you detecting?**: Ketik `material_rumah` atau `kondisi_rumah`.
6. **Project Name**: Beri nama, misalnya `SPK-PKH-HSS`.
7. **License**: Biarkan default (Public) jika menggunakan akun gratis, lalu klik **Create Public Project**.

---

## TAHAP 3: Upload & Pelabelan Gambar (Anotasi)
Ini adalah inti dari proses mengajari AI. Anda akan bertindak sebagai "Guru" yang menunjukkan bagian mana yang rusak dan mana yang tidak.

1. **Upload Data**: Seret semua foto (150-300 foto) ke dalam kotak upload di Roboflow. Klik **"Save and Continue"**.
2. Klik tombol **"Assign to Myself"** untuk memulai tugas pelabelan.
3. Klik gambar pertama untuk membuka **Alat Anotasi (Annotation Tool)**.
4. Gunakan kursor mouse untuk menarik kotak (*drag*) mengelilingi objek di foto.

> [!IMPORTANT]
> **STRATEGI PELABELAN (Mendeteksi Keparahan Kerusakan):**
> Anda harus melakukan pelabelan berlapis (dua kotak dalam satu area) agar AI pintar membedakan bahan dan tingkat kelayakannya.
> 
> **Langkah A: Label Material (Kotak Besar)**
> Seleksi area dinding secara umum, beri label materialnya:
> - `dinding_kayu`, `dinding_bata`, `dinding_bambu`, `lantai_tanah`, `lantai_semen`, `lantai_keramik`.
>
> **Langkah B: Label Kerusakan (Kotak Kecil di atas kotak besar)**
> Jika ada bagian yang rusak, buat kotak baru khusus menyorot bagian rusaknya saja, lalu beri label keparahannya:
> - `rusak_ringan`: (Retak rambut, cat mengelupas, kayu sedikit lapuk di ujung).
> - `rusak_sedang`: (Lubang seukuran kepalan tangan, papan terlepas sebagian, bata terlihat jelas).
> - `rusak_berat`: (Dinding jebol besar, struktur miring mau roboh, atap hancur menimpa dinding).
>
> **Konsep di SPK Nanti:** Jika AI menemukan `dinding_kayu` namun tidak mendeteksi `rusak_berat` di sekitarnya, maka aplikasi SPK akan memberinya nilai tinggi (Layak Huni). Jika terdeteksi `rusak_berat`, skor SPK otomatis jatuh ke terendah (Sangat Buruk/Tidak Layak).

5. Jika semua foto sudah diberi kotak dan nama, klik tombol **Add to Dataset** (di pojok kanan atas).
6. Saat muncul pop-up *Dataset Split*, biarkan *default* (70% Train, 20% Valid, 10% Test), lalu klik **Add Images**.

---

## TAHAP 4: Preprocessing & Augmentation (Perbanyak Data Otomatis)
Fitur ini membuat AI lebih kebal terhadap foto yang miring atau buram dengan cara mengkloning dan memanipulasi foto asli Anda.

1. Buka menu **Generate** di sebelah kiri.
2. **Preprocessing**: Biarkan default (*Auto-Orient* dan *Resize 640x640*). Ini penting agar AI tidak berat saat memproses gambar.
3. **Augmentation**: Klik "Add Augmentation". Pilih dan atur:
   - **Flip (Horizontal)**: Menciptakan ilusi foto cermin.
   - **Brightness**: Pilih ±15% (Membuat foto kloningan yang sedikit lebih terang dan lebih gelap).
   - **Blur**: Pilih maksimal 1px atau 2px (Agar AI tetap mengenali rumah walau kamera HP bergetar saat memotret).
4. Klik **Generate**. Jika foto awal Anda 300, setelah proses ini Anda akan memiliki sekitar 700-900 foto untuk dilatih!

---

## TAHAP 5: Training Model (Pelatihan AI)
Proses ini akan memakan waktu karena server Roboflow sedang bekerja keras menganalisis ribuan pola piksel dari kotak-kotak yang Anda buat tadi.

1. Di halaman *Versions* yang baru jadi, klik tombol ungu **Train with Roboflow**.
2. Pilih model **Roboflow 3.0 Object Detection (Fast)**.
3. Pilih opsi **Train from Scratch** (Pelatihan dari nol).
4. Klik **Start Training**.
5. Silakan tinggalkan komputer Anda. Proses ini bisa memakan waktu **30 menit hingga 4 jam**. Roboflow akan mengirim email jika AI sudah selesai sekolah (selesai ditraining).

---

## TAHAP 6: Testing Mandiri (Simulasi di Web)
Sebelum dihubungkan ke SPK kita, Anda harus menguji apakah AI Anda sudah pintar.

1. Setelah training selesai, buka menu **Deploy** di sidebar kiri.
2. Di bagian atas, ada fitur **Webcam** atau **Upload File**.
3. Coba *upload* foto rumah rusak yang **belum pernah** Anda masukkan ke dataset sebelumnya.
4. Perhatikan apakah kotak prediksi dari AI muncul dengan benar (Misal AI memunculkan kotak bertuliskan `rusak_berat 85%` dan `dinding_kayu 92%`).
5. Jika kotak sering salah tebak, artinya Anda perlu kembali ke Tahap 3 (tambah foto lagi dan beri anotasi yang lebih banyak). Jika tebakannya akurat, lanjut ke tahap terakhir!

---

## TAHAP 7: Dapatkan Kunci Integrasi (Siap Digunakan!)
Ini adalah tahap akhir. Mengambil "nyawa" AI Anda untuk ditanamkan ke dalam aplikasi web SPK PKH Hulu Sungai Selatan.

1. Masih di menu **Deploy**, *scroll* ke bawah hingga menemukan bagian **Use with API** atau tombol **Get Code Snippet**.
2. Anda akan melihat sebuah kode panjang (Bisa pilih format cURL atau Python, tidak masalah).
3. Cari dan catat 2 hal ini dari kode tersebut:
   - **Model ID / Endpoint**: Biasanya formatnya `nama-project/angka-versi` (Contoh: `spk-pkh-hss/1`).
   - **API Key**: Deretan huruf/angka rahasia (Contoh: `api_key=xY82ns82Bns9Qwa`).
4. **SELESAI!** Serahkan *Model ID* dan *API Key* tersebut kepada tim pengembang (*Developer*/Saya), dan saya akan mengaktifkan kembali formulir *upload* foto di aplikasi SPK agar terhubung langsung dengan AI Anda!
