<?php
namespace XoopsModules\Roki_grades;

/** 讀取 XLSX／CSV 第一張工作表，並輸出 XLSX。 */
final class Sheet
{
    private const MAX_FILE = 5242880;
    private const MAX_XML = 41943040;
    private const MAX_ROWS = 5000;
    private const MAX_COLUMNS = 60;
    private const MAX_SHEETS = 20;

    /** @return array<int,array<int,string>> 以實際列號為鍵 */
    // 名冊與成績含個資，只在記憶體解析後即丟棄；TadUpFiles 會把原檔留在 uploads，因此不採用（見 docs/spec.md）。
    public static function upload(string $field): array
    {
        return self::read(self::received($field));
    }

    /** 所有工作表：[名稱 => 列]；CSV 只有一張。 */
    public static function uploadAll(string $field): array
    {
        return self::readAll(self::received($field));
    }

    private static function received(string $field): string
    {
        $file = $_FILES[$field] ?? null;
        if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || $file['error'] !== UPLOAD_ERR_OK
            || !is_uploaded_file($file['tmp_name'])) {
            throw Failure::of('file_missing');
        }
        return $file['tmp_name'];
    }

    public static function read(string $path): array
    {
        $sheets = self::load($path, 1);
        $rows = reset($sheets);
        if (count($rows) < 2) { throw Failure::of('file_empty'); }
        return $rows;
    }

    public static function readAll(string $path): array
    {
        return self::load($path, self::MAX_SHEETS);
    }

    private static function load(string $path, int $limit): array
    {
        if (filesize($path) > self::MAX_FILE) { throw Failure::of('file_large'); }
        $head = (string)file_get_contents($path, false, null, 0, 4);
        if ($head === "\xD0\xCF\x11\xE0") { throw Failure::of('file_xls'); }
        $sheets = $head === "PK\x03\x04" ? self::xlsx($path, $limit) : [self::csv((string)file_get_contents($path))];
        return array_map(static fn($rows) => array_filter($rows, static fn($row) => implode('', $row) !== ''), $sheets);
    }

    private static function csv(string $data): array
    {
        if (strncmp($data, "\xEF\xBB\xBF", 3) === 0) { $data = substr($data, 3); }
        if (!mb_check_encoding($data, 'UTF-8')) {
            if (!mb_check_encoding($data, 'CP950')) { throw Failure::of('file_encoding'); }
            $data = mb_convert_encoding($data, 'UTF-8', 'CP950');
        }
        if (strpos($data, "\0") !== false) { throw Failure::of('file_invalid'); }
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, $data);
        rewind($stream);
        $rows = [];
        $number = 0;
        while (($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
            if (++$number > self::MAX_ROWS) { throw Failure::of('file_rows', self::MAX_ROWS); }
            $rows[$number] = array_map(static fn($v) => self::clean((string)$v), array_slice($row, 0, self::MAX_COLUMNS));
        }
        fclose($stream);
        return $rows;
    }

    private static function clean(string $value): string
    {
        // 含全形空白與不換行空白。
        return (string)preg_replace('/^[\s\x{00A0}\x{3000}]+|[\s\x{00A0}\x{3000}]+$/u', '', $value);
    }

    private static function xml(\ZipArchive $zip, string $name, bool $required = true): ?\SimpleXMLElement
    {
        $stat = $zip->statName($name);
        if ($stat === false) {
            if ($required) { throw Failure::of('file_invalid'); }
            return null;
        }
        // 限制解壓後大小並拒絕 DTD，防止壓縮炸彈與外部實體。
        if ($stat['size'] > self::MAX_XML) { throw Failure::of('file_large'); }
        $data = $zip->getFromName($name, self::MAX_XML);
        if ($data === false || stripos($data, '<!DOCTYPE') !== false) { throw Failure::of('file_invalid'); }
        $old = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($data, \SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        if ($xml === false) { throw Failure::of('file_invalid'); }
        return $xml;
    }

    private static function richText(\SimpleXMLElement $node): string
    {
        // 只取文字本身，不含注音 rPh。
        $text = '';
        foreach ($node->children() as $name => $child) {
            if ($name === 't') { $text .= (string)$child; } elseif ($name === 'r') { $text .= (string)$child->t; }
        }
        return $text;
    }

    /** @return array [工作表名稱 => 列]，依檔案順序，最多 $limit 張 */
    private static function xlsx(string $path, int $limit): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) { throw Failure::of('file_invalid'); }
        try {
            $workbook = self::xml($zip, 'xl/workbook.xml');
            if (!isset($workbook->sheets->sheet[0])) { throw Failure::of('file_invalid'); }
            $targets = [];
            foreach (self::xml($zip, 'xl/_rels/workbook.xml.rels')->Relationship as $relation) { $targets[(string)$relation['Id']] = (string)$relation['Target']; }
            $shared = [];
            $strings = self::xml($zip, 'xl/sharedStrings.xml', false);
            if ($strings) { foreach ($strings->si as $item) { $shared[] = self::richText($item); } }
            $sheets = [];
            foreach ($workbook->sheets->sheet as $item) {
                if (count($sheets) >= $limit) { break; }
                $target = $targets[(string)$item->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id']] ?? '';
                $sheets[(string)$item['name']] = self::sheetRows(self::xml($zip, $target !== '' && $target[0] === '/' ? substr($target, 1) : 'xl/' . $target), $shared);
            }
            return $sheets;
        } finally {
            $zip->close();
        }
    }

    private static function sheetRows(\SimpleXMLElement $sheet, array $shared): array
    {
        $rows = [];
        $number = 0;
        foreach ($sheet->sheetData->row as $row) {
            $number = isset($row['r']) ? (int)$row['r'] : $number + 1;
            $values = [];
            $column = -1;
            foreach ($row->c as $cell) {
                $column = preg_match('/^([A-Z]{1,3})\d+$/D', (string)$cell['r'], $m) ? self::columnIndex($m[1]) : $column + 1;
                if ($column >= self::MAX_COLUMNS) { continue; }
                $values[$column] = self::clean(self::cell($cell, $shared));
            }
            if (implode('', $values) === '') { continue; }
            if (count($rows) >= self::MAX_ROWS) { throw Failure::of('file_rows', self::MAX_ROWS); }
            $rows[$number] = array_replace(array_fill(0, max(array_keys($values)) + 1, ''), $values);
        }
        return $rows;
    }

    private static function cell(\SimpleXMLElement $cell, array $shared): string
    {
        $type = (string)$cell['t'];
        $value = (string)$cell->v;
        if ($type === 's') { return $shared[(int)$value] ?? ''; }
        if ($type === 'inlineStr') { return self::richText($cell->is); }
        if ($type === 'e') { return $value === '' ? '#ERROR' : $value; }
        if (($type === '' || $type === 'n') && preg_match('/[.eE]/', $value) && is_numeric($value)) {
            // 消除 Excel 儲存的二進位尾數，例如 85.300000000000011。
            return rtrim(rtrim(sprintf('%.6F', (float)$value), '0'), '.');
        }
        return $value;
    }

    private static function columnIndex(string $letters): int
    {
        $index = 0;
        foreach (str_split($letters) as $letter) { $index = $index * 26 + ord($letter) - 64; }
        return $index - 1;
    }

    /** 依標題名稱對應欄位，回傳 [列號 => [鍵 => 值]]。 */
    public static function records(array $rows, array $columns, array $required): array
    {
        $header = array_shift_preserve($rows);
        $map = [];
        foreach ($header as $index => $title) {
            foreach ($columns as $key => $names) {
                if ($title === '' || !in_array($title, (array)$names, true)) { continue; }
                if (isset($map[$key])) { throw Failure::of('column_duplicate', $title); }
                $map[$key] = $index;
            }
        }
        $missing = array_diff($required, array_keys($map));
        if ($missing) {
            throw Failure::of('column_missing', implode('、', array_map(static fn($key) => ((array)$columns[$key])[0], $missing)));
        }
        $records = [];
        foreach ($rows as $number => $row) {
            foreach ($map as $key => $index) { $records[$number][$key] = $row[$index] ?? ''; }
        }
        return $records;
    }

    /**
     * 由網頁複製貼上的表格，可分多次貼在同一張或不同工作表：略過標題之前的列、重複的標題列與空白列。
     * @param array $marks 辨認標題列的欄位鍵；標題內的換行與空白不計
     */
    public static function pasted(array $sheets, array $titles, array $marks): array
    {
        $records = [];
        $marked = array_map(static fn($key) => $titles[$key], $marks);
        foreach ($sheets as $name => $rows) {
            $top = null;
            foreach ($rows as $number => $row) {
                $head = array_map(static fn($value) => (string)preg_replace('/[\s\x{00A0}\x{3000}]+/u', '', $value), $row);
                if (array_diff($marked, $head)) {
                    if ($top === null) { unset($rows[$number]); }
                    continue;
                }
                if ($top === null) { $rows[$number] = $head; $top = $number; } else { unset($rows[$number]); }
            }
            if ($top === null) { continue; }
            foreach (self::records($rows, $titles, array_keys($titles)) as $number => $record) {
                if (implode('', $record) !== '') { $records[$name === array_key_first($sheets) ? $number : $name . '!' . $number] = $record; }
            }
        }
        return $records;
    }

    /** 所有文字以 inlineStr 寫入，Excel 不會把內容當公式執行。 */
    public static function build(array $rows): string
    {
        $xml = '';
        $width = 1;
        foreach (array_values($rows) as $r => $row) {
            $width = max($width, count($row));
            $xml .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($row) as $value) {
                $xml .= is_int($value) || is_float($value) ? '<c s="0"><v>' . $value . '</v></c>'
                    : '<c s="' . ($r === 0 ? 2 : 1) . '" t="inlineStr"><is><t xml:space="preserve">'
                        . htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</t></is></c>';
            }
            $xml .= '</row>';
        }
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $ct = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
        $parts = [
            '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="' . $ct . 'sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="' . $ct . 'worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="' . $ct . 'styles+xml"/></Types>',
            '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="' . $main . '" xmlns:r="' . $rel . '"><sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="' . $rel . '/styles" Target="styles.xml"/></Relationships>',
            // 樣式 1 為文字格式，保留學號開頭的 0。
            'xl/styles.xml' => '<styleSheet xmlns="' . $main . '"><fonts count="2"><font><sz val="12"/></font><font><b/><sz val="12"/></font></fonts>'
                . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
                . '<borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>'
                . '<cellXfs count="3"><xf xfId="0"/><xf numFmtId="49" applyNumberFormat="1" xfId="0"/><xf fontId="1" applyFont="1" xfId="0"/></cellXfs></styleSheet>',
            'xl/worksheets/sheet1.xml' => '<worksheet xmlns="' . $main . '"><cols><col min="1" max="' . $width
                . '" width="14" style="1" customWidth="1"/></cols><sheetData>' . $xml . '</sheetData></worksheet>',
        ];
        $path = tempnam(sys_get_temp_dir(), 'rg');
        try {
            $zip = new \ZipArchive();
            if ($path === false || $zip->open($path, \ZipArchive::OVERWRITE) !== true) { throw new \RuntimeException('Cannot create workbook'); }
            foreach ($parts as $name => $body) { $zip->addFromString($name, $head . $body); }
            if (!$zip->close()) { throw new \RuntimeException('Cannot write workbook'); }
            return (string)file_get_contents($path);
        } finally {
            if ($path !== false) { @unlink($path); }
        }
    }

    public static function download(string $name, array $rows): void
    {
        self::send($name . '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', self::build($rows));
    }

    public static function send(string $file, string $type, string $data): void
    {
        while (ob_get_level() > 0) { ob_end_clean(); }
        header('Content-Type: ' . $type);
        header("Content-Disposition: attachment; filename=\"grades." . pathinfo($file, PATHINFO_EXTENSION) . "\"; filename*=UTF-8''" . rawurlencode($file));
        header('Content-Length: ' . strlen($data));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        echo $data;
        exit;
    }
}

/** 取出第一列但保留其餘列號，讓錯誤訊息對得上 Excel。 */
function array_shift_preserve(array &$rows): array
{
    $key = array_key_first($rows);
    $first = $rows[$key];
    unset($rows[$key]);
    return $first;
}
