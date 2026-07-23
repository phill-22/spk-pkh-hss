<?php
// pages/verifikasi/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'pimpinan']); // Admin might also view, but usually Pimpinan

require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/Verifikasi.php';

$periodeModel = new Periode();
$verifModel = new Verifikasi();

$activePeriodes = $periodeModel->getActive();
$selectedPeriodeId = $globalPeriodeId ?? null;
$filterStatus = $_GET['status'] ?? null;

// Handle set status (Single)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_status']) && $role === 'pimpinan' && !$isArsip) {
    $altId = $_POST['alternatif_id'];
    $status = $_POST['status'];
    $catatan = $_POST['catatan'];
    
    $verifModel->setStatus($selectedPeriodeId, $altId, $status, $catatan, $_SESSION['user_id']);
    
    // Get Alternatif name for log
    $db = Database::getInstance();
    $alt = $db->query("SELECT nama_kk FROM alternatif WHERE id = ?", [$altId])->fetch();
    $altName = $alt ? $alt['nama_kk'] : "ID $altId";
    
    $auth->logActivity($_SESSION['user_id'], 'Verifikasi', "Memverifikasi status kelayakan atas nama $altName menjadi $status");
    
    header("Location: index.php?periode_id=$selectedPeriodeId&status=$filterStatus&msg=updated");
    exit;
}

// Handle Bulk Approve Top-N
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_approve']) && $role === 'pimpinan' && !$isArsip) {
    $topN = (int)$_POST['top_n'];
    $count = $verifModel->bulkApprove($selectedPeriodeId, $topN, $_SESSION['user_id']);
    
    $auth->logActivity($_SESSION['user_id'], 'Verifikasi Massal', "Menyetujui $count calon penerima (Top-$topN) secara massal");
    
    header("Location: index.php?periode_id=$selectedPeriodeId&status=$filterStatus&msg=bulk_approved&count=$count");
    exit;
}

