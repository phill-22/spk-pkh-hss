<?php
// pages/kriteria/pengaturan_nilai.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin']);

require_once __DIR__ . '/../../classes/Kriteria.php';
require_once __DIR__ . '/../../classes/SubKriteria.php';

$kriteriaModel = new Kriteria();
$subModel = new SubKriteria();

$dataKriteria = $kriteriaModel->getActive();

// Attach sub-kriteria rules to each kriteria
foreach ($dataKriteria as &$k) {
    $k['rules'] = $subModel->getByKriteriaId($k['id']);
}
unset($k);

// Handle Delete
if (isset($_GET['delete_rule'])) {
    $subModel->delete($_GET['delete_rule']);
    header("Location: pengaturan_nilai.php?msg=deleted");
    exit;
}

// Handle Form Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_rule') {
        $data = [
            'kriteria_id' => $_POST['kriteria_id'],
            'tipe_aturan' => $_POST['tipe_aturan'],
            'batas_bawah' => $_POST['batas_bawah'] ?? null,
            'batas_atas' => $_POST['batas_atas'] ?? null,
            'teks' => $_POST['teks'] ?? null,
            'nilai' => $_POST['nilai']
        ];
        $subModel->create($data);
        header("Location: pengaturan_nilai.php?msg=added");
        exit;
    }
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-cogs"></i> Pengaturan Penilaian Kriteria</h2>
        <p class="page-subtitle">Atur range dan pilihan nilai untuk setiap kriteria penilaian calon PKH</p>
    </div>
    <div>
        <a href="index.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Kembali ke Kriteria</a>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php if ($_GET['msg'] === 'added'): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Aturan penilaian berhasil ditambahkan.</div>
    <?php elseif ($_GET['msg'] === 'deleted'): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Aturan penilaian berhasil dihapus.</div>
    <?php endif; ?>
<?php endif; ?>

<!-- Panduan -->
<div class="card" style="border-left: 4px solid var(--info); margin-bottom: 20px;">
    <div class="card-body" style="padding: 15px 20px;">
        <h4 style="margin: 0 0 8px 0; font-size: 14px; color: var(--info);"><i class="fas fa-info-circle"></i> Panduan Pengaturan</h4>
        <ul style="margin: 0; padding-left: 18px; font-size: 13px; color: var(--text-secondary); line-height: 1.8;">
            <li><strong>Tipe Range</strong> — untuk kriteria berupa angka/rupiah (contoh: Penghasilan, Tanggungan). Tentukan batas bawah dan atas.</li>
            <li><strong>Tipe Teks</strong> — untuk kriteria berupa pilihan kata (contoh: Material Rumah, Pekerjaan). Petugas akan memilih dari dropdown.</li>
            <li>Setiap aturan menghasilkan <strong>skor/nilai baku</strong> yang digunakan dalam perhitungan SAW/VIKOR.</li>
            <li>Jika kriteria belum memiliki aturan, petugas harus memasukkan skor secara manual.</li>
        </ul>
    </div>
</div>

<?php if (empty($dataKriteria)): ?>
    <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada kriteria aktif. Silakan tambahkan kriteria terlebih dahulu.</div>
<?php else: ?>

