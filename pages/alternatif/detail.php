<?php
// pages/alternatif/detail.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Alternatif.php';
require_once __DIR__ . '/../../classes/Periode.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    die("ID Alternatif tidak diberikan.");
}

$alternatifModel = new Alternatif();
$data = $alternatifModel->getById($id);

if (!$data) {
    die("Data alternatif tidak ditemukan.");
}

$nilaiList = $alternatifModel->getNilai($id);
$isReadOnly = ($role === 'pimpinan' || $isArsip);
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-id-card"></i> Detail Calon Penerima</h2>
        <p class="page-subtitle">Informasi lengkap dan status penilaian calon penerima bantuan PKH</p>
    </div>
    <div class="page-actions">
        <a href="index.php" class="btn btn-primary btn-sm"><i class="fas fa-arrow-left"></i> Kembali</a>
        <?php if (!$isReadOnly): ?>
        <a href="form.php?id=<?= $data['id'] ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit Data</a>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Biodata Kepala Keluarga</h3>
            </div>
            <div class="card-body">
                <table class="table" style="margin-bottom: 0;">
                    <tr>
                        <th style="width: 30%; background: none;">Periode</th>
                        <td>
                            <span class="badge badge-periode"><?= htmlspecialchars($data['periode_nama']) ?></span>
                        </td>
                    </tr>
                    <tr>
                        <th style="background: none;">Nomor Induk Kependudukan (NIK)</th>
                        <td><code><?= htmlspecialchars($data['nik']) ?></code></td>
                    </tr>
                    <tr>
                        <th style="background: none;">Nama Lengkap</th>
                        <td><strong><?= htmlspecialchars($data['nama_kk']) ?></strong></td>
                    </tr>
                    <tr>
                        <th style="background: none;">Wilayah (Kecamatan)</th>
                        <td>
                            <span class="badge" style="background-color: #e2e8f0; color: #475569; font-weight: 500;">
                                <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($data['wilayah'] ?: 'Belum Diatur') ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th style="background: none;">Desa / Kelurahan</th>
                        <td>
                            <span class="badge" style="background-color: #e2e8f0; color: #475569; font-weight: 500;">
                                <i class="fas fa-map-pin"></i> <?= htmlspecialchars($data['desa'] ?? 'Belum Diatur') ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th style="background: none;">No. Handphone / Telp</th>
                        <td><?= htmlspecialchars($data['no_hp'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <th style="background: none;">Alamat Lengkap</th>
                        <td><?= nl2br(htmlspecialchars($data['alamat'])) ?></td>
                    </tr>
                    <tr>
                        <th style="background: none;">Tanggal Terdaftar</th>
                        <td><?= date('d M Y, H:i', strtotime($data['created_at'])) ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Nilai Mentah (Asli)</h3>
            </div>
            <div class="card-body">
                <?php if (empty($nilaiList)): ?>
                    <div class="alert alert-warning" style="margin:0;">
                        <i class="fas fa-exclamation-triangle"></i> Belum ada nilai kriteria yang diinput. 
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Kriteria</th>
                                    <th>Nilai Mentah</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($nilaiList as $n): ?>
                                <tr>
                                    <td><strong><?= $n['kode'] ?></strong></td>
                                    <td><?= htmlspecialchars($n['kriteria_nama']) ?></td>
                                    <td>
                                        <strong>
                                            <?php 
                                                $raw = $n['raw_data'] ?? '-';
                                                if ($n['tipe_input'] === 'rupiah' && is_numeric($raw)) {
                                                    echo 'Rp ' . number_format((float)$raw, 0, ',', '.');
                                                } else {
                                                    echo htmlspecialchars($raw);
                                                }
                                            ?>
                                        </strong>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($role !== 'petugas'): ?>
<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Matriks Nilai Kriteria (Hasil Konversi)</h3>
            </div>
            <div class="card-body">
                <?php if (empty($nilaiList)): ?>
                    <div class="alert alert-warning" style="margin:0;">
                        <i class="fas fa-exclamation-triangle"></i> Belum ada nilai kriteria yang diinput. 
                        <?php if (!$isReadOnly): ?>
                        Silakan ke menu <strong>Input Nilai Alternatif</strong>.
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Kriteria</th>
                                    <th>Nilai Konversi</th>
                                    <th>Sumber</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($nilaiList as $n): ?>
                                <tr>
                                    <td><strong><?= $n['kode'] ?></strong></td>
                                    <td><?= htmlspecialchars($n['kriteria_nama']) ?></td>
                                    <td><strong><?= $n['nilai'] ?></strong></td>
                                    <td>
                                        <span class="badge badge-sumber-<?= $n['sumber_nilai'] ?>">
                                            <?= $n['sumber_nilai'] === 'manual' ? '✏️ Manual' : '🤖 CV' ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
