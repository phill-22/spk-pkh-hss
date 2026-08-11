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

            $errors = $nilaiModel->saveBulk($alternatifId, $kriteriaValues);
            if (!empty($errors)) {
                if (!isset($_SESSION['flash_warning_list'])) {
                    $_SESSION['flash_warning_list'] = [];
                }
                
                $altInfo = $db->query("SELECT nama_kk FROM alternatif WHERE id = ?", [$alternatifId])->fetch();
                $namaKk = $altInfo ? $altInfo['nama_kk'] : "Calon ID $alternatifId";
                
                foreach ($errors as $err) {
                    $_SESSION['flash_warning_list'][] = "<b>$namaKk</b> - $err";
                }
            }

            // Cek apakah alternatif ini berstatus 'survei_ulang'
            $verifikasiInfo = $db->query(
                "SELECT id, status FROM verifikasi WHERE alternatif_id = ? AND periode_id = ?",
                [$alternatifId, $periodeId]
            )->fetch();
            
            if ($verifikasiInfo && $verifikasiInfo['status'] === 'survei_ulang') {
                // Ubah status menjadi menunggu
                $db->query(
                    "UPDATE verifikasi SET status = 'menunggu' WHERE id = ?",
                    [$verifikasiInfo['id']]
                );
                
                // Kirim notifikasi ke admin dan pimpinan
                require_once __DIR__ . '/../../classes/Notifikasi.php';
                $notifikasi = new Notifikasi();
                
                $altInfo2 = $db->query("SELECT nama_kk, nik FROM alternatif WHERE id = ?", [$alternatifId])->fetch();
                $namaKk = $altInfo2 ? $altInfo2['nama_kk'] : 'Calon';
                
                $pesan = "Data hasil survei ulang untuk calon $namaKk telah diperbarui oleh Petugas. Silakan lakukan verifikasi.";
                $targetUrl = base_url("pages/verifikasi/index.php?search=" . urlencode($altInfo2['nik']));
                $link = base_url("set_periode.php?periode_id=" . $periodeId . "&redirect_url=" . urlencode($targetUrl));
                
                $notifikasi->sendToRoles(['admin', 'pimpinan'], $pesan, $link);
            }
        }
        
        require_once __DIR__ . '/../../classes/Periode.php';
        $periodeModel = new Periode();
        $periodeInfo = $periodeModel->getById($periodeId);
        $periodeNama = $periodeInfo ? 'Periode ' . $periodeInfo['nama'] : "Periode ID $periodeId";
        $auth->logActivity($_SESSION['user_id'], 'Input Nilai', "Memperbarui matriks nilai untuk $periodeNama");
        
        if (isset($_SESSION['flash_warning_list']) && !empty($_SESSION['flash_warning_list'])) {
            $errList = $_SESSION['flash_warning_list'];
            $msgHTML = "Beberapa nilai gagal disimpan karena tidak memenuhi aturan:<br><ul style='margin-top:10px; padding-left:20px; text-align:left; font-size:13px; max-height:200px; overflow-y:auto;'>";
            foreach ($errList as $e) {
                $msgHTML .= "<li>$e</li>";
            }
            $msgHTML .= "</ul>";
            $_SESSION['flash_warning'] = $msgHTML;
            unset($_SESSION['flash_warning_list']);
        }
        
        header("Location: index.php?periode_id=$periodeId&msg=saved");
        exit;
    }
}

header("Location: index.php");
exit;
