<?php
// pages/periode/delete.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/Database.php';

$auth = new Auth();
$auth->checkAccess(['admin', 'petugas']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];
    $db = Database::getInstance();

    // Check if periode has linked alternatif
    $hasData = $db->query("SELECT COUNT(*) as cnt FROM alternatif WHERE periode_id = ?", [$id])->fetch();
    
    if ($hasData['cnt'] > 0) {
        header("Location: index.php?msg=has_data");
        exit;
    }

    require_once __DIR__ . '/../../classes/Periode.php';
    $periode = new Periode();
    $periode->delete($id);
    
    $auth->logActivity($_SESSION['user_id'], 'Hapus Periode', "Menghapus periode penilaian: {$data['nama']}");
    header("Location: index.php?msg=deleted");
    exit;
} else {
    header("Location: index.php");
    exit;
}
