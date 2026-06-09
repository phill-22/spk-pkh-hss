<?php
// includes/header.php
ob_start();
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ' . base_url('index.php'));
    exit;
}

$role = $auth->getRole();
$nama = $_SESSION['nama_lengkap'] ?? '';

// Initialize global periode session if not set
require_once __DIR__ . '/../classes/Periode.php';
$periodeModel = new Periode();
$allPeriodes = $periodeModel->getAll();
$activePeriodes = array_filter($allPeriodes, fn($p) => $p['status'] === 'aktif');

if (!isset($_SESSION['active_periode_id']) && !empty($allPeriodes)) {
    // Default to the first active periode, or first available if no active
    $defaultPeriode = !empty($activePeriodes) ? reset($activePeriodes)['id'] : $allPeriodes[0]['id'];
    $_SESSION['active_periode_id'] = $defaultPeriode;
}

$globalPeriodeId = $_SESSION['active_periode_id'] ?? null;
$isArsip = false;
if ($globalPeriodeId === 'all') {
    $isArsip = true;
} elseif ($globalPeriodeId) {
    foreach ($allPeriodes as $p) {
        if ($p['id'] == $globalPeriodeId && $p['status'] === 'arsip') {
            $isArsip = true;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="<?= base_url('assets/plugins/simple-datatables/style.css') ?>" rel="stylesheet" type="text/css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>?v=<?= time() ?>">
</head>
<body>
    <div class="wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <header class="header">
                <div class="header-left">
                    <button id="sidebarToggle" class="toggle-btn"><i class="fas fa-bars"></i></button>
                    <h4><?= APP_NAME ?> - Dinsos HSS</h4>
                </div>
                <div class="header-right" style="display: flex; align-items: center; gap: 15px;">
                    <!-- Global Periode Filter -->
                    <form action="<?= base_url('set_periode.php') ?>" method="POST" id="globalPeriodeForm" style="margin: 0; display: flex; align-items: center; background: #f1f5f9; padding: 4px 10px; border-radius: 6px; border: 1px solid #e2e8f0;">
                        <i class="fas fa-calendar-alt" style="color: #64748b; margin-right: 8px; font-size: 13px;"></i>
                        <select name="periode_id" onchange="document.getElementById('globalPeriodeForm').submit()" style="border: none; background: transparent; font-size: 13px; font-weight: 500; color: #334155; outline: none; cursor: pointer;">
                            <?php if (empty($allPeriodes)): ?>
                                <option value="">-- Buat Periode --</option>
                            <?php else: ?>
                                <option value="all" <?= $globalPeriodeId === 'all' ? 'selected' : '' ?>>Semua Periode</option>
                                <?php foreach ($allPeriodes as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= $globalPeriodeId == $p['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($p['nama']) ?> (<?= ucfirst($p['status']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <input type="hidden" name="redirect_url" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                    </form>

                    <div class="user-info">
                        <i class="fas fa-user-circle"></i> <?= htmlspecialchars($nama) ?> (<?= ucfirst($role) ?>)
                    </div>
                    <a href="<?= base_url('logout.php') ?>" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </header>
            <div class="content-wrapper">
