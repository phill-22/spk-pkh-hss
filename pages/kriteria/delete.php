<?php
// pages/kriteria/delete.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/Database.php';

$auth = new Auth();
$auth->checkAccess(['admin', 'petugas']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];
    $db = Database::getInstance();

    // Check if kriteria has linked nilai_alternatif
    $hasNilai = $db->query("SELECT COUNT(*) as cnt FROM nilai_alternatif WHERE kriteria_id = ?", [$id])->fetch();
    
    if ($hasNilai['cnt'] > 0) {
        header("Location: index.php?error=has_nilai");
        exit;
    }

    require_once __DIR__ . '/../../classes/Kriteria.php';
    $kriteria = new Kriteria();
    $kriteria->delete($id);
    
    $auth->logActivity($_SESSION['user_id'], 'Hapus Kriteria', "Menghapus data kriteria: {$data['nama']} ({$data['kode']})");
    header("Location: index.php?msg=deleted");
    exit;
} else {
    header("Location: index.php");
    exit;
}
