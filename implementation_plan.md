# SPK Penentuan Penerima Bantuan PKH — Dinas Sosial Kab. Hulu Sungai Selatan

Sistem Pendukung Keputusan berbasis web untuk mengotomatisasi penyeleksian calon penerima bantuan PKH menggunakan metode **SAW** dengan pembobotan **ROC (Rank Order Centroid)**, komparasi metode **VIKOR**, modul evaluasi akurasi, serta **Computer Vision (Roboflow)** untuk penilaian otomatis kondisi rumah dari foto.

---

## User Review Required

> [!IMPORTANT]
> **Roboflow API Key**: Untuk integrasi Computer Vision, diperlukan API Key dari Roboflow. Apakah Anda sudah memiliki akun Roboflow dan project/model yang sudah di-train untuk deteksi kondisi rumah, material dinding, dan material lantai?

> [!IMPORTANT]
> **Model Roboflow**: Ada dua opsi pendekatan CV:
> - **Opsi A**: Menggunakan model yang sudah ada di Roboflow Universe (jika tersedia model deteksi material bangunan)
> - **Opsi B**: Membuat project baru di Roboflow, upload dataset rumah berlabel, lalu train model custom
> 
> Mohon konfirmasi opsi mana yang dipilih, atau apakah perlu saya bantu riset model yang tersedia di Roboflow Universe.

> [!WARNING]
> **Fallback Manual**: Jika koneksi ke Roboflow API gagal atau hasil deteksi kurang akurat, sistem akan tetap menyediakan opsi input manual untuk skor kondisi rumah. Apakah ini pendekatan yang tepat?

## Open Questions

1. **Roboflow Model ID / Project**: Apakah sudah ada model Roboflow yang siap digunakan? Jika ya, mohon berikan Model ID dan API Key-nya.
2. **Kategori Penilaian Rumah dari CV**: Rencana saya untuk mapping hasil deteksi CV ke skor:
   - **Kondisi Rumah**: Baik(4) / Sedang(3) / Buruk(2) / Sangat Buruk(1)
   - **Material Dinding**: Beton/Bata(4) / Kayu(3) / Papan/Triplek(2) / Bambu/Bilik(1)
   - **Material Lantai**: Keramik(4) / Ubin/Semen(3) / Papan(2) / Tanah(1)
   
   Apakah skala dan kategori ini sesuai?
3. **Ukuran Foto**: Apakah ada batasan ukuran foto yang diunggah? (Rencana: max 5MB per foto, format JPG/PNG)
4. **Kriteria Non-CV**: Selain 3 kriteria dari CV (kondisi rumah, dinding, lantai), kriteria lain apa saja yang biasa digunakan? (Contoh: penghasilan, tanggungan, pendidikan, pekerjaan, dll.)

---

## Arsitektur Sistem

```mermaid
graph TB
    subgraph "Frontend Layer"
        UI["🖥️ UI Layer<br/>HTML5 + CSS3 + JavaScript"]
        CHART["📊 Chart.js<br/>Visualisasi"]
        UPLOAD["📸 Photo Upload<br/>Drag & Drop"]
    end
    
    subgraph "Backend Layer — PHP 8.x Native OOP"
        AUTH["🔐 Auth Module"]
        CRUD["📋 CRUD Module"]
        ROC["⚖️ ROC Weight Engine"]
        SAW["🧮 SAW Engine"]
        VIKOR["📐 VIKOR Engine"]
        EVAL["🔍 Evaluation Engine"]
        CV["🤖 CV Integration"]
        PDF["📄 PDF Generator"]
    end
    
    subgraph "External Services"
        ROBO["☁️ Roboflow API<br/>Inference"]
    end
    
    subgraph "Database — MySQL"
        DB["💾 MySQL 8.0"]
        FILES["📁 File Storage<br/>uploads/"]
    end
    
    UI --> AUTH
    UI --> CRUD
    UPLOAD --> CV
    CV -->|"HTTP POST"| ROBO
    ROBO -->|"JSON Response"| CV
    CV --> DB
    ROC --> SAW
    ROC --> VIKOR
    SAW --> DB
    VIKOR --> DB
    EVAL --> DB
    PDF --> DB
    CRUD --> DB
    UPLOAD --> FILES
```

---

## Proposed Changes

### 1. Database Schema

#### [NEW] `database/spk_pkh.sql`

