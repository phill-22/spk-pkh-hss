<?php
// pages/evaluasi/input_manual.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas']);

require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/Evaluasi.php';

$periodeModel = new Periode();
$evalModel = new Evaluasi();

$activePeriodes = $periodeModel->getActive();
$selectedPeriodeId = $_GET['periode_id'] ?? ($activePeriodes[0]['id'] ?? null);

$alternatifList = [];
if ($selectedPeriodeId) {
    $alternatifList = $evalModel->getAlternatifForPeriode($selectedPeriodeId);
}

// Save Handle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_manual'])) {
    $data_to_save = [];
    foreach ($_POST['ranking'] as $altId => $rank) {
        $status = $_POST['status'][$altId] ?? 'tidak_layak';
        $rankVal = empty($rank) ? 9999 : (int)$rank;
        $data_to_save[] = [
            'alternatif_id' => $altId,
            'ranking' => $rankVal,
            'status' => $status
        ];
    }
    
    // Clear and Save Bulk
    $evalModel->clearDataManual($selectedPeriodeId);
    $evalModel->saveBulkManual($selectedPeriodeId, $data_to_save);
    
    // Clear old evaluation results as data changed
    $db = Database::getInstance();
    $db->query("DELETE FROM evaluasi WHERE periode_id = ?", [$selectedPeriodeId]);

    $periodeInfo = $periodeModel->getById($selectedPeriodeId);
    $periodeNama = $periodeInfo ? 'Periode ' . $periodeInfo['nama'] : "Periode ID $selectedPeriodeId";
    $auth->logActivity($_SESSION['user_id'], 'INPUT_MANUAL', "Menginput data keputusan manual Dinsos untuk $periodeNama");
    
    header("Location: input_manual.php?periode_id=$selectedPeriodeId&msg=saved");
    exit;
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-edit"></i> Input Keputusan Manual Dinsos</h2>
        <p class="page-subtitle">Masukkan ranking & status kelayakan aktual berdasarkan keputusan rapat pleno/pakar Dinsos</p>
    </div>
    <div class="page-actions">
        <a href="index.php?periode_id=<?= $selectedPeriodeId ?>" class="btn btn-outline-secondary" style="background:#fff;border:1px solid #ccc;color:#333;">
            <i class="fas fa-arrow-left"></i> Kembali ke Dashboard Evaluasi
        </a>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Data Keputusan Manual berhasil disimpan. Evaluasi akurasi sistem telah di-reset, silakan hitung ulang di Dashboard Evaluasi.</div>
<?php endif; ?>

<!-- Filter Periode -->
<div class="card mb-4">
    <div class="card-body" style="padding: 15px 25px;">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label><i class="fas fa-calendar-alt"></i> Pilih Periode:</label>
                <select name="periode_id" class="form-control form-control-sm" onchange="this.form.submit()">
                    <?php if (empty($activePeriodes)): ?>
                        <option value="">-- Tidak ada periode aktif --</option>
                    <?php else: ?>
                        <?php foreach ($activePeriodes as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $selectedPeriodeId == $p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedPeriodeId): ?>
    <?php if (empty($alternatifList)): ?>
        <div class="alert alert-warning"><i class="fas fa-info-circle"></i> Belum ada data alternatif calon penerima pada periode ini.</div>
    <?php else: ?>
        
        <form method="POST">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Form Input Ground Truth (Data Manual)</h3>
                    <button type="submit" name="save_manual" class="btn btn-success btn-sm">
                        <i class="fas fa-save"></i> Simpan Data Manual
                    </button>
                </div>
                <div class="card-body">
                    <?php 
                    $hasAkhirRanking = false;
                    foreach ($alternatifList as $alt) {
                        if ($alt['ranking_akhir'] !== null) {
                            $hasAkhirRanking = true;
                            break;
                        }
                    }
                    ?>
                    
                    <?php if (!$hasAkhirRanking): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i> <strong>Peringatan!</strong> Anda belum mengintegrasikan hasil perhitungan untuk periode ini. 
                            Disarankan untuk masuk ke menu <strong>Perbandingan (SAW vs VIKOR)</strong> dan klik <strong>Simpan Hasil Integrasi</strong> terlebih dahulu agar sistem menampilkan urutan *ranking* rekomendasi (Borda) otomatis, sehingga Anda cukup menyesuaikan sisanya.
                        </div>
                    <?php endif; ?>

                    <div class="alert alert-info-custom" style="padding: 10px 15px; font-size: 13px; margin-bottom: 20px;">
                        <i class="fas fa-info-circle"></i> <strong>Instruksi:</strong> Di bawah ini adalah daftar calon penerima yang <strong>telah diurutkan berdasarkan hasil integrasi sistem (Borda SAW & VIKOR)</strong>. <br>
                        Anda cukup meninjau ulang dan <strong>menentukan mana yang Layak dan Tidak Layak</strong>. Jika ada urutan *ranking* dari sistem yang menurut instansi kurang tepat, Anda bebas mengganti angka *ranking*-nya di kolom Ranking Manual.
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead style="background: var(--bg-main);">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th>NIK</th>
                                    <th>Nama Kepala Keluarga</th>
                                    <th style="width: 150px; text-align: center; background: #ECFDF5;">Ranking Manual<br><small style="font-weight: normal;">(Default: Rank Sistem)</small></th>
                                    <th style="width: 200px; text-align: center; background: #ECFDF5;">Status Kelayakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no=1; foreach ($alternatifList as $alt): 
                                    // Default ke ranking manual jika ada, jika tidak pakai ranking akhir (borda)
                                    $defaultRank = $alt['ranking_manual'] !== null ? $alt['ranking_manual'] : ($alt['ranking_akhir'] ?? $alt['ranking_saw']);
                                ?>
                                <tr>
                                    <td style="text-align: center;"><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($alt['nik']) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($alt['nama_kk']) ?></strong>
                                        <?php if ($alt['ranking_akhir']): ?>
                                            <div style="font-size: 11px; color: var(--text-muted);">Rank Integrasi (Borda): <?= $alt['ranking_akhir'] ?></div>
                                        <?php elseif ($alt['ranking_saw']): ?>
                                            <div style="font-size: 11px; color: var(--text-muted);">Rank SAW: <?= $alt['ranking_saw'] ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center; padding: 10px;">
                                        <input type="number" 
                                               name="ranking[<?= $alt['id'] ?>]" 
                                               value="<?= htmlspecialchars((string)$defaultRank) ?>" 
                                               class="form-control" 
                                               style="text-align: center; font-weight: bold; width: 100px; margin: 0 auto;"
                                               min="1"
                                               required>
                                    </td>
                                    <td style="text-align: center; padding: 10px;">
                                        <select name="status[<?= $alt['id'] ?>]" class="form-control" style="width: 160px; margin: 0 auto;">
                                            <option value="layak" <?= $alt['status_penerima'] === 'layak' ? 'selected' : '' ?>>✅ Layak Menerima</option>
                                            <option value="tidak_layak" <?= $alt['status_penerima'] === 'tidak_layak' ? 'selected' : '' ?>>❌ Tidak Layak</option>
                                        </select>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer" style="padding: 15px 25px; border-top: 1px solid var(--border); background: #F9FAFB; text-align: right;">
                    <button type="submit" name="save_manual" class="btn btn-success">
                        <i class="fas fa-save"></i> Simpan Data Manual
                    </button>
                </div>
            </div>
        </form>

    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
