<?php
class ExcelImportService {
    public function parseXlsx($filePath) {
        $zip = new ZipArchive;
        if ($zip->open($filePath) === TRUE) {
            $sharedStrings = [];
            $sharedStringsXML = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedStringsXML) {
                $xml = @simplexml_load_string($sharedStringsXML);
                if ($xml) {
                    foreach ($xml->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string)$si->t;
                        } elseif (isset($si->r)) {
                            $text = "";
                            foreach ($si->r as $r) {
                                $text .= (string)$r->t;
                            }
                            $sharedStrings[] = $text;
                        } else {
                            $sharedStrings[] = "";
                        }
                    }
                }
            }

            $sheetXML = $zip->getFromName('xl/worksheets/sheet1.xml');
            if (!$sheetXML) {
                $zip->close();
                return false;
            }
            $xml = @simplexml_load_string($sheetXML);
            if (!$xml) {
                $zip->close();
                return false;
            }

            $rows = [];
            foreach ($xml->sheetData->row as $row) {
                $rowData = [];
                foreach ($row->c as $cell) {
                    $ref = (string)$cell['r'];
                    $colIndex = $this->getColumnIndex($ref);
                    
                    $type = (string)$cell['t'];
                    $val = (string)$cell->v;
                    
                    $cellVal = '';
                    if ($type === 's' && isset($sharedStrings[$val])) {
                        $cellVal = $sharedStrings[$val];
                    } elseif ($type === 'inlineStr' || isset($cell->is->t)) {
                        $cellVal = (string)$cell->is->t;
                    } else {
                        $cellVal = $val;
                    }
                    $rowData[$colIndex] = trim($cellVal);
                }
                
                if (!empty($rowData)) {
                    $maxKey = max(array_keys($rowData));
                    for ($i = 0; $i <= $maxKey; $i++) {
                        if (!isset($rowData[$i])) {
                            $rowData[$i] = '';
                        }
                    }
                    ksort($rowData);
                    $rows[] = $rowData;
                }
            }
            $zip->close();
            return $rows;
        }
        return false;
    }

    private function getColumnIndex($cellRef) {
        preg_match('/^[A-Z]+/', $cellRef, $matches);
        if (empty($matches)) return 0;
        $colStr = $matches[0];
        $colLen = strlen($colStr);
        $index = 0;
        for ($i = 0; $i < $colLen; $i++) {
            $index = $index * 26 + (ord($colStr[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }

    public function generateTemplate($tempFile) {
        $zip = new ZipArchive;
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';

            $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

            $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <bookViews>
    <workbookView xWindow="0" yWindow="0" windowWidth="19200" windowHeight="12000"/>
  </bookViews>
  <sheets>
    <sheet name="Template Member" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>';

            $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';

            $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="2">
    <font><sz val="10"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>
  </fonts>
  <fills count="3">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFCBD5E1"/></left>
      <right style="thin"><color rgb="FFCBD5E1"/></right>
      <top style="thin"><color rgb="FFCBD5E1"/></top>
      <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="4">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="center" vertical="center"/>
    </xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">
      <alignment vertical="center"/>
    </xf>
    <xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1">
      <alignment vertical="center"/>
    </xf>
  </cellXfs>
  <cellStyles count="1">
    <cellStyle name="Normal" xfId="0" builtinId="0"/>
  </cellStyles>
</styleSheet>';

            $appName = $_SESSION['app_settings']['company_name_short'] ?? 'BMC';

            $headers = ['NIK / Mine Permit ID', 'Nama Lengkap', 'Jabatan', 'Departemen', 'Perusahaan / Subkontraktor'];
            $sample1 = ['BMC-EMP-001', 'Ahmad Budi Santoso', 'Safety Officer', 'HSE Department', $appName];
            $sample2 = ['SUB-EMP-099', 'Rina Dewi Lestari', 'Operator Alat Berat', 'Produksi', 'PT Subkontraktor Jaya'];

            $buildXmlRow = function($rowNum, $dataArr, $styleId = 2, $height = null, $isHeader = false) {
                $cols = ['A','B','C','D','E'];
                $htAttr = $height !== null ? ' customHeight="1" ht="' . $height . '"' : '';
                $xml = '<row r="' . $rowNum . '"' . $htAttr . '>';
                foreach ($dataArr as $idx => $val) {
                    if (!isset($cols[$idx])) continue;
                    $cRef = $cols[$idx] . $rowNum;
                    // Kolom A (NIK) selalu memakai style 3 (Text / numFmtId=49) pada baris data
                    $cellStyle = (!$isHeader && $idx === 0) ? 3 : $styleId;
                    $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string)$val);
                    $strVal = trim((string)$cleaned);
                    if ($strVal === '') {
                        $xml .= '<c r="' . $cRef . '" s="' . $cellStyle . '"/>';
                    } else {
                        $escaped = htmlspecialchars($cleaned ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
                        $xml .= '<c r="' . $cRef . '" s="' . $cellStyle . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
                    }
                }
                $xml .= '</row>';
                return $xml;
            };

            $sheet1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetViews>
    <sheetView tabSelected="1" workbookViewId="0"/>
  </sheetViews>
  <cols>
    <col min="1" max="1" width="24" customWidth="1" style="3"/>
    <col min="2" max="2" width="30" customWidth="1"/>
    <col min="3" max="3" width="24" customWidth="1"/>
    <col min="4" max="4" width="22" customWidth="1"/>
    <col min="5" max="5" width="32" customWidth="1"/>
  </cols>
  <sheetData>';
            $sheet1 .= $buildXmlRow(1, $headers, 1, 26, true);
            $sheet1 .= $buildXmlRow(2, $sample1, 2);
            $sheet1 .= $buildXmlRow(3, $sample2, 2);
            $sheet1 .= '</sheetData>
</worksheet>';

            $zip->addFromString('[Content_Types].xml', $contentTypes);
            $zip->addFromString('_rels/.rels', $rels);
            $zip->addFromString('xl/workbook.xml', $workbook);
            $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
            $zip->addFromString('xl/styles.xml', $styles);
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1);
            $zip->close();
            return true;
        }
        return false;
    }

    /**
     * Membuat file template Excel (.xlsx) untuk Bank Soal Ujian K3
     */
    public function generateExamQuestionsTemplate($tempFile) {
        $zip = new ZipArchive;
        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
            return false;
        }

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <bookViews>
    <workbookView xWindow="0" yWindow="0" windowWidth="19200" windowHeight="12000"/>
  </bookViews>
  <sheets>
    <sheet name="Template Soal" sheetId="1" r:id="rId1"/>
    <sheet name="Petunjuk Pengisian" sheetId="2" r:id="rId2"/>
  </sheets>
</workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>
  <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>';

        // Styles standar OOXML (0: Normal, 1: Header tabel, 2: Sel data, 3: Judul, 4: Wrap text data)
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="3">
    <font><sz val="10"/><name val="Calibri"/></font>
    <font><b/><sz val="10"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>
    <font><b/><sz val="12"/><name val="Calibri"/><color rgb="FF0F172A"/></font>
  </fonts>
  <fills count="4">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFCBD5E1"/></left>
      <right style="thin"><color rgb="FFCBD5E1"/></right>
      <top style="thin"><color rgb="FFCBD5E1"/></top>
      <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="5">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment horizontal="center" vertical="center" wrapText="1"/>
    </xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1">
      <alignment vertical="top" wrapText="1"/>
    </xf>
    <xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment vertical="center"/>
    </xf>
    <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1">
      <alignment vertical="top" wrapText="1"/>
    </xf>
  </cellXfs>
  <cellStyles count="1">
    <cellStyle name="Normal" xfId="0" builtinId="0"/>
  </cellStyles>
</styleSheet>';

        $headers = [
            'Tipe Soal (Pilihan Ganda / Kompleks / Benar_Salah / Essay)',
            'Pertanyaan',
            'Opsi A',
            'Opsi B',
            'Opsi C',
            'Opsi D',
            'Kunci Jawaban',
            'Poin',
            'Pembahasan (Opsional)',
            'Gambar Soal (Insert Gambar di Baris Ini)'
        ];

        $sample1 = ['Pilihan Ganda', 'Apa fungsi utama helm keselamatan (safety helmet) di area tambang?', 'Melindungi kepala dari benturan dan kejatuhan benda', 'Melindungi mata dari debu', 'Melindungi telinga dari bising', 'Sebagai aksesoris seragam', 'A', '10', 'Safety helmet wajib digunakan untuk melindungi kepala dari bahaya benturan.', ''];
        $sample2 = ['Kompleks', 'Pilih APD wajib saat memasuki area workshop:', 'Safety Helmet', 'Safety Shoes', 'Sandal Jepit', 'Kacamata Safety', 'A,B,D', '15', 'Helm, sepatu safety, dan kacamata safety wajib dipakai di workshop.', ''];
        $sample3 = ['Benar_Salah', 'Pekerja diperbolehkan mengoperasikan unit alat berat tanpa memiliki SIMPER yang masih berlaku.', 'Benar', 'Salah', '', '', 'SALAH', '10', 'Setiap operator wajib memiliki SIMPER aktif yang sesuai dengan jenis unit.', ''];
        $sample4 = ['Essay', 'Jelaskan langkah pertama yang harus dilakukan saat menemukan kondisi tidak aman (unsafe condition).', '', '', '', '', '', '20', 'Segera amankan area jika aman dilakukan dan laporkan melalui OHS Portal.', ''];

        $sanitizeXml = function($val) {
            $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string)$val);
            return htmlspecialchars($cleaned ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
        };

        $buildXmlRow = function($rowNum, $dataArr, $styleId = 2, $height = null) use ($sanitizeXml) {
            $cols = ['A','B','C','D','E','F','G','H','I','J'];
            $htAttr = $height !== null ? ' customHeight="1" ht="' . $height . '"' : '';
            $xml = '<row r="' . $rowNum . '"' . $htAttr . '>';
            foreach ($dataArr as $idx => $val) {
                if (!isset($cols[$idx])) continue;
                $cRef = $cols[$idx] . $rowNum;
                $strVal = (string)$val;
                if ($strVal === '') {
                    $xml .= '<c r="' . $cRef . '" s="' . $styleId . '"/>';
                } else {
                    $escaped = $sanitizeXml($strVal);
                    $xml .= '<c r="' . $cRef . '" s="' . $styleId . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
                }
            }
            $xml .= '</row>';
            return $xml;
        };

        $sheet1 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetViews>
    <sheetView tabSelected="1" workbookViewId="0"/>
  </sheetViews>
  <cols>
    <col min="1" max="1" width="38" customWidth="1"/>
    <col min="2" max="2" width="48" customWidth="1"/>
    <col min="3" max="3" width="26" customWidth="1"/>
    <col min="4" max="4" width="26" customWidth="1"/>
    <col min="5" max="5" width="26" customWidth="1"/>
    <col min="6" max="6" width="26" customWidth="1"/>
    <col min="7" max="7" width="18" customWidth="1"/>
    <col min="8" max="8" width="10" customWidth="1"/>
    <col min="9" max="9" width="36" customWidth="1"/>
    <col min="10" max="10" width="32" customWidth="1"/>
  </cols>
  <sheetData>';
        $sheet1 .= $buildXmlRow(1, $headers, 1, 30);
        $sheet1 .= $buildXmlRow(2, $sample1, 2);
        $sheet1 .= $buildXmlRow(3, $sample2, 2);
        $sheet1 .= $buildXmlRow(4, $sample3, 2);
        $sheet1 .= $buildXmlRow(5, $sample4, 2);
        $sheet1 .= '</sheetData>
