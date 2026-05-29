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

require_once __DIR__ . '/../../classes/Periode.php';
$periodeModel = new Periode();
$periodeInfo = $periodeModel->getById($periodeId);
$periodeNama = $periodeInfo ? 'Periode ' . $periodeInfo['nama'] : "Periode ID $periodeId";

if (!$periodeId || !$type) {
    die("Parameter tidak lengkap.");
}

$laporanModel = new Laporan();
$html = '';
$filename = 'laporan.pdf';
$orientation = 'portrait';

switch ($type) {
    case 'saw':
        $html = $laporanModel->generateLaporanSAW($periodeId);
        $filename = "Laporan_Ranking_SAW_Periode_$periodeId.pdf";
        $orientation = 'landscape';
        break;
        
    case 'vikor':
        $html = $laporanModel->generateLaporanVIKOR($periodeId);
        $filename = "Laporan_Ranking_VIKOR_Periode_$periodeId.pdf";
        $orientation = 'landscape';
        break;
        
    case 'evaluasi':
        $html = $laporanModel->generateLaporanEvaluasi($periodeId);
        $filename = "Laporan_Evaluasi_Akurasi_Periode_$periodeId.pdf";
        $orientation = 'portrait';
        break;
        
    case 'berita_acara':
        $html = $laporanModel->generateBeritaAcara($periodeId);
        $filename = "Berita_Acara_Penetapan_Periode_$periodeId.pdf";
        $orientation = 'portrait';
        break;

    // 8 NEW REPORTS
    case 'calon_ditolak':
        $html = $laporanModel->generateLaporanCalonDitolak($periodeId);
        $filename = "Laporan_Calon_Ditolak_Periode_$periodeId.pdf";
        $orientation = 'portrait';
        break;

    case 'survei_ulang':
        $html = $laporanModel->generateLaporanSurveiUlang($periodeId);
        $filename = "Laporan_Survei_Ulang_Periode_$periodeId.pdf";
        $orientation = 'portrait';
        break;

    case 'matriks_awal':
        $html = $laporanModel->generateLaporanMatriksAwal($periodeId);
        $filename = "Laporan_Matriks_Awal_Periode_$periodeId.pdf";
        $orientation = 'landscape';
        break;

    case 'komparasi':
        $html = $laporanModel->generateLaporanKomparasi($periodeId);
        $filename = "Laporan_Komparasi_SAW_VIKOR_Periode_$periodeId.pdf";
        $orientation = 'portrait';
        break;

    case 'solusi_kompromi':
        $html = $laporanModel->generateLaporanSolusiKompromi($periodeId);
        $filename = "Laporan_Solusi_Kompromi_VIKOR_Periode_$periodeId.pdf";
        $orientation = 'portrait';
        break;

    case 'keputusan_manual':
        $html = $laporanModel->generateLaporanKeputusanManual($periodeId);
        $filename = "Laporan_Keputusan_Manual_Periode_$periodeId.pdf";
        $orientation = 'portrait';
        break;

    case 'statistik_kelayakan':
        $html = $laporanModel->generateLaporanStatistikKelayakan($periodeId);
        $filename = "Laporan_Statistik_Kelayakan_Periode_$periodeId.pdf";
        $orientation = 'portrait';
        break;

    case 'riwayat_verifikasi':
        $html = $laporanModel->generateLaporanRiwayatVerifikasi($periodeId);
        $filename = "Laporan_Riwayat_Verifikasi_Periode_$periodeId.pdf";
        $orientation = 'landscape';
        break;
        
    default:
        die("Jenis laporan tidak valid.");
}

$formattedType = ucwords(str_replace('_', ' ', $type));
$auth->logActivity($_SESSION['user_id'], 'CETAK_LAPORAN', "Mencetak Laporan $formattedType untuk $periodeNama");

// Output PDF or trigger fallback print
$laporanModel->streamPDF($html, $filename, $orientation);