<?php foreach ($dataKriteria as $k): ?>
<div class="card penilaian-card" style="margin-bottom: 20px;" id="kriteria-<?= $k['id'] ?>">
    <div class="card-header penilaian-header" style="cursor: pointer;" onclick="toggleKriteria(<?= $k['id'] ?>)">
        <div style="display: flex; align-items: center; gap: 12px; flex: 1;">
            <span class="penilaian-icon" style="background: <?= $k['tipe_input'] === 'teks' ? '#8E44AD' : ($k['tipe_input'] === 'rupiah' ? '#27AE60' : '#3498DB') ?>;">
                <?php 
                    if ($k['tipe_input'] === 'angka') echo '<i class="fas fa-hashtag"></i>';
                    elseif ($k['tipe_input'] === 'teks') echo '<i class="fas fa-font"></i>';
                    elseif ($k['tipe_input'] === 'rupiah') echo '<i class="fas fa-money-bill-wave"></i>';
                ?>
            </span>
            <div>
                <h3 class="card-title" style="margin: 0; font-size: 15px;">
                    <?= htmlspecialchars($k['kode']) ?> — <?= htmlspecialchars($k['nama']) ?>
                </h3>
                <small style="color: var(--text-muted); font-size: 12px;">
                    Tipe: <strong><?= ucfirst($k['tipe_input']) ?></strong> • 
                    Atribut: <strong><?= $k['tipe'] === 'benefit' ? '↑ Benefit' : '↓ Cost' ?></strong> •
                    <span style="color: <?= empty($k['rules']) ? '#E74C3C' : '#27AE60' ?>;">
                        <?= count($k['rules']) ?> aturan
                    </span>
                </small>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
            <?php if (empty($k['rules'])): ?>
                <span class="badge" style="background: #FFF3CD; color: #856404; font-size: 11px;">
                    <i class="fas fa-exclamation-triangle"></i> Belum diatur
                </span>
            <?php else: ?>
                <span class="badge" style="background: #D4EDDA; color: #155724; font-size: 11px;">
                    <i class="fas fa-check-circle"></i> Sudah diatur
                </span>
            <?php endif; ?>
            <i class="fas fa-chevron-down penilaian-toggle" id="toggle-icon-<?= $k['id'] ?>"></i>
        </div>
    </div>
    
    <div class="penilaian-body" id="body-<?= $k['id'] ?>" style="display: none;">
        <div class="card-body" style="padding: 0;">
            <div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 0;">
                <!-- Form Tambah Aturan -->
                <div style="padding: 20px; border-right: 1px solid var(--border-light); background: var(--bg-main);">
                    <h4 style="font-size: 14px; margin: 0 0 15px 0; color: var(--text-primary);">
                        <i class="fas fa-plus-circle" style="color: var(--primary);"></i> Tambah Aturan Baru
                    </h4>
                    <form method="POST" action="pengaturan_nilai.php">
                        <input type="hidden" name="action" value="add_rule">
                        <input type="hidden" name="kriteria_id" value="<?= $k['id'] ?>">
                        
                        <?php if ($k['tipe_input'] === 'teks'): ?>
                            <!-- Teks input -->
                            <input type="hidden" name="tipe_aturan" value="teks">
                            <div class="form-group" style="margin-bottom: 12px;">
                                <label style="font-size: 12px; font-weight: 600;">Pilihan / Label</label>
                                <input type="text" name="teks" class="form-control" 
                                       placeholder="Contoh: Kayu, Tidak Bekerja" required
                                       style="font-size: 13px;">
                                <small class="text-muted">Teks yang akan muncul sebagai pilihan dropdown bagi petugas.</small>
                            </div>
                        <?php elseif ($k['tipe_input'] === 'rupiah'): ?>
                            <!-- Rupiah range -->
                            <input type="hidden" name="tipe_aturan" value="range">
                            <div class="row" style="margin-bottom: 12px;">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label style="font-size: 12px; font-weight: 600;">Dari (Rp)</label>
                                        <input type="number" step="1" name="batas_bawah" class="form-control" 
                                               placeholder="Contoh: 1000000" style="font-size: 13px;">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label style="font-size: 12px; font-weight: 600;">Sampai (Rp)</label>
                                        <input type="number" step="1" name="batas_atas" class="form-control" 
                                               placeholder="Contoh: 1900000" style="font-size: 13px;">
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Angka range -->
                            <input type="hidden" name="tipe_aturan" value="range">
                            <div class="row" style="margin-bottom: 12px;">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label style="font-size: 12px; font-weight: 600;">Batas Bawah (≥)</label>
                                        <input type="number" step="0.01" name="batas_bawah" class="form-control" 
                                               placeholder="Contoh: 1" style="font-size: 13px;">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label style="font-size: 12px; font-weight: 600;">Batas Atas (≤)</label>
                                        <input type="number" step="0.01" name="batas_atas" class="form-control" 
                                               placeholder="Contoh: 1" style="font-size: 13px;">
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="font-size: 12px; font-weight: 600;">Skor / Nilai Baku</label>
                            <input type="number" step="0.01" name="nilai" class="form-control" required 
                                   placeholder="Contoh: 1, 2, 3" style="font-size: 13px;">
                            <small class="text-muted">Skor yang digunakan dalam perhitungan SAW/VIKOR.</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-sm" style="width: 100%;">
                            <i class="fas fa-plus"></i> Tambah Aturan
                        </button>
                    </form>
                </div>
                
                <!-- Daftar Aturan yang Sudah Ada -->
                <div style="padding: 20px;">
                    <h4 style="font-size: 14px; margin: 0 0 15px 0; color: var(--text-primary);">
                        <i class="fas fa-list-ol" style="color: var(--accent);"></i> Aturan Penilaian Saat Ini
                    </h4>
                    
                    <?php if (empty($k['rules'])): ?>
                        <div class="empty-rules-state">
                            <i class="fas fa-inbox" style="font-size: 28px; color: var(--text-muted); margin-bottom: 8px;"></i>
                            <p style="margin: 0; color: var(--text-muted); font-size: 13px;">Belum ada aturan penilaian.</p>
                            <p style="margin: 4px 0 0 0; color: var(--text-muted); font-size: 12px;">Tambahkan aturan agar petugas dapat memilih nilai dengan mudah.</p>
                        </div>
                    <?php else: ?>
                        <div class="rules-list">
                            <?php foreach ($k['rules'] as $idx => $rule): ?>
                            <div class="rule-item">
                                <div class="rule-number"><?= $idx + 1 ?></div>
                                <div class="rule-content">
                                    <?php if ($rule['tipe_aturan'] === 'range'): ?>
                                        <?php
                                        $b = $rule['batas_bawah'];
                                        $a = $rule['batas_atas'];
                                        if ($k['tipe_input'] === 'rupiah') {
                                            $bFormatted = $b !== null ? 'Rp ' . number_format((float)$b, 0, ',', '.') : '∞';
                                            $aFormatted = $a !== null ? 'Rp ' . number_format((float)$a, 0, ',', '.') : '∞';
                                            if ($b !== null && $a !== null) echo "$bFormatted — $aFormatted";
                                            elseif ($b !== null) echo "≥ $bFormatted";
                                            elseif ($a !== null) echo "≤ $aFormatted";
                                            else echo "Semua Angka";
                                        } else {
                                            if ($b !== null && $a !== null) {
                                                // If both are the same, show as a single value
                                                if ((float)$b === (float)$a) echo "$b Orang";
                                                else echo "$b — $a";
                                            }
                                            elseif ($b !== null) echo "≥ $b";
                                            elseif ($a !== null) echo "≤ $a";
                                            else echo "Semua Angka";
                                        }
                                        ?>
                                    <?php else: ?>
                                        <span style="font-weight: 500;">"<?= htmlspecialchars($rule['teks']) ?>"</span>
                                    <?php endif; ?>
                                </div>
                                <div class="rule-score">
                                    <span class="score-badge">Nilai <?= (float)$rule['nilai'] ?></span>
                                </div>
                                <div class="rule-actions">
                                    <a href="pengaturan_nilai.php?delete_rule=<?= $rule['id'] ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Yakin hapus aturan ini?')"
                                       title="Hapus Aturan">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php endif; ?>

