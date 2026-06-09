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

    /**
     * Get all manual data for a periode
     */
    public function getDataManual($periodeId) {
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
     * Save/update manual data for a single alternatif
     */
    public function saveDataManual($periodeId, $alternatifId, $rankingManual) {
        $check = $this->db->query(
            "SELECT id FROM data_manual WHERE periode_id = ? AND alternatif_id = ?",
            [$periodeId, $alternatifId]
        )->fetch();

        if ($check) {
            $this->db->query(
                "UPDATE data_manual SET ranking_manual = ? WHERE id = ?",
                [$rankingManual, $check['id']]
            );
        } else {
            $this->db->query(
                "INSERT INTO data_manual (periode_id, alternatif_id, ranking_manual) VALUES (?, ?, ?)",
                [$periodeId, $alternatifId, $rankingManual]
            );
        }
    }

    public function saveBulkManual($periodeId, $data) {
        foreach ($data as $row) {
            $this->db->query(
                "INSERT INTO data_manual (periode_id, alternatif_id, ranking_manual) VALUES (?, ?, ?)",
                [$periodeId, $row['alternatif_id'], $row['ranking']]
            );
        }
    }

    /**
     * Delete single manual data
     */
    public function deleteDataManual($id) {
        $this->db->query("DELETE FROM data_manual WHERE id = ?", [$id]);
    }

    /**
     * Clear all manual data for a periode
     */
    public function clearDataManual($periodeId) {
        $this->db->query("DELETE FROM data_manual WHERE periode_id = ?", [$periodeId]);
    }

    /**
     * Check if manual data exists for a periode
     */
    public function hasManualData($periodeId) {
        $result = $this->db->query(
            "SELECT COUNT(*) as total FROM data_manual WHERE periode_id = ?",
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
     * Get Manual rankings indexed by alternatif_id
     */
    private function getManualRankings($periodeId) {
        $rows = $this->db->query(
            "SELECT alternatif_id, ranking_manual FROM data_manual WHERE periode_id = ? ORDER BY ranking_manual ASC",
            [$periodeId]
        )->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $map[$r['alternatif_id']] = (int)$r['ranking_manual'];
        }
        return $map;
    }

    /**
     * Calculate Exact Match Percentage
     * Percentage of alternatives that have the exact same ranking
     */
    private function exactMatch($systemRankings, $manualRankings) {
        $commonIds = array_intersect_key($systemRankings, $manualRankings);
        if (empty($commonIds)) return 0;

        $matchCount = 0;
        foreach ($commonIds as $altId => $sysRank) {
            if ($sysRank === $manualRankings[$altId]) {
                $matchCount++;
            }
        }

        return round(($matchCount / count($commonIds)) * 100, 2);
    }

    /**
     * Calculate Top-N Match Percentage
     * What percentage of the top-N in system ranking also appear in the top-N of manual ranking
     */
    private function topNMatch($systemRankings, $manualRankings, $n = null) {
        if (empty($systemRankings) || empty($manualRankings)) return 0;

        // Default N = half of the alternatives or at minimum 3
        if ($n === null) {
            $n = max(3, intval(count($manualRankings) / 2));
        }
        $n = min($n, count($systemRankings), count($manualRankings));

        // Get top N alt_ids from system
        $sysTopN = [];
        foreach ($systemRankings as $altId => $rank) {
            if ($rank <= $n) {
                $sysTopN[] = $altId;
            }
        }

        // Get top N alt_ids from manual
        $manTopN = [];
        foreach ($manualRankings as $altId => $rank) {
            if ($rank <= $n) {
                $manTopN[] = $altId;
            }
        }

        if (empty($manTopN)) return 0;

        $overlap = count(array_intersect($sysTopN, $manTopN));
        return round(($overlap / count($manTopN)) * 100, 2);
    }

    /**
     * Calculate Spearman Rank Correlation Coefficient (ρ)
     * Formula: ρ = 1 - (6 × Σdi²) / (n × (n² - 1))
     * Range: -1 to +1 (1 = perfect positive correlation)
     */
    private function spearmanCorrelation($systemRankings, $manualRankings) {
        $commonIds = array_keys(array_intersect_key($systemRankings, $manualRankings));
        $n = count($commonIds);

        if ($n < 2) return 0;

        $sumD2 = 0;
        foreach ($commonIds as $altId) {
            $d = $systemRankings[$altId] - $manualRankings[$altId];
            $sumD2 += $d * $d;
        }

        $rho = 1 - (6 * $sumD2) / ($n * ($n * $n - 1));
        return round($rho, 4);
    }

    /**
     * Run full evaluation for a method (SAW or VIKOR) against manual data
     */
    public function evaluate($periodeId, $metode = 'SAW') {
        $manualRankings = $this->getManualRankings($periodeId);
        if (empty($manualRankings)) return null;

        if ($metode === 'SAW') {
            $systemRankings = $this->getSawRankings($periodeId);
        } else {
            $systemRankings = $this->getVikorRankings($periodeId);
        }

        if (empty($systemRankings)) return null;

        $topN = max(3, intval(count($manualRankings) / 2));

        $exactMatchPct = $this->exactMatch($systemRankings, $manualRankings);
        $topNMatchPct = $this->topNMatch($systemRankings, $manualRankings, $topN);
        $spearman = $this->spearmanCorrelation($systemRankings, $manualRankings);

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

        $allIds = array_unique(array_merge(array_keys($systemRankings), array_keys($manualRankings)));
        foreach ($allIds as $altId) {
            $sysRank = $systemRankings[$altId] ?? null;
            $manRank = $manualRankings[$altId] ?? null;
            $detail[] = [
                'alternatif_id' => $altId,
                'nama_kk' => $nameMap[$altId] ?? '(unknown)',
                'system_rank' => $sysRank,
                'manual_rank' => $manRank,
                'diff' => ($sysRank !== null && $manRank !== null) ? abs($sysRank - $manRank) : null,
                'match' => ($sysRank !== null && $manRank !== null && $sysRank === $manRank)
            ];
        }

        // Sort by manual rank
        usort($detail, function($a, $b) {
            $ra = $a['manual_rank'] ?? 9999;
            $rb = $b['manual_rank'] ?? 9999;
            return $ra <=> $rb;
        });

        return [
            'metode' => $metode,
            'exact_match_pct' => $exactMatchPct,
            'top_n_match_pct' => $topNMatchPct,
            'top_n_value' => $topN,
            'spearman' => $spearman,
            'total_system' => count($systemRankings),
            'total_manual' => count($manualRankings),
            'total_common' => count(array_intersect_key($systemRankings, $manualRankings)),
            'detail' => $detail
        ];
    }

    /**
     * Run evaluation for both methods and save results to database
     */
    public function evaluateAndSave($periodeId) {
        $resultSaw = $this->evaluate($periodeId, 'SAW');
        $resultVikor = $this->evaluate($periodeId, 'VIKOR');

        // Clear old evaluations
        $this->db->query("DELETE FROM evaluasi WHERE periode_id = ?", [$periodeId]);

        if ($resultSaw) {
            $this->db->query(
                "INSERT INTO evaluasi (periode_id, metode, exact_match_pct, top_n_match_pct, spearman_correlation)
                 VALUES (?, 'SAW', ?, ?, ?)",
                [$periodeId, $resultSaw['exact_match_pct'], $resultSaw['top_n_match_pct'], $resultSaw['spearman']]
            );
        }

        if ($resultVikor) {
            $this->db->query(
                "INSERT INTO evaluasi (periode_id, metode, exact_match_pct, top_n_match_pct, spearman_correlation)
                 VALUES (?, 'VIKOR', ?, ?, ?)",
                [$periodeId, $resultVikor['exact_match_pct'], $resultVikor['top_n_match_pct'], $resultVikor['spearman']]
            );
        }

        return [
            'SAW' => $resultSaw,
            'VIKOR' => $resultVikor
        ];
    }

    /**
     * Get saved evaluation results from database
     */
    public function getSavedEvaluation($periodeId) {
        return $this->db->query(
            "SELECT * FROM evaluasi WHERE periode_id = ? ORDER BY metode ASC",
            [$periodeId]
        )->fetchAll();
    }

    /**
     * Get list of alternatif for a periode (for manual data input form)
     */
    public function getAlternatifForPeriode($periodeId) {
        $alts = $this->db->query(
            "SELECT a.id, a.nik, a.nama_kk, 
                    dm.ranking_manual,
                    hs.ranking as ranking_saw,
                    hv.ranking as ranking_vikor
             FROM alternatif a
             LEFT JOIN data_manual dm ON a.id = dm.alternatif_id AND dm.periode_id = a.periode_id
             LEFT JOIN hasil_saw hs ON a.id = hs.alternatif_id AND hs.periode_id = a.periode_id
             LEFT JOIN hasil_vikor hv ON a.id = hv.alternatif_id AND hv.periode_id = a.periode_id
             WHERE a.periode_id = ?
             ORDER BY COALESCE(dm.ranking_manual, hs.ranking, 9999) ASC, a.nama_kk ASC",
            [$periodeId]
        )->fetchAll();

        if (!empty($alts)) {
            $altIds = array_column($alts, 'id');
            $placeholders = str_repeat('?,', count($altIds) - 1) . '?';
            
            // Get raw criteria data
            $raws = $this->db->query(
                "SELECT na.alternatif_id, k.nama, na.raw_data 
                 FROM nilai_alternatif na
                 JOIN kriteria k ON na.kriteria_id = k.id
                 WHERE na.alternatif_id IN ($placeholders)
                 ORDER BY k.ranking ASC",
                $altIds
            )->fetchAll();
            
            $rawMap = [];
            foreach ($raws as $r) {
                $rawMap[$r['alternatif_id']][] = $r['nama'] . ': ' . $r['raw_data'];
            }
            
            // Assign data and calculate recommendation score
            foreach ($alts as &$alt) {
                $alt['info_kriteria'] = isset($rawMap[$alt['id']]) ? $rawMap[$alt['id']] : [];
                
                $saw = $alt['ranking_saw'] ?? 999;
                $vikor = $alt['ranking_vikor'] ?? 999;
                $alt['total_rank_score'] = $saw + $vikor;
            }
            
            // Sort by score to generate recommendation rank
            $temp = $alts;
            usort($temp, function($a, $b) {
                if ($a['total_rank_score'] == $b['total_rank_score']) {
                    return ($a['ranking_saw'] ?? 999) <=> ($b['ranking_saw'] ?? 999);
                }
                return $a['total_rank_score'] <=> $b['total_rank_score'];
            });
            
            $recRankMap = [];
            $rank = 1;
            foreach ($temp as $t) {
                $recRankMap[$t['id']] = $rank++;
            }
            
            foreach ($alts as &$alt) {
                $alt['rekomendasi_rank'] = $recRankMap[$alt['id']];
            }
        }
        
        return $alts;
    }
}
