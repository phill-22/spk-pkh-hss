<?php
// pages/users/form.php
require_once __DIR__ . '/../../includes/header.php';
$auth->checkAccess(['admin']);

$db = Database::getInstance();
$id = $_GET['id'] ?? null;
$user = null;
$error = '';
$success = '';

if ($id) {
    $stmt = $db->query("SELECT * FROM users WHERE id = ?", [$id]);
    $user = $stmt->fetch();
    if (!$user) {
        die("User tidak ditemukan.");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $nama_lengkap = $_POST['nama_lengkap'];
    $role = $_POST['role'];
    $password = $_POST['password'] ?? '';

    // Validasi username unique
    $check = $db->query("SELECT id FROM users WHERE username = ? AND id != ?", [$username, $id ?: 0])->fetch();
    
    if ($check) {
        $error = "Username sudah digunakan!";
    } else {
        if ($id) {
            // Update
            if (!empty($password)) {
                $hash = $auth->hashPassword($password);
                $db->query("UPDATE users SET username=?, nama_lengkap=?, role=?, password=? WHERE id=?", 
                    [$username, $nama_lengkap, $role, $hash, $id]);
            } else {
                $db->query("UPDATE users SET username=?, nama_lengkap=?, role=? WHERE id=?", 
                    [$username, $nama_lengkap, $role, $id]);
            }
            $auth->logActivity($_SESSION['user_id'], 'UPDATE_USER', "Update user ID: $id");
            $success = "Data pengguna berhasil diperbarui.";
            
            // Refresh data
            $user = $db->query("SELECT * FROM users WHERE id = ?", [$id])->fetch();
        } else {
            // Create
            if (empty($password)) {
                $error = "Password wajib diisi untuk pengguna baru.";
            } else {
                $hash = $auth->hashPassword($password);
                $db->query("INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)", 
                    [$username, $hash, $nama_lengkap, $role]);
                
                $newId = $db->lastInsertId();
                $auth->logActivity($_SESSION['user_id'], 'CREATE_USER', "Buat user ID: $newId");
                
                header("Location: index.php");
                exit;
            }
        }
    }
}
?>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <div class="card-header">
        <h3 class="card-title"><?= $id ? 'Edit Pengguna' : 'Tambah Pengguna' ?></h3>
        <a href="index.php" class="btn btn-sm btn-primary">Kembali</a>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" required 
                       value="<?= $user ? htmlspecialchars($user['nama_lengkap']) : '' ?>">
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" required 
                       value="<?= $user ? htmlspecialchars($user['username']) : '' ?>">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role" class="form-control" required>
                    <option value="">-- Pilih Role --</option>
                    <option value="admin" <?= ($user && $user['role'] == 'admin') ? 'selected' : '' ?>>Admin</option>
                    <option value="petugas" <?= ($user && $user['role'] == 'petugas') ? 'selected' : '' ?>>Petugas Lapangan</option>
                    <option value="pimpinan" <?= ($user && $user['role'] == 'pimpinan') ? 'selected' : '' ?>>Pimpinan</option>
                </select>
            </div>
            <div class="form-group">
                <label>Password <?= $id ? '<small class="text-muted">(Kosongkan jika tidak ingin mengubah)</small>' : '' ?></label>
                <input type="password" name="password" class="form-control" <?= $id ? '' : 'required' ?>>
            </div>
            
            <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
