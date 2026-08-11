<?php
// classes/NilaiAlternatif.php
require_once __DIR__ . '/Database.php';

class NilaiAlternatif {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get matriks nilai for a specific periode
     * Returns an array of alternatif, each containing their kriteria values
     */
    public function getMatriksByPeriode($periodeId, $onlyComplete = false, $wilayahFilter = null) {
        // Get all active criteria for this periode
        $kriteria = $this->db->query(
            "SELECT id, kode, nama, tipe, tipe_input FROM kriteria WHERE periode_id = ? AND status = 'aktif' ORDER BY ranking ASC",
            [$periodeId]
        )->fetchAll();

        require_once __DIR__ . '/SubKriteria.php';
        $subModel = new SubKriteria();

        // Attach text options for criteria with tipe_input == 'teks'
        foreach ($kriteria as &$k) {
            if ($k['tipe_input'] === 'teks') {
                $options = $subModel->getByKriteriaId($k['id']);
                $k['opsi_teks'] = array_column($options, 'teks');
            }
        }
        unset($k);

        // Get all alternatif for this periode
        if ($wilayahFilter) {
            $alternatif = $this->db->query(
                "SELECT a.id, a.nik, a.nama_kk, a.wilayah, v.status as verifikasi_status 
                 FROM alternatif a 
                 LEFT JOIN verifikasi v ON a.id = v.alternatif_id 
                 WHERE a.periode_id = ? AND a.wilayah = ? ORDER BY a.nama_kk ASC",
                [$periodeId, $wilayahFilter]
            )->fetchAll();
        } else {
            $alternatif = $this->db->query(
                "SELECT a.id, a.nik, a.nama_kk, a.wilayah, v.status as verifikasi_status 
                 FROM alternatif a 
                 LEFT JOIN verifikasi v ON a.id = v.alternatif_id 
                 WHERE a.periode_id = ? ORDER BY a.nama_kk ASC",
                [$periodeId]
            )->fetchAll();
        }

        $result = [];
        foreach ($alternatif as $alt) {
            $nilaiData = [];
            $isComplete = true;
            $hasAnyValue = false;
            foreach ($kriteria as $k) {
                // Get existing nilai if any
                $n = $this->db->query(
                    "SELECT nilai, raw_data FROM nilai_alternatif WHERE alternatif_id = ? AND kriteria_id = ?",
                    [$alt['id'], $k['id']]
                )->fetch();
                
                if (!$n) {
                    $isComplete = false;
                } else {
                    $hasAnyValue = true;
                }
                
                $nilaiData[$k['id']] = $n ? ['nilai' => $n['nilai'], 'raw' => $n['raw_data']] : null;
            }
            
            $alt['is_complete'] = $isComplete;
            $alt['has_any_value'] = $hasAnyValue;
            
            if (!$onlyComplete || $isComplete) {
                $result[] = [
                    'alternatif' => $alt,
                    'nilai' => $nilaiData
                ];
            }
        }

        return [
            'kriteria' => $kriteria,
            'data' => $result
        ];
    }

    /**
     * Save/Update single nilai using raw input mapped via SubKriteria rule engine
     */
    public function saveNilai($alternatifId, $kriteriaId, $rawData) {
        require_once __DIR__ . '/SubKriteria.php';
        $subModel = new SubKriteria();
        
        $nilaiMapped = $subModel->mapValue($kriteriaId, $rawData);

        $check = $this->db->query(
            "SELECT id FROM nilai_alternatif WHERE alternatif_id = ? AND kriteria_id = ?",
            [$alternatifId, $kriteriaId]
        )->fetch();

        if ($check) {
            $this->db->query(
                "UPDATE nilai_alternatif SET raw_data = ?, nilai = ? WHERE id = ?",
                [(string)$rawData, $nilaiMapped, $check['id']]
            );
        } else {
            $this->db->query(
                "INSERT INTO nilai_alternatif (alternatif_id, kriteria_id, raw_data, nilai) VALUES (?, ?, ?, ?)",
                [$alternatifId, $kriteriaId, (string)$rawData, $nilaiMapped]
            );
        }
    }

    /**
     * Save bulk nilai for a single alternatif
     * $nilaiData is associative array [kriteria_id => nilai]
     */
    public function saveBulk($alternatifId, $nilaiData) {
        $errors = [];
        foreach ($nilaiData as $kriteriaId => $nilai) {
            if ($nilai !== '' && $nilai !== null) {
                try {
                    $this->saveNilai($alternatifId, $kriteriaId, (string)$nilai);
                } catch (\Exception $e) {
                    $kriteriaInfo = $this->db->query("SELECT nama FROM kriteria WHERE id = ?", [$kriteriaId])->fetch();
                    $kriteriaNama = $kriteriaInfo ? $kriteriaInfo['nama'] : "Kriteria";
                    $errors[] = "$kriteriaNama: " . $e->getMessage();
                }
            }
        }
        return $errors;
    }