</worksheet>';

        $guideRows = [
            ['PETUNJUK PENGISIAN TEMPLATE SOAL UJIAN K3', '', ''],
            ['Kolom', 'Keterangan / Aturan', 'Contoh Pengisian'],
            ['A - Tipe Soal', 'Isi salah satu: Pilihan Ganda (1 jawaban benar), Kompleks (lebih dari 1 benar), Benar_Salah, atau Essay', 'Pilihan Ganda'],
            ['B - Pertanyaan', 'Tulis teks pertanyaan dengan jelas (wajib diisi).', 'Apa fungsi utama safety helmet?'],
            ['C s/d F - Opsi A-D', 'Isi pilihan jawaban (minimal 2 opsi untuk Pilihan Ganda / Kompleks). Kosongkan untuk Essay.', 'Melindungi kepala dari benturan'],
            ['G - Kunci Jawaban', 'Pilihan Ganda: tulis huruf (mis. A). Kompleks: pisahkan dengan koma (mis. A,B,D). Benar_Salah: tulis BENAR atau SALAH. Essay: kosongkan.', 'A atau A,B,D atau SALAH'],
            ['H - Poin', 'Bobot nilai soal berupa angka bulat positif (jika kosong otomatis bernilai 10).', '10'],
            ['I - Pembahasan', 'Penjelasan kunci jawaban yang tampil jika opsi Tampilkan Kunci Jawaban aktif (opsional).', 'Helm melindungi kepala dari benda jatuh.'],
            ['J - Gambar Soal', 'Opsional. Gunakan menu Insert -> Pictures di Excel (Place in Cell di kolom J atau Place over Cells sejajar baris soal). Format: JPG/PNG/GIF/WEBP.', '(Insert gambar langsung di Excel)'],
            ['CATATAN PENTING', '1) Isi soal pada sheet "Template Soal". 2) Jangan hapus baris 1 (header) di sheet "Template Soal". 3) Hapus 4 baris contoh sebelum atau sesudah mengisi soal Anda.', '']
        ];

        $sheet2 = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <sheetViews>
    <sheetView workbookViewId="0"/>
  </sheetViews>
  <cols>
    <col min="1" max="1" width="24" customWidth="1"/>
    <col min="2" max="2" width="76" customWidth="1"/>
    <col min="3" max="3" width="36" customWidth="1"/>
  </cols>
  <sheetData>';
        $guideTotal = count($guideRows);
        foreach ($guideRows as $idx => $gRow) {
            $rNum = $idx + 1;
            $st = ($rNum === 1) ? 3 : (($rNum === 2) ? 1 : (($rNum === $guideTotal) ? 4 : 2));
            $ht = ($rNum === 1 || $rNum === 2) ? 26 : null;
            $sheet2 .= $buildXmlRow($rNum, $gRow, $st, $ht);
        }
        $sheet2 .= '</sheetData>
