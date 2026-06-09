<?php
// pages/log_aktivitas/index.php
require_once __DIR__ . '/../../includes/header.php';

$auth->checkAccess(['admin']);
$db = Database::getInstance();

$logs = $db->query("
    SELECT l.*, u.nama_lengkap, u.username 
    FROM log_aktivitas l 
    JOIN users u ON l.user_id = u.id 
    ORDER BY l.created_at DESC 
    LIMIT 500
")->fetchAll();
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-history"></i> Log Aktivitas Sistem</h2>
        <p class="page-subtitle">Jejak rekam (audit trail) aktivitas pengguna di dalam sistem (500 terbaru)</p>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-striped" id="tableLog">
                <thead style="background: #f8fafc;">
                    <tr>
                        <th width="15%">Waktu</th>
                        <th width="20%">Pengguna</th>
                        <th width="15%">Aksi</th>
                        <th width="50%">Deskripsi Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($logs)): ?>
                        <tr><td colspan="4" class="text-center">Belum ada aktivitas.</td></tr>
                    <?php else: ?>
                        <?php foreach($logs as $log): ?>
                            <tr>
                                <td style="font-size:13px; color:#475569;"><?= date('d-m-Y H:i:s', strtotime($log['created_at'])) ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($log['nama_lengkap']) ?></strong><br>
                                    <span style="font-size:11px; color:#94a3b8;">@<?= htmlspecialchars($log['username']) ?></span>
                                </td>
                                <td>
                                    <?php
                                        $aksi = strtoupper($log['aksi']);
                                        $color = '#e2e8f0';
                                        $text = '#475569';
                                        
                                        if (strpos($aksi, 'LOGIN') !== false) { $color = '#dbeafe'; $text = '#1e40af'; }
                                        elseif (strpos($aksi, 'VERIFIKASI') !== false) { $color = '#fef08a'; $text = '#854d0e'; }
                                        elseif (strpos($aksi, 'NILAI') !== false || strpos($aksi, 'SAW') !== false || strpos($aksi, 'VIKOR') !== false) { $color = '#dcfce7'; $text = '#166534'; }
                                        elseif (strpos($aksi, 'HAPUS') !== false) { $color = '#fee2e2'; $text = '#991b1b'; }
                                    ?>
                                    <span class="badge" style="background:<?= $color ?>; color:<?= $text ?>; font-weight:600;">
                                        <?= htmlspecialchars($log['aksi'] ?? '') ?>
                                    </span>
                                </td>
                                <td style="font-size:14px;"><?= htmlspecialchars($log['keterangan'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    if (document.getElementById("tableLog")) {
        new simpleDatatables.DataTable("#tableLog", {
            searchable: true,
            fixedHeight: false,
            perPage: 15
        });
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
