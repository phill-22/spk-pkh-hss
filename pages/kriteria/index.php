<?php
// pages/kriteria/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Kriteria.php';

$kriteria = new Kriteria();

// Handle copy action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'copy_criteria') {
    $sourcePeriodeId = (int)$_POST['source_periode_id'];
    $kriteria->copyFromPeriode($sourcePeriodeId, $globalPeriodeId);
    header("Location: index.php?msg=copied");
    exit;
}

$dataKriteria = $kriteria->getAll($globalPeriodeId);
$isReadOnly = ($role === 'pimpinan' || $isArsip);

// Fetch other periods for copying
$availablePeriods = [];
if (empty($dataKriteria) && !$isReadOnly) {
    require_once __DIR__ . '/../../classes/Periode.php';
    $periodeModel = new Periode();
    $allPeriods = $periodeModel->getAll();
    foreach ($allPeriods as $p) {
        if ($p['id'] != $globalPeriodeId) {
            $availablePeriods[] = $p;
        }
    }
}

// Handle messages
$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-sliders-h"></i> Kriteria & Bobot Manual</h2>
        <p class="page-subtitle">Kelola kriteria penilaian dan bobot kriteria</p>
    </div>
    <?php if (!$isReadOnly): ?>
    <div class="page-actions">
        <a href="pengaturan_nilai.php" class="btn btn-info btn-sm"><i class="fas fa-cogs"></i> Pengaturan Penilaian</a>
        <a href="form.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tambah Kriteria</a>
    </div>
    <?php endif; ?>
</div>

