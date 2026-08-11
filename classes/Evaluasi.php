<?php
// classes/Evaluasi.php
require_once __DIR__ . '/Database.php';

class Evaluasi {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    // ================================================================
    // DATA MANUAL CRUD
    // ================================================================

    private function initDataManualTable() {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `data_manual` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `periode_id` int(11) NOT NULL,
              `alternatif_id` int(11) NOT NULL,
              `status_kuota` tinyint(1) NOT NULL DEFAULT 0,
              `ranking_manual` int(11) NOT NULL DEFAULT 0,
              PRIMARY KEY (`id`),
              KEY `periode_id` (`periode_id`),
              KEY `alternatif_id` (`alternatif_id`),
              FOREIGN KEY (`periode_id`) REFERENCES `periode` (`id`) ON DELETE CASCADE,
              FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
        ");
    }

    /**
     * Get all manual data for a periode
     */
    public function getDataManual($periodeId) {
        $this->initDataManualTable();
        return $this->db->query(
            "SELECT dm.*, a.nama_kk, a.nik
             FROM data_manual dm
             JOIN alternatif a ON dm.alternatif_id = a.id
             WHERE dm.periode_id = ?
             ORDER BY dm.ranking_manual ASC",
            [$periodeId]
        )->fetchAll();
    }

