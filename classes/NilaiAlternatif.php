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
    public function getMatriksByPeriode($periodeId) {
        // Get all alternatif for this periode
        $alternatif = $this->db->query(
            "SELECT id, nik, nama_kk FROM alternatif WHERE periode_id = ? ORDER BY nama_kk ASC",
            [$periodeId]
        )->fetchAll();

        // Get all active criteria
        $kriteria = $this->db->query(
            "SELECT id, kode, nama, tipe, tipe_input FROM kriteria WHERE status = 'aktif' ORDER BY ranking ASC"
        )->fetchAll();

        // Attach text options for criteria with tipe_input == 'teks'
        foreach ($kriteria as &$k) {
            if ($k['tipe_input'] === 'teks') {
                $options = $this->db->query(
                    "SELECT teks FROM sub_kriteria WHERE kriteria_id = ? AND tipe_aturan = 'teks' ORDER BY nilai ASC",
                    [$k['id']]
                )->fetchAll();
                $k['opsi_teks'] = array_column($options, 'teks');
            }
        }
        unset($k);

        $result = [];
        foreach ($alternatif as $alt) {
            $nilaiData = [];
            foreach ($kriteria as $k) {
                // Get existing nilai if any
                $n = $this->db->query(
                    "SELECT nilai, raw_data FROM nilai_alternatif WHERE alternatif_id = ? AND kriteria_id = ?",
                    [$alt['id'], $k['id']]
                )->fetch();
                
                $nilaiData[$k['id']] = $n ? ['nilai' => $n['nilai'], 'raw' => $n['raw_data']] : null;
            }
            $result[] = [
                'alternatif' => $alt,
                'nilai' => $nilaiData
            ];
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
                "UPDATE nilai_alternatif SET raw_data = ?, nilai = ?, sumber_nilai = 'manual' WHERE id = ?",
                [(string)$rawData, $nilaiMapped, $check['id']]
            );
        } else {
            $this->db->query(
                "INSERT INTO nilai_alternatif (alternatif_id, kriteria_id, raw_data, nilai, sumber_nilai) VALUES (?, ?, ?, ?, 'manual')",
                [$alternatifId, $kriteriaId, (string)$rawData, $nilaiMapped]
            );
        }
    }

    /**
     * Save bulk nilai for a single alternatif
     * $nilaiData is associative array [kriteria_id => nilai]
     */
    public function saveBulk($alternatifId, $nilaiData) {
        foreach ($nilaiData as $kriteriaId => $nilai) {
            if ($nilai !== '' && $nilai !== null) {
                $this->saveNilai($alternatifId, $kriteriaId, (string)$nilai);
            }
        }
    }

    /**
     * Check if all alternatives in a periode have complete values for all active criteria
     */
    public function isDataLengkap($periodeId) {
        $alternatifCount = $this->db->query("SELECT COUNT(*) as total FROM alternatif WHERE periode_id = ?", [$periodeId])->fetch()['total'];
        $kriteriaCount = $this->db->query("SELECT COUNT(*) as total FROM kriteria WHERE status = 'aktif'")->fetch()['total'];
        
        if ($alternatifCount == 0 || $kriteriaCount == 0) return false;

        $expectedNilai = $alternatifCount * $kriteriaCount;
        
        $actualNilai = $this->db->query(
            "SELECT COUNT(*) as total FROM nilai_alternatif na 
             JOIN alternatif a ON na.alternatif_id = a.id 
             JOIN kriteria k ON na.kriteria_id = k.id 
             WHERE a.periode_id = ? AND k.status = 'aktif'",
            [$periodeId]
        )->fetch()['total'];

        return $actualNilai == $expectedNilai;
    }
}
