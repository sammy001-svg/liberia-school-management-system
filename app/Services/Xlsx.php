<?php
/**
 * Writes a real .xlsx worksheet, with no library.
 *
 * A spreadsheet renamed from CSV or from an HTML table makes Excel warn the
 * person that the file is not what it claims to be — not what you want on a
 * document going to a board or an auditor. An .xlsx is a zip of XML, and
 * PHP ships ZipArchive, so the genuine article costs little more than the fake.
 *
 * One sheet, a title line, a bold header row, text and numbers typed properly so
 * totals can be added in Excel, and sensible column widths.
 */
class Xlsx {

    /** Style slots declared in styles.xml below, in this order. */
    private const S_DEFAULT = 0;
    private const S_TITLE   = 1;
    private const S_HEADER  = 2;
    private const S_MONEY   = 3;
    private const S_BOLD    = 4;
    private const S_MONEY_B = 5;

    /**
     * Send the file to the browser and stop.
     *
     * $columns: [['label' => 'Date', 'width' => 14, 'money' => false], ...]
     * $rows:    list of flat arrays, one value per column.
     * $totals:  an optional final row, shown in bold.
     */
    /** Build the workbook at $path. Returns false if the zip could not be opened. */
    public static function save(string $path, string $title, string $subtitle,
                                array $columns, array $rows, array $totals = []): bool {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) { return false; }
        $zip->addFromString('[Content_Types].xml', self::contentTypes());
        $zip->addFromString('_rels/.rels', self::rels());
        $zip->addFromString('xl/workbook.xml', self::workbook($title));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels());
        $zip->addFromString('xl/styles.xml', self::styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::sheetXml($title, $subtitle, $columns, $rows, $totals));
        return $zip->close();
    }

    public static function download(string $filename, string $title, string $subtitle,
                                    array $columns, array $rows, array $totals = []): void {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        if (!self::save($tmp, $title, $subtitle, $columns, $rows, $totals)) {
            @unlink($tmp);
            http_response_code(500);
            echo 'The spreadsheet could not be prepared.';
            exit;
        }

        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($tmp));
        header('Cache-Control: max-age=0');
        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    private static function col(int $i): string {
        $s = '';
        for ($n = $i; $n >= 0; $n = intdiv($n, 26) - 1) { $s = chr(65 + $n % 26) . $s; }
        return $s;
    }

    private static function esc(string $v): string {
        return htmlspecialchars($v, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** One cell: numbers as numbers so Excel can total them, everything else as text. */
    private static function cell(string $ref, $value, bool $money, int $style): string {
        if ($money || (is_numeric($value) && !is_string($value))) {
            $n = is_numeric($value) ? (float)$value : 0;
            return sprintf('<c r="%s" s="%d"><v>%s</v></c>', $ref, $style, rtrim(rtrim(number_format($n, 4, '.', ''), '0'), '.') ?: '0');
        }
        $text = (string)$value;
        if ($text === '') { return sprintf('<c r="%s" s="%d"/>', $ref, $style); }
        return sprintf('<c r="%s" s="%d" t="inlineStr"><is><t xml:space="preserve">%s</t></is></c>',
                       $ref, $style, self::esc($text));
    }

    private static function sheetXml(string $title, string $subtitle, array $columns, array $rows, array $totals): string {
        $nCols = count($columns);
        $cols  = '';
        foreach ($columns as $i => $c) {
            $cols .= sprintf('<col min="%d" max="%d" width="%s" customWidth="1"/>',
                             $i + 1, $i + 1, (float)($c['width'] ?? 16));
        }

        $r = 1; $body = '';
        $body .= '<row r="' . $r . '" ht="20" customHeight="1">'
               . self::cell('A' . $r, $title, false, self::S_TITLE) . '</row>'; $r++;
        if ($subtitle !== '') {
            $body .= '<row r="' . $r . '">' . self::cell('A' . $r, $subtitle, false, self::S_DEFAULT) . '</row>'; $r++;
        }
        $r++; // one blank line before the table

        $head = '<row r="' . $r . '">';
        foreach ($columns as $i => $c) {
            $head .= self::cell(self::col($i) . $r, (string)($c['label'] ?? ''), false, self::S_HEADER);
        }
        $body .= $head . '</row>';
        $headerRow = $r;
        $r++;

        foreach ($rows as $row) {
            $line = '<row r="' . $r . '">';
            for ($i = 0; $i < $nCols; $i++) {
                $money = !empty($columns[$i]['money']);
                $line .= self::cell(self::col($i) . $r, $row[$i] ?? '', $money, $money ? self::S_MONEY : self::S_DEFAULT);
            }
            $body .= $line . '</row>';
            $r++;
        }

        if ($totals) {
            $line = '<row r="' . $r . '">';
            for ($i = 0; $i < $nCols; $i++) {
                $money = !empty($columns[$i]['money']);
                $line .= self::cell(self::col($i) . $r, $totals[$i] ?? '', $money,
                                    $money ? self::S_MONEY_B : self::S_BOLD);
            }
            $body .= $line . '</row>';
            $r++;
        }

        $lastCol = self::col(max(0, $nCols - 1));
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
             . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
             . '<sheetPr><outlinePr summaryBelow="1"/></sheetPr>'
             . '<cols>' . $cols . '</cols>'
             . '<sheetData>' . $body . '</sheetData>'
             . sprintf('<autoFilter ref="A%d:%s%d"/>', $headerRow, $lastCol, max($headerRow, $r - 1))
             . '</worksheet>';
    }

    private static function contentTypes(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
             . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
             . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
             . '<Default Extension="xml" ContentType="application/xml"/>'
             . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
             . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
             . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
             . '</Types>';
    }

    private static function rels(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
             . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
             . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
             . '</Relationships>';
    }

    private static function workbook(string $title): string {
        $name = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]+/', ' ', $title) ?: 'Sheet1', 0, 31);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
             . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
             . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
             . '<sheets><sheet name="' . self::esc($name) . '" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private static function workbookRels(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
             . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
             . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
             . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
             . '</Relationships>';
    }

    /** Six cellXfs, in the order of the S_* constants above. */
    private static function styles(): string {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
             . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
             . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
             . '<fonts count="3">'
             . '<font><sz val="11"/><name val="Calibri"/></font>'
             . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
             . '<font><b/><sz val="14"/><name val="Calibri"/></font>'
             . '</fonts>'
             . '<fills count="3">'
             . '<fill><patternFill patternType="none"/></fill>'
             . '<fill><patternFill patternType="gray125"/></fill>'
             . '<fill><patternFill patternType="solid"><fgColor rgb="FFEFF3F9"/><bgColor indexed="64"/></patternFill></fill>'
             . '</fills>'
             . '<borders count="2"><border/>'
             . '<border><bottom style="thin"><color rgb="FFBFC8D4"/></bottom></border></borders>'
             . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
             . '<cellXfs count="6">'
             . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'                                   // default
             . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'                      // title
             . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' // header
             . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'            // money
             . '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"/>'      // bold
             . '<xf numFmtId="164" fontId="1" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>' // bold money
             . '</cellXfs>'
             . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
             . '</styleSheet>';
    }
}
