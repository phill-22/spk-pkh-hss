<?php
// pages/alternatif/form.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas']);

require_once __DIR__ . '/../../classes/Alternatif.php';
require_once __DIR__ . '/../../classes/Periode.php';

$alternatifModel = new Alternatif();
$periodeModel = new Periode();
$error = '';
$isEdit = false;
$data = [
    'periode_id' => '',
    'nik' => '',
    'nama_kk' => '',
    'alamat' => '',
    'no_hp' => ''
];

// Active periodes for select
$activePeriodes = $periodeModel->getActive();

// Edit mode
if (isset($_GET['id'])) {
    $isEdit = true;
    $data = $alternatifModel->getById($_GET['id']);
    if (!$data) {
        die("Data alternatif tidak ditemukan.");
    }
}

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputData = [
        'periode_id' => $_POST['periode_id'] ?? '',
        'nik' => trim($_POST['nik'] ?? ''),
        'nama_kk' => trim($_POST['nama_kk'] ?? ''),
        'alamat' => trim($_POST['alamat'] ?? ''),
        'no_hp' => trim($_POST['no_hp'] ?? '')
    ];

    // Validation
    if (empty($inputData['periode_id']) || empty($inputData['nik']) || empty($inputData['nama_kk']) || empty($inputData['alamat'])) {
        $error = 'Periode, NIK, Nama KK, dan Alamat wajib diisi.';
    } elseif ($alternatifModel->isNikExists($inputData['nik'], $inputData['periode_id'], $isEdit ? $_GET['id'] : null)) {
        $error = "NIK {$inputData['nik']} sudah terdaftar pada periode ini!";
    } else {
        if ($isEdit) {
            $alternatifModel->update($_GET['id'], $inputData);
            $auth->logActivity($_SESSION['user_id'], 'Perbarui Alternatif', "Memperbarui data alternatif: $nama ($nik)");
            header("Location: index.php?msg=updated");
        } else {
            $newId = $alternatifModel->create($inputData);
            $auth->logActivity($_SESSION['user_id'], 'Tambah Alternatif', "Menambahkan data alternatif baru: $nama ($nik)");
            header("Location: index.php?msg=created");
        }
        exit;
    }

    $data = array_merge($data, $inputData);
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-<?= $isEdit ? 'edit' : 'user-plus' ?>"></i> <?= $isEdit ? 'Edit' : 'Tambah' ?> Data Calon Penerima</h2>
        <p class="page-subtitle"><?= $isEdit ? 'Perbarui informasi calon penerima PKH' : 'Masukkan data identitas calon penerima PKH (Input Manual)' ?></p>
    </div>
</div>

<div class="card" style="max-width: 700px;">
    <div class="card-header">
        <h3 class="card-title">Form Data Calon Penerima</h3>
        <a href="index.php" class="btn btn-sm btn-primary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label for="periode_id">Periode Penilaian <span class="required">*</span></label>
                <select id="periode_id" name="periode_id" class="form-control" required <?= $isEdit ? 'disabled' : '' ?>>
                    <option value="">-- Pilih Periode Aktif --</option>
                    <?php foreach ($activePeriodes as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= $data['periode_id'] == $p['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($isEdit): ?>
                    <input type="hidden" name="periode_id" value="<?= $data['periode_id'] ?>">
                    <small class="form-hint">Periode tidak dapat diubah setelah data dibuat.</small>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="nik">NIK <span class="required">*</span></label>
                    <input type="text" id="nik" name="nik" class="form-control" required
                           maxlength="16" pattern="\d{16}" title="NIK harus 16 digit angka"
                           placeholder="16 Digit NIK"
                           value="<?= htmlspecialchars($data['nik']) ?>">
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="nama_kk">Nama Kepala Keluarga <span class="required">*</span></label>
                    <input type="text" id="nama_kk" name="nama_kk" class="form-control" required
                           placeholder="Sesuai KTP/KK"
                           value="<?= htmlspecialchars($data['nama_kk']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="alamat">Alamat Lengkap <span class="required">*</span></label>
                <textarea id="alamat" name="alamat" class="form-control" rows="3" required
                          placeholder="Nama Jalan, RT/RW, Desa/Kelurahan, Kecamatan..."><?= htmlspecialchars($data['alamat']) ?></textarea>
            </div>

            <div class="form-group" style="max-width: 50%;">
                <label for="no_hp">Nomor HP/Telepon</label>
                <input type="text" id="no_hp" name="no_hp" class="form-control"
                       placeholder="08xxxxxxxxxx (Opsional)"
                       value="<?= htmlspecialchars($data['no_hp']) ?>">
            </div>

            <div class="alert alert-info-custom" style="margin-top: 20px;">
                <i class="fas fa-info-circle"></i>
                <span>Sistem Computer Vision dinonaktifkan. Pengisian skor untuk kondisi rumah, dinding, dan lantai akan dilakukan secara manual di menu "Input Nilai Alternatif".</span>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Data' ?></button>
                <a href="index.php" class="btn btn-secondary"><i class="fas fa-times"></i> Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
