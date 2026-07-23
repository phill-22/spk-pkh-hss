<?php
// pages/laporan/rangking_keseluruhan.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Database.php';
$db = Database::getInstance();

// Get filters
$filterPeriodeId = ($globalPeriodeId === 'all') ? '' : $globalPeriodeId;
$filterTahun = $_GET['tahun'] ?? '';
$filterBulan = $_GET['bulan'] ?? '';

// Build query
$where = [];
$params = [];

if ($filterPeriodeId) {
    $where[] = "a.periode_id = ?";
    $params[] = $filterPeriodeId;
}
if ($filterTahun) {
    $where[] = "p.tahun = ?";
    $params[] = $filterTahun;
}
if ($filterBulan) {
    $where[] = "p.bulan = ?";
    $params[] = $filterBulan;
}

$whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// Get distinct criteria names for dynamic columns (handles multiple periods)
$kriteriaList = $db->query("SELECT MIN(id) as id, MAX(kode) as kode, nama, tipe_input FROM kriteria GROUP BY nama, tipe_input ORDER BY MIN(ranking) ASC")->fetchAll();

// Main query
// We join hasil_akhir to get Borda rankings.
$query = "
    SELECT 
        a.id as alternatif_id,
        a.nik,
        a.nama_kk,
        a.alamat,
        a.no_hp,
        p.nama as nama_periode,
        p.bulan,
        p.tahun,
        ha.skor_borda,
        ha.ranking as rank_borda,
        dm.ranking_manual as rank_final,
        dm.status_kuota
    FROM alternatif a
    JOIN periode p ON a.periode_id = p.id
    LEFT JOIN hasil_akhir ha ON ha.alternatif_id = a.id
    LEFT JOIN data_manual dm ON dm.alternatif_id = a.id AND dm.periode_id = a.periode_id
    $whereClause
    ORDER BY p.tahun DESC, p.bulan DESC, COALESCE(ha.ranking, 9999) ASC, a.id DESC
";

$alternatifs = $db->query($query, $params)->fetchAll();

