<?php
// pages/kriteria/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Kriteria.php';
require_once __DIR__ . '/../../classes/ROC.php';

$kriteria = new Kriteria();
$roc = new ROC();

$dataKriteria = $kriteria->getAll();
$isReadOnly = ($role === 'pimpinan');

// Handle messages
$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-sliders-h"></i> Kriteria & Bobot ROC</h2>
        <p class="page-subtitle">Kelola kriteria penilaian dan bobot Rank Order Centroid</p>
    </div>
    <?php if (!$isReadOnly): ?>
    <div class="page-actions">
        <a href="pengaturan_nilai.php" class="btn btn-info btn-sm"><i class="fas fa-cogs"></i> Pengaturan Penilaian</a>
        <a href="ranking.php" class="btn btn-warning btn-sm"><i class="fas fa-sort-amount-up"></i> Atur Ranking ROC</a>
        <a href="form.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tambah Kriteria</a>
    </div>
    <?php endif; ?>
</div>

<?php if ($msg === 'created'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Kriteria berhasil ditambahkan & bobot ROC diperbarui.</div>
<?php elseif ($msg === 'updated'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Kriteria berhasil diperbarui.</div>
<?php elseif ($msg === 'deleted'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Kriteria berhasil dihapus & ranking diperbarui.</div>
<?php elseif ($msg === 'ranking_updated'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Urutan ranking & bobot ROC berhasil diperbarui.</div>
<?php endif; ?>

<?php if ($error === 'has_nilai'): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Kriteria tidak dapat dihapus karena masih memiliki data nilai.</div>
<?php endif; ?>

<!-- ROC Weight Summary Card -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-balance-scale"></i> Bobot ROC (n = <?= count(array_filter($dataKriteria, fn($k) => $k['status'] === 'aktif')) ?>)</h3>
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
                        <th>Ranking</th>
                        <th>Kode</th>
                        <th>Nama Kriteria</th>
                        <th>Tipe</th>
                        <th>Bobot ROC</th>
                        <th>Tipe Input</th>
                        <th>Status</th>
                        <?php if (!$isReadOnly): ?><th>Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dataKriteria as $k): ?>
                    <tr class="<?= $k['status'] === 'nonaktif' ? 'row-disabled' : '' ?>">
                        <td>
                            <span class="ranking-badge">#<?= $k['ranking'] ?></span>
                        </td>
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
                            <strong><?= number_format($k['bobot'], 6) ?></strong>
                            <br><small class="text-muted">(<?= number_format($k['bobot'] * 100, 2) ?>%)</small>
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
                                            onclick="return confirm('Yakin hapus kriteria <?= htmlspecialchars($k['kode']) ?>? Bobot ROC akan dihitung ulang.');">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($dataKriteria)): ?>
                    <tr><td colspan="8" style="text-align:center;">Belum ada kriteria.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
