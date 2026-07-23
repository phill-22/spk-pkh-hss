<?php
// classes/SAW.php
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/NilaiAlternatif.php';

class SAW {
    private $db;
    private $nilaiModel;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->nilaiModel = new NilaiAlternatif();
    }

    /**
     * Calculate SAW
     * Returns detailed step-by-step arrays
     */
    public function calculate($periodeId) {
        $matriks = $this->nilaiModel->getMatriksByPeriode($periodeId, true);
        $kriteria = $matriks['kriteria'];
        $data = $matriks['data'];

        if (empty($kriteria) || empty($data)) return null;

        // Step 1 & 2: Matriks X & Find Min/Max
        $minMax = [];
        foreach ($kriteria as $k) {
            $id = $k['id'];
            $values = array_map(function($d) use ($id) { 
                return isset($d['nilai'][$id]) ? (float)$d['nilai'][$id]['nilai'] : 0; 
            }, $data);
            
            $minMax[$id] = [
                'min' => !empty($values) ? min($values) : 0,
                'max' => !empty($values) ? max($values) : 0
            ];
        }

        // Step 3: Normalisasi (R)
        // Step 4: Matriks Terbobot (V)
        // Step 5: Preferensi
        $hasil = [];
        
        // Fetch current weights
        $weights = [];
        foreach ($kriteria as $k) {
            $k_row = $this->db->query("SELECT bobot FROM kriteria WHERE id = ?", [$k['id']])->fetch();
            $weights[$k['id']] = (float)($k_row['bobot'] ?? 0);
        }

        foreach ($data as $d) {
            $altId = $d['alternatif']['id'];
            $r = [];
            $v = [];
            $preferensi = 0;

            $xArr = [];
            foreach ($kriteria as $k) {
                $id = $k['id'];
                $tipe = $k['tipe'];
                $x = (float)($d['nilai'][$id]['nilai'] ?? 0);
                $xArr[$id] = $x;
                
                // Normalisasi
                if ($tipe === 'benefit') {
                    $max = $minMax[$id]['max'];
                    $r[$id] = $max != 0 ? ($x / $max) : 0;
                } else { // cost
                    $min = $minMax[$id]['min'];
                    if ($x == 0) {
                        $r[$id] = ($min == 0) ? 1 : 0;
                    } else {
                        $r[$id] = ($min / $x);
                    }
                }

                // Terbobot
                $w = $weights[$id];
                $v[$id] = $r[$id] * $w;
                
                // Preferensi
                $preferensi += $v[$id];
            }

            $hasil[] = [
                'alternatif' => $d['alternatif'],
                'x' => $xArr,
                'r' => $r,
                'v' => $v,
                'preferensi' => $preferensi
            ];
        }

        // Sort by preferensi descending
        usort($hasil, function($a, $b) {
            return $b['preferensi'] <=> $a['preferensi'];
        });

        // Add rank
        $rank = 1;
        foreach ($hasil as &$h) {
            $h['rank'] = $rank++;
        }

        return [
            'kriteria' => $kriteria,
            'weights' => $weights,
            'minMax' => $minMax,
            'hasil' => $hasil
        ];
    }

    /**
     * Save SAW results to database
     */
    public function saveResults($periodeId, $hasil) {
        // Clear previous results for this periode
        $this->db->query("DELETE FROM hasil_saw WHERE periode_id = ?", [$periodeId]);
        
        foreach ($hasil as $h) {
            $this->db->query(
                "INSERT INTO hasil_saw (periode_id, alternatif_id, nilai_preferensi, ranking) VALUES (?, ?, ?, ?)",
                [$periodeId, $h['alternatif']['id'], $h['preferensi'], $h['rank']]
            );
        }
    }
}
