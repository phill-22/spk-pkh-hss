<?php
// classes/Verifikasi.php
require_once __DIR__ . '/Database.php';

class Verifikasi {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get list of alternatives for verification, including their rankings from SAW and VIKOR.
     */
    public function getListForVerification($periodeId, $filterStatus = null, $wilayahFilter = null) {
        $sql = "SELECT 
                a.id as alternatif_id, 
                a.nik, 
                a.nama_kk,
                a.alamat,
                s.ranking as saw_rank,
                s.nilai_preferensi as saw_val,
                v.ranking as vikor_rank,
                v.nilai_q as vikor_val,
                 v.is_kompromi,
                ha.ranking as ranking_akhir,
                vf.id as verifikasi_id,
                vf.status,
                vf.catatan,
                vf.verified_at,
                u.nama_lengkap as verifikator
             FROM alternatif a
             LEFT JOIN hasil_saw s ON a.id = s.alternatif_id AND s.periode_id = a.periode_id
             LEFT JOIN hasil_vikor v ON a.id = v.alternatif_id AND v.periode_id = a.periode_id
             LEFT JOIN hasil_akhir ha ON a.id = ha.alternatif_id AND ha.periode_id = a.periode_id
             LEFT JOIN verifikasi vf ON a.id = vf.alternatif_id AND vf.periode_id = a.periode_id
             LEFT JOIN users u ON vf.verified_by = u.id
             WHERE a.periode_id = ?";
        
        $params = [$periodeId];

        if ($wilayahFilter) {
            $sql .= " AND a.wilayah = ?";
            $params[] = $wilayahFilter;
        }

        if ($filterStatus) {
            if ($filterStatus === 'menunggu') {
                $sql .= " AND (vf.status IS NULL OR vf.status = 'menunggu')";
            } else {
                $sql .= " AND vf.status = ?";
                $params[] = $filterStatus;
            }
        }

        $sql .= " ORDER BY ha.ranking ASC";

        return $this->db->query($sql, $params)->fetchAll();
    }

    /**
     * Set verification status for an alternative
     */
    public function setStatus($periodeId, $alternatifId, $status, $catatan, $userId) {
        $check = $this->db->query(
            "SELECT id FROM verifikasi WHERE periode_id = ? AND alternatif_id = ?",
            [$periodeId, $alternatifId]
        )->fetch();

        if ($check) {
            $this->db->query(
                "UPDATE verifikasi 
                 SET status = ?, catatan = ?, verified_by = ?, verified_at = CURRENT_TIMESTAMP 
                 WHERE id = ?",
                [$status, $catatan, $userId, $check['id']]
            );
        } else {
            $this->db->query(
                "INSERT INTO verifikasi (periode_id, alternatif_id, status, catatan, verified_by, verified_at) 
                 VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)",
                [$periodeId, $alternatifId, $status, $catatan, $userId]
            );
        }
    }

    /**
     * Bulk approve all unverified alternatives in top-N
     */
    public function bulkApprove($periodeId, $topN, $userId) {
        $list = $this->getListForVerification($periodeId);
        $count = 0;
        $altIdsToSetKuota = [];
        foreach ($list as $item) {
            $rank = $item['ranking_akhir'] ?? $item['saw_rank'] ?? 9999;
            if ($rank <= $topN) {
                if ($item['status'] === null || $item['status'] === 'menunggu') {
                    $this->setStatus($periodeId, $item['alternatif_id'], 'disetujui', 'Disetujui batch (Top-' . $topN . ')', $userId);
                    $count++;
                }
                $altIdsToSetKuota[] = $item['alternatif_id'];
            }
        }
        
        // Calculate accuracy based on new verifikasi status
        require_once __DIR__ . '/Evaluasi.php';
        $evalModel = new Evaluasi();
        $evalModel->evaluateAndSave($periodeId);

        return $count;
    }

    /**
     * Get statistics for a periode
     */
    public function getStats($periodeId) {
        $stats = $this->db->query(
            "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
                SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as ditolak,
                SUM(CASE WHEN status = 'survei_ulang' THEN 1 ELSE 0 END) as survei_ulang,
                SUM(CASE WHEN status IS NULL OR status = 'menunggu' THEN 1 ELSE 0 END) as menunggu
             FROM (
                SELECT a.id, v.status 
                FROM alternatif a 
                LEFT JOIN verifikasi v ON a.id = v.alternatif_id AND v.periode_id = a.periode_id
                WHERE a.periode_id = ?
             ) as base",
            [$periodeId]
        )->fetch();

        return $stats;
    }

    /**
     * Get status label with badge class
     */
    public static function getStatusBadge($status) {
        $badges = [
            'menunggu'      => ['label' => 'Menunggu',     'class' => 'badge-status-arsip',     'icon' => 'fas fa-clock'],
            'disetujui'     => ['label' => 'Disetujui',    'class' => 'badge-status-aktif',     'icon' => 'fas fa-check-circle'],
            'ditolak'       => ['label' => 'Ditolak',      'class' => 'badge-status-nonaktif',  'icon' => 'fas fa-times-circle'],
            'survei_ulang'  => ['label' => 'Survei Ulang', 'class' => 'badge-status-selesai',   'icon' => 'fas fa-redo'],
        ];
        $key = $status ?? 'menunggu';
        return $badges[$key] ?? $badges['menunggu'];
    }

    /**
     * Get single verifikasi data
     */
    public function getByAlternatif($periodeId, $alternatifId) {
        return $this->db->query(
            "SELECT v.*, u.nama_lengkap as verifikator
             FROM verifikasi v
             LEFT JOIN users u ON v.verified_by = u.id
             WHERE v.periode_id = ? AND v.alternatif_id = ?",
            [$periodeId, $alternatifId]
        )->fetch();
    }
}
