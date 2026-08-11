<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();
$auth->checkAccess(['admin']);

$db = Database::getInstance();
$id = $_GET['id'] ?? null;
$isEdit = !empty($id);

$data = ['nama' => ''];
if ($isEdit) {
    $data = $db->query("SELECT * FROM wilayah_kecamatan WHERE id = ?", [$id])->fetch();
    if (!$data) redirect('pages/wilayah/index.php');
}

$page_title = $isEdit ? 'Edit Kecamatan' : 'Tambah Kecamatan';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-<?= $isEdit ? 'edit' : 'plus' ?>"></i> <?= $page_title ?></h2>
    </div>
    <div class="page-actions">
        <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form action="save.php" method="POST">
            <input type="hidden" name="type" value="kecamatan">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= $id ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Nama Kecamatan <span class="required">*</span></label>
                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($data['nama']) ?>" required>
            </div>

            <div class="form-actions" style="margin-top: 20px;">
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
