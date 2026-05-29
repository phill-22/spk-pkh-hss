<?php
// pages/alternatif/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Alternatif.php';
require_once __DIR__ . '/../../classes/Periode.php';

$alternatifModel = new Alternatif();
$periodeModel = new Periode();
$isReadOnly = ($role === 'pimpinan');

// Filters
$filterPeriode = $_GET['periode_id'] ?? $globalPeriodeId;
$search = $_GET['search'] ?? '';

$alternatifs = $alternatifModel->getAll($filterPeriode ?: null, $search ?: null);
$periodes = $periodeModel->getAll();

// Messages
$msg = $_GET['msg'] ?? '';
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-user-friends"></i> Data Calon Penerima</h2>
        <p class="page-subtitle">Kelola data calon penerima bantuan PKH</p>
    </div>
    <?php if (!$isReadOnly): ?>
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

<!-- Filter & Search -->
<div class="card">
    <div class="card-body" style="padding: 15px 25px;">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label><i class="fas fa-filter"></i> Filter:</label>
                <select name="periode_id" class="form-control form-control-sm">
                    <option value="">Semua Periode</option>
                    <?php foreach ($periodes as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= $filterPeriode == $p['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['nama']) ?> (<?= $p['jumlah_alternatif'] ?> data)
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="search" class="form-control form-control-sm" 
                       placeholder="Cari nama/NIK/alamat..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i> Cari</button>
                <?php if ($filterPeriode || $search): ?>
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
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIK</th>
                        <th>Nama KK</th>
                        <th>Alamat</th>
                        <th>No. HP</th>
                        <th>Periode</th>
                        <?php if (!$isReadOnly): ?><th>Aksi</th><?php endif; ?>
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
                        <td><?= htmlspecialchars($a['no_hp'] ?: '-') ?></td>
                        <td>
                            <span class="badge badge-periode">
                                <i class="fas fa-calendar"></i> <?= htmlspecialchars($a['periode_nama']) ?>
                            </span>
                        </td>
                        <?php if (!$isReadOnly): ?>
                        <td>
                            <div class="btn-group">
                                <a href="detail.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-info-custom" title="Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="form.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="delete.php" method="POST" class="delete-form" style="display:inline;">
                                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus"
                                            onclick="return confirm('Yakin hapus data <?= htmlspecialchars($a['nama_kk']) ?>?');">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($alternatifs)): ?>
                    <tr><td colspan="7" style="text-align:center;">
                        <?= ($filterPeriode || $search) ? 'Tidak ada data yang sesuai filter.' : 'Belum ada data calon penerima.' ?>
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
