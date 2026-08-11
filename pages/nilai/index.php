<?php
// pages/nilai/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

if ($isArsip && $role === 'petugas') {
    header("Location: " . base_url('pages/dashboard.php'));
    exit;
}

require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/NilaiAlternatif.php';
require_once __DIR__ . '/../../classes/SubKriteria.php';

$periodeModel = new Periode();
$nilaiModel = new NilaiAlternatif();
$subModel = new SubKriteria();

$isReadOnly = ($role === 'pimpinan' || $isArsip);
$selectedPeriodeId = $globalPeriodeId ?? null;

$wilayahFilter = null;
if ($role === 'petugas' && !empty($_SESSION['wilayah'])) {
    $wilayahFilter = $_SESSION['wilayah'];
}

$matriks = null;
$isDataLengkap = false;
$search = $_GET['search'] ?? '';

if ($selectedPeriodeId) {
    $matriks = $nilaiModel->getMatriksByPeriode($selectedPeriodeId, false, $wilayahFilter);
    $isDataLengkap = $nilaiModel->isDataLengkap($selectedPeriodeId);
    
    if ($search && !empty($matriks['data'])) {
        $matriks['data'] = array_filter($matriks['data'], function($row) use ($search) {
            $alt = $row['alternatif'];
            return stripos($alt['nama_kk'], $search) !== false || stripos($alt['nik'], $search) !== false;
        });
    }
}

// Build rules lookup per kriteria
$kriteriaRules = [];
if ($matriks) {
    foreach ($matriks['kriteria'] as $k) {
        $kriteriaRules[$k['id']] = $subModel->getByKriteriaId($k['id']);
    }
}

