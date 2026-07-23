<?php
// pages/alternatif/delete.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/Database.php';

$auth = new Auth();
$auth->checkAccess(['admin', 'petugas']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];
    
    require_once __DIR__ . '/../../classes/Alternatif.php';
    $alternatif = new Alternatif();
    $data = $alternatif->getById($id);
    
    if ($data) {
        if (in_array($data['verifikasi_status'] ?? '', ['disetujui', 'ditolak'])) {
            header("Location: index.php?error=" . urlencode("Data ini tidak dapat dihapus karena sudah diverifikasi oleh Pimpinan."));
            exit;
        }

        $alternatif->delete($id);
        $auth->logActivity($_SESSION['user_id'], 'Hapus Alternatif', "Menghapus data alternatif: {$data['nama']} (NIK: {$data['nik']})");
        header("Location: index.php?msg=deleted");
    } else {
        header("Location: index.php");
    }
    exit;
} else {
    header("Location: index.php");
    exit;
}