| Tabel | Deskripsi |
|-------|-----------|
| `users` | Data pengguna sistem (admin, petugas, pimpinan) |
| `periode` | Periode penilaian dengan filter bulan & tahun |
| `kriteria` | Master kriteria — CRUD fleksibel, simpan urutan ranking untuk ROC |
| `alternatif` | Data calon penerima bantuan per periode |
| `foto_rumah` | 4 foto rumah per alternatif (depan, samping, dalam, + 1 opsional) |
| `hasil_cv` | Hasil deteksi Roboflow per foto (label, confidence, raw JSON) |
| `nilai_alternatif` | Matriks nilai alternatif per kriteria (termasuk nilai dari CV) |
| `hasil_saw` | Hasil perhitungan SAW (nilai preferensi & ranking) |
| `hasil_vikor` | Hasil perhitungan VIKOR (Q, S, R & ranking) |
| `data_manual` | Data keputusan manual Dinsos untuk validasi |
| `evaluasi` | Hasil evaluasi akurasi |
| `verifikasi` | Status verifikasi pimpinan |
| `log_aktivitas` | Audit trail |

**Detail Tabel Baru/Berubah:**

```sql
-- Periode dengan dukungan filter bulan & tahun
CREATE TABLE periode (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    bulan TINYINT NOT NULL,          -- 1-12
    tahun SMALLINT NOT NULL,         -- 2024, 2025, dst
    status ENUM('aktif','selesai','arsip') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (bulan, tahun)
);

-- Kriteria fleksibel dengan ranking untuk ROC
CREATE TABLE kriteria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(10) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    tipe ENUM('benefit','cost') NOT NULL,
    ranking INT NOT NULL,            -- Urutan kepentingan (1 = paling penting)
    bobot DECIMAL(10,6),             -- Auto-calculated via ROC
    sumber ENUM('manual','cv') DEFAULT 'manual',  -- Apakah nilai dari input manual atau CV
    keterangan TEXT,
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Foto rumah calon penerima
CREATE TABLE foto_rumah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    alternatif_id INT NOT NULL,
    tipe_foto ENUM('depan','samping','dalam','lainnya') NOT NULL,
    nama_file VARCHAR(255) NOT NULL,
    path_file VARCHAR(500) NOT NULL,
    ukuran INT,                       -- bytes
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE
);

-- Hasil deteksi Computer Vision dari Roboflow
CREATE TABLE hasil_cv (
    id INT AUTO_INCREMENT PRIMARY KEY,
    foto_id INT NOT NULL,
    alternatif_id INT NOT NULL,
    model_id VARCHAR(100),            -- Roboflow model identifier
    label_kondisi VARCHAR(50),        -- baik/sedang/buruk/sangat_buruk
    label_dinding VARCHAR(50),        -- beton/kayu/papan/bambu
    label_lantai VARCHAR(50),         -- keramik/semen/papan/tanah
    confidence_kondisi DECIMAL(5,4),  -- 0.0000 - 1.0000
    confidence_dinding DECIMAL(5,4),
    confidence_lantai DECIMAL(5,4),
    skor_kondisi TINYINT,             -- 1-4 mapped score
    skor_dinding TINYINT,             -- 1-4 mapped score
    skor_lantai TINYINT,              -- 1-4 mapped score
    raw_response JSON,                -- Full Roboflow API response
    processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (foto_id) REFERENCES foto_rumah(id) ON DELETE CASCADE,
    FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE
);
```

**ER Diagram:**

```mermaid
erDiagram
    USERS ||--o{ LOG_AKTIVITAS : "melakukan"
    PERIODE ||--o{ ALTERNATIF : "memiliki"
    ALTERNATIF ||--o{ FOTO_RUMAH : "memiliki 4 foto"
    FOTO_RUMAH ||--o{ HASIL_CV : "dideteksi"
    ALTERNATIF ||--o{ NILAI_ALTERNATIF : "dinilai"
    KRITERIA ||--o{ NILAI_ALTERNATIF : "menggunakan"
    PERIODE ||--o{ HASIL_SAW : "menghasilkan"
    PERIODE ||--o{ HASIL_VIKOR : "menghasilkan"
    ALTERNATIF ||--o{ HASIL_SAW : "ranking"
    ALTERNATIF ||--o{ HASIL_VIKOR : "ranking"
    PERIODE ||--o{ EVALUASI : "dievaluasi"
    PERIODE ||--o{ VERIFIKASI : "diverifikasi"
    PERIODE ||--o{ DATA_MANUAL : "pembanding"
```

---

### 2. Konfigurasi

#### [NEW] `config/database.php`
- Koneksi PDO MySQL, charset UTF-8, error mode exception