$inputModes = [];
if ($matriks) {
    foreach ($matriks['kriteria'] as $k) {
        $rules = $kriteriaRules[$k['id']] ?? [];
        if ($k['tipe_input'] === 'teks') {
            if (!empty($rules)) {
                $inputModes[$k['id']] = 'dropdown_teks';
            } else {
                $inputModes[$k['id']] = 'teks_direct';
            }
        } elseif ($k['tipe_input'] === 'rupiah') {
            $inputModes[$k['id']] = 'rupiah_direct';
        } else {
            $inputModes[$k['id']] = 'angka_direct';
        }
    }
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-edit"></i> Input Nilai Alternatif</h2>
        <p class="page-subtitle">Masukkan data penilaian untuk setiap calon penerima PKH</p>
    </div>
    <?php if (!$isReadOnly): ?>
    <div class="page-actions">
        <a href="import.php" class="btn btn-warning"><i class="fas fa-file-excel"></i> Import Excel (CSV)</a>
    </div>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php if ($_GET['msg'] === 'saved'): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Data nilai berhasil diproses.</div>
    <?php elseif ($_GET['msg'] === 'imported'): ?>
        <?php 
        $count = $_GET['count'] ?? 0;
        $skipped = $_GET['skipped'] ?? 0;
        ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Import berhasil: <?= $count ?> data diinput, <?= $skipped ?> dilewati (duplikat/sudah ada).</div>
    <?php endif; ?>
<?php endif; ?>

<?php if (isset($_SESSION['flash_warning'])): ?>
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i> <?= $_SESSION['flash_warning'] ?>
    </div>
    <?php unset($_SESSION['flash_warning']); ?>
<?php endif; ?>

<!-- Periode dipilih dari header global -->

<?php if ($globalPeriodeId === 'all'): ?>
    <div class="card" style="border-top: 4px solid var(--warning);">
        <div class="card-body" style="text-align: center; padding: 40px 20px;">
            <i class="fas fa-exclamation-triangle" style="font-size: 48px; color: var(--warning); margin-bottom: 20px;"></i>
            <h3>Mode Semua Periode Aktif</h3>
            <p style="color: var(--text-secondary); max-width: 600px; margin: 0 auto;">
                Anda sedang melihat semua periode sekaligus. Untuk memasukkan nilai dan melihat panduan, silakan pilih <strong>satu periode spesifik</strong> (misalnya: Periode 2026) melalui pilihan di pojok kanan atas layar.
            </p>
        </div>
    </div>
<?php elseif ($matriks): ?>

    <!-- Keterangan Input per Kriteria -->
    <div class="card" style="border-left: 4px solid var(--info); margin-bottom: 8px;">
        <div class="card-body" style="padding: 12px 20px;">
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                <i class="fas fa-info-circle" style="color: var(--info);"></i>
                <strong style="font-size: 13px; color: var(--text-primary);">Panduan Input Nilai</strong>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 12px; font-size: 12px;">
                <?php foreach ($matriks['kriteria'] as $k): 
                    $mode = $inputModes[$k['id']] ?? 'angka_direct';
                    $hasDropdown = ($mode === 'dropdown_teks');
                ?>
                <div style="background: var(--bg-main); padding: 6px 12px; border-radius: 6px; border: 1px solid var(--border-light);">
                    <strong><?= htmlspecialchars($k['kode']) ?></strong> <?= htmlspecialchars($k['nama']) ?>: 
                    <?php if ($hasDropdown): ?>
                        <span style="color: #27AE60;"><i class="fas fa-check-circle"></i> Pilih dari daftar</span>
                    <?php else: ?>
                        <span style="color: #E67E22;"><i class="fas fa-keyboard"></i> Input manual</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h3 class="card-title">Matriks Nilai Kriteria</h3>
            <div style="display: flex; align-items: center; gap: 10px;">
                <?php if ($isDataLengkap): ?>
                    <span class="badge badge-status-aktif"><i class="fas fa-check-double"></i> Data Lengkap</span>
                <?php else: ?>
                    <span class="badge badge-status-nonaktif"><i class="fas fa-exclamation-triangle"></i> Data Belum Lengkap</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($matriks['data'])): ?>
                <div class="alert alert-warning">Belum ada data alternatif (calon penerima) pada periode ini. Silakan tambahkan data di menu Data Calon Penerima.</div>
            <?php else: ?>

                <!-- VIEW MODE TOGGLE & FILTER -->
                <div style="display: flex; gap: 15px; margin-bottom: 15px; align-items: center; flex-wrap: wrap;">
                    <div style="display: flex; gap: 8px;">
                        <button type="button" class="btn btn-sm btn-view active" id="btn-view-table" onclick="switchView('table')">
                            <i class="fas fa-table"></i> Tampilan Tabel
                        </button>
                        <button type="button" class="btn btn-sm btn-view" id="btn-view-card" onclick="switchView('card')">
                            <i class="fas fa-id-card"></i> Tampilan Kartu (Per Orang)
                        </button>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 8px; margin-left: auto;">
                        <label style="margin:0; font-size:13px; color:var(--text-secondary);"><i class="fas fa-filter"></i> Filter Status:</label>
                        <select id="filterStatus" class="form-control form-control-sm" style="width: auto; min-width: 150px;" onchange="filterStatusData()">
                            <option value="all">Semua Data</option>
                            <option value="incomplete">Belum Input / Sebagian</option>
                            <option value="empty">Belum Input (Sama Sekali)</option>
                            <option value="partial">Sebagian (Belum Lengkap)</option>
                            <option value="complete">Lengkap</option>
                            <option value="survei_ulang">🔄 Survei Ulang</option>
                        </select>
                    </div>
                </div>

                <?php if ($search): ?>
                    <div class="alert alert-info" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; background: #e0f2fe; border-left: 4px solid #0284c7; color: #0369a1; padding: 10px 15px; border-radius: 6px;">
                        <span style="font-size: 13px; font-weight: 500;"><i class="fas fa-search"></i> Menampilkan data calon dengan NIK/Nama mengandung <strong>"<?= htmlspecialchars($search) ?>"</strong></span>
                        <a href="index.php" class="btn btn-xs" style="background:#fff; border: 1px solid #0284c7; color:#0284c7; padding:4px 10px; font-size:11px; text-decoration:none; border-radius:4px; font-weight:600;">Tampilkan Semua</a>
                    </div>
                <?php endif; ?>

                <form action="save.php" method="POST" id="formNilai">
                    <input type="hidden" name="periode_id" value="<?= $selectedPeriodeId ?>">
                    
                    <!-- TABLE VIEW -->
                    <div id="view-table">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover datatable">
                                <thead style="background: var(--bg-main);">
                                    <tr>
                                        <?php if (!$isReadOnly): ?>
                                        <th style="min-width: 40px; text-align: center;"><input type="checkbox" id="checkAll"></th>
                                        <?php endif; ?>
                                        <th style="min-width: 50px; text-align: center;">No</th>
                                        <th style="min-width: 180px;">Nama Calon (NIK)</th>
                                        <th style="text-align: center; min-width: 110px;">Status</th>
                                        <?php foreach ($matriks['kriteria'] as $k): ?>
                                            <th style="text-align: center; min-width: 150px; padding-right: 25px;">
                                                <?= htmlspecialchars($k['nama']) ?>
                                                <div style="font-size: 10px; font-weight: normal; color: var(--text-muted);">
                                                    <?= $k['tipe'] === 'benefit' ? '↑ Benefit' : '↓ Cost' ?>
                                                </div>
                                            </th>
                                        <?php endforeach; ?>
                                        <?php if (!$isReadOnly): ?>
                                        <th style="text-align: center; min-width: 80px;">Aksi</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($matriks['data'] as $index => $row): 
                                        $alt = $row['alternatif'];
                                        $nilai = $row['nilai'];
                                        $statusClass = $alt['is_complete'] ? 'complete' : ($alt['has_any_value'] ? 'partial' : 'empty');
                                    ?>
                                    <tr class="alt-row" data-status="<?= $statusClass ?>" data-survei-ulang="<?= ($alt['verifikasi_status'] ?? '') === 'survei_ulang' ? 'true' : 'false' ?>">
                                        <?php if (!$isReadOnly): ?>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <input type="checkbox" name="selected_alts[]" value="<?= $alt['id'] ?>" class="checkItem">
                                        </td>
                                        <?php endif; ?>
                                        <td style="text-align: center; font-weight: 600; color: var(--text-muted);"><?= $index + 1 ?></td>
                                        <td>
                                            <strong style="color: var(--text-dark);"><?= htmlspecialchars($alt['nama_kk']) ?></strong>
                                            <br>
                                            <small class="text-muted" style="font-family: monospace;"><?= htmlspecialchars($alt['nik']) ?></small>
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <div style="display: flex; flex-direction: column; gap: 4px; align-items: center;">
                                                <?php
                                                if ($alt['is_complete']) {
                                                    echo '<span class="badge badge-status-aktif" style="font-size:10px; width: 85px; text-align: center;">Lengkap</span>';
                                                } elseif ($alt['has_any_value']) {
                                                    echo '<span class="badge badge-warning" style="font-size:10px; background: #f59e0b; color: white; width: 85px; text-align: center;">Sebagian</span>';
                                                } else {
                                                    echo '<span class="badge badge-danger" style="font-size:10px; background: #ef4444; color: white; width: 85px; text-align: center;">Belum Input</span>';
                                                }
                                                if (in_array($alt['verifikasi_status'] ?? '', ['disetujui', 'ditolak'])) {
                                                    echo '<span class="badge badge-secondary" style="font-size:10px; width: 85px; text-align: center;">Terkunci</span>';
                                                }
                                                if (($alt['verifikasi_status'] ?? '') === 'survei_ulang') {
                                                    echo '<span class="badge" style="font-size:10px; background: #ff9800; color: white; width: 85px; text-align: center;"><i class="fas fa-redo"></i> Survei</span>';
                                                }
                                                $isRowReadOnly = $isReadOnly || in_array($alt['verifikasi_status'] ?? '', ['disetujui', 'ditolak']);
                                                ?>
                                            </div>
                                        </td>
                                        <?php foreach ($matriks['kriteria'] as $k): 
                                            $id_k = $k['id'];
                                            $val = $nilai[$id_k] ?? null;
                                            $displayVal = $val ? $val['raw'] : '';
                                            $mode = $inputModes[$id_k];
                                            $rules = $kriteriaRules[$id_k] ?? [];
                                        ?>
                                            <td style="padding: 5px;">
                                                <?php echo renderInput($alt['id'], $id_k, $mode, $rules, $displayVal, $isRowReadOnly, $k); ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <?php if (!$isRowReadOnly): ?>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <button type="button" class="btn btn-sm btn-primary" onclick="saveRow(<?= $alt['id'] ?>)" title="Simpan baris ini saja">
                                                <i class="fas fa-save"></i>
                                            </button>
                                        </td>
                                        <?php elseif (!$isReadOnly): ?>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <button type="button" class="btn btn-sm btn-secondary" title="Data Terkunci" disabled>
                                                <i class="fas fa-lock"></i>
                                            </button>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- CARD VIEW -->
                    <div id="view-card" style="display: none;">
                        <?php foreach ($matriks['data'] as $index => $row): 
                            $alt = $row['alternatif'];
                            $nilai = $row['nilai'];
                            $statusClass = $alt['is_complete'] ? 'complete' : ($alt['has_any_value'] ? 'partial' : 'empty');
                        ?>
                        <div class="nilai-card alt-card" data-status="<?= $statusClass ?>" data-survei-ulang="<?= ($alt['verifikasi_status'] ?? '') === 'survei_ulang' ? 'true' : 'false' ?>">
                            <div class="nilai-card-header">
                                <div class="nilai-card-number"><?= $index + 1 ?></div>
                                <div>
                                    <h4 style="margin: 0; font-size: 15px;"><?= htmlspecialchars($alt['nama_kk']) ?></h4>
                                    <small class="text-muted">NIK: <?= htmlspecialchars($alt['nik']) ?></small>
                                </div>
                                <?php 
                                // Count how many criteria have values for this alternatif
                                $filled = 0;
                                $total = count($matriks['kriteria']);
                                foreach ($matriks['kriteria'] as $k) {
                                    if (!empty($nilai[$k['id']])) $filled++;
                                }
                                ?>
                                <div style="margin-left: auto;">
                                            <?php if (($alt['verifikasi_status'] ?? '') === 'survei_ulang'): ?>
                                                <span class="badge" style="margin-right: 5px; background: #ff9800; color: white;"><i class="fas fa-redo"></i> Survei Ulang</span>
                                            <?php endif; ?>
                                            <?php if (in_array($alt['verifikasi_status'] ?? '', ['disetujui', 'ditolak'])): ?>
                                                <span class="badge badge-secondary" style="margin-right: 5px;">Terkunci</span>
                                            <?php endif; ?>
                                            <span class="badge" style="background: <?= $filled === $total ? '#D4EDDA' : '#FFF3CD' ?>; color: <?= $filled === $total ? '#155724' : '#856404' ?>;">
                                                <?= $filled ?>/<?= $total ?> terisi
                                            </span>
                                        </div>
                                    </div>
                                    <div class="nilai-card-body">
                                        <?php 
                                        $isRowReadOnly = $isReadOnly || in_array($alt['verifikasi_status'] ?? '', ['disetujui', 'ditolak']);
                                        foreach ($matriks['kriteria'] as $k):  
                                    $id_k = $k['id'];
                                    $val = $nilai[$id_k] ?? null;
                                    $displayVal = $val ? $val['raw'] : '';
                                    $mappedVal = $val ? $val['nilai'] : '';
                                    $mode = $inputModes[$id_k];
                                    $rules = $kriteriaRules[$id_k] ?? [];
                                ?>
                                <div class="nilai-field">
                                    <label class="nilai-field-label">
                                        <span class="nilai-field-kode"><?= htmlspecialchars($k['kode']) ?></span>
                                        <?= htmlspecialchars($k['nama']) ?>
                                        <span style="font-weight: 400; color: var(--text-muted); font-size: 11px;">
                                            (<?= $k['tipe'] === 'benefit' ? '↑ Benefit' : '↓ Cost' ?>)
                                        </span>
                                    </label>
                                    <div class="nilai-field-input">
                                        <?php echo renderInputCard($alt['id'], $id_k, $mode, $rules, $displayVal, $isRowReadOnly, $k); ?>
                                    </div>
                                    <?php if ($role !== 'petugas' && $mappedVal !== '' && $mappedVal !== null): ?>
                                        <div class="nilai-field-mapped">
                                            Skor terproses: <strong><?= $mappedVal ?></strong>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if (!$isRowReadOnly): ?>
                            <div style="padding: 12px 20px; background: #f8fafc; border-top: 1px solid var(--border-light); text-align: right;">
                                <button type="button" class="btn btn-sm btn-primary" onclick="saveRow(<?= $alt['id'] ?>)">
                                    <i class="fas fa-save"></i> Simpan Orang Ini
                                </button>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!$isReadOnly): ?>
                    <div class="form-actions" style="margin-top: 15px; display: flex; gap: 10px; align-items: center;">
                        <button type="submit" name="action" value="save_all" class="btn btn-success">
                            <i class="fas fa-save"></i> Simpan Semua Nilai
                        </button>
                        <button type="submit" name="action" value="save_selected" class="btn btn-primary" id="btnSaveSelected" style="display: none;">
                            <i class="fas fa-check-square"></i> Simpan Data Terpilih
                        </button>
                        <small class="text-muted">
                            <i class="fas fa-info-circle"></i> Sistem akan otomatis mengkonversi input mentah ke skor baku berdasarkan aturan yang telah ditentukan admin.
                        </small>
                    </div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php
