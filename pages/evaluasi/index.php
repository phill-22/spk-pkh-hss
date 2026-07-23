<?php
// pages/evaluasi/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/Evaluasi.php';

$periodeModel = new Periode();
$evalModel = new Evaluasi();

$activePeriodes = $periodeModel->getActive();
$selectedPeriodeId = $globalPeriodeId ?? null;

$hasManualData = false;
$evaluasiSaved = [];
$evaluasiSAW = null;
$evaluasiVIKOR = null;
$evaluasiBORDA = null;

$alternatifList = [];

if ($selectedPeriodeId) {
    $alternatifList = $evalModel->getAlternatifForPeriode($selectedPeriodeId);
    $hasManualData = $evalModel->hasManualData($selectedPeriodeId);
    
    // Handle Save Manual Data
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isArsip && in_array($role, ['admin', 'petugas'])) {
        if (isset($_POST['save_manual'])) {
            $altIdsToSave = $_POST['selected_alts'] ?? [];

            $evalModel->setAllKuota($selectedPeriodeId, $altIdsToSave);
            
            // Auto calculate after save
            $evalModel->evaluateAndSave($selectedPeriodeId);
            
            $periodeInfo = $periodeModel->getById($selectedPeriodeId);
            $periodeNama = $periodeInfo ? 'Periode ' . $periodeInfo['nama'] : "Periode ID $selectedPeriodeId";
            $auth->logActivity($_SESSION['user_id'], 'SET_KUOTA', "Menetapkan daftar kuota penerima untuk $periodeNama");
            
            header("Location: index.php?periode_id=$selectedPeriodeId&msg=evaluated");
            exit;
        }
    }

    // Handle Hitung Evaluasi Action (Manual refresh)
    if (isset($_POST['hitung_evaluasi']) && $hasManualData && !$isArsip && in_array($role, ['admin', 'petugas'])) {
        $evalModel->evaluateAndSave($selectedPeriodeId);
        header("Location: index.php?periode_id=$selectedPeriodeId&msg=evaluated");
        exit;
    }

    $evaluasiSaved = $evalModel->getSavedEvaluation($selectedPeriodeId);
    if (!empty($evaluasiSaved)) {
        foreach ($evaluasiSaved as $ev) {
            if ($ev['metode'] === 'SAW') $evaluasiSAW = $ev;
            if ($ev['metode'] === 'VIKOR') $evaluasiVIKOR = $ev;
            if ($ev['metode'] === 'BORDA') $evaluasiBORDA = $ev;
        }
        
        // Fetch detailed comparison for charts
        $evaluasiSAW['detail_data'] = $evalModel->evaluate($selectedPeriodeId, 'SAW');
        $evaluasiVIKOR['detail_data'] = $evalModel->evaluate($selectedPeriodeId, 'VIKOR');
        $evaluasiBORDA['detail_data'] = $evalModel->evaluate($selectedPeriodeId, 'BORDA');
    }
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-check-square"></i> Penetapan Kuota & Evaluasi Akurasi</h2>
        <p class="page-subtitle">Pilih calon penerima yang masuk ke dalam kuota dan evaluasi akurasi sistem (SAW, VIKOR, Borda)</p>
    </div>
    <?php if ($hasManualData && !isset($_GET['edit']) && !$isArsip && in_array($role, ['admin', 'petugas'])): ?>
    <div class="page-actions">
        <a href="?periode_id=<?= $selectedPeriodeId ?>&edit=1" class="btn btn-outline-secondary" style="background:#fff;border:1px solid #ccc;color:#333;margin-right:10px;padding:8px 15px;border-radius:4px;">
            <i class="fas fa-edit"></i> Edit Penetapan Kuota
        </a>
        <form method="POST" style="display:inline;">
            <button type="submit" name="hitung_evaluasi" class="btn btn-primary">
                <i class="fas fa-sync-alt"></i> Hitung Ulang Evaluasi
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'evaluated'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Daftar kuota berhasil ditetapkan dan evaluasi akurasi telah dihitung!</div>
<?php endif; ?>

<?php if ($globalPeriodeId === 'all'): ?>
    <div class="card" style="border-top: 4px solid var(--warning);">
        <div class="card-body" style="text-align: center; padding: 40px 20px;">
            <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: var(--warning); margin-bottom: 20px;"></i>
            <h3>Mode Semua Periode Aktif</h3>
            <p style="color: var(--text-secondary); max-width: 600px; margin: 0 auto;">
                Untuk melihat dan menetapkan daftar kuota, silakan pilih <strong>satu periode spesifik</strong> melalui menu di pojok kanan atas layar.
            </p>
        </div>
    </div>
