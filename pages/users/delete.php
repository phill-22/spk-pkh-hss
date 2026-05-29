<?php
// pages/users/delete.php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Auth.php';
require_once __DIR__ . '/../../classes/Database.php';

$auth = new Auth();
$auth->checkAccess(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];
    $db = Database::getInstance();
    
    // Prevent deleting self
    if ($id != $_SESSION['user_id']) {
        $db->query("DELETE FROM users WHERE id = ?", [$id]);
        $auth->logActivity($_SESSION['user_id'], 'Hapus Pengguna', "Menghapus data pengguna: {$user['nama_lengkap']}");
        header("Location: index.php?msg=deleted");
        exit;
    } else {
        header("Location: index.php?error=self_delete");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
