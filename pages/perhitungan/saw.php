<?php
// pages/perhitungan/saw.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'pimpinan']);


require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/NilaiAlternatif.php';
require_once __DIR__ . '/../../classes/SAW.php';

$periodeModel = new Periode();
$nilaiModel = new NilaiAlternatif();
$sawModel = new SAW();

$selectedPeriodeId = $globalPeriodeId ?? null;

$isDataLengkap = false;
$result = null;

if ($selectedPeriodeId) {
    $isDataLengkap = $nilaiModel->isDataLengkap($selectedPeriodeId);
    if ($isDataLengkap) {
        $result = $sawModel->calculate($selectedPeriodeId);
    }
}

// Handle Save Results
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_saw']) && !$isArsip) {
    if ($result && $selectedPeriodeId) {
        $sawModel->saveResults($selectedPeriodeId, $result['hasil']);
        $periodeInfo = $periodeModel->getById($selectedPeriodeId);
        $periodeNama = $periodeInfo ? 'Periode ' . $periodeInfo['nama'] : "Periode ID $selectedPeriodeId";
        $auth->logActivity($_SESSION['user_id'], 'SAVE_SAW', "Menyimpan hasil perhitungan SAW untuk $periodeNama");
        header("Location: saw.php?periode_id=$selectedPeriodeId&msg=saved");
        exit;
    }
}

$isReadOnly = ($role === 'pimpinan' || $isArsip);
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

<!-- Periode dipilih dari header global -->

<?php if ($globalPeriodeId === 'all'): ?>
    <div class="card" style="border-top: 4px solid var(--warning);">
        <div class="card-body" style="text-align: center; padding: 40px 20px;">
            <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: var(--warning); margin-bottom: 20px;"></i>
            <h3>Mode Semua Periode Aktif</h3>
            <p style="color: var(--text-secondary); max-width: 600px; margin: 0 auto;">
                Untuk melakukan perhitungan SAW, silakan pilih <strong>satu periode spesifik</strong> melalui menu di pojok kanan atas layar.
            </p>
        </div>
    </div>
<?php elseif ($selectedPeriodeId && !$isDataLengkap): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle"></i> 
        <strong>Peringatan!</strong> Data matriks nilai belum ada yang lengkap dinilai untuk periode ini. 
        Pastikan minimal ada 1 (satu) orang calon penerima (alternatif) yang telah diisi semua nilainya. 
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
                        <table class="table table-bordered datatable">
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
                            </tbody>
                            <tfoot>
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
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 2. Matriks Normalisasi (R) -->
            <div class="card mb-4">
                <div class="card-header"><h3 class="card-title">2. Matriks Normalisasi (R)</h3></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered datatable">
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
                        <table class="table table-bordered datatable">
                            <thead style="background: var(--bg-main);">
                                <tr>
                                    <th style="vertical-align: middle;">Alternatif</th>
                                    <?php foreach ($result['kriteria'] as $k): ?>
                                        <th style="text-align: center; font-size: 11px;">
                                            V - <?= $k['kode'] ?><br>(<?= round($result['weights'][$k['id']], 4) ?>)
                                        </th>
                                    <?php endforeach; ?>
                                    <th style="vertical-align: middle; text-align: center; background: #DBEAFE;">Nilai Preferensi<br>(Σ V)</th>
                                    <th style="vertical-align: middle; text-align: center; background: #DCFCE7;">Ranking</th>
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

            <!-- 4. Kesimpulan Akhir -->
            <?php if (!empty($result['hasil'])): 
                $terbaik = $result['hasil'][0];
            ?>
            <div class="card mb-4" style="border-top: 4px solid #10B981;">
                <div class="card-header"><h3 class="card-title">Kesimpulan Akhir</h3></div>
                <div class="card-body">
                    <p style="font-size: 15px; line-height: 1.6;">
                        Berdasarkan perhitungan menggunakan metode <strong>SAW (Simple Additive Weighting)</strong>, alternatif dengan nilai preferensi tertinggi adalah 
                        <strong style="color: #047857; font-size: 18px;"><?= htmlspecialchars($terbaik['alternatif']['nama_kk']) ?></strong> 
                        (NIK: <?= htmlspecialchars($terbaik['alternatif']['nik']) ?>) 
                        dengan perolehan skor akhir <strong><?= round($terbaik['preferensi'], 5) ?></strong>.
                    </p>
                    <p style="font-size: 15px; margin-bottom: 0;">
                        Alternatif ini menduduki <strong>Peringkat 1</strong> dan direkomendasikan sebagai prioritas utama penerima bantuan PKH berdasarkan perhitungan kriteria yang ada.
                    </p>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
