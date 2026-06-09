<?php
// classes/ROC.php — Rank Order Centroid Weight Calculator
require_once __DIR__ . '/Database.php';

class ROC {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Calculate ROC weights using the formula:
     * W_k = (1/n) × Σ(1/i) for i from k to n
     * 
     * @param int $n Number of criteria
     * @return array Associative array of weights [rank => weight]
     */
    public function calculateWeights($n) {
        if ($n <= 0) return [];
        
        $weights = [];
        for ($k = 1; $k <= $n; $k++) {
            $sum = 0;
            for ($i = $k; $i <= $n; $i++) {
                $sum += 1 / $i;
            }
            $weights[$k] = $sum / $n;
        }
        
        return $weights;
    }

    /**
     * Calculate and save ROC weights to database
     */
    public function calculateAndSave($periodeId) {
        $criteria = $this->db->query(
            "SELECT id, ranking FROM kriteria WHERE periode_id = ? AND status = 'aktif' ORDER BY ranking ASC",
            [$periodeId]
        )->fetchAll();
        
        $n = count($criteria);
        if ($n === 0) return [];
        
        $weights = $this->calculateWeights($n);
        
        foreach ($criteria as $c) {
            $rank = $c['ranking'];
            $weight = $weights[$rank] ?? 0;
            $this->db->query(
                "UPDATE kriteria SET bobot = ? WHERE id = ?",
                [round($weight, 6), $c['id']]
            );
        }
        
        return $weights;
    }

    /**
     * Get step-by-step ROC calculation for display
     * Returns detailed calculation data for the UI
     */
    public function getStepByStep($periodeId) {
        $criteria = $this->db->query(
            "SELECT * FROM kriteria WHERE periode_id = ? AND status = 'aktif' ORDER BY ranking ASC",
            [$periodeId]
        )->fetchAll();
        
        $n = count($criteria);
        if ($n === 0) return ['criteria' => [], 'n' => 0, 'steps' => [], 'weights' => [], 'total' => 0];
        
        $weights = $this->calculateWeights($n);
        
        $steps = [];
        foreach ($criteria as $c) {
            $rank = $c['ranking'];
            $formulaParts = [];
            $sum = 0;
            for ($i = $rank; $i <= $n; $i++) {
                $formulaParts[] = "1/$i";
                $sum += 1 / $i;
            }
            
            $steps[] = [
                'kriteria' => $c,
                'rank' => $rank,
                'formula' => "(1/$n) × (" . implode(' + ', $formulaParts) . ")",
                'sum_parts' => $sum,
                'weight' => $weights[$rank],
                'weight_pct' => round($weights[$rank] * 100, 2)
            ];
        }
        
        $total = array_sum($weights);
        
        return [
            'criteria' => $criteria,
            'n' => $n,
            'steps' => $steps,
            'weights' => $weights,
            'total' => round($total, 6)
        ];
    }

    /**
     * Verify that weights sum to 1 (with tolerance)
     */
    public function verifyWeights($periodeId) {
        $result = $this->db->query(
            "SELECT SUM(bobot) as total FROM kriteria WHERE periode_id = ? AND status = 'aktif'",
            [$periodeId]
        )->fetch();
        
        $total = (float) $result['total'];
        return abs($total - 1.0) < 0.001;
    }
}