/**
 * Render an input element based on mode (for table view)
 */
function renderInput($altId, $kriteriaId, $mode, $rules, $currentVal, $isReadOnly, $kriteria) {
    $name = "nilai[{$altId}][{$kriteriaId}]";
    $html = '';
    
    switch ($mode) {
        case 'dropdown_teks':
            $html .= '<select name="'.$name.'" class="form-control nilai-select" style="width: 100%; min-width: 130px; margin: 0 auto; padding: 5px; font-size: 12px;" '.($isReadOnly ? 'disabled' : 'required').'>';
            $html .= '<option value="">-- Pilih --</option>';
            foreach ($rules as $rule) {
                $selected = (strtolower(trim($currentVal)) === strtolower(trim($rule['teks']))) ? 'selected' : '';
                $html .= '<option value="'.htmlspecialchars($rule['teks']).'" '.$selected.'>'.htmlspecialchars($rule['teks']).'</option>';
            }
            $html .= '</select>';
            break;
            
        case 'dropdown_range':
            $html .= '<select name="'.$name.'" class="form-control nilai-select" style="width: 100%; min-width: 150px; margin: 0 auto; padding: 5px; font-size: 12px;" '.($isReadOnly ? 'disabled' : 'required').'>';
            $html .= '<option value="">-- Pilih --</option>';
            foreach ($rules as $rule) {
                $label = formatRuleLabel($rule, $kriteria);
                // The value sent is a representative number within the range so mapValue can find it
                $representativeVal = getRepresentativeValue($rule);
                $selected = '';
                if ($currentVal !== '') {
                    // Check if the current raw value maps to this rule
                    $cleanCurrent = str_replace(['Rp', 'rp', ' ', '.'], '', (string)$currentVal);
                    $cleanCurrent = str_replace(',', '.', $cleanCurrent);
                    if (is_numeric($cleanCurrent)) {
                        $numVal = (float)$cleanCurrent;
                        $passMin = ($rule['batas_bawah'] === null) || ($numVal >= (float)$rule['batas_bawah']);
                        $passMax = ($rule['batas_atas'] === null) || ($numVal <= (float)$rule['batas_atas']);
                        if ($passMin && $passMax) $selected = 'selected';
                    }
                }
                $html .= '<option value="'.$representativeVal.'" '.$selected.'>'.$label.'</option>';
            }
            $html .= '</select>';
            break;
            
        case 'rupiah_direct':
            // Bersihkan format '.00' dari database jika ada, agar JS tidak salah menerjemahkannya
            $valToDisplay = $currentVal;
            if (preg_match('/^\d+\.\d{2}$/', (string)$currentVal)) {
                $valToDisplay = floor((float)$currentVal);
            }
            if ($valToDisplay !== '' && is_numeric($valToDisplay)) {
                $valToDisplay = 'Rp ' . number_format((float)$valToDisplay, 0, ',', '.');
            }
            $html .= '<input type="text" name="'.$name.'" class="form-control format-rupiah" style="width: 100%; min-width: 130px; text-align: center; margin: 0 auto; padding: 5px; font-size: 12px;" value="'.htmlspecialchars($valToDisplay ?? '').'" '.($isReadOnly ? 'readonly' : 'required').' placeholder="Rp ...">';
            break;
            
        case 'angka_direct':
        default:
            $html .= '<input type="text" name="'.$name.'" class="form-control" style="width: 100%; min-width: 100px; text-align: center; margin: 0 auto; padding: 5px; font-size: 12px;" value="'.htmlspecialchars($currentVal ?? '').'" '.($isReadOnly ? 'readonly' : 'required').' placeholder="Masukkan angka">';
            break;
    }
    
    return $html;
}