#### [NEW] `config/app.php`
- Konstanta aplikasi, base URL, timezone Asia/Makassar
- Konfigurasi upload: max size 5MB, allowed types (jpg, jpeg, png)
- Konfigurasi Roboflow: API URL, API Key, Model ID

---

### 3. Core Classes

#### [NEW] `classes/Database.php`
- Singleton PDO wrapper dengan prepared statements

#### [NEW] `classes/Auth.php`
- Login/logout, session management, RBAC
- Password hashing bcrypt

#### [NEW] `classes/Kriteria.php`
- Full CRUD kriteria
- Auto-assign ranking saat tambah/ubah
- Trigger recalculate bobot ROC saat ada perubahan

#### [NEW] `classes/ROC.php` — **Rank Order Centroid Weight Calculator**

Metode ROC menghitung bobot otomatis berdasarkan urutan ranking kepentingan kriteria:

```
Formula ROC:
W_k = (1/n) × Σ(1/i) untuk i dari k sampai n

Contoh untuk 6 kriteria (n=6):
  Rank 1: W₁ = (1/6)(1/1 + 1/2 + 1/3 + 1/4 + 1/5 + 1/6) = 0.4083
  Rank 2: W₂ = (1/6)(1/2 + 1/3 + 1/4 + 1/5 + 1/6)       = 0.2417
  Rank 3: W₃ = (1/6)(1/3 + 1/4 + 1/5 + 1/6)               = 0.1583
  Rank 4: W₄ = (1/6)(1/4 + 1/5 + 1/6)                     = 0.1028
  Rank 5: W₅ = (1/6)(1/5 + 1/6)                             = 0.0611
  Rank 6: W₆ = (1/6)(1/6)                                   = 0.0278
  Total  = 1.0000 ✓
```

**Fitur:**
- Otomatis recalculate saat kriteria ditambah/dihapus/diubah rankingnya
- Drag-and-drop reorder ranking di UI
- Visualisasi bobot dalam bentuk horizontal bar chart

#### [NEW] `classes/Alternatif.php`
- CRUD data calon penerima
- Import CSV
- Filter per periode (bulan/tahun)

#### [NEW] `classes/FotoRumah.php`
- Upload handler untuk 4 foto (depan, samping, dalam, lainnya)
- Validasi file (tipe, ukuran max 5MB)
- Resize/compress untuk optimasi storage
- Thumbnail generation untuk preview

#### [NEW] `classes/RoboflowCV.php` — **Computer Vision Integration**

```mermaid
sequenceDiagram
    participant P as Petugas
    participant S as Server PHP
    participant R as Roboflow API
    participant DB as MySQL
    
    P->>S: Upload 4 foto rumah
    S->>S: Validasi & simpan foto
    S->>DB: INSERT foto_rumah
    
    loop Untuk setiap foto
        S->>R: POST /model/predict<br/>image file + API key
        R-->>S: JSON response<br/>{predictions, labels, confidence}
        S->>S: Parse & map labels ke skor (1-4)
    end
    
    S->>S: Aggregate skor dari semua foto<br/>(rata-rata atau max confidence)
    S->>DB: INSERT hasil_cv
    S->>DB: UPDATE nilai_alternatif<br/>(auto-fill kriteria CV)
    S-->>P: Tampilkan hasil deteksi<br/>+ preview anotasi
```

**Pipeline CV:**
1. **Upload**: Petugas upload 4 foto via drag-and-drop
2. **Preprocessing**: Server resize foto ke dimensi optimal untuk model
3. **Inference**: Kirim ke Roboflow Inference API via HTTP POST
4. **Parsing**: Parse response JSON, ekstrak label dan confidence
5. **Mapping**: Map label deteksi ke skor numerik:

| Deteksi | Label | Skor |
|---------|-------|------|
| **Kondisi Rumah** | Baik | 4 |
| | Sedang | 3 |
| | Buruk | 2 |
| | Sangat Buruk | 1 |
| **Material Dinding** | Beton/Bata | 4 |
| | Kayu | 3 |
| | Papan/Triplek | 2 |
| | Bambu/Bilik | 1 |
| **Material Lantai** | Keramik/Granit | 4 |
| | Ubin/Semen | 3 |
| | Papan Kayu | 2 |
| | Tanah | 1 |

