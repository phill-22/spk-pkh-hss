<?php
// pages/kriteria/pengaturan_nilai.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin']);

require_once __DIR__ . '/../../classes/Kriteria.php';
require_once __DIR__ . '/../../classes/SubKriteria.php';

$kriteriaModel = new Kriteria();
$subModel = new SubKriteria();

$dataKriteria = $kriteriaModel->getActive($globalPeriodeId);
$isReadOnly = ($role === 'pimpinan' || $isArsip);

// Attach sub-kriteria rules to each kriteria
foreach ($dataKriteria as &$k) {
    $k['rules'] = $subModel->getByKriteriaId($k['id']);
}
unset($k);

// Handle Delete
if (!$isReadOnly && isset($_GET['delete_rule'])) {
    $subModel->delete($_GET['delete_rule']);
    header("Location: pengaturan_nilai.php?msg=deleted");
    exit;
}

// Handle Form Submit
if (!$isReadOnly && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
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
    } elseif ($_POST['action'] === 'edit_rule') {
        $data = [
            'tipe_aturan' => $_POST['tipe_aturan'],
            'batas_bawah' => $_POST['batas_bawah'] ?? null,
            'batas_atas' => $_POST['batas_atas'] ?? null,
            'teks' => $_POST['teks'] ?? null,
            'nilai' => $_POST['nilai']
        ];
        $subModel->update($_POST['rule_id'], $data);
        header("Location: pengaturan_nilai.php?msg=updated");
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
    <?php elseif ($_GET['msg'] === 'updated'): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Aturan penilaian berhasil diperbarui.</div>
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
    <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Belum ada kriteria aktif di periode ini. Silakan tambahkan kriteria terlebih dahulu.</div>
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
            <div style="display: grid; grid-template-columns: <?= $isReadOnly ? '1fr' : '1fr 1.5fr' ?>; gap: 0;">
                <!-- Form Tambah Aturan -->
                <?php if (!$isReadOnly): ?>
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
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label style="font-size: 12px; font-weight: 600;">Pilihan / Label</label>
                                <input type="text" name="teks" class="form-control" 
                                       placeholder="Contoh: Kayu, Tidak Bekerja" required
                                       style="font-size: 13px; margin-bottom: 6px;">
                                <small class="text-muted" style="display: block; font-size: 11px; line-height: 1.4;">Teks yang akan muncul sebagai pilihan dropdown bagi petugas.</small>
                            </div>
                        <?php elseif ($k['tipe_input'] === 'rupiah'): ?>
                            <!-- Rupiah range -->
                            <input type="hidden" name="tipe_aturan" value="range">
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label style="font-size: 12px; font-weight: 600;">Dari (Rp)</label>
                                <input type="text" name="batas_bawah" class="form-control format-rupiah" 
                                       placeholder="Contoh: Rp 1.000.000" style="font-size: 13px;">
                            </div>
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label style="font-size: 12px; font-weight: 600;">Sampai (Rp)</label>
                                <input type="text" name="batas_atas" class="form-control format-rupiah" 
                                       placeholder="Contoh: Rp 1.900.000" style="font-size: 13px;">
                            </div>
                        <?php else: ?>
                            <!-- Angka range -->
                            <input type="hidden" name="tipe_aturan" value="range">
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label style="font-size: 12px; font-weight: 600;">Batas Bawah (≥)</label>
                                <input type="number" step="0.01" name="batas_bawah" class="form-control" 
                                       placeholder="Contoh: 1" style="font-size: 13px;">
                            </div>
                            <div class="form-group" style="margin-bottom: 15px;">
                                <label style="font-size: 12px; font-weight: 600;">Batas Atas (≤)</label>
                                <input type="number" step="0.01" name="batas_atas" class="form-control" 
                                       placeholder="Contoh: 1" style="font-size: 13px;">
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label style="font-size: 12px; font-weight: 600;">Skor / Nilai Baku</label>
                            <input type="number" step="0.01" name="nilai" class="form-control" required 
                                   placeholder="Contoh: 1, 2, 3" style="font-size: 13px; margin-bottom: 6px;">
                            <small class="text-muted" style="display: block; font-size: 11px; line-height: 1.4;">Skor yang digunakan dalam perhitungan SAW/VIKOR.</small>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-sm" style="width: 100%;">
                            <i class="fas fa-plus"></i> Tambah Aturan
                        </button>
                    </form>
                </div>
                <?php endif; ?>
                
                <!-- Daftar Aturan yang Sudah Ada -->
                <div style="flex: 1; padding: 20px; min-width: 300px; background: #ffffff; border-radius: 0 8px 8px 0;">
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
                                                if ((float)$b === (float)$a) echo ((float)$b) . " Orang";
                                                else echo ((float)$b) . " — " . ((float)$a);
                                            }
                                            elseif ($b !== null) echo "≥ " . ((float)$b);
                                            elseif ($a !== null) echo "≤ " . ((float)$a);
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
                                <?php if (!$isReadOnly): ?>
                                <div class="rule-actions">
                                    <button type="button" class="btn btn-sm btn-warning" 
                                            style="margin-right: 4px;"
                                            onclick='editRule(<?= json_encode([
                                                "id" => $rule["id"],
                                                "tipe_aturan" => $rule["tipe_aturan"],
                                                "batas_bawah" => $rule["batas_bawah"],
                                                "batas_atas" => $rule["batas_atas"],
                                                "teks" => $rule["teks"],
                                                "nilai" => $rule["nilai"],
                                                "tipe_input" => $k["tipe_input"]
                                            ]) ?>)'
                                            title="Edit Aturan">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="pengaturan_nilai.php?delete_rule=<?= $rule['id'] ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Yakin hapus aturan ini?')"
                                       title="Hapus Aturan">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                                <?php endif; ?>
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
    background: #ffffff;
    border: 1px solid var(--border-light);
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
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

