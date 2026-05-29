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
             FROM kriteria WHERE status = 'aktif' ORDER BY ranking ASC"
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
             FROM kriteria WHERE status = 'aktif' ORDER BY ranking ASC"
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
        $kriteria = $this->db->query("SELECT id, kode, nama FROM kriteria WHERE status = 'aktif' ORDER BY ranking ASC")->fetchAll();
        $nilaiRows = $this->db->query(
            "SELECT n.alternatif_id, n.kriteria_id, n.nilai 
             FROM nilai_alternatif n
             JOIN alternatif a ON n.alternatif_id = a.id
             WHERE a.periode_id = ?", [$periodeId]
        )->fetchAll();

        $matriks = [];
        foreach ($nilaiRows as $r) {
            $matriks[$r['alternatif_id']][$r['kriteria_id']] = $r['nilai'];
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
            "SELECT a.nama_kk, a.nik, a.alamat, dm.ranking_manual, dm.status_penerima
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
    // HTML GENERATORS
    // ==========================================

    private function getKopSurat($periodeInfo) {
        return '
        <style>
            body { font-family: "Times New Roman", serif; font-size: 12pt; color: #222; line-height: 1.5; }
            .kop-surat { text-align: center; border-bottom: 3px double #333; padding-bottom: 10px; margin-bottom: 20px; }
            .kop-surat h2 { margin: 0; font-size: 16pt; text-transform: uppercase; letter-spacing: 1px; }
            .kop-surat h3 { margin: 0; font-size: 13pt; text-transform: uppercase; font-weight: 600; }
            .kop-surat p { margin: 2px 0; font-size: 10pt; color: #555; }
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
        <div class="kop-surat">
            <h2>Pemerintah Kabupaten Hulu Sungai Selatan</h2>
            <h3>Dinas Sosial</h3>
            <p>Jl. Brigjen H. Hasan Basry No. 5 Kandangan, Kalimantan Selatan</p>
            <p>Telp. (0517) 21059 | Email: dinsos@hulusungaiselatan.go.id</p>
        </div>';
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
        $data = $this->getDataLaporanSAW($periodeId);
        
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN HASIL PERHITUNGAN METODE SAW');

        $html .= '<p><strong>A. Bobot Kriteria (Metode ROC)</strong></p>';
        $html .= '<table class="data"><thead><tr><th>No</th><th>Kode</th><th>Kriteria</th><th>Tipe</th><th>Ranking</th><th>Bobot (W)</th></tr></thead><tbody>';
        $no = 1;
        foreach ($data['kriteria'] as $k) {
            $html .= '<tr><td class="center">' . $no++ . '</td><td class="center">' . htmlspecialchars($k['kode']) . '</td><td>' . htmlspecialchars($k['nama']) . '</td><td class="center">' . ucfirst($k['tipe']) . '</td><td class="center">' . $k['rank_roc'] . '</td><td class="center">' . number_format($k['bobot'], 6) . '</td></tr>';
        }
        $html .= '</tbody></table>';

        $html .= '<p><strong>B. Hasil Perangkingan SAW</strong></p>';
        $html .= '<table class="data"><thead><tr><th>Ranking</th><th>NIK</th><th>Nama Kepala Keluarga</th><th>Alamat</th><th>Nilai Preferensi (V)</th></tr></thead><tbody>';
        foreach ($data['hasil'] as $h) {
            $highlight = $h['ranking'] <= 3 ? ' class="highlight"' : '';
            $html .= '<tr' . $highlight . '><td class="center"><strong>' . $h['ranking'] . '</strong></td><td class="center">' . htmlspecialchars($h['nik']) . '</td><td>' . htmlspecialchars($h['nama_kk']) . '</td><td>' . htmlspecialchars($h['alamat']) . '</td><td class="center">' . number_format($h['nilai_preferensi'], 6) . '</td></tr>';
        }
        $html .= '</tbody></table>';

        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanVIKOR($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataLaporanVIKOR($periodeId);
        
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN HASIL PERHITUNGAN METODE VIKOR');

        $html .= '<table class="data"><thead><tr><th>Ranking</th><th>NIK</th><th>Nama Kepala Keluarga</th><th>S</th><th>R</th><th>Q (Indeks)</th><th>Kompromi</th></tr></thead><tbody>';
        foreach ($data['hasil'] as $h) {
            $highlight = $h['ranking'] <= 3 ? ' class="highlight"' : '';
            $html .= '<tr' . $highlight . '><td class="center"><strong>' . $h['ranking'] . '</strong></td><td class="center">' . htmlspecialchars($h['nik']) . '</td><td>' . htmlspecialchars($h['nama_kk']) . '</td><td class="center">' . number_format($h['nilai_s'], 5) . '</td><td class="center">' . number_format($h['nilai_r'], 5) . '</td><td class="center">' . number_format($h['nilai_q'], 5) . '</td><td class="center">' . ($h['is_kompromi'] ? '✓' : '-') . '</td></tr>';
        }
        $html .= '</tbody></table>';

        return $html . $this->endBaseHtml($periodeInfo);
    }

    public function generateLaporanEvaluasi($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $evaluasi = $this->getDataLaporanEvaluasi($periodeId);
        
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN EVALUASI AKURASI SISTEM');

        if (empty($evaluasi)) {
            $html .= '<p style="text-align:center; color: #888;">Belum ada data evaluasi untuk periode ini.</p>';
        } else {
            $html .= '<table class="data"><thead><tr><th>Metode SPK</th><th>Exact Match (%)</th><th>Top-N Match (%)</th><th>Spearman Correlation (ρ)</th><th>Tanggal Kalkulasi</th></tr></thead><tbody>';
            foreach ($evaluasi as $e) {
                $html .= '<tr><td class="center"><strong>' . $e['metode'] . '</strong></td><td class="center">' . number_format($e['exact_match_pct'], 2) . '%</td><td class="center">' . number_format($e['top_n_match_pct'], 2) . '%</td><td class="center">' . number_format($e['spearman_correlation'], 4) . '</td><td class="center">' . date('d/m/Y H:i', strtotime($e['calculated_at'])) . '</td></tr>';
            }
            $html .= '</tbody></table>';

            $html .= '<p style="margin-top: 15px;"><strong>Keterangan:</strong></p>';
            $html .= '<ul style="font-size: 10pt;">';
            $html .= '<li><strong>Exact Match</strong>: Persentase alternatif yang mendapat peringkat identik antara sistem dan keputusan manual.</li>';
            $html .= '<li><strong>Top-N Match</strong>: Persentase kelompok layak (top-N) dari sistem yang sama dengan kelompok layak manual.</li>';
            $html .= '<li><strong>Spearman Correlation</strong>: Korelasi urutan ranking (ρ = 1 berarti urutan identik sempurna, ρ = 0 tidak berkorelasi).</li>';
            $html .= '</ul>';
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
        $html .= '<li>Proses seleksi menggunakan <strong>Sistem Pendukung Keputusan (SPK)</strong> dengan metode <strong>Simple Additive Weighting (SAW)</strong> dan <strong>VIKOR</strong> serta pembobotan kriteria menggunakan metode <strong>Rank Order Centroid (ROC)</strong>.</li>';
        $html .= '<li>Total calon penerima yang dievaluasi: <strong>' . $data['stats']['total'] . '</strong> keluarga.</li>';
        $html .= '<li>Hasil verifikasi oleh Pimpinan:';
        $html .= '<ul>';
        $html .= '<li>Disetujui: <strong>' . ($data['stats']['disetujui'] ?? 0) . '</strong> keluarga</li>';
        $html .= '<li>Ditolak: <strong>' . ($data['stats']['ditolak'] ?? 0) . '</strong> keluarga</li>';
        $html .= '<li>Survei Ulang: <strong>' . ($data['stats']['survei_ulang'] ?? 0) . '</strong> keluarga</li>';
        $html .= '</ul></li>';
        $html .= '</ol>';

        if (!empty($data['disetujui'])) {
            $html .= '<p><strong>Daftar Penerima yang Disetujui:</strong></p>';
            $html .= '<table class="data"><thead><tr><th>No</th><th>NIK</th><th>Nama Kepala Keluarga</th><th>Alamat</th></tr></thead><tbody>';
            $no = 1;
            foreach ($data['disetujui'] as $d) {
                $html .= '<tr><td class="center">' . $no++ . '</td><td class="center">' . htmlspecialchars($d['nik']) . '</td><td>' . htmlspecialchars($d['nama_kk']) . '</td><td>' . htmlspecialchars($d['alamat']) . '</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        $html .= '<p style="margin-top: 15px;">Demikian berita acara ini dibuat untuk dipergunakan sebagaimana mestinya.</p>';

        return $html . $this->endBaseHtml($periodeInfo);
    }
    
    // NEW REPORTS HTML GENERATORS
    
    public function generateLaporanCalonDitolak($periodeId) {
        $periodeInfo = $this->getPeriodeInfo($periodeId);
        $data = $this->getDataCalonDitolak($periodeId);
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN CALON PENERIMA DITOLAK');
        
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
        $html = $this->getBaseHtml($periodeInfo, 'LAPORAN MATRIKS KEPUTUSAN AWAL');
        
        $html .= '<table class="data"><thead><tr><th>No</th><th>Nama Kepala Keluarga</th>';
        foreach ($data['kriteria'] as $k) {
            $html .= '<th title="'.htmlspecialchars($k['nama']).'">' . htmlspecialchars($k['kode']) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        
        $no = 1;
        foreach ($data['alternatif'] as $a) {
            $html .= '<tr><td class="center">' . $no++ . '</td><td>' . htmlspecialchars($a['nama_kk']) . '</td>';
            foreach ($data['kriteria'] as $k) {
                $val = $data['matriks'][$a['id']][$k['id']] ?? 0;
                $html .= '<td class="center">' . $val . '</td>';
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
        
        $html .= '<table class="data"><thead><tr><th>Ranking Manual</th><th>NIK</th><th>Nama Kepala Keluarga</th><th>Status Penerima</th></tr></thead><tbody>';
        foreach ($data as $d) {
            $st = $d['status_penerima'] == 'layak' ? 'Layak Menerima' : 'Tidak Layak';
            $html .= '<tr><td class="center"><strong>' . $d['ranking_manual'] . '</strong></td><td class="center">' . htmlspecialchars($d['nik']) . '</td><td>' . htmlspecialchars($d['nama_kk']) . '</td><td class="center">' . $st . '</td></tr>';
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
    private function getTandaTangan($periodeInfo) {
        $bulanNama = $this->namaBulan($periodeInfo['bulan'] ?? date('n'));
        $html = '<div class="ttd-section">';
        $html .= '<table class="ttd-table"><tr>';
        $html .= '<td width="50%"></td>';
        $html .= '<td width="50%">';
        $html .= 'Kandangan, ' . date('d') . ' ' . $bulanNama . ' ' . date('Y') . '<br>';
        $html .= '<strong>Kepala Dinas Sosial</strong><br>';
        $html .= '<strong>Kab. Hulu Sungai Selatan</strong>';
        $html .= '<div class="ttd-space"></div>';
        $html .= '<strong><u>...................................</u></strong><br>';
        $html .= 'NIP. ....................................';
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
            echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . htmlspecialchars($filename) . '</title>';
            echo '<style>
                @media print { body { margin: 0; } .no-print { display: none !important; } }
                body { font-family: "Times New Roman", serif; padding: 20px; max-width: 800px; margin: 0 auto; }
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
}