/**
 * Render an input element based on mode (for card view - wider, more descriptive)
 */
function renderInputCard($altId, $kriteriaId, $mode, $rules, $currentVal, $isReadOnly, $kriteria) {
    $name = "nilai[{$altId}][{$kriteriaId}]";
    $html = '';
    
    switch ($mode) {
        case 'dropdown_teks':
            $html .= '<select name="'.$name.'" class="form-control nilai-select-card" style="font-size: 13px;" '.($isReadOnly ? 'disabled' : 'required').'>';
            $html .= '<option value="">-- Pilih '.$kriteria['nama'].' --</option>';
            foreach ($rules as $rule) {
                $selected = (strtolower(trim($currentVal)) === strtolower(trim($rule['teks']))) ? 'selected' : '';
                $html .= '<option value="'.htmlspecialchars($rule['teks']).'" '.$selected.'>'.htmlspecialchars($rule['teks']).'</option>';
            }
            $html .= '</select>';
            break;
            
        case 'dropdown_range':
            $html .= '<select name="'.$name.'" class="form-control nilai-select-card" style="font-size: 13px;" '.($isReadOnly ? 'disabled' : 'required').'>';
            $html .= '<option value="">-- Pilih Rentang '.$kriteria['nama'].' --</option>';
            foreach ($rules as $rule) {
                $label = formatRuleLabel($rule, $kriteria);
                // The value sent is a representative number within the range so mapValue can find it
                $representativeVal = getRepresentativeValue($rule);
                $selected = '';
                if ($currentVal !== '') {
                    // Check if the current raw value maps to this rule
                    $cleanCurrent = str_replace(['Rp', 'rp', ' ', '.'], '', (string)$currentVal);
                    $cleanCurrent = str_replace(',', '.', $cleanCurrent);
                    if (is_numeric($cleanCurrent)) {
                        $numVal = (float)$cleanCurrent;
                        $passMin = ($rule['batas_bawah'] === null) || ($numVal >= (float)$rule['batas_bawah']);
                        $passMax = ($rule['batas_atas'] === null) || ($numVal <= (float)$rule['batas_atas']);
                        if ($passMin && $passMax) $selected = 'selected';
                    }
                }
                $html .= '<option value="'.$representativeVal.'" '.$selected.'>'.$label.'</option>';
            }
            $html .= '</select>';
            break;
            
        case 'rupiah_direct':
            // Bersihkan format '.00' dari database jika ada, agar JS tidak salah menerjemahkannya
            $valToDisplay = $currentVal;
            if (preg_match('/^\d+\.\d{2}$/', (string)$currentVal)) {
                $valToDisplay = floor((float)$currentVal);
            }
            if ($valToDisplay !== '' && is_numeric($valToDisplay)) {
                $valToDisplay = 'Rp ' . number_format((float)$valToDisplay, 0, ',', '.');
            }
            $html .= '<input type="text" name="'.$name.'" class="form-control format-rupiah" style="font-size: 13px;" value="'.htmlspecialchars($valToDisplay).'" '.($isReadOnly ? 'readonly' : 'required').' placeholder="Masukkan jumlah dalam Rupiah">';
            break;
            
        case 'angka_direct':
        default:
            $html .= '<input type="text" name="'.$name.'" class="form-control" style="font-size: 13px;" value="'.htmlspecialchars($currentVal).'" '.($isReadOnly ? 'readonly' : 'required').' placeholder="Masukkan angka">';
            break;
    }
    
    return $html;
}