function editRule(data) {
    document.getElementById('edit_rule_id').value = data.id;
    document.getElementById('edit_tipe_aturan').value = data.tipe_aturan;
    document.getElementById('edit_nilai').value = data.nilai;
    
    if (data.tipe_aturan === 'teks') {
        document.getElementById('edit_teks_container').style.display = 'block';
        document.getElementById('edit_range_container').style.display = 'none';
        document.getElementById('edit_teks').value = data.teks;
        document.getElementById('edit_teks').required = true;
    } else {
        document.getElementById('edit_teks_container').style.display = 'none';
        document.getElementById('edit_range_container').style.display = 'block';
        document.getElementById('edit_teks').required = false;
        
        document.getElementById('edit_batas_bawah').value = data.batas_bawah !== null ? data.batas_bawah : '';
        document.getElementById('edit_batas_atas').value = data.batas_atas !== null ? data.batas_atas : '';
        
        if (data.tipe_input === 'rupiah') {
            document.getElementById('label_edit_bawah').innerText = 'Dari (Rp)';
            document.getElementById('label_edit_atas').innerText = 'Sampai (Rp)';
            document.getElementById('edit_batas_bawah').classList.add('format-rupiah');
            document.getElementById('edit_batas_atas').classList.add('format-rupiah');
            document.getElementById('edit_batas_bawah').value = data.batas_bawah !== null ? formatRupiah(data.batas_bawah.toString(), 'Rp') : '';
            document.getElementById('edit_batas_atas').value = data.batas_atas !== null ? formatRupiah(data.batas_atas.toString(), 'Rp') : '';
        } else {
            document.getElementById('label_edit_bawah').innerText = 'Batas Bawah (≥)';
            document.getElementById('label_edit_atas').innerText = 'Batas Atas (≤)';
            document.getElementById('edit_batas_bawah').classList.remove('format-rupiah');
            document.getElementById('edit_batas_atas').classList.remove('format-rupiah');
            document.getElementById('edit_batas_bawah').value = data.batas_bawah !== null ? data.batas_bawah : '';
            document.getElementById('edit_batas_atas').value = data.batas_atas !== null ? data.batas_atas : '';
        }
    }
    
    document.getElementById('editRuleModalOverlay').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editRuleModalOverlay').style.display = 'none';
}

