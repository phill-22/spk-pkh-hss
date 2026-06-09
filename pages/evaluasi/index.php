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

$alternatifList = [];

if ($selectedPeriodeId) {
    $alternatifList = $evalModel->getAlternatifForPeriode($selectedPeriodeId);
    $hasManualData = $evalModel->hasManualData($selectedPeriodeId);
    
    // Handle Save Manual Data
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isArsip && in_array($role, ['admin', 'petugas'])) {
        if (isset($_POST['save_manual']) || isset($_POST['save_single'])) {
            $altIdsToSave = [];
            
            if (isset($_POST['save_single'])) {
                // Simpan satu per satu
                $altIdsToSave = [$_POST['save_single']];
            } else {
                // Simpan sebagian / semua yang dicentang
                $altIdsToSave = $_POST['selected_alts'] ?? [];
            }

            if (!empty($altIdsToSave)) {
                foreach ($altIdsToSave as $altId) {
                    $rank = $_POST['ranking'][$altId] ?? '';
                    $rankVal = empty($rank) ? 9999 : (int)$rank;
                    
                    $evalModel->saveDataManual($selectedPeriodeId, $altId, $rankVal);
                }
                
                // Auto calculate after save
                $evalModel->evaluateAndSave($selectedPeriodeId);
                
                $periodeInfo = $periodeModel->getById($selectedPeriodeId);
                $periodeNama = $periodeInfo ? 'Periode ' . $periodeInfo['nama'] : "Periode ID $selectedPeriodeId";
                $auth->logActivity($_SESSION['user_id'], 'EVALUATE', "Menginput sebagian/semua akurasi sistem untuk $periodeNama");
                
                header("Location: index.php?periode_id=$selectedPeriodeId&msg=evaluated");
                exit;
            } else {
                $error_msg_save = "Pilih minimal satu data yang dicentang untuk disimpan.";
            }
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
        }
        
        // Fetch detailed comparison for charts
        $evaluasiSAW['detail_data'] = $evalModel->evaluate($selectedPeriodeId, 'SAW');
        $evaluasiVIKOR['detail_data'] = $evalModel->evaluate($selectedPeriodeId, 'VIKOR');
    }
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-chart-line"></i> Evaluasi Akurasi Sistem</h2>
        <p class="page-subtitle">Komparasi hasil perhitungan SAW & VIKOR terhadap keputusan manual Dinas Sosial</p>
    </div>
    <?php if ($hasManualData && !isset($_GET['edit']) && !$isArsip && in_array($role, ['admin', 'petugas'])): ?>
    <div class="page-actions">
        <a href="?periode_id=<?= $selectedPeriodeId ?>&edit=1" class="btn btn-outline-secondary" style="background:#fff;border:1px solid #ccc;color:#333;margin-right:10px;padding:8px 15px;border-radius:4px;">
            <i class="fas fa-edit"></i> Edit Data Manual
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
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Evaluasi akurasi berhasil dihitung dan disimpan!</div>
<?php endif; ?>

