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
                $_SESSION['flash_success'] = 'Data Kecamatan berhasil diperbarui.';
            } else {
                $db->query("INSERT INTO wilayah_kecamatan (nama) VALUES (?)", [$nama]);
                $_SESSION['flash_success'] = 'Data Kecamatan baru berhasil ditambahkan.';
            }
        } else if ($type === 'desa') {
            $kecamatan_id = $_POST['kecamatan_id'] ?? null;
            if ($id) {
                $db->query("UPDATE wilayah_desa SET kecamatan_id = ?, nama = ? WHERE id = ?", [$kecamatan_id, $nama, $id]);
                $_SESSION['flash_success'] = 'Data Desa berhasil diperbarui.';
            } else {
                $db->query("INSERT INTO wilayah_desa (kecamatan_id, nama) VALUES (?, ?)", [$kecamatan_id, $nama]);
                $_SESSION['flash_success'] = 'Data Desa baru berhasil ditambahkan.';
            }
        }
    } catch (Exception $e) {
        $_SESSION['flash_error'] = 'Gagal menyimpan data wilayah: ' . $e->getMessage();
    }
}

header("Location: index.php");
exit;
