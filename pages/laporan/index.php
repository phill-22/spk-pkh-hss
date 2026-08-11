<?php
// pages/laporan/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Periode.php';
$periodeModel = new Periode();

$activePeriodes = $periodeModel->getAll(); 
$selectedTahun = $_GET['tahun'] ?? null;
$selectedPeriodeId = $_GET['periode_id'] ?? $globalPeriodeId ?? null;

$tahunList = array_unique(array_column($activePeriodes, 'tahun'));
rsort($tahunList);

if ($selectedTahun) {
    $filteredPeriodes = array_filter($activePeriodes, function($p) use ($selectedTahun) {
        return $p['tahun'] == $selectedTahun;
    });
} else {
    $filteredPeriodes = $activePeriodes;
}

// Find selected periode name
$periodeName = "Semua Periode";
if ($selectedPeriodeId) {
    foreach ($activePeriodes as $p) {
        if ($p['id'] == $selectedPeriodeId) {
            $periodeName = htmlspecialchars($p['nama'] . ' - ' . $p['tahun']);
            break;
        }
    }
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-file-pdf"></i> Cetak Laporan SPK</h2>
        <p class="page-subtitle">Pilih tahun dan periode untuk mencetak laporan (Mendukung Export PDF Auto-Naming).</p>
    </div>
</div>

<style>
.report-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.report-card {
    height: 100%;
    display: flex;
    flex-direction: column;
    box-shadow: 0 2px 4px rgba(0,0,0,0.04);
    border-radius: 8px;
    transition: transform 0.2s, box-shadow 0.2s;
}
.report-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
.report-card .card-header {
    padding: 12px 15px;
    border-top-left-radius: 8px;
    border-top-right-radius: 8px;
}
.report-card .card-body {
    padding: 15px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    flex: 1;
}
.report-desc {
    color: var(--text-muted);
    font-size: 13px;
    margin-bottom: 20px;
    line-height: 1.5;
}
.section-title {
    margin-top: 10px;
    margin-bottom: 15px;
    color: var(--primary-dark);
    border-bottom: 2px solid var(--primary);
    padding-bottom: 8px;
    font-size: 16px;
    font-weight: 600;
}
.filter-card {
    background: white;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    margin-bottom: 30px;
    border-left: 4px solid var(--primary);
}
</style>

<div class="filter-card">
    <form method="GET" action="" id="filterForm" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
        <div class="form-group" style="margin-bottom: 0;">
            <label for="tahun" style="font-weight: 500; margin-bottom: 5px; display: block;">Pilih Tahun</label>
            <select name="tahun" id="tahun" class="form-control" onchange="document.getElementById('filterForm').submit()" style="min-width: 150px;">
                <option value="">-- Semua Tahun --</option>
                <?php foreach ($tahunList as $thn): ?>
                    <option value="<?= $thn ?>" <?= ($selectedTahun == $thn) ? 'selected' : '' ?>><?= $thn ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label for="periode_id" style="font-weight: 500; margin-bottom: 5px; display: block;">Pilih Periode</label>
            <select name="periode_id" id="periode_id" class="form-control" style="min-width: 250px;">
                <option value="">-- Pilih Periode --</option>
                <?php foreach ($filteredPeriodes as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= ($selectedPeriodeId == $p['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['nama'] . ' - ' . $p['tahun']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tampilkan Laporan</button>
        </div>
    </form>
</div>

<?php if ($selectedPeriodeId): ?>
    <?php if ($role === 'petugas'): ?>
        <div class="alert alert-info-custom mb-4" style="padding: 15px; border-radius: 8px;">
            <i class="fas fa-info-circle"></i> <strong>Informasi:</strong> 
            Berikut adalah laporan data calon penerima di wilayah penugasan Anda pada periode <strong><?= $periodeName ?></strong>.
        </div>

        <h4 class="section-title">
            <i class="fas fa-clipboard-list"></i> Laporan Tugas Lapangan
        </h4>
        <div class="report-grid">
            <div class="card report-card">
                <div class="card-header" style="background:#F3F4F6; border-bottom:1px solid #E5E7EB;">
                    <h3 class="card-title" style="color:#374151; font-size:14px; margin:0;">Data Calon Penerima Bantuan (Wilayah Anda)</h3>
                </div>
                <div class="card-body">
                    <p class="report-desc">Daftar warga yang mendaftar sebagai calon penerima khusus di wilayah penugasan Anda. Laporan ini dilengkapi dengan 2 tanda tangan.</p>
                    <a href="cetak.php?type=calon_penerima_petugas&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-secondary btn-sm btn-block"><i class="fas fa-print"></i> Cetak PDF</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info-custom mb-4" style="padding: 15px; border-radius: 8px;">
            <i class="fas fa-info-circle"></i> <strong>Informasi:</strong> 
            Daftar 11 laporan di bawah bersumber dari proses seleksi pada periode <strong><?= $periodeName ?></strong>.
        </div>

        <!-- Kategori 1: Data Dasar -->
        <h4 class="section-title">
        <i class="fas fa-database"></i> 1. Laporan Data Dasar
    </h4>
    <div class="report-grid">
        <div class="card report-card">
            <div class="card-header" style="background:#F3F4F6; border-bottom:1px solid #E5E7EB;">
                <h3 class="card-title" style="color:#374151; font-size:14px; margin:0;">1. Laporan Calon Penerima</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Daftar keluarga yang mendaftar sebagai calon penerima (berisi Identitas & Alamat Lengkap).</p>
                <a href="cetak.php?type=calon_penerima&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-secondary btn-sm btn-block"><i class="fas fa-print"></i> Cetak PDF</a>
            </div>
        </div>
        <div class="card report-card">
            <div class="card-header" style="background:#F0FDF4; border-bottom:1px solid #BBF7D0;">
                <h3 class="card-title" style="color:#166534; font-size:14px; margin:0;">2. Laporan Nilai Calon Penerima</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Rekapitulasi kondisi ekonomi dan sosial hasil pendataan lapangan oleh petugas.</p>
                <a href="cetak.php?type=nilai_mentah&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-success btn-sm btn-block" style="background:#166534; color:white;"><i class="fas fa-print"></i> Cetak PDF</a>
            </div>
        </div>
        <div class="card report-card">
            <div class="card-header" style="background:#ECFEFF; border-bottom:1px solid #A5F3FC;">
                <h3 class="card-title" style="color:#155E75; font-size:14px; margin:0;">3. Laporan Konversi Nilai Calon Penerima</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Konversi nilai kondisi keluarga menjadi skor numerik (bobot matriks) sesuai aturan kriteria.</p>
                <a href="cetak.php?type=matriks_konversi&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-info btn-sm btn-block" style="background:#155E75; color:white;"><i class="fas fa-print"></i> Cetak PDF</a>
            </div>
        </div>
    </div>

    <!-- Kategori 2: Data Proses & Perhitungan -->
    <h4 class="section-title">
        <i class="fas fa-calculator"></i> 2. Laporan Perhitungan SPK
    </h4>
    <div class="report-grid">
        <div class="card report-card">
            <div class="card-header" style="background:#FDF2F8; border-bottom:1px solid #FBCFE8;">
                <h3 class="card-title" style="color:#9D174D; font-size:14px; margin:0;">4. Laporan Hasil Perhitungan Metode SAW</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Matriks Normalisasi (SAW) dan hasil perankingan akhir dengan algoritma Simple Additive Weighting.</p>
                <a href="cetak.php?type=hasil_saw&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#9D174D; color:white;"><i class="fas fa-print"></i> Cetak PDF</a>
            </div>
        </div>
        <div class="card report-card">
            <div class="card-header" style="background:#FFF7ED; border-bottom:1px solid #FFEDD5;">
                <h3 class="card-title" style="color:#C2410C; font-size:14px; margin:0;">5. Laporan Hasil Perhitungan Metode VIKOR</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Skor S, R, Indeks Q (VIKOR), serta daftar solusi kompromi dan perankingan akhirnya.</p>
                <a href="cetak.php?type=hasil_vikor&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#C2410C; color:white;"><i class="fas fa-print"></i> Cetak PDF</a>
            </div>
        </div>
        <div class="card report-card">
            <div class="card-header" style="background:#F5F3FF; border-bottom:1px solid #DDD6FE;">
                <h3 class="card-title" style="color:#5B21B6; font-size:14px; margin:0;">6. Laporan Hasil Pergabungan SAW dan VIKOR</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Perbandingan SAW vs VIKOR dan skor poin Borda yang menjadi hasil final peringkat rekomendasi sistem.</p>
                <a href="cetak.php?type=hasil_borda&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#5B21B6; color:white;"><i class="fas fa-print"></i> Cetak PDF</a>
            </div>
        </div>
    </div>

    <!-- Kategori 3: Penetapan & Verifikasi -->
    <h4 class="section-title">
        <i class="fas fa-check-double"></i> 3. Laporan Keputusan Akhir
    </h4>
    <div class="report-grid">
        <div class="card report-card">
            <div class="card-header" style="background:#FFFBEB; border-bottom:1px solid #FDE68A;">
                <h3 class="card-title" style="color:#92400E; font-size:14px; margin:0;">7. Laporan Rekomendasi Sistem</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Daftar usulan Top-N calon penerima yang direkomendasikan masuk ke dalam kuota berdasarkan peringkat akhir (Borda).</p>
                <a href="cetak.php?type=penetapan_kuota&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#D97706; color:white;"><i class="fas fa-print"></i> Cetak PDF</a>
            </div>
        </div>
        <div class="card report-card">
            <div class="card-header" style="background:#EFF6FF; border-bottom:1px solid #BFDBFE;">
                <h3 class="card-title" style="color:#1E40AF; font-size:14px; margin:0;">8. Laporan Berita Acara Rekomendasi</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Surat keputusan (SK) daftar penerima PKH yang dinyatakan <strong>DISETUJUI (Layak)</strong> oleh Pimpinan.</p>
                <a href="cetak.php?type=berita_acara&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-primary btn-sm btn-block"><i class="fas fa-print"></i> Cetak PDF</a>
            </div>
        </div>
    </div>

    <!-- Kategori 4: Statistik & Grafik -->
    <h4 class="section-title">
        <i class="fas fa-chart-pie"></i> 4. Laporan Grafik Evaluasi
    </h4>
    <div class="report-grid">
        <div class="card report-card">
            <div class="card-header" style="background:#FEF2F2; border-bottom:1px solid #FECACA;">
                <h3 class="card-title" style="color:#991B1B; font-size:14px; margin:0;">9. Laporan Grafik Jumlah Calon dan Kouta</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Visualisasi berbentuk grafik tren jumlah usulan calon vs kuota yang terpenuhi secara historis.</p>
                <a href="cetak_grafik.php?type=grafik_tren" target="_blank" class="btn btn-danger btn-sm btn-block"><i class="fas fa-chart-line"></i> Cetak PDF</a>
            </div>
        </div>
        <div class="card report-card">
            <div class="card-header" style="background:#F0FDF4; border-bottom:1px solid #BBF7D0;">
                <h3 class="card-title" style="color:#166534; font-size:14px; margin:0;">10. Laporan Grafik Status Kelayakan</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Grafik persentase yang Disetujui, Ditolak, dan Survei Ulang dari seluruh pendaftar di periode ini.</p>
                <a href="cetak_grafik.php?type=grafik_distribusi&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-success btn-sm btn-block"><i class="fas fa-chart-pie"></i> Cetak PDF</a>
            </div>
        </div>
        <div class="card report-card">
            <div class="card-header" style="background:#EEF2FF; border-bottom:1px solid #C7D2FE;">
                <h3 class="card-title" style="color:#4338CA; font-size:14px; margin:0;">11. Laporan Grafik Komposisi Kouta Wilayah</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Laporan pemetaan grafik sebaran penerima bantuan yang disetujui di tiap kecamatan/desa.</p>
                <a href="cetak_grafik.php?type=grafik_wilayah&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#4338CA; color:white;"><i class="fas fa-map-marker-alt"></i> Cetak PDF</a>
            </div>
        </div>
    </div>
    <?php endif; ?>

<?php else: ?>
    <div class="card">
        <div class="card-body text-center" style="padding: 40px;">
            <i class="fas fa-search" style="font-size: 40px; color: #cbd5e1; margin-bottom: 15px;"></i>
            <h3 style="color: #64748b;">Pilih Periode Laporan</h3>
            <p style="color: #94a3b8;">Silakan pilih tahun dan periode pada filter di atas untuk menampilkan daftar laporan yang tersedia.</p>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
