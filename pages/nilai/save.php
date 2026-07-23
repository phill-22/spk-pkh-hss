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
    
    $action = $_POST['action'] ?? 'save_all';
    $selectedAlts = $_POST['selected_alts'] ?? [];
    
    if ($periodeId && !empty($nilaiData)) {
        // Check if periode is arsip — block save
        require_once __DIR__ . '/../../classes/Periode.php';
        $periodeModel = new Periode();
        $periodeInfo = $periodeModel->getById($periodeId);
        if ($periodeInfo && $periodeInfo['status'] === 'arsip') {
            header("Location: index.php");
            exit;
        }

        $nilaiModel = new NilaiAlternatif();
        $db = Database::getInstance();
        
        foreach ($nilaiData as $alternatifId => $kriteriaValues) {
            if ($action === 'save_selected' && !in_array($alternatifId, $selectedAlts)) {
                continue; // Skip if not selected
            }

            // SECURITY CHECK: If user is petugas, check if alternatif matches their wilayah
            if (isset($_SESSION['role']) && $_SESSION['role'] === 'petugas') {
                $altInfo = $db->query("SELECT wilayah FROM alternatif WHERE id = ?", [$alternatifId])->fetch();
                if (!$altInfo || $altInfo['wilayah'] !== ($_SESSION['wilayah'] ?? '')) {
                    continue; // Skip unauthorized alternatif
                }
            }

            $nilaiModel->saveBulk($alternatifId, $kriteriaValues);
        }
        
        require_once __DIR__ . '/../../classes/Periode.php';
        $periodeModel = new Periode();
        $periodeInfo = $periodeModel->getById($periodeId);
        $periodeNama = $periodeInfo ? 'Periode ' . $periodeInfo['nama'] : "Periode ID $periodeId";
        $auth->logActivity($_SESSION['user_id'], 'Input Nilai', "Memperbarui matriks nilai untuk $periodeNama");
        header("Location: index.php?periode_id=$periodeId&msg=saved");
        exit;
    }
}

header("Location: index.php");
exit;
