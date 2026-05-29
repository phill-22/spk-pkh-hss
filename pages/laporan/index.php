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



<?php if ($selectedPeriodeId): ?>
    
    <div class="alert alert-info-custom mb-4" style="padding: 15px; border-radius: 8px;">
        <i class="fas fa-info-circle"></i> <strong>Informasi:</strong> 
        Semua laporan berikut bersumber dari data transaksi/hasil sistem (bukan data master). Laporan akan dicetak menggunakan template resmi Pemerintah Kabupaten Hulu Sungai Selatan (Dinas Sosial).
    </div>

    <!-- Kategori: Laporan Utama & Eksekutif -->
    <h4 style="margin-bottom: 15px; color: var(--primary-dark); border-bottom: 2px solid var(--primary); padding-bottom: 5px;">
        <i class="fas fa-star"></i> Laporan Eksekutif & Pengesahan
    </h4>
    <div class="row">
        <!-- Berita Acara -->
        <div class="col-md-4 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#EFF6FF; border-bottom:1px solid #BFDBFE;">
                    <h3 class="card-title" style="color:#1E40AF; font-size:14px;"><i class="fas fa-file-signature"></i> Berita Acara Penetapan</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:12px; margin-bottom:15px; line-height:1.4;">Dokumen pengesahan final daftar nama penerima bantuan yang telah <strong>DISETUJUI</strong> oleh Pimpinan.</p>
                    <a href="cetak.php?type=berita_acara&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-primary btn-sm btn-block">Cetak PDF</a>
                </div>
            </div>
        </div>

        <!-- Statistik Kelayakan -->
        <div class="col-md-4 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#F3E8FF; border-bottom:1px solid #E9D5FF;">
                    <h3 class="card-title" style="color:#6B21A8; font-size:14px;"><i class="fas fa-chart-pie"></i> Statistik Status Kelayakan</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:12px; margin-bottom:15px; line-height:1.4;">Rekapitulasi total keseluruhan calon penerima beserta jumlah yang disetujui, ditolak, dan menunggu survei.</p>
                    <a href="cetak.php?type=statistik_kelayakan&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#7E22CE; color:white;">Cetak PDF</a>
                </div>
            </div>
        </div>

        <!-- Riwayat Verifikasi -->
        <div class="col-md-4 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#E0E7FF; border-bottom:1px solid #C7D2FE;">
                    <h3 class="card-title" style="color:#3730A3; font-size:14px;"><i class="fas fa-history"></i> Riwayat Verifikasi Pimpinan</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:12px; margin-bottom:15px; line-height:1.4;">Log/audit trail berisi waktu, status keputusan, nama verifikator, serta catatan/alasan penolakan.</p>
                    <a href="cetak.php?type=riwayat_verifikasi&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#4338CA; color:white;">Cetak PDF</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Kategori: Laporan Operasional -->
    <h4 style="margin-top: 10px; margin-bottom: 15px; color: var(--primary-dark); border-bottom: 2px solid var(--primary); padding-bottom: 5px;">
        <i class="fas fa-tasks"></i> Laporan Operasional & Lapangan
    </h4>
    <div class="row">
        <!-- Calon Ditolak -->
        <div class="col-md-6 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#FEF2F2; border-bottom:1px solid #FECACA;">
                    <h3 class="card-title" style="color:#991B1B; font-size:14px;"><i class="fas fa-user-times"></i> Daftar Calon Ditolak</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:12px; margin-bottom:15px; line-height:1.4;">Memuat data keluarga yang secara definitif dinyatakan <strong>TIDAK LAYAK</strong> menerima bantuan beserta catatannya.</p>
                    <a href="cetak.php?type=calon_ditolak&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block btn-danger">Cetak PDF</a>
                </div>
            </div>
        </div>

        <!-- Survei Ulang -->
        <div class="col-md-6 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#FFF7ED; border-bottom:1px solid #FFEDD5;">
                    <h3 class="card-title" style="color:#9A3412; font-size:14px;"><i class="fas fa-map-marked-alt"></i> Daftar Permintaan Survei Ulang</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:12px; margin-bottom:15px; line-height:1.4;">Data keluarga yang rekomendasinya meragukan dan memerlukan tinjauan / cross-check lapangan kembali.</p>
                    <a href="cetak.php?type=survei_ulang&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#C2410C; color:white;">Cetak PDF</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Kategori: Laporan Analisis Sistem (SAW & VIKOR) -->
    <h4 style="margin-top: 10px; margin-bottom: 15px; color: var(--primary-dark); border-bottom: 2px solid var(--primary); padding-bottom: 5px;">
        <i class="fas fa-calculator"></i> Laporan Analisis SPK (SAW & VIKOR)
    </h4>
    <div class="row">
        <!-- Matriks Awal -->
        <div class="col-md-3 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#F1F5F9; border-bottom:1px solid #E2E8F0;">
                    <h3 class="card-title" style="color:#334155; font-size:13px;"><i class="fas fa-table"></i> Matriks Keputusan</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:11px; margin-bottom:10px;">Nilai mentah seluruh alternatif pada tiap kriteria sebelum dinormalisasi.</p>
                    <a href="cetak.php?type=matriks_awal&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#64748B; color:white;">Cetak PDF</a>
                </div>
            </div>
        </div>

        <!-- Ranking SAW -->
        <div class="col-md-3 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#F0FDF4; border-bottom:1px solid #BBF7D0;">
                    <h3 class="card-title" style="color:#166534; font-size:13px;"><i class="fas fa-list-ol"></i> Ranking SAW</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:11px; margin-bottom:10px;">Hasil nilai preferensi akhir (V) dan pemeringkatan metode SAW.</p>
                    <a href="cetak.php?type=saw&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-success btn-sm btn-block">Cetak PDF</a>
                </div>
            </div>
        </div>

        <!-- Ranking VIKOR -->
        <div class="col-md-3 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#FEF3C7; border-bottom:1px solid #FDE68A;">
                    <h3 class="card-title" style="color:#92400E; font-size:13px;"><i class="fas fa-list-ol"></i> Ranking VIKOR</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:11px; margin-bottom:10px;">Hasil Indeks VIKOR (Q), nilai S, nilai R, dan pemeringkatan.</p>
                    <a href="cetak.php?type=vikor&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-warning btn-sm btn-block" style="color:#fff;">Cetak PDF</a>
                </div>
            </div>
        </div>

        <!-- Solusi Kompromi VIKOR -->
        <div class="col-md-3 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#FFFBEB; border-bottom:1px solid #FEF08A;">
                    <h3 class="card-title" style="color:#A16207; font-size:13px;"><i class="fas fa-handshake"></i> Solusi Kompromi</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:11px; margin-bottom:10px;">Daftar kandidat yang memenuhi dua syarat utama solusi kompromi VIKOR.</p>
                    <a href="cetak.php?type=solusi_kompromi&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#CA8A04; color:white;">Cetak PDF</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Kategori: Laporan Evaluasi Ground Truth -->
    <h4 style="margin-top: 10px; margin-bottom: 15px; color: var(--primary-dark); border-bottom: 2px solid var(--primary); padding-bottom: 5px;">
        <i class="fas fa-balance-scale"></i> Laporan Evaluasi Tingkat Akurasi
    </h4>
    <div class="row">
        <!-- Keputusan Manual -->
        <div class="col-md-4 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#F8FAFC; border-bottom:1px solid #E2E8F0;">
                    <h3 class="card-title" style="color:#334155; font-size:13px;"><i class="fas fa-user-edit"></i> Ground Truth Manual</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:11px; margin-bottom:10px;">Data murni hasil keputusan manual pleno Dinsos (tanpa sistem) yang diinput sebagai parameter akurasi.</p>
                    <a href="cetak.php?type=keputusan_manual&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block btn-outline-secondary" style="background:#fff;">Cetak PDF</a>
                </div>
            </div>
        </div>

        <!-- Komparasi -->
        <div class="col-md-4 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#ECFEFF; border-bottom:1px solid #A5F3FC;">
                    <h3 class="card-title" style="color:#0E7490; font-size:13px;"><i class="fas fa-exchange-alt"></i> Komparasi SAW & VIKOR</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:11px; margin-bottom:10px;">Menyajikan perbedaan/selisih tingkat ranking setiap alternatif antara perhitungan SAW dengan VIKOR.</p>
                    <a href="cetak.php?type=komparasi&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#0891B2; color:white;">Cetak PDF</a>
                </div>
            </div>
        </div>

        <!-- Evaluasi Akurasi -->
        <div class="col-md-4 mb-4">
            <div class="card" style="height: 100%;">
                <div class="card-header" style="background:#F0FDFA; border-bottom:1px solid #99F6E4;">
                    <h3 class="card-title" style="color:#0F766E; font-size:13px;"><i class="fas fa-percent"></i> Hasil Evaluasi Metrik</h3>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; justify-content:space-between;">
                    <p style="color:var(--text-muted); font-size:11px; margin-bottom:10px;">Laporan pencapaian Exact Match, Top-N Match, dan Spearman Correlation pada tiap metode SPK.</p>
                    <a href="cetak.php?type=evaluasi&periode_id=<?= $selectedPeriodeId ?>" target="_blank" class="btn btn-sm btn-block" style="background:#0D9488; color:white;">Cetak PDF</a>
                </div>
            </div>
        </div>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
