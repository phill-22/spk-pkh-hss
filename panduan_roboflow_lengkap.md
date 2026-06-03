# BUKU PANDUAN LENGKAP & DETAIL: Membuat AI Pendeteksi Kelayakan Rumah dengan Roboflow

Panduan ini disusun secara sangat mendetail agar siapa pun (termasuk yang tidak memiliki latar belakang IT) dapat membangun model Kecerdasan Buatan (AI) sendiri dari nol. Model AI ini akan digunakan sebagai "mata" bagi Sistem Pendukung Keputusan (SPK) PKH Hulu Sungai Selatan untuk menilai kelayakan fisik rumah secara otomatis.

---

## TAHAP 1: Persiapan Dataset (Pemotretan Lapangan)
Syarat utama AI yang cerdas adalah data yang banyak dan bervariasi. Anda tidak diizinkan mengambil foto dari internet, sehingga Anda harus turun ke lapangan.

### Langkah-langkah Pemotretan:
1. **Siapkan Perangkat:** Gunakan kamera HP (kamera 8 MP ke atas sudah lebih dari cukup). Pastikan lensa selalu bersih.
2. **Kumpulkan Volume Data:** Ambil minimal **200 - 300 lembar foto** rumah dari berbagai wilayah desa.
3. **Variasi Sudut Pandang (Angle):**
   - **Tampak Depan (Utuh):** Foto keseluruhan rumah dari halaman depan.
   - **Tampak Samping:** Memperlihatkan kondisi dinding samping.
   - **Zoom Detail:** Foto dari jarak dekat (1-2 meter) yang secara khusus memperlihatkan tekstur kayu keropos, bata retak, atau lantai tanah.
4. **Variasi Kondisi Fisik Rumah:**
   - Fotolah rumah yang **sangat bagus** (dinding plester rapi, lantai keramik).
   - Fotolah rumah yang **biasa saja** (dinding kayu utuh, lantai semen).
   - Fotolah rumah yang **sangat buruk** (dinding jebol, tambal sulam spanduk, atap mau roboh, lantai tanah becek).
5. **Variasi Cuaca & Cahaya:** Jangan hanya memotret siang hari. Sesekali memotretlah saat mendung, agak gelap, atau sore hari. Ini melatih AI agar tidak bingung jika suatu saat petugas memotret rumah saat cuaca gelap.

---

## TAHAP 2: Membuat Project di Platform Roboflow
Roboflow adalah platform tempat kita akan "mendidik" AI tersebut.

