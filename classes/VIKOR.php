<?php
// classes/VIKOR.php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/NilaiAlternatif.php';

class VIKOR {
    private $db;
    private $nilaiModel;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->nilaiModel = new NilaiAlternatif();
    }

    /**
     * Calculate VIKOR
     */
    public function calculate($periodeId, $v = 0.5) {
        $matriks = $this->nilaiModel->getMatriksByPeriode($periodeId, true);
        $kriteria = $matriks['kriteria'];
        $data = $matriks['data'];
        $m = count($data); // number of alternatives

        if (empty($kriteria) || $m == 0) return null;

        // Fetch current weights
        $weights = [];
        foreach ($kriteria as $k) {
            $k_row = $this->db->query("SELECT bobot FROM kriteria WHERE id = ?", [$k['id']])->fetch();
            $weights[$k['id']] = (float)($k_row['bobot'] ?? 0);
        }

        // Step 1: Find f* (best) and f- (worst)
        $f_star = [];
        $f_min = [];
        
        foreach ($kriteria as $k) {
            $id = $k['id'];
            $tipe = $k['tipe'];
            $values = array_map(function($d) use ($id) { 
                return isset($d['nilai'][$id]) ? (float)$d['nilai'][$id]['nilai'] : 0; 
            }, $data);
            
            if ($tipe === 'benefit') {
                $f_star[$id] = max($values);
                $f_min[$id] = min($values);
            } else { // cost
                $f_star[$id] = min($values);
                $f_min[$id] = max($values);
            }
        }

        // Step 2: Calculate S and R
        $hasil = [];
        
        foreach ($data as $d) {
            $altId = $d['alternatif']['id'];
            $s_val = 0;
            $r_val = 0;
            $s_parts = [];
            $n_parts = [];
            $xArr = [];

            foreach ($kriteria as $k) {
                $id = $k['id'];
                $x = (float)($d['nilai'][$id]['nilai'] ?? 0);
                $xArr[$id] = $x;
                
                $f_s = $f_star[$id];
                $f_m = $f_min[$id];
                $w = $weights[$id];
                
                $denominator = $f_s - $f_m;
                if ($denominator == 0) {
                    $n_val = 0;
                    $val = 0;
                } else {
                    $n_val = abs(($f_s - $x) / $denominator);
                    $val = $w * $n_val;
                }
                
                $n_parts[$id] = $n_val;
                $s_parts[$id] = $val;
                $s_val += $val;
                if ($val > $r_val) {
                    $r_val = $val;
                }
            }

            $hasil[] = [
                'alternatif' => $d['alternatif'],
                'x' => $xArr,
                'n_parts' => $n_parts,
                's_parts' => $s_parts,
                's' => $s_val,
                'r' => $r_val,
            ];
        }

        // Step 3: Calculate Q
        $s_values = array_column($hasil, 's');
        $r_values = array_column($hasil, 'r');
        
        $s_star = min($s_values);
        $s_min = max($s_values);
        $r_star = min($r_values);
        $r_min = max($r_values);

        foreach ($hasil as &$h) {
            $s = $h['s'];
            $r = $h['r'];
            
            $q1 = ($s_min - $s_star) == 0 ? 0 : ($v * ($s - $s_star) / ($s_min - $s_star));
            $q2 = ($r_min - $r_star) == 0 ? 0 : ((1 - $v) * ($r - $r_star) / ($r_min - $r_star));
            
            $h['q'] = $q1 + $q2;
            $h['is_kompromi'] = false; // Initialize to prevent undefined key error
        }
        unset($h);

        // Rank by Q ascending (lowest Q is best)
        usort($hasil, function($a, $b) {
            return $a['q'] <=> $b['q'];
        });

        // Add rank
        $rank = 1;
        foreach ($hasil as &$h) {
            $h['rank'] = $rank++;
        }
        unset($h);

        // Step 4: Check Compromise Conditions (C1 and C2)
        if ($m > 1) {
            $a1 = $hasil[0];
            $a2 = $hasil[1];
            
            // DQ = 1 / (m - 1)
            $dq = 1 / ($m - 1);
            
            // C1: Acceptable advantage
            $c1 = ($a2['q'] - $a1['q']) >= $dq;
            
            // C2: Acceptable stability in decision making
            // A1 must also be best ranked by S or/and R
            $s_sorted = $hasil;
            usort($s_sorted, function($a, $b) { return $a['s'] <=> $b['s']; });
            $best_s = $s_sorted[0]['alternatif']['id'];
            
            $r_sorted = $hasil;
            usort($r_sorted, function($a, $b) { return $a['r'] <=> $b['r']; });
            $best_r = $r_sorted[0]['alternatif']['id'];
            
            $c2 = ($a1['alternatif']['id'] === $best_s || $a1['alternatif']['id'] === $best_r);
            
            $hasil[0]['is_kompromi'] = ($c1 && $c2);
            $kondisi = [
                'dq' => $dq,
                'c1_passed' => $c1,
                'c2_passed' => $c2,
                'best_s_alt' => $best_s,
                'best_r_alt' => $best_r
            ];
        } else {
            $hasil[0]['is_kompromi'] = true;
            $kondisi = null;
        }

        return [
            'kriteria' => $kriteria,
            'weights' => $weights,
            'f_star' => $f_star,
            'f_min' => $f_min,
            's_star' => $s_star,
            's_min' => $s_min,
            'r_star' => $r_star,
            'r_min' => $r_min,
            'kondisi' => $kondisi,
            'v' => $v,
            'hasil' => $hasil
        ];
    }

    /**
     * Save VIKOR results
     */
    public function saveResults($periodeId, $hasil) {
        $this->db->query("DELETE FROM hasil_vikor WHERE periode_id = ?", [$periodeId]);
        
        foreach ($hasil as $h) {
            $this->db->query(
                "INSERT INTO hasil_vikor (periode_id, alternatif_id, nilai_s, nilai_r, nilai_q, ranking, is_kompromi) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$periodeId, $h['alternatif']['id'], $h['s'], $h['r'], $h['q'], $h['rank'], $h['is_kompromi'] ? 1 : 0]
            );
        }
    }
}
