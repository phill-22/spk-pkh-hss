<?php
// classes/Periode.php
require_once __DIR__ . '/Database.php';

class Periode {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get all periodes
     */
    public function getAll() {
        return $this->db->query(
            "SELECT p.*, 
                    (SELECT COUNT(*) FROM alternatif WHERE periode_id = p.id) as jumlah_alternatif
             FROM periode p 
             ORDER BY p.tahun DESC, p.bulan DESC"
        )->fetchAll();
    }

    /**
     * Get filtered periodes
     */
    public function getFiltered($bulan = null, $tahun = null) {
        $sql = "SELECT p.*, 
                       (SELECT COUNT(*) FROM alternatif WHERE periode_id = p.id) as jumlah_alternatif
                FROM periode p WHERE 1=1";
        $params = [];
        
        if ($bulan) {
            $sql .= " AND p.bulan = ?";
            $params[] = $bulan;
        }
        if ($tahun) {
            $sql .= " AND p.tahun = ?";
            $params[] = $tahun;
        }
        
        $sql .= " ORDER BY p.tahun DESC, p.bulan DESC";
        return $this->db->query($sql, $params)->fetchAll();
    }

    /**
     * Get single periode by ID
     */
    public function getById($id) {
        return $this->db->query("SELECT * FROM periode WHERE id = ?", [$id])->fetch();
    }

    /**
     * Check if bulan+tahun already exists
     */
    public function isDuplicate($bulan, $tahun, $excludeId = null) {
        $sql = "SELECT id FROM periode WHERE bulan = ? AND tahun = ?";
        $params = [$bulan, $tahun];
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        return (bool) $this->db->query($sql, $params)->fetch();
    }

    /**
     * Create new periode
     */
    public function create($data) {
        $sql = "INSERT INTO periode (nama, bulan, tahun, status) VALUES (?, ?, ?, ?)";
        $this->db->query($sql, [
            $data['nama'],
            $data['bulan'],
            $data['tahun'],
            $data['status'] ?? 'aktif'
        ]);
        return $this->db->lastInsertId();
    }

    /**
     * Update periode
     */
    public function update($id, $data) {
        $sql = "UPDATE periode SET nama=?, bulan=?, tahun=?, status=? WHERE id=?";
        $this->db->query($sql, [
            $data['nama'],
            $data['bulan'],
            $data['tahun'],
            $data['status'] ?? 'aktif',
            $id
        ]);
    }

    /**
     * Delete periode
     */
    public function delete($id) {
        $this->db->query("DELETE FROM periode WHERE id = ?", [$id]);
    }

    /**
     * Get active periodes only
     */
    public function getActive() {
        return $this->db->query(
            "SELECT * FROM periode WHERE status = 'aktif' ORDER BY tahun DESC, bulan DESC"
        )->fetchAll();
    }

    /**
     * Get distinct years in database
     */
    public function getAvailableYears() {
        return $this->db->query(
            "SELECT DISTINCT tahun FROM periode ORDER BY tahun DESC"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Count total periodes
     */
    public function count() {
        return (int) $this->db->query("SELECT COUNT(*) as total FROM periode")->fetch()['total'];
    }

    /**
     * Get nama bulan Indonesia
     */
    public static function namaBulan($bulan) {
        $nama = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        return $nama[$bulan] ?? '';
    }
}
