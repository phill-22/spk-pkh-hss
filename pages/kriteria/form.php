<?php
// pages/kriteria/form.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas']);

require_once __DIR__ . '/../../classes/Kriteria.php';

$kriteriaModel = new Kriteria();
$error = '';
// Block if Arsip
$isReadOnly = ($role === 'pimpinan' || $isArsip);
if ($isReadOnly) {
    die("Akses ditolak. Periode ini berstatus arsip atau Anda tidak memiliki akses.");
}

$isEdit = false;
$data = [
    'kode' => '',
    'nama' => '',
    'tipe' => '',
    'bobot' => '',
    'tipe_input' => 'angka',
    'keterangan' => ''
];

// Edit mode
if (isset($_GET['id'])) {
    $isEdit = true;
    $data = $kriteriaModel->getById($_GET['id']);
    if (!$data || $data['periode_id'] != $globalPeriodeId) {
        die("Kriteria tidak ditemukan atau tidak sesuai dengan periode aktif.");
    }
}

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputData = [
        'kode' => trim($_POST['kode'] ?? ''),
        'nama' => trim($_POST['nama'] ?? ''),
        'tipe' => $_POST['tipe'] ?? '',
        'bobot' => isset($_POST['bobot_persen']) ? ((float)$_POST['bobot_persen'] / 100) : 0,
        'tipe_input' => $_POST['tipe_input'] ?? 'angka',
        'keterangan' => trim($_POST['keterangan'] ?? '')
    ];

    // Validation
    if (empty($inputData['kode']) || empty($inputData['nama']) || empty($inputData['tipe']) || empty($inputData['bobot'])) {
        $error = 'Kode, Nama, Tipe, dan Bobot wajib diisi.';
    } elseif ($kriteriaModel->isKodeExists($globalPeriodeId, $inputData['kode'], $isEdit ? $_GET['id'] : null)) {
        $error = 'Kode kriteria sudah digunakan pada periode ini!';
    } else {
        if ($isEdit) {
            $kriteriaModel->update($_GET['id'], $inputData);
            $auth->logActivity($_SESSION['user_id'], 'Perbarui Kriteria', "Memperbarui data kriteria: {$inputData['nama']} ({$inputData['kode']})");
            header("Location: index.php?msg=updated");
        } else {
            $newId = $kriteriaModel->create($globalPeriodeId, $inputData);
            $auth->logActivity($_SESSION['user_id'], 'Tambah Kriteria', "Menambahkan kriteria baru: {$inputData['nama']} ({$inputData['kode']})");
            header("Location: index.php?msg=created");
        }
        exit;
    }

    // Keep form data on error
    $data = array_merge($data, $inputData);
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-<?= $isEdit ? 'edit' : 'plus-circle' ?>"></i> <?= $isEdit ? 'Edit' : 'Tambah' ?> Kriteria</h2>
        <p class="page-subtitle"><?= $isEdit ? 'Perbarui data kriteria penilaian' : 'Tambahkan kriteria baru untuk penilaian' ?></p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><?= $isEdit ? 'Edit' : 'Form Tambah' ?> Kriteria</h3>
        <a href="index.php" class="btn btn-sm btn-primary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-row">
                <div class="form-group" style="flex: 0 0 30%;">
                    <label for="kode">Kode Kriteria <span class="required">*</span></label>
                    <input type="text" id="kode" name="kode" class="form-control" required 
                           maxlength="10" placeholder="C1, C2, ..."
                           value="<?= htmlspecialchars($data['kode']) ?>"
                           style="text-transform: uppercase;">
                    <small class="form-hint">Maks 10 karakter, harus unik</small>
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="nama">Nama Kriteria <span class="required">*</span></label>
                    <input type="text" id="nama" name="nama" class="form-control" required 
                           placeholder="Contoh: Penghasilan Bulanan"
                           value="<?= htmlspecialchars($data['nama']) ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="tipe">Tipe Kriteria <span class="required">*</span></label>
                    <select id="tipe" name="tipe" class="form-control" required>
                        <option value="">-- Pilih Tipe --</option>
                        <option value="benefit" <?= $data['tipe'] === 'benefit' ? 'selected' : '' ?>>↑ Benefit (semakin besar semakin baik)</option>
                        <option value="cost" <?= $data['tipe'] === 'cost' ? 'selected' : '' ?>>↓ Cost (semakin kecil semakin baik)</option>
                    </select>
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="bobot_persen">Bobot Kriteria (%) <span class="required">*</span></label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <input type="number" step="0.01" min="0" max="100" id="bobot_persen" name="bobot_persen" class="form-control" required 
                               placeholder="Contoh: 25"
                               value="<?= isset($data['bobot']) && $data['bobot'] !== '' ? htmlspecialchars((float)$data['bobot'] * 100) : '' ?>" style="flex: 1;">
                        <span style="font-weight: bold; font-size: 16px; color: #475569;">%</span>
                    </div>
                    <small class="form-hint">Masukkan nilai persen (contoh: 25 untuk 25%)</small>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="tipe_input">Tipe Input Petugas</label>
                    <select id="tipe_input" name="tipe_input" class="form-control">
                        <option value="angka" <?= $data['tipe_input'] === 'angka' ? 'selected' : '' ?>>🔢 Angka / Numerik</option>
                        <option value="teks" <?= $data['tipe_input'] === 'teks' ? 'selected' : '' ?>>🔤 Teks Bebas</option>
                        <option value="rupiah" <?= $data['tipe_input'] === 'rupiah' ? 'selected' : '' ?>>💵 Mata Uang Rupiah</option>
                    </select>
                    <small class="form-hint">Format form input nilai untuk petugas</small>
                </div>
            </div>

            <div class="form-group">
                <label for="keterangan">Keterangan</label>
                <textarea id="keterangan" name="keterangan" class="form-control" rows="3"
                          placeholder="Deskripsi atau catatan tentang kriteria ini..."><?= htmlspecialchars((string)($data['keterangan'] ?? '')) ?></textarea>
            </div>



            <div class="form-actions">
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Kriteria' ?></button>
                <a href="index.php" class="btn btn-secondary"><i class="fas fa-times"></i> Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
