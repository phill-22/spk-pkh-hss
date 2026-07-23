<?php
// pages/users/profil.php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../classes/Database.php';

$db = Database::getInstance();
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    die("Akses ditolak.");
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if (empty($nama_lengkap) || empty($username)) {
        $error = "Nama lengkap dan username tidak boleh kosong.";
    } else {
        // Cek username bentrok
        $stmt = $db->query("SELECT id FROM users WHERE username = ? AND id != ?", [$username, $userId]);
        if ($stmt->fetch()) {
            $error = "Username sudah digunakan, silakan pilih yang lain.";
        } else {
            // Update
            if (!empty($password)) {
                if ($password !== $konfirmasi) {
                    $error = "Konfirmasi password tidak cocok.";
                } else {
                    $hashed = password_hash($password, PASSWORD_BCRYPT);
                    $db->query("UPDATE users SET nama_lengkap = ?, username = ?, password = ? WHERE id = ?", [$nama_lengkap, $username, $hashed, $userId]);
                    $success = "Profil dan password berhasil diperbarui.";
                }
            } else {
                $db->query("UPDATE users SET nama_lengkap = ?, username = ? WHERE id = ?", [$nama_lengkap, $username, $userId]);
                $success = "Profil berhasil diperbarui.";
            }

            if (empty($error)) {
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $_SESSION['username'] = $username;
                $auth->logActivity($userId, 'UPDATE_PROFIL', 'User memperbarui profilnya sendiri');
            }
        }
    }
}

$stmt = $db->query("SELECT * FROM users WHERE id = ?", [$userId]);
$user = $stmt->fetch();
?>

<div class="page-header">
    <div>
        <h2 class="page-title"><i class="fas fa-user-circle"></i> Profil Saya</h2>
        <p class="page-subtitle">Kelola informasi profil dan kata sandi Anda</p>
    </div>
</div>

<div>
    <!-- Top Information Area -->
    <div class="card" style="margin-bottom: 20px; border-top: 4px solid var(--primary); padding: 20px;">
        <div style="display: flex; align-items: center; gap: 25px; flex-wrap: wrap;">
            <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--primary), #60a5fa); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 35px; box-shadow: 0 4px 10px rgba(59, 130, 246, 0.3);">
                <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
            </div>
            
            <div style="flex: 1;">
                <h3 style="margin: 0 0 5px; font-weight: 700; color: #1e293b;"><?= htmlspecialchars($user['nama_lengkap']) ?></h3>
                <span class="badge" style="background: #e0e7ff; color: #4338ca; font-size: 13px; padding: 5px 10px; border-radius: 20px;">
                    <i class="fas fa-user-shield"></i> <?= ucfirst($user['role']) ?>
                </span>
            </div>
            
            <div style="flex: 2; min-width: 300px;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; display: flex; gap: 20px; flex-wrap: wrap;">
                    <?php if ($user['role'] === 'petugas'): ?>
                        <div>
                            <span style="font-size: 12px; color: #64748b; display: block; margin-bottom: 2px;"><i class="fas fa-map-marker-alt text-danger"></i> Wilayah Tugas</span>
                            <span style="font-size: 14px; font-weight: 600; color: #334155;"><?= htmlspecialchars($user['wilayah'] ?: 'Belum Diatur') ?></span>
                        </div>
                    <?php endif; ?>
                    <div>
                        <span style="font-size: 12px; color: #64748b; display: block; margin-bottom: 2px;"><i class="fas fa-user text-primary"></i> Username</span>
                        <span style="font-size: 14px; font-weight: 600; color: #334155;"><?= htmlspecialchars($user['username']) ?></span>
                    </div>
                    <div>
                        <span style="font-size: 12px; color: #64748b; display: block; margin-bottom: 2px;"><i class="fas fa-clock text-warning"></i> Terdaftar Sejak</span>
                        <span style="font-size: 14px; font-weight: 600; color: #334155;"><?= date('d M Y', strtotime($user['created_at'])) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Form Area -->
    <div class="card">
        <div class="card-header" style="background: white; border-bottom: 1px solid #e2e8f0; padding: 20px 25px;">
            <h3 class="card-title" style="margin: 0; font-size: 18px; color: #0f172a;"><i class="fas fa-user-edit text-primary"></i> Pengaturan Profil</h3>
        </div>
        <div class="card-body" style="padding: 25px;">
            <?php if ($success): ?>
                <div class="alert alert-success" style="border-left: 4px solid #10b981;"><i class="fas fa-check-circle"></i> <?= $success ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger" style="border-left: 4px solid #ef4444;"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <h5 style="color: #475569; font-size: 15px; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">1. Informasi Pribadi</h5>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Nama Lengkap</label>
                    <div class="input-group" style="display: flex; align-items: center; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 10px;">
                        <i class="fas fa-id-card" style="color: #94a3b8; margin-right: 10px;"></i>
                        <input type="text" name="nama_lengkap" class="form-control" style="border: none; background: transparent; padding-left: 0; box-shadow: none;" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Username</label>
                    <div class="input-group" style="display: flex; align-items: center; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 10px;">
                        <i class="fas fa-at" style="color: #94a3b8; margin-right: 10px;"></i>
                        <input type="text" name="username" class="form-control" style="border: none; background: transparent; padding-left: 0; box-shadow: none;" value="<?= htmlspecialchars($user['username']) ?>" required>
                    </div>
                </div>
                
                <h5 style="color: #475569; font-size: 15px; margin-top: 30px; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">2. Keamanan Akun</h5>
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; padding: 8px 12px; border-radius: 4px; display: inline-block; margin-bottom: 20px;">
                    <i class="fas fa-key text-success"></i> <span style="font-size: 13px; color: #166534;">Biarkan kolom di bawah kosong jika Anda tidak ingin mengubah kata sandi.</span>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Password Baru</label>
                    <div class="input-group" style="display: flex; align-items: center; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 10px;">
                        <i class="fas fa-lock" style="color: #94a3b8; margin-right: 10px;"></i>
                        <input type="password" name="password" id="pass1" class="form-control" style="border: none; box-shadow: none; padding-left: 0;" placeholder="Masukkan password baru">
                        <i class="fas fa-eye toggle-password" style="cursor: pointer; color: #94a3b8;" onclick="togglePass('pass1', this)"></i>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="font-weight: 500; margin-bottom: 8px; display: block;">Konfirmasi Password</label>
                    <div class="input-group" style="display: flex; align-items: center; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 10px;">
                        <i class="fas fa-lock" style="color: #94a3b8; margin-right: 10px;"></i>
                        <input type="password" name="konfirmasi_password" id="pass2" class="form-control" style="border: none; box-shadow: none; padding-left: 0;" placeholder="Ulangi password baru">
                        <i class="fas fa-eye toggle-password" style="cursor: pointer; color: #94a3b8;" onclick="togglePass('pass2', this)"></i>
                    </div>
                </div>
                
                <div style="margin-top: 30px; display: flex; gap: 10px; border-top: 1px solid #e2e8f0; padding-top: 20px;">
                    <button type="submit" class="btn btn-primary" style="padding: 10px 25px;"><i class="fas fa-save"></i> Simpan Perubahan</button>
                    <a href="<?= base_url('pages/dashboard.php') ?>" class="btn btn-secondary" style="padding: 10px 25px;">Kembali</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function togglePass(id, icon) {
    var input = document.getElementById(id);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
        icon.style.color = "#3b82f6";
    } else {
        input.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
        icon.style.color = "#94a3b8";
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
