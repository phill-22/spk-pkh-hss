<?php
// pages/nilai/index.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin', 'petugas', 'pimpinan']);

require_once __DIR__ . '/../../classes/Periode.php';
require_once __DIR__ . '/../../classes/NilaiAlternatif.php';
require_once __DIR__ . '/../../classes/SubKriteria.php';

$periodeModel = new Periode();
$nilaiModel = new NilaiAlternatif();
$subModel = new SubKriteria();

$isReadOnly = ($role === 'pimpinan');
$activePeriodes = $periodeModel->getActive();
$selectedPeriodeId = $_GET['periode_id'] ?? ($activePeriodes[0]['id'] ?? null);

$matriks = null;
$isDataLengkap = false;

if ($selectedPeriodeId) {
    $matriks = $nilaiModel->getMatriksByPeriode($selectedPeriodeId);
    $isDataLengkap = $nilaiModel->isDataLengkap($selectedPeriodeId);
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
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Data nilai berhasil disimpan dan diproses oleh sistem.</div>
<?php endif; ?>

<!-- Filter Periode -->
<div class="card">
    <div class="card-body" style="padding: 15px 25px;">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label><i class="fas fa-calendar-alt"></i> Pilih Periode:</label>
                <select name="periode_id" class="form-control form-control-sm" onchange="this.form.submit()">
                    <?php if (empty($activePeriodes)): ?>
                        <option value="">-- Tidak ada periode aktif --</option>
                    <?php else: ?>
                        <?php foreach ($activePeriodes as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= $selectedPeriodeId == $p['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if ($matriks): ?>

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

                <!-- VIEW MODE TOGGLE -->
                <div style="display: flex; gap: 8px; margin-bottom: 15px;">
                    <button type="button" class="btn btn-sm btn-view active" id="btn-view-table" onclick="switchView('table')">
                        <i class="fas fa-table"></i> Tampilan Tabel
                    </button>
                    <button type="button" class="btn btn-sm btn-view" id="btn-view-card" onclick="switchView('card')">
                        <i class="fas fa-id-card"></i> Tampilan Kartu (Per Orang)
                    </button>
                </div>

                <form action="save.php" method="POST" id="formNilai">
                    <input type="hidden" name="periode_id" value="<?= $selectedPeriodeId ?>">
                    
                    <!-- TABLE VIEW -->
                    <div id="view-table">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead style="background: var(--bg-main);">
                                    <tr>
                                        <th style="min-width: 50px; text-align: center;">No</th>
                                        <th style="min-width: 200px;">Nama Calon (NIK)</th>
                                        <?php foreach ($matriks['kriteria'] as $k): ?>
                                            <th style="text-align: center; min-width: 150px;">
                                                <?= htmlspecialchars($k['nama']) ?>
                                                <div style="font-size: 10px; font-weight: normal; color: var(--text-muted);">
                                                    <?= $k['tipe'] === 'benefit' ? '↑ Benefit' : '↓ Cost' ?>
                                                </div>
                                            </th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($matriks['data'] as $index => $row): 
                                        $alt = $row['alternatif'];
                                        $nilai = $row['nilai'];
                                    ?>
                                    <tr>
                                        <td style="text-align: center; font-weight: 600; color: var(--text-muted);"><?= $index + 1 ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($alt['nama_kk']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($alt['nik']) ?></small>
                                        </td>
                                        <?php foreach ($matriks['kriteria'] as $k): 
                                            $id_k = $k['id'];
                                            $val = $nilai[$id_k] ?? null;
                                            $displayVal = $val ? $val['raw'] : '';
                                            $mode = $inputModes[$id_k];
                                            $rules = $kriteriaRules[$id_k] ?? [];
                                        ?>
                                            <td style="padding: 5px;">
                                                <?php echo renderInput($alt['id'], $id_k, $mode, $rules, $displayVal, $isReadOnly, $k); ?>
                                            </td>
                                        <?php endforeach; ?>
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
                        ?>
                        <div class="nilai-card">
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
                                    <span class="badge" style="background: <?= $filled === $total ? '#D4EDDA' : '#FFF3CD' ?>; color: <?= $filled === $total ? '#155724' : '#856404' ?>;">
                                        <?= $filled ?>/<?= $total ?> terisi
                                    </span>
                                </div>
                            </div>
                            <div class="nilai-card-body">
                                <?php foreach ($matriks['kriteria'] as $k): 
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
                                        <?php echo renderInputCard($alt['id'], $id_k, $mode, $rules, $displayVal, $isReadOnly, $k); ?>
                                    </div>
                                    <?php if ($mappedVal !== '' && $mappedVal !== null): ?>
                                        <div class="nilai-field-mapped">
                                            Skor terproses: <strong><?= $mappedVal ?></strong>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!$isReadOnly): ?>
                    <div class="form-actions" style="margin-top: 15px; display: flex; gap: 10px; align-items: center;">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Simpan Semua Nilai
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
            $html .= '<select name="'.$name.'" class="form-control nilai-select" style="width: 150px; margin: 0 auto; padding: 5px; font-size: 12px;" '.($isReadOnly ? 'disabled' : 'required').'>';
            $html .= '<option value="">-- Pilih --</option>';
            foreach ($rules as $rule) {
                $selected = (strtolower(trim($currentVal)) === strtolower(trim($rule['teks']))) ? 'selected' : '';
                $html .= '<option value="'.htmlspecialchars($rule['teks']).'" '.$selected.'>'.htmlspecialchars($rule['teks']).' (Skor '.(float)$rule['nilai'].')</option>';
            }
            $html .= '</select>';
            break;
            
        case 'dropdown_range':
            $html .= '<select name="'.$name.'" class="form-control nilai-select" style="width: 170px; margin: 0 auto; padding: 5px; font-size: 12px;" '.($isReadOnly ? 'disabled' : 'required').'>';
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
                $html .= '<option value="'.$representativeVal.'" '.$selected.'>'.$label.' → Skor '.(float)$rule['nilai'].'</option>';
            }
            $html .= '</select>';
            break;
            
        case 'rupiah_direct':
            // Bersihkan format '.00' dari database jika ada, agar JS tidak salah menerjemahkannya
            $valToDisplay = $currentVal;
            if (preg_match('/^\d+\.\d{2}$/', (string)$currentVal)) {
                $valToDisplay = floor((float)$currentVal);
            }
            $html .= '<input type="text" name="'.$name.'" class="form-control format-rupiah" style="width: 150px; text-align: center; margin: 0 auto; padding: 5px; font-size: 12px;" value="'.htmlspecialchars($valToDisplay).'" '.($isReadOnly ? 'readonly' : 'required').' placeholder="Rp ...">';
            break;
            
        case 'angka_direct':
        default:
            $html .= '<input type="text" name="'.$name.'" class="form-control" style="width: 130px; text-align: center; margin: 0 auto; padding: 5px; font-size: 12px;" value="'.htmlspecialchars($currentVal).'" '.($isReadOnly ? 'readonly' : 'required').' placeholder="Masukkan angka">';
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
            $html .= '<select name="'.$name.'" class="form-control nilai-select-card" '.($isReadOnly ? 'disabled' : 'required').'>';
            $html .= '<option value="">-- Pilih '.$kriteria['nama'].' --</option>';
            foreach ($rules as $rule) {
                $selected = (strtolower(trim($currentVal)) === strtolower(trim($rule['teks']))) ? 'selected' : '';
                $html .= '<option value="'.htmlspecialchars($rule['teks']).'" '.$selected.'>'.htmlspecialchars($rule['teks']).' → Skor '.(float)$rule['nilai'].'</option>';
            }
            $html .= '</select>';
            break;
            
        case 'dropdown_range':
            $html .= '<select name="'.$name.'" class="form-control nilai-select-card" '.($isReadOnly ? 'disabled' : 'required').'>';
            $html .= '<option value="">-- Pilih Rentang '.$kriteria['nama'].' --</option>';
            foreach ($rules as $rule) {
                $label = formatRuleLabel($rule, $kriteria);
                $representativeVal = getRepresentativeValue($rule);
                $selected = '';
                if ($currentVal !== '') {
                    $cleanCurrent = str_replace(['Rp', 'rp', ' ', '.'], '', (string)$currentVal);
                    $cleanCurrent = str_replace(',', '.', $cleanCurrent);
                    if (is_numeric($cleanCurrent)) {
                        $numVal = (float)$cleanCurrent;
                        $passMin = ($rule['batas_bawah'] === null) || ($numVal >= (float)$rule['batas_bawah']);
                        $passMax = ($rule['batas_atas'] === null) || ($numVal <= (float)$rule['batas_atas']);
                        if ($passMin && $passMax) $selected = 'selected';
                    }
                }
                $html .= '<option value="'.$representativeVal.'" '.$selected.'>'.$label.' → Skor '.(float)$rule['nilai'].'</option>';
            }
            $html .= '</select>';
            break;
            
        case 'rupiah_direct':
            // Bersihkan format '.00' dari database jika ada, agar JS tidak salah menerjemahkannya
            $valToDisplay = $currentVal;
            if (preg_match('/^\d+\.\d{2}$/', (string)$currentVal)) {
                $valToDisplay = floor((float)$currentVal);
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

    rupiahInputs.forEach(function(input) {
        if(input.value) {
            input.value = formatRupiah(input.value, 'Rp');
        }
        input.addEventListener('input', function(e) {
            this.value = formatRupiah(this.value, 'Rp');
        });
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
