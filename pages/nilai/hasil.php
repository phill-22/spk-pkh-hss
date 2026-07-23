<?php
// pages/nilai/hasil.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

if ($isArsip && $role === 'petugas') {
    header("Location: " . base_url('pages/dashboard.php'));
    exit;
}

require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/NilaiAlternatif.php';

$periodeModel = new Periode();
$nilaiModel = new NilaiAlternatif();

$selectedPeriodeId = $globalPeriodeId ?? null;

$wilayahFilter = null;
if ($role === 'petugas' && !empty($_SESSION['wilayah'])) {
    $wilayahFilter = $_SESSION['wilayah'];
}

$matriks = null;

if ($selectedPeriodeId) {
    $matriks = $nilaiModel->getMatriksByPeriode($selectedPeriodeId, false, $wilayahFilter);
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-eye"></i> Hasil Proses Nilai</h2>
        <p class="page-subtitle">Melihat perbandingan antara nilai mentah (input) dan skor baku (hasil pemetaan aturan)</p>
    </div>
</div>

<!-- Periode dipilih dari header global -->

<?php if ($matriks): ?>
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h3 class="card-title">Matriks Nilai (Mentah → Skor Baku)</h3>
            <?php if ($role === 'petugas'): ?>
                <a href="<?= base_url('pages/laporan/cetak.php?type=calon_penerima_petugas&periode_id=' . $selectedPeriodeId) ?>" target="_blank" class="btn btn-sm" style="background:#166534; color:white;">
                    <i class="fas fa-print"></i> Cetak Laporan
                </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($matriks['data'])): ?>
                <div class="alert alert-warning">Belum ada data nilai pada periode ini.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover datatable">
                        <thead style="background: var(--bg-main);">
                            <tr>
                                <th style="min-width: 200px;">Nama Calon (NIK)</th>
                                <?php foreach ($matriks['kriteria'] as $k): ?>
                                    <th style="text-align: center; min-width: 150px; padding-right: 25px;">
                                        <?= htmlspecialchars($k['nama']) ?>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($matriks['data'] as $index => $row): 
                                $alt = $row['alternatif'];
                                $nilai = $row['nilai'];
                            ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($alt['nama_kk']) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($alt['nik']) ?></small>
                                </td>
                                <?php foreach ($matriks['kriteria'] as $k): 
                                    $id_k = $k['id'];
                                    $val = $nilai[$id_k] ?? null;
                                ?>
                                    <td style="padding: 10px; text-align: center; vertical-align: middle;">
                                        <?php if ($val): 
                                            $rawDisplay = $val['raw'];
                                            if ($k['tipe_input'] === 'rupiah') {
                                                $cleanRaw = str_replace(['Rp', 'rp', ' ', '.'], '', (string)$rawDisplay);
                                                $cleanRaw = str_replace(',', '.', $cleanRaw);
                                                if (is_numeric($cleanRaw)) {
                                                    $rawDisplay = 'Rp ' . number_format((float)$cleanRaw, 0, ',', '.');
                                                }
                                            }
                                        ?>
                                            <div style="font-size: 13px; font-weight: 600; color: var(--text-primary); <?= in_array($_SESSION['role'] ?? '', ['admin', 'pimpinan']) ? 'margin-bottom: 8px;' : '' ?>">
                                                <?= htmlspecialchars($rawDisplay ?? '-') ?>
                                            </div>
                                            <?php if (in_array($_SESSION['role'] ?? '', ['admin', 'pimpinan'])): ?>
                                            <div>
                                                <span class="badge" style="background: var(--primary); color: white; font-size: 12px; padding: 6px 12px; font-weight: 600;">Skor Baku: <?= htmlspecialchars($val['nilai'] ?? 0) ?></span>
                                            </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: #ccc;">-</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
