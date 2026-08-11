<?php
// pages/perhitungan/vikor.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'pimpinan']);


require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/NilaiAlternatif.php';
require_once __DIR__ . '/../../classes/VIKOR.php';

$periodeModel = new Periode();
$nilaiModel = new NilaiAlternatif();
$vikorModel = new VIKOR();

$selectedPeriodeId = $globalPeriodeId ?? null;

$isDataLengkap = false;
$result = null;

if ($selectedPeriodeId) {
    $isDataLengkap = $nilaiModel->isDataLengkap($selectedPeriodeId);
    if ($isDataLengkap) {
        $result = $vikorModel->calculate($selectedPeriodeId);
    }
}

// Handle Save Results
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_vikor']) && !$isArsip) {
    if ($result && $selectedPeriodeId) {
        $vikorModel->saveResults($selectedPeriodeId, $result['hasil']);
        $periodeInfo = $periodeModel->getById($selectedPeriodeId);
        $periodeNama = $periodeInfo ? 'Periode ' . $periodeInfo['nama'] : "Periode ID $selectedPeriodeId";
        $auth->logActivity($_SESSION['user_id'], 'SAVE_VIKOR', "Menyimpan hasil perhitungan VIKOR untuk $periodeNama");
        header("Location: vikor.php?periode_id=$selectedPeriodeId&msg=saved");
        exit;
    }
}

$isReadOnly = ($role === 'pimpinan' || $isArsip);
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

<!-- Periode dipilih dari header global -->