/**
 * Create a human-friendly label for a range rule
 */
function formatRuleLabel($rule, $kriteria) {
    $b = $rule['batas_bawah'];
    $a = $rule['batas_atas'];
    
    if ($kriteria['tipe_input'] === 'rupiah') {
        $bF = $b !== null ? 'Rp ' . number_format((float)$b, 0, ',', '.') : '∞';
        $aF = $a !== null ? 'Rp ' . number_format((float)$a, 0, ',', '.') : '∞';
        if ($b !== null && $a !== null) return "$bF - $aF";
        elseif ($b !== null) return "≥ $bF";
        elseif ($a !== null) return "≤ $aF";
        else return "Semua";
    } else {
        if ($b !== null && $a !== null) {
            if ((float)$b === (float)$a) return number_format((float)$b, 0, '', '') . " Orang";
            return "$b - $a";
        }
        elseif ($b !== null) return "≥ $b";
        elseif ($a !== null) return "≤ $a";
        else return "Semua";
    }
}

/**
 * Get a representative numeric value for a range rule (used as the raw_data sent)
 */
function getRepresentativeValue($rule) {
    $b = $rule['batas_bawah'];
    $a = $rule['batas_atas'];
    if ($b !== null && $a !== null) {
        // Use the midpoint or lower bound
        return $b;
    } elseif ($b !== null) {
        return $b;
    } elseif ($a !== null) {
        return $a;
    }
    return 0;
}
?>