    /**
     * Check if all alternatives in a periode have complete values for all active criteria
     */
    public function isDataLengkap($periodeId) {
        $kriteriaCount = $this->db->query("SELECT COUNT(*) as total FROM kriteria WHERE periode_id = ? AND status = 'aktif'", [$periodeId])->fetch()['total'];
        
        if ($kriteriaCount == 0) return false;

        // Check if there is at least one alternative with complete values
        $completeAlt = $this->db->query(
            "SELECT a.id FROM alternatif a
             WHERE a.periode_id = ?
             AND (
                 SELECT COUNT(na.id) FROM nilai_alternatif na 
                 JOIN kriteria k ON na.kriteria_id = k.id 
                 WHERE na.alternatif_id = a.id AND k.status = 'aktif' AND k.periode_id = ?
             ) = ?
             LIMIT 1",
            [$periodeId, $periodeId, $kriteriaCount]
        )->fetch();

        return $completeAlt !== false;
    }

    /**
     * Import from CSV
     * Returns array with 'success' count and 'errors' array
     */
    public function importCSV($filePath, $periodeId, $wilayahFilter = null) {
        $result = ['success' => 0, 'errors' => [], 'skipped' => 0];
        
        if (($handle = fopen($filePath, 'r')) === false) {
            $result['errors'][] = 'Gagal membuka file CSV.';
            return $result;
        }

        $header = fgetcsv($handle, 0, ',');
        if (!$header) {
            fclose($handle);
            $result['errors'][] = 'File CSV kosong atau format header salah.';
            return $result;
        }

        // Normalize header (lowercase, trim)
        $header = array_map(function($h) {
            return strtolower(trim($h));
        }, $header);

        if (!in_array('nik', $header)) {
            fclose($handle);
            $result['errors'][] = "Kolom 'nik' tidak ditemukan di header CSV. Header yang tersedia: " . implode(', ', $header);
            return $result;
        }

        // Get active kriteria for mapping
        $kriteriaList = $this->db->query("SELECT id, kode, nama FROM kriteria WHERE periode_id = ? AND status = 'aktif'", [$periodeId])->fetchAll();
        $kriteriaMap = [];
        foreach ($kriteriaList as $k) {
            $kriteriaMap[strtolower($k['kode'])] = $k['id'];
            $kriteriaMap[strtolower($k['nama'])] = $k['id'];
        }

        // Find which columns map to kriteria
        $colToKriteria = [];
        foreach ($header as $i => $colName) {
            if (isset($kriteriaMap[$colName])) {
                $colToKriteria[$i] = $kriteriaMap[$colName];
            }
        }

        if (empty($colToKriteria)) {
            $result['errors'][] = "Tidak ada kolom kriteria yang cocok di CSV (Gunakan Kode atau Nama Kriteria).";
            fclose($handle);
            return $result;
        }

        $rowNum = 1;
        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            $rowNum++;
            
            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }

            $data = array_combine($header, array_pad($row, count($header), ''));
            $nik = trim($data['nik'] ?? '');
            
            if (empty($nik)) {
                $result['errors'][] = "Baris $rowNum: NIK kosong.";
                continue;
            }

            // Find alternatif by NIK and periodeId
            if ($wilayahFilter) {
                $alt = $this->db->query("SELECT id FROM alternatif WHERE nik = ? AND periode_id = ? AND wilayah = ?", [$nik, $periodeId, $wilayahFilter])->fetch();
                if (!$alt) {
                    $result['errors'][] = "Baris $rowNum: NIK '$nik' tidak ditemukan pada periode dan wilayah tugas Anda.";
                    continue;
                }
            } else {
                $alt = $this->db->query("SELECT id FROM alternatif WHERE nik = ? AND periode_id = ?", [$nik, $periodeId])->fetch();
                if (!$alt) {
                    $result['errors'][] = "Baris $rowNum: NIK '$nik' tidak ditemukan pada periode ini.";
                    continue;
                }
            }

            $alternatifId = $alt['id'];
            $hasSuccess = false;

            // Save values
            foreach ($colToKriteria as $i => $kriteriaId) {
                $val = trim($row[$i] ?? '');
                if ($val !== '') {
                    try {
                        $this->saveNilai($alternatifId, $kriteriaId, $val);
                        $hasSuccess = true;
                    } catch (\Exception $e) {
                        $kriteriaInfo = $this->db->query("SELECT nama FROM kriteria WHERE id = ?", [$kriteriaId])->fetch();
                        $kriteriaNama = $kriteriaInfo ? $kriteriaInfo['nama'] : "Kriteria";
                        $result['errors'][] = "Baris $rowNum ($kriteriaNama): " . $e->getMessage();
                    }
                }
            }
            
            if ($hasSuccess) {
                $result['success']++;
            } else {
                $result['skipped']++;
            }
        }

        fclose($handle);
        return $result;
    }
}
