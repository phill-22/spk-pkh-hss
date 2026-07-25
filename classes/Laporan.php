<?php
// classes/Laporan.php
require_once __DIR__ . '/Database.php';

class Laporan {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get periode info
     */
    public function getPeriodeInfo($periodeId) {
        return $this->db->query("SELECT * FROM periode WHERE id = ?", [$periodeId])->fetch();
    }

    /**
     * Get all data needed for ranking report (SAW)
     */
    public function getDataLaporanSAW($periodeId) {
        $hasil = $this->db->query(
            "SELECT a.nama_kk, a.nik, a.alamat, h.nilai_preferensi, h.ranking
             FROM hasil_saw h
             JOIN alternatif a ON h.alternatif_id = a.id
             WHERE h.periode_id = ?
             ORDER BY h.ranking ASC",
            [$periodeId]
        )->fetchAll();

        $kriteria = $this->db->query(
            "SELECT id, kode, nama, tipe, bobot, ranking as rank_roc
             FROM kriteria WHERE periode_id = ? AND status = 'aktif' ORDER BY ranking ASC",
            [$periodeId]
        )->fetchAll();

        return ['hasil' => $hasil, 'kriteria' => $kriteria];
    }

    /**
     * Get all data needed for ranking report (VIKOR)
     */
    public function getDataLaporanVIKOR($periodeId) {
        $hasil = $this->db->query(
            "SELECT a.nama_kk, a.nik, a.alamat, h.nilai_s, h.nilai_r, h.nilai_q, h.ranking, h.is_kompromi
             FROM hasil_vikor h
             JOIN alternatif a ON h.alternatif_id = a.id
             WHERE h.periode_id = ?
             ORDER BY h.ranking ASC",
            [$periodeId]
        )->fetchAll();

        $kriteria = $this->db->query(
            "SELECT id, kode, nama, tipe, bobot, ranking as rank_roc
             FROM kriteria WHERE periode_id = ? AND status = 'aktif' ORDER BY ranking ASC",
            [$periodeId]
        )->fetchAll();

        return ['hasil' => $hasil, 'kriteria' => $kriteria];
    }

    /**
     * Get data for evaluation report
     */
    public function getDataLaporanEvaluasi($periodeId) {
        return $this->db->query(
            "SELECT * FROM evaluasi WHERE periode_id = ? ORDER BY metode ASC",
            [$periodeId]
        )->fetchAll();
    }

    /**
     * Get verification data for berita acara
     */
    public function getDataBeritaAcara($periodeId) {
        $disetujui = $this->db->query(
            "SELECT a.nama_kk, a.nik, a.alamat, v.catatan, v.verified_at, u.nama_lengkap as verifikator
             FROM verifikasi v
             JOIN alternatif a ON v.alternatif_id = a.id
             LEFT JOIN users u ON v.verified_by = u.id
             WHERE v.periode_id = ? AND v.status = 'disetujui'
             ORDER BY a.nama_kk ASC",
            [$periodeId]
        )->fetchAll();

        $stats = $this->db->query(
            "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN v.status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
                SUM(CASE WHEN v.status = 'ditolak' THEN 1 ELSE 0 END) as ditolak,
                SUM(CASE WHEN v.status = 'survei_ulang' THEN 1 ELSE 0 END) as survei_ulang
             FROM alternatif a
             LEFT JOIN verifikasi v ON a.id = v.alternatif_id AND v.periode_id = a.periode_id
             WHERE a.periode_id = ?",
            [$periodeId]
        )->fetch();

        return ['disetujui' => $disetujui, 'stats' => $stats];
    }
    
    // ==========================================
    // 8 NEW REPORTS (DATA TRANSAKSI/HASIL)
    // ==========================================

    public function getDataCalonDitolak($periodeId) {
        return $this->db->query(
            "SELECT a.nama_kk, a.nik, a.alamat, v.catatan, u.nama_lengkap as verifikator
             FROM verifikasi v
             JOIN alternatif a ON v.alternatif_id = a.id
             LEFT JOIN users u ON v.verified_by = u.id
             WHERE v.periode_id = ? AND v.status = 'ditolak'
             ORDER BY a.nama_kk ASC", [$periodeId]
        )->fetchAll();
    }

    public function getDataSurveiUlang($periodeId) {
        return $this->db->query(
            "SELECT a.nama_kk, a.nik, a.alamat, v.catatan, u.nama_lengkap as verifikator
             FROM verifikasi v
             JOIN alternatif a ON v.alternatif_id = a.id
             LEFT JOIN users u ON v.verified_by = u.id
             WHERE v.periode_id = ? AND v.status = 'survei_ulang'
             ORDER BY a.nama_kk ASC", [$periodeId]
        )->fetchAll();
    }
    
    public function getDataMatriksAwal($periodeId) {
        $alternatif = $this->db->query("SELECT id, nama_kk, nik FROM alternatif WHERE periode_id = ? ORDER BY nama_kk ASC", [$periodeId])->fetchAll();
        $kriteria = $this->db->query("SELECT id, kode, nama, tipe_input FROM kriteria WHERE periode_id = ? AND status = 'aktif' ORDER BY ranking ASC", [$periodeId])->fetchAll();
        $nilaiRows = $this->db->query(
            "SELECT n.alternatif_id, n.kriteria_id, n.nilai, n.raw_data 
             FROM nilai_alternatif n
             JOIN alternatif a ON n.alternatif_id = a.id
             WHERE a.periode_id = ?", [$periodeId]
        )->fetchAll();

        $matriks = [];
        foreach ($nilaiRows as $r) {
            $matriks[$r['alternatif_id']][$r['kriteria_id']] = [
                'nilai' => $r['nilai'],
                'raw_data' => $r['raw_data']
            ];
        }
        return ['alternatif' => $alternatif, 'kriteria' => $kriteria, 'matriks' => $matriks];
    }

    public function getDataKomparasi($periodeId) {
        return $this->db->query(
            "SELECT a.nama_kk, a.nik, s.ranking as saw_rank, v.ranking as vikor_rank,
                    ABS(s.ranking - v.ranking) as selisih
             FROM alternatif a
             LEFT JOIN hasil_saw s ON a.id = s.alternatif_id AND s.periode_id = a.periode_id
             LEFT JOIN hasil_vikor v ON a.id = v.alternatif_id AND v.periode_id = a.periode_id
             WHERE a.periode_id = ?
             ORDER BY v.ranking ASC", [$periodeId]
        )->fetchAll();
    }

    public function getDataSolusiKompromi($periodeId) {
        return $this->db->query(
            "SELECT a.nama_kk, a.nik, a.alamat, h.ranking, h.nilai_q, h.nilai_s, h.nilai_r
             FROM hasil_vikor h
             JOIN alternatif a ON h.alternatif_id = a.id
             WHERE h.periode_id = ? AND h.is_kompromi = 1
             ORDER BY h.ranking ASC", [$periodeId]
        )->fetchAll();
    }

    public function getDataKeputusanManual($periodeId) {
        return $this->db->query(
            "SELECT a.nama_kk, a.nik, a.alamat, dm.ranking_manual
             FROM data_manual dm
             JOIN alternatif a ON dm.alternatif_id = a.id
             WHERE dm.periode_id = ?
             ORDER BY dm.ranking_manual ASC", [$periodeId]
        )->fetchAll();
    }

    public function getDataStatistikKelayakan($periodeId) {
        $stats = $this->getDataBeritaAcara($periodeId)['stats'];
        return $stats; // Re-use query
    }

    public function getDataRiwayatVerifikasi($periodeId) {
        return $this->db->query(
            "SELECT a.nama_kk, a.nik, v.status, v.catatan, v.verified_at, u.nama_lengkap as verifikator
             FROM verifikasi v
             JOIN alternatif a ON v.alternatif_id = a.id
             LEFT JOIN users u ON v.verified_by = u.id
             WHERE v.periode_id = ?
             ORDER BY v.verified_at DESC", [$periodeId]
        )->fetchAll();
    }

    // ==========================================
    
