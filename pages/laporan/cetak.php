<?php
// pages/laporan/cetak.php
session_start();
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Laporan.php';

$type = $_GET['type'] ?? '';
$periodeId = $_GET['periode_id'] ?? null;

// Allow some reports to skip periodeId if they are global (like trend)
// But most require it.
if (!$periodeId && $type !== 'grafik_tren') {
    die("Parameter periode tidak lengkap.");
}

require_once __DIR__ . '/../../classes/Periode.php';
$periodeModel = new Periode();
$periodeStrClean = 'Semua_Periode';
$periodeNama = 'Semua Periode';

if ($periodeId) {
    $periodeInfo = $periodeModel->getById($periodeId);
    $bulanNamaArr = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $strBulan = isset($periodeInfo['bulan']) ? ($bulanNamaArr[(int)$periodeInfo['bulan']] ?? '') : '';
    $strTahun = $periodeInfo['tahun'] ?? '';
    $periodeStr = trim($strBulan . ' ' . $strTahun);
    if (empty($periodeStr)) {
        $periodeStr = $periodeInfo['nama'] ?? "ID $periodeId";
    }
    $periodeNama = 'Periode ' . $periodeStr;
    $periodeStrClean = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $periodeStr);
}

$laporanModel = new Laporan();
$html = '';
$filename = 'laporan.pdf';
$orientation = 'portrait';

switch ($type) {
    case 'calon_penerima':
        $html = $laporanModel->generateLaporanCalonPenerima($periodeId);
        $filename = "Laporan_Calon_Penerima_$periodeStrClean.pdf";
        $orientation = 'portrait';
        break;

    case 'calon_penerima_petugas':
        $wilayah = $_SESSION['wilayah'] ?? 'Semua Wilayah';
        $html = $laporanModel->generateLaporanCalonPetugas($periodeId, $wilayah);
        $filename = "Laporan_Calon_Penerima_Wilayah_{$wilayah}_$periodeStrClean.pdf";
        $orientation = 'landscape';
        break;

    case 'nilai_mentah':
        $html = $laporanModel->generateLaporanNilaiMentah($periodeId);
        $filename = "Laporan_Nilai_Mentah_$periodeStrClean.pdf";
        $orientation = 'landscape';
        break;

    case 'matriks_konversi':
        $html = $laporanModel->generateLaporanMatriksKonversi($periodeId);
        $filename = "Laporan_Matriks_Konversi_$periodeStrClean.pdf";
        $orientation = 'landscape';
        break;

    case 'hasil_saw':
        $html = $laporanModel->generateLaporanSAW($periodeId);
        $filename = "Laporan_Hasil_SAW_$periodeStrClean.pdf";
        $orientation = 'landscape';
        break;

    case 'hasil_vikor':
        $html = $laporanModel->generateLaporanVIKOR($periodeId);
        $filename = "Laporan_Hasil_VIKOR_$periodeStrClean.pdf";
        $orientation = 'landscape';
        break;
        
    case 'hasil_borda':
        $html = $laporanModel->generateLaporanHasilAkhirBorda($periodeId);
        $filename = "Laporan_Hasil_Integrasi_Borda_$periodeStrClean.pdf";
        $orientation = 'landscape';
        break;

    case 'penetapan_kuota':
        $html = $laporanModel->generateLaporanPenetapanKuota($periodeId);
        $filename = "Laporan_Penetapan_Kuota_$periodeStrClean.pdf";
        $orientation = 'portrait';
        break;

    case 'berita_acara':
        $html = $laporanModel->generateBeritaAcara($periodeId);
        $filename = "Berita_Acara_Keputusan_$periodeStrClean.pdf";
        $orientation = 'portrait';
        break;

    default:
        die("Jenis laporan tidak valid.");
}

$formattedType = ucwords(str_replace('_', ' ', $type));
$auth->logActivity($_SESSION['user_id'], 'CETAK_LAPORAN', "Mencetak Laporan $formattedType untuk $periodeNama");

// Clean filename for HTML title fallback
$titleClean = str_replace('.pdf', '', $filename);
$titleCleanHtml = str_replace('_', ' ', $titleClean);

if (stripos($html, '<title>') !== false) {
    $html = preg_replace('/<title>.*?<\/title>/is', '<title>' . htmlspecialchars($titleCleanHtml) . '</title>', $html);
} else {
    $html = str_replace('</head>', '<title>' . htmlspecialchars($titleCleanHtml) . '</title></head>', $html);
}

// Call the stream function which handles DomPDF or fallback to HTML window.print()
$laporanModel->streamPDF($html, $filename, $orientation);