<style>
/* View Toggle Buttons */
.btn-view {
    background: var(--bg-main);
    color: var(--text-secondary);
    border: 1px solid var(--border-light);
    font-size: 12px;
    padding: 6px 14px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.2s;
}
.btn-view:hover {
    background: #e8f0fe;
    border-color: var(--primary);
    color: var(--primary);
}
.btn-view.active {
    background: var(--primary);
    color: #fff;
    border-color: var(--primary);
}

/* Card View Styles */
.nilai-card {
    border: 1px solid var(--border-light);
    border-radius: 10px;
    margin-bottom: 16px;
    overflow: hidden;
    transition: box-shadow 0.2s;
}
.nilai-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
}
.nilai-card-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 20px;
    background: var(--bg-main);
    border-bottom: 1px solid var(--border-light);
}
.nilai-card-number {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--primary);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 700;
    flex-shrink: 0;
}
.nilai-card-body {
    padding: 16px 20px;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 14px;
}
.nilai-field {
    background: var(--bg-main);
    border: 1px solid var(--border-light);
    border-radius: 8px;
    padding: 12px 14px;
    transition: border-color 0.2s;
}
.nilai-field:focus-within {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}
.nilai-field-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: var(--text-secondary);
    margin-bottom: 8px;
}
.nilai-field-kode {
    display: inline-block;
    background: var(--primary);
    color: #fff;
    font-size: 10px;
    padding: 1px 6px;
    border-radius: 3px;
    margin-right: 4px;
    font-weight: 700;
}
.nilai-field-input {
    margin-bottom: 0;
}
.nilai-field-input select,
.nilai-field-input input {
    width: 100% !important;
    font-size: 13px !important;
}
.nilai-field-mapped {
    margin-top: 6px;
    font-size: 11px;
    color: #27AE60;
    padding: 3px 8px;
    background: #D4EDDA;
    border-radius: 4px;
    display: inline-block;
}
.nilai-select-card {
    padding: 8px 10px !important;
}

