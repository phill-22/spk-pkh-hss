<?php
session_start();
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Notifikasi.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$notifikasiModel = new Notifikasi();
$userId = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'mark_read') {
    $id = $_POST['id'] ?? null;
    if ($id) {
        $notifikasiModel->markAsRead($id, $userId);
        echo json_encode(['success' => true]);
    }
} elseif ($action === 'mark_all_read') {
    $notifikasiModel->markAllAsRead($userId);
    echo json_encode(['success' => true]);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid action']);
}
