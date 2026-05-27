<?php
// pages/alternatif/import.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas']);

require_once __DIR__ . '/../../classes/Alternatif.php';
require_once __DIR__ . '/../../classes/Periode.php';

$alternatifModel = new Alternatif();
$periodeModel = new Periode();

$activePeriodes = $periodeModel->getActive();
$error = '';
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_csv'])) {
    $periodeId = $_POST['periode_id'] ?? '';
    
    if (empty($periodeId)) {
        $error = "Pilih periode penilaian terlebih dahulu.";
    } elseif ($_FILES['file_csv']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['file_csv']['tmp_name'];
        $fileType = mime_content_type($fileTmp);
        $fileExt = strtolower(pathinfo($_FILES['file_csv']['name'], PATHINFO_EXTENSION));
        
        if ($fileExt === 'csv' || strpos($fileType, 'csv') !== false || strpos($fileType, 'text') !== false) {
            $result = $alternatifModel->importCSV($fileTmp, $periodeId);
            $auth->logActivity($_SESSION['user_id'], 'IMPORT_CSV', "Import {$result['success']} data alternatif via CSV ke Periode $periodeId");
            
            if (empty($result['errors'])) {
                header("Location: index.php?msg=imported&count={$result['success']}&skipped={$result['skipped']}");
                exit;
            }
        } else {
            $error = "File yang diupload bukan file CSV yang valid.";
        }
    } else {
        $error = "Terjadi kesalahan saat mengunggah file.";
    }
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-file-csv"></i> Import Data Calon Penerima</h2>
        <p class="page-subtitle">Upload file CSV untuk menambahkan banyak data sekaligus</p>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Form Import CSV</h3>
                <a href="index.php" class="btn btn-sm btn-primary"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                <?php endif; ?>

                <?php if ($result && !empty($result['errors'])): ?>
                    <div class="alert alert-warning">
                        <strong><i class="fas fa-info-circle"></i> Import selesai dengan beberapa peringatan:</strong><br>
                        Berhasil diimport: <?= $result['success'] ?> baris.<br>
                        Dilewati (duplikat): <?= $result['skipped'] ?> baris.<br>
                        Gagal: <?= count($result['errors']) ?> baris.<br><br>
                        <ul style="margin:0; padding-left:20px; font-size:12px;">
                            <?php foreach ($result['errors'] as $err): ?>
                                <li><?= htmlspecialchars($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="periode_id">Pilih Periode <span class="required">*</span></label>
                        <select id="periode_id" name="periode_id" class="form-control" required>
                            <option value="">-- Pilih Periode Aktif --</option>
                            <?php foreach ($activePeriodes as $p): ?>
                                <option value="<?= $p['id'] ?>">
                                    <?= htmlspecialchars($p['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="file_csv">File CSV <span class="required">*</span></label>
                        <input type="file" id="file_csv" name="file_csv" class="form-control" accept=".csv" required style="padding: 9px 12px;">
                        <small class="form-hint">Maksimal ukuran file disesuaikan dengan konfigurasi server (biasanya 2MB).</small>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-warning"><i class="fas fa-upload"></i> Proses Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-info-circle"></i> Petunjuk Import CSV</h3>
            </div>
            <div class="card-body">
                <p>Gunakan file spreadsheet (Excel) dan simpan sebagai <strong>CSV (Comma Delimited)</strong>.</p>
                <p>Kolom wajib ada di baris pertama (Header):</p>
                <ul>
                    <li><code>nik</code> (16 digit angka)</li>
                    <li><code>nama_kk</code> (Nama Kepala Keluarga)</li>
                    <li><code>alamat</code></li>
                    <li><code>no_hp</code> (Opsional)</li>
                </ul>
                
                <p style="margin-top: 15px; font-weight: 600;">Contoh Format File:</p>
                <div style="background: #F8FAFC; padding: 10px; border: 1px solid var(--border); border-radius: 4px; overflow-x: auto; font-family: monospace; font-size: 12px;">
                    nik,nama_kk,alamat,no_hp<br>
                    6306012345678901,Budi Santoso,"Jl. Mawar No. 12, Kandangan",081234567890<br>
                    6306012345678902,Ahmad,"Desa Wasah Hilir RT 02",<br>
                    6306012345678903,Siti Aminah,"Jl. Jend Sudirman",085298765432
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