$listData = [];
$stats = null;
$rawValues = [];
if ($selectedPeriodeId) {
    $listData = $verifModel->getListForVerification($selectedPeriodeId, $filterStatus);
    $stats = $verifModel->getStats($selectedPeriodeId);
    
    // Fetch raw criteria values for these alternatives to display for Pimpinan
    $allAltIds = array_column($listData, 'alternatif_id');
    if (!empty($allAltIds)) {
        $db = Database::getInstance();
        $placeholders = str_repeat('?,', count($allAltIds) - 1) . '?';
        $nilaiList = $db->query("
            SELECT na.alternatif_id, k.nama as kriteria_nama, k.tipe_input, na.raw_data 
            FROM nilai_alternatif na 
            JOIN kriteria k ON na.kriteria_id = k.id 
            WHERE na.alternatif_id IN ($placeholders)
            ORDER BY k.ranking ASC
        ", $allAltIds)->fetchAll();
        
        foreach ($nilaiList as $n) {
            $val = $n['raw_data'];
            if ($n['tipe_input'] === 'rupiah' && is_numeric($val)) {
                $val = 'Rp ' . number_format((float)$val, 0, ',', '.');
            }
            $rawValues[$n['alternatif_id']][] = [
                'nama' => $n['kriteria_nama'],
                'nilai' => $val
            ];
        }
    }
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-check-double"></i> Verifikasi Kelayakan</h2>
        <p class="page-subtitle">Review rekomendasi sistem dan berikan persetujuan akhir penerima bantuan PKH</p>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php if ($_GET['msg'] === 'updated'): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Status kelayakan berhasil diperbarui.</div>
    <?php elseif ($_GET['msg'] === 'bulk_approved'): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Berhasil menyetujui secara otomatis <?= $_GET['count'] ?> calon penerima berdasarkan peringkat.</div>
    <?php endif; ?>
<?php endif; ?>

<!-- Filter Periode & Stats -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body" style="padding: 15px 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
                
                <form method="GET" class="filter-form" style="margin: 0; display:flex; gap:15px; align-items:center;">
                    <div class="filter-group mb-0">
                        <label style="margin-bottom:0; font-weight:600;"><i class="fas fa-filter"></i> Filter Status:</label>
                        <select name="status" class="form-control form-control-sm" onchange="this.form.submit()" style="width: auto; min-width: 150px;">
                            <option value="">Semua Status</option>
                            <option value="menunggu" <?= $filterStatus === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                            <option value="disetujui" <?= $filterStatus === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                            <option value="ditolak" <?= $filterStatus === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                            <option value="survei_ulang" <?= $filterStatus === 'survei_ulang' ? 'selected' : '' ?>>Survei Ulang</option>
                        </select>
                    </div>
                </form>

                <?php if ($stats): ?>
                <div class="stats-badges" style="display:flex; gap:10px;">
                    <div style="background:#F3F4F6; padding:5px 12px; border-radius:4px; font-size:13px;">Total: <strong><?= $stats['total'] ?></strong></div>
                    <div style="background:#DCFCE7; color:#166534; padding:5px 12px; border-radius:4px; font-size:13px;"><i class="fas fa-check"></i> Disetujui: <strong><?= $stats['disetujui'] ?></strong></div>
                    <div style="background:#FEE2E2; color:#991B1B; padding:5px 12px; border-radius:4px; font-size:13px;"><i class="fas fa-times"></i> Ditolak: <strong><?= $stats['ditolak'] ?></strong></div>
                    <div style="background:#DBEAFE; color:#1E40AF; padding:5px 12px; border-radius:4px; font-size:13px;"><i class="fas fa-redo"></i> Survei Ulang: <strong><?= $stats['survei_ulang'] ?? 0 ?></strong></div>
                    <div style="background:#FEF3C7; color:#92400E; padding:5px 12px; border-radius:4px; font-size:13px;"><i class="fas fa-clock"></i> Menunggu: <strong><?= $stats['menunggu'] ?></strong></div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php if ($selectedPeriodeId): ?>
    
    <?php if ($role === 'pimpinan' && !$isArsip && $stats && $stats['menunggu'] > 0): ?>
    <div class="card mb-4" style="border: 1px dashed var(--primary);">
        <div class="card-body" style="padding: 15px; display:flex; justify-content:space-between; align-items:center;">
            <div>
                <h4 style="margin:0 0 5px 0; color:var(--primary-dark);"><i class="fas fa-bolt"></i> Aksi Cepat: Setujui Peringkat Teratas (Bulk Approve)</h4>
                <p style="margin:0; font-size:13px; color:var(--text-muted);">Sistem akan secara otomatis menyetujui N alternatif dengan ranking tertinggi (berdasarkan VIKOR/SAW) yang statusnya masih menunggu.</p>
            </div>
            <form method="POST" style="display:flex; gap:10px; align-items:center;">
                <label style="margin:0; font-weight:600; font-size:13px;">Setujui Top :</label>
                <input type="number" name="top_n" class="form-control form-control-sm" value="50" min="1" style="width: 80px; text-align:center;">
                <button type="submit" name="bulk_approve" class="btn btn-success btn-sm" onclick="return confirm('Apakah Anda yakin ingin menyetujui secara massal? Aksi ini akan mengubah status calon penerima menjadi Disetujui.')">
                    <i class="fas fa-check-double"></i> Proses Bulk Approve
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Rekomendasi Sistem (Diurutkan berdasarkan Ranking)</h3>
        </div>
        <div class="card-body p-0">
            <?php if (empty($listData)): ?>
                <div style="padding: 30px; text-align: center; color: #888;">
                    <i class="fas fa-folder-open fa-3x" style="margin-bottom: 10px; opacity: 0.5;"></i>
                    <p>Tidak ada data yang sesuai dengan filter yang dipilih, atau perhitungan belum dilakukan.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table datatable">
                        <thead style="background: #F9FAFB; border-bottom: 2px solid var(--border);">
                            <tr>
                                <th style="text-align:center; width:60px;">Rank</th>
                                <th>Informasi Keluarga</th>
                                <th style="text-align:center;">Skor VIKOR (Q)</th>
                                <th style="text-align:center;">Skor SAW (V)</th>
                                <th style="text-align:center;">Manual Rank</th>
                                <th style="text-align:center;">Status Saat Ini</th>
                                <?php if ($role === 'pimpinan' && !$isArsip): ?>
                                    <th style="text-align:center; width:280px;">Aksi Verifikasi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($listData as $item): 
                                $rank = $item['vikor_rank'] ?? $item['saw_rank'] ?? '-';
                                $badge = Verifikasi::getStatusBadge($item['status']);
                            ?>
                            <tr style="<?= $item['status'] === 'disetujui' ? 'background:#F0FDF4;' : ($item['status'] === 'ditolak' ? 'background:#FEF2F2;' : '') ?>">
                                <td style="text-align:center; font-size:18px; font-weight:bold; color:var(--primary); vertical-align:middle;">
                                    #<?= $rank ?>
                                </td>
                                <td>
                                    <h4 style="margin:0 0 4px 0; font-size:15px; color:var(--text-dark);">
                                        <?= htmlspecialchars($item['nama_kk']) ?>
                                        <?php if ($item['is_kompromi']): ?>
                                            <span class="badge badge-xs badge-info-custom" style="margin-left:5px;" title="Memenuhi syarat kondisi kompromi VIKOR">⭐ Kompromi</span>
                                        <?php endif; ?>
                                    </h4>
                                    <div style="font-size:12px; color:var(--text-muted); margin-bottom: 3px;">
                                        <i class="fas fa-id-card"></i> NIK: <?= htmlspecialchars($item['nik']) ?>
                                    </div>
                                    <div style="font-size:12px; color:var(--text-muted);">
                                        <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($item['alamat']) ?>
                                    </div>
                                    
                                    <!-- Detail Data Mentah Grid -->
                                    <?php if(isset($rawValues[$item['alternatif_id']]) && !empty($rawValues[$item['alternatif_id']])): ?>
                                    <div style="margin-top: 15px; border-top: 1px dashed #e2e8f0; padding-top: 10px;">
                                        <div style="font-size: 11px; font-weight: 600; color: #475569; margin-bottom: 8px;"><i class="fas fa-list-ul" style="margin-right: 5px;"></i> Rincian Kondisi Keluarga:</div>
                                        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                            <?php foreach($rawValues[$item['alternatif_id']] as $kr): ?>
                                                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 10px; flex: 1 1 180px; min-width: 180px; max-width: 250px;">
                                                    <div style="color:#64748B; font-weight: 600; margin-bottom: 3px; font-size: 9px; line-height: 1.2; text-transform: uppercase; letter-spacing: 0.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($kr['nama']) ?>">
                                                        <?= htmlspecialchars($kr['nama']) ?>
                                                    </div>
                                                    <div style="color:#0f172a; font-weight: 600; font-size: 12px; line-height: 1.3; word-break: break-word;">
                                                        <?= htmlspecialchars($kr['nilai']) ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                
                                <td style="text-align:center; vertical-align:middle;">
                                    <?php if (isset($item['vikor_val'])): ?>
                                        <div style="font-weight:600;"><?= round($item['vikor_val'], 4) ?></div>
                                        <div style="font-size:11px; color:#888;">(Rank: <?= $item['vikor_rank'] ?>)</div>
                                    <?php else: ?>
                                        <span style="color:#ccc;">-</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td style="text-align:center; vertical-align:middle;">
                                    <?php if (isset($item['saw_val'])): ?>
                                        <div style="font-weight:600;"><?= round($item['saw_val'], 4) ?></div>
                                        <div style="font-size:11px; color:#888;">(Rank: <?= $item['saw_rank'] ?>)</div>
                                    <?php else: ?>
                                        <span style="color:#ccc;">-</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td style="text-align:center; vertical-align:middle;">
                                    <?php if (isset($item['ranking_manual'])): ?>
                                        <div style="font-weight:bold; font-size: 16px; color: var(--primary);"><?= $item['ranking_manual'] ?></div>
                                    <?php else: ?>
                                        <span style="color:#ccc;">-</span>
                                    <?php endif; ?>
                                </td>
                                
                                <td style="text-align:center; vertical-align:middle;">
                                    <span class="badge <?= $badge['class'] ?>">
                                        <i class="<?= $badge['icon'] ?>"></i> <?= $badge['label'] ?>
                                    </span>
                                    <?php if ($item['status'] === 'survei_ulang' && $item['is_updated']): ?>
                                        <div style="margin-top:8px;">
                                            <span class="badge" style="background:#10B981; color:white; font-size:10px; padding: 4px 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.1);"><i class="fas fa-exclamation-circle"></i> Data Diperbarui</span>
                                            <div style="font-size: 9px; color: #6B7280; margin-top: 3px;">Perlu Diproses Ulang</div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($item['verifikator']): ?>
                                        <div style="font-size:10px; color:#888; margin-top:5px;" title="<?= $item['verified_at'] ?>">
                                            Oleh: <?= htmlspecialchars($item['verifikator']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                
                                <?php if ($role === 'pimpinan' && !$isArsip): ?>
                                <td style="text-align:center; vertical-align:middle;">
                                    <div style="display: inline-flex; align-items: center; gap: 4px; justify-content: center; width: 100%;">
                                        <?php if (!in_array($item['status'], ['disetujui', 'ditolak', 'survei_ulang'])): ?>
                                        <button type="button" class="btn btn-sm btn-primary" style="padding: 6px 12px; border-radius: 4px; display: inline-flex; align-items: center; gap: 6px; font-weight: 500; white-space: nowrap;" onclick="openVerifModal(<?= $item['alternatif_id'] ?>, '<?= htmlspecialchars(addslashes($item['nama_kk'])) ?>', '<?= $item['status'] ?>', '<?= htmlspecialchars(addslashes($item['catatan'] ?? '')) ?>')">
                                            <i class="fas fa-gavel" style="font-size: 11px;"></i> Beri Keputusan
                                        </button>
                                        <?php else: ?>
                                        <form method="POST" style="display:inline-flex;" onsubmit="return confirm('Kembalikan ke status Menunggu?');">
                                            <input type="hidden" name="alternatif_id" value="<?= $item['alternatif_id'] ?>">
                                            <input type="hidden" name="status" value="menunggu">
                                            <input type="hidden" name="catatan" value="">
                                            <button type="submit" name="set_status" class="btn btn-sm btn-outline-warning" style="background:#fff; border: 1px solid #ffc107; padding: 6px 12px; border-radius: 4px; display: inline-flex; align-items: center; gap: 6px; font-weight: 500;" title="Kembalikan ke Menunggu">
                                                <i class="fas fa-undo" style="font-size: 11px; color: #ffc107;"></i> Batal Keputusan
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php endif; ?>
                            </tr>
                            
                            <!-- Catatan Row (if exists) -->
                            <?php if ($item['catatan']): ?>
                            <tr style="background:#F9FAFB;">
                                <td></td>
                                <td colspan="<?= ($role === 'pimpinan' && !$isArsip) ? 5 : 4 ?>" style="padding: 8px 20px; font-size:12px;">
                                    <div style="border-left: 3px solid #D1D5DB; padding-left:10px; color:#4B5563;">
                                        <strong>Catatan Pimpinan:</strong> <i>"<?= htmlspecialchars($item['catatan']) ?>"</i>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                            
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Verifikasi -->
<?php if ($role === 'pimpinan' && !$isArsip): ?>
<div id="verifModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div class="card" style="width: 100%; max-width: 500px; margin: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
        <form method="POST">
            <div class="card-header" style="background:var(--primary); color:white;">
                <h3 class="card-title" style="color:white; margin:0;"><i class="fas fa-gavel"></i> Verifikasi Keputusan</h3>
                <button type="button" onclick="closeVerifModal()" style="background:none; border:none; color:white; font-size:20px; cursor:pointer;"><i class="fas fa-times"></i></button>
            </div>
            <div class="card-body">
                <input type="hidden" name="alternatif_id" id="modal_alt_id">
                
                <div class="form-group mb-3">
                    <label>Calon Penerima:</label>
                    <div id="modal_nama_kk" style="font-size:16px; font-weight:bold; color:var(--text-dark); background:#F3F4F6; padding:10px; border-radius:4px; border:1px solid #E5E7EB;"></div>
                </div>
                
                <div class="form-group mb-3">
                    <label>Keputusan / Status Kelayakan <span class="required">*</span></label>
                    <select name="status" id="modal_status" class="form-control" required style="font-size:15px; padding:10px;">
                        <option value="disetujui">✅ Disetujui (Layak Menerima)</option>
                        <option value="ditolak">❌ Ditolak (Tidak Layak / Dicoret)</option>
                        <option value="survei_ulang">🔄 Survei Ulang (Butuh Tinjauan Lapangan Lagi)</option>
                        <option value="menunggu">⏳ Kembalikan ke Status Menunggu</option>
                    </select>
                </div>
                
                <div class="form-group mb-0">
                    <label>Catatan / Alasan (Opsional)</label>
                    <textarea name="catatan" id="modal_catatan" class="form-control" rows="3" placeholder="Tambahkan catatan jika menolak atau meminta survei ulang..."></textarea>
                </div>
            </div>
            <div class="card-footer" style="padding:15px 25px; border-top:1px solid var(--border); display:flex; justify-content:flex-end; gap:10px; background:#F9FAFB;">
                <button type="button" class="btn btn-outline-secondary" onclick="closeVerifModal()" style="background:#fff; border:1px solid #ccc; color:#333;">Batal</button>
                <button type="submit" name="set_status" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Keputusan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openVerifModal(altId, namaKk, currentStatus, catatan) {
        document.getElementById('modal_alt_id').value = altId;
        document.getElementById('modal_nama_kk').textContent = namaKk;
        document.getElementById('modal_status').value = currentStatus ? currentStatus : 'disetujui';
        document.getElementById('modal_catatan').value = catatan ? catatan : '';
        
        document.getElementById('verifModal').style.display = 'flex';
    }
    
    function closeVerifModal() {
        document.getElementById('verifModal').style.display = 'none';
    }
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