    /**
     * Integrasi Borda
     */
    private function initHasilAkhirTable() {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `hasil_akhir` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `periode_id` int(11) NOT NULL,
              `alternatif_id` int(11) NOT NULL,
              `skor_borda` int(11) NOT NULL,
              `ranking` int(11) NOT NULL,
              `created_at` timestamp NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`),
              KEY `periode_id` (`periode_id`),
              KEY `alternatif_id` (`alternatif_id`),
              FOREIGN KEY (`periode_id`) REFERENCES `periode` (`id`) ON DELETE CASCADE,
              FOREIGN KEY (`alternatif_id`) REFERENCES `alternatif` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
        ");
    }

    public function getHasilAkhir($periodeId) {
        $this->initHasilAkhirTable();
        return $this->db->query(
            "SELECT ha.*, a.nama_kk, a.nik 
             FROM hasil_akhir ha
             JOIN alternatif a ON ha.alternatif_id = a.id
             WHERE ha.periode_id = ?
             ORDER BY ha.ranking ASC",
            [$periodeId]
        )->fetchAll();
    }

    public function saveHasilAkhir($periodeId, $data) {
        $this->initHasilAkhirTable();
        $this->db->query("DELETE FROM hasil_akhir WHERE periode_id = ?", [$periodeId]);
        
        foreach ($data as $row) {
            $this->db->query(
                "INSERT INTO hasil_akhir (periode_id, alternatif_id, skor_borda, ranking) VALUES (?, ?, ?, ?)",
                [$periodeId, $row['alternatif_id'], $row['skor_borda'], $row['ranking']]
            );
        }
    }

    /**
     * Save/update manual data for a single alternatif
     */
    public function saveStatusKuota($periodeId, $alternatifId, $statusKuota, $rankingManual = 0) {
        $this->initDataManualTable();
        $check = $this->db->query(
            "SELECT id FROM data_manual WHERE periode_id = ? AND alternatif_id = ?",
            [$periodeId, $alternatifId]
        )->fetch();

        if ($check) {
            $this->db->query(
                "UPDATE data_manual SET status_kuota = ?, ranking_manual = ? WHERE id = ?",
                [$statusKuota, $rankingManual, $check['id']]
            );
        } else {
            $this->db->query(
                "INSERT INTO data_manual (periode_id, alternatif_id, status_kuota, ranking_manual) VALUES (?, ?, ?, ?)",
                [$periodeId, $alternatifId, $statusKuota, $rankingManual]
            );
        }
    }

    public function setAllKuota($periodeId, $alternatifIds) {
        $this->initDataManualTable();
        $bordaRanks = $this->getBordaRankings($periodeId);
        
        // Reset all to 0 first
        $this->db->query("UPDATE data_manual SET status_kuota = 0, ranking_manual = 0 WHERE periode_id = ?", [$periodeId]);
        
        // Ensure records exist for these ids and set to 1
        foreach ($alternatifIds as $altId) {
            $rank = $bordaRanks[$altId] ?? 0;
            $this->saveStatusKuota($periodeId, $altId, 1, $rank);
        }
    }

    /**
     * Delete single manual data
     */
    public function deleteDataManual($id) {
        $this->initDataManualTable();
        $this->db->query("DELETE FROM data_manual WHERE id = ?", [$id]);
    }

    /**
     * Clear all manual data for a periode
     */
    public function clearDataManual($periodeId) {
        $this->initDataManualTable();
        $this->db->query("DELETE FROM data_manual WHERE periode_id = ?", [$periodeId]);
    }

    public function hasManualData($periodeId) {
        $result = $this->db->query(
            "SELECT COUNT(*) as total FROM verifikasi WHERE periode_id = ? AND status = 'disetujui'",
            [$periodeId]
        )->fetch();
        return (int)$result['total'] > 0;
    }

    // ================================================================
    // EVALUATION METRICS
    // ================================================================

    /**
     * Get SAW results indexed by alternatif_id
     */
    private function getSawRankings($periodeId) {
        $rows = $this->db->query(
            "SELECT alternatif_id, ranking FROM hasil_saw WHERE periode_id = ? ORDER BY ranking ASC",
            [$periodeId]
        )->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $map[$r['alternatif_id']] = (int)$r['ranking'];
        }
        return $map;
    }

    /**
     * Get VIKOR results indexed by alternatif_id
     */
    private function getVikorRankings($periodeId) {
        $rows = $this->db->query(
            "SELECT alternatif_id, ranking FROM hasil_vikor WHERE periode_id = ? ORDER BY ranking ASC",
            [$periodeId]
        )->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $map[$r['alternatif_id']] = (int)$r['ranking'];
        }
        return $map;
    }

    /**
     * Get Borda results indexed by alternatif_id
     */
    private function getBordaRankings($periodeId) {
        $rows = $this->db->query(
            "SELECT alternatif_id, ranking FROM hasil_akhir WHERE periode_id = ? ORDER BY ranking ASC",
            [$periodeId]
        )->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $map[$r['alternatif_id']] = (int)$r['ranking'];
        }
        return $map;
    }

    public function getManualKuota($periodeId) {
        $rows = $this->db->query(
            "SELECT alternatif_id FROM verifikasi WHERE periode_id = ? AND status = 'disetujui'",
            [$periodeId]
        )->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $map[] = (int)$r['alternatif_id'];
        }
        return $map;
    }

    /**
     * Calculate Top-N Match Percentage
     * What percentage of the top-N in system ranking also appear in the manual quota
     */
    private function topNMatch($systemRankings, $manualQuotaIds) {
        if (empty($systemRankings) || empty($manualQuotaIds)) return 0;

        $n = count($manualQuotaIds);

        // Get top N alt_ids from system
        $sysTopN = [];
        foreach ($systemRankings as $altId => $rank) {
            if ($rank <= $n) {
                $sysTopN[] = $altId;
            }
        }

        $overlap = count(array_intersect($sysTopN, $manualQuotaIds));
        return round(($overlap / $n) * 100, 2);
    }

    /**
     * Run full evaluation for a method (SAW, VIKOR, BORDA) against manual data
     */
    public function evaluate($periodeId, $metode = 'SAW') {
        $manualQuotaIds = $this->getManualKuota($periodeId);
        if (empty($manualQuotaIds)) return null;

        if ($metode === 'SAW') {
            $systemRankings = $this->getSawRankings($periodeId);
        } else if ($metode === 'VIKOR') {
            $systemRankings = $this->getVikorRankings($periodeId);
        } else {
            $systemRankings = $this->getBordaRankings($periodeId);
        }

        if (empty($systemRankings)) return null;

        $topN = count($manualQuotaIds);
        $topNMatchPct = $this->topNMatch($systemRankings, $manualQuotaIds);

        // Build detail comparison table
        $detail = [];
        $alternatifNames = $this->db->query(
            "SELECT id, nama_kk FROM alternatif WHERE periode_id = ?",
            [$periodeId]
        )->fetchAll();
        $nameMap = [];
        foreach ($alternatifNames as $a) {
            $nameMap[$a['id']] = $a['nama_kk'];
        }

        $allIds = array_keys($systemRankings);
        foreach ($allIds as $altId) {
            $sysRank = $systemRankings[$altId] ?? null;
            $inManualQuota = in_array($altId, $manualQuotaIds);
            
            $detail[] = [
                'alternatif_id' => $altId,
                'nama_kk' => $nameMap[$altId] ?? '(unknown)',
                'system_rank' => $sysRank,
                'status_kuota' => $inManualQuota ? 1 : 0,
                'match' => ($sysRank !== null && $sysRank <= $topN && $inManualQuota)
            ];
        }

        return [
            'metode' => $metode,
            'top_n_match_pct' => $topNMatchPct,
            'top_n_value' => $topN,
            'total_system' => count($systemRankings),
            'total_manual_kuota' => $topN,
            'detail' => $detail
        ];
    }

    /**
     * Run evaluation for both methods and save results to database
     */
    public function evaluateAndSave($periodeId) {
        $this->db->query("DELETE FROM evaluasi WHERE periode_id = ?", [$periodeId]);

        $resultBorda = $this->evaluate($periodeId, 'BORDA');

        if ($resultBorda) {
            $this->db->query(
                "INSERT INTO evaluasi (periode_id, top_n_match_pct)
                 VALUES (?, ?)",
                [$periodeId, $resultBorda['top_n_match_pct']]
            );
        }

        return [
            'BORDA' => $resultBorda
        ];
    }

    /**
     * Get saved evaluation results from database
     */
    public function getSavedEvaluation($periodeId) {
        return $this->db->query(
            "SELECT * FROM evaluasi WHERE periode_id = ?",
            [$periodeId]
        )->fetchAll();
    }



    /**
     * Get list of alternatif for a periode (for manual data input form)
     */
    public function getAlternatifForPeriode($periodeId) {
        $this->initDataManualTable();
        $alts = $this->db->query(
            "SELECT a.id, a.nik, a.nama_kk, 
                    dm.status_kuota,
                    hs.ranking as ranking_saw,
                    hv.ranking as ranking_vikor,
                    ha.ranking as ranking_akhir
             FROM alternatif a
             LEFT JOIN data_manual dm ON a.id = dm.alternatif_id AND dm.periode_id = a.periode_id
             LEFT JOIN hasil_saw hs ON a.id = hs.alternatif_id AND hs.periode_id = a.periode_id
             LEFT JOIN hasil_vikor hv ON a.id = hv.alternatif_id AND hv.periode_id = a.periode_id
             LEFT JOIN hasil_akhir ha ON a.id = ha.alternatif_id AND ha.periode_id = a.periode_id
             WHERE a.periode_id = ?
             ORDER BY ha.ranking ASC, hs.ranking ASC, a.nama_kk ASC",
            [$periodeId]
        )->fetchAll();

        if (!empty($alts)) {
            $altIds = array_column($alts, 'id');
            $placeholders = str_repeat('?,', count($altIds) - 1) . '?';
            
            // Get raw criteria data
            $raws = $this->db->query(
                "SELECT na.alternatif_id, k.nama, na.raw_data, k.tipe_input 
                 FROM nilai_alternatif na
                 JOIN kriteria k ON na.kriteria_id = k.id
                 WHERE na.alternatif_id IN ($placeholders)
                 ORDER BY k.ranking ASC",
                $altIds
            )->fetchAll();
            
            $rawMap = [];
            foreach ($raws as $r) {
                $val = $r['raw_data'];
                if ($r['tipe_input'] === 'rupiah' && is_numeric($val)) {
                    $val = 'Rp ' . number_format((float)$val, 0, ',', '.');
                } elseif ($r['tipe_input'] === 'angka' && is_numeric($val)) {
                    $val = number_format((float)$val, 0, ',', '.'); // use formatting for thousands
                }
                $rawMap[$r['alternatif_id']][] = $r['nama'] . ': ' . $val;
            }
            
            // Assign data
            foreach ($alts as &$alt) {
                $alt['info_kriteria'] = isset($rawMap[$alt['id']]) ? $rawMap[$alt['id']] : [];
            }
        }
        
        return $alts;
    }
}
