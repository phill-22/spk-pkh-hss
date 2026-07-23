<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();
$auth->checkAccess(['admin']);

$db = Database::getInstance();
$type = $_GET['type'] ?? '';
$id = $_GET['id'] ?? null;

if ($id) {
    try {
        if ($type === 'kecamatan') {
            $db->query("DELETE FROM wilayah_kecamatan WHERE id = ?", [$id]);
            flash('success', 'Kecamatan berhasil dihapus beserta desanya.');
        } else if ($type === 'desa') {
            $db->query("DELETE FROM wilayah_desa WHERE id = ?", [$id]);
            flash('success', 'Desa berhasil dihapus.');
        }
    } catch (Exception $e) {
        flash('error', 'Gagal menghapus data: ' . $e->getMessage());
    }
}

redirect('pages/wilayah/index.php');
