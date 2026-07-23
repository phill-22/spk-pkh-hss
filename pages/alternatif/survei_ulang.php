<?php
// pages/alternatif/survei_ulang.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['petugas']);

if ($isArsip) {
    header("Location: " . base_url('pages/dashboard.php'));
    exit;
}

require_once __DIR__ . '/../../classes/Verifikasi.php';
$verifikasiModel = new Verifikasi();

// Get list of alternatif that need survei ulang for current periode filtered by petugas wilayah
$wilayah = $_SESSION['wilayah'] ?? '';
$listSurveiUlang = $verifikasiModel->getListForVerification($globalPeriodeId, 'survei_ulang', $wilayah);

?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-redo text-info"></i> Daftar Survei Ulang</h2>
        <p class="page-subtitle">Daftar calon penerima yang memerlukan survei lapangan kembali</p>
    </div>
</div>

<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h3 class="card-title">Perlu Survei Ulang</h3>
        <span class="badge badge-info-custom"><?= count($listSurveiUlang) ?> data</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0 datatable">
                <thead style="background: #f8fafc;">
                    <tr>
                        <th>No</th>
                        <th>NIK</th>
                        <th>Nama KK</th>
                        <th>Alamat</th>
                        <th>Catatan Pimpinan</th>
                        <th>Waktu Verifikasi</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($listSurveiUlang)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-check-circle fa-3x mb-3 text-success opacity-50"></i>
                                <p class="mb-0">Tidak ada data yang perlu disurvei ulang.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($listSurveiUlang as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><code><?= htmlspecialchars($item['nik']) ?></code></td>
                                <td><strong><?= htmlspecialchars($item['nama_kk']) ?></strong></td>
                                <td><?= htmlspecialchars($item['alamat']) ?></td>
                                <td>
                                    <div class="alert alert-warning mb-0" style="padding: 5px 10px; font-size: 13px;">
                                        <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($item['catatan'] ?: 'Tidak ada catatan khusus') ?>
                                    </div>
                                </td>
                                <td style="font-size: 13px; color: #666;">
                                    <?= $item['verified_at'] ? date('d M Y H:i', strtotime($item['verified_at'])) : '-' ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($item['is_updated']): ?>
                                        <div class="mb-2"><span class="badge badge-success" style="font-size: 11px;"><i class="fas fa-check-circle"></i> Data Telah Diupdate</span></div>
                                        <a href="<?= base_url('pages/nilai/index.php?search=' . urlencode($item['nik'])) ?>" class="btn btn-sm btn-outline-primary" title="Update Nilai Lagi">
                                            <i class="fas fa-edit"></i> Update Nilai Lagi
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= base_url('pages/nilai/index.php?search=' . urlencode($item['nik'])) ?>" class="btn btn-sm btn-primary" title="Update Nilai">
                                            <i class="fas fa-edit"></i> Update Nilai
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
