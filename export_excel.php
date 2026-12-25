<?php
require_once __DIR__ . '/auth.php';
requireAuthPage($pdo);

if (!class_exists('ZipArchive')) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Ekstensi PHP ZipArchive tidak aktif. Aktifkan extension=zip di php.ini XAMPP.';
    exit;
}

date_default_timezone_set('Asia/Jakarta');

function namaBulanIndo($bulanAngka) {
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return $bulan[(int)$bulanAngka] ?? '';
}

function formatTanggalIndo($timestamp) {
    return date('j', $timestamp) . ' ' . namaBulanIndo(date('n', $timestamp)) . ' ' . date('Y', $timestamp);
}

/**
 * Helper pembangun file .xlsx (OpenXML) murni PHP tanpa library eksternal.
 */
class SimpleXlsxBuilder {
    private $sheets = [];

    public function addSheet($name, $rows, $colWidths = []) {
        $cleanName = preg_replace('/[\\\\\/\?\*\[\]\:]/', '', $name);
        $cleanName = mb_substr(trim($cleanName), 0, 31, 'UTF-8');
        $this->sheets[] = [
            'name' => $cleanName ?: ('Sheet' . (count($this->sheets) + 1)),
            'rows' => $rows,
            'widths' => $colWidths
        ];
    }

