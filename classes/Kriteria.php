<?php
// classes/Kriteria.php
require_once __DIR__ . '/Database.php';

class Kriteria {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get all active criteria ordered by ranking
     */
    public function getAll($status = null) {
        $sql = "SELECT * FROM kriteria";
        $params = [];
        if ($status) {
            $sql .= " WHERE status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY ranking ASC";
        return $this->db->query($sql, $params)->fetchAll();
    }

    /**
     * Get active criteria only
     */
    public function getActive() {
        return $this->getAll('aktif');
    }

    /**
     * Get single kriteria by ID
     */
    public function getById($id) {
        return $this->db->query("SELECT * FROM kriteria WHERE id = ?", [$id])->fetch();
    }

    /**
     * Check if kode already exists (exclude given ID for edit)
     */
    public function isKodeExists($kode, $excludeId = null) {
        $sql = "SELECT id FROM kriteria WHERE kode = ?";
        $params = [$kode];
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        return (bool) $this->db->query($sql, $params)->fetch();
    }

    /**
     * Get next available ranking
     */
    public function getNextRanking() {
        $result = $this->db->query("SELECT MAX(ranking) as max_rank FROM kriteria WHERE status = 'aktif'")->fetch();
        return ($result['max_rank'] ?? 0) + 1;
    }

    /**
     * Create new kriteria
     */
    public function create($data) {
        $ranking = $this->getNextRanking();
        $sql = "INSERT INTO kriteria (kode, nama, tipe, ranking, tipe_input, keterangan, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'aktif')";
        $this->db->query($sql, [
            strtoupper($data['kode']),
            $data['nama'],
            $data['tipe'],
            $ranking,
            $data['tipe_input'] ?? 'angka',
            $data['keterangan'] ?? null
        ]);
        $id = $this->db->lastInsertId();
        
        // Recalculate ROC weights
        $this->recalculateROC();
        
        return $id;
    }

    /**
     * Update existing kriteria
     */
    public function update($id, $data) {
        $sql = "UPDATE kriteria SET kode=?, nama=?, tipe=?, tipe_input=?, keterangan=? WHERE id=?";
        $this->db->query($sql, [
            strtoupper($data['kode']),
            $data['nama'],
            $data['tipe'],
            $data['tipe_input'] ?? 'angka',
            $data['keterangan'] ?? null,
            $id
        ]);
    }

    /**
     * Delete kriteria and reorder rankings
     */
    public function delete($id) {
        $this->db->query("DELETE FROM kriteria WHERE id = ?", [$id]);
        $this->reorderRankings();
        $this->recalculateROC();
    }

    /**
     * Update ranking order from array of IDs
     * $order = [id1, id2, id3, ...] — position = ranking
     */
    public function updateRankingOrder($order) {
        foreach ($order as $rank => $id) {
            $this->db->query("UPDATE kriteria SET ranking = ? WHERE id = ?", [$rank + 1, $id]);
        }
        $this->recalculateROC();
    }

    /**
     * Reorder rankings sequentially after deletion
     */
    private function reorderRankings() {
        $criteria = $this->db->query("SELECT id FROM kriteria WHERE status = 'aktif' ORDER BY ranking ASC")->fetchAll();
        foreach ($criteria as $rank => $c) {
            $this->db->query("UPDATE kriteria SET ranking = ? WHERE id = ?", [$rank + 1, $c['id']]);
        }
    }

    /**
     * Recalculate ROC weights based on current rankings
     */
    public function recalculateROC() {
        require_once __DIR__ . '/ROC.php';
        $roc = new ROC();
        $roc->calculateAndSave();
    }

    /**
     * Count active criteria
     */
    public function countActive() {
        $result = $this->db->query("SELECT COUNT(*) as total FROM kriteria WHERE status = 'aktif'")->fetch();
        return (int) $result['total'];
    }

    /**
     * Toggle status aktif/nonaktif
     */
    public function toggleStatus($id) {
        $kriteria = $this->getById($id);
        if (!$kriteria) return false;
        
        $newStatus = ($kriteria['status'] === 'aktif') ? 'nonaktif' : 'aktif';
        $this->db->query("UPDATE kriteria SET status = ? WHERE id = ?", [$newStatus, $id]);
        
        if ($newStatus === 'nonaktif' || $newStatus === 'aktif') {
            $this->reorderRankings();
            $this->recalculateROC();
        }
        
        return $newStatus;
    }
}
