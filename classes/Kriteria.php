<?php
// classes/Kriteria.php
require_once __DIR__ . '/Database.php';

class Kriteria {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get all active criteria ordered by ranking for a specific periode
     */
    public function getAll($periodeId, $status = null) {
        $sql = "SELECT * FROM kriteria WHERE periode_id = ?";
        $params = [$periodeId];
        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY ranking ASC";
        return $this->db->query($sql, $params)->fetchAll();
    }

    /**
     * Get active criteria only for a specific periode
     */
    public function getActive($periodeId) {
        return $this->getAll($periodeId, 'aktif');
    }

    /**
     * Get single kriteria by ID
     */
    public function getById($id) {
        return $this->db->query("SELECT * FROM kriteria WHERE id = ?", [$id])->fetch();
    }

    /**
     * Check if kode already exists in the same period (exclude given ID for edit)
     */
    public function isKodeExists($periodeId, $kode, $excludeId = null) {
        $sql = "SELECT id FROM kriteria WHERE periode_id = ? AND kode = ?";
        $params = [$periodeId, $kode];
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        return (bool) $this->db->query($sql, $params)->fetch();
    }

    /**
     * Get next available ranking for a period
     */
    public function getNextRanking($periodeId) {
        $result = $this->db->query("SELECT MAX(ranking) as max_rank FROM kriteria WHERE periode_id = ? AND status = 'aktif'", [$periodeId])->fetch();
        return ($result['max_rank'] ?? 0) + 1;
    }

    /**
     * Create new kriteria
     */
    public function create($periodeId, $data) {
        $ranking = $this->getNextRanking($periodeId); // keeping this for sequence
        $sql = "INSERT INTO kriteria (periode_id, kode, nama, tipe, bobot, ranking, tipe_input, keterangan, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'aktif')";
        $this->db->query($sql, [
            $periodeId,
            strtoupper($data['kode']),
            $data['nama'],
            $data['tipe'],
            $data['bobot'],
            $ranking,
            $data['tipe_input'] ?? 'angka',
            $data['keterangan'] ?? null
        ]);
        $id = $this->db->lastInsertId();
        
        // Clear previous calculations as they are now invalid
        $this->clearCalculations($periodeId);
        
        return $id;
    }

    /**
     * Update existing kriteria
     */
    public function update($id, $data) {
        $sql = "UPDATE kriteria SET kode=?, nama=?, tipe=?, bobot=?, tipe_input=?, keterangan=? WHERE id=?";
        $this->db->query($sql, [
            strtoupper($data['kode']),
            $data['nama'],
            $data['tipe'],
            $data['bobot'],
            $data['tipe_input'] ?? 'angka',
            $data['keterangan'] ?? null,
            $id
        ]);
        
        // Fetch periode_id and clear calculations
        $k = $this->db->query("SELECT periode_id FROM kriteria WHERE id = ?", [$id])->fetch();
        if ($k) {
            $this->clearCalculations($k['periode_id']);
        }
    }

    /**
     * Delete kriteria and reorder rankings
     */
    public function delete($id) {
        $k = $this->db->query("SELECT periode_id FROM kriteria WHERE id = ?", [$id])->fetch();
        if ($k) {
            $this->db->query("DELETE FROM kriteria WHERE id = ?", [$id]);
            $this->clearCalculations($k['periode_id']);
        }
    }
    
    /**
     * Clear calculation results when criteria changes
     */
    private function clearCalculations($periodeId) {
        $this->db->query("DELETE FROM hasil_saw WHERE periode_id = ?", [$periodeId]);
        $this->db->query("DELETE FROM hasil_vikor WHERE periode_id = ?", [$periodeId]);
    }

    /**
     * Update ranking order from array of IDs
     * $order = [id1, id2, id3, ...] — position = ranking
     */
    public function updateRanking($periodeId, $rankingData) {
        foreach ($rankingData as $id => $rank) {
            $this->db->query("UPDATE kriteria SET ranking = ? WHERE id = ? AND periode_id = ?", [$rank, $id, $periodeId]);
        }
    }

    /**
     * Reorder rankings sequentially after deletion
     */
    private function reorderRankings($periodeId) {
        $criteria = $this->db->query("SELECT id FROM kriteria WHERE periode_id = ? AND status = 'aktif' ORDER BY ranking ASC", [$periodeId])->fetchAll();
        foreach ($criteria as $rank => $c) {
            $this->db->query("UPDATE kriteria SET ranking = ? WHERE id = ?", [$rank + 1, $c['id']]);
        }
    }

    /**
     * Recalculate ROC weights based on current rankings
     */
    public function recalculateROC($periodeId) {
        // Disabled since we use manual bobot
        // require_once __DIR__ . '/ROC.php';
        // $roc = new ROC();
        // $roc->calculateAndSave($periodeId);
    }

    /**
     * Count active criteria
     */
    public function countActive($periodeId) {
        $result = $this->db->query("SELECT COUNT(*) as total FROM kriteria WHERE periode_id = ? AND status = 'aktif'", [$periodeId])->fetch();
        return (int) $result['total'];
    }

    /**
     * Toggle status aktif/nonaktif
     */
    public function toggleStatus($id) {
        $kriteria = $this->getById($id);
        if (!$kriteria) return false;
        
        $periodeId = $kriteria['periode_id'];
        $newStatus = ($kriteria['status'] === 'aktif') ? 'nonaktif' : 'aktif';
        $this->db->query("UPDATE kriteria SET status = ? WHERE id = ?", [$newStatus, $id]);
        
        if ($newStatus === 'nonaktif' || $newStatus === 'aktif') {
            $this->reorderRankings($periodeId);
            $this->recalculateROC($periodeId);
        }
        
        return $newStatus;
    }

    /**
     * Copy criteria and sub-criteria from a source period to a target period
     */
    public function copyFromPeriode($sourcePeriodeId, $targetPeriodeId) {
        // Hapus dulu jika target sudah ada (opsional, tapi disarankan agar bersih)
        $this->db->query("DELETE FROM kriteria WHERE periode_id = ?", [$targetPeriodeId]);

        $sourceCriteria = $this->getAll($sourcePeriodeId);
        
        foreach ($sourceCriteria as $sc) {
            $sql = "INSERT INTO kriteria (periode_id, kode, nama, tipe, ranking, bobot, tipe_input, keterangan, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $this->db->query($sql, [
                $targetPeriodeId,
                $sc['kode'],
                $sc['nama'],
                $sc['tipe'],
                $sc['ranking'],
                $sc['bobot'],
                $sc['tipe_input'],
                $sc['keterangan'],
                $sc['status'],
                $sc['created_at']
            ]);
            $newCritId = $this->db->lastInsertId();

            // Copy sub criteria
            $subRules = $this->db->query("SELECT * FROM sub_kriteria WHERE kriteria_id = ?", [$sc['id']])->fetchAll();
            foreach ($subRules as $sr) {
                $subSql = "INSERT INTO sub_kriteria (kriteria_id, tipe_aturan, batas_bawah, batas_atas, teks, nilai) 
                           VALUES (?, ?, ?, ?, ?, ?)";
                $this->db->query($subSql, [
                    $newCritId,
                    $sr['tipe_aturan'],
                    $sr['batas_bawah'],
                    $sr['batas_atas'],
                    $sr['teks'],
                    $sr['nilai']
                ]);
            }
        }
        
        // Recalculate just to be sure
        $this->recalculateROC($targetPeriodeId);
    }
}
