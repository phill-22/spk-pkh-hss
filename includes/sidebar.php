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
                <i class="fas fa-users"></i> <span class="menu-text">Manajemen Pengguna</span>
            </a>
        </li>
        <?php endif; ?>
        
        <!-- Tambahkan menu-menu lain untuk Hari 2 dst. di sini nanti -->
    </ul>
</aside>