6. **Aggregation**: Jika multiple foto mendeteksi hal sama, ambil hasil dengan confidence tertinggi
7. **Auto-fill**: Skor otomatis diisi ke `nilai_alternatif` untuk kriteria bertipe `sumber='cv'`
8. **Fallback**: Jika API gagal/confidence < 0.5, tampilkan warning dan izinkan input manual

#### [NEW] `classes/NilaiAlternatif.php`
- Input matriks nilai (manual + auto dari CV)
- Indikator visual: nilai dari CV ditandai badge 🤖, manual ditandai ✏️

#### [NEW] `classes/SAW.php`
- Normalisasi, pembobotan (pakai bobot ROC), ranking
- Simpan detail step-by-step ke database

#### [NEW] `classes/VIKOR.php`
- Hitung S, R, Q dengan parameter v=0.5
- Cek kondisi kompromi
- Simpan detail step-by-step

#### [NEW] `classes/Evaluasi.php`
- Perbandingan SAW vs Manual, VIKOR vs Manual, SAW vs VIKOR
- Metrik: Exact Match %, Top-N Match %, Spearman Rank Correlation

#### [NEW] `classes/Verifikasi.php`
- Status: Menunggu / Disetujui / Ditolak / Survei Ulang
- Catatan pimpinan, timestamp

#### [NEW] `classes/Laporan.php` — **PDF Export**

Menggunakan library **Dompdf** (PHP native, no composer required — single include):

- **Laporan Ranking SAW**: Tabel lengkap dengan matriks normalisasi, bobot ROC, nilai preferensi, ranking final
- **Laporan Ranking VIKOR**: Tabel S, R, Q, ranking, kondisi kompromi
- **Laporan Perbandingan**: Side-by-side SAW vs VIKOR vs Manual
- **Laporan Evaluasi Akurasi**: Persentase kecocokan, grafik (embedded chart image)
- **Berita Acara**: Format resmi dengan kop Dinsos HSS, tanda tangan
- **Laporan Per Individu**: Detail calon penerima + foto rumah + hasil CV

Semua laporan:
- Header: Logo + Kop Surat Dinas Sosial Kab. HSS
- Footer: Halaman, tanggal cetak
- Watermark: "RAHASIA" atau "DRAFT" (opsional)
- Orientation: Landscape untuk tabel lebar, Portrait untuk surat

---

### 4. Modul Halaman

#### Navigasi Sidebar:

```
📊 Dashboard
├── 👥 Manajemen Pengguna (Admin)
├── 📋 Kriteria & Bobot ROC
│   ├── Kelola Kriteria (CRUD)
│   └── Konfigurasi Ranking ROC
├── 📅 Periode Penilaian
│   └── Filter: Bulan | Tahun
├── 👤 Data Calon Penerima
│   ├── Input Data & Foto
│   └── Import CSV
├── 🤖 Deteksi Foto (CV)
│   ├── Proses Deteksi
│   └── Review Hasil CV
├── 📝 Input Nilai Alternatif
├── ⚙️ Perhitungan
│   ├── Bobot ROC
│   ├── Proses SAW
│   ├── Proses VIKOR
│   └── Perbandingan Hasil
├── 🔍 Evaluasi Sistem
│   ├── Input Data Manual
│   ├── Analisis Akurasi
│   └── Komparasi Metode
├── ✅ Verifikasi Pimpinan
├── 📄 Laporan (PDF)
│   ├── Laporan Ranking
│   ├── Laporan Evaluasi
│   └── Berita Acara
└── 📜 Log Aktivitas (Admin)
```

#### [NEW] `pages/dashboard.php`
- Statistik ringkasan + filter periode (dropdown bulan/tahun)
- Card widgets: Total alternatif, kriteria aktif, pending verifikasi, akurasi sistem
- Chart perbandingan ranking SAW vs VIKOR (Chart.js)
- Gauge akurasi sistem
- Timeline aktivitas terbaru

#### [NEW] `pages/kriteria/`
- **`index.php`**: Tabel kriteria dengan kolom Ranking, Bobot ROC (auto), Tipe
- **`form.php`**: Form CRUD kriteria
- **`ranking.php`**: Drag-and-drop reorder ranking → auto-recalculate bobot ROC
- Visualisasi bobot ROC (horizontal bar chart)
- Indikator sumber kriteria: Manual ✏️ atau CV 🤖

#### [NEW] `pages/periode/`
- **`index.php`**: Daftar periode dengan filter bulan & tahun
- **`form.php`**: Buat periode baru
- Filter global yang berlaku di semua halaman

