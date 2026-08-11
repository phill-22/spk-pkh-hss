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

require_once __DIR__ . '/../classes/Notifikasi.php';
$notifikasiModel = new Notifikasi();
$unreadNotif = $notifikasiModel->getUnread($_SESSION['user_id']);
$unreadCount = count($unreadNotif);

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
$isSelesai = false;

if ($globalPeriodeId === 'all') {
    $isArsip = true;
} elseif ($globalPeriodeId) {
    foreach ($allPeriodes as $p) {
        if ($p['id'] == $globalPeriodeId) {
            if ($p['status'] === 'arsip') {
                $isArsip = true;
            } elseif ($p['status'] === 'selesai') {
                $isSelesai = true;
            }
            break;
        }
    }
}

// Notification Logic
$notificationHtml = '';
if ($globalPeriodeId && $globalPeriodeId !== 'all') {
    require_once __DIR__ . '/../classes/Database.php';
    $db = Database::getInstance();
    
    if ($role === 'petugas') {
        $wilayah = $_SESSION['wilayah'] ?? '';
        if ($wilayah) {
            $countSurvei = $db->query(
                "SELECT COUNT(a.id) as total 
                 FROM alternatif a 
                 JOIN verifikasi v ON a.id = v.alternatif_id AND v.periode_id = a.periode_id
                 WHERE a.periode_id = ? AND a.wilayah = ? AND v.status = 'survei_ulang'",
                [$globalPeriodeId, $wilayah]
            )->fetch()['total'];
            
            if ($countSurvei > 0) {
                $notificationHtml = "
                    <div style='background: #fffbeb; border-left: 4px solid #f59e0b; padding: 12px 18px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; align-items: center; justify-content: space-between; gap: 15px;'>
                        <div style='color: #b45309; font-size: 13px; font-weight: 500; display: flex; align-items: center; gap: 8px;'>
                            <i class='fas fa-exclamation-triangle' style='font-size: 14px;'></i>
                            <span>Ada <strong>{$countSurvei}</strong> calon penerima di wilayah tugas Anda yang perlu di-<strong>Survei Ulang</strong>.</span>
                        </div>
                        <a href='" . base_url('pages/alternatif/survei_ulang.php') . "' class='btn btn-xs btn-warning' style='font-size: 11px; padding: 5px 12px; color: #fff; background: #f59e0b; border: none; border-radius: 4px; text-decoration: none; font-weight: 600; white-space: nowrap;'>Buka Daftar</a>
                    </div>
                ";
            }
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

                    <!-- Notifications Dropdown -->
                    <div class="dropdown" style="position: relative; margin-right: 15px;">
                        <a href="#" class="notif-bell" style="color: #64748b; font-size: 20px; text-decoration: none; position: relative;" onclick="toggleNotif(event)">
                            <i class="fas fa-bell"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span style="position: absolute; top: -5px; right: -8px; background: #ef4444; color: white; border-radius: 50%; padding: 2px 6px; font-size: 10px; font-weight: bold;"><?= $unreadCount ?></span>
                            <?php endif; ?>
                        </a>
                        <div id="notifDropdown" style="display: none; position: absolute; top: 100%; right: -50px; width: 300px; background: white; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); z-index: 1000; margin-top: 10px; padding: 0;">
                            <div style="padding: 10px 15px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                                <strong style="font-size: 14px; color: #334155;">Notifikasi</strong>
                                <?php if ($unreadCount > 0): ?>
                                    <a href="#" onclick="markAllRead(event)" style="font-size: 12px; color: #3b82f6; text-decoration: none;">Tandai semua dibaca</a>
                                <?php endif; ?>
                            </div>
                            <div style="max-height: 300px; overflow-y: auto;">
                                <?php if (empty($unreadNotif)): ?>
                                    <div style="padding: 20px; text-align: center; color: #94a3b8; font-size: 13px;">Belum ada notifikasi baru</div>
                                <?php else: ?>
                                    <?php foreach ($unreadNotif as $n): ?>
                                        <a href="<?= htmlspecialchars($n['link'] ?? '#') ?>" onclick="markRead(event, <?= $n['id'] ?>, this.href)" style="display: block; padding: 12px 15px; border-bottom: 1px solid #f1f5f9; text-decoration: none; color: #334155; font-size: 13px; background: #eff6ff; transition: background 0.2s;">
                                            <div style="margin-bottom: 4px;"><?= htmlspecialchars($n['pesan']) ?></div>
                                            <div style="font-size: 11px; color: #64748b;"><i class="far fa-clock"></i> <?= date('d M Y H:i', strtotime($n['created_at'])) ?></div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="user-info">
                        <i class="fas fa-user-circle"></i> <?= htmlspecialchars($nama) ?> (<?= ucfirst($role) ?>)
                    </div>
                    <a href="<?= base_url('pages/users/profil.php') ?>" class="btn btn-sm btn-info" style="color: white; background-color: #3b82f6; border: none;"><i class="fas fa-user-edit"></i> Profil</a>
                    <a href="<?= base_url('logout.php') ?>" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </header>
            <div class="content-wrapper">
                <?= $notificationHtml ?>
                
                <?php if (isset($_SESSION['flash_success'])): ?>
                    <div class="alert alert-success" style="display:none;"><?= htmlspecialchars($_SESSION['flash_success']) ?></div>
                    <?php unset($_SESSION['flash_success']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['flash_error'])): ?>
                    <div class="alert alert-danger" style="display:none;"><?= htmlspecialchars($_SESSION['flash_error']) ?></div>
                    <?php unset($_SESSION['flash_error']); ?>
                <?php endif; ?>
