<?php
// migrate_kriteria_periode.php
// Script ini digunakan untuk mengikat tabel kriteria ke tabel periode

require_once __DIR__ . '/config/database.php';

try {
    $pdo->beginTransaction();

    // 1. Add periode_id to kriteria
    echo "1. Adding periode_id column to kriteria...\n";
    $pdo->exec("ALTER TABLE kriteria ADD COLUMN periode_id INT NULL AFTER id");

    // 2. Modify UNIQUE constraint from 'kode' to 'kode_periode'
    echo "2. Updating UNIQUE constraint...\n";
    $pdo->exec("ALTER TABLE kriteria DROP INDEX kode");
    $pdo->exec("ALTER TABLE kriteria ADD UNIQUE KEY kode_periode (periode_id, kode)");

    // 3. Add Foreign Key for periode_id
    echo "3. Adding foreign key for periode_id...\n";
    $pdo->exec("ALTER TABLE kriteria ADD CONSTRAINT fk_kriteria_periode FOREIGN KEY (periode_id) REFERENCES periode(id) ON DELETE CASCADE");

    // 4. Fetch all existing global criteria
    echo "4. Fetching existing global criteria...\n";
    $stmt = $pdo->query("SELECT * FROM kriteria WHERE periode_id IS NULL");
    $globalCriteria = $stmt->fetchAll();

    // 5. Fetch all periods
    echo "5. Fetching all periods...\n";
    $stmt = $pdo->query("SELECT * FROM periode");
    $periods = $stmt->fetchAll();

    // 6. Duplicate global criteria to each period and update nilai_alternatif
    echo "6. Duplicating criteria per period and updating mapping...\n";
    
    // Matikan check foreign key sementara agar tidak masalah saat update nilai_alternatif
    $pdo->exec("SET FOREIGN_KEY_CHECKS=0");

    foreach ($periods as $period) {
        $periodId = $period['id'];
        
        foreach ($globalCriteria as $gc) {
            // Insert duplicated criteria for this period
            $stmt = $pdo->prepare("INSERT INTO kriteria (periode_id, kode, nama, tipe, ranking, bobot, tipe_input, keterangan, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $periodId,
                $gc['kode'],
                $gc['nama'],
                $gc['tipe'],
                $gc['ranking'],
                $gc['bobot'],
                $gc['tipe_input'],
                $gc['keterangan'],
                $gc['status'],
                $gc['created_at']
            ]);
            $newKriteriaId = $pdo->lastInsertId();
            $oldKriteriaId = $gc['id'];

            // Duplicate sub-criteria
            $subStmt = $pdo->prepare("SELECT * FROM sub_kriteria WHERE kriteria_id = ?");
            $subStmt->execute([$oldKriteriaId]);
            $subCriteria = $subStmt->fetchAll();

            foreach ($subCriteria as $sc) {
                $insertSub = $pdo->prepare("INSERT INTO sub_kriteria (kriteria_id, tipe_aturan, batas_bawah, batas_atas, teks, nilai) VALUES (?, ?, ?, ?, ?, ?)");
                $insertSub->execute([
                    $newKriteriaId,
                    $sc['tipe_aturan'],
                    $sc['batas_bawah'],
                    $sc['batas_atas'],
                    $sc['teks'],
                    $sc['nilai']
                ]);
            }

            // Update nilai_alternatif mapping
            // Update nilai_alternatif yang mana alternatif tersebut berada pada $periodId, dari $oldKriteriaId ke $newKriteriaId
            $updateNilai = $pdo->prepare("
                UPDATE nilai_alternatif na
                JOIN alternatif a ON na.alternatif_id = a.id
                SET na.kriteria_id = ?
                WHERE a.periode_id = ? AND na.kriteria_id = ?
            ");
            $updateNilai->execute([$newKriteriaId, $periodId, $oldKriteriaId]);
        }
    }

    // 7. Hapus kriteria global lama (yang periode_id IS NULL)
    echo "7. Deleting old global criteria...\n";
    $pdo->exec("DELETE FROM kriteria WHERE periode_id IS NULL");

    // Nyalakan kembali foreign key check
    $pdo->exec("SET FOREIGN_KEY_CHECKS=1");

    $pdo->commit();
    echo "Migrasi berhasil!\n";

} catch (Exception $e) {
    $pdo->rollBack();
    $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
    echo "Migrasi gagal: " . $e->getMessage() . "\n";
}
