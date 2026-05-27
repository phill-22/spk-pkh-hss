<?php
// pages/perhitungan/perbandingan.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Periode.php';
$periodeModel = new Periode();
$activePeriodes = $periodeModel->getActive();
$selectedPeriodeId = $_GET['periode_id'] ?? ($activePeriodes[0]['id'] ?? null);

$hasilSaw = [];
$hasilVikor = [];
$gabungan = []; // To compare ranks side-by-side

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
            'nama_kk' => $s['nama_kk'],
            'saw_val' => $s['nilai_preferensi'],
            'saw_rank' => $s['ranking']
        ];
    }
    
    foreach ($vikor_raw as $v) {
        if (!isset($altMap[$v['alt_id']])) {
            $altMap[$v['alt_id']] = ['nama_kk' => $v['nama_kk']];
        }
        $altMap[$v['alt_id']]['vikor_val'] = $v['nilai_q'];
        $altMap[$v['alt_id']]['vikor_rank'] = $v['ranking'];
        $altMap[$v['alt_id']]['vikor_kompromi'] = $v['is_kompromi'];
    }
    
    $gabungan = array_values($altMap);
    
    // Sort combined primarily by VIKOR rank, then SAW rank
    usort($gabungan, function($a, $b) {
        $rA = $a['vikor_rank'] ?? 9999;
        $rB = $b['vikor_rank'] ?? 9999;
        if ($rA === $rB) {
            $sA = $a['saw_rank'] ?? 9999;
            $sB = $b['saw_rank'] ?? 9999;
            return $sA <=> $sB;
        }
        return $rA <=> $rB;
    });
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-balance-scale"></i> Perbandingan SAW vs VIKOR</h2>
        <p class="page-subtitle">Bandingkan hasil ranking dari metode SAW dan VIKOR secara langsung</p>
    </div>
</div>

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

<?php if (empty($saw_raw) || empty($vikor_raw)): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i> Data hasil perhitungan SAW atau VIKOR untuk periode ini belum disimpan ke database. 
        Silakan lakukan perhitungan pada menu SAW dan VIKOR lalu klik <strong>Simpan Hasil</strong>.
    </div>
<?php else: ?>
    
    <div class="card">
        <div class="card-header"><h3 class="card-title">Matriks Perbandingan Ranking</h3></div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead style="background: var(--bg-main);">
                        <tr>
                            <th rowspan="2" style="vertical-align: middle;">Calon Penerima (Alternatif)</th>
                            <th colspan="2" style="text-align: center; background: #DBEAFE;">Metode SAW</th>
                            <th colspan="2" style="text-align: center; background: #FEF08A;">Metode VIKOR</th>
                            <th rowspan="2" style="vertical-align: middle; text-align: center;">Selisih Ranking</th>
                        </tr>
                        <tr>
                            <th style="text-align: center;">Nilai (V)</th>
                            <th style="text-align: center; font-weight: bold;">Rank</th>
                            <th style="text-align: center;">Indeks (Q)</th>
                            <th style="text-align: center; font-weight: bold;">Rank</th>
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
                            
                            <td style="text-align: center;"><?= $hasSaw ? round($g['saw_val'], 5) : '-' ?></td>
                            <td style="text-align: center; font-weight: bold; font-size: 16px;"><?= $hasSaw ? $g['saw_rank'] : '-' ?></td>
                            
                            <td style="text-align: center;"><?= $hasVikor ? round($g['vikor_val'], 5) : '-' ?></td>
                            <td style="text-align: center; font-weight: bold; font-size: 16px;"><?= $hasVikor ? $g['vikor_rank'] : '-' ?></td>
                            
                            <td style="text-align: center; font-weight: bold; color: <?= $diff > 0 ? 'red' : 'green' ?>;">
                                <?= $diff ?>
                            </td>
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
