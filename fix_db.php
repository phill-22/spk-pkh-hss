<?php
$pdo = new PDO('mysql:host=localhost;dbname=spk_pkh;charset=utf8mb4', 'root', '');
$hash = password_hash('admin123', PASSWORD_BCRYPT);
$pdo->query("UPDATE users SET password = '$hash'");
echo "Passwords updated";
