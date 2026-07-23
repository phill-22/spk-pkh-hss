<?php
// config/app.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Makassar'); // Waktu Indonesia Tengah (sesuai HSS)

// Konstanta Aplikasi
define('APP_NAME', 'SPK Penentuan PKH');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost:8080/spk-pkh-hss');

// Konfigurasi Upload
define('UPLOAD_DIR', __DIR__ . '/../uploads/rumah/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/jpg']);

// Helper Function
function base_url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}
