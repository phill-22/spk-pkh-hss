<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/classes/Database.php';

try {
    $db = Database::getInstance();
    
    // 1. Ensure 6 Criteria
    $kriteriaCount = $db->query("SELECT COUNT(*) as c FROM kriteria")->fetch()['c'];
    if ($kriteriaCount < 6) {
        $db->query("INSERT IGNORE INTO kriteria (kode, nama, tipe, ranking, bobot, tipe_input, keterangan, status) VALUES 
            ('K1', 'Penghasilan Orang Tua', 'cost', 1, 0.408333, 'rupiah', 'Penghasilan rata-rata per bulan', 'aktif'),
            ('K2', 'Kondisi Rumah', 'benefit', 2, 0.241667, 'angka', 'Kondisi fisik rumah (1=Sangat Buruk, 4=Baik)', 'aktif'),
            ('K3', 'Jumlah Tanggungan', 'benefit', 3, 0.158333, 'angka', 'Jumlah anak/tanggungan dalam keluarga', 'aktif'),
            ('K4', 'Status Pekerjaan', 'cost', 4, 0.102778, 'angka', 'Status pekerjaan kepala keluarga (1=Tetap, 4=Serabutan)', 'aktif'),
            ('K5', 'Material Dinding', 'benefit', 5, 0.061111, 'angka', 'Kondisi material dinding', 'aktif'),
            ('K6', 'Material Lantai', 'benefit', 6, 0.027778, 'angka', 'Kondisi material lantai', 'aktif')
        ");
        echo "Kriteria seeded.\n";
    }

    // 2. Ensure 1 Period exists
    $periode = $db->query("SELECT id FROM periode LIMIT 1")->fetch();
    if (!$periode) {
        $db->query("INSERT INTO periode (nama, bulan, tahun, status) VALUES ('Periode Mei 2026', 5, 2026, 'aktif')");
        $periodeId = $db->query("SELECT LAST_INSERT_ID() as id")->fetch()['id'];
        echo "Periode seeded.\n";
    } else {
        $periodeId = $periode['id'];
    }

    // 3. Generate 20 Alternatif
    $alternatifCount = $db->query("SELECT COUNT(*) as c FROM alternatif")->fetch()['c'];
    if ($alternatifCount < 20) {
        $needed = 20 - $alternatifCount;
        $names = ['Budi Santoso', 'Siti Aminah', 'Agus Supriyanto', 'Sri Wahyuni', 'Ahmad Hidayat', 'Nurhayati', 'Muhammad Yasin', 'Endang Sulastri', 'Hendra Gunawan', 'Siti Fatimah', 'Rudi Hermawan', 'Mulyani', 'Iwan Setiawan', 'Suharti', 'Dedi Kurniawan', 'Titik Sumarni', 'Eko Prasetyo', 'Siti Rohmah', 'Arif Rahman', 'Wati'];
        
        $kriteriaList = $db->query("SELECT id FROM kriteria ORDER BY id")->fetchAll();
        
        for ($i = 0; $i < $needed; $i++) {
            $nik = '6306' . str_pad(rand(100000000000, 999999999999), 12, '0', STR_PAD_LEFT);
            $nama = $names[$i % count($names)] . ' ' . rand(1, 100);
            
            $db->query("INSERT INTO alternatif (periode_id, nik, nama_kk, alamat, no_hp) VALUES (?, ?, ?, ?, ?)", [
                $periodeId,
                $nik,
                $nama,
                'Jl. Contoh Desa Suka Maju RT ' . rand(1, 10),
                '08' . rand(1000000000, 9999999999)
            ]);
            
            $altId = $db->query("SELECT LAST_INSERT_ID() as id")->fetch()['id'];
            
            // Generate random values for each criteria
            foreach ($kriteriaList as $k) {
                // Random value between 1 and 4 for simplicity
                $val = rand(1, 4);
                if ($k['id'] == 1) {
                    $val = rand(500000, 3000000); // Penghasilan
                } elseif ($k['id'] == 3) {
                    $val = rand(1, 5); // Tanggungan
                }
                
                $db->query("INSERT INTO nilai_alternatif (alternatif_id, kriteria_id, nilai, raw_data, sumber_nilai) VALUES (?, ?, ?, ?, ?)", [
                    $altId, $k['id'], $val, (string)$val, 'manual'
                ]);
            }
        }
        echo "Alternatif seeded with values.\n";
    }

    echo "Data Seeding Complete!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
