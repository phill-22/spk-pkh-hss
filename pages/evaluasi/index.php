<?php
// pages/evaluasi/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/Evaluasi.php';

$periodeModel = new Periode();
$evalModel = new Evaluasi();

$activePeriodes = $periodeModel->getActive();
$selectedPeriodeId = $_GET['periode_id'] ?? ($activePeriodes[0]['id'] ?? null);

$hasManualData = false;
$evaluasiSaved = [];
$evaluasiSAW = null;
$evaluasiVIKOR = null;

if ($selectedPeriodeId) {
    $hasManualData = $evalModel->hasManualData($selectedPeriodeId);
    
    // Handle Hitung Evaluasi Action
    if (isset($_POST['hitung_evaluasi']) && $hasManualData && in_array($role, ['admin', 'petugas'])) {
        $evalModel->evaluateAndSave($selectedPeriodeId);
        $auth->logActivity($_SESSION['user_id'], 'EVALUATE', "Menghitung evaluasi akurasi periode $selectedPeriodeId");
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
    <?php if (!$hasManualData && in_array($role, ['admin', 'petugas'])): ?>
    <div class="page-actions">
        <a href="input_manual.php?periode_id=<?= $selectedPeriodeId ?>" class="btn btn-warning">
            <i class="fas fa-edit"></i> Input Data Keputusan Manual
        </a>
    </div>
    <?php elseif (in_array($role, ['admin', 'petugas'])): ?>
    <div class="page-actions">
        <a href="input_manual.php?periode_id=<?= $selectedPeriodeId ?>" class="btn btn-outline-secondary" style="background:#fff;border:1px solid #ccc;color:#333;margin-right:10px;padding:8px 15px;border-radius:4px;">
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
    <?php if (!$hasManualData): ?>
        <div class="alert alert-warning" style="background: #FFFBEB; border-color: #FCD34D; color: #92400E; padding: 30px; text-align: center;">
            <i class="fas fa-database fa-3x" style="color: #F59E0B; margin-bottom: 15px;"></i>
            <h4 style="margin:0 0 10px 0;">Data Keputusan Manual Belum Tersedia</h4>
            <p style="margin:0 0 20px 0;">Untuk dapat mengevaluasi akurasi sistem, Anda perlu menginputkan data riil / keputusan akhir dari Dinas Sosial sebagai parameter pembanding standar kebenaran (Ground Truth).</p>
            <?php if (in_array($role, ['admin', 'petugas'])): ?>
                <a href="input_manual.php?periode_id=<?= $selectedPeriodeId ?>" class="btn btn-primary" style="font-size:16px; padding: 12px 25px;">Mulai Input Data Manual</a>
            <?php endif; ?>
        </div>
    <?php elseif (empty($evaluasiSaved)): ?>
        <div class="alert alert-info" style="padding: 30px; text-align: center;">
            <i class="fas fa-info-circle fa-3x" style="color: #3B82F6; margin-bottom: 15px;"></i>
            <h4 style="margin:0 0 10px 0;">Evaluasi Belum Dihitung</h4>
            <p style="margin:0 0 20px 0;">Data keputusan manual sudah tersedia, tetapi perhitungan evaluasi akurasi belum dijalankan.</p>
            <?php if (in_array($role, ['admin', 'petugas'])): ?>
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
            <div class="col-md-6">
                <div class="card" style="border-top: 4px solid #3B82F6; height: 100%;">
                    <div class="card-header" style="background: #EFF6FF; border-bottom: 1px solid #BFDBFE;">
                        <h3 class="card-title" style="color: #1E40AF;"><i class="fas fa-calculator"></i> Performa SAW</h3>
                    </div>
                    <div class="card-body">
                        <div style="display:flex; justify-content:space-around; text-align:center; margin-bottom: 20px;">
                            <div>
                                <h2 style="font-size:36px; color:#2563EB; margin:0;"><?= number_format($evaluasiSAW['exact_match_pct'], 1) ?>%</h2>
                                <p style="color:#6B7280; font-size:13px; margin:0; font-weight:500;">Exact Match</p>
                            </div>
                            <div>
                                <h2 style="font-size:36px; color:#059669; margin:0;"><?= number_format($evaluasiSAW['top_n_match_pct'], 1) ?>%</h2>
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
            <div class="col-md-6">
                <div class="card" style="border-top: 4px solid #F59E0B; height: 100%;">
                    <div class="card-header" style="background: #FEF3C7; border-bottom: 1px solid #FDE68A;">
                        <h3 class="card-title" style="color: #92400E;"><i class="fas fa-square-root-alt"></i> Performa VIKOR</h3>
                    </div>
                    <div class="card-body">
                        <div style="display:flex; justify-content:space-around; text-align:center; margin-bottom: 20px;">
                            <div>
                                <h2 style="font-size:36px; color:#D97706; margin:0;"><?= number_format($evaluasiVIKOR['exact_match_pct'], 1) ?>%</h2>
                                <p style="color:#6B7280; font-size:13px; margin:0; font-weight:500;">Exact Match</p>
                            </div>
                            <div>
                                <h2 style="font-size:36px; color:#059669; margin:0;"><?= number_format($evaluasiVIKOR['top_n_match_pct'], 1) ?>%</h2>
                                <p style="color:#6B7280; font-size:13px; margin:0; font-weight:500;">Top-N Match</p>
                            </div>
                        </div>
                        <div style="text-align:center; padding-top:15px; border-top: 1px dashed #E5E7EB;">
                            <p style="margin:0; color:#4B5563; font-size:14px;">Spearman Correlation (ρ)</p>
                            <h3 style="margin:5px 0 0; color:#111827; font-size:24px;"><?= number_format($evaluasiVIKOR['spearman_correlation'], 4) ?></h3>
                            <div style="width: 100%; background: #E5E7EB; height: 8px; border-radius: 4px; margin-top:10px;">
                                <?php $wVik = max(0, min(100, $evaluasiVIKOR['spearman_correlation'] * 100)); ?>
                                <div style="width: <?= $wVik ?>%; background: #F59E0B; height: 100%; border-radius: 4px;"></div>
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
                                <th style="text-align:center; background:#ECFDF5; border-left: 2px solid #ccc;">Rank Manual (Dinsos)</th>
                                <th style="text-align:center;">Selisih SAW</th>
                                <th style="text-align:center;">Selisih VIKOR</th>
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
