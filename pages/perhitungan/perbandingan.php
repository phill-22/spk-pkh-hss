<?php
// pages/perhitungan/perbandingan.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'pimpinan']);


$selectedPeriodeId = $globalPeriodeId ?? null;

$hasilSaw = [];
$hasilVikor = [];
$gabungan = []; // To compare ranks side-by-side

require_once __DIR__ . '/../../classes/Evaluasi.php';
$evalModel = new Evaluasi();

if ($selectedPeriodeId) {
    $db = Database::getInstance();
    
    // Get SAW results
    $saw_raw = $db->query(
        "SELECT a.id as alt_id, a.nama_kk, h.nilai_preferensi, h.ranking 
         FROM hasil_saw h 
         JOIN alternatif a ON h.alternatif_id = a.id 
         WHERE h.periode_id = ? 
         ORDER BY h.ranking ASC",
        [$selectedPeriodeId]
    )->fetchAll();
    
    // Get VIKOR results
    $vikor_raw = $db->query(
        "SELECT a.id as alt_id, a.nama_kk, h.nilai_q, h.ranking, h.is_kompromi 
         FROM hasil_vikor h 
         JOIN alternatif a ON h.alternatif_id = a.id 
         WHERE h.periode_id = ? 
         ORDER BY h.ranking ASC",
        [$selectedPeriodeId]
    )->fetchAll();
    
    // Combine for comparison by Alternatif ID
    $altMap = [];
    foreach ($saw_raw as $s) {
        $altMap[$s['alt_id']] = [
            'alternatif_id' => $s['alt_id'],
            'nama_kk' => $s['nama_kk'],
            'saw_val' => $s['nilai_preferensi'],
            'saw_rank' => $s['ranking']
        ];
    }
    
    foreach ($vikor_raw as $v) {
        if (!isset($altMap[$v['alt_id']])) {
            $altMap[$v['alt_id']] = ['alternatif_id' => $v['alt_id'], 'nama_kk' => $v['nama_kk']];
        }
        $altMap[$v['alt_id']]['vikor_val'] = $v['nilai_q'];
        $altMap[$v['alt_id']]['vikor_rank'] = $v['ranking'];
        $altMap[$v['alt_id']]['vikor_kompromi'] = $v['is_kompromi'];
    }
    
    $totalAlt = count($altMap);
    $gabungan = array_values($altMap);
    
    // Calculate Borda Score and Ranking
    foreach ($gabungan as &$g) {
        $rSaw = isset($g['saw_rank']) ? $g['saw_rank'] : $totalAlt;
        $rVikor = isset($g['vikor_rank']) ? $g['vikor_rank'] : $totalAlt;
        
        $bordaSaw = ($totalAlt - $rSaw) + 1;
        $bordaVikor = ($totalAlt - $rVikor) + 1;
        
        $g['borda_saw'] = $bordaSaw;
        $g['borda_vikor'] = $bordaVikor;
        $g['skor_borda'] = $bordaSaw + $bordaVikor;
    }
    unset($g);
    
    // Sort primarily by Borda Score (Descending), then VIKOR Rank (Ascending)
    usort($gabungan, function($a, $b) {
        if ($a['skor_borda'] === $b['skor_borda']) {
            $rA = $a['vikor_rank'] ?? 9999;
            $rB = $b['vikor_rank'] ?? 9999;
            return $rA <=> $rB;
        }
        return $b['skor_borda'] <=> $a['skor_borda'];
    });
    
    // Assign new rank
    $rank = 1;
    foreach ($gabungan as &$g) {
        $g['borda_rank'] = $rank++;
    }
    unset($g);

    // Handle Save Borda
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_borda'])) {
        $data_to_save = [];
        foreach ($gabungan as $g) {
            $data_to_save[] = [
                'alternatif_id' => $g['alternatif_id'],
                'skor_borda' => $g['skor_borda'],
                'ranking' => $g['borda_rank']
            ];
        }
        $evalModel->saveHasilAkhir($selectedPeriodeId, $data_to_save);
        
        $auth->logActivity($_SESSION['user_id'], 'INTEGRASI', "Menyimpan Hasil Integrasi SAW dan VIKOR (Borda)");
        header("Location: perbandingan.php?msg=saved");
        exit;
    }
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-balance-scale"></i> Perbandingan SAW vs VIKOR</h2>
        <p class="page-subtitle">Bandingkan hasil ranking dari metode SAW dan VIKOR secara langsung</p>
    </div>