// Fetch all raw values and pivot in memory
$allAltIds = array_column($alternatifs, 'alternatif_id');
$rawValues = [];
if (!empty($allAltIds)) {
    $placeholders = str_repeat('?,', count($allAltIds) - 1) . '?';
    $nilaiList = $db->query("
        SELECT na.alternatif_id, k.nama as kriteria_nama, na.raw_data 
        FROM nilai_alternatif na 
        JOIN kriteria k ON na.kriteria_id = k.id 
        WHERE na.alternatif_id IN ($placeholders)
    ", $allAltIds)->fetchAll();
    
    foreach ($nilaiList as $n) {
        $rawValues[$n['alternatif_id']][$n['kriteria_nama']] = $n['raw_data'];
    }
}

// Get filter dropdown data
$tahunList = $db->query("SELECT DISTINCT tahun FROM periode ORDER BY tahun DESC")->fetchAll();
$bulanList = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-trophy"></i> Rangking Keseluruhan Calon</h2>
        <p class="page-subtitle">Daftar peringkat rekomendasi sistem (Borda) calon penerima beserta nilai kondisi</p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 200px;">
                <label class="form-label" style="font-weight: 600; margin-bottom: 8px; display: block;">Tahun</label>
                <select name="tahun" class="form-control" style="padding: 8px 12px;">
                    <option value="">-- Semua Tahun --</option>
                    <?php foreach ($tahunList as $t): ?>
                        <option value="<?= $t['tahun'] ?>" <?= $filterTahun == $t['tahun'] ? 'selected' : '' ?>><?= $t['tahun'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="flex: 1; min-width: 200px;">
                <label class="form-label" style="font-weight: 600; margin-bottom: 8px; display: block;">Bulan</label>
                <select name="bulan" class="form-control" style="padding: 8px 12px;">
                    <option value="">-- Semua Bulan --</option>
                    <?php foreach ($bulanList as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $filterBulan == $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div style="flex: 1; min-width: 200px;">
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary" style="flex: 1; padding: 8px 12px;"><i class="fas fa-filter"></i> Filter</button>
                    <a href="rangking_keseluruhan.php" class="btn btn-outline-secondary" style="flex: 1; padding: 8px 12px; background: #fff; border: 1px solid #ccc; text-align: center; color: #333; text-decoration: none;"><i class="fas fa-sync"></i> Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive" style="padding: 0;">
            <table class="table table-hover table-striped mb-0 datatable" style="font-size: 13px; white-space: nowrap;">
                <thead style="background: #f8fafc;">
                    <tr>
                        <th style="padding: 12px 15px; border-bottom: 2px solid #e2e8f0;">Periode</th>
                        <th class="text-center" style="background: #EEF2FF; border-bottom: 2px solid #6366F1; padding: 12px 15px; color: #4338CA;">Rank Sistem (Borda)</th>
                        <th class="text-center" style="background: #FFFBEB; border-bottom: 2px solid #F59E0B; padding: 12px 15px; color: #b45309;">Masuk Kuota?</th>
                        <th style="padding: 12px 15px; border-bottom: 2px solid #e2e8f0;">NIK</th>
                        <th style="padding: 12px 15px; border-bottom: 2px solid #e2e8f0;">Nama KK</th>
                        <th style="padding: 12px 15px; border-bottom: 2px solid #e2e8f0;">Alamat</th>
                        <?php foreach ($kriteriaList as $k): ?>
                            <th class="text-center" title="<?= htmlspecialchars($k['kode']) ?>" style="padding: 12px 15px; border-bottom: 2px solid #e2e8f0; border-left: 1px solid #f1f5f9;"><?= htmlspecialchars($k['nama']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($alternatifs)): ?>
                        <tr>
                            <td colspan="<?= 6 + count($kriteriaList) ?>" class="text-center py-5 text-muted">
                                <i class="fas fa-inbox fa-3x mb-3 opacity-25"></i>
                                <p class="mb-0">Tidak ada data yang sesuai dengan filter.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($alternatifs as $alt): ?>
                            <tr>
                                <td style="padding: 10px 15px; vertical-align: middle;"><?= htmlspecialchars($alt['nama_periode']) ?></td>
                                <td class="text-center" style="padding: 10px 15px; vertical-align: middle;">
                                    <?php if ($alt['rank_borda']): ?>
                                        <span class="badge bg-primary" style="font-size: 13px; padding: 5px 8px;">#<?= $alt['rank_borda'] ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center" style="background: #FFFBEB; padding: 10px 15px; vertical-align: middle;">
                                    <?php if ($alt['status_kuota'] == 1): ?>
                                        <span class="badge" style="background: #F59E0B; font-size: 12px; padding: 5px 8px;"><i class="fas fa-check"></i> Ya</span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 10px 15px; vertical-align: middle; font-family: monospace;"><?= htmlspecialchars($alt['nik']) ?></td>
                                <td style="padding: 10px 15px; vertical-align: middle; font-weight: 600;"><?= htmlspecialchars($alt['nama_kk']) ?></td>
                                <td style="padding: 10px 15px; vertical-align: middle; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?= htmlspecialchars($alt['alamat']) ?>"><?= htmlspecialchars($alt['alamat']) ?></td>
                                <?php foreach ($kriteriaList as $k): ?>
                                    <?php 
                                        $val = $rawValues[$alt['alternatif_id']][$k['nama']] ?? null; 
                                        $displayVal = '-';
                                        if ($val !== null && $val !== '') {
                                            if ($k['tipe_input'] === 'rupiah' && is_numeric($val)) {
                                                $displayVal = 'Rp ' . number_format((float)$val, 0, ',', '.');
                                            } elseif ($k['tipe_input'] === 'angka' && is_numeric($val)) {
                                                $displayVal = number_format((float)$val, 0, ',', '.');
                                            } else {
                                                $displayVal = $val;
                                            }
                                        }
                                    ?>
                                    <td class="text-center" style="padding: 10px 15px; vertical-align: middle; border-left: 1px solid #f8fafc; color: #475569;"><?= htmlspecialchars($displayVal) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