function formatRupiah(angka, prefix) {
    if (!angka) return '';
    let number_string = angka.toString().replace(/[^,\d]/g, ''),
        split = number_string.split(','),
        sisa = split[0].length % 3,
        rupiah = split[0].substr(0, sisa),
        ribuan = split[0].substr(sisa).match(/\d{3}/gi);

    if (ribuan) {
        let separator = sisa ? '.' : '';
        rupiah += separator + ribuan.join('.');
    }
    rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
    return prefix === undefined ? rupiah : (rupiah ? 'Rp ' + rupiah : '');
}

document.addEventListener('input', function(e) {
    if (e.target.classList.contains('format-rupiah')) {
        e.target.value = formatRupiah(e.target.value, 'Rp');
    }
});

document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function() {
        this.querySelectorAll('.format-rupiah').forEach(input => {
            input.value = input.value.replace(/[^0-9]/g, '');
        });
    });
});
</script>

<style>
/* Custom Modal Style */
.custom-modal-overlay {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}
.custom-modal {
    background: #fff;
    width: 400px;
    max-width: 90%;
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    overflow: hidden;
}
.custom-modal-header {
    padding: 15px 20px;
    border-bottom: 1px solid var(--border-light);
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.custom-modal-header h5 { margin: 0; font-size: 16px; font-weight: 600; color: var(--text-primary); }
.custom-modal-close {
    background: none; border: none; font-size: 20px; cursor: pointer; color: var(--text-muted); padding: 0; line-height: 1;
}
.custom-modal-close:hover { color: var(--text-primary); }
.custom-modal-body { padding: 20px; }
.custom-modal-footer {
    padding: 15px 20px;
    border-top: 1px solid var(--border-light);
    text-align: right;
    background: var(--bg-main);
}
</style>

<!-- Modal Edit Rule -->
<div class="custom-modal-overlay" id="editRuleModalOverlay">
    <div class="custom-modal">
        <div class="custom-modal-header">
            <h5>Edit Aturan Penilaian</h5>
            <button type="button" class="custom-modal-close" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST" action="pengaturan_nilai.php">
            <div class="custom-modal-body">
                <input type="hidden" name="action" value="edit_rule">
                <input type="hidden" name="rule_id" id="edit_rule_id">
                <input type="hidden" name="tipe_aturan" id="edit_tipe_aturan">
                
                <div id="edit_teks_container" style="display: none; margin-bottom: 15px;">
                    <div class="form-group">
                        <label style="font-size: 12px; font-weight: 600;">Pilihan / Label</label>
                        <input type="text" name="teks" id="edit_teks" class="form-control" style="font-size: 13px;">
                    </div>
                </div>
                
                <div id="edit_range_container" style="display: none; margin-bottom: 15px;">
                    <div style="display: flex; gap: 15px;">
                        <div style="flex: 1;">
                            <div class="form-group">
                                <label style="font-size: 12px; font-weight: 600;" id="label_edit_bawah">Batas Bawah</label>
                                <input type="text" step="any" name="batas_bawah" id="edit_batas_bawah" class="form-control" style="font-size: 13px;">
                            </div>
                        </div>
                        <div style="flex: 1;">
                            <div class="form-group">
                                <label style="font-size: 12px; font-weight: 600;" id="label_edit_atas">Batas Atas</label>
                                <input type="text" step="any" name="batas_atas" id="edit_batas_atas" class="form-control" style="font-size: 13px;">
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label style="font-size: 12px; font-weight: 600;">Skor / Nilai Baku</label>
                    <input type="number" step="0.01" name="nilai" id="edit_nilai" class="form-control" required style="font-size: 13px;">
                </div>
            </div>
            <div class="custom-modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeEditModal()">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
