<?php
// pages/users/create.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin']);

$db = Database::getInstance();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $nama_lengkap = $_POST['nama_lengkap'];
    $nip = $_POST['nip'] ?? null;
    $jabatan = $_POST['jabatan'] ?? null;
    $role = $_POST['role'];
    $password = $_POST['password'] ?? '';

    // Cek ketersediaan pimpinan
    $pimpinanExists = $db->query("SELECT id FROM users WHERE role = 'pimpinan'")->fetch();
    
    if ($role === 'pimpinan' && $pimpinanExists) {
        $error = "Role Pimpinan hanya boleh diisi oleh 1 orang!";
    }

    // Validasi username unique
    $check = $db->query("SELECT id FROM users WHERE username = ?", [$username])->fetch();
    // Validasi nip unique
    if (!empty($nip)) {
        $checkNip = $db->query("SELECT id FROM users WHERE nip = ?", [$nip])->fetch();
        if ($checkNip) {
            $error = "NIP sudah digunakan oleh pengguna lain!";
        }
    }
    
    if ($check) {
        $error = "Username sudah digunakan!";
    } elseif ($error === '') {
        if (empty($password)) {
            $error = "Password wajib diisi untuk pengguna baru.";
        } else {
            $hash = $auth->hashPassword($password);
            $wilayah = ($role === 'petugas') ? ($_POST['wilayah'] ?? null) : null;
            $db->query("INSERT INTO users (username, password, nama_lengkap, nip, jabatan, role, wilayah) VALUES (?, ?, ?, ?, ?, ?, ?)", 
                [$username, $hash, $nama_lengkap, $nip, $jabatan, $role, $wilayah]);
            
            $newId = $db->lastInsertId();
            $auth->logActivity($_SESSION['user_id'], 'Tambah Pengguna', "Menambahkan pengguna baru: $nama_lengkap ($role)");
            
            header("Location: index.php?msg=created");
            exit;
        }
    }
}
?>

<div>
    <!-- Static Info Panel -->
    <div class="alert alert-info" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid var(--primary); color: #334155; padding: 15px 20px; border-radius: 6px; margin-bottom: 20px;">
        <h4 style="font-size: 16px; font-weight: 600; color: #1e293b; margin-bottom: 10px;"><i class="fas fa-info-circle text-primary"></i> Panduan Pengisian</h4>
        <div style="font-size: 13px; color: #475569; line-height: 1.6;">
            <p style="margin-bottom: 8px;">Isi formulir untuk menambahkan pengguna baru ke dalam sistem.</p>
            <ul style="padding-left: 20px; margin-bottom: 10px;">
                <li><strong>Username:</strong> Digunakan untuk login. Harus unik dan belum pernah didaftarkan.</li>
                <li><strong>Role:</strong> Menentukan hak akses pengguna.</li>
                <li><strong>Kata Sandi:</strong> Wajib diisi untuk pengguna baru.</li>
            </ul>
            <div style="background: #fffbeb; border: 1px solid #fef3c7; padding: 8px 12px; border-radius: 4px; display: inline-block;">
                <i class="fas fa-map-marker-alt text-warning"></i> <strong>Khusus Petugas Lapangan:</strong> Anda wajib menentukan wilayah tugas (Kecamatan). Petugas hanya akan melihat dan mengelola warga di wilayah ini.
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header" style="background: white; border-bottom: 1px solid #e2e8f0; padding: 20px 25px;">
            <h3 class="card-title" style="margin: 0; font-size: 18px; color: #0f172a;"><i class="fas fa-user-plus text-primary"></i> Tambah Pengguna Baru</h3>
        </div>
        <div class="card-body" style="padding: 25px;">
            <?php if ($error): ?>
                <div class="alert alert-danger" style="border-left: 4px solid #ef4444;"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <h5 style="color: #475569; font-size: 15px; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">1. Informasi Dasar</h5>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Nama Lengkap <span class="required" style="color:red;">*</span></label>
                    <input type="text" name="nama_lengkap" class="form-control" required value="<?= isset($_POST['nama_lengkap']) ? htmlspecialchars($_POST['nama_lengkap']) : '' ?>">
                </div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Username <span class="required" style="color:red;">*</span></label>
                    <input type="text" name="username" class="form-control" required value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">NIP</label>
                    <input type="text" name="nip" class="form-control" placeholder="Kosongkan jika tidak ada" value="<?= isset($_POST['nip']) ? htmlspecialchars($_POST['nip']) : '' ?>">
                </div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Jabatan</label>
                    <input type="text" name="jabatan" class="form-control" placeholder="Contoh: Kepala Dinas Sosial" value="<?= isset($_POST['jabatan']) ? htmlspecialchars($_POST['jabatan']) : '' ?>">
                </div>

                <h5 style="color: #475569; font-size: 15px; margin-top: 30px; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">2. Akses & Keamanan</h5>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Hak Akses (Role) <span class="required" style="color:red;">*</span></label>
                    <?php
                    $pimpinanExists = $db->query("SELECT id FROM users WHERE role = 'pimpinan'")->fetch();
                    $disablePimpinan = $pimpinanExists ? 'disabled' : '';
                    $pimpinanText = $pimpinanExists ? 'Pimpinan (Sudah Terisi)' : 'Pimpinan';
                    ?>
                    <select name="role" class="form-control" required style="background: #f8fafc;">
                        <option value="">-- Pilih Role --</option>
                        <option value="admin" <?= (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : '' ?>>Admin</option>
                        <option value="petugas" <?= (isset($_POST['role']) && $_POST['role'] == 'petugas') ? 'selected' : '' ?>>Petugas Lapangan</option>
                        <option value="pimpinan" <?= (isset($_POST['role']) && $_POST['role'] == 'pimpinan') ? 'selected' : '' ?> <?= $disablePimpinan ?>><?= $pimpinanText ?></option>
                    </select>
                </div>
                
                <div class="form-group" id="wilayah-group" style="display: <?= (isset($_POST['role']) && $_POST['role'] == 'petugas') ? 'block' : 'none' ?>; margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Wilayah Tugas (Kecamatan) <span class="required" style="color:red;">*</span></label>
                    <select name="wilayah" class="form-control" style="background: #f8fafc;">
                        <option value="">-- Pilih Kecamatan --</option>
                        <?php
                        $db = Database::getInstance();
                        $kecamatans = $db->query("SELECT nama FROM wilayah_kecamatan ORDER BY nama ASC")->fetchAll();
                        foreach ($kecamatans as $kec):
                            $selected = (isset($_POST['wilayah']) && $_POST['wilayah'] == $kec['nama']) ? 'selected' : '';
                            echo "<option value=\"{$kec['nama']}\" $selected>{$kec['nama']}</option>";
                        endforeach;
                        ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Password <span class="required" style="color:red;">*</span></label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div style="margin-top: 30px; display: flex; gap: 10px; border-top: 1px solid #e2e8f0; padding-top: 20px;">
                    <button type="submit" class="btn btn-success" style="padding: 10px 25px;"><i class="fas fa-save"></i> Simpan Data</button>
                    <a href="index.php" class="btn btn-secondary" style="padding: 10px 25px;">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelector('select[name="role"]').addEventListener('change', function() {
    var wilayahGroup = document.getElementById('wilayah-group');
    if (this.value === 'petugas') {
        wilayahGroup.style.display = 'block';
        wilayahGroup.querySelector('select').required = true;
    } else {
        wilayahGroup.style.display = 'none';
        wilayahGroup.querySelector('select').required = false;
        wilayahGroup.querySelector('select').value = '';
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