1. Buka aplikasi *browser* (Google Chrome / Mozilla Firefox) di laptop/PC Anda.
2. Ketik alamat: [app.roboflow.com](https://app.roboflow.com/)
3. Klik **Sign Up** (Daftar) menggunakan akun Google Anda.
4. Setelah masuk ke halaman *Dashboard* (Beranda), cari dan klik tombol ungu bertuliskan **"Create New Project"** (Buat Proyek Baru).
5. Akan muncul formulir pembuatan proyek:
   - **Project Type (Wajib Diperhatikan):** Pilih opsi **Object Detection (Bounding Box)**. *Jangan pilih opsi lain*. Tipe ini wajib dipilih karena dalam satu foto rumah, AI harus bisa mencari letak kerusakan yang posisinya bisa ada di mana saja.
   - **What are you detecting? (Apa yang Anda deteksi?):** Ketik `kondisi_material_rumah`.
   - **Project Name (Nama Proyek):** Ketik `Dataset-SPK-PKH-HSS`.
   - **License:** Biarkan *Public* (Publik).
6. Terakhir, klik tombol **Create Public Project**.

---

## TAHAP 3: Proses Anotasi / Pelabelan (TUGAS PALING KRUSIAL)
Ini adalah tahap di mana Anda bekerja sebagai "Guru" bagi AI. Komputer awalnya tidak tahu apa itu "kayu" atau "bata retak". Anda yang harus menunjukkannya dengan cara menggambar kotak (Bounding Box).

1. Klik tombol **Upload** atau seret 300 foto yang sudah Anda pindahkan ke laptop ke dalam halaman Roboflow.
2. Klik tombol **Save and Continue**.
3. Klik tombol **Assign to Myself** (Berikan tugas pelabelan ke diri saya sendiri).
4. Klik pada gambar pertama untuk membuka halaman **Alat Anotasi (Annotation Tool)**.
5. Gunakan klik-kiri dan tahan (*drag*) *mouse* Anda untuk menggambar kotak yang mengelilingi objek di dalam foto.

> [!CAUTION]
> **STRATEGI PELABELAN BERLAPIS (MULTI-LABELING): SANGAT PENTING!**
> Karena aplikasi SPK nanti menuntut penilaian "Tingkat Kelayakan" (bukan cuma jenis bahan), Anda harus membuat DUA jenis kotak pada gambar yang sama:
> 
> **Langkah A: Kotak Deteksi Material Dasarnya**
> Gambarlah satu kotak besar yang mengelilingi seluruh dinding rumah. Beri nama kotak (label) tersebut sesuai jenis bahannya.
> - Label yang bisa dipakai: `dinding_kayu`, `dinding_bata`, `dinding_bambu`, `lantai_tanah`, `lantai_semen`, `lantai_keramik`.
> 
> **Langkah B: Kotak Deteksi Kerusakan / Kondisi (Severity)**
> Perhatikan dinding yang baru saja Anda kotaki tadi. Apakah ada kerusakannya? Jika YA, buat kotak berwarna lain (kotak kecil) yang **hanya** melingkari area yang bolong, patah, atau hancur saja. Beri nama label sesuai tingkat keparahannya:
> - `rusak_ringan`: Jika hanya cat terkelupas, kayu sedikit kusam, atau semen retak rambut (retak halus).
> - `rusak_sedang`: Jika ada lubang sebesar kepalan tangan, beberapa lembar papan terlepas, atau bata terlihat rontok sebagian.
> - `rusak_berat`: Jika dinding bolong sangat besar, rangka kayu patah/melengkung seakan mau roboh, atau ditambal menggunakan karung/spanduk bekas.

**Contoh Kasus Pelabelan:**
Jika Anda melihat foto rumah kayu reyot yang dindingnya berlubang parah:
- Anda buat 1 kotak besar mengelilingi seluruh rumah ➡️ Beri nama: `dinding_kayu`.
- Anda buat 1 kotak kecil tepat di bagian lubangnya ➡️ Beri nama: `rusak_berat`.

6. Lakukan proses menggambar kotak ini satu per satu pada ke-300 foto Anda. (Catatan: Proses ini membutuhkan kesabaran ekstra dan bisa memakan waktu 1-2 hari pengerjaan manual).
7. Setelah ke-300 foto selesai dikotaki, perhatikan pojok kanan atas layar dan klik tombol **Add to Dataset**.
8. Akan muncul pop-up pembagian data (*Split*). Biarkan rasio otomatis (*70% Train, 20% Valid, 10% Test*). Lalu klik **Add Images**.

---

## TAHAP 4: Augmentasi (Memperbanyak Data Otomatis)
Ini adalah fitur rahasia agar AI Anda menjadi pintar seakan-akan Anda memiliki 900 foto, padahal aslinya hanya 300 foto. Sistem akan mengkloning foto Anda dan memberikan sedikit distorsi.

1. Buka menu **Generate** di menu vertikal sebelah kiri.
2. Di bagian **Preprocessing**, biarkan pengaturan otomatis bawaannya (*Auto-Orient* dan *Resize 640x640*). Pengaturan *Resize* ini memaksa semua foto Anda menjadi ukuran seragam agar memori *server* tidak *down*.
3. Di bagian **Augmentation**, klik tulisan "+ Add Augmentation". Tambahkan dan centang tiga efek berikut:
   - **Flip (Horizontal):** Akan membalikkan foto (kanan jadi kiri). Ini berguna agar AI mengenali rumah dari kedua sisi.
   - **Brightness (±15%):** Sistem akan membuat kloningan foto Anda versi agak gelap dan agak terang (menyimulasikan foto malam/siang).
   - **Blur (Maksimal 1px):** Sistem akan membuat foto sedikit buram. Ini menyimulasikan kejadian jika tangan petugas sedikit gemetar saat mengambil foto di lapangan.
4. Terakhir, klik tombol ungu besar **Generate**. Proses ini memakan waktu beberapa menit.

---

## TAHAP 5: Training Model (Proses AI Belajar)
Sekarang, Anda menyerahkan seluruh hasil kerja Anda ke Super-Komputer milik Roboflow untuk dipelajari polanya.

1. Setelah *Generate* selesai, Anda akan dialihkan ke halaman *Versions*.
2. Klik tombol ungu **Train with Roboflow**.
3. Di pilihan model, pilih opsi **Roboflow 3.0 Object Detection (Fast)** agar lebih ringan dan cepat.
4. Pilih opsi **Train from Scratch** (Pelatihan dari nol) karena Anda tidak menggunakan model orang lain.
5. Klik **Start Training**.
6. **PROSES INI SANGAT LAMA!** Tergantung jumlah foto Anda, proses ini bisa memakan waktu 1 hingga 5 Jam. Anda boleh mematikan laptop Anda, karena proses berjalan di awan (*cloud server*). Roboflow akan mengirimkan notifikasi Email kepada Anda jika proses belajar AI sudah selesai (Status mencapai 100%).

---

## TAHAP 6: Cara Mendapatkan Kunci Integrasi (Deployment)
Jika AI sudah selesai berlatih, kita harus menghubungkan 'otak' AI tersebut ke dalam Aplikasi SPK PKH yang sudah kita bangun.

1. Buka kembali Roboflow Anda dan masuk ke menu **Deploy** (di sebelah kiri).
2. *Scroll* layar Anda ke bawah hingga menemukan bagian berjudul **"Use with API"** atau **"Get Code Snippet"**.
3. Pilih format kodenya menjadi **cURL** atau **Python** (Bebas, yang penting menampilkan kodenya).
4. Di dalam tumpukan kode yang rumit tersebut, Anda **wajib mencari dan menyalin (Copy) DUA KUNCI RAHASIA**:
   - **Model ID:** Bentuknya seperti alamat URL singkat, contoh: `spk-pkh-hss/1`
   - **API Key:** Bentuknya seperti huruf acak panjang, contoh: `api_key=XyZ928BnLqW12`

> [!IMPORTANT]
> **TAHAP FINAL: Serahkan Kedua Kunci di atas kepada Programmer/Developer!**
> Segera setelah Anda mendapatkan **Model ID** dan **API Key**, Anda telah berhasil membuat AI. Serahkan kedua kode rahasia itu kepada *Developer*, dan saya akan memasukkannya ke dalam modul file `config/app.php` di dalam web SPK.

---

### BAGAIMANA SISTEM SPK MENILAINYA NANTI? (Alur Logika Otomatis)

Setelah *Developer* menempelkan API Key ke dalam aplikasi web, maka alur kerja aplikasi saat digunakan oleh Petugas Lapangan adalah sebagai berikut:

1. Petugas Lapangan menekan tombol **Upload Foto** di aplikasi SPK.
2. Sistem web akan diam-diam menembakkan foto tersebut ke *server* Roboflow.
3. Model AI Roboflow yang telah Anda latih akan menganalisis foto tersebut dalam hitungan detik.
4. Roboflow mengembalikan jawaban (berupa kode JSON) ke aplikasi SPK kita: 
   *"Saya mendeteksi ada **dinding_kayu** dengan kepastian 92%, dan saya melihat di sebelah kanan ada bagian yang **rusak_berat** dengan kepastian 88%."*
5. **Rule Engine (Otak SPK)** akan langsung menyimpulkan:
   > "Karena terdeteksi *rusak_berat*, maka nilai kualitas kayu tersebut digugurkan. Skor Kriteria Dinding akan otomatis dimasukkan ke tabel VIKOR/SAW dengan **Skor 1 (Sangat Buruk / Sangat Layak Menerima PKH)**."
6. Jika Roboflow membalas *"Saya mendeteksi **dinding_bata** dan tidak ada kerusakan yang terdeteksi (Layak)"*, maka Rule Engine SPK akan memberi **Skor 4 atau 5 (Bagus / Tidak Layak Terima PKH)**.

Dengan logika berlapis seperti ini, sistem SPK akan sepenuhnya meniru cara pikir manusia saat menginspeksi kelayakan sebuah bangunan rumah.
