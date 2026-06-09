<?php
// pages/laporan/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Periode.php';
$periodeModel = new Periode();

$activePeriodes = $periodeModel->getAll(); // Show all periodes for reports (including arsip/selesai)
$selectedPeriodeId = $globalPeriodeId ?? null;
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-file-pdf"></i> Cetak Laporan & Berita Acara</h2>
        <p class="page-subtitle">Unduh 12 jenis dokumen resmi hasil SPK dalam format PDF</p>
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
</style>


<?php if ($selectedPeriodeId): ?>
    
    <div class="alert alert-info-custom mb-4" style="padding: 15px; border-radius: 8px;">
        <i class="fas fa-info-circle"></i> <strong>Informasi:</strong> 
        Semua laporan berikut bersumber dari data transaksi/hasil sistem (bukan data master). Laporan akan dicetak menggunakan template resmi Pemerintah Kabupaten Hulu Sungai Selatan (Dinas Sosial).
    </div>

    <!-- Kategori: Laporan Utama & Eksekutif -->
    <h4 class="section-title">
        <i class="fas fa-star"></i> Laporan Eksekutif & Pengesahan
    </h4>
    <div class="report-grid">
        <!-- Berita Acara -->
        <div class="card report-card">
            <div class="card-header" style="background:#EFF6FF; border-bottom:1px solid #BFDBFE;">
                <h3 class="card-title" style="color:#1E40AF; font-size:14px; margin:0;"><i class="fas fa-file-signature"></i> Berita Acara Penetapan</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Dokumen pengesahan final daftar nama penerima bantuan yang telah <strong>DISETUJUI</strong> oleh Pimpinan.</p>
                <a href="cetak.php?type=berita_acara&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-primary btn-sm btn-block">Cetak PDF</a>
            </div>
        </div>


        <!-- Riwayat Verifikasi -->
        <div class="card report-card">
            <div class="card-header" style="background:#E0E7FF; border-bottom:1px solid #C7D2FE;">
                <h3 class="card-title" style="color:#3730A3; font-size:14px; margin:0;"><i class="fas fa-history"></i> Riwayat Verifikasi Pimpinan</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Log/audit trail berisi waktu, status keputusan, nama verifikator, serta catatan/alasan penolakan.</p>
                <a href="cetak.php?type=riwayat_verifikasi&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#4338CA; color:white;">Cetak PDF</a>
            </div>
        </div>
    </div>

    <!-- Kategori: Laporan Operasional -->
    <h4 class="section-title">
        <i class="fas fa-tasks"></i> Laporan Operasional & Lapangan
    </h4>
    <div class="report-grid">
        <!-- Calon Ditolak -->
        <div class="card report-card">
            <div class="card-header" style="background:#FEF2F2; border-bottom:1px solid #FECACA;">
                <h3 class="card-title" style="color:#991B1B; font-size:14px; margin:0;"><i class="fas fa-user-times"></i> Daftar Calon Ditolak</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Memuat data keluarga yang secara definitif dinyatakan <strong>TIDAK LAYAK</strong> menerima bantuan beserta catatannya.</p>
                <a href="cetak.php?type=calon_ditolak&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block btn-danger">Cetak PDF</a>
            </div>
        </div>

        <!-- Survei Ulang -->
        <div class="card report-card">
            <div class="card-header" style="background:#FFF7ED; border-bottom:1px solid #FFEDD5;">
                <h3 class="card-title" style="color:#9A3412; font-size:14px; margin:0;"><i class="fas fa-map-marked-alt"></i> Daftar Permintaan Survei Ulang</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Data keluarga yang rekomendasinya meragukan dan memerlukan tinjauan / cross-check lapangan kembali.</p>
                <a href="cetak.php?type=survei_ulang&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#C2410C; color:white;">Cetak PDF</a>
            </div>
        </div>
    </div>

    <!-- Kategori: Laporan Analisis Sistem (SAW & VIKOR) -->
    <h4 class="section-title">
        <i class="fas fa-calculator"></i> Laporan Analisis SPK (SAW & VIKOR)
    </h4>
    <div class="report-grid">
        <!-- Matriks Awal -->
        <div class="card report-card">
            <div class="card-header" style="background:#F1F5F9; border-bottom:1px solid #E2E8F0;">
                <h3 class="card-title" style="color:#334155; font-size:14px; margin:0;"><i class="fas fa-table"></i> Matriks Keputusan</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Nilai mentah seluruh alternatif pada tiap kriteria sebelum dinormalisasi.</p>
                <a href="cetak.php?type=matriks_awal&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#64748B; color:white;">Cetak PDF</a>
            </div>
        </div>

        <!-- Ranking SAW -->
        <div class="card report-card">
            <div class="card-header" style="background:#F0FDF4; border-bottom:1px solid #BBF7D0;">
                <h3 class="card-title" style="color:#166534; font-size:14px; margin:0;"><i class="fas fa-list-ol"></i> Ranking SAW</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Hasil nilai preferensi akhir (V) dan pemeringkatan metode SAW.</p>
                <a href="cetak.php?type=saw&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-success btn-sm btn-block">Cetak PDF</a>
            </div>
        </div>

        <!-- Ranking VIKOR -->
        <div class="card report-card">
            <div class="card-header" style="background:#FEF3C7; border-bottom:1px solid #FDE68A;">
                <h3 class="card-title" style="color:#92400E; font-size:14px; margin:0;"><i class="fas fa-list-ol"></i> Ranking VIKOR</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Hasil Indeks VIKOR (Q), nilai S, nilai R, dan pemeringkatan.</p>
                <a href="cetak.php?type=vikor&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-warning btn-sm btn-block" style="color:#fff;">Cetak PDF</a>
            </div>
        </div>


    </div>

    <!-- Kategori: Laporan Evaluasi -->
    <h4 class="section-title">
        <i class="fas fa-balance-scale"></i> Laporan Evaluasi & Komparasi Ranking
    </h4>
    <div class="report-grid">
        <!-- Evaluasi Akurasi & Komparasi -->
        <div class="card report-card">
            <div class="card-header" style="background:#F0FDFA; border-bottom:1px solid #99F6E4;">
                <h3 class="card-title" style="color:#0F766E; font-size:14px; margin:0;"><i class="fas fa-percent"></i> Evaluasi Akurasi & Komparasi Ranking</h3>
            </div>
            <div class="card-body">
                <p class="report-desc">Laporan gabungan pencapaian Exact Match, Top-N Match, Spearman Correlation, perbandingan ranking SAW vs VIKOR, dan ranking final (Ground Truth).</p>
                <a href="cetak.php?type=evaluasi&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#0D9488; color:white;">Cetak PDF</a>
            </div>
        </div>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
