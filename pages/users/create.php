<?php
// pages/users/create.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin']);

$db = Database::getInstance();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $nama_lengkap = $_POST['nama_lengkap'];
    $role = $_POST['role'];
    $password = $_POST['password'] ?? '';

    // Validasi username unique
    $check = $db->query("SELECT id FROM users WHERE username = ?", [$username])->fetch();
    
    if ($check) {
        $error = "Username sudah digunakan!";
    } else {
        if (empty($password)) {
            $error = "Password wajib diisi untuk pengguna baru.";
        } else {
            $hash = $auth->hashPassword($password);
            $db->query("INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)", 
                [$username, $hash, $nama_lengkap, $role]);
            
            $newId = $db->lastInsertId();
            $auth->logActivity($_SESSION['user_id'], 'Tambah Pengguna', "Menambahkan pengguna baru: $nama_lengkap ($role)");
            
            header("Location: index.php");
            exit;
        }
    }
}
?>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header">
        <h3 class="card-title">Tambah Pengguna</h3>
        <a href="index.php" class="btn btn-sm btn-primary">Kembali</a>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" required value="<?= isset($_POST['nama_lengkap']) ? htmlspecialchars($_POST['nama_lengkap']) : '' ?>">
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" required value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role" class="form-control" required>
                    <option value="">-- Pilih Role --</option>
                    <option value="admin" <?= (isset($_POST['role']) && $_POST['role'] == 'admin') ? 'selected' : '' ?>>Admin</option>
                    <option value="petugas" <?= (isset($_POST['role']) && $_POST['role'] == 'petugas') ? 'selected' : '' ?>>Petugas Lapangan</option>
                    <option value="pimpinan" <?= (isset($_POST['role']) && $_POST['role'] == 'pimpinan') ? 'selected' : '' ?>>Pimpinan</option>
                </select>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            
            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