</worksheet>';

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1);
        $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2);
        $zip->close();
        return true;
    }

    /**
     * Mengubah baris hasil parseXlsx() menjadi format array soal untuk ExamBank::saveExamQuestions()
     */
    public function parseExamQuestionsRows(array $rows) {
        $questions = [];
        $letterIndexMap = ['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3, 'E' => 4];

        // Deteksi apakah format memakai Opsi E (11 kolom) atau format 4 opsi A-D (10 kolom)
        $headerCol6 = strtolower(trim((string)($rows[0][6] ?? '')));
        $hasOptionE = str_contains($headerCol6, 'opsi e');
        $maxOptions = $hasOptionE ? 5 : 4;
        $keyIdx = $hasOptionE ? 7 : 6;
        $pointsIdx = $hasOptionE ? 8 : 7;
        $expIdx = $hasOptionE ? 9 : 8;

        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex === 0) continue; // Lewati baris header

            $rawType = strtoupper(trim((string)($row[0] ?? '')));
            $questionText = trim((string)($row[1] ?? ''));
            if ($questionText === '') continue;

            if (in_array($rawType, ['KOMPLEKS', 'PILIHAN KOMPLEKS', 'MULTIPLE_SELECT', 'MULTI', 'CHECKBOX'])) {
                $qType = 'multiple_select';
            } elseif (in_array($rawType, ['BENAR_SALAH', 'BENAR/SALAH', 'BENAR SALAH', 'TRUE_FALSE', 'BS', 'TF'])) {
                $qType = 'true_false';
            } elseif (in_array($rawType, ['ESSAY', 'URAIAN', 'ISIAN'])) {
                $qType = 'essay';
            } else {
                // PG, PILIHAN GANDA, PILIHAN_GANDA, MULTIPLE_CHOICE, dll.
                $qType = 'multiple_choice';
            }

            $rawKey = strtoupper(trim((string)($row[$keyIdx] ?? '')));
            $points = intval($row[$pointsIdx] ?? 10);
            if ($points <= 0) $points = 10;
            $explanation = trim((string)($row[$expIdx] ?? ''));

            $options = [];
            if ($qType === 'true_false') {
                $optTrueText = trim((string)($row[2] ?? '')) ?: 'Benar';
                $optFalseText = trim((string)($row[3] ?? '')) ?: 'Salah';
                $isTrueCorrect = in_array($rawKey, ['BENAR', 'TRUE', 'B_TRUE', 'A', '1', 'YA']);
                $isFalseCorrect = in_array($rawKey, ['SALAH', 'FALSE', 'B', '0', 'TIDAK']);
                if (!$isTrueCorrect && !$isFalseCorrect) {
                    $isTrueCorrect = true;
                }
                $options[] = ['option_text' => $optTrueText, 'is_correct' => $isTrueCorrect ? 1 : 0];
                $options[] = ['option_text' => $optFalseText, 'is_correct' => $isFalseCorrect ? 1 : 0];
            } elseif ($qType !== 'essay') {
                $keyLetters = preg_split('/[\s,;]+/', $rawKey, -1, PREG_SPLIT_NO_EMPTY);
                $correctIndices = [];
                foreach ($keyLetters as $letter) {
                    $cleanLetter = strtoupper(trim($letter));
                    if (isset($letterIndexMap[$cleanLetter])) {
                        $correctIndices[] = $letterIndexMap[$cleanLetter];
                    }
                }

                for ($i = 0; $i < $maxOptions; $i++) {
                    $optText = trim((string)($row[2 + $i] ?? ''));
                    if ($optText === '') continue;
                    $options[] = [
                        'option_text' => $optText,
                        'is_correct' => in_array($i, $correctIndices, true) ? 1 : 0
                    ];
                }
            }

            $questions[] = [
                'question_text' => $questionText,
                'question_type' => $qType,
                'points' => $points,
                'explanation' => $explanation,
                'image_path' => $row['__image_path'] ?? null,
                'options' => $options
            ];
        }

        return $questions;
    }

    /**
     * Membaca file .xlsx soal ujian beserta gambar yang langsung di-insert di dalam Excel
     * (mendukung baik Floating Drawing / "Place over Cells" maupun Excel 365 "Place in Cell").
     */
    public function parseExamQuestionsFromXlsx($filePath) {
        $zip = new ZipArchive;
        if ($zip->open($filePath) !== TRUE) {
            return false;
        }

        $sharedStrings = [];
        $sharedStringsXML = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedStringsXML) {
            $xml = @simplexml_load_string($sharedStringsXML);
            if ($xml) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } elseif (isset($si->r)) {
                        $text = "";
                        foreach ($si->r as $r) {
                            $text .= (string)$r->t;
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = "";
                    }
                }
            }
        }

        $sheetXML = $zip->getFromName('xl/worksheets/sheet1.xml');
        if (!$sheetXML) {
            $zip->close();
            return false;
        }

        $xml = @simplexml_load_string($sheetXML);
        if (!$xml) {
            $zip->close();
            return false;
        }

        // Ekstrak peta gambar per nomor baris Excel (1-based) -> media path di dalam ZIP
        $imagesByRow = $this->extractImagesByRowFromXlsx($zip, $sheetXML);

        // Simpan gambar yang ditemukan ke StorageService sekali per media path
        $savedImageCache = [];
        $storage = null;
        if (!empty($imagesByRow)) {
            require_once __DIR__ . '/StorageService.php';
            $storage = new StorageService();
        }

        $rows = [];
        $rowSeq = 0;
        foreach ($xml->sheetData->row as $row) {
            $rowSeq++;
            $excelRowNum = isset($row['r']) ? intval((string)$row['r']) : $rowSeq;
            $rowData = [];

            foreach ($row->c as $cell) {
                $ref = (string)$cell['r'];
                $colIndex = $this->getColumnIndex($ref);

                $type = (string)$cell['t'];
                $val = (string)$cell->v;

                $cellVal = '';
                if ($type === 's' && isset($sharedStrings[$val])) {
                    $cellVal = $sharedStrings[$val];
                } elseif ($type === 'inlineStr' || isset($cell->is->t)) {
                    $cellVal = (string)$cell->is->t;
                } else {
                    $cellVal = $val;
                }
                $rowData[$colIndex] = trim($cellVal);
            }

            if (!empty($rowData)) {
                $maxKey = max(array_keys($rowData));
                for ($i = 0; $i <= $maxKey; $i++) {
                    if (!isset($rowData[$i])) {
                        $rowData[$i] = '';
                    }
                }
                ksort($rowData);

                // Tautkan gambar jika ada gambar pada baris Excel ini (selain header baris 1)
                if ($excelRowNum > 1 && isset($imagesByRow[$excelRowNum]) && $storage !== null) {
                    $mediaZipPath = $imagesByRow[$excelRowNum];
                    if (!isset($savedImageCache[$mediaZipPath])) {
                        $savedImageCache[$mediaZipPath] = $this->storeZipImageToStorage($zip, $mediaZipPath, $storage);
                    }
                    if (!empty($savedImageCache[$mediaZipPath])) {
                        $rowData['__image_path'] = $savedImageCache[$mediaZipPath];
                    }
                }

                $rows[] = $rowData;
            }
        }

        $zip->close();
        if (empty($rows) || count($rows) < 2) {
            return [];
        }

        return $this->parseExamQuestionsRows($rows);
    }

    /**
     * Memetakan nomor baris Excel (1-based) ke path file gambar di dalam arsip .xlsx
     */
    private function extractImagesByRowFromXlsx(ZipArchive $zip, string $sheetXmlStr): array {
        $imagesByRow = [];

        // 1. Mode Floating Drawing ("Place over Cells") via xl/drawings/drawing*.xml
        $drawingPaths = [];
        $sheetRelsStr = $zip->getFromName('xl/worksheets/_rels/sheet1.xml.rels');
        if ($sheetRelsStr) {
            $relsXml = @simplexml_load_string($sheetRelsStr);
            if ($relsXml) {
                foreach ($relsXml->Relationship as $rel) {
                    $type = (string)$rel['Type'];
                    if (stripos($type, '/drawing') !== false) {
                        $target = (string)$rel['Target'];
                        $drawingPaths[] = $this->resolveZipTarget('xl/worksheets/', $target);
                    }
                }
            }
        }
        if (empty($drawingPaths) && $zip->locateName('xl/drawings/drawing1.xml') !== false) {
            $drawingPaths[] = 'xl/drawings/drawing1.xml';
        }

        foreach ($drawingPaths as $drawingPath) {
            $drawingStr = $zip->getFromName($drawingPath);
            if (!$drawingStr) continue;

            $relsPath = dirname($drawingPath) . '/_rels/' . basename($drawingPath) . '.rels';
            $drawingRels = $this->parseZipRelationships($zip, $relsPath, dirname($drawingPath) . '/');

            $dom = new DOMDocument();
            if (@$dom->loadXML($drawingStr)) {
                $xpath = new DOMXPath($dom);
                $xpath->registerNamespace('xdr', 'http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing');
                $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
                $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

                $anchors = $xpath->query('//xdr:twoCellAnchor | //xdr:oneCellAnchor');
                if ($anchors) {
                    foreach ($anchors as $anchor) {
                        $rowNode = $xpath->query('.//xdr:from/xdr:row', $anchor)->item(0);
                        $blipNode = $xpath->query('.//xdr:pic/xdr:blipFill/a:blip', $anchor)->item(0);
                        if (!$rowNode || !$blipNode) continue;

                        $excelRowNum = intval(trim($rowNode->textContent)) + 1;
                        $rId = $blipNode->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'embed');
                        if (!$rId) {
                            $rId = $blipNode->getAttribute('r:embed');
                        }
                        if ($rId && isset($drawingRels[$rId]) && !isset($imagesByRow[$excelRowNum])) {
                            $imagesByRow[$excelRowNum] = $drawingRels[$rId];
                        }
                    }
                }
            }
        }

        // 2. Mode Excel 365 "Place in Cell" (vm="..." -> metadata.xml -> rdrichvalue.xml -> richValueRel.xml)
        $vmToMedia = $this->extractRichDataImagesMap($zip);
        if (!empty($vmToMedia)) {
            $dom = new DOMDocument();
            if (@$dom->loadXML($sheetXmlStr)) {
                $xpath = new DOMXPath($dom);
                $xpath->registerNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                $cells = $xpath->query('//s:sheetData/s:row/s:c[@vm]');
                if ($cells) {
                    foreach ($cells as $cell) {
                        $vm = intval($cell->getAttribute('vm'));
                        if ($vm <= 0 || !isset($vmToMedia[$vm])) continue;
                        $ref = $cell->getAttribute('r');
                        if (preg_match('/(\d+)$/', $ref, $m)) {
                            $excelRowNum = intval($m[1]);
                            if (!isset($imagesByRow[$excelRowNum])) {
                                $imagesByRow[$excelRowNum] = $vmToMedia[$vm];
                            }
                        }
                    }
                }
            }
        }

        return $imagesByRow;
    }

    /**
     * Memetakan atribut vm (1-based) Excel 365 Place-in-Cell ke path gambar di xl/media/*
     */
    private function extractRichDataImagesMap(ZipArchive $zip): array {
        $metaStr = $zip->getFromName('xl/metadata.xml');
        $rvStr = $zip->getFromName('xl/richData/rdrichvalue.xml');
        $rvRelStr = $zip->getFromName('xl/richData/richValueRel.xml');
        if (!$metaStr || !$rvStr || !$rvRelStr) {
            return [];
        }

        $relTargets = $this->parseZipRelationships($zip, 'xl/richData/_rels/richValueRel.xml.rels', 'xl/richData/');
        if (empty($relTargets)) {
            return [];
        }

        // Daftar rId berurutan di richValueRel.xml
        $relIndexToMedia = [];
        $rvRelXml = @simplexml_load_string($rvRelStr);
        if ($rvRelXml) {
            $idx = 0;
            foreach ($rvRelXml->children() as $relNode) {
                $attrs = $relNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId = isset($attrs['id']) ? (string)$attrs['id'] : (string)$relNode['id'];
                if ($rId && isset($relTargets[$rId])) {
                    $relIndexToMedia[$idx] = $relTargets[$rId];
                }
                $idx++;
            }
        }

        // Daftar richValue index -> relIndex (nilai <v> pertama di tiap <rv>)
        $rvIndexToMedia = [];
        $rvXml = @simplexml_load_string($rvStr);
        if ($rvXml) {
            $idx = 0;
            foreach ($rvXml->children() as $rvNode) {
                if ($rvNode->getName() === 'rv') {
                    $firstV = null;
                    foreach ($rvNode->children() as $vNode) {
                        if ($vNode->getName() === 'v') {
                            $firstV = intval((string)$vNode);
                            break;
                        }
                    }
                    if ($firstV !== null && isset($relIndexToMedia[$firstV])) {
                        $rvIndexToMedia[$idx] = $relIndexToMedia[$firstV];
                    }
                    $idx++;
                }
            }
        }

        // Daftar vm (1-based) di valueMetadata -> rvIndex
        $vmToMedia = [];
        $metaXml = @simplexml_load_string($metaStr);
        if ($metaXml && isset($metaXml->valueMetadata)) {
            $vmIdx = 1;
            foreach ($metaXml->valueMetadata->bk as $bk) {
                foreach ($bk->rc as $rc) {
                    $rvIdx = intval((string)$rc['v']);
                    if (isset($rvIndexToMedia[$rvIdx])) {
                        $vmToMedia[$vmIdx] = $rvIndexToMedia[$rvIdx];
                        break;
                    }
                }
                $vmIdx++;
            }
        }

        return $vmToMedia;
    }

    private function parseZipRelationships(ZipArchive $zip, string $relsPath, string $baseDir): array {
        $map = [];
        $relsStr = $zip->getFromName($relsPath);
        if (!$relsStr) return $map;
        $xml = @simplexml_load_string($relsStr);
        if (!$xml) return $map;
        foreach ($xml->Relationship as $rel) {
            $id = (string)$rel['Id'];
            $target = (string)$rel['Target'];
            if ($id !== '' && $target !== '') {
                $map[$id] = $this->resolveZipTarget($baseDir, $target);
            }
        }
        return $map;
    }

    private function resolveZipTarget(string $baseDir, string $target): string {
        if (str_starts_with($target, '/')) {
            return ltrim($target, '/');
        }
        $parts = array_filter(explode('/', trim($baseDir, '/') . '/' . $target), fn($p) => $p !== '' && $p !== '.');
        $resolved = [];
        foreach ($parts as $part) {
            if ($part === '..') {
                array_pop($resolved);
            } else {
                $resolved[] = $part;
            }
        }
        return implode('/', $resolved);
    }

    private function storeZipImageToStorage(ZipArchive $zip, string $mediaZipPath, StorageService $storage): ?string {
        $ext = strtolower(pathinfo($mediaZipPath, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowedExts, true)) {
            return null;
        }
        $imgData = $zip->getFromName($mediaZipPath);
        if ($imgData === false || $imgData === '') {
            return null;
        }

        $tmpImg = sys_get_temp_dir() . '/xlsx_qimg_' . uniqid() . '.' . $ext;
        if (@file_put_contents($tmpImg, $imgData) === false) {
            return null;
        }

        $res = $storage->storeUpload([
            'name' => basename($mediaZipPath),
            'tmp_name' => $tmpImg,
            'error' => UPLOAD_ERR_OK,
            'size' => strlen($imgData)
        ], 'Exam_Banks', 'Question_Images', $allowedExts);

        @unlink($tmpImg);
        return (!empty($res['success']) && !empty($res['path'])) ? $res['path'] : null;
    }
}