#### [NEW] `pages/alternatif/`
- **`index.php`**: Tabel calon penerima (filter per periode)
- **`form.php`**: Form input data + upload 4 foto rumah
  - Drag-and-drop upload area untuk setiap kategori foto
  - Preview thumbnail setelah upload
  - Progress bar upload
- **`import.php`**: Import dari CSV
- **`detail.php`**: Detail lengkap + gallery foto + hasil CV

#### [NEW] `pages/cv/` — **Modul Computer Vision**
- **`proses.php`**: 
  - Tombol "🤖 Proses Deteksi" per alternatif atau batch
  - Progress indicator saat proses API
  - Loading animation dengan pesan status
- **`review.php`**: 
  - Grid gallery foto dengan overlay hasil deteksi
  - Label + confidence score per foto
  - Skor mapping (1-4) yang dihasilkan
  - Tombol "✏️ Koreksi Manual" jika hasil kurang akurat
  - Badge confidence: Hijau (>80%), Kuning (50-80%), Merah (<50%)

#### [NEW] `pages/perhitungan/`
- **`roc.php`**: Tampilkan formula dan hasil perhitungan bobot ROC step-by-step
- **`saw.php`**: Step-by-step SAW (matriks → normalisasi → terbobot → preferensi → ranking)
- **`vikor.php`**: Step-by-step VIKOR (f* f- → S R → Q → ranking → kompromi)
- **`perbandingan.php`**: Side-by-side table SAW vs VIKOR ranking

#### [NEW] `pages/evaluasi/`
- **`input_manual.php`**: Input/import data keputusan manual Dinsos
- **`analisis.php`**: Dashboard evaluasi:
  - Akurasi SAW vs Manual (%)
  - Akurasi VIKOR vs Manual (%)
  - Spearman Rank Correlation coefficient
  - Tabel detail kecocokan per alternatif
  - Bar chart overlay perbandingan

#### [NEW] `pages/verifikasi/`
- Daftar alternatif top-ranked dengan foto thumbnail
- Tombol aksi: ✅ Setujui | ❌ Tolak | 🔄 Survei Ulang
- Modal catatan pimpinan
- Filter status verifikasi

#### [NEW] `pages/laporan/`
- **`ranking.php`**: Preview + tombol "📥 Download PDF"
- **`evaluasi.php`**: Preview + download PDF
- **`berita_acara.php`**: Preview berita acara + download PDF
- Semua laporan include filter periode

---

### 5. Assets & UI

#### [NEW] `assets/css/style.css`

```css
/* Color System — Green Institutional Theme */
:root {
    --primary: #2E8B57;
    --primary-dark: #236B43;
    --primary-light: #3CB371;
    --primary-pale: #E8F5E9;
    --accent: #2ECC71;
    --text-dark: #1A1A2E;
    --text-muted: #6B7280;
    --bg-main: #F8FAF9;
    --bg-card: #FFFFFF;
    --border: #E2E8F0;
    --danger: #E74C3C;
    --warning: #F39C12;
    --success: #27AE60;
    --info: #3498DB;
    --sidebar-bg: #1A2E28;
    --sidebar-text: #CBD5E1;
    --cv-badge: #8E44AD;    /* Purple untuk badge CV */
}
```

**Design Features:**
- Inter font (Google Fonts)
- Collapsible sidebar dengan animasi smooth
- White-space maximized untuk tabel matriks
- Card-based layout + subtle shadow
- Drag-and-drop upload area dengan dotted border
- Photo gallery grid dengan hover zoom
- Badge confidence CV (color-coded)
- Responsive tables dengan horizontal scroll
- Print-friendly CSS untuk laporan
- Skeleton loading untuk proses CV

#### [NEW] `assets/js/app.js`
- Sidebar toggle
- SweetAlert2 konfirmasi
- Form validation
- Drag-and-drop file upload
- Image preview
- AJAX untuk proses CV
- Dynamic table sort/filter

#### [NEW] `assets/js/chart-config.js`
- Chart.js konfigurasi dashboard

#### [NEW] `assets/js/cv-handler.js`
- Upload progress tracking
- CV process status polling
- Result overlay rendering

#### [NEW] `vendor/dompdf/` — PDF Library
- Dompdf library untuk generate PDF
- Didownload langsung (tanpa Composer)

---

### 6. Struktur Folder Final