<?php if ($globalPeriodeId === 'all'): ?>
    <div class="card" style="border-top: 4px solid var(--warning);">
        <div class="card-body" style="text-align: center; padding: 40px 20px;">
            <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: var(--warning); margin-bottom: 20px;"></i>
            <h3>Mode Semua Periode Aktif</h3>
            <p style="color: var(--text-secondary); max-width: 600px; margin: 0 auto;">
                Untuk melakukan perhitungan VIKOR, silakan pilih <strong>satu periode spesifik</strong> melalui menu di pojok kanan atas layar.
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

    <!-- 1. Matriks X dan Nilai Terbaik/Terburuk -->
    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">1. Matriks Keputusan (X) & Nilai f* / f-</h3></div>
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
                            </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- 1.5 Matriks Normalisasi (N) -->
    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">2. Matriks Normalisasi (N)</h3></div>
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
                                <td style="text-align: center;"><?= round($h['n_parts'][$k['id']], 5) ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. Matriks Terbobot (W * N) & Nilai Utility (S) dan Regret (R) -->
    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">3. Matriks Terbobot (V = W × N) & Nilai Utility (S) & Regret (R)</h3></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered datatable">
                    <thead style="background: var(--bg-main);">
                        <tr>
                            <th style="vertical-align: middle;">Alternatif</th>
                            <?php foreach ($result['kriteria'] as $k): ?>
                                <th style="text-align: center; vertical-align: middle;"><?= $k['kode'] ?><br><small>W: <?= round($result['weights'][$k['id']], 4) ?></small></th>
                            <?php endforeach; ?>
                            <th style="text-align: center; background: #DBEAFE; vertical-align: middle;">Nilai S (Utility)</th>
                            <th style="text-align: center; background: #FEF08A; vertical-align: middle;">Nilai R (Regret)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($result['hasil'] as $h): ?>
                        <tr>
                            <td><?= htmlspecialchars($h['alternatif']['nama_kk']) ?></td>
                            <?php foreach ($result['kriteria'] as $k): ?>
                                <td style="text-align: center;"><?= round($h['s_parts'][$k['id']], 5) ?></td>
                            <?php endforeach; ?>
                            <td style="text-align: center; font-weight: bold; background: #EFF6FF;"><?= round($h['s'], 5) ?></td>
                            <td style="text-align: center; font-weight: bold; background: #FEFCE8;"><?= round($h['r'], 5) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr style="background: #F8FAFC;">
                            <td style="text-align:right;" colspan="<?= count($result['kriteria']) + 1 ?>"><strong>Nilai Terbaik (S* / R*)</strong></td>
                            <td style="text-align: center; color: green; font-weight:bold; background: #EFF6FF;">S* = <?= round($result['s_star'], 5) ?></td>
                            <td style="text-align: center; color: green; font-weight:bold; background: #FEFCE8;">R* = <?= round($result['r_star'], 5) ?></td>
                        </tr>
                        <tr style="background: #F8FAFC;">
                            <td style="text-align:right;" colspan="<?= count($result['kriteria']) + 1 ?>"><strong>Nilai Terburuk (S- / R-)</strong></td>
                            <td style="text-align: center; color: red; font-weight:bold; background: #EFF6FF;">S- = <?= round($result['s_min'], 5) ?></td>
                            <td style="text-align: center; color: red; font-weight:bold; background: #FEFCE8;">R- = <?= round($result['r_min'], 5) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- 4. Perhitungan Index VIKOR (Q) dan Ranking -->
    <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">4. Indeks VIKOR (Q) & Ranking</h3></div>
        <div class="card-body">
            <div class="alert alert-info-custom">
                Bobot Mekanisme (v) = <strong><?= $result['v'] ?></strong> (konsensus maksimal)
            </div>
            
            <div class="table-responsive">
                <table class="table table-bordered datatable">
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

    <!-- 6. Kesimpulan Akhir -->
    <?php if (!empty($result['hasil'])): 
        $terbaik = $result['hasil'][0];
    ?>
    <div class="card mb-4" style="border-top: 4px solid #3B82F6;">
        <div class="card-header"><h3 class="card-title">Kesimpulan Akhir</h3></div>
        <div class="card-body">
            <p style="font-size: 15px; line-height: 1.6;">
                Berdasarkan perhitungan menggunakan metode <strong>VIKOR</strong>, alternatif yang menempati <strong>Peringkat 1</strong> dengan nilai Indeks Q terkecil (terbaik) adalah 
                <strong style="color: #1D4ED8; font-size: 18px;"><?= htmlspecialchars($terbaik['alternatif']['nama_kk']) ?></strong> 
                (NIK: <?= htmlspecialchars($terbaik['alternatif']['nik']) ?>) 
                dengan nilai Q = <strong><?= round($terbaik['q'], 5) ?></strong>.
            </p>
            
            <hr style="margin: 15px 0;">
            
            <?php if ($result['kondisi'] && $result['kondisi']['c1_passed'] && $result['kondisi']['c2_passed']): ?>
                  <div style="padding: 15px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 0;">
                      <i class="fas fa-check-circle" style="font-size: 20px; float: left; margin-right: 15px; margin-top: 3px;"></i>
                      <div>
                          <strong style="font-size: 15px;">Solusi Kompromi Tunggal Sah!</strong><br>
                        Karena syarat <strong>C1 (Keunggulan Meyakinkan)</strong> dan <strong>C2 (Stabilitas Keputusan)</strong> telah terpenuhi seluruhnya, maka calon penerima atas nama <strong><?= htmlspecialchars($terbaik['alternatif']['nama_kk']) ?></strong> dinyatakan sah secara mutlak sebagai rekomendasi penerima prioritas tertinggi tanpa ada tandingan yang setara.
                    </div>
                </div>
              <?php elseif ($result['kondisi']): 
                  $runnerUp = isset($result['hasil'][1]) ? htmlspecialchars($result['hasil'][1]['alternatif']['nama_kk']) : '';
              ?>
                  <div style="padding: 15px; background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; border-radius: 4px; margin-bottom: 0;">
                      <i class="fas fa-exclamation-circle" style="font-size: 20px; float: left; margin-right: 15px; margin-top: 3px;"></i>
                      <div>
                          <strong style="font-size: 15px;">Terdapat Sekumpulan Solusi Kompromi (Setara)</strong><br>
                        Meskipun <strong><?= htmlspecialchars($terbaik['alternatif']['nama_kk']) ?></strong> menduduki peringkat pertama, namun terdapat kegagalan pada evaluasi Syarat Kompromi 
                        (<?= !$result['kondisi']['c1_passed'] ? 'C1' : '' ?><?= (!$result['kondisi']['c1_passed'] && !$result['kondisi']['c2_passed']) ? ' dan ' : '' ?><?= !$result['kondisi']['c2_passed'] ? 'C2' : '' ?>). 
                        Secara akademis, VIKOR merekomendasikan peringkat pertama (<?= htmlspecialchars($terbaik['alternatif']['nama_kk']) ?>) 
                        <?= $runnerUp ? "dan peringkat kedua ($runnerUp)" : "" ?> sebagai sekumpulan alternatif yang kualitasnya setara (tidak ada yang unggul mutlak satu sama lain).
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
