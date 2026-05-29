<?php
// pages/nilai/save.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/NilaiAlternatif.php';

$auth = new Auth();
$auth->checkAccess(['admin', 'petugas']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $periodeId = $_POST['periode_id'] ?? null;
    $nilaiData = $_POST['nilai'] ?? []; // array of [alternatif_id => [kriteria_id => nilai]]
    
    if ($periodeId && !empty($nilaiData)) {
        $nilaiModel = new NilaiAlternatif();
        
        foreach ($nilaiData as $alternatifId => $kriteriaValues) {
            $nilaiModel->saveBulk($alternatifId, $kriteriaValues);
        }
        
        $periodeInfo = $periodeModel->getById($periodeId);
        $periodeNama = $periodeInfo ? 'Periode ' . $periodeInfo['nama'] : "Periode ID $periodeId";
        $auth->logActivity($_SESSION['user_id'], 'Input Nilai', "Memperbarui matriks nilai untuk $periodeNama");
        header("Location: index.php?periode_id=$periodeId&msg=saved");
        exit;
    }
}

header("Location: index.php");
exit;
