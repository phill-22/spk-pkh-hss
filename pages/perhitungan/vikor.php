<?php
// pages/perhitungan/vikor.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/NilaiAlternatif.php';
require_once __DIR__ . '/../../classes/VIKOR.php';

$periodeModel = new Periode();
$nilaiModel = new NilaiAlternatif();
$vikorModel = new VIKOR();

$activePeriodes = $periodeModel->getActive();
$selectedPeriodeId = $_GET['periode_id'] ?? ($activePeriodes[0]['id'] ?? null);

$isDataLengkap = false;
$result = null;

if ($selectedPeriodeId) {
    $isDataLengkap = $nilaiModel->isDataLengkap($selectedPeriodeId);
    if ($isDataLengkap) {
        $result = $vikorModel->calculate($selectedPeriodeId);
    }
}

// Handle Save Results
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_vikor'])) {
    if ($result && $selectedPeriodeId) {
        $vikorModel->saveResults($selectedPeriodeId, $result['hasil']);
        $periodeInfo = $periodeModel->getById($selectedPeriodeId);
        $periodeNama = $periodeInfo ? 'Periode ' . $periodeInfo['nama'] : "Periode ID $selectedPeriodeId";
        $auth->logActivity($_SESSION['user_id'], 'SAVE_VIKOR', "Menyimpan hasil perhitungan VIKOR untuk $periodeNama");
        header("Location: vikor.php?periode_id=$selectedPeriodeId&msg=saved");
        exit;
    }
}

$isReadOnly = ($role === 'pimpinan');
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-calculator"></i> Perhitungan VIKOR</h2>
        <p class="page-subtitle">Vlsekriterijumska Optimizacija I Kompromisno Resenje Method Step-by-Step</p>
    </div>
    <?php if ($result && !$isReadOnly): ?>
    <div class="page-actions">
        <form method="POST" style="display: inline;">
            <button type="submit" name="save_vikor" class="btn btn-success btn-sm">
                <i class="fas fa-save"></i> Simpan Hasil ke Database
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Hasil perhitungan VIKOR berhasil disimpan.</div>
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

    <!-- 1. Matriks X dan Nilai Terbaik/Terburuk -->
    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">1. Matriks Keputusan (X) & Nilai f* / f-</h3></div>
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
                        <!-- f* Row -->
                        <tr style="background: #F0FDF4; font-weight: bold;">
                            <td>f* (Terbaik)</td>
                            <?php foreach ($result['kriteria'] as $k): ?>
                                <td style="text-align: center;"><?= $result['f_star'][$k['id']] ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <!-- f- Row -->
                        <tr style="background: #FEF2F2; font-weight: bold;">
                            <td>f- (Terburuk)</td>
                            <?php foreach ($result['kriteria'] as $k): ?>
                                <td style="text-align: center;"><?= $result['f_min'][$k['id']] ?></td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 2. Perhitungan Utility Measure (S) dan Regret Measure (R) -->
    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">2. Nilai Utility (S) dan Regret (R)</h3></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead style="background: var(--bg-main);">
                        <tr>
                            <th>Alternatif</th>
                            <th style="text-align: center; background: #DBEAFE;">Nilai S (Σ)</th>
                            <th style="text-align: center; background: #FEF08A;">Nilai R (Max)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($result['hasil'] as $h): ?>
                        <tr>
                            <td><?= htmlspecialchars($h['alternatif']['nama_kk']) ?></td>
                            <td style="text-align: center; font-weight: bold;"><?= round($h['s'], 5) ?></td>
                            <td style="text-align: center; font-weight: bold;"><?= round($h['r'], 5) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <tr style="background: #F8FAFC;">
                            <td><strong>Nilai Terbaik (Minimum)</strong></td>
                            <td style="text-align: center; color: green; font-weight:bold;">S* = <?= round($result['s_star'], 5) ?></td>
                            <td style="text-align: center; color: green; font-weight:bold;">R* = <?= round($result['r_star'], 5) ?></td>
                        </tr>
                        <tr style="background: #F8FAFC;">
                            <td><strong>Nilai Terburuk (Maksimum)</strong></td>
                            <td style="text-align: center; color: red; font-weight:bold;">S- = <?= round($result['s_min'], 5) ?></td>
                            <td style="text-align: center; color: red; font-weight:bold;">R- = <?= round($result['r_min'], 5) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. Perhitungan Index VIKOR (Q) dan Ranking -->
    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">3. Indeks VIKOR (Q) & Ranking</h3></div>
        <div class="card-body">
            <div class="alert alert-info-custom">
                Bobot Mekanisme (v) = <strong><?= $result['v'] ?></strong> (konsensus maksimal)
            </div>
            
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead style="background: var(--bg-main);">
                        <tr>
                            <th>Alternatif</th>
                            <th style="text-align: center;">S</th>
                            <th style="text-align: center;">R</th>
                            <th style="text-align: center; background: #DBEAFE;">Nilai Q (Indeks)</th>
                            <th style="text-align: center; background: #DCFCE7;">Ranking</th>
                            <th style="text-align: center;">Status Kompromi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($result['hasil'] as $h): ?>
                        <tr>
                            <td><?= htmlspecialchars($h['alternatif']['nama_kk']) ?></td>
                            <td style="text-align: center;"><?= round($h['s'], 5) ?></td>
                            <td style="text-align: center;"><?= round($h['r'], 5) ?></td>
                            <td style="text-align: center; font-weight: bold; background: #EFF6FF;">
                                <?= round($h['q'], 5) ?>
                            </td>
                            <td style="text-align: center; font-weight: bold; background: #F0FDF4; font-size: 18px;">
                                <?= $h['rank'] ?>
                            </td>
                            <td style="text-align: center;">
                                <?php if ($h['is_kompromi']): ?>
                                    <span class="badge badge-status-aktif">✅ Solusi Kompromi</span>
                                <?php else: ?>
                                    <span class="badge badge-status-arsip">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($result['kondisi']): ?>
                <div style="margin-top: 20px; background: #F8FAFC; border: 1px dashed var(--border); padding: 15px;">
                    <h4 style="margin-top:0; font-size: 14px;">Evaluasi Syarat Kompromi (Ranking 1):</h4>
                    <ul style="margin: 0; padding-left: 20px; font-size: 13px;">
                        <li>
                            <strong>C1 - Acceptable Advantage:</strong> Q(A2) - Q(A1) ≥ DQ (<?= round($result['kondisi']['dq'], 4) ?>) 
                            <span style="color: <?= $result['kondisi']['c1_passed'] ? 'green' : 'red' ?>">
                                [<?= $result['kondisi']['c1_passed'] ? 'TERPENUHI' : 'GAGAL' ?>]
                            </span>
                        </li>
                        <li>
                            <strong>C2 - Acceptable Stability:</strong> A1 harus merupakan peringkat pertama pada S atau R 
                            <span style="color: <?= $result['kondisi']['c2_passed'] ? 'green' : 'red' ?>">
                                [<?= $result['kondisi']['c2_passed'] ? 'TERPENUHI' : 'GAGAL' ?>]
                            </span>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