    public function getDataDemografiDesa($periodeId) {
        return $this->db->query(
            "SELECT k.nama as kecamatan, d.nama as desa, 
                    COUNT(a.id) as total_calon,
                    COALESCE(SUM(CASE WHEN v.status = 'disetujui' THEN 1 ELSE 0 END), 0) as total_diterima,
                    COALESCE(SUM(CASE WHEN v.status = 'ditolak' THEN 1 ELSE 0 END), 0) as total_ditolak
             FROM wilayah_desa d
             JOIN wilayah_kecamatan k ON d.kecamatan_id = k.id
             LEFT JOIN alternatif a ON a.desa = d.nama AND a.wilayah = k.nama AND a.periode_id = ?
             LEFT JOIN verifikasi v ON a.id = v.alternatif_id AND v.periode_id = a.periode_id
             GROUP BY k.id, d.id
             ORDER BY k.nama ASC, d.nama ASC", [$periodeId]
        )->fetchAll();
    }


    public function generateLaporanDemografiDesa($periodeId) {
        $periode = $this->db->query("SELECT * FROM periode WHERE id = ?", [$periodeId])->fetch();
        if (!$periode) throw new Exception("Periode tidak valid");
        $data = $this->getDataDemografiDesa($periodeId);

        $html = $this->getKopSurat($periode);
        $html .= '<div class="judul-laporan">
                    <h3>LAPORAN DEMOGRAFI CALON PENERIMA PER WILAYAH</h3>
                    <p>Periode: ' . $this->namaBulan($periode['bulan']) . ' ' . $periode['tahun'] . '</p>
                  </div>';
                  
        $html .= '<table class="data">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="25%">Kecamatan</th>
                            <th width="25%">Desa/Kelurahan</th>
                            <th width="15%">Total Calon</th>
                            <th width="15%">Diterima</th>
                            <th width="15%">Ditolak</th>
                        </tr>
                    </thead>
                    <tbody>';
        
        $totalCalon = 0; $totalDiterima = 0; $totalDitolak = 0;
        foreach ($data as $i => $row) {
            $totalCalon += $row['total_calon'];
            $totalDiterima += $row['total_diterima'];
            $totalDitolak += $row['total_ditolak'];
            
            $html .= '<tr>
                        <td class="center">' . ($i + 1) . '</td>
                        <td>' . htmlspecialchars($row['kecamatan'] ?? '-') . '</td>
                        <td>' . htmlspecialchars($row['desa'] ?? '-') . '</td>
                        <td class="center">' . $row['total_calon'] . '</td>
                        <td class="center">' . $row['total_diterima'] . '</td>
                        <td class="center">' . $row['total_ditolak'] . '</td>
                      </tr>';
        }

        $html .= '</tbody>
                  <tfoot>
                    <tr>
                        <th colspan="3" class="right">TOTAL</th>
                        <th class="center">' . $totalCalon . '</th>
                        <th class="center">' . $totalDiterima . '</th>
                        <th class="center">' . $totalDitolak . '</th>
                    </tr>
                  </tfoot>
                  </table>';
                  
        $html .= $this->getTandaTangan($periode);
        $html .= $this->getFooterInfo();
        return $html;
    }

    // ==========================================
    // HTML GENERATORS
    // ==========================================