/* Select styling enhancement */
.nilai-select, .nilai-select-card {
    appearance: auto;
    cursor: pointer;
}
.nilai-select:focus, .nilai-select-card:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
}

@media (max-width: 768px) {
    .nilai-card-body {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
function switchView(mode) {
    var tableView = document.getElementById('view-table');
    var cardView = document.getElementById('view-card');
    var btnTable = document.getElementById('btn-view-table');
    var btnCard = document.getElementById('btn-view-card');
    
    if (mode === 'table') {
        // Sync card -> table before switching
        syncValues('view-card', 'view-table');
        tableView.style.display = 'block';
        cardView.style.display = 'none';
        btnTable.classList.add('active');
        btnCard.classList.remove('active');
        // Enable table fields, disable card fields
        toggleFields('view-table', false);
        toggleFields('view-card', true);
    } else {
        // Sync table -> card before switching
        syncValues('view-table', 'view-card');
        tableView.style.display = 'none';
        cardView.style.display = 'block';
        btnTable.classList.remove('active');
        btnCard.classList.add('active');
        // Enable card fields, disable table fields
        toggleFields('view-card', false);
        toggleFields('view-table', true);
    }
}

function toggleFields(viewId, disabled) {
    var view = document.getElementById(viewId);
    if (!view) return;
    var inputs = view.querySelectorAll('input[name], select[name]');
    inputs.forEach(function(el) {
        el.disabled = disabled;
    });
}

function syncValues(fromViewId, toViewId) {
    var fromView = document.getElementById(fromViewId);
    var toView = document.getElementById(toViewId);
    if (!fromView || !toView) return;
    
    var fromInputs = fromView.querySelectorAll('input[name], select[name]');
    fromInputs.forEach(function(fromEl) {
        var toEl = toView.querySelector('[name="' + fromEl.name + '"]');
        if (toEl) {
            toEl.value = fromEl.value;
        }
    });
}

function filterStatusData() {
    var status = document.getElementById('filterStatus').value;
    
    // Filter Table Rows
    var tableRows = document.querySelectorAll('#view-table tbody tr.alt-row');
    tableRows.forEach(function(row) {
        var rowStatus = row.getAttribute('data-status');
        var rowSurveiUlang = row.getAttribute('data-survei-ulang');
        var show = false;
        
        if (status === 'all') show = true;
        else if (status === 'incomplete') show = (rowStatus === 'empty' || rowStatus === 'partial');
        else if (status === 'survei_ulang') show = (rowSurveiUlang === 'true');
        else show = (rowStatus === status);
        
        row.style.display = show ? '' : 'none';
    });
    
    // Filter Cards
    var cards = document.querySelectorAll('#view-card .alt-card');
    cards.forEach(function(card) {
        var cardStatus = card.getAttribute('data-status');
        var cardSurveiUlang = card.getAttribute('data-survei-ulang');
        var show = false;
        
        if (status === 'all') show = true;
        else if (status === 'incomplete') show = (cardStatus === 'empty' || cardStatus === 'partial');
        else if (status === 'survei_ulang') show = (cardSurveiUlang === 'true');
        else show = (cardStatus === status);
        
        card.style.display = show ? 'block' : 'none';
    });
}

function saveRow(altId) {
    // Disable inputs that do not belong to this altId so we only submit this row
    document.querySelectorAll('input[name^="nilai["], select[name^="nilai["]').forEach(function(el) {
        if (el.name.indexOf('nilai[' + altId + ']') === -1) {
            el.disabled = true;
        }
    });
    
    const form = document.getElementById('formNilai');
    form.dataset.singleSubmit = "true"; // Flag to bypass syncValues in submit event
    
    // Create a hidden button to trigger standard form submission
    const btn = document.createElement('button');
    btn.type = 'submit';
    btn.style.display = 'none';
    form.appendChild(btn);
    btn.click();
}

document.addEventListener('DOMContentLoaded', function() {
    // Disable card view fields initially (table is default active view)
    toggleFields('view-card', true);
    
    // Rupiah formatter
    const rupiahInputs = document.querySelectorAll('.format-rupiah');
    
    function formatRupiah(angka, prefix) {
        let number_string = angka.replace(/[^,\d]/g, '').toString(),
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

    // Remove the old loop since PHP formats it initially, and event delegation handles dynamically typed values
    document.addEventListener('input', function(e) {
        if (e.target && e.target.classList && e.target.classList.contains('format-rupiah')) {
            e.target.value = formatRupiah(e.target.value, 'Rp');
        }
    });

    const formNilai = document.getElementById('formNilai');
    if (formNilai) {
        formNilai.addEventListener('submit', function() {
            if (this.dataset.singleSubmit !== "true") {
                // Bulk submit: Synchronize the currently active view to the inactive view before stripping
                if (document.getElementById('btn-view-table').classList.contains('active')) {
                    // Table is active, submit from card view to ensure all records (even paginated ones) are submitted
                    syncValues('view-table', 'view-card');
                    toggleFields('view-card', false);
                    toggleFields('view-table', true);
                }
            }
            
            // Clean rupiah format on all active inputs before submit
            document.querySelectorAll('input:not([disabled]).format-rupiah').forEach(function(input) {
                input.value = input.value.replace(/[^0-9]/g, '');
            });
        });
    }

    // Checkbox logic
    const checkAll = document.getElementById('checkAll');
    const checkItems = document.querySelectorAll('.checkItem');
    const btnSaveSelected = document.getElementById('btnSaveSelected');

    function toggleSaveSelectedBtn() {
        if (!btnSaveSelected) return;
        const anyChecked = document.querySelectorAll('.checkItem:checked').length > 0;
        btnSaveSelected.style.display = anyChecked ? 'inline-block' : 'none';
    }

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            checkItems.forEach(item => item.checked = checkAll.checked);
            toggleSaveSelectedBtn();
        });
    }

    checkItems.forEach(item => {
        item.addEventListener('change', function() {
            const allChecked = document.querySelectorAll('.checkItem:checked').length === checkItems.length;
            if (checkAll) checkAll.checked = allChecked;
            toggleSaveSelectedBtn();
        });
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
