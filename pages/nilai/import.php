<?php
// pages/nilai/import.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas']);

require_once __DIR__ . '/../../classes/NilaiAlternatif.php';
require_once __DIR__ . '/../../classes/Periode.php';

$nilaiModel = new NilaiAlternatif();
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
            $wilayahFilter = null;
            if (isset($_SESSION['role']) && $_SESSION['role'] === 'petugas') {
                $wilayahFilter = $_SESSION['wilayah'] ?? null;
            }

            $result = $nilaiModel->importCSV($fileTmp, $periodeId, $wilayahFilter);
            $auth->logActivity($_SESSION['user_id'], 'Import Nilai Alternatif', "Mengimpor nilai dari {$result['success']} data alternatif via CSV");
            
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

// Get active criteria for instructions
$db = Database::getInstance();
$rawKriteria = $db->query("SELECT kode, nama FROM kriteria WHERE status = 'aktif' ORDER BY ranking ASC")->fetchAll();

$kriteria = [];
$seenCodes = [];
foreach ($rawKriteria as $k) {
    if (!in_array($k['kode'], $seenCodes)) {
        $seenCodes[] = $k['kode'];
        $kriteria[] = $k;
    }
}
?>


<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-file-excel"></i> Import Nilai Alternatif</h2>
        <p class="page-subtitle">Upload file CSV untuk mengisi banyak nilai kriteria sekaligus</p>
    </div>
</div>

<div style="display: flex; flex-wrap: wrap; gap: 20px; width: 100%;">
    <div style="flex: 1 1 min(100%, 500px);">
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
                        Berhasil diimport (ada nilai yang masuk): <?= $result['success'] ?> baris.<br>
                        Dilewati (tidak ada yang berhasil): <?= $result['skipped'] ?> baris.<br>
                        Peringatan/Error: <?= count($result['errors']) ?>.<br><br>
                        <ul style="margin:0; padding-left:20px; font-size:12px; max-height: 200px; overflow-y: auto;">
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
                        <input type="file" id="file_csv" name="file_csv" class="form-control" accept=".csv" required style="padding: 9px 12px; height: auto;">
                        <small class="form-hint">Format header CSV harus sesuai dengan nama atau kode kriteria.</small>
                    </div>

                    <div class="form-actions" style="margin-top: 25px;">
                        <button type="submit" class="btn btn-warning" style="width: 100%;"><i class="fas fa-upload"></i> Proses Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div style="flex: 1 1 min(100%, 500px);">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-info-circle"></i> Petunjuk Import CSV</h3>
            </div>
            <div class="card-body">
                <p>Gunakan file spreadsheet (Excel) dan simpan sebagai <strong>CSV (Comma Delimited)</strong>.</p>
                <p>Kolom yang <strong>WAJIB</strong> ada di baris pertama (Header):</p>
                <ul style="line-height: 1.8;">
                    <li><code>nik</code> (16 digit angka NIK yang sudah ada di data calon penerima periode ini)</li>
                </ul>
                <p style="margin-top: 15px;">Kolom Kriteria yang dapat diinput (gunakan salah satu: Kode atau Nama):</p>
                <ul style="line-height: 1.8;">
                    <?php foreach ($kriteria as $k): ?>
                    <li><code><?= htmlspecialchars($k['kode']) ?></code> ATAU <code><?= htmlspecialchars($k['nama']) ?></code></li>
                    <?php endforeach; ?>
                </ul>
                
                <p style="margin-top: 20px; font-weight: 600;">Contoh Format File:</p>
                <div style="background: #F8FAFC; padding: 15px; border: 1px solid var(--border); border-radius: 6px; overflow-x: auto; font-family: monospace; font-size: 13px; white-space: pre-wrap; line-height: 1.6;">
nik,<?= implode(',', array_column($kriteria, 'kode')) ?> 
6306012345678901,Sangat Layak,1000000,2,Listrik 450W
6306012345678902,Tidak Layak,500000,4,Tidak Ada Listrik
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
