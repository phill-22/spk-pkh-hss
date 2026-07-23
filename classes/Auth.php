<?php
// classes/Auth.php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/../config/app.php';

class Auth {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function login($username, $password) {
        $stmt = $this->db->query("SELECT * FROM users WHERE username = ?", [$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['wilayah'] = $user['wilayah'] ?? null;
            
            $this->logActivity($user['id'], 'LOGIN', 'User berhasil login');
            return true;
        }
        return false;
    }

    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->logActivity($_SESSION['user_id'], 'LOGOUT', 'User logout');
        }
        session_destroy();
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public function getRole() {
        return $_SESSION['role'] ?? null;
    }

    public function checkAccess($allowedRoles) {
        if (!$this->isLoggedIn()) {
            header('Location: ' . base_url('index.php'));
            exit;
        }
        
        $role = $this->getRole();
        if (!in_array($role, $allowedRoles)) {
            die("Akses Ditolak: Anda tidak memiliki izin untuk halaman ini.");
        }
    }

    public function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    public function logActivity($userId, $aksi, $keterangan) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $sql = "INSERT INTO log_aktivitas (user_id, aksi, keterangan, ip_address) VALUES (?, ?, ?, ?)";
        $this->db->query($sql, [$userId, $aksi, $keterangan, $ip]);
    }
}