    private function escXml($str) {
        $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$str);
        return htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function colLetter($index) {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - 1, 26);
        }
        return $letter;
    }

    private function buildSheetXml($sheet) {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        if (!empty($sheet['widths'])) {
            $xml .= '<cols>';
            foreach ($sheet['widths'] as $idx => $width) {
                $colNum = $idx + 1;
                $w = number_format((float)$width, 2, '.', '');
                $xml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        foreach ($sheet['rows'] as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $heightAttr = '';
            if (isset($row['_height'])) {
                $heightAttr = ' ht="' . (float)$row['_height'] . '" customHeight="1"';
                $cells = $row['cells'] ?? [];
            } else {
                $cells = $row;
            }

            if (empty($cells)) {
                $xml .= '<row r="' . $rowNum . '"' . $heightAttr . '/>';
                continue;
            }

            $xml .= '<row r="' . $rowNum . '"' . $heightAttr . '>';
            foreach ($cells as $cIdx => $cell) {
                $colRef = $this->colLetter($cIdx + 1) . $rowNum;
                $style = 0;
                $type = 's';
                $val = $cell;

                if (is_array($cell)) {
                    $val = $cell['v'] ?? '';
                    $style = (int)($cell['s'] ?? 0);
                    $type = $cell['t'] ?? (is_numeric($val) && !is_string($val) ? 'n' : 's');
                } else {
                    if (is_int($val) || is_float($val)) {
                        $type = 'n';
                    }
                }

                if ($val === '' || $val === null) {
                    $xml .= '<c r="' . $colRef . '" s="' . $style . '"/>';
                } elseif ($type === 'n') {
                    $numVal = is_numeric($val) ? (float)$val : 0;
                    $xml .= '<c r="' . $colRef . '" s="' . $style . '"><v>' . $numVal . '</v></c>';
                } else {
                    $xml .= '<c r="' . $colRef . '" s="' . $style . '" t="inlineStr"><is><t>' . $this->escXml($val) . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData></worksheet>';
        return $xml;
    }

    private function buildStylesXml() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <numFmts count="1">
    <numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0;&quot;-Rp &quot;#,##0;&quot;Rp &quot;0"/>
  </numFmts>
  <fonts count="9">
    <font><sz val="11"/><color rgb="FF111827"/><name val="Calibri"/></font>
    <font><b/><sz val="14"/><color rgb="FF15803D"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><color rgb="FF15803D"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><color rgb="FFDC2626"/><name val="Calibri"/></font>
    <font><i/><sz val="10"/><color rgb="FF6B7280"/><name val="Calibri"/></font>
    <font><sz val="11"/><color rgb="FF15803D"/><name val="Calibri"/></font>
    <font><sz val="11"/><color rgb="FFDC2626"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><color rgb="FF111827"/><name val="Calibri"/></font>
  </fonts>
  <fills count="8">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF15803D"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFB91C1C"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF3F4F6"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFD1D5DB"/></left>
      <right style="thin"><color rgb="FFD1D5DB"/></right>
      <top style="thin"><color rgb="FFD1D5DB"/></top>
      <bottom style="thin"><color rgb="FFD1D5DB"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="21">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
    <xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>
    <xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
    <xf numFmtId="164" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>
    <xf numFmtId="164" fontId="4" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>
    <xf numFmtId="0" fontId="5" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="center"/></xf>
    <xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="center"/></xf>
    <xf numFmtId="10" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>
    <xf numFmtId="164" fontId="6" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>
    <xf numFmtId="164" fontId="7" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>
    <xf numFmtId="0" fontId="8" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="center"/></xf>
    <xf numFmtId="0" fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="center"/></xf>
    <xf numFmtId="0" fontId="8" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
    <xf numFmtId="164" fontId="8" fillId="7" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="right"/></xf>
  </cellXfs>
</styleSheet>';
    }

    public function buildToFile($filePath) {
        $zip = new ZipArchive();
        if ($zip->open($filePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new Exception('Gagal membuat file Excel sementara.');
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

        $workbookSheets = '';
        $workbookRels = '';

        foreach ($this->sheets as $i => $sheet) {
            $num = $i + 1;
            $rId = 'rId' . $num;
            $contentTypes .= '<Override PartName="/xl/worksheets/sheet' . $num . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheets .= '<sheet name="' . $this->escXml($sheet['name']) . '" sheetId="' . $num . '" r:id="' . $rId . '"/>';
            $workbookRels .= '<Relationship Id="' . $rId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $num . '.xml"/>';

            $zip->addFromString('xl/worksheets/sheet' . $num . '.xml', $this->buildSheetXml($sheet));
        }

        $styleRId = 'rId' . (count($this->sheets) + 1);
        $workbookRels .= '<Relationship Id="' . $styleRId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $contentTypes .= '</Types>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>' . $workbookSheets . '</sheets>
</workbook>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  ' . $workbookRels . '
</Relationships>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->close();
    }
}

try {
    $periode = $_GET['periode'] ?? 'bulan';
    $whereSql = '';
    $params = [];

    if ($periode === 'hari') {
        $labelPeriode = 'Hari Ini (' . formatTanggalIndo(time()) . ')';
        $fileSlug = 'hari-ini-' . date('Y-m-d');
        $whereSql = 'WHERE t.tanggal BETWEEN ? AND ?';
        $params = [date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59')];
    } elseif ($periode === 'minggu') {
        $tsDari = strtotime('monday this week');
        $dari = date('Y-m-d 00:00:00', $tsDari);
        $sampai = date('Y-m-d 23:59:59');
        $labelPeriode = 'Minggu Ini (' . formatTanggalIndo($tsDari) . ' s/d ' . formatTanggalIndo(time()) . ')';
        $fileSlug = 'minggu-ini-' . date('Y-m-d');
        $whereSql = 'WHERE t.tanggal BETWEEN ? AND ?';
        $params = [$dari, $sampai];
    } elseif ($periode === 'semua') {
        $labelPeriode = 'Semua Data';
        $fileSlug = 'semua-data-' . date('Y-m-d');
    } else {
        $periode = 'bulan';
        $labelPeriode = 'Bulan ' . namaBulanIndo(date('n')) . ' ' . date('Y');
        $fileSlug = 'bulan-' . date('Y-m');
        $whereSql = 'WHERE t.tanggal BETWEEN ? AND ?';
        $params = [date('Y-m-01 00:00:00'), date('Y-m-t 23:59:59')];
    }

    // 1. Ringkasan Laba Rugi & Arus Kas
    $stmtLap = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN t.tipe = 'pemasukan' THEN t.nominal ELSE 0 END), 0) AS total_masuk,
            COALESCE(SUM(CASE WHEN t.tipe = 'pengeluaran' THEN t.nominal ELSE 0 END), 0) AS total_keluar,
            COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'pendapatan' THEN t.nominal ELSE 0 END), 0) AS total_pendapatan,
            COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'hpp_kulakan' THEN t.nominal ELSE 0 END), 0) AS total_kulakan,
            COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'operasional' THEN t.nominal ELSE 0 END), 0) AS total_operasional,
            COALESCE(SUM(CASE WHEN k.kelompok_laba_rugi = 'penyusutan' THEN t.nominal ELSE 0 END), 0) AS total_buah_busuk
        FROM transaksi t
        JOIN kategori_keuangan k ON t.id_kategori = k.id_kategori
        $whereSql
    ");
    $stmtLap->execute($params);
    $lap = $stmtLap->fetch();

    $totalMasuk = (float)$lap['total_masuk'];
    $totalKeluar = (float)$lap['total_keluar'];
    $selisihKas = $totalMasuk - $totalKeluar;
    $labaBersih = (float)$lap['total_pendapatan']
        - ((float)$lap['total_kulakan'] + (float)$lap['total_operasional'] + (float)$lap['total_buah_busuk']);
    $isLaba = $labaBersih >= 0;

    // 2. Rincian Per Kategori (Pemasukan & Pengeluaran)
    $stmtKat = $pdo->prepare("
        SELECT k.nama_kategori, t.tipe, k.kelompok_laba_rugi,
               COUNT(*) AS jumlah_trx,
               COALESCE(SUM(t.nominal), 0) AS total_nominal
        FROM transaksi t
        JOIN kategori_keuangan k ON t.id_kategori = k.id_kategori
        $whereSql
        GROUP BY k.id_kategori, k.nama_kategori, t.tipe, k.kelompok_laba_rugi
        ORDER BY total_nominal DESC
    ");
    $stmtKat->execute($params);
    $perKategori = $stmtKat->fetchAll();

    $katMasuk = [];
    $katKeluar = [];
    foreach ($perKategori as $row) {
        if ($row['tipe'] === 'pemasukan') $katMasuk[] = $row;
        else $katKeluar[] = $row;
    }

    // 3. Rincian Per Metode Bayar (Tunai / Transfer / QRIS)
    $stmtMetode = $pdo->prepare("
        SELECT t.metode_bayar,
               COALESCE(SUM(CASE WHEN t.tipe = 'pemasukan' THEN t.nominal ELSE 0 END), 0) AS masuk,
               COALESCE(SUM(CASE WHEN t.tipe = 'pengeluaran' THEN t.nominal ELSE 0 END), 0) AS keluar
        FROM transaksi t
        $whereSql
        GROUP BY t.metode_bayar
        ORDER BY FIELD(t.metode_bayar, 'tunai', 'transfer', 'qris')
    ");
    $stmtMetode->execute($params);
    $perMetodeRaw = $stmtMetode->fetchAll();
    $metodeMap = [
        'tunai' => ['label' => 'Tunai (Laci Kasir)', 'masuk' => 0.0, 'keluar' => 0.0],
        'transfer' => ['label' => 'Transfer Bank', 'masuk' => 0.0, 'keluar' => 0.0],
        'qris' => ['label' => 'QRIS', 'masuk' => 0.0, 'keluar' => 0.0]
    ];
    foreach ($perMetodeRaw as $m) {
        $key = strtolower($m['metode_bayar']);
        if (!isset($metodeMap[$key])) {
            $metodeMap[$key] = ['label' => strtoupper($m['metode_bayar']), 'masuk' => 0.0, 'keluar' => 0.0];
        }
        $metodeMap[$key]['masuk'] = (float)$m['masuk'];
        $metodeMap[$key]['keluar'] = (float)$m['keluar'];
    }

    // 4. Semua Riwayat Transaksi (tanpa LIMIT)
    $stmtTrx = $pdo->prepare("
        SELECT t.tanggal, t.tipe, k.nama_kategori, t.metode_bayar, t.nominal, t.keterangan
        FROM transaksi t
        JOIN kategori_keuangan k ON t.id_kategori = k.id_kategori
        $whereSql
        ORDER BY t.tanggal DESC, t.id_transaksi DESC
    ");
    $stmtTrx->execute($params);
    $riwayat = $stmtTrx->fetchAll();

    $listMasuk = [];
    $listKeluar = [];
    foreach ($riwayat as $t) {
        if ($t['tipe'] === 'pemasukan') $listMasuk[] = $t;
        else $listKeluar[] = $t;
    }

    // 5. Semua Hutang & Piutang
    $hutangList = $pdo->query("
        SELECT hp.jenis, k.nama, k.no_hp, hp.tanggal_catat, hp.tanggal_jatuh_tempo,
               hp.total_nominal, hp.sisa_nominal, hp.status, hp.keterangan
        FROM hutang_piutang hp
        JOIN kontak k ON hp.id_kontak = k.id_kontak
        ORDER BY FIELD(hp.jenis, 'hutang_dagang', 'piutang_dagang', 'piutang_lainnya'),
                 FIELD(hp.status, 'belum_lunas', 'cicilan', 'lunas'),
                 hp.tanggal_jatuh_tempo ASC
    ")->fetchAll();

    $dicetak = date('d/m/Y H:i');
    $xlsx = new SimpleXlsxBuilder();

    // =========================================================================
    // SHEET 1: RINGKASAN KEUANGAN (DETAIL PER KATEGORI & CARA BAYAR)
    // =========================================================================
    $sheet1 = [
        ['_height' => 26, 'cells' => [['v' => 'LAPORAN KEUANGAN TOKO BUAH', 's' => 1]]],
        [['v' => 'Periode: ' . $labelPeriode . '   |   Dicetak: ' . $dicetak, 's' => 8]],
        [],
        // A. RINCIAN PEMASUKAN PER KATEGORI
        [['v' => 'A. RINCIAN UANG MASUK (PEMASUKAN APA SAJA)', 's' => 16]],
        [
            '_height' => 22,
            'cells' => [
                ['v' => 'Jenis / Kategori Pemasukan', 's' => 2],
                ['v' => 'Jumlah Catatan', 's' => 2],
                ['v' => 'Total Nominal (Rp)', 's' => 2],
                ['v' => 'Persentase', 's' => 2]
            ]
        ]
    ];

    if (empty($katMasuk)) {
        $sheet1[] = [
            ['v' => 'Belum ada uang masuk pada periode ini', 's' => 3],
            ['v' => 0, 't' => 'n', 's' => 9],
            ['v' => 0, 't' => 'n', 's' => 4],
            ['v' => 0, 't' => 'n', 's' => 13]
        ];
    } else {
        foreach ($katMasuk as $km) {
            $nom = (float)$km['total_nominal'];
            $porsi = $totalMasuk > 0 ? ($nom / $totalMasuk) : 0;
            $sheet1[] = [
                ['v' => $km['nama_kategori'], 's' => 3],
                ['v' => (int)$km['jumlah_trx'] . ' kali', 's' => 9],
                ['v' => $nom, 't' => 'n', 's' => 14],
                ['v' => $porsi, 't' => 'n', 's' => 13]
            ];
        }
    }
    $sheet1[] = [
        '_height' => 22,
        'cells' => [
            ['v' => 'TOTAL UANG MASUK', 's' => 5],
            ['v' => count($listMasuk) . ' kali', 's' => 17],
            ['v' => $totalMasuk, 't' => 'n', 's' => 6],
            ['v' => $totalMasuk > 0 ? '100%' : '0%', 's' => 17]
        ]
    ];

    // B. RINCIAN PENGELUARAN PER KATEGORI
    $sheet1[] = [];
    $sheet1[] = [['v' => 'B. RINCIAN UANG KELUAR (PENGELUARAN APA SAJA)', 's' => 16]];
    $sheet1[] = [
        '_height' => 22,
        'cells' => [
            ['v' => 'Jenis / Kategori Pengeluaran', 's' => 11],
            ['v' => 'Jumlah Catatan', 's' => 11],
            ['v' => 'Total Nominal (Rp)', 's' => 11],
            ['v' => 'Persentase', 's' => 11]
        ]
    ];

    if (empty($katKeluar)) {
        $sheet1[] = [
            ['v' => 'Belum ada uang keluar pada periode ini', 's' => 3],
            ['v' => 0, 't' => 'n', 's' => 9],
            ['v' => 0, 't' => 'n', 's' => 4],
            ['v' => 0, 't' => 'n', 's' => 13]
        ];
    } else {
        foreach ($katKeluar as $kk) {
            $nom = (float)$kk['total_nominal'];
            $porsi = $totalKeluar > 0 ? ($nom / $totalKeluar) : 0;
            $sheet1[] = [
                ['v' => $kk['nama_kategori'], 's' => 3],
                ['v' => (int)$kk['jumlah_trx'] . ' kali', 's' => 9],
                ['v' => $nom, 't' => 'n', 's' => 15],
                ['v' => $porsi, 't' => 'n', 's' => 13]
            ];
        }
    }
    $sheet1[] = [
        '_height' => 22,
        'cells' => [
            ['v' => 'TOTAL UANG KELUAR', 's' => 10],
            ['v' => count($listKeluar) . ' kali', 's' => 18],
            ['v' => $totalKeluar, 't' => 'n', 's' => 7],
            ['v' => $totalKeluar > 0 ? '100%' : '0%', 's' => 18]
        ]
    ];

    // C. HITUNGAN LABA / RUGI USAHA
    $sheet1[] = [];
    $sheet1[] = [['v' => 'C. PERHITUNGAN LABA / RUGI BERSIH USAHA', 's' => 16]];
    $sheet1[] = [
        '_height' => 22,
        'cells' => [
            ['v' => 'Komponen Laba / Rugi', 's' => 12],
            ['v' => 'Keterangan', 's' => 12],
            ['v' => 'Nominal (Rp)', 's' => 12],
            ['v' => 'Sifat', 's' => 12]
        ]
    ];
    $sheet1[] = [
        ['v' => 'Total Penjualan & Pendapatan', 's' => 3],
        ['v' => 'Penjualan tunai, QRIS/transfer, bayar piutang', 's' => 3],
        ['v' => (float)$lap['total_pendapatan'], 't' => 'n', 's' => 14],
        ['v' => 'Menambah (+)', 's' => 9]
    ];
    $sheet1[] = [
        ['v' => 'Belanja Kulakan Buah & Bayar Agen', 's' => 3],
        ['v' => 'Modal pembelian stok buah', 's' => 3],
        ['v' => (float)$lap['total_kulakan'], 't' => 'n', 's' => 15],
        ['v' => 'Mengurangi (-)', 's' => 9]
    ];
    $sheet1[] = [
        ['v' => 'Biaya Operasional', 's' => 3],
        ['v' => 'Plastik, listrik, dan pengeluaran harian lain', 's' => 3],
        ['v' => (float)$lap['total_operasional'], 't' => 'n', 's' => 15],
        ['v' => 'Mengurangi (-)', 's' => 9]
    ];
    $sheet1[] = [
        ['v' => 'Buah Busuk / Susut', 's' => 3],
        ['v' => 'Kerugian buah rusak / tidak terjual', 's' => 3],
        ['v' => (float)$lap['total_buah_busuk'], 't' => 'n', 's' => 15],
        ['v' => 'Mengurangi (-)', 's' => 9]
    ];
    $sheet1[] = [
        '_height' => 24,
        'cells' => [
            ['v' => $isLaba ? 'LABA BERSIH USAHA' : 'RUGI BERSIH USAHA', 's' => $isLaba ? 5 : 10],
            ['v' => 'Penjualan dikurangi semua biaya di atas', 's' => $isLaba ? 5 : 10],
            ['v' => $labaBersih, 't' => 'n', 's' => $isLaba ? 6 : 7],
            ['v' => $isLaba ? 'UNTUNG' : 'RUGI', 's' => $isLaba ? 17 : 18]
        ]
    ];

    // D. RINCIAN PER CARA BAYAR (CEK LACI KASIR VS REKENING)
    $sheet1[] = [];
    $sheet1[] = [['v' => 'D. RINGKASAN PER CARA BAYAR (COCOKKAN LACI KASIR & REKENING)', 's' => 16]];
    $sheet1[] = [
        '_height' => 22,
        'cells' => [
            ['v' => 'Cara Bayar', 's' => 12],
            ['v' => 'Uang Masuk (Rp)', 's' => 12],
            ['v' => 'Uang Keluar (Rp)', 's' => 12],
            ['v' => 'Selisih Bersih (Rp)', 's' => 12]
        ]
    ];
    foreach ($metodeMap as $m) {
        $sel = $m['masuk'] - $m['keluar'];
        $sheet1[] = [
            ['v' => $m['label'], 's' => 3],
            ['v' => $m['masuk'], 't' => 'n', 's' => 14],
            ['v' => $m['keluar'], 't' => 'n', 's' => 15],
            ['v' => $sel, 't' => 'n', 's' => $sel >= 0 ? 14 : 15]
        ];
    }
    $sheet1[] = [
        '_height' => 22,
        'cells' => [
            ['v' => 'TOTAL SEMUA CARA BAYAR', 's' => 19],
            ['v' => $totalMasuk, 't' => 'n', 's' => 6],
            ['v' => $totalKeluar, 't' => 'n', 's' => 7],
            ['v' => $selisihKas, 't' => 'n', 's' => $selisihKas >= 0 ? 6 : 7]
        ]
    ];

    $sheet1[] = [];
    $sheet1[] = [['v' => '*Catatan: Pengembalian kasbon pegawai masuk ke Total Uang Masuk, namun tidak dihitung sebagai Laba Usaha.', 's' => 8]];
    $sheet1[] = [['v' => '*Tips: Klik tab di bagian bawah layar Excel (Rincian Pemasukan, Rincian Pengeluaran, Semua Transaksi, Hutang & Piutang) untuk melihat daftar lengkap per catatan.', 's' => 8]];

    $xlsx->addSheet('Ringkasan Keuangan', $sheet1, [38, 42, 22, 20]);

    // =========================================================================
    // SHEET 2: RINCIAN PEMASUKAN (KHUSUS UANG MASUK)
    // =========================================================================
    $sheet2 = [
        ['_height' => 26, 'cells' => [['v' => 'RINCIAN UANG MASUK (PEMASUKAN)', 's' => 1]]],
        [['v' => 'Periode: ' . $labelPeriode . '   |   Total: ' . count($listMasuk) . ' catatan   |   Dicetak: ' . $dicetak, 's' => 8]],
        [],
        [
            '_height' => 22,
            'cells' => [
                ['v' => 'No', 's' => 2],
                ['v' => 'Tanggal', 's' => 2],
                ['v' => 'Jam', 's' => 2],
                ['v' => 'Kategori Pemasukan', 's' => 2],
                ['v' => 'Cara Bayar', 's' => 2],
                ['v' => 'Nominal Masuk (Rp)', 's' => 2],
                ['v' => 'Keterangan / Catatan', 's' => 2]
            ]
        ]
    ];

    $no = 1;
    foreach ($listMasuk as $t) {
        $ts = strtotime($t['tanggal']);
        $sheet2[] = [
            ['v' => $no++, 't' => 'n', 's' => 9],
            ['v' => $ts ? date('d/m/Y', $ts) : $t['tanggal'], 's' => 9],
            ['v' => $ts ? date('H:i', $ts) : '', 's' => 9],
            ['v' => $t['nama_kategori'], 's' => 3],
            ['v' => strtoupper($t['metode_bayar']), 's' => 9],
            ['v' => (float)$t['nominal'], 't' => 'n', 's' => 14],
            ['v' => $t['keterangan'] ?: '-', 's' => 3]
        ];
    }
    if (empty($listMasuk)) {
        $sheet2[] = [['v' => 'Belum ada catatan uang masuk pada periode ini.', 's' => 8]];
    } else {
        $sheet2[] = [];
        $sheet2[] = [
            '_height' => 22,
            'cells' => [
                ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0],
                ['v' => 'TOTAL UANG MASUK', 's' => 5], ['v' => count($listMasuk) . ' catatan', 's' => 17],
                ['v' => $totalMasuk, 't' => 'n', 's' => 6], ['v' => '', 's' => 0]
            ]
        ];
    }
    $xlsx->addSheet('Rincian Pemasukan', $sheet2, [6, 13, 8, 26, 14, 20, 40]);

    // =========================================================================
    // SHEET 3: RINCIAN PENGELUARAN (KHUSUS UANG KELUAR)
    // =========================================================================
    $sheet3 = [
        ['_height' => 26, 'cells' => [['v' => 'RINCIAN UANG KELUAR (PENGELUARAN)', 's' => 1]]],
        [['v' => 'Periode: ' . $labelPeriode . '   |   Total: ' . count($listKeluar) . ' catatan   |   Dicetak: ' . $dicetak, 's' => 8]],
        [],
        [
            '_height' => 22,
            'cells' => [
                ['v' => 'No', 's' => 11],
                ['v' => 'Tanggal', 's' => 11],
                ['v' => 'Jam', 's' => 11],
                ['v' => 'Kategori Pengeluaran', 's' => 11],
                ['v' => 'Cara Bayar', 's' => 11],
                ['v' => 'Nominal Keluar (Rp)', 's' => 11],
                ['v' => 'Keterangan / Catatan', 's' => 11]
            ]
        ]
    ];

    $no = 1;
    foreach ($listKeluar as $t) {
        $ts = strtotime($t['tanggal']);
        $sheet3[] = [
            ['v' => $no++, 't' => 'n', 's' => 9],
            ['v' => $ts ? date('d/m/Y', $ts) : $t['tanggal'], 's' => 9],
            ['v' => $ts ? date('H:i', $ts) : '', 's' => 9],
            ['v' => $t['nama_kategori'], 's' => 3],
            ['v' => strtoupper($t['metode_bayar']), 's' => 9],
            ['v' => (float)$t['nominal'], 't' => 'n', 's' => 15],
            ['v' => $t['keterangan'] ?: '-', 's' => 3]
        ];
    }
    if (empty($listKeluar)) {
        $sheet3[] = [['v' => 'Belum ada catatan uang keluar pada periode ini.', 's' => 8]];
    } else {
        $sheet3[] = [];
        $sheet3[] = [
            '_height' => 22,
            'cells' => [
                ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0],
                ['v' => 'TOTAL UANG KELUAR', 's' => 10], ['v' => count($listKeluar) . ' catatan', 's' => 18],
                ['v' => $totalKeluar, 't' => 'n', 's' => 7], ['v' => '', 's' => 0]
            ]
        ];
    }
    $xlsx->addSheet('Rincian Pengeluaran', $sheet3, [6, 13, 8, 26, 14, 20, 40]);

    // =========================================================================
    // SHEET 4: SEMUA TRANSAKSI (FORMAT BUKU KAS 2 KOLOM MASUK & KELUAR)
    // =========================================================================
    $sheet4 = [
        ['_height' => 26, 'cells' => [['v' => 'BUKU KAS LENGKAP (SEMUA TRANSAKSI)', 's' => 1]]],
        [['v' => 'Periode: ' . $labelPeriode . '   |   Total: ' . count($riwayat) . ' catatan   |   Dicetak: ' . $dicetak, 's' => 8]],
        [],
        [
            '_height' => 22,
            'cells' => [
                ['v' => 'No', 's' => 12],
                ['v' => 'Tanggal', 's' => 12],
                ['v' => 'Jam', 's' => 12],
                ['v' => 'Kategori', 's' => 12],
                ['v' => 'Keterangan / Catatan', 's' => 12],
                ['v' => 'Cara Bayar', 's' => 12],
                ['v' => 'Uang Masuk (Rp)', 's' => 2],
                ['v' => 'Uang Keluar (Rp)', 's' => 11]
            ]
        ]
    ];

    $no = 1;
    foreach ($riwayat as $t) {
        $ts = strtotime($t['tanggal']);
        $isMasuk = $t['tipe'] === 'pemasukan';
        $sheet4[] = [
            ['v' => $no++, 't' => 'n', 's' => 9],
            ['v' => $ts ? date('d/m/Y', $ts) : $t['tanggal'], 's' => 9],
            ['v' => $ts ? date('H:i', $ts) : '', 's' => 9],
            ['v' => $t['nama_kategori'], 's' => 3],
            ['v' => $t['keterangan'] ?: '-', 's' => 3],
            ['v' => strtoupper($t['metode_bayar']), 's' => 9],
            $isMasuk ? ['v' => (float)$t['nominal'], 't' => 'n', 's' => 14] : ['v' => '', 's' => 3],
            !$isMasuk ? ['v' => (float)$t['nominal'], 't' => 'n', 's' => 15] : ['v' => '', 's' => 3]
        ];
    }

    if (empty($riwayat)) {
        $sheet4[] = [['v' => 'Belum ada catatan transaksi pada periode ini.', 's' => 8]];
    } else {
        $sheet4[] = [];
        $sheet4[] = [
            '_height' => 22,
            'cells' => [
                ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0],
                ['v' => 'TOTAL KESELURUHAN', 's' => 19], ['v' => count($riwayat) . ' transaksi', 's' => 19], ['v' => '', 's' => 19],
                ['v' => $totalMasuk, 't' => 'n', 's' => 6],
                ['v' => $totalKeluar, 't' => 'n', 's' => 7]
            ]
        ];
        $sheet4[] = [
            '_height' => 22,
            'cells' => [
                ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0],
                ['v' => 'SELISIH KAS (MASUK - KELUAR)', 's' => $selisihKas >= 0 ? 5 : 10],
                ['v' => '', 's' => $selisihKas >= 0 ? 5 : 10], ['v' => '', 's' => $selisihKas >= 0 ? 5 : 10],
                ['v' => $selisihKas, 't' => 'n', 's' => $selisihKas >= 0 ? 6 : 7],
                ['v' => '', 's' => 0]
            ]
        ];
    }
    $xlsx->addSheet('Semua Transaksi', $sheet4, [6, 13, 8, 24, 36, 13, 19, 19]);

    // =========================================================================
    // SHEET 5: HUTANG & PIUTANG
    // =========================================================================
    $jenisLabelMap = [
        'hutang_dagang' => 'Hutang Agen',
        'piutang_dagang' => 'Piutang Pembeli',
        'piutang_lainnya' => 'Kasbon Pegawai'
    ];
    $statusLabelMap = [
        'belum_lunas' => 'Belum Lunas',
        'cicilan' => 'Cicilan',
        'lunas' => 'Lunas'
    ];

    $sheet5 = [
        ['_height' => 26, 'cells' => [['v' => 'DAFTAR HUTANG & PIUTANG TOKO BUAH', 's' => 1]]],
        [['v' => 'Jumlah: ' . count($hutangList) . ' catatan   |   Dicetak: ' . $dicetak, 's' => 8]],
        [],
        [
            '_height' => 22,
            'cells' => [
                ['v' => 'No', 's' => 12],
                ['v' => 'Jenis', 's' => 12],
                ['v' => 'Nama', 's' => 12],
                ['v' => 'No. WhatsApp', 's' => 12],
                ['v' => 'Tanggal Catat', 's' => 12],
                ['v' => 'Jatuh Tempo', 's' => 12],
                ['v' => 'Total Awal (Rp)', 's' => 12],
                ['v' => 'Sudah Dibayar (Rp)', 's' => 2],
                ['v' => 'Sisa Tagihan (Rp)', 's' => 11],
                ['v' => 'Status', 's' => 12],
                ['v' => 'Keterangan', 's' => 12]
            ]
        ]
    ];

    $sisaHutangAgen = 0;
    $sisaPiutangPembeli = 0;
    $sisaKasbon = 0;

    $noHp = 1;
    foreach ($hutangList as $h) {
        $total = (float)$h['total_nominal'];
        $sisa = (float)$h['sisa_nominal'];
        $sudahBayar = max(0, $total - $sisa);
        if ($h['status'] !== 'lunas') {
            if ($h['jenis'] === 'hutang_dagang') $sisaHutangAgen += $sisa;
            elseif ($h['jenis'] === 'piutang_dagang') $sisaPiutangPembeli += $sisa;
            else $sisaKasbon += $sisa;
        }

        $sheet5[] = [
            ['v' => $noHp++, 't' => 'n', 's' => 9],
            ['v' => $jenisLabelMap[$h['jenis']] ?? $h['jenis'], 's' => 9],
            ['v' => $h['nama'], 's' => 3],
            ['v' => $h['no_hp'] ?: '-', 's' => 9],
            ['v' => $h['tanggal_catat'] ? date('d/m/Y', strtotime($h['tanggal_catat'])) : '-', 's' => 9],
            ['v' => $h['tanggal_jatuh_tempo'] ? date('d/m/Y', strtotime($h['tanggal_jatuh_tempo'])) : '-', 's' => 9],
            ['v' => $total, 't' => 'n', 's' => 4],
            ['v' => $sudahBayar, 't' => 'n', 's' => 14],
            ['v' => $sisa, 't' => 'n', 's' => $sisa > 0 ? 15 : 4],
            ['v' => $statusLabelMap[$h['status']] ?? $h['status'], 's' => 9],
            ['v' => $h['keterangan'] ?: '-', 's' => 3]
        ];
    }

    if (empty($hutangList)) {
        $sheet5[] = [['v' => 'Belum ada catatan hutang atau piutang.', 's' => 8]];
    } else {
        $sheet5[] = [];
        $sheet5[] = [
            '_height' => 22,
            'cells' => [
                ['v' => '', 's' => 0], ['v' => 'TOTAL SISA HUTANG KE AGEN', 's' => 10], ['v' => '', 's' => 10],
                ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0],
                ['v' => $sisaHutangAgen, 't' => 'n', 's' => 7], ['v' => '', 's' => 0], ['v' => '', 's' => 0]
            ]
        ];
        $sheet5[] = [
            '_height' => 22,
            'cells' => [
                ['v' => '', 's' => 0], ['v' => 'TOTAL SISA PIUTANG PEMBELI', 's' => 5], ['v' => '', 's' => 5],
                ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0],
                ['v' => $sisaPiutangPembeli, 't' => 'n', 's' => 6], ['v' => '', 's' => 0], ['v' => '', 's' => 0]
            ]
        ];
        $sheet5[] = [
            '_height' => 22,
            'cells' => [
                ['v' => '', 's' => 0], ['v' => 'TOTAL SISA KASBON PEGAWAI', 's' => 5], ['v' => '', 's' => 5],
                ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0], ['v' => '', 's' => 0],
                ['v' => $sisaKasbon, 't' => 'n', 's' => 6], ['v' => '', 's' => 0], ['v' => '', 's' => 0]
            ]
        ];
    }
    $xlsx->addSheet('Hutang & Piutang', $sheet5, [6, 18, 24, 16, 14, 14, 18, 19, 18, 14, 34]);

    $tmpFile = tempnam(sys_get_temp_dir(), 'tokobuah_xlsx_');
    $xlsx->buildToFile($tmpFile);

    $downloadName = 'Buku-Kas-Toko-Buah-' . $fileSlug . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($tmpFile));
    header('Cache-Control: max-age=0');

    readfile($tmpFile);
    @unlink($tmpFile);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Gagal membuat file Excel: ' . $e->getMessage();
}
