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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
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
                <div class="header-right">
                    <div class="user-info">
                        <i class="fas fa-user-circle"></i> <?= htmlspecialchars($nama) ?> (<?= ucfirst($role) ?>)
                    </div>
                    <a href="<?= base_url('logout.php') ?>" class="btn btn-sm btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </header>
            <div class="content-wrapper">
