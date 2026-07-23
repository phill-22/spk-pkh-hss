<?php
// pages/dashboard.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../classes/Database.php';

$db = Database::getInstance();
$periodeId = $globalPeriodeId;

// Initialize variables
$totalKriteria = 0;
$totalAlternatif = 0;
$totalDisetujui = 0;
$totalDitolak = 0;
$totalMenunggu = 0;
$totalSurveiUlang = 0;
$akurasiSAW = 0;
$akurasiVIKOR = 0;
$latestActivities = [];

// Get filter for trend chart (default to current year)
$trendTahun = $_GET['trend_tahun'] ?? date('Y');
$tahunList = $db->query("SELECT DISTINCT tahun FROM periode ORDER BY tahun DESC")->fetchAll();

$wilayahFilter = ($role === 'petugas') ? ($_SESSION['wilayah'] ?? '') : null;

// Query for Trend Chart (Data Calon Penerima per bulan)
if ($wilayahFilter) {
    $trendDataRaw = $db->query("
        SELECT 
            p.bulan, 
            COUNT(a.id) as total_calon
        FROM periode p
        LEFT JOIN alternatif a ON p.id = a.periode_id AND a.wilayah = ?
        WHERE p.tahun = ?
        GROUP BY p.bulan
    ", [$wilayahFilter, $trendTahun])->fetchAll();
} else {
    $trendDataRaw = $db->query("
        SELECT 
            p.bulan, 
            COUNT(a.id) as total_calon
        FROM periode p
        LEFT JOIN alternatif a ON p.id = a.periode_id
        WHERE p.tahun = ?
        GROUP BY p.bulan
    ", [$trendTahun])->fetchAll();
}

$trendLabels = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$trendTotal = array_fill(0, 12, 0);

foreach ($trendDataRaw as $t) {
    $bulanIdx = (int)$t['bulan'] - 1;
    if ($bulanIdx >= 0 && $bulanIdx < 12) {
        $trendTotal[$bulanIdx] = (int)$t['total_calon'];
    }
}

if ($periodeId && $periodeId !== 'all') {
    // Kriteria Aktif
    $k = $db->query("SELECT COUNT(*) as c FROM kriteria WHERE status='aktif'")->fetch();
    $totalKriteria = $k['c'];

    // Alternatif pada periode
    if ($wilayahFilter) {
        $a = $db->query("SELECT COUNT(*) as c FROM alternatif WHERE periode_id=? AND wilayah=?", [$periodeId, $wilayahFilter])->fetch();
        $totalAlternatif = $a['c'];

        // Verifikasi stats
        $vStats = $db->query("
            SELECT status, COUNT(*) as c 
            FROM verifikasi 
            WHERE alternatif_id IN (SELECT id FROM alternatif WHERE periode_id=? AND wilayah=?) 
            GROUP BY status
        ", [$periodeId, $wilayahFilter])->fetchAll();
        
        $nStats = $db->query("
            SELECT COUNT(DISTINCT alternatif_id) as c 
            FROM nilai_alternatif 
            WHERE alternatif_id IN (SELECT id FROM alternatif WHERE periode_id=? AND wilayah=?)
        ", [$periodeId, $wilayahFilter])->fetch();
        $totalSudahDinilai = $nStats['c'];
        $totalBelumDinilai = $totalAlternatif - $totalSudahDinilai;
    } else {
        $a = $db->query("SELECT COUNT(*) as c FROM alternatif WHERE periode_id=?", [$periodeId])->fetch();
        $totalAlternatif = $a['c'];

        // Verifikasi stats
        $vStats = $db->query("
            SELECT status, COUNT(*) as c 
            FROM verifikasi 
            WHERE alternatif_id IN (SELECT id FROM alternatif WHERE periode_id=?) 
            GROUP BY status
        ", [$periodeId])->fetchAll();
    }

    foreach ($vStats as $st) {
        if ($st['status'] === 'disetujui') $totalDisetujui = $st['c'];
        if ($st['status'] === 'ditolak') $totalDitolak = $st['c'];
        if ($st['status'] === 'survei_ulang') $totalSurveiUlang = $st['c'];
    }
    // Any alternative that hasn't been approved or rejected or survei_ulang is considered waiting
    $totalMenunggu = $totalAlternatif - ($totalDisetujui + $totalDitolak + $totalSurveiUlang);
    if ($totalMenunggu < 0) $totalMenunggu = 0; // fallback

    // Calculate percentages for chart labels
    $pctDisetujui = $totalAlternatif > 0 ? round(($totalDisetujui / $totalAlternatif) * 100) : 0;
    $pctDitolak = $totalAlternatif > 0 ? round(($totalDitolak / $totalAlternatif) * 100) : 0;
    $pctSurveiUlang = $totalAlternatif > 0 ? round(($totalSurveiUlang / $totalAlternatif) * 100) : 0;
    $pctMenunggu = $totalAlternatif > 0 ? round(($totalMenunggu / $totalAlternatif) * 100) : 0;
    
    $labelDisetujui = "Disetujui $pctDisetujui% (Jumlah $totalDisetujui)";
    $labelDitolak = "Ditolak $pctDitolak% (Jumlah $totalDitolak)";
    $labelSurveiUlang = "Survei Ulang $pctSurveiUlang% (Jumlah $totalSurveiUlang)";
    $labelMenunggu = "Menunggu $pctMenunggu% (Jumlah $totalMenunggu)";

    // Get latest evaluasi results for this periode (Borda)
    $evalBorda = $db->query("SELECT * FROM evaluasi WHERE metode = 'BORDA' AND periode_id = ? ORDER BY id DESC LIMIT 1", [$periodeId])->fetch();
    $akurasiBORDA = $evalBorda ? $evalBorda['top_n_match_pct'] : 0;
} elseif ($periodeId === 'all') {
    // Global stats across all periodes
    $k = $db->query("SELECT COUNT(*) as c FROM kriteria WHERE status='aktif'")->fetch();
    $totalKriteria = $k['c'];

    if ($wilayahFilter) {
        $a = $db->query("SELECT COUNT(*) as c FROM alternatif WHERE wilayah=?", [$wilayahFilter])->fetch();
        $totalAlternatif = $a['c'];

        $vStats = $db->query("SELECT status, COUNT(*) as c FROM verifikasi WHERE alternatif_id IN (SELECT id FROM alternatif WHERE wilayah=?) GROUP BY status", [$wilayahFilter])->fetchAll();
        
        $nStats = $db->query("SELECT COUNT(DISTINCT alternatif_id) as c FROM nilai_alternatif WHERE alternatif_id IN (SELECT id FROM alternatif WHERE wilayah=?)", [$wilayahFilter])->fetch();
        $totalSudahDinilai = $nStats['c'];
        $totalBelumDinilai = $totalAlternatif - $totalSudahDinilai;
    } else {
        $a = $db->query("SELECT COUNT(*) as c FROM alternatif")->fetch();
        $totalAlternatif = $a['c'];

        $vStats = $db->query("SELECT status, COUNT(*) as c FROM verifikasi GROUP BY status")->fetchAll();
    }
    foreach ($vStats as $v) {
        if ($v['status'] === 'disetujui') $totalDisetujui = $v['c'];
        if ($v['status'] === 'ditolak') $totalDitolak = $v['c'];
        if ($v['status'] === 'menunggu') $totalMenunggu = $v['c'];
        if ($v['status'] === 'survei_ulang') $totalSurveiUlang = $v['c'];
    }
    
    // Average accuracy across all evaluated periodes
    $evalBorda = $db->query("SELECT AVG(top_n_match_pct) as avg_ak FROM evaluasi WHERE metode = 'BORDA'")->fetch();
    $akurasiBORDA = $evalBorda['avg_ak'] ?? 0;
    
    // Calculate percentages for chart labels globally
    $pctDisetujui = $totalAlternatif > 0 ? round(($totalDisetujui / $totalAlternatif) * 100) : 0;
    $pctDitolak = $totalAlternatif > 0 ? round(($totalDitolak / $totalAlternatif) * 100) : 0;
    $pctSurveiUlang = $totalAlternatif > 0 ? round(($totalSurveiUlang / $totalAlternatif) * 100) : 0;
    $pctMenunggu = $totalAlternatif > 0 ? round(($totalMenunggu / $totalAlternatif) * 100) : 0;
    
    $labelDisetujui = "Disetujui $pctDisetujui% (Jumlah $totalDisetujui)";
    $labelDitolak = "Ditolak $pctDitolak% (Jumlah $totalDitolak)";
    $labelSurveiUlang = "Survei Ulang $pctSurveiUlang% (Jumlah $totalSurveiUlang)";
    $labelMenunggu = "Menunggu $pctMenunggu% (Jumlah $totalMenunggu)";
}

// Log Activity (Global, just latest 5)
$latestActivities = $db->query("
    SELECT l.*, u.nama_lengkap 
    FROM log_aktivitas l 
    JOIN users u ON l.user_id = u.id 
    ORDER BY l.created_at DESC 
    LIMIT 5
")->fetchAll();

if ($periodeId && $periodeId !== 'all') {
    if ($wilayahFilter) {
        $top5Calon = $db->query("
            SELECT id, nik, nama_kk, alamat 
            FROM alternatif 
            WHERE periode_id = ? AND wilayah = ?
            ORDER BY id DESC
            LIMIT 5
        ", [$periodeId, $wilayahFilter])->fetchAll();
    } else {
        $top5Calon = $db->query("
            SELECT id, nik, nama_kk, alamat 
            FROM alternatif 
            WHERE periode_id = ?
            ORDER BY id DESC
            LIMIT 5
        ", [$periodeId])->fetchAll();
    }
} else {
    if ($wilayahFilter) {
        $top5Calon = $db->query("
            SELECT id, nik, nama_kk, alamat 
            FROM alternatif 
            WHERE wilayah = ?
            ORDER BY id DESC
            LIMIT 5
        ", [$wilayahFilter])->fetchAll();
    } else {
        $top5Calon = $db->query("
            SELECT id, nik, nama_kk, alamat 
            FROM alternatif 
            ORDER BY id DESC
            LIMIT 5
        ")->fetchAll();
    }
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-home"></i> <?= $role === 'petugas' ? 'Dashboard Petugas' : 'Dashboard Eksekutif' ?></h2>
        <p class="page-subtitle">Ringkasan statistik Sistem Pendukung Keputusan PKH</p>
    </div>
</div>

<style>
.dashboard-widget-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}
@media (max-width: 1200px) {
    .dashboard-widget-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 768px) {
    .dashboard-widget-grid { grid-template-columns: 1fr; }
}

.dashboard-chart-grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 20px;
    margin-bottom: 25px;
}
@media (max-width: 992px) {
    .dashboard-chart-grid { grid-template-columns: 1fr; }
}

.dashboard-full-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 20px;
    margin-bottom: 25px;
}
</style>

<?php if (!$periodeId): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i> Belum ada periode aktif. Silakan buat periode penilaian terlebih dahulu di menu <strong>Periode</strong>.
    </div>
<?php else: ?>

    <!-- WIDGET CARDS -->
    <div class="dashboard-widget-grid">
        <!-- Total Calon -->
        <div class="card" style="border-left: 4px solid var(--primary); height: 100%;">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: var(--text-muted); font-size: 12px; margin-bottom: 5px; font-weight: 600; text-transform: uppercase;">Total Calon Penerima</p>
                        <h3 style="margin: 0; font-size: 28px; color: var(--text-dark);"><?= $totalAlternatif ?> <span style="font-size: 14px; font-weight: normal; color: var(--text-muted);">KK</span></h3>
                    </div>
                    <div style="background: var(--primary-pale); color: var(--primary); width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($role === 'petugas'): ?>
        <!-- Sudah Dinilai -->
        <div class="card" style="border-left: 4px solid var(--success); height: 100%;">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: var(--text-muted); font-size: 12px; margin-bottom: 5px; font-weight: 600; text-transform: uppercase;">Sudah Dinilai</p>
                        <h3 style="margin: 0; font-size: 28px; color: var(--text-dark);"><?= $totalSudahDinilai ?? 0 ?></h3>
                    </div>
                    <div style="background: #ECFDF5; color: var(--success); width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                        <i class="fas fa-check-double"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Belum Dinilai -->
        <div class="card" style="border-left: 4px solid var(--warning); height: 100%;">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: var(--text-muted); font-size: 12px; margin-bottom: 5px; font-weight: 600; text-transform: uppercase;">Belum Dinilai</p>
                        <h3 style="margin: 0; font-size: 28px; color: var(--text-dark);"><?= $totalBelumDinilai ?? 0 ?></h3>
                    </div>
                    <div style="background: #FFFBEB; color: var(--warning); width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                        <i class="fas fa-edit"></i>
                    </div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <!-- Disetujui -->
        <div class="card" style="border-left: 4px solid var(--success); height: 100%;">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: var(--text-muted); font-size: 12px; margin-bottom: 5px; font-weight: 600; text-transform: uppercase;">Disetujui Pimpinan</p>
                        <h3 style="margin: 0; font-size: 28px; color: var(--text-dark);"><?= $totalDisetujui ?></h3>
                    </div>
                    <div style="background: #ECFDF5; color: var(--success); width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Menunggu / Ditolak -->
        <div class="card" style="border-left: 4px solid var(--warning); height: 100%;">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: var(--text-muted); font-size: 12px; margin-bottom: 5px; font-weight: 600; text-transform: uppercase;">Menunggu Verifikasi</p>
                        <h3 style="margin: 0; font-size: 28px; color: var(--text-dark);"><?= $totalMenunggu ?></h3>
                    </div>
                    <div style="background: #FFFBEB; color: var(--warning); width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Survei Ulang (Menggantikan Akurasi VIKOR) -->
        <div class="card" style="border-left: 4px solid var(--info); height: 100%;">
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="color: var(--text-muted); font-size: 12px; margin-bottom: 5px; font-weight: 600; text-transform: uppercase;">Survei Ulang</p>
                        <h3 style="margin: 0; font-size: 28px; color: var(--text-dark);"><?= $totalSurveiUlang ?></h3>
                    </div>
                    <div style="background: #EFF6FF; color: var(--info); width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                        <i class="fas fa-redo"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CHARTS (Hanya Pimpinan & Admin) -->
    <?php if ($role === 'pimpinan' || $role === 'admin'): ?>
    <div class="dashboard-chart-grid">
        <!-- Doughnut Chart: Status Kelayakan -->
        <div class="card" style="height: 100%;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-chart-pie"></i> Status Verifikasi</h3>
            </div>
            <div class="card-body" style="display:flex; align-items:center; justify-content:center;">
                <canvas id="statusChart" height="250"></canvas>
            </div>
        </div>

        <!-- Bar Chart: Akurasi Sistem -->
        <div class="card" style="height: 100%;">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-bullseye"></i> Akurasi Penetapan Kuota (Borda)</h3>
            </div>
            <div class="card-body">
                <canvas id="akurasiChart" height="250"></canvas>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="dashboard-full-grid">
        <!-- Chart Trend Calon Penerima (Filter Per Tahun) -->
        <div class="card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                <h3 class="card-title"><i class="fas fa-chart-line"></i> Statistik Calon Penerima</h3>
                <form method="GET" action="" style="display: flex; gap: 10px; align-items: center; margin: 0;">
                    <label for="trend_tahun" style="margin: 0; font-size: 13px; color: var(--text-muted);">Tahun:</label>
                    <select name="trend_tahun" id="trend_tahun" class="form-control" style="width: auto; padding: 4px 30px 4px 10px; height: 32px; font-size: 13px;" onchange="this.form.submit()">
                        <?php foreach($tahunList as $thn): ?>
                            <option value="<?= $thn['tahun'] ?>" <?= $trendTahun == $thn['tahun'] ? 'selected' : '' ?>><?= $thn['tahun'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="card-body">
                <canvas id="trendChart" height="250"></canvas>
            </div>
        </div>
    </div>

    <div class="dashboard-full-grid" style="grid-template-columns: 1fr; <?php if ($role === 'admin') echo 'display: grid; grid-template-columns: 1fr 1fr;'; ?>">
        <!-- Top 5 Calon Terbaru -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-users"></i> Top 5 Calon Penerima Terbaru</h3>
                <a href="<?= base_url('pages/alternatif/index.php') ?>" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead style="background: #f8fafc;">
                            <tr>
                                <th>NIK</th>
                                <th>Nama KK</th>
                                <th>Alamat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($top5Calon)): ?>
                                <tr><td colspan="3" class="text-center">Belum ada data calon.</td></tr>
                            <?php else: ?>
                                <?php foreach($top5Calon as $calon): ?>
                                    <tr>
                                        <td><code><?= htmlspecialchars($calon['nik']) ?></code></td>
                                        <td><strong><?= htmlspecialchars($calon['nama_kk']) ?></strong></td>
                                        <td>
                                            <span class="text-truncate" style="max-width:200px; display:inline-block;" title="<?= htmlspecialchars($calon['alamat']) ?>">
                                                <?= htmlspecialchars($calon['alamat']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Log Aktivitas (Hanya Admin) -->
        <?php if ($role === 'admin'): ?>
        <div class="card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 class="card-title"><i class="fas fa-history"></i> Aktivitas Terbaru</h3>
                <?php if($role === 'admin'): ?>
                <a href="<?= base_url('pages/log_aktivitas/index.php') ?>" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>User</th>
                                <th>Modul / Aksi</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($latestActivities)): ?>
                                <tr><td colspan="4" class="text-center">Belum ada aktivitas.</td></tr>
                            <?php else: ?>
                                <?php foreach($latestActivities as $log): ?>
                                    <tr>
                                        <td style="white-space:nowrap; font-size:13px; color:#475569;"><?= date('d M Y H:i', strtotime($log['created_at'])) ?></td>
                                        <td><strong><?= htmlspecialchars($log['nama_lengkap']) ?></strong></td>
                                        <td>
                                            <?php
                                                $aksi = strtoupper($log['aksi'] ?? '');
                                                $color = '#e2e8f0';
                                                $text = '#475569';
                                                if (strpos($aksi, 'LOGIN') !== false) { $color = '#dbeafe'; $text = '#1e40af'; }
                                                elseif (strpos($aksi, 'VERIFIKASI') !== false) { $color = '#fef08a'; $text = '#854d0e'; }
                                                elseif (strpos($aksi, 'NILAI') !== false || strpos($aksi, 'SAW') !== false || strpos($aksi, 'VIKOR') !== false) { $color = '#dcfce7'; $text = '#166534'; }
                                                elseif (strpos($aksi, 'HAPUS') !== false) { $color = '#fee2e2'; $text = '#991b1b'; }
                                            ?>
                                            <span class="badge" style="background:<?= $color ?>; color:<?= $text ?>; font-weight:600; font-size: 11px;">
                                                <?= htmlspecialchars($log['aksi'] ?? '') ?>
                                            </span>
                                        </td>
                                        <td style="font-size:13px;"><?= htmlspecialchars($log['keterangan'] ?? '') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

<?php endif; ?>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<?php if ($periodeId): ?>
<script>
document.addEventListener("DOMContentLoaded", function() {
    <?php if ($role === 'pimpinan' || $role === 'admin'): ?>
    // 1. Doughnut Chart Status
    const ctxStatus = document.getElementById('statusChart');
    if (ctxStatus) {
        new Chart(ctxStatus.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['<?= $labelDisetujui ?>', '<?= $labelDitolak ?>', '<?= $labelSurveiUlang ?>', '<?= $labelMenunggu ?>'],
                datasets: [{
                    data: [<?= $totalDisetujui ?>, <?= $totalDitolak ?>, <?= $totalSurveiUlang ?>, <?= $totalMenunggu ?>],
                    backgroundColor: [
                        '#27AE60', // Success
                        '#E74C3C', // Danger
                        '#3498db', // Info (Survei Ulang)
                        '#F39C12'  // Warning
                    ],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                },
                cutout: '70%'
            }
        });
    }

    // 2. Doughnut Chart Akurasi Borda (Gauge Style)
    const ctxAkurasi = document.getElementById('akurasiChart');
    if (ctxAkurasi) {
        new Chart(ctxAkurasi.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Akurasi Presisi', 'Meleset'],
                datasets: [{
                    data: [<?= $akurasiBORDA ?>, <?= 100 - $akurasiBORDA ?>],
                    backgroundColor: [
                        '#10B981', // Emerald 500
                        '#E5E7EB'  // Gray 200
                    ],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                rotation: -90,
                circumference: 180,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.parsed + '%';
                            }
                        }
                    }
                },
                cutout: '75%'
            },
            plugins: [{
                id: 'textCenter',
                beforeDraw: function(chart) {
                    var width = chart.width,
                        height = chart.height,
                        ctx = chart.ctx;
                    
                    ctx.restore();
                    var fontSize = (height / 114).toFixed(2);
                    ctx.font = "bold " + fontSize + "em sans-serif";
                    ctx.textBaseline = "middle";
                    ctx.fillStyle = "#047857"; // Emerald 700
                    
                    var text = "<?= number_format($akurasiBORDA, 1) ?>%",
                        textX = Math.round((width - ctx.measureText(text).width) / 2),
                        textY = height / 1.5;
                    
                    ctx.fillText(text, textX, textY);
                    
                    ctx.font = (fontSize * 0.4) + "em sans-serif";
                    ctx.fillStyle = "#6B7280";
                    var text2 = "Top-N Match",
                        text2X = Math.round((width - ctx.measureText(text2).width) / 2),
                        text2Y = textY + 25;
                    ctx.fillText(text2, text2X, text2Y);
                    ctx.save();
                }
            }]
        });
    }
    <?php endif; ?>

    // 3. Bar Chart Trend Calon Penerima
    const ctxTrend = document.getElementById('trendChart').getContext('2d');
    new Chart(ctxTrend, {
        type: 'bar',
        data: {
            labels: <?= json_encode($trendLabels) ?>,
            datasets: [
                {
                    label: 'Jumlah Calon Penerima',
                    data: <?= json_encode($trendTotal) ?>,
                    backgroundColor: 'rgba(46, 139, 87, 0.7)',
                    borderColor: 'rgb(46, 139, 87)',
                    borderWidth: 1,
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            },
            plugins: {
                legend: { position: 'top' }
            }
        }
    });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
