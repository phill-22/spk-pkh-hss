<?php
// pages/dashboard.php
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Selamat Datang di SPK Penentuan PKH</h3>
            </div>
            <div class="card-body">
                <p>Halo <strong><?= htmlspecialchars($nama) ?></strong>, Anda login sebagai <strong><?= ucfirst($role) ?></strong>.</p>
                <p>Sistem ini menggunakan metode <strong>Simple Additive Weighting (SAW)</strong> dengan pembobotan <strong>Rank Order Centroid (ROC)</strong> dan integrasi <strong>Computer Vision</strong>.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
