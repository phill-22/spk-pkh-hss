<?php
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../classes/Database.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();
$auth->checkAccess(['admin']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $db = Database::getInstance();
    $type = $_POST['type'] ?? '';
    $id = $_POST['id'] ?? null;
    $nama = trim($_POST['nama'] ?? '');

    try {
        if ($type === 'kecamatan') {
            if ($id) {
                $db->query("UPDATE wilayah_kecamatan SET nama = ? WHERE id = ?", [$nama, $id]);
            } else {
                $db->query("INSERT INTO wilayah_kecamatan (nama) VALUES (?)", [$nama]);
            }
        } else if ($type === 'desa') {
            $kecamatan_id = $_POST['kecamatan_id'] ?? null;
            if ($id) {
                $db->query("UPDATE wilayah_desa SET kecamatan_id = ?, nama = ? WHERE id = ?", [$kecamatan_id, $nama, $id]);
            } else {
                $db->query("INSERT INTO wilayah_desa (kecamatan_id, nama) VALUES (?, ?)", [$kecamatan_id, $nama]);
            }
        }
        
        flash('success', 'Data wilayah berhasil disimpan.');
    } catch (Exception $e) {
        flash('error', 'Gagal menyimpan data wilayah: ' . $e->getMessage());
    }
}

redirect('pages/wilayah/index.php');
