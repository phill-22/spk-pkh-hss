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

    // Get data for logging before deleting
    $data = $db->query("SELECT nama, kode FROM kriteria WHERE id = ?", [$id])->fetch();
    
    // Cascade delete linked data
    $db->query("DELETE FROM nilai_alternatif WHERE kriteria_id = ?", [$id]);
    $db->query("DELETE FROM sub_kriteria WHERE kriteria_id = ?", [$id]);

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