<?php elseif ($selectedPeriodeId): ?>
    <?php if (!$isArsip && (!$hasManualData || isset($_GET['edit']))): ?>
        <?php if (empty($alternatifList)): ?>
            <div class="alert alert-warning"><i class="fas fa-info-circle"></i> Belum ada data alternatif calon penerima pada periode ini.</div>
        <?php else: ?>
            <form method="POST" id="formManual">
                <div class="card mb-4">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <h3 class="card-title">Penetapan Kuota Penerima Bantuan</h3>
                        <button type="submit" name="save_manual" class="btn btn-success btn-sm" <?= (!isset($hasBordaRanking) ? '' : (!$hasBordaRanking ? 'disabled' : '')) ?> id="btnSaveTop">
                            <i class="fas fa-save"></i> Simpan Kuota & Hitung Akurasi
                        </button>
                    </div>
                    <div class="card-body">
                        <?php 
                        $hasBordaRanking = false;
                        foreach ($alternatifList as $alt) {
                            if ($alt['ranking_akhir'] !== null) {
                                $hasBordaRanking = true;
                                break;
                            }
                        }
                        ?>
                        
                        <script>
                            // Sync disabled state for top button since PHP runs sequentially
                            document.getElementById('btnSaveTop').disabled = <?= !$hasBordaRanking ? 'true' : 'false' ?>;
                        </script>
                        <?php 
                        $hasBordaRanking = false;
                        foreach ($alternatifList as $alt) {
                            if ($alt['ranking_akhir'] !== null) {
                                $hasBordaRanking = true;
                                break;
                            }
                        }
                        ?>
                        
                        <?php if (!$hasBordaRanking): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> <strong>Peringatan!</strong> Anda belum memproses perhitungan akhir (Borda) untuk periode ini. 
                                Anda <strong>tidak dapat menetapkan kuota</strong>. Silakan proses di menu <a href="../nilai/index.php?periode_id=<?= $selectedPeriodeId ?>" style="font-weight:bold; text-decoration:underline; color:inherit;">Perhitungan SPK</a> terlebih dahulu.
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-info-custom" style="padding: 15px 20px; font-size: 14px; margin-bottom: 20px; line-height: 1.6;">
                            <i class="fas fa-info-circle text-primary" style="font-size: 1.2em; margin-right: 5px;"></i>
                            <strong>Panduan Pengisian:</strong><br>
                            <ul style="margin-top: 8px; margin-bottom: 0; padding-left: 20px;">
                                <li>Daftar ini diurutkan otomatis berdasarkan <strong>Rank Gabungan (Borda)</strong>.</li>
                                <li>Centang kotak pada kolom <strong>Masuk Kuota</strong> untuk memilih siapa saja yang akan diajukan ke Pimpinan.</li>
                                <li>Gunakan fitur <strong>Quick Set Kuota</strong> di bawah ini untuk otomatis mencentang N orang teratas.</li>
                            </ul>
                        </div>

                        <div style="margin-bottom: 15px; display: flex; gap: 10px; align-items: center; background: #F3F4F6; padding: 10px; border-radius: 6px;">
                            <label style="margin: 0; font-weight: bold; color: #374151;">Quick Set Kuota:</label>
                            <input type="number" id="quickSetN" class="form-control" style="width: 80px;" placeholder="Jml" min="1" <?= !$hasBordaRanking ? 'disabled' : '' ?>>
                            <button type="button" class="btn btn-sm btn-primary" onclick="applyQuickSet()" <?= !$hasBordaRanking ? 'disabled' : '' ?>><i class="fas fa-magic"></i> Terapkan</button>
                            <span style="font-size: 12px; color: #6B7280; margin-left: 10px;">(Akan mencentang otomatis baris 1 sampai N teratas)</span>
                        </div>

                        <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                            <table class="table table-bordered table-hover" id="evaluasiTable">
                                <thead style="background: var(--bg-main); position: sticky; top: 0; z-index: 10; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                    <tr>
                                        <th style="width: 40px; text-align: center;"><input type="checkbox" id="checkAll" title="Pilih Semua"></th>
                                        <th style="width: 50px;">No</th>
                                        <th style="min-width: 150px;">NIK</th>
                                        <th style="min-width: 250px;">Nama Kepala Keluarga</th>
                                        <th style="width: 100px; text-align: center; background: #EFF6FF; color: #1E40AF;">Rank SAW</th>
                                        <th style="width: 100px; text-align: center; background: #F3E8FF; color: #6B21A8;">Rank VIKOR</th>
                                        <th style="width: 100px; text-align: center; background: #FEF3C7; color: #92400E;">Rank Gabungan (Borda)</th>
                                        <th style="width: 120px; text-align: center; background: #ECFDF5; color: #065F46;">Masuk Kuota</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no=1; foreach ($alternatifList as $alt): ?>
                                    <tr style="background: #ffffff; cursor: pointer;" onclick="toggleRowCheckbox(this, event)">
                                        <td style="text-align: center; vertical-align: middle;" onclick="event.stopPropagation()">
                                            <input type="checkbox" name="selected_alts[]" value="<?= $alt['id'] ?>" class="row-check" <?= $alt['status_kuota'] ? 'checked' : '' ?> <?= !$hasBordaRanking ? 'disabled' : '' ?>>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle; font-weight: bold; font-size: 16px; color: #6B7280;"><?= $no++ ?></td>
                                        <td style="vertical-align: middle;">
                                            <span style="font-family: monospace; color: #4B5563; font-size: 13px;"><?= htmlspecialchars($alt['nik']) ?></span>
                                        </td>
                                        <td style="vertical-align: middle;">
                                            <strong style="font-size: 15px; color: #111827;"><?= htmlspecialchars($alt['nama_kk']) ?></strong>
                                            <?php if (!empty($alt['info_kriteria'])): ?>
                                            <div style="margin-top: 5px;">
                                                <button type="button" class="btn btn-xs btn-outline-info" onclick="toggleKriteria('kriteria-<?= $alt['id'] ?>', event)" style="font-size: 11px; padding: 2px 8px;">
                                                    <i class="fas fa-list-ul"></i> Lihat Detail Kondisi
                                                </button>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <?= $alt['ranking_saw'] ?: '-' ?>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <?= $alt['ranking_vikor'] ?: '-' ?>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle; font-weight: bold; font-size: 16px;">
                                            <?php if (isset($alt['ranking_akhir']) && $alt['ranking_akhir']): ?>
                                                <span class="badge" style="background: #FEF3C7; color: #92400E; font-size: 14px; padding: 6px 10px; border: 1px solid #FDE68A;">
                                                    <?= $alt['ranking_akhir'] ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: #9CA3AF;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;" onclick="event.stopPropagation()">
                                            <div class="custom-control custom-switch" style="display: inline-block;">
                                                <!-- A duplicated checkbox for UI switch look. They are synced via JS -->
                                                <input type="checkbox" name="dummy_switch_<?= $alt['id'] ?>" class="row-check-switch" <?= $alt['status_kuota'] ? 'checked' : '' ?> <?= !$hasBordaRanking ? 'disabled' : '' ?> style="transform: scale(1.5);">
                                            </div>
                                        </td>
                                    </tr>
                                    <?php if (!empty($alt['info_kriteria'])): ?>
                                    <tr id="kriteria-<?= $alt['id'] ?>" style="display: none; background: #F3F4F6;">
                                        <td colspan="8" style="padding: 15px 20px; border-bottom: 2px solid #E5E7EB;" onclick="event.stopPropagation()">
                                            <div style="font-weight: bold; margin-bottom: 12px; color: #374151; font-size: 13px;"><i class="fas fa-info-circle"></i> Rincian Kondisi Keluarga:</div>
                                            <div style="display: flex; flex-wrap: wrap; gap: 12px;">
                                                <?php foreach ($alt['info_kriteria'] as $info): 
                                                    $parts = explode(':', $info, 2);
                                                    $label = trim($parts[0] ?? '');
                                                    $val = trim($parts[1] ?? '');
                                                ?>
                                                    <div style="flex: 1 1 200px; background: #ffffff; padding: 10px 14px; border-radius: 6px; border: 1px solid #D1D5DB; box-shadow: 0 1px 2px rgba(0,0,0,0.05); box-sizing: border-box;">
                                                        <div style="font-size: 11px; color: #6B7280; text-transform: uppercase; letter-spacing: 0.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($label) ?>"><?= htmlspecialchars($label) ?></div>
                                                        <div style="font-size: 13px; font-weight: 600; color: #111827; margin-top: 4px; word-break: break-word;"><?= htmlspecialchars($val) ?></div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer" style="padding: 15px 25px; border-top: 1px solid var(--border); background: #F9FAFB; text-align: right;">
                        <button type="submit" name="save_manual" class="btn btn-success" <?= !$hasBordaRanking ? 'disabled' : '' ?>>
                            <i class="fas fa-save"></i> Simpan Kuota & Hitung Akurasi
                        </button>
                    </div>
                </div>
            </form>
            <script>
            // Synchronize the two checkboxes in the same row
            document.addEventListener('change', function(e) {
                if (e.target.classList.contains('row-check') || e.target.classList.contains('row-check-switch')) {
                    const tr = e.target.closest('tr');
                    const isChecked = e.target.checked;
                    tr.querySelector('.row-check').checked = isChecked;
                    tr.querySelector('.row-check-switch').checked = isChecked;
                    updateRowHighlight(tr);
                } else if (e.target.id === 'checkAll') {
                    const isChecked = e.target.checked;
                    document.querySelectorAll('.row-check, .row-check-switch').forEach(cb => {
                        cb.checked = isChecked;
                        updateRowHighlight(cb.closest('tr'));
                    });
                }
            });

            function toggleKriteria(id, e) {
                if (e) e.stopPropagation();
                var el = document.getElementById(id);
                if (el.style.display === 'none') {
                    el.style.display = 'table-row';
                } else {
                    el.style.display = 'none';
                }
            }

            function toggleRowCheckbox(tr, e) {
                if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'BUTTON' && e.target.tagName !== 'A' && e.target.tagName !== 'I') {
                    const cb = tr.querySelector('.row-check');
                    if (cb && !cb.disabled) {
                        cb.checked = !cb.checked;
                        tr.querySelector('.row-check-switch').checked = cb.checked;
                        updateRowHighlight(tr);
                    }
                }
            }

            function updateRowHighlight(tr) {
                const cb = tr.querySelector('.row-check');
                if (cb.checked) {
                    tr.style.background = '#ECFDF5';
                } else {
                    tr.style.background = '#ffffff';
                }
            }

            // Initial highlight
            document.querySelectorAll('tbody tr').forEach(tr => updateRowHighlight(tr));

            function applyQuickSet() {
                const n = parseInt(document.getElementById('quickSetN').value);
                if (isNaN(n) || n < 1) {
                    alert('Silakan masukkan jumlah kuota yang valid.');
                    return;
                }

                // Uncheck all first
                document.querySelectorAll('.row-check, .row-check-switch').forEach(cb => {
                    if (!cb.disabled) cb.checked = false;
                });
                
                // Check top N data rows only
                const rows = Array.from(document.querySelectorAll('tbody tr')).filter(tr => tr.querySelector('.row-check'));
                for (let i = 0; i < n && i < rows.length; i++) {
                    const tr = rows[i];
                    const cb = tr.querySelector('.row-check');
                    if (!cb.disabled) {
                        cb.checked = true;
                        tr.querySelector('.row-check-switch').checked = true;
                        updateRowHighlight(tr);
                    }
                }
                
                // Ensure highlighting is accurate for all rows
                document.querySelectorAll('tbody tr').forEach(tr => {
                    if (tr.querySelector('.row-check')) updateRowHighlight(tr);
                });
            }
            </script>
        <?php endif; ?>
    <?php elseif (empty($evaluasiSaved)): ?>
        <div class="alert alert-info" style="padding: 30px; text-align: center;">
            <i class="fas fa-info-circle fa-3x" style="color: #3B82F6; margin-bottom: 15px;"></i>
            <h4 style="margin:0 0 10px 0;">Evaluasi Belum Dihitung</h4>
            <p style="margin:0 0 20px 0;">Data penetapan kuota manual sudah tersedia, tetapi perhitungan evaluasi akurasi belum dijalankan.</p>
            <?php if (!$isArsip && in_array($role, ['admin', 'petugas'])): ?>
            <form method="POST">
                <button type="submit" name="hitung_evaluasi" class="btn btn-primary" style="font-size:16px; padding: 12px 25px;">
                    <i class="fas fa-cogs"></i> Jalankan Proses Evaluasi
                </button>
            </form>
            <?php endif; ?>
        </div>
    <?php else: ?>
        
        <!-- DASHBOARD METRICS AS TABLE -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Ringkasan Performa Sistem (Akurasi Presisi Kuota)</h3>
            </div>
            <div class="card-body">
                <div class="alert alert-info-custom" style="padding: 10px 15px; font-size: 13px; margin-bottom: 20px;">
                    <i class="fas fa-info-circle"></i> Tabel ini memperlihatkan persentase kecocokan <strong>Top-<?= $evaluasiSAW['top_n_value'] ?? 'N' ?> (Kuota: <?= $evaluasiSAW['top_n_value'] ?? 0 ?> orang)</strong> antara prediksi sistem dengan ketetapan kuota yang dipilih oleh Admin Dinas Sosial.
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead style="background: var(--bg-main);">
                            <tr>
                                <th>Metode / Sistem</th>
                                <th style="text-align:center; background:#FEF3C7; width: 30%;">Top-<?= $evaluasiSAW['top_n_value'] ?? 'N' ?> Match (Akurasi Kuota)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="background: #F0FDF4;">
                                <td style="font-weight:bold; color:#065F46; font-size:16px;"><i class="fas fa-layer-group"></i> Performa Borda (Hasil Integrasi Akhir)</td>
                                <td style="text-align:center; font-weight:bold; color:#065F46; font-size:20px;"><?= number_format($evaluasiBORDA['top_n_match_pct'] ?? 0, 1) ?>%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- VISUAL COMPARISON TABLE -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Tabel Detail Keputusan Kuota</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead style="background: var(--bg-main);">
                            <tr>
                                <th>Alternatif</th>
                                <th style="text-align:center; background:#EFF6FF;">Rank SAW</th>
                                <th style="text-align:center; background:#F3E8FF;">Rank VIKOR</th>
                                <th style="text-align:center; background:#FEF3C7;">Rank Borda</th>
                                <th style="text-align:center; background:#ECFDF5; border-left: 2px solid #ccc;">Keputusan Admin (Kuota)</th>
                                <th style="text-align:center;">Status Match Borda</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if (isset($evaluasiBORDA['detail_data']['detail'])) {
                                $details = $evaluasiBORDA['detail_data']['detail'];
                                
                                $sawMap = [];
                                if (isset($evaluasiSAW['detail_data']['detail'])) {
                                    foreach ($evaluasiSAW['detail_data']['detail'] as $s) {
                                        $sawMap[$s['alternatif_id']] = $s;
                                    }
                                }
                                $vikMap = [];
                                if (isset($evaluasiVIKOR['detail_data']['detail'])) {
                                    foreach ($evaluasiVIKOR['detail_data']['detail'] as $v) {
                                        $vikMap[$v['alternatif_id']] = $v;
                                    }
                                }
                                
                                foreach ($details as $b): 
                                    $altId = $b['alternatif_id'];
                                    $s = $sawMap[$altId] ?? null;
                                    $v = $vikMap[$altId] ?? null;
                                    
                                    $inQuota = $b['status_kuota'] == 1;
                                    $isMatch = $b['match'];
                            ?>
                            <tr style="background: <?= $inQuota ? '#ECFDF5' : '#ffffff' ?>;">
                                <td><?= htmlspecialchars($b['nama_kk']) ?></td>
                                <td style="text-align:center; color:#1E40AF;"><?= $s['system_rank'] ?? '-' ?></td>
                                <td style="text-align:center; color:#6B21A8;"><?= $v['system_rank'] ?? '-' ?></td>
                                <td style="text-align:center; font-weight:bold; color:#92400E;"><?= $b['system_rank'] ?? '-' ?></td>
                                <td style="text-align:center; font-weight:bold; color:<?= $inQuota ? '#065F46' : '#9CA3AF' ?>; border-left: 2px solid #ccc;">
                                    <?= $inQuota ? '<i class="fas fa-check-circle"></i> Masuk Kuota' : '-' ?>
                                </td>
                                
                                <td style="text-align:center;">
                                    <?php if ($isMatch): ?>
                                        <span class="badge" style="background:#10B981; color:#fff;">✅ Presisi</span>
                                    <?php elseif ($inQuota && !$isMatch): ?>
                                        <span class="badge" style="background:#F59E0B; color:#fff;">⚠️ Diluar Top-N</span>
                                    <?php elseif (!$inQuota && $b['system_rank'] <= ($evaluasiBORDA['top_n_value'] ?? 0)): ?>
                                        <span class="badge" style="background:#EF4444; color:#fff;">❌ Tidak Dipilih (Padahal Top-N)</span>
                                    <?php else: ?>
                                        <span style="color:#9CA3AF;">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php 
                                endforeach; 
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
