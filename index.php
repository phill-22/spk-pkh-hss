<?php
// index.php (Login Page)
require_once 'config/app.php';
require_once 'classes/Auth.php';

$auth = new Auth();

// Redirect jika sudah login
if ($auth->isLoggedIn()) {
    header('Location: pages/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if ($auth->login($username, $password)) {
        $roleName = "Pengguna";
        if ($_SESSION['role'] === 'admin') $roleName = "Admin";
        elseif ($_SESSION['role'] === 'petugas') $roleName = "Petugas Lapangan";
        elseif ($_SESSION['role'] === 'pimpinan') $roleName = "Pimpinan";
        
        $_SESSION['flash_success'] = "Selamat datang $roleName, Anda berhasil login!";
        header('Location: pages/dashboard.php');
        exit;
    } else {
        $error = 'Username atau password salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME ?></title>
    <!-- Google Fonts Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
    <div class="login-wrapper">
    <div class="login-left">
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <img src="assets/img/logo-hss.png" alt="Logo" style="width: 80px; margin-bottom: 15px;">
                    <h2 style="color: #003366; font-size: 22px;">Sistem Pendukung Keputusan</h2>
                    <p>Penerima Bantuan PKH Dinsos HSS</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>
                
                <form action="" method="POST" class="login-form">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="form-control" placeholder="Masukkan Username Anda" required autofocus>
                    </div>
                    <div class="form-group">
                        <label for="password">Kata Sandi</label>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan Kata Sandi Anda" required>
                    </div>
                    <div style="margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                        <input type="checkbox" id="show_password" onclick="togglePassword()">
                        <label for="show_password" style="font-weight: 500; font-size: 13px; color: #003366; margin: 0; cursor: pointer;">Tampilkan Password</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block" style="background-color: #003366; border-color: #003366; padding: 12px; font-size: 15px; border-radius: 6px;">Masuk</button>
                    
                    <div style="margin-top: 25px; text-align: center; font-size: 13px; color: #555;">
                        <p>Belum Punya Akun ? <span style="color: #003366; font-weight: 600;">Silahkan Hubungi Admin PKH</span></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="login-right">
        <div class="login-right-content">
            <i class="fas fa-chart-line" style="font-size: 120px; color: rgba(255,255,255,0.9); margin-bottom: 30px;"></i>
            <h2>Masuk dan Evaluasi</h2>
            <p>Kelayakan Penerima Bantuan</p>
        </div>
        <!-- Decorative elements -->
        <div style="position:absolute; top: 10%; left: 10%; font-size: 24px; color: rgba(255,255,255,0.2);">~</div>
        <div style="position:absolute; bottom: 20%; right: 15%; font-size: 24px; color: rgba(255,255,255,0.2);">×</div>
        <div style="position:absolute; top: 30%; right: 10%; width: 40px; height: 60px; border: 2px dashed rgba(255,255,255,0.2); border-radius: 20px;"></div>
    </div>
    </div>

    <script>
        function togglePassword() {
            var pwd = document.getElementById("password");
            if (pwd.type === "password") {
                pwd.type = "text";
            } else {
                pwd.type = "password";
            }
        }

        // Kustomisasi pesan error validasi HTML5 form
        document.addEventListener('DOMContentLoaded', function() {
            const requiredElements = document.querySelectorAll('input[required], select[required], textarea[required]');
            requiredElements.forEach(el => {
                el.addEventListener('invalid', function(e) {
                    if (this.validity.valueMissing) {
                        this.setCustomValidity('Harap Isi Bidang Ini');
                    }
                });
                
                const clearValidity = function() {
                    this.setCustomValidity('');
                };
                el.addEventListener('input', clearValidity);
                el.addEventListener('change', clearValidity);
            });
        });
    </script>
</body>
</html>
