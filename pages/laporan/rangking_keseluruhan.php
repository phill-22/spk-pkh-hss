<?php
// pages/laporan/rangking_keseluruhan.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Database.php';
$db = Database::getInstance();

// Get filters
$filterPeriodeId = $_GET['periode_id'] ?? '';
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

// Get all criteria for dynamic columns
$kriteriaList = $db->query("SELECT id, kode, nama FROM kriteria ORDER BY ranking ASC")->fetchAll();

// Main query
// We join hasil_saw to get the ranking. If it doesn't exist, ranking is null.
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
        hs.nilai_preferensi as skor_saw,
        hs.ranking as ranking_saw
    FROM alternatif a
    JOIN periode p ON a.periode_id = p.id
    LEFT JOIN hasil_saw hs ON hs.alternatif_id = a.id
    $whereClause
    ORDER BY p.tahun DESC, p.bulan DESC, hs.ranking ASC, a.id DESC
";

$alternatifs = $db->query($query, $params)->fetchAll();

// Fetch all raw values and pivot in memory
$allAltIds = array_column($alternatifs, 'alternatif_id');
$rawValues = [];
if (!empty($allAltIds)) {
    $placeholders = str_repeat('?,', count($allAltIds) - 1) . '?';
    $nilaiList = $db->query("SELECT alternatif_id, kriteria_id, raw_data FROM nilai_alternatif WHERE alternatif_id IN ($placeholders)", $allAltIds)->fetchAll();
    foreach ($nilaiList as $n) {
        $rawValues[$n['alternatif_id']][$n['kriteria_id']] = $n['raw_data'];
    }
}

// Get filter dropdown data
$periodes = $db->query("SELECT id, nama FROM periode ORDER BY id DESC")->fetchAll();
$tahunList = $db->query("SELECT DISTINCT tahun FROM periode ORDER BY tahun DESC")->fetchAll();
$bulanList = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-trophy"></i> Rangking Keseluruhan Calon</h2>
        <p class="page-subtitle">Daftar peringkat calon penerima dengan nilai mentah kriteria</p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3 align-items-end">
            <div class="col-md-3">
                <div class="form-group mb-0">
                    <label class="form-label">Periode Penilaian</label>
                    <select name="periode_id" class="form-control">
                        <option value="">-- Semua Periode --</option>
                        <?php foreach ($periodes as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $filterPeriodeId == $p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group mb-0">
                    <label class="form-label">Tahun</label>
                    <select name="tahun" class="form-control">
                        <option value="">-- Semua Tahun --</option>
                        <?php foreach ($tahunList as $t): ?>
                            <option value="<?= $t['tahun'] ?>" <?= $filterTahun == $t['tahun'] ? 'selected' : '' ?>><?= $t['tahun'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="form-group mb-0">
                    <label class="form-label">Bulan</label>
                    <select name="bulan" class="form-control">
                        <option value="">-- Semua Bulan --</option>
                        <?php foreach ($bulanList as $k => $v): ?>
                            <option value="<?= $k ?>" <?= $filterBulan == $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="col-md-3">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1"><i class="fas fa-filter"></i> Filter</button>
                    <a href="rangking_keseluruhan.php" class="btn btn-outline-secondary"><i class="fas fa-sync"></i> Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead style="background: #f8fafc;">
                    <tr>
                        <th>Periode</th>
                        <th class="text-center">Rank (SAW)</th>
                        <th>Skor</th>
                        <th>NIK</th>
                        <th>Nama KK</th>
                        <th>Alamat</th>
                        <th>No HP</th>
                        <?php foreach ($kriteriaList as $k): ?>
                            <th class="text-center" title="<?= htmlspecialchars($k['nama']) ?>"><?= $k['kode'] ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($alternatifs)): ?>
                        <tr>
                            <td colspan="<?= 7 + count($kriteriaList) ?>" class="text-center py-5 text-muted">
                                <i class="fas fa-inbox fa-3x mb-3 opacity-25"></i>
                                <p class="mb-0">Tidak ada data yang sesuai dengan filter.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($alternatifs as $alt): ?>
                            <tr>
                                <td><?= htmlspecialchars($alt['nama_periode']) ?></td>
                                <td class="text-center">
                                    <?php if ($alt['ranking_saw']): ?>
                                        <span class="badge bg-success">#<?= $alt['ranking_saw'] ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $alt['skor_saw'] ? number_format($alt['skor_saw'], 4) : '-' ?></td>
                                <td><?= htmlspecialchars($alt['nik']) ?></td>
                                <td><?= htmlspecialchars($alt['nama_kk']) ?></td>
                                <td><?= htmlspecialchars($alt['alamat']) ?></td>
                                <td><?= htmlspecialchars($alt['no_hp']) ?></td>
                                <?php foreach ($kriteriaList as $k): ?>
                                    <?php 
                                        $val = $rawValues[$alt['alternatif_id']][$k['id']] ?? '-'; 
                                    ?>
                                    <td class="text-center"><?= htmlspecialchars($val) ?></td>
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