    public function getKopSurat($periodeInfo = null) {
        $logoPath = __DIR__ . '/../assets/img/logo-hss.png';
        // Base64 encode the logo to ensure Dompdf loads it without network issues
        $logoData = '';
        if (file_exists($logoPath)) {
            $type = pathinfo($logoPath, PATHINFO_EXTENSION);
            $data = file_get_contents($logoPath);
            $logoData = 'data:image/' . $type . ';base64,' . base64_encode($data);
        }

        return '
        <style>
            body { font-family: "Times New Roman", serif; font-size: 12pt; color: #222; line-height: 1.5; }
            .kop-surat-table { width: 100%; border-bottom: 4px double #000; padding-bottom: 5px; margin-bottom: 20px; }
            .kop-surat-table td { vertical-align: middle; }
            .kop-surat-table h2 { margin: 0; font-size: 14pt; text-transform: uppercase; font-weight: normal; font-family: "Times New Roman", serif; letter-spacing: 1px; }
            .kop-surat-table h3 { margin: 0; font-size: 16pt; text-transform: uppercase; font-weight: bold; font-family: "Times New Roman", serif; letter-spacing: 1px; }
            .kop-surat-table p { margin: 2px 0; font-size: 10pt; color: #000; font-family: "Times New Roman", serif; }
            .judul-laporan { text-align: center; margin: 20px 0; }
            .judul-laporan h3 { text-decoration: underline; margin: 0; font-size: 14pt; }
            .judul-laporan p { font-size: 11pt; margin: 5px 0 0; }
            table.data { width: 100%; border-collapse: collapse; margin: 15px 0; font-size: 10pt; }
            table.data th, table.data td { border: 1px solid #333; padding: 6px 8px; }
            table.data th { background-color: #E8F5E9; font-weight: bold; text-align: center; }
            table.data td { text-align: left; }
            table.data td.center { text-align: center; }
            table.data td.right { text-align: right; }
            .ttd-section { margin-top: 40px; }
            .ttd-table { width: 100%; }
            .ttd-table td { text-align: center; vertical-align: top; padding: 5px 10px; }
            .ttd-space { height: 60px; }
            .footer-info { font-size: 9pt; color: #888; text-align: center; margin-top: 20px; padding-top: 10px; border-top: 1px solid #ccc; }
            .badge-layak { background: #C8E6C9; color: #2E7D32; padding: 2px 8px; border-radius: 4px; font-size: 9pt; }
            .badge-tidak { background: #FFCDD2; color: #C62828; padding: 2px 8px; border-radius: 4px; font-size: 9pt; }
            .highlight { background-color: #FFFDE7; }
        </style>
        <table class="kop-surat-table">
            <tr>
                <td style="width: 15%; text-align: center; vertical-align: middle;">
                    ' . ($logoData ? '<img src="' . $logoData . '" style="width: 80px; height: auto;">' : '') . '
                </td>
                <td style="width: 70%; text-align: center; line-height: 1.15; vertical-align: middle;">
                    <h2>Pemerintah Kabupaten Hulu Sungai Selatan</h2>
                    <h3>Dinas Sosial</h3>
                    <p>Jalan Kamboja Nomor 3 Kandangan 71212</p>
                    <p>Telp/Fax 0517 21123</p>
                </td>
                <td style="width: 15%;">&nbsp;</td>
            </tr>
        </table>';
    }

    private function getBaseHtml($periodeInfo, $title) {
        $bulanNama = $this->namaBulan($periodeInfo['bulan']);
        $html = '<html><head><meta charset="UTF-8"></head><body>';
        $html .= $this->getKopSurat($periodeInfo);
        $html .= '<div class="judul-laporan">';
        $html .= '<h3>' . htmlspecialchars($title) . '</h3>';
        $html .= '<p>Periode: ' . $bulanNama . ' ' . $periodeInfo['tahun'] . '</p>';
        $html .= '</div>';
        return $html;
    }

    private function endBaseHtml($periodeInfo) {
        $html = $this->getTandaTangan($periodeInfo);
        $html .= $this->getFooterInfo();
        $html .= '</body></html>';
        return $html;
    }

    public function generateLaporanSAW($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        
        require_once __DIR__ . '/SAW.php';
        $sawModel = new SAW();
        $hasilSAW = $sawModel->calculate($periodeId);
        
        $kriteria = $this->db->query(
            "SELECT id, kode, nama, tipe, bobot, ranking
             FROM kriteria WHERE periode_id = ? AND status = 'aktif' ORDER BY ranking ASC",
            [$periodeId]
        )->fetchAll();
        
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN HASIL PERHITUNGAN METODE SAW');

        $html .= '<p><strong>A. Bobot Kriteria</strong></p>';
        $html .= '<table class="data"><thead><tr><th>No</th><th>Kode</th><th>Kriteria</th><th>Tipe</th><th>Bobot (W)</th></tr></thead><tbody>';
        $no = 1;
        foreach ($kriteria as $k) {
            $html .= '<tr><td class="center">' . $no++ . '</td><td class="center">' . htmlspecialchars($k['kode']) . '</td><td>' . htmlspecialchars($k['nama']) . '</td><td class="center">' . ucfirst($k['tipe']) . '</td><td class="center">' . number_format($k['bobot'], 6) . '</td></tr>';
        }
        $html .= '</tbody></table>';

        if (empty($hasilSAW) || empty($hasilSAW['hasil'])) {
            $html .= '<p>Belum ada data untuk periode ini.</p>';
            return $html . $this->endBaseHtml($periodeInfo);
        }

        $html .= '<p><strong>B. Matriks Keputusan (X)</strong></p>';
        $html .= '<table class="data" style="font-size:9pt;"><thead><tr><th>Alternatif</th>';
        foreach ($kriteria as $k) $html .= '<th>' . htmlspecialchars($k['kode']) . '</th>';
        $html .= '</tr></thead><tbody>';
        foreach ($hasilSAW['hasil'] as $h) {
            $html .= '<tr><td>' . htmlspecialchars($h['alternatif']['nama_kk']) . '</td>';
            foreach ($kriteria as $k) $html .= '<td class="center">' . number_format($h['x'][$k['id']] ?? 0, 2) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        $html .= '<p><strong>C. Matriks Normalisasi (R)</strong></p>';
        $html .= '<table class="data" style="font-size:9pt;"><thead><tr><th>Alternatif</th>';
        foreach ($kriteria as $k) $html .= '<th>' . htmlspecialchars($k['kode']) . '</th>';
        $html .= '</tr></thead><tbody>';
        foreach ($hasilSAW['hasil'] as $h) {
            $html .= '<tr><td>' . htmlspecialchars($h['alternatif']['nama_kk']) . '</td>';
            foreach ($kriteria as $k) $html .= '<td class="center">' . number_format($h['r'][$k['id']] ?? 0, 4) . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        $html .= '<p><strong>D. Matriks Terbobot (V) & Preferensi Akhir</strong></p>';
        $html .= '<table class="data" style="font-size:9pt;"><thead><tr><th>Alternatif</th>';
        foreach ($kriteria as $k) $html .= '<th>' . htmlspecialchars($k['kode']) . '</th>';
        $html .= '<th>Nilai Preferensi</th><th>Ranking</th></tr></thead><tbody>';
        foreach ($hasilSAW['hasil'] as $h) {
            $highlight = $h['rank'] <= 3 ? ' class="highlight"' : '';
            $html .= '<tr' . $highlight . '><td>' . htmlspecialchars($h['alternatif']['nama_kk']) . '</td>';
            foreach ($kriteria as $k) $html .= '<td class="center">' . number_format($h['v'][$k['id']] ?? 0, 4) . '</td>';
            $html .= '<td class="center"><strong>' . number_format($h['preferensi'], 6) . '</strong></td>';
            $html .= '<td class="center"><strong>' . $h['rank'] . '</strong></td></tr>';
        }
        $html .= '</tbody></table>';

        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanVIKOR($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataLaporanVIKOR($periodeId);
        
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN HASIL PERHITUNGAN METODE VIKOR');

        $html .= '<p><strong>A. Bobot Kriteria</strong></p>';
        $html .= '<table class="data"><thead><tr><th>No</th><th>Kode</th><th>Kriteria</th><th>Tipe</th><th>Bobot (W)</th></tr></thead><tbody>';
        $no = 1;
        foreach ($data['kriteria'] as $k) {
            $html .= '<tr><td class="center">' . $no++ . '</td><td class="center">' . htmlspecialchars($k['kode']) . '</td><td>' . htmlspecialchars($k['nama']) . '</td><td class="center">' . ucfirst($k['tipe']) . '</td><td class="center">' . number_format($k['bobot'], 6) . '</td></tr>';
        }
        $html .= '</tbody></table>';

        $html .= '<p><strong>B. Hasil Indeks VIKOR & Perangkingan</strong></p>';
        $html .= '<table class="data"><thead><tr><th>NIK</th><th>Nama Kepala Keluarga</th><th>Utility (S)</th><th>Regret (R)</th><th>Indeks VIKOR (Q)</th><th>Ranking</th></tr></thead><tbody>';
        $kompromiList = [];
        foreach ($data['hasil'] as $h) {
            $highlight = $h['ranking'] <= 3 ? ' class="highlight"' : '';
            $html .= '<tr' . $highlight . '><td class="center">' . htmlspecialchars($h['nik']) . '</td><td>' . htmlspecialchars($h['nama_kk']) . '</td><td class="center">' . number_format($h['nilai_s'], 5) . '</td><td class="center">' . number_format($h['nilai_r'], 5) . '</td><td class="center"><strong>' . number_format($h['nilai_q'], 5) . '</strong></td><td class="center"><strong>' . $h['ranking'] . '</strong></td></tr>';
            if ($h['is_kompromi']) {
                $kompromiList[] = $h;
            }
        }
        $html .= '</tbody></table>';

        $html .= '<p><strong>C. Solusi Kompromi</strong></p>';
        $html .= '<p>Daftar kandidat yang memenuhi dua syarat utama solusi kompromi VIKOR (Acceptable Advantage & Acceptable Stability):</p>';
        if (empty($kompromiList)) {
            $html .= '<p>Tidak ada alternatif yang memenuhi syarat kompromi.</p>';
        } else {
            $html .= '<table class="data"><thead><tr><th>NIK</th><th>Nama Kepala Keluarga</th><th>Indeks VIKOR (Q)</th><th>Ranking</th></tr></thead><tbody>';
            foreach ($kompromiList as $k) {
                $html .= '<tr><td class="center">' . htmlspecialchars($k['nik']) . '</td><td>' . htmlspecialchars($k['nama_kk']) . '</td><td class="center"><strong>' . number_format($k['nilai_q'], 5) . '</strong></td><td class="center"><strong>' . $k['ranking'] . '</strong></td></tr>';
            }
            $html .= '</tbody></table>';
        }

        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanEvaluasi($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $evaluasi = $this->getDataLaporanEvaluasi($periodeId);
        
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN EVALUASI AKURASI & KOMPARASI RANKING');

        $html .= '<p><strong>A. Hasil Evaluasi Metrik Sistem</strong></p>';
        if (empty($evaluasi)) {
            $html .= '<p style="text-align:center; color: #888;">Belum ada data evaluasi untuk periode ini.</p>';
        } else {
            $html .= '<table class="data"><thead><tr><th>Metode SPK</th><th>Exact Match (%)</th><th>Top-N Match (%)</th><th>Tanggal Kalkulasi</th></tr></thead><tbody>';
            foreach ($evaluasi as $e) {
                $html .= '<tr><td class="center"><strong>' . $e['metode'] . '</strong></td><td class="center">' . number_format($e['exact_match_pct'], 2) . '%</td><td class="center">' . number_format($e['top_n_match_pct'], 2) . '%</td><td class="center">' . date('d/m/Y H:i', strtotime($e['calculated_at'])) . '</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        $html .= '<p><strong>B. Komparasi Ranking Sistem vs Keputusan Manual (Ground Truth)</strong></p>';
        
        $komparasiData = $this->db->query(
            "SELECT a.nama_kk, a.nik, 
                    dm.ranking_manual as final_rank,
                    s.ranking as saw_rank, 
                    v.ranking as vikor_rank,
                    ABS(s.ranking - dm.ranking_manual) as selisih_saw_manual,
                    ABS(v.ranking - dm.ranking_manual) as selisih_vikor_manual,
                    ABS(s.ranking - v.ranking) as selisih_saw_vikor
             FROM alternatif a
             LEFT JOIN data_manual dm ON a.id = dm.alternatif_id AND dm.periode_id = a.periode_id
             LEFT JOIN hasil_saw s ON a.id = s.alternatif_id AND s.periode_id = a.periode_id
             LEFT JOIN hasil_vikor v ON a.id = v.alternatif_id AND v.periode_id = a.periode_id
             WHERE a.periode_id = ?
             ORDER BY dm.ranking_manual ASC, v.ranking ASC",
            [$periodeId]
        )->fetchAll();

        if (empty($komparasiData)) {
            $html .= '<p>Tidak ada data komparasi yang dapat ditampilkan.</p>';
        } else {
            $html .= '<table class="data"><thead><tr><th rowspan="2" style="vertical-align:middle;">No</th><th rowspan="2" style="vertical-align:middle;">NIK</th><th rowspan="2" style="vertical-align:middle;">Nama Kepala Keluarga</th><th rowspan="2" style="vertical-align:middle;">Manual Rank</th><th colspan="2" class="center">Metode SAW</th><th colspan="2" class="center">Metode VIKOR</th><th rowspan="2" style="vertical-align:middle;">Selisih<br>SAW vs VIKOR</th></tr><tr><th>Rank SAW</th><th>Selisih<br>vs Manual</th><th>Rank VIKOR</th><th>Selisih<br>vs Manual</th></tr></thead><tbody>';
            $no = 1;
            foreach ($komparasiData as $d) {
                $html .= '<tr><td class="center">' . $no++ . '</td><td class="center">' . htmlspecialchars($d['nik']) . '</td><td>' . htmlspecialchars($d['nama_kk']) . '</td><td class="center" style="background:#FFFBEB;"><strong>' . ($d['final_rank'] ?? '-') . '</strong></td><td class="center">' . ($d['saw_rank'] ?? '-') . '</td><td class="center">' . ($d['selisih_saw_manual'] ?? '-') . '</td><td class="center">' . ($d['vikor_rank'] ?? '-') . '</td><td class="center">' . ($d['selisih_vikor_manual'] ?? '-') . '</td><td class="center" style="background:#F9FAFB;">' . ($d['selisih_saw_vikor'] ?? '-') . '</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateBeritaAcara($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataBeritaAcara($periodeId);
        
        $bulanNama = $this->namaBulan($periodeInfo['bulan']);
        $today = date('d') . ' ' . $this->namaBulan(date('n')) . ' ' . date('Y');

        $html = '<html><head><meta charset="UTF-8"></head><body>';
        $html .= $this->getKopSurat($periodeInfo);

        $html .= '<div class="judul-laporan">';
        $html .= '<h3>BERITA ACARA</h3>';
        $html .= '<p>Penetapan Calon Penerima Program Keluarga Harapan (PKH)</p>';
        $html .= '<p>Periode: ' . $bulanNama . ' ' . $periodeInfo['tahun'] . '</p>';
        $html .= '</div>';

        $html .= '<p>Pada hari ini, ' . $today . ', kami yang bertanda tangan di bawah ini menyatakan bahwa:</p>';
        $html .= '<ol style="font-size: 11pt; line-height: 2;">';
        $html .= '<li>Telah dilaksanakan proses seleksi calon penerima bantuan Program Keluarga Harapan (PKH) untuk periode ' . $bulanNama . ' ' . $periodeInfo['tahun'] . '.</li>';
        $html .= '<li>Proses seleksi menggunakan <strong>Sistem Pendukung Keputusan (SPK)</strong> dengan metode <strong>Simple Additive Weighting (SAW)</strong> dan <strong>VIKOR</strong>.</li>';
        $html .= '<li>Batas penerimaan disesuaikan dengan kuota yang telah ditetapkan pada periode bersangkutan.</li>';
        $html .= '<li>Hasil verifikasi oleh Pimpinan:';
        $html .= '<ul>';
        $html .= '<li>Disetujui: <strong>' . ($data['stats']['disetujui'] ?? 0) . '</strong> keluarga</li>';
        $html .= '<li>Ditolak: <strong>' . ($data['stats']['ditolak'] ?? 0) . '</strong> keluarga</li>';
        $html .= '<li>Survei Ulang: <strong>' . ($data['stats']['survei_ulang'] ?? 0) . '</strong> keluarga</li>';
        $html .= '</ul></li>';
        $html .= '</ol>';
        
        $html .= '<p style="margin-top: 15px;">Demikian berita acara ini dibuat untuk dipergunakan sebagaimana mestinya.</p>';

        // Tanda tangan pimpinan di halaman pertama
        $html .= $this->getTandaTangan($periodeInfo);

        if (!empty($data['disetujui'])) {
            $html .= '<div style="page-break-before: always;"></div>'; // Lampiran di halaman berikutnya
            $html .= '<h4>LAMPIRAN BERITA ACARA</h4>';
            $html .= '<p><strong>Daftar Penerima yang Disetujui:</strong></p>';
            $html .= '<table class="data"><thead><tr><th>No</th><th>NIK</th><th>Nama Kepala Keluarga</th><th>Alamat</th></tr></thead><tbody>';
            $no = 1;
            foreach ($data['disetujui'] as $d) {
                $html .= '<tr><td class="center">' . $no++ . '</td><td class="center">' . htmlspecialchars($d['nik']) . '</td><td>' . htmlspecialchars($d['nama_kk']) . '</td><td>' . htmlspecialchars($d['alamat']) . '</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        $html .= $this->getFooterInfo();
        $html .= '</body></html>';
        
        return $html;
    }
    
    // NEW REPORTS HTML GENERATORS
    
    public function generateLaporanCalonDitolak($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataCalonDitolak($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN CALON PENERIMA DITOLAK');
        $html .= '<p>Total Calon Ditolak: <strong>' . count($data) . '</strong> keluarga</p>';
        $html .= '<table class="data"><thead><tr><th>No</th><th>NIK</th><th>Nama Kepala Keluarga</th><th>Alamat</th><th>Catatan Penolakan</th><th>Verifikator</th></tr></thead><tbody>';
        $no = 1;
        foreach ($data as $d) {
            $html .= '<tr><td class="center">' . $no++ . '</td><td class="center">' . htmlspecialchars($d['nik']) . '</td><td>' . htmlspecialchars($d['nama_kk']) . '</td><td>' . htmlspecialchars($d['alamat']) . '</td><td>' . htmlspecialchars($d['catatan'] ?? '-') . '</td><td class="center">' . htmlspecialchars($d['verifikator'] ?? '-') . '</td></tr>';
        }
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanSurveiUlang($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataSurveiUlang($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN PERMINTAAN SURVEI ULANG LAPANGAN');
        $html .= '<p>Total Permintaan Survei Ulang: <strong>' . count($data) . '</strong> keluarga</p>';
        $html .= '<table class="data"><thead><tr><th>No</th><th>NIK</th><th>Nama Kepala Keluarga</th><th>Alamat</th><th>Catatan / Alasan</th></tr></thead><tbody>';
        $no = 1;
        foreach ($data as $d) {
            $html .= '<tr><td class="center">' . $no++ . '</td><td class="center">' . htmlspecialchars($d['nik']) . '</td><td>' . htmlspecialchars($d['nama_kk']) . '</td><td>' . htmlspecialchars($d['alamat']) . '</td><td>' . htmlspecialchars($d['catatan'] ?? '-') . '</td></tr>';
        }
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanMatriksAwal($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataMatriksAwal($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN DATA MENTAH & HASIL KONVERSI (MATRIKS KEPUTUSAN)');
        
        $html .= '<style>
                    table.data th, table.data td { padding: 4px 5px; font-size: 8pt; word-wrap: break-word; }
                  </style>';

        $html .= '<table class="data"><thead><tr>
                    <th rowspan="2" style="vertical-align:middle; width:3%;">No</th>
                    <th rowspan="2" style="vertical-align:middle; width:15%;">Nama Kepala Keluarga</th>
                    <th colspan="'.count($data['kriteria']).'" class="center">Data Konversi Nilai</th>
                  </tr><tr>';
        foreach ($data['kriteria'] as $k) {
            $html .= '<th class="center" style="font-size:7pt; font-weight:normal;">' . htmlspecialchars($k['nama']) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        
        $no = 1;
        foreach ($data['alternatif'] as $a) {
            $html .= '<tr><td class="center">' . $no++ . '</td><td>' . htmlspecialchars($a['nama_kk']) . '</td>';
            foreach ($data['kriteria'] as $k) {
                $nilai = $data['matriks'][$a['id']][$k['id']]['nilai'] ?? 0;
                $html .= '<td class="center" style="font-weight:bold;">' . $nilai . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanKomparasi($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataKomparasi($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN DETAIL KOMPARASI RANKING SAW vs VIKOR');
        
        $html .= '<table class="data"><thead><tr><th>No</th><th>NIK</th><th>Nama Kepala Keluarga</th><th>Ranking SAW</th><th>Ranking VIKOR</th><th>Selisih Peringkat</th></tr></thead><tbody>';
        $no = 1;
        foreach ($data as $d) {
            $html .= '<tr><td class="center">' . $no++ . '</td><td class="center">' . htmlspecialchars($d['nik']) . '</td><td>' . htmlspecialchars($d['nama_kk']) . '</td><td class="center">' . ($d['saw_rank'] ?? '-') . '</td><td class="center">' . ($d['vikor_rank'] ?? '-') . '</td><td class="center">' . ($d['selisih'] ?? '-') . '</td></tr>';
        }
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanSolusiKompromi($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataSolusiKompromi($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN SOLUSI KOMPROMI (METODE VIKOR)');
        
        $html .= '<p>Daftar alternatif berikut merupakan alternatif yang memenuhi syarat solusi kompromi (Condition 1: Acceptable Advantage dan Condition 2: Acceptable Stability) pada metode VIKOR.</p>';
        
        $html .= '<table class="data"><thead><tr><th>No</th><th>Ranking</th><th>Nama Kepala Keluarga</th><th>Nilai S</th><th>Nilai R</th><th>Indeks VIKOR (Q)</th></tr></thead><tbody>';
        $no = 1;
        foreach ($data as $d) {
            $html .= '<tr><td class="center">' . $no++ . '</td><td class="center"><strong>' . $d['ranking'] . '</strong></td><td>' . htmlspecialchars($d['nama_kk']) . '</td><td class="center">' . number_format($d['nilai_s'], 5) . '</td><td class="center">' . number_format($d['nilai_r'], 5) . '</td><td class="center"><strong>' . number_format($d['nilai_q'], 5) . '</strong></td></tr>';
        }
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanKeputusanManual($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataKeputusanManual($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN KEPUTUSAN MANUAL (GROUND TRUTH)');
        
        $html .= '<table class="data"><thead><tr><th>Ranking Manual</th><th>NIK</th><th>Nama Kepala Keluarga</th></tr></thead><tbody>';
        foreach ($data as $d) {
            $html .= '<tr><td class="center"><strong>' . $d['ranking_manual'] . '</strong></td><td class="center">' . htmlspecialchars($d['nik']) . '</td><td>' . htmlspecialchars($d['nama_kk']) . '</td></tr>';
        }
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanStatistikKelayakan($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $stats = $this->getDataStatistikKelayakan($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN REKAPITULASI STATUS KELAYAKAN');
        
        $html .= '<div style="margin:20px auto; width: 60%; border: 1px solid #333; padding: 20px; font-size: 13pt;">';
        $html .= '<p>Total Calon Penerima: <strong>' . $stats['total'] . '</strong> KK</p>';
        $html .= '<hr style="border-top:1px solid #ccc;">';
        $html .= '<p>✅ Disetujui: <strong>' . ($stats['disetujui'] ?? 0) . '</strong> KK</p>';
        $html .= '<p>❌ Ditolak: <strong>' . ($stats['ditolak'] ?? 0) . '</strong> KK</p>';
        $html .= '<p>🔄 Survei Ulang: <strong>' . ($stats['survei_ulang'] ?? 0) . '</strong> KK</p>';
        $html .= '<p>⏳ Menunggu: <strong>' . (($stats['total'] ?? 0) - ($stats['disetujui'] ?? 0) - ($stats['ditolak'] ?? 0) - ($stats['survei_ulang'] ?? 0)) . '</strong> KK</p>';
        $html .= '</div>';
        
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanRiwayatVerifikasi($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataRiwayatVerifikasi($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN RIWAYAT VERIFIKASI PIMPINAN');
        $total = count($data);
        $disetujui = 0; $ditolak = 0; $survei = 0;
        foreach ($data as $d) {
            if ($d['status'] === 'disetujui') $disetujui++;
            elseif ($d['status'] === 'ditolak') $ditolak++;
            elseif ($d['status'] === 'survei_ulang') $survei++;
        }
        $html .= '<p>Rekapitulasi: Total <strong>' . $total . '</strong> verifikasi. (Disetujui: <strong>' . $disetujui . '</strong>, Ditolak: <strong>' . $ditolak . '</strong>, Survei Ulang: <strong>' . $survei . '</strong>)</p>';
        
        $html .= '<table class="data"><thead><tr><th>Waktu Verifikasi</th><th>Nama KK</th><th>Status</th><th>Verifikator</th><th>Catatan</th></tr></thead><tbody>';
        foreach ($data as $d) {
            $time = $d['verified_at'] ? date('d/m/Y H:i:s', strtotime($d['verified_at'])) : '-';
            $html .= '<tr><td class="center">' . $time . '</td><td>' . htmlspecialchars($d['nama_kk']) . '</td><td class="center">' . ucfirst($d['status'] ?? 'menunggu') . '</td><td class="center">' . htmlspecialchars($d['verifikator'] ?? '-') . '</td><td>' . htmlspecialchars($d['catatan'] ?? '-') . '</td></tr>';
        }
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    /**
     * Tanda tangan section
     */
    public function getTandaTangan($periodeInfo = null) {
        $pimpinan = $this->db->query("SELECT nama_lengkap, nip, jabatan FROM users WHERE role = 'pimpinan' LIMIT 1")->fetch();
        $jabatan = !empty($pimpinan['jabatan']) ? $pimpinan['jabatan'] : 'Kepala Dinas Sosial';
        $nama = !empty($pimpinan['nama_lengkap']) ? $pimpinan['nama_lengkap'] : '...................................';
        $nip = !empty($pimpinan['nip']) ? $pimpinan['nip'] : '....................................';

        $bulanNama = $this->namaBulan($periodeInfo['bulan'] ?? date('n'));
        $html = '<div class="ttd-section">';
        $html .= '<table class="ttd-table"><tr>';
        $html .= '<td width="50%"></td>';
        $html .= '<td width="50%">';
        $html .= 'Kandangan, ' . date('d') . ' ' . $bulanNama . ' ' . date('Y') . '<br>';
        $html .= '<strong>' . htmlspecialchars($jabatan) . '</strong><br>';
        if (stripos($jabatan, 'Kab.') === false && stripos($jabatan, 'Kabupaten') === false) {
            $html .= '<strong>Kab. Hulu Sungai Selatan</strong>';
        }
        $html .= '<div class="ttd-space"></div>';
        $html .= '<strong><u>' . htmlspecialchars($nama) . '</u></strong><br>';
        $html .= 'NIP. ' . htmlspecialchars($nip);
        $html .= '</td>';
        $html .= '</tr></table>';
        $html .= '</div>';
        return $html;
    }

    /**
     * Footer info
     */
    private function getFooterInfo() {
        return '<div class="footer-info">Dokumen ini digenerate oleh ' . APP_NAME . ' v' . APP_VERSION . ' pada ' . date('d/m/Y H:i:s') . ' WITA</div>';
    }

    /**
     * Nama bulan Indonesia
     */
    private function namaBulan($bulan) {
        $nama = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        return $nama[(int)$bulan] ?? '';
    }

    /**
     * Stream PDF to browser using Dompdf
     */
    public function streamPDF($html, $filename, $orientation = 'portrait') {
        // Try Dompdf if available
        $dompdfAutoload = __DIR__ . '/../vendor/dompdf/autoload.inc.php';
        if (file_exists($dompdfAutoload)) {
            require_once $dompdfAutoload;
            $options = new \Dompdf\Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'serif');

            $dompdf = new \Dompdf\Dompdf($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', $orientation);
            $dompdf->render();
            $dompdf->stream($filename, ['Attachment' => true]);
            exit;
        } else {
            // Fallback: output raw HTML with print-friendly styles
            $maxWidth = ($orientation === 'landscape') ? '100%' : '800px';
            $pageCss = ($orientation === 'landscape') ? '@page { size: A4 landscape; margin: 1.5cm; }' : '@page { size: A4 portrait; margin: 1.5cm; }';

            echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . htmlspecialchars($filename) . '</title>';
            echo '<style>
                @media print { 
                    body { margin: 0; padding: 0 !important; max-width: none !important; } 
                    .no-print { display: none !important; } 
                    ' . $pageCss . '
                }
                body { font-family: "Times New Roman", serif; padding: 20px; max-width: ' . $maxWidth . '; margin: 0 auto; background: #fff; }
            </style>';
            echo '<script>window.onload = function() { window.print(); }</script>';
            echo '</head><body>';
            echo '<div class="no-print" style="background:#FFF3CD;border:1px solid #FFC107;padding:12px;margin-bottom:20px;border-radius:6px;text-align:center;font-family:sans-serif;font-size:14px;">';
            echo '⚠️ Library Dompdf belum terinstal. Gunakan <strong>Ctrl+P</strong> atau tombol Print browser untuk mencetak/mengekspor ke PDF.';
            echo '</div>';
            echo $html;
            echo '</body></html>';
            exit;
        }
    }

    // ==========================================
    // NEW REPORTS ADDED FOR 10 DISTINCT REPORTS
    // ==========================================

    public function generateLaporanNilaiMentah($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataMatriksAwal($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN LAPANGAN');
        
        $html .= '<table class="data"><thead><tr><th style="vertical-align:middle; width:30px;">No</th><th style="vertical-align:middle; width:20%;">Nama Kepala Keluarga</th>';
        foreach ($data['kriteria'] as $k) {
            $html .= '<th class="center" style="font-size:9pt;">' . htmlspecialchars($k['nama']) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        
        $no = 1;
        foreach ($data['alternatif'] as $alt) {
            $html .= '<tr><td class="center">'.$no++.'</td><td>'.htmlspecialchars($alt['nama_kk']).'</td>';
            foreach ($data['kriteria'] as $k) {
                $cell = $data['matriks'][$alt['id']][$k['id']] ?? null;
                $val = $cell ? ($cell['raw_data'] ?: $cell['nilai']) : '-';
                if ($k['tipe_input'] == 'rupiah' && is_numeric($val)) {
                    $val = 'Rp ' . number_format((float)$val, 0, ',', '.');
                }
                $html .= '<td class="center">' . htmlspecialchars($val) . '</td>';
            }
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanMatriksKonversi($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataMatriksAwal($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN HASIL KONVERSI NILAI (MATRIKS KEPUTUSAN)');
        
        $html .= '<table class="data"><thead><tr><th rowspan="2" style="vertical-align:middle;">No</th><th rowspan="2" style="vertical-align:middle; width:20%;">Nama Kepala Keluarga</th>';
        foreach ($data['kriteria'] as $k) {
            $html .= '<th class="center">' . htmlspecialchars($k['kode']) . '</th>';
        }
        $html .= '</tr><tr>';
        foreach ($data['kriteria'] as $k) {
            $html .= '<th class="center" style="font-size:8pt; font-weight:normal; color:#555;">' . htmlspecialchars($k['nama']) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        
        $no = 1;
        foreach ($data['alternatif'] as $alt) {
            $html .= '<tr><td class="center">'.$no++.'</td><td>'.htmlspecialchars($alt['nama_kk']).'</td>';
            foreach ($data['kriteria'] as $k) {
                $cell = $data['matriks'][$alt['id']][$k['id']] ?? null;
                $html .= '<td class="center">' . ($cell ? $cell['nilai'] : '-') . '</td>';
            }
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanNormalisasi($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        
        // Use SAW normalisasi logic to fetch data
        $kriteria = $this->db->query("SELECT id, kode, nama, tipe FROM kriteria WHERE periode_id = ? AND status = 'aktif' ORDER BY ranking ASC", [$periodeId])->fetchAll();
        $alternatif = $this->db->query("SELECT id, nama_kk FROM alternatif WHERE periode_id = ? ORDER BY nama_kk ASC", [$periodeId])->fetchAll();
        
        $matriks = [];
        $minMax = [];
        foreach ($kriteria as $k) {
            $minMax[$k['id']] = ['min' => 999999, 'max' => -999999];
        }
        
        $nilaiRows = $this->db->query("SELECT n.alternatif_id, n.kriteria_id, n.nilai FROM nilai_alternatif n JOIN alternatif a ON n.alternatif_id = a.id WHERE a.periode_id = ?", [$periodeId])->fetchAll();
        foreach ($nilaiRows as $row) {
            $matriks[$row['alternatif_id']][$row['kriteria_id']] = $row['nilai'];
            if ($row['nilai'] < $minMax[$row['kriteria_id']]['min']) $minMax[$row['kriteria_id']]['min'] = $row['nilai'];
            if ($row['nilai'] > $minMax[$row['kriteria_id']]['max']) $minMax[$row['kriteria_id']]['max'] = $row['nilai'];
        }

        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN NORMALISASI MATRIKS ALGORITMA (SAW)');
        
        $html .= '<table class="data"><thead><tr><th>No</th><th>Nama Kepala Keluarga</th>';
        foreach ($kriteria as $k) {
            $html .= '<th class="center">' . htmlspecialchars($k['kode']) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        
        $no = 1;
        foreach ($alternatif as $alt) {
            $html .= '<tr><td class="center">'.$no++.'</td><td>'.htmlspecialchars($alt['nama_kk']).'</td>';
            foreach ($kriteria as $k) {
                $val = $matriks[$alt['id']][$k['id']] ?? 0;
                $norm = 0;
                if ($val > 0) {
                    if ($k['tipe'] == 'benefit' && $minMax[$k['id']]['max'] > 0) {
                        $norm = $val / $minMax[$k['id']]['max'];
                    } elseif ($k['tipe'] == 'cost') {
                        $norm = $minMax[$k['id']]['min'] / $val;
                    }
                }
                $html .= '<td class="center">' . number_format($norm, 3) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanHasilAkhir($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataLaporanVIKOR($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN HASIL AKHIR & PERINGKAT (VIKOR)');
        
        $html .= '<table class="data"><thead>
                    <tr>
                        <th width="5%">Peringkat</th>
                        <th width="25%">Nama Kepala Keluarga</th>
                        <th width="15%">NIK</th>
                        <th width="15%">Nilai S (Utility)</th>
                        <th width="15%">Nilai R (Regret)</th>
                        <th width="15%">Nilai Q (VIKOR)</th>
                        <th width="10%">Status</th>
                    </tr>
                  </thead><tbody>';
        
        foreach ($data['hasil'] as $h) {
            $status = $h['is_kompromi'] ? '<span style="color:green; font-weight:bold;">Direkomendasikan</span>' : '-';
            $html .= '<tr>
                        <td class="center" style="font-weight:bold; font-size:12pt;">'.$h['ranking'].'</td>
                        <td>'.htmlspecialchars($h['nama_kk']).'</td>
                        <td class="center">'.htmlspecialchars($h['nik']).'</td>
                        <td class="center">'.number_format($h['nilai_s'], 4).'</td>
                        <td class="center">'.number_format($h['nilai_r'], 4).'</td>
                        <td class="center" style="font-weight:bold;">'.number_format($h['nilai_q'], 4).'</td>
                        <td class="center">'.$status.'</td>
                      </tr>';
        }
        
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanRekapWilayah($periodeId) {
        return $this->generateLaporanDemografiDesa($periodeId);
    }

    public function generateLaporanHasilAkhirBorda($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN HASIL AKHIR INTEGRASI (BORDA SAW & VIKOR)');
        
        $data = $this->db->query(
            "SELECT ha.*, a.nama_kk, a.nik 
             FROM hasil_akhir ha
             JOIN alternatif a ON ha.alternatif_id = a.id
             WHERE ha.periode_id = ?
             ORDER BY ha.ranking ASC",
            [$periodeId]
        )->fetchAll();

        if (empty($data)) {
            $html .= '<p style="text-align:center;">Data Integrasi Borda belum tersedia. Silakan lakukan integrasi di menu Perbandingan.</p>';
            return $html . $this->endBaseHtml($periodeInfo);
        }

        $totalAlt = $this->db->query("SELECT COUNT(*) as count FROM alternatif WHERE periode_id = ?", [$periodeId])->fetch()['count'];

        // Get SAW ranks
        $sawRanks = [];
        $sawRaw = $this->db->query("SELECT alternatif_id, ranking FROM hasil_saw WHERE periode_id = ?", [$periodeId])->fetchAll();
        foreach($sawRaw as $s) {
            $sawRanks[$s['alternatif_id']] = $s['ranking'];
        }

        // Get VIKOR ranks
        $vikorRanks = [];
        $vikorRaw = $this->db->query("SELECT alternatif_id, ranking FROM hasil_vikor WHERE periode_id = ?", [$periodeId])->fetchAll();
        foreach($vikorRaw as $v) {
            $vikorRanks[$v['alternatif_id']] = $v['ranking'];
        }

        $html .= '<table class="data"><thead>
                    <tr>
                        <th width="10%">Peringkat Final</th>
                        <th width="30%">Nama Kepala Keluarga</th>
                        <th width="20%">NIK</th>
                        <th width="15%">Poin SAW</th>
                        <th width="15%">Poin VIKOR</th>
                        <th width="10%">Total Borda</th>
                    </tr>
                  </thead><tbody>';
        
        foreach ($data as $h) {
            $rankSAW = $sawRanks[$h['alternatif_id']] ?? $totalAlt;
            $rankVIKOR = $vikorRanks[$h['alternatif_id']] ?? $totalAlt;
            
            $poinSAW = $totalAlt - $rankSAW;
            $poinVIKOR = $totalAlt - $rankVIKOR;
            
            $html .= '<tr>
                        <td class="center" style="font-weight:bold; font-size:12pt; background:#F0FDF4; color:#065F46;">'.$h['ranking'].'</td>
                        <td>'.htmlspecialchars($h['nama_kk']).'</td>
                        <td class="center">'.htmlspecialchars($h['nik']).'</td>
                        <td class="center">'.$poinSAW.' <br><small style="color:#666;">(Rank: '.$rankSAW.')</small></td>
                        <td class="center">'.$poinVIKOR.' <br><small style="color:#666;">(Rank: '.$rankVIKOR.')</small></td>
                        <td class="center" style="font-weight:bold;">'.$h['skor_borda'].'</td>
                      </tr>';
        }
        
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanGrafik($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN STATISTIK & GRAFIK EVALUASI');

        // Fetch data for Chart 1: Kelayakan
        $stats = $this->getDataStatistikKelayakan($periodeId);
        $total = $stats['total'] ?? 0;
        $disetujui = $stats['disetujui'] ?? 0;
        $ditolak = $stats['ditolak'] ?? 0;
        $survei = $stats['survei_ulang'] ?? 0;
        $menunggu = $total - $disetujui - $ditolak - $survei;

        // Fetch data for Chart 2: Evaluasi (SAW vs VIKOR)
        $evalData = $this->getDataLaporanEvaluasi($periodeId);
        
        $sawExact = 0; $sawTop = 0;
        $vikorExact = 0; $vikorTop = 0;
        foreach($evalData as $e) {
            if ($e['metode'] === 'SAW') {
                $sawExact = (float)$e['exact_match_pct'];
                $sawTop = (float)$e['top_n_match_pct'];
            } else if ($e['metode'] === 'VIKOR') {
                $vikorExact = (float)$e['exact_match_pct'];
                $vikorTop = (float)$e['top_n_match_pct'];
            }
        }

        $html .= '<style>
            .chart-container { width: 45%; display: inline-block; text-align: center; margin: 2%; }
            .charts-wrapper { text-align: center; margin-top: 30px; margin-bottom: 30px; }
            canvas { max-width: 100%; height: auto !important; }
        </style>';
        
        $html .= '<div class="charts-wrapper">';
        
        // Canvas for Pie Chart
        $html .= '<div class="chart-container">
                    <h4 style="margin-bottom: 15px;">Distribusi Status Kelayakan Calon Penerima</h4>
                    <canvas id="kelayakanChart" width="400" height="400"></canvas>
                  </div>';
        
        // Canvas for Bar Chart
        $html .= '<div class="chart-container">
                    <h4 style="margin-bottom: 15px;">Akurasi Ranking (SAW vs VIKOR) terhadap Ground Truth</h4>
                    <canvas id="akurasiChart" width="400" height="400"></canvas>
                  </div>';
        
        $html .= '</div>';

        // Add Chart.js logic (will be rendered on browser)
        $html .= "
        <script>
            // Ensure Chart.js is loaded
            window.addEventListener('load', function() {
                var ctx1 = document.getElementById('kelayakanChart').getContext('2d');
                new Chart(ctx1, {
                    type: 'pie',
                    data: {
                        labels: ['Disetujui', 'Ditolak', 'Survei Ulang', 'Menunggu'],
                        datasets: [{
                            data: [{$disetujui}, {$ditolak}, {$survei}, {$menunggu}],
                            backgroundColor: ['#10B981', '#EF4444', '#F59E0B', '#9CA3AF']
                        }]
                    },
                    options: { responsive: false, animation: { duration: 0 } }
                });

                var ctx2 = document.getElementById('akurasiChart').getContext('2d');
                new Chart(ctx2, {
                    type: 'bar',
                    data: {
                        labels: ['Exact Match (%)', 'Top-N Match (%)'],
                        datasets: [
                            {
                                label: 'SAW',
                                data: [{$sawExact}, {$sawTop}],
                                backgroundColor: '#3B82F6'
                            },
                            {
                                label: 'VIKOR',
                                data: [{$vikorExact}, {$vikorTop}],
                                backgroundColor: '#8B5CF6'
                            }
                        ]
                    },
                    options: { 
                        responsive: false, 
                        animation: { duration: 0 },
                        scales: { yAxes: [{ ticks: { beginAtZero: true, max: 100 } }] }
                    }
                });
            });
        </script>";

        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanCalonPenerima($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->db->query("SELECT * FROM alternatif WHERE periode_id = ? ORDER BY nama_kk ASC", [$periodeId])->fetchAll();
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN DATA CALON PENERIMA BANTUAN');
        
        $html .= '<p>Total Calon Penerima: <strong>' . count($data) . '</strong> keluarga</p>';
        $html .= '<table class="data"><thead><tr><th style="width:5%;">No</th><th style="width:20%;">NIK</th><th style="width:25%;">Nama Kepala Keluarga</th><th style="width:15%;">Kecamatan</th><th style="width:15%;">Desa</th><th style="width:20%;">Alamat Lengkap</th></tr></thead><tbody>';
        $no = 1;
        foreach ($data as $d) {
            $html .= '<tr>
                        <td class="center">' . $no++ . '</td>
                        <td class="center">' . htmlspecialchars($d['nik']) . '</td>
                        <td>' . htmlspecialchars($d['nama_kk']) . '</td>
                        <td class="center">' . htmlspecialchars($d['wilayah'] ?? '-') . '</td>
                        <td class="center">' . htmlspecialchars($d['desa'] ?? '-') . '</td>
                        <td>' . htmlspecialchars($d['alamat']) . '</td>
                      </tr>';
        }
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanPenetapanKuota($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        
        $data = $this->db->query(
            "SELECT dm.*, a.nama_kk, a.nik, a.alamat, h.skor_borda
             FROM data_manual dm
             JOIN alternatif a ON dm.alternatif_id = a.id
             LEFT JOIN hasil_akhir h ON a.id = h.alternatif_id AND h.periode_id = a.periode_id
             WHERE dm.periode_id = ? AND dm.status_kuota = 1
             ORDER BY dm.ranking_manual ASC",
            [$periodeId]
        )->fetchAll();

        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN PENETAPAN KUOTA');
        
        $html .= '<p>Daftar berikut adalah usulan calon penerima bantuan yang <strong>MASUK KUOTA</strong> berdasarkan rekomendasi perankingan integrasi (Borda).</p>';
        $html .= '<p>Total Usulan Kuota: <strong>' . count($data) . '</strong> keluarga</p>';
        
        $html .= '<table class="data"><thead>
                    <tr>
                        <th style="width:5%;">Rank</th>
                        <th style="width:20%;">NIK</th>
                        <th style="width:30%;">Nama Kepala Keluarga</th>
                        <th style="width:30%;">Alamat</th>
                        <th style="width:15%;">Skor Borda</th>
                    </tr>
                  </thead><tbody>';
        
        foreach ($data as $d) {
            $html .= '<tr>
                        <td class="center" style="font-weight:bold; background:#FFFBEB;">' . $d['ranking_manual'] . '</td>
                        <td class="center">' . htmlspecialchars($d['nik']) . '</td>
                        <td>' . htmlspecialchars($d['nama_kk']) . '</td>
                        <td>' . htmlspecialchars($d['alamat']) . '</td>
                        <td class="center" style="font-weight:bold;">' . ($d['skor_borda'] ?? '-') . '</td>
                      </tr>';
        }
        $html .= '</tbody></table>';
        return $html . $this->endBaseHtml($periodeInfo);
    }

    private function getTandaTanganPetugas($periodeInfo) {
        $pimpinan = $this->db->query("SELECT nama_lengkap, nip, jabatan FROM users WHERE role = 'pimpinan' LIMIT 1")->fetch();
        $jabatan = !empty($pimpinan['jabatan']) ? $pimpinan['jabatan'] : 'Kepala Dinas Sosial';
        $nama = !empty($pimpinan['nama_lengkap']) ? $pimpinan['nama_lengkap'] : '...................................';
        $nip = !empty($pimpinan['nip']) ? $pimpinan['nip'] : '....................................';

        $petugasNama = $_SESSION['nama_lengkap'] ?? '...................................';
        
        $userId = $_SESSION['user_id'] ?? null;
        $petugasNip = '....................................';
        if ($userId) {
            $petugasData = $this->db->query("SELECT nip FROM users WHERE id = ?", [$userId])->fetch();
            if ($petugasData && !empty($petugasData['nip'])) {
                $petugasNip = $petugasData['nip'];
            }
        }
        
        $bulanNama = $this->namaBulan($periodeInfo['bulan'] ?? date('n'));
        $html = '<div class="ttd-section">';
        $html .= '<table class="ttd-table" style="width: 100%;"><tr>';
        $html .= '<td width="50%" style="text-align:center;">';
        $html .= 'Mengetahui,<br>';
        $html .= '<strong>Petugas Lapangan</strong><br>';
        $html .= '<div class="ttd-space" style="height: 80px;"></div>';
        $html .= '<strong><u>' . htmlspecialchars($petugasNama) . '</u></strong><br>';
        $html .= 'NIP. ' . htmlspecialchars($petugasNip) . '<br>';
        $html .= '</td>';
        $html .= '<td width="50%">';
        $html .= 'Kandangan, ' . date('d') . ' ' . $bulanNama . ' ' . date('Y') . '<br>';
        $html .= '<strong>' . htmlspecialchars($jabatan) . '</strong><br>';
        if (stripos($jabatan, 'Kab.') === false && stripos($jabatan, 'Kabupaten') === false) {
            $html .= '<strong>Kab. Hulu Sungai Selatan</strong>';
        }
        $html .= '<div class="ttd-space" style="height: 80px;"></div>';
        $html .= '<strong><u>' . htmlspecialchars($nama) . '</u></strong><br>';
        $html .= 'NIP. ' . htmlspecialchars($nip);
        $html .= '</td>';
        $html .= '</tr></table>';
        $html .= '</div>';
        return $html;
    }

    public function generateLaporanCalonPetugas($periodeId, $wilayah) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $html = '<html><head><meta charset="UTF-8"></head><body>';
        $html .= $this->getKopSurat($periodeInfo);
        $html .= '<div class="judul-laporan">
                    <h3>DATA CALON PENERIMA BANTUAN PKH</h3>
                    <p>Wilayah Penugasan: ' . htmlspecialchars(strtoupper($wilayah)) . '<br>
                    Periode: ' . $this->namaBulan($periodeInfo['bulan'] ?? date('n')) . ' ' . ($periodeInfo['tahun'] ?? date('Y')) . '</p>
                  </div>';
        
        $calon = $this->db->query("
            SELECT id, nik, nama_kk, alamat, desa 
            FROM alternatif 
            WHERE periode_id = ? AND wilayah = ? 
            ORDER BY nama_kk ASC", [$periodeId, $wilayah])->fetchAll();
            
        $kriteria = $this->db->query("SELECT id, kode, nama, tipe_input FROM kriteria WHERE periode_id = ? AND status = 'aktif' ORDER BY ranking ASC", [$periodeId])->fetchAll();
        
        $nilaiRows = $this->db->query(
            "SELECT n.alternatif_id, n.kriteria_id, n.nilai, n.raw_data 
             FROM nilai_alternatif n
             JOIN alternatif a ON n.alternatif_id = a.id
             WHERE a.periode_id = ? AND a.wilayah = ?", [$periodeId, $wilayah]
        )->fetchAll();

        $matriks = [];
        foreach ($nilaiRows as $r) {
            $matriks[$r['alternatif_id']][$r['kriteria_id']] = [
                'nilai' => $r['nilai'],
                'raw_data' => $r['raw_data']
            ];
        }
            
        $html .= '<style>
                    table.data th, table.data td { padding: 4px 5px; font-size: 8pt; word-wrap: break-word; }
                  </style>
                  <table class="data">
                    <thead>
                        <tr>
                            <th rowspan="2" style="vertical-align:middle; width:3%;">No</th>
                            <th rowspan="2" style="vertical-align:middle; width:12%;">NIK</th>
                            <th rowspan="2" style="vertical-align:middle; width:15%;">Nama Kepala Keluarga</th>
                            <th rowspan="2" style="vertical-align:middle; width:10%;">Desa</th>
                            <th colspan="'.count($kriteria).'" class="center">Data Penilaian (Input Mentah)</th>
                        </tr>
                        <tr>';
        foreach ($kriteria as $k) {
            $html .= '<th class="center" style="font-size:7pt; font-weight:normal;">' . htmlspecialchars($k['nama']) . '</th>';
        }
        $html .= '</tr>
                    </thead>
                    <tbody>';
        
        if(count($calon) > 0) {
            foreach ($calon as $i => $row) {
                $html .= '<tr>
                            <td class="center">' . ($i + 1) . '</td>
                            <td class="center">' . htmlspecialchars($row['nik']) . '</td>
                            <td>' . htmlspecialchars($row['nama_kk']) . '</td>
                            <td class="center">' . htmlspecialchars($row['desa'] ?? '-') . '</td>';
                
                foreach ($kriteria as $k) {
                    $cell = $matriks[$row['id']][$k['id']] ?? null;
                    $val = $cell ? ($cell['raw_data'] ?: $cell['nilai']) : '-';
                    $valDisplay = htmlspecialchars($val);
                    if ($k['tipe_input'] == 'rupiah' && $val !== '-') {
                        $clean = str_replace(['Rp', 'rp', ' ', '.', ','], '', (string)$val);
                        if (is_numeric($clean)) {
                            $valDisplay = '<span style="white-space: nowrap;">Rp ' . number_format((float)$clean, 0, ',', '.') . '</span>';
                        }
                    }
                    $html .= '<td class="center" style="font-size:9pt;">' . $valDisplay . '</td>';
                }
                $html .= '</tr>';
            }
        } else {
            $html .= '<tr><td colspan="'.(4 + count($kriteria)).'" class="center">Tidak ada data di wilayah ini.</td></tr>';
        }
        $html .= '</tbody></table>';
        
        $html .= $this->getTandaTanganPetugas($periodeInfo);
        $html .= $this->getFooterInfo();
        
        $html .= '</body></html>';
        return $html;
    }
}