<style>
.penilaian-card {
    border-radius: 10px;
    overflow: hidden;
    transition: box-shadow 0.2s;
}
.penilaian-card:hover {
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}
.penilaian-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    transition: background 0.2s;
}
.penilaian-header:hover {
    background: var(--bg-main);
}
.penilaian-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 14px;
    flex-shrink: 0;
}
.penilaian-toggle {
    transition: transform 0.3s ease;
    color: var(--text-muted);
    font-size: 14px;
}
.penilaian-toggle.rotated {
    transform: rotate(180deg);
}
.penilaian-body {
    border-top: 1px solid var(--border-light);
    animation: slideDown 0.3s ease;
}
@keyframes slideDown {
    from { opacity: 0; max-height: 0; }
    to { opacity: 1; max-height: 2000px; }
}

/* Rules List */
.rules-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.rule-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    border-radius: 8px;
    background: var(--bg-main);
    border: 1px solid var(--border-light);
    transition: all 0.2s;
}
.rule-item:hover {
    border-color: var(--primary);
    background: #f0f7ff;
}
.rule-number {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--primary);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 700;
    flex-shrink: 0;
}
.rule-content {
    flex: 1;
    font-size: 13px;
    color: var(--text-primary);
}
.rule-score {
    flex-shrink: 0;
}
.score-badge {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark, #2563eb));
    color: #fff;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}
.rule-actions {
    flex-shrink: 0;
}
.empty-rules-state {
    text-align: center;
    padding: 30px 20px;
    border: 2px dashed var(--border-light);
    border-radius: 8px;
}

@media (max-width: 768px) {
    .penilaian-body .card-body > div {
        grid-template-columns: 1fr !important;
    }
    .penilaian-body .card-body > div > div:first-child {
        border-right: none !important;
        border-bottom: 1px solid var(--border-light);
    }
}
</style>

<script>
function toggleKriteria(id) {
    var body = document.getElementById('body-' + id);
    var icon = document.getElementById('toggle-icon-' + id);
    
    if (body.style.display === 'none') {
        body.style.display = 'block';
        icon.classList.add('rotated');
    } else {
        body.style.display = 'none';
        icon.classList.remove('rotated');
    }
}

// Auto-open criteria that have no rules yet (to draw admin attention)
document.addEventListener('DOMContentLoaded', function() {
    <?php foreach ($dataKriteria as $k): ?>
        <?php if (empty($k['rules'])): ?>
            toggleKriteria(<?= $k['id'] ?>);
        <?php endif; ?>
    <?php endforeach; ?>
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
