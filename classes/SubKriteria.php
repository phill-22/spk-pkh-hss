<?php
// classes/SubKriteria.php
require_once __DIR__ . '/Database.php';

class SubKriteria {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getByKriteriaId($kriteriaId) {
        return $this->db->query("SELECT * FROM sub_kriteria WHERE kriteria_id = ? ORDER BY nilai ASC", [$kriteriaId])->fetchAll();
    }

    private function parseNumber($val) {
        if ($val === null || $val === '') return null;
        $cleanStr = str_replace(['Rp', 'rp', ' ', '.'], '', (string)$val);
        $cleanStr = str_replace(',', '.', $cleanStr);
        return is_numeric($cleanStr) ? (float)$cleanStr : null;
    }

    public function getById($id) {
        return $this->db->query("SELECT * FROM sub_kriteria WHERE id = ?", [$id])->fetch();
    }

    public function create($data) {
        $sql = "INSERT INTO sub_kriteria (kriteria_id, tipe_aturan, batas_bawah, batas_atas, teks, nilai) VALUES (?, ?, ?, ?, ?, ?)";
        $bawah = ($data['tipe_aturan'] === 'range') ? $this->parseNumber($data['batas_bawah'] ?? '') : null;
        $atas = ($data['tipe_aturan'] === 'range') ? $this->parseNumber($data['batas_atas'] ?? '') : null;
        $teks = ($data['tipe_aturan'] === 'teks' && !empty($data['teks'])) ? trim($data['teks']) : null;

        $this->db->query($sql, [
            $data['kriteria_id'],
            $data['tipe_aturan'],
            $bawah,
            $atas,
            $teks,
            (float)$data['nilai']
        ]);
        return $this->db->lastInsertId();
    }

    public function delete($id) {
        return $this->db->query("DELETE FROM sub_kriteria WHERE id = ?", [$id]);
    }

    public function update($id, $data) {
        $sql = "UPDATE sub_kriteria SET tipe_aturan = ?, batas_bawah = ?, batas_atas = ?, teks = ?, nilai = ? WHERE id = ?";
        $bawah = ($data['tipe_aturan'] === 'range') ? $this->parseNumber($data['batas_bawah'] ?? '') : null;
        $atas = ($data['tipe_aturan'] === 'range') ? $this->parseNumber($data['batas_atas'] ?? '') : null;
        $teks = ($data['tipe_aturan'] === 'teks' && !empty($data['teks'])) ? trim($data['teks']) : null;

        return $this->db->query($sql, [
            $data['tipe_aturan'],
            $bawah,
            $atas,
            $teks,
            (float)$data['nilai'],
            $id
        ]);
    }

    /**
     * Rule Engine: Map raw data to standard score based on rules
     */
    public function mapValue($kriteriaId, $rawData) {
        $rules = $this->getByKriteriaId($kriteriaId);
        
        // If no rules exist for this criteria, assume rawData is already a raw numeric score
        if (empty($rules)) {
            $val = str_replace(',', '.', (string)$rawData);
            return is_numeric($val) ? (float)$val : 0;
        }

        // Clean numeric format (remove Rp, spaces, and thousand separator dots)
        $cleanStr = str_replace(['Rp', 'rp', ' ', '.'], '', (string)$rawData);
        // Replace comma with dot for decimals (Indonesian standard)
        $cleanStr = str_replace(',', '.', $cleanStr);
        $rawDataNum = is_numeric($cleanStr) ? (float)$cleanStr : null;
        
        $rawDataStr = strtolower(trim((string)$rawData));

        // Evaluate Rules
        foreach ($rules as $rule) {
            if ($rule['tipe_aturan'] === 'range' && $rawDataNum !== null) {
                $min = $rule['batas_bawah'];
                $max = $rule['batas_atas'];
                
                $passMin = ($min === null) || ($rawDataNum >= (float)$min);
                $passMax = ($max === null) || ($rawDataNum <= (float)$max);
                
                if ($passMin && $passMax) {
                    return (float)$rule['nilai'];
                }
            } elseif ($rule['tipe_aturan'] === 'teks' && $rule['teks'] !== null) {
                $ruleText = strtolower(trim((string)$rule['teks']));
                // Exact match (case insensitive)
                if ($rawDataStr === $ruleText) {
                    return (float)$rule['nilai'];
                }
                // Partial match fallback (if the user types "Kayu Ulin", rule is "Kayu")
                if (strpos($rawDataStr, $ruleText) !== false) {
                    return (float)$rule['nilai'];
                }
            }
        }

        // Fallback if no rule matched
        throw new \Exception("Nilai '$rawData' di luar batas aturan penilaian");
    }
}
