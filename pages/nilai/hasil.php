<?php
// pages/nilai/hasil.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/NilaiAlternatif.php';

$periodeModel = new Periode();
$nilaiModel = new NilaiAlternatif();

$activePeriodes = $periodeModel->getActive();
$selectedPeriodeId = $_GET['periode_id'] ?? ($activePeriodes[0]['id'] ?? null);

$matriks = null;

if ($selectedPeriodeId) {
    $matriks = $nilaiModel->getMatriksByPeriode($selectedPeriodeId);
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-eye"></i> Hasil Proses Nilai</h2>
        <p class="page-subtitle">Melihat perbandingan antara nilai mentah (input) dan skor baku (hasil pemetaan aturan)</p>
    </div>
</div>

<!-- Filter Periode -->
<div class="card">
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

<?php if ($matriks): ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Matriks Nilai (Mentah → Skor Baku)</h3>
        </div>
        <div class="card-body">
            <?php if (empty($matriks['data'])): ?>
                <div class="alert alert-warning">Belum ada data nilai pada periode ini.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead style="background: var(--bg-main);">
                            <tr>
                                <th style="min-width: 200px;">Nama Calon (NIK)</th>
                                <?php foreach ($matriks['kriteria'] as $k): ?>
                                    <th style="text-align: center; min-width: 150px;">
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
                                    <td style="padding: 10px; text-align: center;">
                                        <?php if ($val): ?>
                                            <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 5px;">
                                                Input: <strong><?= htmlspecialchars($val['raw'] ?? '-') ?></strong>
                                            </div>
                                            <div>
                                                Skor: <span class="badge" style="background: var(--primary); color: white; font-size: 14px;"><?= htmlspecialchars($val['nilai'] ?? 0) ?></span>
                                            </div>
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
