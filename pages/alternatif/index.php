<?php
// pages/alternatif/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

if ($isArsip && $role === 'petugas') {
    header("Location: " . base_url('pages/dashboard.php'));
    exit;
}

require_once __DIR__ . '/../../classes/Alternatif.php';
require_once __DIR__ . '/../../classes/Periode.php';

$alternatifModel = new Alternatif();
$periodeModel = new Periode();
$isReadOnly = ($role === 'pimpinan' || $isArsip);
$canAdd = (!$isReadOnly && !$isSelesai);

// Filters
$filterPeriode = $_GET['periode_id'] ?? $globalPeriodeId;
$search = $_GET['search'] ?? '';

$alternatifs = $alternatifModel->getAll($filterPeriode ?: null, $search ?: null);

// Messages
$msg = $_GET['msg'] ?? '';
$errorMsg = $_GET['error'] ?? '';
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-user-friends"></i> Data Calon Penerima</h2>
        <p class="page-subtitle">Kelola data calon penerima bantuan PKH</p>
    </div>
    <?php if ($canAdd): ?>
    <div class="page-actions">
        <a href="import.php" class="btn btn-warning btn-sm"><i class="fas fa-file-csv"></i> Import CSV</a>
        <a href="form.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tambah Data</a>
    </div>
    <?php endif; ?>
</div>

<?php if ($msg === 'created'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Data calon penerima berhasil ditambahkan.</div>
<?php elseif ($msg === 'updated'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Data berhasil diperbarui.</div>
<?php elseif ($msg === 'deleted'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Data berhasil dihapus.</div>
<?php elseif ($msg === 'imported'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Data berhasil diimport dari CSV. 
        <?php if (isset($_GET['count'])): ?>Berhasil: <?= (int)$_GET['count'] ?> data.<?php endif; ?>
        <?php if (isset($_GET['skipped']) && $_GET['skipped'] > 0): ?> Dilewati (duplikat): <?= (int)$_GET['skipped'] ?>.<?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($errorMsg): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($errorMsg) ?></div>
<?php endif; ?>

<!-- Filter & Search -->
<div class="card">
    <div class="card-body" style="padding: 15px 25px;">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label><i class="fas fa-filter"></i> Pencarian:</label>
                <input type="text" name="search" class="form-control form-control-sm" 
                       placeholder="Cari nama/NIK/alamat..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i> Cari</button>
                <?php if ($search): ?>
                    <a href="index.php" class="btn btn-sm btn-secondary"><i class="fas fa-times"></i> Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Calon Penerima</h3>
        <span class="badge badge-info-custom"><?= count($alternatifs) ?> data</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIK</th>
                        <th>Nama KK</th>
                        <th>Alamat</th>
                        <th>Kecamatan</th>
                        <th>Desa</th>
                        <th>No. HP</th>
                        <th>Periode</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alternatifs as $i => $a): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><code><?= htmlspecialchars($a['nik']) ?></code></td>
                        <td>
                            <a href="detail.php?id=<?= $a['id'] ?>" class="text-link">
                                <strong><?= htmlspecialchars($a['nama_kk']) ?></strong>
                            </a>
                        </td>
                        <td>
                            <span class="text-truncate" title="<?= htmlspecialchars($a['alamat']) ?>">
                                <?= htmlspecialchars(mb_strimwidth($a['alamat'], 0, 50, '...')) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge" style="background-color: #e2e8f0; color: #475569; font-weight: 500;">
                                <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($a['wilayah'] ?: 'Belum Diatur') ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge" style="background-color: #e2e8f0; color: #475569; font-weight: 500;">
                                <?= htmlspecialchars($a['desa'] ?? '-') ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($a['no_hp'] ?: '-') ?></td>
                        <td>
                            <span class="badge badge-periode">
                                <i class="fas fa-calendar"></i> <?= htmlspecialchars($a['periode_nama']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="btn-group">
                                <a href="detail.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-info-custom" title="Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <?php if (!$isReadOnly): ?>
                                <?php 
                                $isVerified = in_array($a['verifikasi_status'] ?? '', ['disetujui', 'ditolak']);
                                if (!$isVerified): 
                                ?>
                                <a href="form.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if (!$isSelesai): ?>
                                <form action="delete.php" method="POST" class="delete-form" style="display:inline;">
                                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                <?php else: ?>
                                <button type="button" class="btn btn-sm btn-secondary" title="Tidak dapat dihapus (Periode Selesai)" disabled>
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                                <?php else: ?>
                                <button type="button" class="btn btn-sm btn-secondary" title="Tidak dapat diedit (Sudah diverifikasi Pimpinan)" disabled>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-secondary" title="Tidak dapat dihapus (Sudah diverifikasi Pimpinan)" disabled>
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($alternatifs)): ?>
                    <tr><td colspan="<?= $isReadOnly ? '7' : '8' ?>" style="text-align:center;">
                        <?= ($search) ? 'Tidak ada data yang sesuai pencarian.' : 'Belum ada data calon penerima di periode ini.' ?>
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
