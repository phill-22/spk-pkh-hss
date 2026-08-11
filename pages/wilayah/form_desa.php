<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();
$auth->checkAccess(['admin']);

$db = Database::getInstance();
$id = $_GET['id'] ?? null;
$isEdit = !empty($id);

$data = ['kecamatan_id' => '', 'nama' => ''];
if ($isEdit) {
    $data = $db->query("SELECT * FROM wilayah_desa WHERE id = ?", [$id])->fetch();
    if (!$data) redirect('pages/wilayah/index.php');
}

$kecamatanList = $db->query("SELECT * FROM wilayah_kecamatan ORDER BY nama ASC")->fetchAll();

$page_title = $isEdit ? 'Edit Desa' : 'Tambah Desa';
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
            <input type="hidden" name="type" value="desa">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= $id ?>">
            <?php endif; ?>

            <div class="form-group">
                <label>Kecamatan <span class="required">*</span></label>
                <select name="kecamatan_id" class="form-control" required>
                    <option value="">-- Pilih Kecamatan --</option>
                    <?php foreach ($kecamatanList as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= ($data['kecamatan_id'] == $k['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($k['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Nama Desa <span class="required">*</span></label>
                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($data['nama']) ?>" required>
            </div>

            <div class="form-actions" style="margin-top: 20px;">
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
