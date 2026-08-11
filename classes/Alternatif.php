<?php
// classes/Alternatif.php
require_once __DIR__ . '/Database.php';

class Alternatif {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get all alternatif with periode info
     */
    public function getAll($periodeId = null, $search = null) {
        $sql = "SELECT a.*, p.nama as periode_nama, p.bulan, p.tahun, v.status as verifikasi_status
                FROM alternatif a
                JOIN periode p ON a.periode_id = p.id
                LEFT JOIN verifikasi v ON a.id = v.alternatif_id
                WHERE 1=1";
        $params = [];

        if ($periodeId && $periodeId !== 'all') {
            $sql .= " AND a.periode_id = ?";
            $params[] = $periodeId;
        } elseif ($periodeId === 'all') {
            $sql .= " AND p.status = 'aktif'";
        }

        // Filter by wilayah for petugas
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'petugas') {
            if (!empty($_SESSION['wilayah'])) {
                $sql .= " AND a.wilayah = ?";
                $params[] = $_SESSION['wilayah'];
            } else {
                // If petugas has no wilayah set, they shouldn't see any data
                $sql .= " AND 1=0";
            }
        }
        
        if ($search) {
            $sql .= " AND (a.nama_kk LIKE ? OR a.nik LIKE ? OR a.alamat LIKE ?)";
            $searchTerm = "%$search%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $sql .= " ORDER BY a.nama_kk ASC";
        return $this->db->query($sql, $params)->fetchAll();
    }

    /**
     * Get single alternatif by ID
     */
    public function getById($id) {
        return $this->db->query(
            "SELECT a.*, p.nama as periode_nama, p.bulan, p.tahun, v.status as verifikasi_status
             FROM alternatif a
             JOIN periode p ON a.periode_id = p.id
             LEFT JOIN verifikasi v ON a.id = v.alternatif_id
             WHERE a.id = ?", [$id]
        )->fetch();
    }

    /**
     * Check if NIK already exists in the same periode
     */
    public function isNikExists($nik, $periodeId, $excludeId = null) {
        $sql = "SELECT id FROM alternatif WHERE nik = ?";
        $params = [$nik];
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        return (bool) $this->db->query($sql, $params)->fetch();
    }

    /**
     * Create new alternatif
     */
    public function create($data) {
        $sql = "INSERT INTO alternatif (periode_id, nik, nama_kk, alamat, no_hp, wilayah, desa) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $this->db->query($sql, [
            $data['periode_id'],
            $data['nik'],
            $data['nama_kk'],
            $data['alamat'],
            $data['no_hp'] ?? null,
            $data['wilayah'] ?? null,
            $data['desa'] ?? null
        ]);
        return $this->db->lastInsertId();
    }

    /**
     * Update alternatif
     */
    public function update($id, $data) {
        $sql = "UPDATE alternatif SET periode_id=?, nik=?, nama_kk=?, alamat=?, no_hp=?, wilayah=?, desa=? WHERE id=?";
        $this->db->query($sql, [
            $data['periode_id'],
            $data['nik'],
            $data['nama_kk'],
            $data['alamat'],
            $data['no_hp'] ?? null,
            $data['wilayah'] ?? null,
            $data['desa'] ?? null,
            $id
        ]);
        return true;
    }

    /**
     * Delete alternatif
     */
    public function delete($id) {
        $this->db->query("DELETE FROM alternatif WHERE id = ?", [$id]);
    }

    /**
     * Count alternatif per periode
     */
    public function countByPeriode($periodeId) {
        $result = $this->db->query(
            "SELECT COUNT(*) as total FROM alternatif WHERE periode_id = ?",
            [$periodeId]
        )->fetch();
        return (int) $result['total'];
    }

    /**
     * Count total alternatif
     */
    public function countAll() {
        return (int) $this->db->query("SELECT COUNT(*) as total FROM alternatif")->fetch()['total'];
    }

    /**
     * Import from CSV
     * Returns array with 'success' count and 'errors' array
     */
    public function importCSV($filePath, $periodeId) {
        $result = ['success' => 0, 'errors' => [], 'skipped' => 0];
        
        if (($handle = fopen($filePath, 'r')) === false) {
            $result['errors'][] = 'Gagal membuka file CSV.';
            return $result;
        }

        $header = fgetcsv($handle, 0, ',');
        if (!$header) {
            fclose($handle);
            $result['errors'][] = 'File CSV kosong atau format header salah.';
            return $result;
        }

        // Normalize header (lowercase, trim)
        $header = array_map(function($h) {
            return strtolower(trim($h));
        }, $header);

        // Expected columns
        $requiredCols = ['nik', 'nama_kk', 'alamat'];
        foreach ($requiredCols as $col) {
            if (!in_array($col, $header)) {
                fclose($handle);
                $result['errors'][] = "Kolom '$col' tidak ditemukan di header CSV. Header yang tersedia: " . implode(', ', $header);
                return $result;
            }
        }

        $rowNum = 1;
        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            $rowNum++;
            
            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }
            
            if (count($row) < count($requiredCols)) {
                $result['errors'][] = "Baris $rowNum: Jumlah kolom tidak sesuai.";
                continue;
            }

            $data = array_combine($header, array_pad($row, count($header), ''));
            
            $nik = trim($data['nik'] ?? '');
            $nama_kk = trim($data['nama_kk'] ?? '');
            $alamat = trim($data['alamat'] ?? '');
            $no_hp = trim($data['no_hp'] ?? '');
            $wilayah = trim($data['wilayah'] ?? '');
            $desa = trim($data['desa'] ?? '');

            if (empty($nik) || empty($nama_kk) || empty($alamat)) {
                $result['errors'][] = "Baris $rowNum: NIK, Nama KK, atau Alamat kosong.";
                continue;
            }

            // Check duplicate NIK in same periode
            if ($this->isNikExists($nik, $periodeId)) {
                $result['skipped']++;
                continue;
            }

            try {
                $this->create([
                    'periode_id' => $periodeId,
                    'nik' => $nik,
                    'nama_kk' => $nama_kk,
                    'alamat' => $alamat,
                    'no_hp' => $no_hp,
                    'wilayah' => $wilayah,
                    'desa' => $desa
                ]);
                $result['success']++;
            } catch (Exception $e) {
                $result['errors'][] = "Baris $rowNum: " . $e->getMessage();
            }
        }

        fclose($handle);
        return $result;
    }

    /**
     * Get nilai alternatif (scores) for this alternatif
     */
    public function getNilai($alternatifId) {
        return $this->db->query(
            "SELECT na.*, k.kode, k.nama as kriteria_nama, k.tipe, k.bobot, k.tipe_input
             FROM nilai_alternatif na
             JOIN kriteria k ON na.kriteria_id = k.id
             WHERE na.alternatif_id = ?
             ORDER BY k.ranking ASC",
            [$alternatifId]
        )->fetchAll();
    }
}
