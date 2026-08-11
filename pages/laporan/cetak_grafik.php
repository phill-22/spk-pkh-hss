<?php
// pages/laporan/cetak_grafik.php
session_start();
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/Database.php';

$auth = new Auth();
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

$type = $_GET['type'] ?? '';
$periodeId = $_GET['periode_id'] ?? null;
$db = Database::getInstance();

$periodeNama = 'Semua Periode / Global';
if ($periodeId) {
    $p = $db->query("SELECT * FROM periode WHERE id = ?", [$periodeId])->fetch();
    if ($p) {
        $bulanNamaArr = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $periodeNama = 'Periode ' . ($bulanNamaArr[(int)$p['bulan']] ?? '') . ' ' . $p['tahun'];
    }
}
$periodeStrClean = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $periodeNama);

$html = '';
$title = 'Laporan Grafik';
$script = '';

require_once __DIR__ . '/../../classes/Laporan.php';
$laporan = new Laporan();
$kopSurat = $laporan->getKopSurat($p ?? null);
$html .= $kopSurat;
$html .= '<h3 style="text-align:center; font-family:Arial, sans-serif; text-decoration:underline; margin-top:20px; font-size:16pt; font-weight:bold;">LAPORAN GRAFIK STATISTIK</h3>';

if ($type === 'grafik_tren') {
    $title = "Laporan Grafik Jumlah Calon dan Kouta";
    $tahun = $_GET['tahun'] ?? date('Y');
    
    $trendDataRaw = $db->query("
        SELECT p.bulan, COUNT(a.id) as total_calon
        FROM periode p
        LEFT JOIN alternatif a ON p.id = a.periode_id
        WHERE p.tahun = ?
        GROUP BY p.bulan
    ", [$tahun])->fetchAll();
    
    $trendLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $trendTotal = array_fill(0, 12, 0);
    foreach ($trendDataRaw as $t) {
        $bulanIdx = (int)$t['bulan'] - 1;
        if ($bulanIdx >= 0 && $bulanIdx < 12) $trendTotal[$bulanIdx] = (int)$t['total_calon'];
    }
    
    $jsLabels = json_encode($trendLabels);
    $jsData = json_encode($trendTotal);

    $html .= "
        <div style='text-align:center; margin-bottom: 20px;'>
            <h3>Laporan Grafik Jumlah Calon dan Kouta (Tahun $tahun)</h3>
            <p>Data historis pergerakan pendaftar PKH setiap bulannya</p>
        </div>
        <div style='width: 80%; margin: 0 auto;'>
            <canvas id='myChart'></canvas>
        </div>
        <table style='width:60%; margin: 30px auto; border-collapse:collapse; border:1px solid #ccc; font-size:14px;'>
            <thead>
                <tr style='background:#f4f4f4;'>
                    <th style='border:1px solid #ccc; padding:8px;'>Bulan</th>
                    <th style='border:1px solid #ccc; padding:8px;'>Total Pendaftar</th>
                </tr>
            </thead>
            <tbody>";
    foreach($trendLabels as $idx => $bln) {
        $html .= "<tr>
                    <td style='border:1px solid #ccc; padding:8px; text-align:center;'>$bln $tahun</td>
                    <td style='border:1px solid #ccc; padding:8px; text-align:center;'>{$trendTotal[$idx]} KK</td>
                  </tr>";
    }
    $html .= "</tbody></table>";
    
    $script = "
        new Chart(document.getElementById('myChart'), {
            type: 'line',
            data: {
                labels: $jsLabels,
                datasets: [{
                    label: 'Total Calon Penerima',
                    data: $jsData,
                    borderColor: '#2563EB',
                    backgroundColor: 'rgba(37, 99, 235, 0.2)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: { animation: false, plugins: { legend: { position: 'bottom' } } }
        });
    ";
} elseif ($type === 'grafik_distribusi') {
    $title = "Laporan Grafik Status Kelayakan";
    if (!$periodeId) die("Periode wajib dipilih!");
    
    $vStats = $db->query("
        SELECT status, COUNT(*) as c 
        FROM verifikasi 
        WHERE periode_id = ? 
        GROUP BY status
    ", [$periodeId])->fetchAll();
    
    $totalDisetujui = 0; $totalDitolak = 0; $totalSurveiUlang = 0; $totalMenunggu = 0;
    
    foreach ($vStats as $st) {
        if ($st['status'] === 'disetujui') $totalDisetujui = $st['c'];
        if ($st['status'] === 'ditolak') $totalDitolak = $st['c'];
        if ($st['status'] === 'survei_ulang') $totalSurveiUlang = $st['c'];
    }
    $a = $db->query("SELECT COUNT(*) as c FROM alternatif WHERE periode_id=?", [$periodeId])->fetch();
    $totalMenunggu = $a['c'] - ($totalDisetujui + $totalDitolak + $totalSurveiUlang);
    if ($totalMenunggu < 0) $totalMenunggu = 0;

    $html .= "
        <div style='text-align:center; margin-bottom: 20px;'>
            <h3>Laporan Grafik Status Kelayakan Penerima PKH</h3>
            <p>$periodeNama</p>
        </div>
        <div style='width: 50%; margin: 0 auto; min-height: 400px;'>
            <canvas id='myChart'></canvas>
        </div>
        <div style='width:60%; margin: 20px auto; display:flex; justify-content:space-around; text-align:center; font-family:sans-serif;'>
            <div style='padding:15px; border:1px solid #ccc; border-radius:8px; width:22%;'>
                <div style='font-size:12px; color:#555;'>Disetujui</div>
                <div style='font-size:24px; font-weight:bold; color:#10B981;'>$totalDisetujui</div>
            </div>
            <div style='padding:15px; border:1px solid #ccc; border-radius:8px; width:22%;'>
                <div style='font-size:12px; color:#555;'>Ditolak</div>
                <div style='font-size:24px; font-weight:bold; color:#EF4444;'>$totalDitolak</div>
            </div>
            <div style='padding:15px; border:1px solid #ccc; border-radius:8px; width:22%;'>
                <div style='font-size:12px; color:#555;'>Survei Ulang</div>
                <div style='font-size:24px; font-weight:bold; color:#F59E0B;'>$totalSurveiUlang</div>
            </div>
            <div style='padding:15px; border:1px solid #ccc; border-radius:8px; width:22%;'>
                <div style='font-size:12px; color:#555;'>Menunggu</div>
                <div style='font-size:24px; font-weight:bold; color:#6B7280;'>$totalMenunggu</div>
            </div>
        </div>
    ";
    
    $script = "
        new Chart(document.getElementById('myChart'), {
            type: 'doughnut',
            data: {
                labels: ['Disetujui', 'Ditolak', 'Survei Ulang', 'Menunggu'],
                datasets: [{
                    data: [$totalDisetujui, $totalDitolak, $totalSurveiUlang, $totalMenunggu],
                    backgroundColor: ['#10B981', '#EF4444', '#F59E0B', '#9CA3AF'],
                    borderWidth: 1
                }]
            },
            options: { animation: false, plugins: { legend: { position: 'bottom' } } }
        });
    ";
} elseif ($type === 'grafik_wilayah') {
    $title = "Laporan Grafik Komposisi Kouta Wilayah";
    if (!$periodeId) die("Periode wajib dipilih!");
    
    $data = $db->query("
        SELECT k.nama as kecamatan, 
               COALESCE(SUM(CASE WHEN v.status = 'disetujui' THEN 1 ELSE 0 END), 0) as total_diterima
        FROM wilayah_kecamatan k
        LEFT JOIN alternatif a ON a.wilayah = k.nama AND a.periode_id = ?
        LEFT JOIN verifikasi v ON a.id = v.alternatif_id AND v.periode_id = a.periode_id
        GROUP BY k.id
        HAVING total_diterima > 0
        ORDER BY total_diterima DESC
    ", [$periodeId])->fetchAll();
    
    $labels = [];
    $values = [];
    foreach($data as $d) {
        $labels[] = $d['kecamatan'];
        $values[] = $d['total_diterima'];
    }
    
    $jsLabels = json_encode($labels);
    $jsData = json_encode($values);
    
    $html .= "
        <div style='text-align:center; margin-bottom: 20px;'>
            <h3>Laporan Grafik Komposisi Kouta Wilayah Penerima Bantuan</h3>
            <p>$periodeNama (Berdasarkan Status Kelayakan: Disetujui)</p>
        </div>
        <div style='width: 70%; margin: 0 auto; min-height: 400px;'>
            <canvas id='myChart'></canvas>
        </div>
    ";
    
    $script = "
        new Chart(document.getElementById('myChart'), {
            type: 'bar',
            data: {
                labels: $jsLabels,
                datasets: [{
                    label: 'Jumlah KK Disetujui',
                    data: $jsData,
                    backgroundColor: 'rgba(79, 70, 229, 0.8)',
                    borderColor: 'rgb(79, 70, 229)',
                    borderWidth: 1
                }]
            },
            options: { animation: false, plugins: { legend: { position: 'bottom' } } }
        });
    ";
} else {
    die("Jenis laporan tidak valid.");
}

$formattedType = ucwords(str_replace('_', ' ', $title));
$auth->logActivity($_SESSION['user_id'], 'CETAK_GRAFIK', "Mencetak $formattedType untuk $periodeNama");

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title . ' - ' . $periodeStrClean) ?></title>
    <style>
        body { font-family: 'Arial', sans-serif; padding: 30px; margin: 0 auto; max-width: 900px; color: #333; }
        @media print {
            body { max-width: none; padding: 0; }
            .no-print { display: none; }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <div class="no-print" style="text-align:right; margin-bottom:20px;">
        <button onclick="window.print()" style="padding:10px 20px; background:#2563EB; color:white; border:none; border-radius:5px; cursor:pointer; font-weight:bold;">
            Cetak (PDF / Printer)
        </button>
    </div>

    <?= $html ?>

    <div style="margin-top: 50px;">
        <?= $laporan->getTandaTangan($p ?? null) ?>
    </div>

    <div style="margin-top: 50px; text-align: center; font-size: 12px; color: #888;">
        Digenerate oleh Aplikasi SPK PKH - Hulu Sungai Selatan pada <?= date('d/m/Y H:i') ?>
    </div>

    <script>
        window.addEventListener('load', function() {
            <?= $script ?>
            
            // Auto trigger print dialog after chart is rendered
            setTimeout(function() {
                window.print();
            }, 800); // Wait for chart animation if any
        });
    </script>
</body>
</html>
