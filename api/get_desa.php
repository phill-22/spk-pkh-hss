<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../classes/Database.php';

header('Content-Type: application/json');

$kecamatan = $_GET['kecamatan'] ?? '';

if (empty($kecamatan)) {
    echo json_encode([]);
    exit;
}

$db = Database::getInstance();
$desaList = $db->query("
    SELECT d.nama 
    FROM wilayah_desa d 
    JOIN wilayah_kecamatan k ON d.kecamatan_id = k.id 
    WHERE k.nama = ? 
    ORDER BY d.nama ASC
", [$kecamatan])->fetchAll();

echo json_encode($desaList);
