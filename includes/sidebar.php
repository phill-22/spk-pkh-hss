<?php
// includes/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-leaf" style="margin-right: 10px; color: var(--accent);"></i>
        <span class="menu-text">SPK PKH</span>
    </div>
    
    <ul class="sidebar-menu">
        <li>
            <a href="<?= base_url('pages/dashboard.php') ?>" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-pie"></i> <span class="menu-text">Dashboard</span>
            </a>
        </li>
        
        <?php if ($role == 'admin'): ?>
        <li>
            <a href="<?= base_url('pages/users/index.php') ?>" class="<?= $current_dir == 'users' ? 'active' : '' ?>">
                <i class="fas fa-users-cog"></i> <span class="menu-text">Manajemen Pengguna</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('pages/log_aktivitas/index.php') ?>" class="<?= $current_dir == 'log_aktivitas' ? 'active' : '' ?>">
                <i class="fas fa-history"></i> <span class="menu-text">Log Aktivitas</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (in_array($role, ['admin'])): ?>
        <li class="sidebar-section">
            <span class="menu-text sidebar-section-text">DATA MASTER</span>
        </li>
        
        <li>
            <a href="<?= base_url('pages/kriteria/index.php') ?>" class="<?= ($current_dir == 'kriteria' && $current_page != 'pengaturan_nilai.php') ? 'active' : '' ?>">
                <i class="fas fa-sliders-h"></i> <span class="menu-text">Kriteria & Bobot</span>
            </a>
        </li>

        <li>
            <a href="<?= base_url('pages/kriteria/pengaturan_nilai.php') ?>" class="<?= $current_page == 'pengaturan_nilai.php' ? 'active' : '' ?>">
                <i class="fas fa-cogs"></i> <span class="menu-text">Pengaturan Penilaian</span>
            </a>
        </li>

        <li>
            <a href="<?= base_url('pages/periode/index.php') ?>" class="<?= $current_dir == 'periode' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i> <span class="menu-text">Periode Penilaian</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('pages/wilayah/index.php') ?>" class="<?= $current_dir == 'wilayah' ? 'active' : '' ?>">
                <i class="fas fa-map-marked-alt"></i> <span class="menu-text">Manajemen Wilayah</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (in_array($role, ['admin', 'petugas'])): ?>
        <li class="sidebar-section">
            <span class="menu-text sidebar-section-text">PROSES & PERHITUNGAN</span>
        </li>

        <li>
            <a href="<?= base_url('pages/alternatif/index.php') ?>" class="<?= ($current_dir == 'alternatif' && $current_page != 'survei_ulang.php') ? 'active' : '' ?>">
                <i class="fas fa-user-friends"></i> <span class="menu-text">Calon Penerima</span>
            </a>
        </li>
        
        <?php if ($role == 'petugas'): ?>
        <li>
            <a href="<?= base_url('pages/alternatif/survei_ulang.php') ?>" class="<?= $current_page == 'survei_ulang.php' ? 'active' : '' ?>">
                <i class="fas fa-redo"></i> <span class="menu-text">Daftar Survei Ulang</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (!$isArsip): ?>
        <li>
            <a href="<?= base_url('pages/nilai/index.php') ?>" class="<?= ($current_dir == 'nilai' && $current_page == 'index.php') ? 'active' : '' ?>">
                <i class="fas fa-edit"></i> <span class="menu-text">Input Nilai Alternatif</span>
            </a>
        </li>
        <?php endif; ?>

        <li>
            <a href="<?= base_url('pages/nilai/hasil.php') ?>" class="<?= ($current_dir == 'nilai' && $current_page == 'hasil.php') ? 'active' : '' ?>">
                <i class="fas fa-eye"></i> <span class="menu-text">Lihat Hasil Proses Nilai</span>
            </a>
        </li>

        <?php if ($role != 'petugas'): ?>
        <li>
            <a href="<?= base_url('pages/perhitungan/saw.php') ?>" class="<?= ($current_dir == 'perhitungan' && basename($_SERVER['PHP_SELF']) == 'saw.php') ? 'active' : '' ?>">
                <i class="fas fa-calculator"></i> <span class="menu-text">Perhitungan SAW</span>
            </a>
        </li>

        <li>
            <a href="<?= base_url('pages/perhitungan/vikor.php') ?>" class="<?= ($current_dir == 'perhitungan' && basename($_SERVER['PHP_SELF']) == 'vikor.php') ? 'active' : '' ?>">
                <i class="fas fa-square-root-alt"></i> <span class="menu-text">Perhitungan VIKOR</span>
            </a>
        </li>

        <li>
            <a href="<?= base_url('pages/perhitungan/perbandingan.php') ?>" class="<?= ($current_dir == 'perhitungan' && basename($_SERVER['PHP_SELF']) == 'perbandingan.php') ? 'active' : '' ?>">
                <i class="fas fa-balance-scale"></i> <span class="menu-text">Perbandingan Hasil</span>
            </a>
        </li>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($role == 'pimpinan'): ?>
        <li class="sidebar-section">
            <span class="menu-text sidebar-section-text">DATA MASTER</span>
        </li>
        <li>
            <a href="<?= BASE_URL ?>/pages/kriteria/index.php" class="sidebar-menu-item <?= $current_page == 'kriteria' ? 'active' : '' ?>">
                <i class="fas fa-sliders-h"></i> <span class="menu-text">Kriteria & Bobot</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('pages/periode/index.php') ?>" class="<?= $current_dir == 'periode' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i> <span class="menu-text">Periode Penilaian</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('pages/alternatif/index.php') ?>" class="<?= $current_dir == 'alternatif' ? 'active' : '' ?>">
                <i class="fas fa-user-friends"></i> <span class="menu-text">Data Calon Penerima</span>
            </a>
        </li>
        <li>
            <a href="<?= base_url('pages/nilai/hasil.php') ?>" class="<?= ($current_dir == 'nilai' && $current_page == 'hasil.php') ? 'active' : '' ?>">
                <i class="fas fa-eye"></i> <span class="menu-text">Hasil Proses Penilaian</span>
            </a>
        </li>
        <?php endif; ?>
        <?php if (in_array($role, ['admin', 'pimpinan'])): ?>
        <li class="sidebar-section">
            <span class="menu-text sidebar-section-text">EVALUASI & KEPUTUSAN</span>
        </li>
        
        <li>
            <a href="<?= base_url('pages/evaluasi/index.php') ?>" class="<?= $current_dir == 'evaluasi' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i> <span class="menu-text">Evaluasi Akurasi</span>
            </a>
        </li>
        
        <li>
            <a href="<?= base_url('pages/verifikasi/index.php') ?>" class="<?= $current_dir == 'verifikasi' ? 'active' : '' ?>">
                <i class="fas fa-check-double"></i> <span class="menu-text">Verifikasi Kelayakan</span>
            </a>
        </li>
        
        <li>
            <a href="<?= base_url('pages/laporan/index.php') ?>" class="<?= ($current_dir == 'laporan' && $current_page == 'index.php') ? 'active' : '' ?>">
                <i class="fas fa-file-pdf"></i> <span class="menu-text">Laporan & Berita Acara</span>
            </a>
        </li>
        
        <li>
            <a href="<?= base_url('pages/laporan/rangking_keseluruhan.php') ?>" class="<?= ($current_dir == 'laporan' && $current_page == 'rangking_keseluruhan.php') ? 'active' : '' ?>">
                <i class="fas fa-trophy"></i> <span class="menu-text">Rangking Keseluruhan</span>
            </a>
        </li>
        <?php endif; ?>

    </ul>
</aside>