<?php if ($selectedPeriodeId): ?>
    <?php if (!$isArsip && (!$hasManualData || isset($_GET['edit']))): ?>
        <?php if (empty($alternatifList)): ?>
            <div class="alert alert-warning"><i class="fas fa-info-circle"></i> Belum ada data alternatif calon penerima pada periode ini.</div>
        <?php else: ?>
            <form method="POST" id="formManual">
                <div class="card mb-4">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <h3 class="card-title">Penentuan Layak / Tidak Layak (Ground Truth)</h3>
                        <button type="submit" name="save_manual" class="btn btn-success btn-sm">
                            <i class="fas fa-save"></i> Simpan & Hitung Akurasi
                        </button>
                    </div>
                    <div class="card-body">
                        <?php 
                        $hasSawRanking = false;
                        foreach ($alternatifList as $alt) {
                            if ($alt['ranking_saw'] !== null) {
                                $hasSawRanking = true;
                                break;
                            }
                        }
                        ?>
                        
                        <?php if (!$hasSawRanking): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i> <strong>Peringatan!</strong> Anda belum memproses perhitungan SAW untuk periode ini. 
                                Disarankan untuk memproses SAW terlebih dahulu agar sistem dapat menampilkan urutan rekomendasi otomatis, sehingga Anda cukup menyesuaikan sisanya.
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-info-custom" style="padding: 15px 20px; font-size: 14px; margin-bottom: 20px; line-height: 1.6;">
                            <i class="fas fa-info-circle text-primary" style="font-size: 1.2em; margin-right: 5px;"></i>
                            <strong>Panduan dan Informasi:</strong><br>
                            <ul style="margin-top: 8px; margin-bottom: 0; padding-left: 20px;">
                                <li>Di bawah ini adalah daftar calon penerima yang diurutkan berdasarkan prioritas sistem (SAW).</li>
                                <li><strong>Rekomendasi Ranking</strong> didapatkan dengan cara menjumlahkan Ranking SAW dan Ranking VIKOR (Borda count / penggabungan ranking). Alternatif dengan total terkecil menempati Rekomendasi Ranking 1, dan seterusnya. Ini memberikan rekomendasi dari gabungan kedua metode.</li>
                                <li>Tugas Anda adalah memverifikasi urutan (*Ground Truth*). Jika urutan dari sistem dirasa kurang tepat, Anda dapat menyesuaikannya dengan mengubah angka pada kolom <strong>Manual Rank (Dinsos)</strong>.</li>
                            </ul>
                        </div>

                        <div style="margin-bottom: 15px; display: flex; gap: 10px;">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyRank('saw')"><i class="fas fa-copy"></i> Isi Otomatis dari Rank SAW</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="copyRank('vikor')"><i class="fas fa-copy"></i> Isi Otomatis dari Rank VIKOR</button>
                            <button type="button" class="btn btn-sm btn-outline-warning" onclick="copyRank('rekomendasi')"><i class="fas fa-magic"></i> Isi Otomatis dari Rekomendasi</button>
                        </div>

                        <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                            <?php if (!empty($error_msg_save)): ?>
                                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error_msg_save ?></div>
                            <?php endif; ?>
                            <table class="table table-bordered table-hover" id="evaluasiTable">
                                <thead style="background: var(--bg-main); position: sticky; top: 0; z-index: 10; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                    <tr>
                                        <th style="width: 40px; text-align: center;"><input type="checkbox" id="checkAll" checked title="Pilih Semua"></th>
                                        <th style="width: 50px;">No</th>
                                        <th style="min-width: 150px;">NIK</th>
                                        <th style="min-width: 250px;">Nama Kepala Keluarga</th>
                                        <th style="width: 100px; text-align: center; background: #EFF6FF; color: #1E40AF;">Rank SAW</th>
                                        <th style="width: 100px; text-align: center; background: #F3E8FF; color: #6B21A8;">Rank VIKOR</th>
                                        <th style="width: 100px; text-align: center; background: #FFFBEB; color: #B45309;" title="Gabungan otomatis dari SAW dan VIKOR">Rekomendasi</th>
                                        <th style="width: 150px; text-align: center; background: #ECFDF5;">Manual Rank (Dinsos)</th>
                                        <th style="width: 100px; text-align: center;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no=1; foreach ($alternatifList as $alt): 
                                        $defaultRank = $alt['ranking_manual'] !== null ? $alt['ranking_manual'] : $alt['ranking_saw'];
                                    ?>
                                    <tr data-saw="<?= $alt['ranking_saw'] ?>" data-vikor="<?= $alt['ranking_vikor'] ?>" data-rekomendasi="<?= $alt['rekomendasi_rank'] ?>">
                                        <td style="text-align: center; vertical-align: middle;">
                                            <input type="checkbox" name="selected_alts[]" value="<?= $alt['id'] ?>" class="row-check" checked>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;"><?= $no++ ?></td>
                                        <td style="vertical-align: middle;"><?= htmlspecialchars($alt['nik']) ?></td>
                                        <td style="vertical-align: middle;">
                                            <strong><?= htmlspecialchars($alt['nama_kk']) ?></strong>
                                            <?php if (!empty($alt['info_kriteria'])): ?>
                                            <div style="display: flex; flex-wrap: wrap; gap: 4px; margin-top: 6px;">
                                                <?php foreach ($alt['info_kriteria'] as $info): ?>
                                                    <span style="font-size: 11px; background: #f3f4f6; border: 1px solid #e5e7eb; padding: 2px 6px; border-radius: 4px; color: #4b5563;">
                                                        <?= htmlspecialchars($info) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <?php if ($alt['ranking_saw']): ?>
                                                <span class="badge" style="background: #DBEAFE; color: #1D4ED8; font-size: 14px; padding: 6px 10px; border: 1px solid #BFDBFE;">
                                                    <?= $alt['ranking_saw'] ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: #9CA3AF;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <?php if (isset($alt['ranking_vikor']) && $alt['ranking_vikor']): ?>
                                                <span class="badge" style="background: #F3E8FF; color: #6B21A8; font-size: 14px; padding: 6px 10px; border: 1px solid #E9D5FF;">
                                                    <?= $alt['ranking_vikor'] ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color: #9CA3AF;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <span class="badge" style="background: #FEF3C7; color: #B45309; font-size: 14px; padding: 6px 10px; border: 1px solid #FDE68A;">
                                                <?= $alt['rekomendasi_rank'] ?>
                                            </span>
                                        </td>
                                        <td style="text-align: center; padding: 10px;">
                                            <input type="number" 
                                                   name="ranking[<?= $alt['id'] ?>]" 
                                                   value="<?= htmlspecialchars((string)$defaultRank) ?>" 
                                                   class="form-control" 
                                                   style="text-align: center; font-weight: bold; width: 100px; margin: 0 auto;"
                                                   min="1" required>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <button type="submit" name="save_single" value="<?= $alt['id'] ?>" class="btn btn-sm btn-primary" title="Simpan baris ini saja">
                                                <i class="fas fa-save"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer" style="padding: 15px 25px; border-top: 1px solid var(--border); background: #F9FAFB; text-align: right;">
                        <button type="submit" name="save_manual" class="btn btn-success">
                            <i class="fas fa-save"></i> Simpan yang Dicentang & Hitung Akurasi
                        </button>
                    </div>
                </div>
            </form>
            <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Gunakan native HTML table agar value input tidak hilang saat di-submit
                // Check All Logic

                // Needs to handle event delegation because datatable rebuilds the DOM
                document.addEventListener('change', function(e) {
                    if (e.target && e.target.id === 'checkAll') {
                        const rowChecks = document.querySelectorAll('.row-check');
                        rowChecks.forEach(cb => cb.checked = e.target.checked);
                    } else if (e.target && e.target.classList.contains('row-check')) {
                        const checkAll = document.getElementById('checkAll');
                        const rowChecks = document.querySelectorAll('.row-check');
                        if (checkAll) {
                            const allChecked = document.querySelectorAll('.row-check:checked').length === rowChecks.length;
                            checkAll.checked = allChecked;
                        }
                    }
                });
            });
            
            function copyRank(type) {
                if (!confirm(`Apakah Anda yakin ingin mengisi Manual Rank (Dinsos) menggunakan ranking ${type.toUpperCase()}?`)) return;
                
                const rows = document.querySelectorAll('tbody tr');
                rows.forEach(row => {
                    let val = '';
                    if (type === 'saw') val = row.dataset.saw;
                    else if (type === 'vikor') val = row.dataset.vikor;
                    else if (type === 'rekomendasi') val = row.dataset.rekomendasi;
                    
                    if (val) {
                        const input = row.querySelector('input[type="number"]');
                        if (input) input.value = val;
                    }
                });
            }
            </script>
        <?php endif; ?>
    <?php elseif (empty($evaluasiSaved)): ?>
        <div class="alert alert-info" style="padding: 30px; text-align: center;">
            <i class="fas fa-info-circle fa-3x" style="color: #3B82F6; margin-bottom: 15px;"></i>
            <h4 style="margin:0 0 10px 0;">Evaluasi Belum Dihitung</h4>
            <p style="margin:0 0 20px 0;">Data keputusan manual sudah tersedia, tetapi perhitungan evaluasi akurasi belum dijalankan.</p>
            <?php if (!$isArsip && in_array($role, ['admin', 'petugas'])): ?>
            <form method="POST">
                <button type="submit" name="hitung_evaluasi" class="btn btn-primary" style="font-size:16px; padding: 12px 25px;">
                    <i class="fas fa-cogs"></i> Jalankan Proses Evaluasi
                </button>
            </form>
            <?php endif; ?>
        </div>
    <?php else: ?>
        
        <!-- DASHBOARD METRICS -->
        <div class="row mb-4">
            <!-- SAW Metrics -->
            <div class="col-lg-6 mb-3">
                <div class="card" style="border-top: 4px solid #3B82F6; height: 100%;">
                    <div class="card-header" style="background: #EFF6FF; border-bottom: 1px solid #BFDBFE;">
                        <h3 class="card-title" style="color: #1E40AF;"><i class="fas fa-calculator"></i> Performa SAW</h3>
                    </div>
                    <div class="card-body">
                        <div class="row text-center" style="margin-bottom: 20px;">
                            <div class="col-6">
                                <h2 style="font-size:26px; color:#2563EB; margin:0;"><?= number_format($evaluasiSAW['exact_match_pct'], 1) ?>%</h2>
                                <p style="color:#6B7280; font-size:13px; margin:0; font-weight:500;">Exact Match</p>
                            </div>
                            <div class="col-6">
                                <h2 style="font-size:26px; color:#059669; margin:0;"><?= number_format($evaluasiSAW['top_n_match_pct'], 1) ?>%</h2>
                                <p style="color:#6B7280; font-size:13px; margin:0; font-weight:500;">Top-N Match</p>
                            </div>
                        </div>
                        <div style="text-align:center; padding-top:15px; border-top: 1px dashed #E5E7EB;">
                            <p style="margin:0; color:#4B5563; font-size:14px;">Spearman Correlation (ρ)</p>
                            <h3 style="margin:5px 0 0; color:#111827; font-size:24px;"><?= number_format($evaluasiSAW['spearman_correlation'], 4) ?></h3>
                            <div style="width: 100%; background: #E5E7EB; height: 8px; border-radius: 4px; margin-top:10px;">
                                <?php $wSaw = max(0, min(100, $evaluasiSAW['spearman_correlation'] * 100)); ?>
                                <div style="width: <?= $wSaw ?>%; background: #3B82F6; height: 100%; border-radius: 4px;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- VIKOR Metrics -->
            <div class="col-lg-6 mb-3">
                <div class="card" style="border-top: 4px solid #F59E0B; height: 100%;">
                    <div class="card-header" style="background: #FEF3C7; border-bottom: 1px solid #FDE68A;">
                        <h3 class="card-title" style="color: #92400E;"><i class="fas fa-square-root-alt"></i> Performa VIKOR</h3>
                    </div>
                    <div class="card-body">
                        <div class="row text-center" style="margin-bottom: 20px;">
                            <div class="col-6">
                                <h2 style="font-size:26px; color:#D97706; margin:0;"><?= number_format($evaluasiVIKOR['exact_match_pct'], 1) ?>%</h2>
                                <p style="color:#6B7280; font-size:13px; margin:0; font-weight:500;">Exact Match</p>
                            </div>
                            <div class="col-6">
                                <h2 style="font-size:26px; color:#059669; margin:0;"><?= number_format($evaluasiVIKOR['top_n_match_pct'], 1) ?>%</h2>
                                <p style="color:#6B7280; font-size:13px; margin:0; font-weight:500;">Top-N Match</p>
                            </div>
                        </div>
                        <div style="text-align:center; padding-top:15px; border-top: 1px dashed #E5E7EB;">
                            <p style="margin:0; color:#4B5563; font-size:14px;">Spearman Correlation (ρ)</p>
                            <h3 style="margin:5px 0 0; color:#111827; font-size:24px;"><?= number_format($evaluasiVIKOR['spearman_correlation'], 4) ?></h3>
                            <div style="width: 100%; background: #E5E7EB; height: 8px; border-radius: 4px; margin-top:10px;">
                                <?php $wVikor = max(0, min(100, $evaluasiVIKOR['spearman_correlation'] * 100)); ?>
                                <div style="width: <?= $wVikor ?>%; background: #F59E0B; height: 100%; border-radius: 4px;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- VISUAL COMPARISON TABLE -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Tabel Detail Perbandingan Ranking</h3>
            </div>
            <div class="card-body">
                <div class="alert alert-info-custom" style="padding: 10px 15px; font-size: 13px; margin-bottom: 20px;">
                    <i class="fas fa-lightbulb"></i> Tabel ini memperlihatkan posisi tiap alternatif menurut perhitungan Sistem (SAW & VIKOR) dibandingkan dengan Keputusan Manual Dinsos.
                </div>
                
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead style="background: var(--bg-main);">
                            <tr>
                                <th>Alternatif</th>
                                <th style="text-align:center; background:#EFF6FF;">Rank SAW</th>
                                <th style="text-align:center; background:#FEF3C7;">Rank VIKOR</th>
                                <th style="text-align:center; background:#ECFDF5; border-left: 2px solid #ccc;">Manual Rank</th>
                                <th style="text-align:center;">Komparasi SAW</th>
                                <th style="text-align:center;">Komparasi VIKOR</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if (isset($evaluasiSAW['detail_data']['detail'])) {
                                $details = $evaluasiSAW['detail_data']['detail'];
                                $vikMap = [];
                                foreach ($evaluasiVIKOR['detail_data']['detail'] as $v) {
                                    $vikMap[$v['alternatif_id']] = $v;
                                }
                                
                                foreach ($details as $d): 
                                    $altId = $d['alternatif_id'];
                                    $v = $vikMap[$altId];
                                    
                                    $sDiff = $d['diff'];
                                    $vDiff = $v['diff'];
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($d['nama_kk']) ?></td>
                                <td style="text-align:center; font-weight:bold; color:#1E40AF;"><?= $d['system_rank'] ?? '-' ?></td>
                                <td style="text-align:center; font-weight:bold; color:#92400E;"><?= $v['system_rank'] ?? '-' ?></td>
                                <td style="text-align:center; font-weight:bold; color:#065F46; border-left: 2px solid #ccc;"><?= $d['manual_rank'] ?? '-' ?></td>
                                
                                <td style="text-align:center;">
                                    <?php if ($sDiff === 0): ?>
                                        <span class="badge badge-status-aktif">✅ Cocok</span>
                                    <?php elseif ($sDiff !== null): ?>
                                        <span style="color: <?= $sDiff > 2 ? 'red' : 'orange' ?>; font-weight:bold;">±<?= $sDiff ?></span>
                                    <?php endif; ?>
                                </td>
                                
                                <td style="text-align:center;">
                                    <?php if ($vDiff === 0): ?>
                                        <span class="badge badge-status-aktif">✅ Cocok</span>
                                    <?php elseif ($vDiff !== null): ?>
                                        <span style="color: <?= $vDiff > 2 ? 'red' : 'orange' ?>; font-weight:bold;">±<?= $vDiff ?></span>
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
