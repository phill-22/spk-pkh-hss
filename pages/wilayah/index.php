<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();
$auth->checkAccess(['admin']); // Hanya admin

$db = Database::getInstance();

$page_title = 'Manajemen Wilayah';
require_once __DIR__ . '/../../includes/header.php';

// Ambil data kecamatan
$kecamatanList = $db->query("SELECT * FROM wilayah_kecamatan ORDER BY nama ASC")->fetchAll();
// Ambil data desa
$desaList = $db->query("SELECT d.*, k.nama as kecamatan_nama FROM wilayah_desa d JOIN wilayah_kecamatan k ON d.kecamatan_id = k.id ORDER BY k.nama ASC, d.nama ASC")->fetchAll();
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-map-marked-alt"></i> Manajemen Wilayah</h2>
        <p class="page-subtitle">Kelola data kecamatan dan desa</p>
    </div>
    <div class="page-actions">
        <a href="form_kecamatan.php" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Kecamatan</a>
        <a href="form_desa.php" class="btn btn-info"><i class="fas fa-plus"></i> Tambah Desa</a>
    </div>
</div>

<?php if (isset($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?= $_SESSION['flash_success'] ?></div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>
<?php if (isset($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger"><?= $_SESSION['flash_error'] ?></div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<div style="display: flex; flex-wrap: wrap; gap: 20px; width: 100%;">
    <div style="flex: 1 1 min(100%, 450px);">
        <div class="card" style="height: 100%;">
            <div class="card-header">
                <h3>Daftar Kecamatan</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead>
                            <tr>
                                <th width="10%">No</th>
                                <th>Nama Kecamatan</th>
                                <th width="20%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kecamatanList as $i => $k): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($k['nama']) ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="form_kecamatan.php?id=<?= $k['id'] ?>" class="btn btn-sm btn-warning" title="Edit"><i class="fas fa-edit"></i></a>
                                        <a href="delete.php?type=kecamatan&id=<?= $k['id'] ?>" class="btn btn-sm btn-danger btn-delete" title="Hapus"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div style="flex: 1 1 min(100%, 450px);">
        <div class="card" style="height: 100%;">
            <div class="card-header">
                <h3>Daftar Desa</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead>
                            <tr>
                                <th width="10%">No</th>
                                <th>Kecamatan</th>
                                <th>Nama Desa</th>
                                <th width="20%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($desaList as $i => $d): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($d['kecamatan_nama']) ?></td>
                                <td><?= htmlspecialchars($d['nama']) ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="form_desa.php?id=<?= $d['id'] ?>" class="btn btn-sm btn-warning" title="Edit"><i class="fas fa-edit"></i></a>
                                        <a href="delete.php?type=desa&id=<?= $d['id'] ?>" class="btn btn-sm btn-danger btn-delete" title="Hapus"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