```
spk-pkh/
├── config/
│   ├── database.php
│   └── app.php
├── classes/
│   ├── Database.php
│   ├── Auth.php
│   ├── Kriteria.php
│   ├── ROC.php                 ← NEW: Rank Order Centroid
│   ├── Alternatif.php
│   ├── FotoRumah.php           ← NEW: Upload handler
│   ├── RoboflowCV.php          ← NEW: CV integration
│   ├── NilaiAlternatif.php
│   ├── SAW.php
│   ├── VIKOR.php
│   ├── Evaluasi.php
│   ├── Verifikasi.php
│   └── Laporan.php             ← Updated: PDF export
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   ├── app.js
│   │   ├── chart-config.js
│   │   └── cv-handler.js       ← NEW
│   └── img/
│       └── logo.png
├── vendor/
│   └── dompdf/                 ← NEW: PDF library
├── includes/
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
├── pages/
│   ├── dashboard.php
│   ├── users/
│   ├── kriteria/
│   │   ├── index.php
│   │   ├── form.php
│   │   └── ranking.php         ← NEW: ROC ranking UI
│   ├── periode/                ← NEW
│   ├── alternatif/
│   │   ├── index.php
│   │   ├── form.php            ← Updated: + foto upload
│   │   ├── detail.php          ← NEW: gallery + CV results
│   │   └── import.php
│   ├── cv/                     ← NEW: Computer Vision module
│   │   ├── proses.php
│   │   └── review.php
│   ├── nilai/
│   ├── perhitungan/
│   │   ├── roc.php             ← NEW
│   │   ├── saw.php
│   │   ├── vikor.php
│   │   └── perbandingan.php
│   ├── evaluasi/
│   ├── verifikasi/
│   └── laporan/
├── uploads/                    ← NEW: foto storage
│   └── rumah/
│       └── {alternatif_id}/
├── database/
│   └── spk_pkh.sql
├── api/                        ← NEW: internal AJAX endpoints
│   ├── cv_process.php
│   ├── upload_foto.php
│   └── get_ranking.php
├── index.php
└── logout.php
```

---

## Hak Akses Per Role

| Modul | Admin | Petugas | Pimpinan |
|-------|:-----:|:-------:|:--------:|
| Dashboard | ✅ | ✅ | ✅ |
| Manajemen Pengguna | ✅ | ❌ | ❌ |
| Kriteria & Bobot ROC | ✅ | ✅ | 👁️ |
| Periode | ✅ | ✅ | 👁️ |
| Data Calon + Upload Foto | ✅ | ✅ | 👁️ |
| Proses Deteksi CV | ✅ | ✅ | 👁️ |
| Input Nilai | ✅ | ✅ | 👁️ |
| Perhitungan SAW/VIKOR | ✅ | ✅ | 👁️ |
| Evaluasi Sistem | ✅ | ✅ | ✅ |
| Verifikasi | ❌ | ❌ | ✅ |
| Laporan & PDF | ✅ | 👁️ | ✅ |
| Log Aktivitas | ✅ | ❌ | ❌ |

---

## Alur Kerja (Workflow) Lengkap

```mermaid
flowchart TD
    A["1. Admin buat Periode Baru<br/>(bulan/tahun)"] --> B
    B["2. Petugas kelola Kriteria<br/>CRUD + atur ranking ROC"] --> C
    C["3. Sistem hitung Bobot ROC<br/>otomatis dari ranking"] --> D
    D["4. Petugas input Data<br/>Calon Penerima"] --> E
    E["5. Petugas upload 4 Foto<br/>Rumah per calon"] --> F
    F["6. Sistem kirim foto ke<br/>Roboflow API (CV)"] --> G
    G{"7. Deteksi<br/>berhasil?"}
    G -->|"Ya"| H["8a. Auto-fill skor CV<br/>ke nilai alternatif"]
    G -->|"Tidak/Low confidence"| I["8b. Petugas input manual<br/>skor kondisi rumah"]
    H --> J
    I --> J
    J["9. Petugas input nilai<br/>kriteria non-CV"] --> K
    K["10. Sistem jalankan<br/>SAW + VIKOR"] --> L
    L["11. Tampilkan ranking<br/>& perbandingan"] --> M
    M["12. Petugas input<br/>data manual Dinsos"] --> N
    N["13. Sistem evaluasi<br/>akurasi (%)"] --> O
    O["14. Pimpinan verifikasi<br/>✅ ❌ 🔄"] --> P
    P["15. Generate & cetak<br/>Laporan PDF"]
    
    style F fill:#8E44AD,color:white
    style G fill:#F39C12,color:white
    style K fill:#2E8B57,color:white
    style N fill:#3498DB,color:white
    style O fill:#E74C3C,color:white
```

---

