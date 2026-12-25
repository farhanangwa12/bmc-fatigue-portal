<?php
/**
 * ExcelExportService — Layanan Ekspor Spreadsheet (.xlsx) Murni
 * Menghasilkan file OpenXML Spreadsheet (.xlsx) standar tanpa dependensi luar.
 * Kompatibel dengan Microsoft Excel, LibreOffice Calc, dan Google Sheets.
 */
class ExcelExportService {

    /**
     * Mengubah indeks kolom (0-based) menjadi huruf kolom Excel (A, B, ..., Z, AA, AB, ...)
     */
    public static function getColumnLetter(int $colIndex): string {
        $letter = '';
        while ($colIndex >= 0) {
            $letter = chr($colIndex % 26 + 65) . $letter;
            $colIndex = intdiv($colIndex, 26) - 1;
        }
        return $letter;
    }

    /**
     * Membersihkan teks dari karakter kontrol invalid untuk XML 1.0
     */
    public static function sanitizeForXml(string $string): string {
        // Hapus karakter kontrol non-printable kecuali \t, \n, \r
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $string);
        return htmlspecialchars($cleaned ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Membuat file .xlsx dan langsung mengirimkannya sebagai response download ke browser
     *
     * @param string $filename Nama file download (contoh: "Hasil_Ujian_K3.xlsx")
     * @param string $sheetTitle Nama lembar kerja
     * @param array $metadataRows Array baris info sebelum tabel (contoh: [ ['Judul Ujian:', 'K3 Tambang'], ['Tanggal:', '...'] ])
     * @param array $headers Array kolom header tabel (contoh: ['NO', 'NAMA PESERTA', 'NIK', ...])
     * @param array $dataRows Array baris data tabel (contoh: [ [1, 'Budi', '12345', ...], ... ])
     * @param array $colWidths Array opsional lebar kolom per indeks (contoh: [0 => 8, 1 => 30, ...])
     */
    public function downloadXlsx(
        string $filename,
        string $sheetTitle,
        array $metadataRows,
        array $headers,
        array $dataRows,
        array $colWidths = [],
        array $textCols = []
    ): void {
        // Pastikan ekstensi .xlsx
        if (!preg_match('/\.xlsx$/i', $filename)) {
            $filename .= '.xlsx';
        }

        if (class_exists('ZipArchive')) {
            $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
            if ($this->buildXlsxArchive($tmpFile, $sheetTitle, $metadataRows, $headers, $dataRows, $colWidths, $textCols)) {
                if (ob_get_length()) {
                    ob_end_clean();
                }
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
                header('Content-Transfer-Encoding: binary');
                header('Cache-Control: max-age=0, must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($tmpFile));
                readfile($tmpFile);
                @unlink($tmpFile);
                exit;
            }
        }

        // Fallback ke CSV UTF-8 jika ZipArchive tidak dapat membuat arsip
        $csvFilename = preg_replace('/\.xlsx$/i', '.csv', $filename);
        $this->downloadCsvFallback($csvFilename, $metadataRows, $headers, $dataRows);
    }

    /**
     * Membangun file arsip ZIP .xlsx
     */
    private function buildXlsxArchive(
        string $tmpFile,
        string $sheetTitle,
        array $metadataRows,
        array $headers,
        array $dataRows,
        array $colWidths = [],
        array $textCols = []
    ): bool {
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        // 1. [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';

        // 2. _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

        // 3. xl/workbook.xml
        $cleanSheetName = self::sanitizeForXml(substr($sheetTitle ?: 'Data', 0, 31));
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="' . $cleanSheetName . '" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>';

        // 4. xl/_rels/workbook.xml.rels
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';

        // 5. xl/styles.xml
        // Style 0: Default Normal
        // Style 1: Table Header (Bold, bg Slate #f1f5f9, border #cbd5e1)
        // Style 2: Table Data Cell (Border #cbd5e1, normal)
        // Style 3: Document Title (Bold 14pt, color #0f172a)
        // Style 4: Metadata Key (Bold, normal size)
        // Style 5: Badge Success / Lulus (Bold, bg Emerald #d1fae5, color #065f46)
        // Style 6: Badge Danger / Gagal (Bold, bg Rose #ffe4e6, color #9f1239)
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="4">
    <font><sz val="10"/><name val="Segoe UI"/></font>
    <font><b/><sz val="10"/><name val="Segoe UI"/><color rgb="FF0F172A"/></font>
    <font><b/><sz val="14"/><name val="Segoe UI"/><color rgb="FF0F172A"/></font>
    <font><sz val="10"/><name val="Segoe UI"/><color rgb="FF64748B"/></font>
  </fonts>
  <fills count="5">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFD1FAE5"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFFE4E6"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFE2E8F0"/></left>
      <right style="thin"><color rgb="FFE2E8F0"/></right>
      <top style="thin"><color rgb="FFE2E8F0"/></top>
      <bottom style="thin"><color rgb="FFE2E8F0"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="8">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment vertical="center"/>
    </xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">
      <alignment vertical="center"/>
    </xf>
    <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="center" vertical="center"/>
    </xf>
    <xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="center" vertical="center"/>
    </xf>
    <xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">
      <alignment vertical="center"/>
    </xf>
  </cellXfs>
</styleSheet>';

        // 6. xl/worksheets/sheet1.xml
        $sheetXml = $this->buildSheetXml($metadataRows, $headers, $dataRows, $colWidths, $textCols);

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return true;
    }

    /**
     * Membangun representasi XML untuk worksheet
     */
    private function buildSheetXml(
        array $metadataRows,
        array $headers,
        array $dataRows,
        array $colWidths = [],
        array $textCols = []
    ): string {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . "\n";

        // Hitung total kolom
        $totalCols = max(count($headers), 1);
        foreach ($metadataRows as $mRow) {
            $totalCols = max($totalCols, count($mRow));
        }

        // Tentukan lebar kolom
        $xml .= '  <cols>' . "\n";
        for ($c = 0; $c < $totalCols; $c++) {
            $w = $colWidths[$c] ?? 20;
            // Kolom pertama biasanya NO, lebih ramping
            if ($c === 0 && !isset($colWidths[0])) {
                $w = 8;
            }
            $colStyleAttr = in_array($c, $textCols, true) ? ' style="7"' : '';
            $xml .= '    <col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"' . $colStyleAttr . '/>' . "\n";
        }
        $xml .= '  </cols>' . "\n";

        $xml .= '  <sheetData>' . "\n";

        $rowNum = 1;

        // Tulis Baris Metadata (Info Dokumen)
        if (!empty($metadataRows)) {
            foreach ($metadataRows as $mIdx => $mRow) {
                $xml .= '    <row r="' . $rowNum . '">' . "\n";
                foreach ($mRow as $cIdx => $cellVal) {
                    $cRef = self::getColumnLetter($cIdx) . $rowNum;
                    $styleId = ($rowNum === 1 && $cIdx === 0) ? '3' : (($cIdx === 0) ? '4' : '0');
                    $escaped = self::sanitizeForXml((string)$cellVal);
                    $xml .= '      <c r="' . $cRef . '" s="' . $styleId . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>' . "\n";
                }
                $xml .= '    </row>' . "\n";
                $rowNum++;
            }
            // Baris kosong pemisah
            $rowNum++;
        }

        // Tulis Baris Header Tabel
        if (!empty($headers)) {
            $xml .= '    <row r="' . $rowNum . '" customHeight="1" ht="26">' . "\n";
            foreach ($headers as $cIdx => $hText) {
                $cRef = self::getColumnLetter($cIdx) . $rowNum;
                $escaped = self::sanitizeForXml((string)$hText);
                $xml .= '      <c r="' . $cRef . '" s="1" t="inlineStr"><is><t>' . $escaped . '</t></is></c>' . "\n";
            }
            $xml .= '    </row>' . "\n";
            $rowNum++;
        }

        // Tulis Baris Data Tabel
        foreach ($dataRows as $row) {
            $xml .= '    <row r="' . $rowNum . '" customHeight="1" ht="20">' . "\n";
            $colIdx = 0;
            foreach ($row as $val) {
                $cRef = self::getColumnLetter($colIdx) . $rowNum;
                $strVal = (string)$val;

                // Cek apakah kolom bertipe Text (@) atau status untuk styling
                $styleId = in_array($colIdx, $textCols, true) ? '7' : '2';
                $upper = strtoupper(trim($strVal));
                if ($upper === 'LULUS' || $upper === 'PASSED' || $upper === 'BENAR' || $upper === 'AKTIF') {
                    $styleId = '5';
                } elseif ($upper === 'TIDAK LULUS' || $upper === 'FAILED' || $upper === 'SALAH' || $upper === 'NON-AKTIF') {
                    $styleId = '6';
                }

                $escaped = self::sanitizeForXml($strVal);
                $xml .= '      <c r="' . $cRef . '" s="' . $styleId . '" t="inlineStr"><is><t>' . $escaped . '</t></is></c>' . "\n";
                $colIdx++;
            }
            $xml .= '    </row>' . "\n";
            $rowNum++;
        }

        $xml .= '  </sheetData>' . "\n";
        $xml .= '</worksheet>';

        return $xml;
    }

    /**
     * Fallback download CSV berstandar UTF-8 BOM agar rapi di Microsoft Excel
     */
    private function downloadCsvFallback(
        string $filename,
        array $metadataRows,
        array $headers,
        array $dataRows
    ): void {
        if (ob_get_length()) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
        header('Cache-Control: max-age=0, must-revalidate');
        header('Pragma: public');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM untuk Excel
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

        foreach ($metadataRows as $mRow) {
            fputcsv($out, $mRow);
        }
        if (!empty($metadataRows)) {
            fputcsv($out, []); // Baris kosong pemisah
        }

        if (!empty($headers)) {
            fputcsv($out, $headers);
        }

        foreach ($dataRows as $dRow) {
            fputcsv($out, array_map('strval', $dRow));
        }

        fclose($out);
        exit;
    }
}
