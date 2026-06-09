<?php
require_once __DIR__ . '/config/database.php';
try {
    $pdo->exec('ALTER TABLE kriteria DROP FOREIGN KEY fk_kriteria_periode');
} catch (Exception $e) {}
try {
    $pdo->exec('ALTER TABLE kriteria DROP COLUMN periode_id');
} catch (Exception $e) {}
echo "Dropped periode_id.\n";