## Verification Plan

### Automated Tests
1. **Unit Test ROC**: Verifikasi formula ROC dengan 6 kriteria → cocok dengan hasil manual
2. **Unit Test SAW**: Dataset contoh 5 alternatif × 4 kriteria → validasi normalisasi & ranking
3. **Unit Test VIKOR**: Dataset contoh → validasi S, R, Q, ranking, kondisi kompromi
4. **Test CV Integration**: Mock Roboflow API response → validasi parsing & mapping skor
5. **Test PDF Generation**: Generate laporan → buka di PDF viewer → cek format
6. **Test RBAC**: Login per role → cek akses modul

### Manual Verification
1. **UI Review**: Semua halaman tampil benar dengan tema hijau
2. **Upload Test**: Upload 4 foto → preview → proses CV → hasil terisi
3. **Full Workflow**: Simulasi alur lengkap dari periode → input → CV → hitung → evaluasi → verifikasi → PDF
4. **Filter Periode**: Test filter bulan & tahun di semua halaman data
5. **ROC Reorder**: Drag-and-drop ranking → bobot terupdate otomatis
6. **PDF Output**: Download semua jenis laporan, verifikasi format & konten
7. **Responsive**: Test sidebar collapse di berbagai lebar layar

---

## Jadwal Pengerjaan — 6 Hari

> [!IMPORTANT]
> Deadline: **6 hari** dari persetujuan. Target selesai: **31 Mei 2026**.
> Model Roboflow perlu di-train paralel oleh user — sistem tetap bisa berjalan dengan fallback input manual.

### Hari 1 — Fondasi (Database + Auth + Layout)

| Deliverable | Detail |
|-------------|--------|
| ✅ `database/spk_pkh.sql` | Seluruh schema 12 tabel + relasi + data dummy |
| ✅ `config/database.php` | Koneksi PDO MySQL |
| ✅ `config/app.php` | Konstanta app, session, timezone, upload config, Roboflow config |
| ✅ `classes/Database.php` | Singleton PDO wrapper |
| ✅ `classes/Auth.php` | Login, logout, session, RBAC, log aktivitas |
| ✅ `assets/css/style.css` | Seluruh design system: tema hijau, sidebar, card, tabel, form, badge |
| ✅ `assets/js/app.js` | Sidebar toggle, form validation, SweetAlert2 |
| ✅ `includes/header.php` | Head HTML, navbar top |
| ✅ `includes/sidebar.php` | Collapsible sidebar dengan menu per role |
| ✅ `includes/footer.php` | Footer + script includes |
| ✅ `index.php` | Halaman login |
| ✅ `logout.php` | Destroy session |
| ✅ `pages/users/` | CRUD pengguna (Admin only) |

### Hari 2 — Kriteria + ROC + Periode + Alternatif

| Deliverable | Detail |
|-------------|--------|
| ✅ `classes/Kriteria.php` | CRUD kriteria, validasi kode unik |
| ✅ `classes/ROC.php` | Formula ROC, auto-recalculate, step-by-step |
| ✅ `classes/Periode.php` | CRUD periode, filter bulan/tahun |
| ✅ `classes/Alternatif.php` | CRUD alternatif, import CSV, search |
| ✅ `classes/FotoRumah.php` | Upload handler, validasi, resize, thumbnail |
| ✅ `pages/kriteria/` | Tabel kriteria, form CRUD, drag-and-drop ranking, chart bobot ROC |
| ✅ `pages/periode/` | Daftar periode, form buat baru, filter |
| ✅ `pages/alternatif/` | Tabel calon, form input (tanpa foto), detail, import CSV |

### Hari 3 — Input Nilai + Rule Engine (Revisi Sub-Kriteria)

> **REVISI TERBARU**: Petugas akan melakukan input data berupa nilai aslinya/mentah (misal teks "Kayu" atau angka "2100000") secara **bebas (teks/angka)**. Sistem yang akan secara otomatis mengonversi data mentah tersebut menjadi skor baku (1, 2, 3, dsb.) berdasarkan aturan yang telah didefinisikan Admin.

