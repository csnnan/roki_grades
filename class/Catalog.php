<?php
namespace XoopsModules\Roki_grades;

/**
 * 學校在好成績系統使用的科目代碼檔：匯入後依名稱帶入各年級的科目代號，並可用相同欄位輸出供好成績匯入。
 * 代碼由各校自訂，程式不內建；存在 terms.notice 的 catalog，建立新學期時沿用。
 */
final class Catalog
{
    /** 欄位 => 長度上限；順序即檔案欄位順序。 */
    private const FIELDS = ['code' => 4, 'name' => 20, 'short' => 10, 'english' => 60, 'domain_code' => 4, 'domain' => 20, 'domain_short' => 10];
    private const MAX_ROWS = 100;

    /** @return array 欄位 => 可接受的標題；第一個用於輸出 */
    private static function titles(): array
    {
        return array_combine(array_keys(self::FIELDS), array_map(static fn($names) => explode(',', $names), explode('|', Page::l('catalog_columns'))));
    }

    public static function columns(): array
    {
        return array_column(self::titles(), 0);
    }

    /** @return array 每列以 FIELDS 為鍵 */
    public static function get_all(array $term): array
    {
        return array_map(static fn($row) => array_combine(array_keys(self::FIELDS), $row), Notice::settings($term)['catalog'] ?? []);
    }

    /** 依全名、簡稱、別名的順序找代碼；找不到為空字串。 */
    public static function match(array $catalog, string $name): string
    {
        foreach (['name', 'short'] as $key) {
            foreach ($catalog as $row) { if ($row[$key] === $name) { return $row['code']; } }
        }
        $label = Notice::subject($name);
        foreach ($catalog as $row) { if (in_array($label, [Notice::subject($row['name']), $row['short']], true)) { return $row['code']; } }
        return '';
    }

    private static function check(array $record): array
    {
        $row = [];
        foreach (self::FIELDS as $key => $length) {
            $row[$key] = $record[$key] ?? '';
            if (mb_strlen($row[$key], 'UTF-8') > $length) { throw Failure::of('field_long', self::titles()[$key][0], $length); }
        }
        if (!preg_match('/^[1-9]\d{0,3}$/D', $row['code'])) { throw Failure::of('catalog_code'); }
        if ($row['name'] === '') { throw Failure::of('field_required', self::titles()['name'][0]); }
        if (!preg_match('/^\d{0,4}$/D', $row['domain_code'])) { throw Failure::of('catalog_domain'); }
        return $row;
    }

    /** @return array 檢查後的各列；任何一列有誤就整份不收 */
    public static function parse(array $rows): array
    {
        $catalog = $errors = [];
        foreach (Sheet::records($rows, self::titles(), ['code', 'name']) as $number => $record) {
            // 只刪去內容、保留格線的空白列略過。
            if (implode('', $record) === '') { continue; }
            try {
                $row = self::check($record);
                if (isset($catalog[$row['code']])) { throw Failure::of('catalog_same', $row['code']); }
                $catalog[$row['code']] = $row;
            } catch (Failure $e) { $errors[] = Page::l('row_error', $number, $e->getMessage()); }
            if (count($errors) >= 30) { break; }
        }
        if ($errors) { throw new Failure(Page::l('import_rejected') . "\n" . implode("\n", $errors)); }
        if (count($catalog) > self::MAX_ROWS) { throw Failure::of('file_rows', self::MAX_ROWS); }
        return array_values($catalog);
    }

    /** 對得到的科目改用檔案的代碼；對不到的保留原代號，除非已被其他科目使用。不影響成績，段考鎖定後仍可匯入。 */
    public static function import(int $termId, array $rows): array
    {
        if (!Access::isAdmin()) { throw Failure::of('denied'); }
        $catalog = self::parse($rows);
        return Db::transaction(static function () use ($termId, $catalog) {
            $term = Terms::hold($termId);
            $old = Notice::settings($term)['codes'] ?? [];
            $codes = [];
            $filled = 0;
            foreach (Upload::subjects($term) as $grade => $rules) {
                $groups = Upload::groups($rules, $old[$grade] ?? []);
                $codes[$grade] = [];
                foreach ($groups as $id => $group) {
                    $code = self::match($catalog, $group['name']);
                    if ($code !== '' && !in_array($code, $codes[$grade], true)) { $codes[$grade][$id] = $code; $filled++; }
                }
                foreach ($groups as $id => $group) {
                    if (!isset($codes[$grade][$id]) && $group['code'] !== '' && !in_array($group['code'], $codes[$grade], true)) { $codes[$grade][$id] = $group['code']; }
                }
            }
            Notice::store($termId, ['codes' => $codes, 'catalog' => array_map('array_values', $catalog)] + (json_decode((string)$term['notice'], true) ?: []));
            Db::audit('rules', $termId . ': catalog rows=' . count($catalog) . ' codes=' . $filled);
            return [count($catalog), $filled];
        });
    }

    /** 欄位與匯入檔相同；代碼為數字格。 */
    public static function sheet(array $catalog): array
    {
        $rows = [self::columns()];
        foreach ($catalog as $row) {
            foreach (['code', 'domain_code'] as $key) { if ($row[$key] !== '') { $row[$key] = (int)$row[$key]; } }
            $rows[] = array_values($row);
        }
        return $rows;
    }

    public static function download(array $term): void
    {
        $catalog = self::get_all($term);
        if (!$catalog) { throw Failure::of('catalog_none'); }
        Sheet::download(Page::l('catalog_file', $term['school_year'], $term['semester']), self::sheet($catalog));
    }
}
