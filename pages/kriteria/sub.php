<?php
// pages/kriteria/sub.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin']);

require_once __DIR__ . '/../../classes/Kriteria.php';
require_once __DIR__ . '/../../classes/SubKriteria.php';

$kriteriaModel = new Kriteria();
$subModel = new SubKriteria();

$kriteria_id = $_GET['id'] ?? null;
if (!$kriteria_id) {
    header('Location: index.php');
    exit;
}

$kriteria = $kriteriaModel->getById($kriteria_id);
if (!$kriteria || $kriteria['periode_id'] != $globalPeriodeId) {
    header('Location: index.php');
    exit;
}

// Block if Arsip
$isReadOnly = ($role === 'pimpinan' || $isArsip);
if ($isReadOnly) {
    die("Akses ditolak.");
}

$rules = $subModel->getByKriteriaId($kriteria_id);

// Handle Delete
if (isset($_GET['delete'])) {
    $subModel->delete($_GET['delete']);
    header("Location: sub.php?id=$kriteria_id&msg=deleted");
    exit;
}

// Handle Form Submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'kriteria_id' => $kriteria_id,
        'tipe_aturan' => $_POST['tipe_aturan'],
        'batas_bawah' => $_POST['batas_bawah'] ?? null,
        'batas_atas' => $_POST['batas_atas'] ?? null,
        'teks' => $_POST['teks'] ?? null,
        'nilai' => $_POST['nilai']
    ];
    $subModel->create($data);
    header("Location: sub.php?id=$kriteria_id&msg=added");
    exit;
}
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-list-ul"></i> Aturan Sub-Kriteria</h2>
        <p class="page-subtitle">Kriteria: <?= htmlspecialchars($kriteria['nama']) ?> (<?= $kriteria['kode'] ?>)</p>
    </div>
    <div>
        <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <?php if ($_GET['msg'] === 'added'): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Aturan berhasil ditambahkan.</div>
    <?php elseif ($_GET['msg'] === 'deleted'): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Aturan berhasil dihapus.</div>
    <?php endif; ?>
<?php endif; ?>

<div class="row">
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Tambah Aturan Baru</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="sub.php?id=<?= $kriteria_id ?>">
                    <div class="form-group">
                        <label>Tipe Aturan</label>
                        <select name="tipe_aturan" id="tipe_aturan" class="form-control" required onchange="toggleTipeAturan()">
                            <option value="range">Range (Angka / Rupiah)</option>
                            <option value="teks">Pencocokan Teks (Exact/Partial)</option>
                        </select>
                    </div>

                    <div id="form_range">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Batas Bawah (>=)</label>
                                    <input type="number" step="0.01" name="batas_bawah" class="form-control" placeholder="Kosong = tak terhingga">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Batas Atas (<=)</label>
                                    <input type="number" step="0.01" name="batas_atas" class="form-control" placeholder="Kosong = tak terhingga">
                                </div>
                            </div>
                        </div>
                        <small class="text-muted" style="display:block; margin-bottom: 15px;">Jika input berupa angka, dan nilainya berada dalam rentang di atas, maka aturan terpenuhi.</small>
                    </div>

                    <div id="form_teks" style="display:none;">
                        <div class="form-group">
                            <label>Teks Pencocokan</label>
                            <input type="text" name="teks" class="form-control" placeholder="Contoh: Kayu, Keramik">
                            <small class="text-muted">Aturan terpenuhi jika input mengandung kata ini (case insensitive).</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Nilai / Skor (Baku)</label>
                        <input type="number" step="0.01" name="nilai" class="form-control" required placeholder="Contoh: 1, 2, 3, 4">
                        <small class="text-muted">Skor yang akan digunakan dalam perhitungan SAW/VIKOR.</small>
                    </div>

                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Tambah Aturan</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Daftar Aturan Pemetaan</h3>
            </div>
            <div class="card-body">
                <?php if (empty($rules)): ?>
                    <div class="alert alert-warning">Belum ada aturan untuk kriteria ini. Semua input akan dianggap sebagai skor langsung.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead style="background: var(--bg-main);">
                                <tr>
                                    <th>Kondisi (Aturan)</th>
                                    <th>Skor Baku</th>
                                    <th width="80" style="text-align:center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rules as $rule): ?>
                                <tr>
                                    <td>
                                        <?php if ($rule['tipe_aturan'] === 'range'): ?>
                                            <span class="badge" style="background:#3498DB; color:#fff;">Range</span> 
                                            <?php
                                            $b = $rule['batas_bawah'];
                                            $a = $rule['batas_atas'];
                                            if ($b !== null && $a !== null) echo "$b &le; X &le; $a";
                                            elseif ($b !== null) echo "X &ge; $b";
                                            elseif ($a !== null) echo "X &le; $a";
                                            else echo "Semua Angka";
                                            ?>
                                        <?php else: ?>
                                            <span class="badge" style="background:#8E44AD; color:#fff;">Teks</span> 
                                            Mengandung: "<strong><?= htmlspecialchars($rule['teks']) ?></strong>"
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-weight: bold; font-size: 1.1em; color: var(--primary);">
                                        <?= (float)$rule['nilai'] ?>
                                    </td>
                                    <td style="text-align:center;">
                                        <a href="sub.php?id=<?= $kriteria_id ?>&delete=<?= $rule['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus aturan ini?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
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

<script>
function toggleTipeAturan() {
    var tipe = document.getElementById('tipe_aturan').value;
    if (tipe === 'range') {
        document.getElementById('form_range').style.display = 'block';
        document.getElementById('form_teks').style.display = 'none';
    } else {
        document.getElementById('form_range').style.display = 'none';
        document.getElementById('form_teks').style.display = 'block';
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