| Deliverable | Detail |
|-------------|--------|
| ✅ `database/spk_pkh.sql` | 1. Tambah tabel `sub_kriteria` (id, kriteria_id, tipe_aturan (range/teks), batas_bawah, batas_atas, teks, nilai)<br>2. Alter tabel `nilai_alternatif`: tambah kolom `raw_data` VARCHAR(255). |
| ✅ `classes/SubKriteria.php` | Model CRUD untuk aturan pemetaan tiap kriteria. Dilengkapi fungsi `mapValue($kriteriaId, $rawData)` untuk mengonversi input petugas ke skor baku. |
| ✅ `pages/kriteria/pengaturan_nilai.php` | Antarmuka Admin untuk mendefinisikan aturan pemetaan tiap kriteria (Aturan Teks vs Aturan Rentang Angka). |
| ✅ `pages/nilai/index.php` | Form input mentah (teks jadi dropdown untuk validasi, angka/rupiah diketik bebas). |
| ✅ `classes/NilaiAlternatif.php` | Saat simpan, sistem menerima input, memanggil fungsi `mapValue()`, menyimpan input asli ke `raw_data`, dan skornya ke kolom `nilai`. |
| ✅ `classes/SAW.php` & `VIKOR.php` | Diperbarui agar membaca array bersarang (raw & nilai) dari kolom `nilai` hasil pemetaan. |
| ❌ `assets/js/cv-handler.js` | ~~Upload progress, CV process AJAX, result overlay~~ *(Dibatalkan)* |
| ❌ `pages/cv/` | ~~Proses deteksi batch/individual, review hasil, koreksi manual~~ *(Dibatalkan)* |
| ✅ `pages/nilai/` | Matriks input inline editing (Tabel & Kartu view) |
| ✅ `pages/perhitungan/` | Step-by-step SAW, VIKOR, ROC, perbandingan side-by-side (ditambah Kesimpulan) |
| ❌ `api/cv_process.php` | ~~AJAX endpoint untuk proses CV~~ *(Dibatalkan)* |
| ❌ `api/upload_foto.php` | ~~AJAX endpoint upload foto~~ *(Dibatalkan)* |

### Hari 4 — Evaluasi + Verifikasi + Laporan PDF

| Deliverable | Detail |
|-------------|--------|
| ✅ `classes/Evaluasi.php` | Exact Match, Top-N, Spearman Correlation, bandingkan metode |
| ✅ `classes/Verifikasi.php` | Setujui/tolak/survei ulang, catatan, statistik |
| ✅ `classes/Laporan.php` | Generate PDF dengan Dompdf |
| ✅ `vendor/dompdf/` | Include Dompdf library |
| ✅ `pages/evaluasi/` | Input data manual, dashboard analisis akurasi, komparasi metode |
| ✅ `pages/verifikasi/` | List ranking + foto, tombol aksi, filter status |
| ✅ `pages/laporan/` | Preview + download PDF: ranking, evaluasi, berita acara |

### Hari 5 — Dashboard + Polish + Integrasi

| Deliverable | Detail |
|-------------|--------|
| ✅ `pages/dashboard.php` | Widget statistik, chart SAW vs VIKOR, gauge akurasi, notifikasi |
| ✅ `assets/js/chart-config.js` | Konfigurasi Chart.js: bar, doughnut, line chart |
| ✅ Polish seluruh UI | Konsistensi tema, spacing, responsive, hover effects, animasi |
| ✅ Integrasi end-to-end | Test alur lengkap: login → input → CV → hitung → evaluasi → verifikasi → PDF |
| ✅ Log aktivitas | Halaman log (Admin only), pencatatan semua aksi |
| ✅ Filter periode global | Dropdown filter di header berlaku di semua halaman |

### Hari 6 — Testing + Bug Fixing + Finalisasi

| Deliverable | Detail |
|-------------|--------|
| ✅ Testing perhitungan | Validasi manual SAW, VIKOR, ROC dengan dataset contoh |
| ✅ Testing RBAC | Login per role, pastikan akses benar |
| ✅ Testing upload & CV | Upload foto, proses deteksi, fallback manual |
| ✅ Testing PDF | Generate semua jenis laporan, cek format |
| ✅ Bug fixing | Perbaiki bug yang ditemukan selama testing |
| ✅ Data seed | Data demo: 3 user, 6 kriteria, 1 periode, 20 alternatif |
| ✅ Dokumentasi | README.md: cara install, konfigurasi, penggunaan |

> [!TIP]
> **Paralel untuk User**: Selama 6 hari pengembangan, user sebaiknya mulai:
> 1. Mengumpulkan dataset foto rumah (min. 200-500 foto berlabel per kategori)
> 2. Upload & labeling di Roboflow (kondisi, dinding, lantai)
> 3. Train model di Roboflow → dapatkan Model ID & API Key
> 4. Setelah model siap, masukkan kredensial ke `config/app.php`