<?php if ($msg === 'created'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Kriteria berhasil ditambahkan.</div>
<?php elseif ($msg === 'updated'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Kriteria berhasil diperbarui.</div>
<?php elseif ($msg === 'deleted'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Kriteria berhasil dihapus.</div>
<?php elseif ($msg === 'urutan_updated'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Urutan kriteria berhasil diperbarui.</div>
<?php elseif ($msg === 'copied'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Kriteria dan aturan penilaian berhasil disalin dari periode lain.</div>
<?php endif; ?>

<?php if ($error === 'has_nilai'): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Kriteria tidak dapat dihapus karena masih memiliki data nilai.</div>
<?php endif; ?>

<?php if (empty($dataKriteria) && !$isReadOnly): ?>
    <div class="card" style="border-left: 4px solid var(--primary); background-color: #f8fafc; margin-bottom: 20px;">
        <div class="card-body">
            <h4><i class="fas fa-info-circle text-primary"></i> Belum Ada Kriteria</h4>
            <p class="text-muted">Periode ini belum memiliki kriteria penilaian. Anda dapat menambahkan kriteria baru atau menyalin kriteria beserta aturan penilaiannya dari periode lain.</p>
            <?php if (!empty($availablePeriods)): ?>
                <button type="button" class="btn btn-success mt-2" onclick="document.getElementById('copyModal').style.display='flex'">
                    <i class="fas fa-copy"></i> Salin Kriteria dari Periode Lain
                </button>
            <?php else: ?>
                <p class="text-muted mt-2"><em>Tidak ada periode lain yang tersedia untuk disalin.</em></p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php 
$activeKriteria = array_filter($dataKriteria, fn($k) => $k['status'] === 'aktif');
$totalBobot = array_sum(array_column($activeKriteria, 'bobot'));
$isBobotValid = abs($totalBobot - 1.0) < 0.0001; // toleransi float
?>

<!-- Weight Summary Card -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-balance-scale"></i> Bobot Kriteria (n = <?= count($activeKriteria) ?>)</h3>
        <?php if (!$isBobotValid && count($activeKriteria) > 0): ?>
            <span class="badge badge-danger" style="margin-left: 10px; font-size: 13px;">
                <i class="fas fa-exclamation-triangle"></i> Peringatan: Total Bobot = <?= number_format($totalBobot * 100, 2) ?>% (Seharusnya 100%)
            </span>
        <?php else: ?>
            <span class="badge badge-success" style="margin-left: 10px; font-size: 13px;">
                <i class="fas fa-check-circle"></i> Total Bobot: <?= number_format($totalBobot * 100, 2) ?>%
            </span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="roc-weight-bars">
            <?php foreach ($dataKriteria as $k): ?>
                <?php if ($k['status'] !== 'aktif') continue; ?>
                <div class="weight-bar-item">
                    <div class="weight-bar-label">
                        <span class="weight-bar-kode"><?= htmlspecialchars($k['kode']) ?></span>
                        <span class="weight-bar-nama"><?= htmlspecialchars($k['nama']) ?></span>
                        <span class="weight-bar-value"><?= number_format($k['bobot'] * 100, 2) ?>%</span>
                    </div>
                    <div class="weight-bar-track">
                        <div class="weight-bar-fill" style="width: <?= number_format($k['bobot'] * 100, 2) ?>%"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Criteria Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Kriteria</h3>
        <span class="badge badge-info-custom"><?= count($dataKriteria) ?> kriteria</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Kriteria</th>
                        <th>Tipe</th>
                        <th>Bobot</th>
                        <th>Tipe Input</th>
                        <th>Status</th>
                        <?php if (!$isReadOnly): ?><th>Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dataKriteria as $k): ?>
                    <tr class="<?= $k['status'] === 'nonaktif' ? 'row-disabled' : '' ?>">
                        <td><strong><?= htmlspecialchars($k['kode']) ?></strong></td>
                        <td>
                            <?= htmlspecialchars($k['nama']) ?>
                            <?php if ($k['keterangan']): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($k['keterangan']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-tipe-<?= $k['tipe'] ?>">
                                <?= $k['tipe'] === 'benefit' ? '↑ Benefit' : '↓ Cost' ?>
                            </span>
                        </td>
                        <td>
                            <strong><?= number_format($k['bobot'] * 100, 2) ?>%</strong>
                            <br><small class="text-muted">(<?= number_format($k['bobot'], 4) ?>)</small>
                        </td>
                        <td>
                            <span class="badge" style="background:#f1f5f9; color:#475569;">
                                <?php 
                                    if ($k['tipe_input'] === 'angka') echo '🔢 Angka';
                                    elseif ($k['tipe_input'] === 'teks') echo '🔤 Teks';
                                    elseif ($k['tipe_input'] === 'rupiah') echo '💵 Rupiah';
                                ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-status-<?= $k['status'] ?>">
                                <?= ucfirst($k['status']) ?>
                            </span>
                        </td>
                        <?php if (!$isReadOnly): ?>
                        <td>
                            <div class="btn-group">
                                <a href="form.php?id=<?= $k['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="sub.php?id=<?= $k['id'] ?>" class="btn btn-sm btn-info" title="Aturan Pemetaan">
                                    <i class="fas fa-list-ul"></i>
                                </a>
                                <form action="delete.php" method="POST" class="delete-form" style="display:inline;">
                                    <input type="hidden" name="id" value="<?= $k['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus" 
                                            onclick="return confirm('Yakin hapus kriteria <?= htmlspecialchars($k['kode']) ?>?');">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($dataKriteria)): ?>
                    <tr><td colspan="<?= $isReadOnly ? '6' : '7' ?>" style="text-align:center; padding: 30px 10px; color: #64748b;">
                        <i class="fas fa-folder-open" style="font-size: 32px; color: #cbd5e1; margin-bottom: 10px;"></i><br>
                        Belum ada kriteria di periode ini.
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Copy Criteria -->
<div class="custom-modal-overlay" id="copyModal" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div class="custom-modal" style="background:#fff; width:400px; max-width:90%; border-radius:8px; box-shadow:0 4px 15px rgba(0,0,0,0.2);">
        <div style="padding:15px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
            <h5 style="margin:0; font-size:16px; font-weight:600;"><i class="fas fa-copy text-primary"></i> Salin Kriteria</h5>
            <button type="button" onclick="document.getElementById('copyModal').style.display='none'" style="background:none; border:none; font-size:20px; cursor:pointer; color:#64748b;">&times;</button>
        </div>
        <form method="POST" action="index.php">
            <div style="padding:20px;">
                <input type="hidden" name="action" value="copy_criteria">
                <div class="form-group">
                    <label style="font-weight:600; font-size:13px; margin-bottom:8px; display:block;">Pilih Periode Sumber</label>
                    <select name="source_periode_id" class="form-control" required style="width:100%;">
                        <option value="">-- Pilih Periode --</option>
                        <?php foreach ($availablePeriods as $p): ?>
                            <option value="<?= $p['id'] ?>">
                                <?= htmlspecialchars($p['nama']) ?> (<?= $p['bulan'] ?>/<?= $p['tahun'] ?>) - <?= ucfirst($p['status']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="padding:10px; background:#fff3cd; color:#856404; border:1px solid #ffeeba; border-radius:4px; font-size:12px; margin-top:15px; margin-bottom:0;">
                    <i class="fas fa-exclamation-triangle"></i> Semua kriteria dan aturan penilaian dari periode yang dipilih akan disalin ke periode saat ini.
                </div>
            </div>
            <div style="padding:15px 20px; border-top:1px solid #e2e8f0; text-align:right; background:#f8fafc; border-radius:0 0 8px 8px;">
                <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('copyModal').style.display='none'">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Salin Kriteria</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
