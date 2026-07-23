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
    'no_hp' => '',
    'wilayah' => ''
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
    
    // Check if already verified by pimpinan
    if (in_array($data['verifikasi_status'] ?? '', ['disetujui', 'ditolak'])) {
        header("Location: index.php?error=" . urlencode("Data ini tidak dapat diedit karena sudah diverifikasi oleh Pimpinan."));
        exit;
    }
}

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputData = [
        'periode_id' => $_POST['periode_id'] ?? '',
        'nik' => trim($_POST['nik'] ?? ''),
        'nama_kk' => trim($_POST['nama_kk'] ?? ''),
        'alamat' => trim($_POST['alamat'] ?? ''),
        'no_hp' => trim($_POST['no_hp'] ?? ''),
        'wilayah' => trim($_POST['wilayah'] ?? ''),
        'desa' => trim($_POST['desa'] ?? '')
    ];

    // Validation
    if (empty($inputData['periode_id']) || empty($inputData['nik']) || empty($inputData['nama_kk']) || empty($inputData['alamat'])) {
        $error = 'Periode, NIK, Nama KK, dan Alamat wajib diisi.';
    } elseif ($alternatifModel->isNikExists($inputData['nik'], $inputData['periode_id'], $isEdit ? $_GET['id'] : null)) {
        $error = "NIK {$inputData['nik']} sudah pernah terdaftar di sistem (pada periode ini atau sebelumnya)!";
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

<div>
    <!-- Static Info Panel -->
    <div class="alert alert-info" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid var(--primary); color: #334155; padding: 15px 20px; border-radius: 6px; margin-bottom: 20px;">
        <h4 style="font-size: 16px; font-weight: 600; color: #1e293b; margin-bottom: 10px;"><i class="fas fa-info-circle text-primary"></i> Panduan Pengisian</h4>
        <div style="font-size: 13px; color: #475569; line-height: 1.6;">
            <p style="margin-bottom: 8px;">Pastikan Anda memasukkan data sesuai dengan dokumen resmi (KTP / KK) calon penerima bantuan.</p>
            <ul style="padding-left: 20px; margin-bottom: 10px;">
                <li><strong>NIK:</strong> Harus tepat 16 digit angka.</li>
                <li><strong>Periode:</strong> Pilih periode pendaftaran warga tersebut. Tidak dapat diubah setelah disimpan.</li>
                <li><strong>Wilayah:</strong> Pilih lokasi asal/domisili warga (berdasarkan Kecamatan di HSS).</li>
            </ul>
            <div style="background: #fff; padding: 8px 12px; border-radius: 4px; border: 1px solid #e2e8f0; display: inline-block;">
                <i class="fas fa-edit text-primary"></i> <strong>Catatan:</strong> Nilai kriteria (kondisi rumah dll) diinput terpisah pada menu <i>Input Nilai Alternatif</i>.
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header" style="background: white; border-bottom: 1px solid #e2e8f0; padding: 20px 25px;">
            <h3 class="card-title" style="margin: 0; font-size: 18px; color: #0f172a;"><i class="fas fa-file-alt text-primary"></i> Formulir Calon Penerima</h3>
        </div>
        <div class="card-body" style="padding: 25px;">
            <?php if ($error): ?>
                <div class="alert alert-danger" style="border-left: 4px solid #ef4444;"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <h5 style="color: #475569; font-size: 15px; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">1. Informasi Pendaftaran</h5>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Periode Penilaian <span class="required" style="color:red;">*</span></label>
                    <select id="periode_id" name="periode_id" class="form-control" style="background: #f8fafc;" required <?= $isEdit ? 'disabled' : '' ?>>
                        <option value="">-- Pilih Periode Aktif --</option>
                        <?php foreach ($activePeriodes as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $data['periode_id'] == $p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="periode_id" value="<?= $data['periode_id'] ?>">
                        <small style="color: #64748b; font-size: 12px; margin-top: 5px; display: block;">Periode terkunci (tidak dapat diubah).</small>
                    <?php endif; ?>
                </div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Kecamatan (Wilayah) <span class="required" style="color:red;">*</span></label>
                    <select name="wilayah" id="wilayah" class="form-control" style="background: #f8fafc;" required>
                        <option value="">-- Pilih Kecamatan --</option>
                        <?php
                        $db = Database::getInstance();
                        if ($role == 'petugas') {
                            $kecamatans = [['nama' => $_SESSION['wilayah']]];
                        } else {
                            $kecamatans = $db->query("SELECT nama FROM wilayah_kecamatan ORDER BY nama ASC")->fetchAll();
                        }
                        
                        foreach ($kecamatans as $kec):
                            $selected = ($data['wilayah'] == $kec['nama']) ? 'selected' : '';
                            echo "<option value=\"{$kec['nama']}\" $selected>{$kec['nama']}</option>";
                        endforeach;
                        ?>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Desa / Kelurahan <span class="required" style="color:red;">*</span></label>
                    <select name="desa" id="desa" class="form-control" style="background: #f8fafc;" required>
                        <option value="">-- Pilih Desa --</option>
                        <!-- Akan diisi melalui AJAX -->
                    </select>
                </div>

                <h5 style="color: #475569; font-size: 15px; margin-top: 30px; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">2. Biodata Kepala Keluarga</h5>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">NIK <span class="required" style="color:red;">*</span></label>
                    <input type="text" id="nik" name="nik" class="form-control" required
                           maxlength="16" pattern="\d{16}" title="NIK harus 16 digit angka"
                           placeholder="16 Digit NIK"
                           value="<?= htmlspecialchars($data['nik'] ?? '') ?>">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Nama Lengkap <span class="required" style="color:red;">*</span></label>
                    <input type="text" id="nama_kk" name="nama_kk" class="form-control" required
                           placeholder="Sesuai KTP/KK"
                           value="<?= htmlspecialchars($data['nama_kk'] ?? '') ?>">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">No. HP / Telepon</label>
                    <input type="text" id="no_hp" name="no_hp" class="form-control"
                           placeholder="08xxxxxxxxxx"
                           value="<?= htmlspecialchars($data['no_hp'] ?? '') ?>">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Alamat Lengkap <span class="required" style="color:red;">*</span></label>
                    <textarea id="alamat" name="alamat" class="form-control" rows="3" required
                              placeholder="Nama Jalan, RT/RW, Desa/Kelurahan..."><?= htmlspecialchars($data['alamat'] ?? '') ?></textarea>
                </div>

                <div style="margin-top: 30px; display: flex; gap: 10px; border-top: 1px solid #e2e8f0; padding-top: 20px;">
                    <button type="submit" class="btn btn-primary" style="padding: 10px 25px;"><i class="fas fa-save"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Data' ?></button>
                    <a href="index.php" class="btn btn-secondary" style="padding: 10px 25px;">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const wilayahSelect = document.getElementById('wilayah');
    const desaSelect = document.getElementById('desa');
    const currentDesa = '<?= htmlspecialchars($data['desa'] ?? '') ?>';

    function loadDesa(kecamatan, selectedDesa = '') {
        desaSelect.innerHTML = '<option value="">-- Loading... --</option>';
        fetch('../../api/get_desa.php?kecamatan=' + encodeURIComponent(kecamatan))
            .then(response => response.json())
            .then(data => {
                desaSelect.innerHTML = '<option value="">-- Pilih Desa --</option>';
                data.forEach(item => {
                    const isSelected = (item.nama === selectedDesa) ? 'selected' : '';
                    desaSelect.innerHTML += `<option value="${item.nama}" ${isSelected}>${item.nama}</option>`;
                });
            })
            .catch(error => {
                console.error('Error:', error);
                desaSelect.innerHTML = '<option value="">-- Gagal memuat data --</option>';
            });
    }

    if (wilayahSelect.value) {
        loadDesa(wilayahSelect.value, currentDesa);
    }

    wilayahSelect.addEventListener('change', function() {
        if (this.value) {
            loadDesa(this.value);
        } else {
            desaSelect.innerHTML = '<option value="">-- Pilih Desa --</option>';
        }
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
