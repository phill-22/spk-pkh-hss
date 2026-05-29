<?php
// pages/perhitungan/saw.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/NilaiAlternatif.php';
require_once __DIR__ . '/../../classes/SAW.php';

$periodeModel = new Periode();
$nilaiModel = new NilaiAlternatif();
$sawModel = new SAW();

$activePeriodes = $periodeModel->getActive();
$selectedPeriodeId = $_GET['periode_id'] ?? ($activePeriodes[0]['id'] ?? null);

$isDataLengkap = false;
$result = null;

if ($selectedPeriodeId) {
    $isDataLengkap = $nilaiModel->isDataLengkap($selectedPeriodeId);
    if ($isDataLengkap) {
        $result = $sawModel->calculate($selectedPeriodeId);
    }
}

// Handle Save Results
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_saw'])) {
    if ($result && $selectedPeriodeId) {
        $sawModel->saveResults($selectedPeriodeId, $result['hasil']);
        $periodeInfo = $periodeModel->getById($selectedPeriodeId);
        $periodeNama = $periodeInfo ? 'Periode ' . $periodeInfo['nama'] : "Periode ID $selectedPeriodeId";
        $auth->logActivity($_SESSION['user_id'], 'SAVE_SAW', "Menyimpan hasil perhitungan SAW untuk $periodeNama");
        header("Location: saw.php?periode_id=$selectedPeriodeId&msg=saved");
        exit;
    }
}

$isReadOnly = ($role === 'pimpinan');
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-calculator"></i> Perhitungan SAW</h2>
        <p class="page-subtitle">Simple Additive Weighting (SAW) Method Step-by-Step</p>
    </div>
    <?php if ($result && !$isReadOnly): ?>
    <div class="page-actions">
        <form method="POST" style="display: inline;">
            <button type="submit" name="save_saw" class="btn btn-success btn-sm">
                <i class="fas fa-save"></i> Simpan Hasil ke Database
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Hasil perhitungan SAW berhasil disimpan.</div>
<?php endif; ?>

<!-- Filter Periode -->
<div class="card mb-4">
    <div class="card-body" style="padding: 15px 25px;">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label><i class="fas fa-calendar-alt"></i> Pilih Periode:</label>
                <select name="periode_id" class="form-control form-control-sm" onchange="this.form.submit()">
                    <?php if (empty($activePeriodes)): ?>
                        <option value="">-- Tidak ada periode aktif --</option>
                    <?php else: ?>
                        <?php foreach ($activePeriodes as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $selectedPeriodeId == $p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedPeriodeId && !$isDataLengkap): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle"></i> 
        <strong>Peringatan!</strong> Data matriks nilai belum lengkap untuk periode ini. 
        Pastikan semua alternatif memiliki nilai untuk semua kriteria aktif. 
        <a href="../nilai/index.php?periode_id=<?= $selectedPeriodeId ?>" class="alert-link" style="text-decoration: underline;">Pergi ke Input Nilai</a>
    </div>
<?php elseif ($result): ?>
    
    <div class="row">
        <div class="col-md-12">
            <!-- 1. Matriks Keputusan (X) -->
            <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">1. Matriks Keputusan (X) & Min/Max</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead style="background: var(--bg-main);">
                                <tr>
                                    <th>Alternatif</th>
                                    <?php foreach ($result['kriteria'] as $k): ?>
                                        <th style="text-align: center;"><?= $k['kode'] ?> (<?= $k['tipe'] ?>)</th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($result['hasil'] as $h): ?>
                                <tr>
                                    <td><?= htmlspecialchars($h['alternatif']['nama_kk']) ?></td>
                                    <?php foreach ($result['kriteria'] as $k): ?>
                                        <td style="text-align: center;"><?= $h['x'][$k['id']] ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php endforeach; ?>
                                <!-- Min/Max Row -->
                                <tr style="background: #FFFBEB; font-weight: bold;">
                                    <td>Nilai MAX</td>
                                    <?php foreach ($result['kriteria'] as $k): ?>
                                        <td style="text-align: center;"><?= $result['minMax'][$k['id']]['max'] ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr style="background: #F0FDF4; font-weight: bold;">
                                    <td>Nilai MIN</td>
                                    <?php foreach ($result['kriteria'] as $k): ?>
                                        <td style="text-align: center;"><?= $result['minMax'][$k['id']]['min'] ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 2. Matriks Normalisasi (R) -->
            <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">2. Matriks Normalisasi (R)</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead style="background: var(--bg-main);">
                                <tr>
                                    <th>Alternatif</th>
                                    <?php foreach ($result['kriteria'] as $k): ?>
                                        <th style="text-align: center;"><?= $k['kode'] ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($result['hasil'] as $h): ?>
                                <tr>
                                    <td><?= htmlspecialchars($h['alternatif']['nama_kk']) ?></td>
                                    <?php foreach ($result['kriteria'] as $k): ?>
                                        <td style="text-align: center;"><?= round($h['r'][$k['id']], 4) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 3. Matriks Terbobot (V) & Preferensi -->
            <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">3. Matriks Terbobot (V) & Preferensi</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead style="background: var(--bg-main);">
                                <tr>
                                    <th rowspan="2" style="vertical-align: middle;">Alternatif</th>
                                    <th colspan="<?= count($result['kriteria']) ?>" style="text-align: center;">V = R × Bobot</th>
                                    <th rowspan="2" style="vertical-align: middle; text-align: center; background: #DBEAFE;">Nilai Preferensi<br>(Σ V)</th>
                                    <th rowspan="2" style="vertical-align: middle; text-align: center; background: #DCFCE7;">Ranking</th>
                                </tr>
                                <tr>
                                    <?php foreach ($result['kriteria'] as $k): ?>
                                        <th style="text-align: center; font-size: 11px;">
                                            <?= $k['kode'] ?><br>(<?= round($result['weights'][$k['id']], 4) ?>)
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($result['hasil'] as $h): ?>
                                <tr>
                                    <td><?= htmlspecialchars($h['alternatif']['nama_kk']) ?></td>
                                    <?php foreach ($result['kriteria'] as $k): ?>
                                        <td style="text-align: center;"><?= round($h['v'][$k['id']], 4) ?></td>
                                    <?php endforeach; ?>
                                    <td style="text-align: center; font-weight: bold; background: #EFF6FF;">
                                        <?= round($h['preferensi'], 6) ?>
                                    </td>
                                    <td style="text-align: center; font-weight: bold; background: #F0FDF4; font-size: 18px;">
                                        <?= $h['rank'] ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