</div>


<?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Hasil Integrasi (Borda) berhasil disimpan! Anda sekarang dapat melakukan penyesuaian manual di menu Evaluasi.</div>
<?php endif; ?>

<?php if ($globalPeriodeId === 'all'): ?>
    <div class="card" style="border-top: 4px solid var(--warning);">
        <div class="card-body" style="text-align: center; padding: 40px 20px;">
            <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: var(--warning); margin-bottom: 20px;"></i>
            <h3>Mode Semua Periode Aktif</h3>
            <p style="color: var(--text-secondary); max-width: 600px; margin: 0 auto;">
                Untuk melihat perbandingan hasil, silakan pilih <strong>satu periode spesifik</strong> melalui menu di pojok kanan atas layar.
            </p>
        </div>
    </div>
<?php elseif (empty($saw_raw) || empty($vikor_raw)): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i> Data hasil perhitungan SAW atau VIKOR untuk periode ini belum disimpan ke database. 
        Silakan lakukan perhitungan pada menu SAW dan VIKOR lalu klik <strong>Simpan Hasil</strong>.
    </div>
<?php else: ?>
    
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h3 class="card-title">Matriks Perbandingan & Integrasi Borda</h3>
            <form method="POST">
                <button type="submit" name="simpan_borda" class="btn btn-success">
                    <i class="fas fa-save"></i> Simpan Hasil Integrasi
                </button>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered datatable">
                    <thead style="background: var(--bg-main);">
                        <tr>
                            <th style="vertical-align: middle;">Calon Penerima (Alternatif)</th>
                            <th style="text-align: center; background: #DBEAFE; font-weight: bold;">Skor SAW</th>
                            <th style="text-align: center; background: #DBEAFE; font-weight: bold;">Rank SAW</th>
                            <th style="text-align: center; background: #FEF08A; font-weight: bold;">Skor VIKOR (Q)</th>
                            <th style="text-align: center; background: #FEF08A; font-weight: bold;">Rank VIKOR</th>
                            <th style="vertical-align: middle; text-align: center;">Selisih Rank</th>
                            <th style="text-align: center; background: #E0E7FF; font-weight: bold;">Poin Borda (dari SAW)</th>
                            <th style="text-align: center; background: #FEF9C3; font-weight: bold;">Poin Borda (dari VIKOR)</th>
                            <th style="text-align: center; background: #ECFDF5; font-weight: bold;">Total Skor Borda</th>
                            <th style="text-align: center; background: #ECFDF5; font-weight: bold;">Ranking Integrasi (Final)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gabungan as $g): 
                            $hasSaw = isset($g['saw_rank']);
                            $hasVikor = isset($g['vikor_rank']);
                            $diff = ($hasSaw && $hasVikor) ? abs($g['saw_rank'] - $g['vikor_rank']) : '-';
                            
                            $rowColor = '';
                            if ($diff !== '-' && $diff > 2) {
                                $rowColor = 'background: #FEF2F2;'; // Reddish if high rank difference
                            } elseif ($diff === 0) {
                                $rowColor = 'background: #F0FDF4;'; // Greenish if exactly same
                            }
                        ?>
                        <tr style="<?= $rowColor ?>">
                            <td>
                                <strong><?= htmlspecialchars($g['nama_kk']) ?></strong>
                                <?php if ($hasVikor && $g['vikor_kompromi']): ?>
                                    <span class="badge badge-status-aktif" style="float:right;">⭐ Kompromi</span>
                                <?php endif; ?>
                            </td>
                            
                            <td style="text-align: center;"><?= $hasSaw ? number_format($g['saw_val'], 4) : '-' ?></td>
                            <td style="text-align: center; font-weight: bold; font-size: 16px;"><?= $hasSaw ? $g['saw_rank'] : '-' ?></td>
                            <td style="text-align: center;"><?= $hasVikor ? number_format($g['vikor_val'], 4) : '-' ?></td>
                            <td style="text-align: center; font-weight: bold; font-size: 16px;"><?= $hasVikor ? $g['vikor_rank'] : '-' ?></td>
                            
                            <td style="text-align: center; font-weight: bold; color: <?= $diff > 0 ? 'red' : 'green' ?>;">
                                <?= $diff ?>
                            </td>
                            
                            <td style="text-align: center; color: #4338CA;"><?= $g['borda_saw'] ?></td>
                            <td style="text-align: center; color: #A16207;"><?= $g['borda_vikor'] ?></td>
                            <td style="text-align: center; font-weight: bold; font-size: 16px; color: #047857;"><?= $g['skor_borda'] ?></td>
                            <td style="text-align: center; font-weight: bold; font-size: 18px; color: #065F46; background: #F0FDF4; border-left: 2px solid #34D399;"><?= $g['borda_rank'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="alert alert-info-custom" style="margin-top: 20px;">
                <i class="fas fa-info-circle"></i> <strong>Catatan:</strong> 
                Selisih ranking = 0 (berwarna hijau) menunjukkan bahwa kedua metode menghasilkan peringkat yang sama untuk alternatif tersebut. 
                Selisih yang besar (berwarna merah) menunjukkan sensitivitas perbedaan metode evaluasi.
            </div>

            <?php
            // Compute Kesimpulan
            $sawTop1 = null;
            $vikorTop1 = null;
            $sameRankCount = 0;
            $totalAlt = count($gabungan);

            foreach ($gabungan as $g) {
                if (isset($g['saw_rank']) && $g['saw_rank'] == 1) {
                    $sawTop1 = $g['nama_kk'];
                }
                if (isset($g['vikor_rank']) && $g['vikor_rank'] == 1) {
                    $vikorTop1 = $g['nama_kk'];
                }
                if (isset($g['saw_rank']) && isset($g['vikor_rank']) && $g['saw_rank'] === $g['vikor_rank']) {
                    $sameRankCount++;
                }
            }

            $similarityPercentage = $totalAlt > 0 ? round(($sameRankCount / $totalAlt) * 100) : 0;
            ?>

            <div class="card" style="margin-top: 20px; border: 1px solid var(--border-light); border-left: 5px solid var(--primary); border-radius: 8px;">
                <div class="card-body" style="padding: 20px;">
                    <h4 style="margin: 0 0 15px 0; font-size: 16px; color: var(--primary);">
                        <i class="fas fa-lightbulb"></i> Kesimpulan Perbandingan
                    </h4>
                    <p style="margin: 0 0 10px 0; font-size: 14px; color: var(--text-primary);">
                        Berdasarkan perbandingan hasil antara metode <strong>SAW</strong> dan <strong>VIKOR</strong> pada periode ini, dapat disimpulkan bahwa:
                    </p>
                    <ul style="margin: 0; padding-left: 20px; font-size: 14px; color: var(--text-secondary); line-height: 1.8;">
                        <li>Prioritas utama (Peringkat 1) menurut <strong>SAW</strong> adalah <strong><?= htmlspecialchars($sawTop1 ?? '-') ?></strong>.</li>
                        <li>Prioritas utama (Peringkat 1) menurut <strong>VIKOR</strong> adalah <strong><?= htmlspecialchars($vikorTop1 ?? '-') ?></strong>.</li>
                        
                        <?php if ($sawTop1 === $vikorTop1 && $sawTop1 !== null): ?>
                            <li><strong style="color: #10B981;">Kedua metode merekomendasikan hasil yang sama</strong> untuk penerima prioritas tertinggi, yang mengonfirmasi bahwa <strong><?= htmlspecialchars($sawTop1) ?></strong> sangat layak diprioritaskan.</li>
                        <?php else: ?>
                            <li>Terdapat <strong>perbedaan rekomendasi</strong> prioritas utama antara metode SAW dan VIKOR. Hal ini wajar terjadi karena VIKOR mempertimbangkan nilai kompromi dan kedekatan dengan solusi ideal (S* dan R*), sedangkan SAW menggunakan skema penjumlahan terbobot murni secara linear.</li>
                        <?php endif; ?>
                        
                        <li>Terdapat <strong><?= $sameRankCount ?> dari <?= $totalAlt ?></strong> alternatif (sekitar <strong><?= $similarityPercentage ?>%</strong>) yang menempati peringkat yang sama persis di kedua metode. Semakin tinggi persentasenya, semakin konsisten hasil dari kedua metode tersebut terhadap dataset ini.</li>
                    </ul>
                </div>
            </div>

        </div>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
