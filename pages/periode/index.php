<?php
// pages/periode/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Periode.php';

$periodeModel = new Periode();
$isReadOnly = ($role === 'pimpinan');

// Filter
$filterBulan = $_GET['bulan'] ?? '';
$filterTahun = $_GET['tahun'] ?? '';

if ($filterBulan || $filterTahun) {
    $periodes = $periodeModel->getFiltered($filterBulan ?: null, $filterTahun ?: null);
} else {
    $periodes = $periodeModel->getAll();
}

$availableYears = $periodeModel->getAvailableYears();

// Messages
$msg = $_GET['msg'] ?? '';
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-calendar-alt"></i> Periode Penilaian</h2>
        <p class="page-subtitle">Kelola periode penilaian bulanan untuk seleksi PKH</p>
    </div>
    <?php if (!$isReadOnly): ?>
    <div class="page-actions">
        <a href="form.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Buat Periode Baru</a>
    </div>
    <?php endif; ?>
</div>

<?php if ($msg === 'created'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Periode baru berhasil dibuat.</div>
<?php elseif ($msg === 'updated'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Periode berhasil diperbarui.</div>
<?php elseif ($msg === 'deleted'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Periode berhasil dihapus.</div>
<?php elseif ($msg === 'has_data'): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Periode tidak dapat dihapus karena masih memiliki data alternatif.</div>
<?php endif; ?>

<!-- Filter -->
<div class="card">
    <div class="card-body" style="padding: 15px 25px;">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label><i class="fas fa-filter"></i> Filter:</label>
                <select name="bulan" class="form-control form-control-sm">
                    <option value="">Semua Bulan</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $filterBulan == $m ? 'selected' : '' ?>>
                            <?= Periode::namaBulan($m) ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <select name="tahun" class="form-control form-control-sm">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($availableYears as $y): ?>
                        <option value="<?= $y ?>" <?= $filterTahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endforeach; ?>
                    <?php 
                    // Tambahkan tahun saat ini jika belum ada
                    $currentYear = date('Y');
                    if (!in_array($currentYear, $availableYears)): ?>
                        <option value="<?= $currentYear ?>" <?= $filterTahun == $currentYear ? 'selected' : '' ?>><?= $currentYear ?></option>
                    <?php endif; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i> Filter</button>
                <?php if ($filterBulan || $filterTahun): ?>
                    <a href="index.php" class="btn btn-sm btn-secondary"><i class="fas fa-times"></i> Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Periode</h3>
        <span class="badge badge-info-custom"><?= count($periodes) ?> periode</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Periode</th>
                        <th>Bulan</th>
                        <th>Tahun</th>
                        <th>Jumlah Alternatif</th>
                        <th>Status</th>
                        <?php if (!$isReadOnly): ?><th>Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($periodes as $i => $p): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
                        <td><?= Periode::namaBulan($p['bulan']) ?></td>
                        <td><?= $p['tahun'] ?></td>
                        <td>
                            <span class="badge badge-info-custom">
                                <i class="fas fa-users"></i> <?= $p['jumlah_alternatif'] ?> calon
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-status-<?= $p['status'] ?>">
                                <?= ucfirst($p['status']) ?>
                            </span>
                        </td>
                        <?php if (!$isReadOnly): ?>
                        <td>
                            <div class="btn-group">
                                <a href="form.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="delete.php" method="POST" class="delete-form" style="display:inline;">
                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus"
                                            onclick="return confirm('Yakin hapus periode <?= htmlspecialchars($p['nama']) ?>?');">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($periodes)): ?>
                    <tr><td colspan="7" style="text-align:center;">Tidak ada data periode.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
