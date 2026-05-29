<?php
// pages/periode/form.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas']);

require_once __DIR__ . '/../../classes/Periode.php';

$periodeModel = new Periode();
$error = '';
$isEdit = false;
$data = [
    'nama' => '',
    'bulan' => '',
    'tahun' => date('Y'),
    'status' => 'aktif'
];

// Edit mode
if (isset($_GET['id'])) {
    $isEdit = true;
    $data = $periodeModel->getById($_GET['id']);
    if (!$data) {
        die("Periode tidak ditemukan.");
    }
}

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputData = [
        'nama' => trim($_POST['nama'] ?? ''),
        'bulan' => (int) ($_POST['bulan'] ?? 0),
        'tahun' => (int) ($_POST['tahun'] ?? 0),
        'status' => $_POST['status'] ?? 'aktif'
    ];

    // Auto-generate nama if empty
    if (empty($inputData['nama']) && $inputData['bulan'] && $inputData['tahun']) {
        $inputData['nama'] = 'Periode ' . Periode::namaBulan($inputData['bulan']) . ' ' . $inputData['tahun'];
    }

    // Validation
    if (empty($inputData['nama']) || !$inputData['bulan'] || !$inputData['tahun']) {
        $error = 'Nama, Bulan, dan Tahun wajib diisi.';
    } elseif ($inputData['bulan'] < 1 || $inputData['bulan'] > 12) {
        $error = 'Bulan harus antara 1-12.';
    } elseif ($inputData['tahun'] < 2020 || $inputData['tahun'] > 2050) {
        $error = 'Tahun harus antara 2020-2050.';
    } elseif ($periodeModel->isDuplicate($inputData['bulan'], $inputData['tahun'], $isEdit ? $_GET['id'] : null)) {
        $error = 'Periode dengan bulan dan tahun ini sudah ada!';
    } else {
        if ($isEdit) {
            $periodeModel->update($_GET['id'], $inputData);
            $auth->logActivity($_SESSION['user_id'], 'Perbarui Periode', "Memperbarui data periode penilaian: $nama ($bulan/$tahun)");
            header("Location: index.php?msg=updated");
        } else {
            $newId = $periodeModel->create($inputData);
            $auth->logActivity($_SESSION['user_id'], 'Tambah Periode', "Menambahkan periode penilaian baru: $nama ($bulan/$tahun)");
            header("Location: index.php?msg=created");
        }
        exit;
    }

    $data = array_merge($data, $inputData);
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-<?= $isEdit ? 'edit' : 'plus-circle' ?>"></i> <?= $isEdit ? 'Edit' : 'Buat' ?> Periode</h2>
        <p class="page-subtitle"><?= $isEdit ? 'Perbarui data periode penilaian' : 'Buat periode baru untuk seleksi PKH' ?></p>
    </div>
</div>

<div class="card" style="max-width: 600px;">
    <div class="card-header">
        <h3 class="card-title"><?= $isEdit ? 'Edit' : 'Form Buat' ?> Periode</h3>
        <a href="index.php" class="btn btn-sm btn-primary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="bulan">Bulan <span class="required">*</span></label>
                    <select id="bulan" name="bulan" class="form-control" required onchange="autoName()">
                        <option value="">-- Pilih Bulan --</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $data['bulan'] == $m ? 'selected' : '' ?>>
                                <?= Periode::namaBulan($m) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="tahun">Tahun <span class="required">*</span></label>
                    <input type="number" id="tahun" name="tahun" class="form-control" required
                           min="2020" max="2050" value="<?= $data['tahun'] ?>" onchange="autoName()">
                </div>
            </div>

            <div class="form-group">
                <label for="nama">Nama Periode <span class="required">*</span></label>
                <input type="text" id="nama" name="nama" class="form-control" required
                       placeholder="Contoh: Periode Mei 2026"
                       value="<?= htmlspecialchars($data['nama']) ?>">
                <small class="form-hint">Nama otomatis terisi saat memilih bulan & tahun</small>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="aktif" <?= $data['status'] === 'aktif' ? 'selected' : '' ?>>🟢 Aktif</option>
                    <option value="selesai" <?= $data['status'] === 'selesai' ? 'selected' : '' ?>>✅ Selesai</option>
                    <option value="arsip" <?= $data['status'] === 'arsip' ? 'selected' : '' ?>>📦 Arsip</option>
                </select>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Buat Periode' ?></button>
                <a href="index.php" class="btn btn-secondary"><i class="fas fa-times"></i> Batal</a>
            </div>
        </form>
    </div>
</div>

<script>
const namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

function autoName() {
    const bulan = document.getElementById('bulan').value;
    const tahun = document.getElementById('tahun').value;
    const namaField = document.getElementById('nama');
    
    if (bulan && tahun) {
        namaField.value = 'Periode ' + namaBulan[bulan] + ' ' + tahun;
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
