<?php
namespace XoopsModules\Roki_grades;

/**
 * 上傳教育局用的 CSV：學號、科目代號、平時、定期，沒有標題列。
 * 只輸出兩項成績，不套用日常與定期比例、節數或臺南市加權（教育局系統自行計算）；只有合併的科目先依節數平均成一科。
 */
final class Upload
{
    /** [年級][科目編號] => 代號；與通知單設定存在同一欄，建立新學期時一併沿用。 */
    private static function codes(array $term): array
    {
        return Notice::settings($term)['codes'] ?? [];
    }

    /**
     * 上傳用的科目：設定為合併的科目（七、八年級的綜合）是一科，其餘各自一科。
     * @return array 第一個科目編號 => [ids, name, code]
     */
    public static function groups(array $rules, array $codes): array
    {
        $keys = $groups = [];
        foreach ($rules as $id => $rule) { $keys[$rule['merge'] === '' ? 's' . $id : 'm' . $rule['merge']][] = $id; }
        foreach ($keys as $ids) {
            $first = $rules[$ids[0]];
            // 合併的科目共用一個代號，任何一科存過都算。
            $groups[$ids[0]] = ['ids' => $ids, 'name' => count($ids) > 1 ? $first['merge'] : $first['name'],
                'code' => (string)(array_values(array_intersect_key($codes, array_flip($ids)))[0] ?? '')];
        }
        return $groups;
    }

    /**
     * 後台儲存各年級的科目名稱與代號。名稱在該年級的段考全部鎖定後不能改；代號不影響成績，鎖定後仍可修改，空白代表該科不上傳。
     * @param array $titles [年級][科目編號] => 名稱；$form [年級][合併組的第一個科目編號] => 代號
     */
    public static function save(int $termId, array $titles, array $form): void
    {
        if (!Access::isAdmin()) { throw Failure::of('denied'); }
        Db::transaction(static function () use ($termId, $titles, $form) {
            $term = Terms::hold($termId);
            $codes = [];
            foreach (self::subjects($term) as $grade => $rules) {
                if (!Periods::closed($term, $grade)) { Subjects::rename($term, $grade, is_array($titles[$grade] ?? null) ? $titles[$grade] : []); }
                foreach (self::groups($rules, []) as $id => $group) {
                    $code = $form[$grade][$id] ?? '';
                    if (!is_string($code)) { throw Failure::of('denied'); }
                    $code = trim($code);
                    if ($code === '') { continue; }
                    if (!preg_match('/^[1-9]\d{0,3}$/D', $code)) { throw Failure::of('upload_code_invalid', $grade, $group['name']); }
                    if (in_array($code, $codes[$grade] ?? [], true)) { throw Failure::of('upload_code_same', $grade, $code); }
                    $codes[$grade][$id] = $code;
                }
            }
            Notice::store($termId, ['codes' => $codes] + (json_decode((string)$term['notice'], true) ?: []));
            Db::audit('rules', $termId . ': codes ' . implode(' ', array_map(static fn($grade, $list) => $grade . '=' . count($list), array_keys($codes), $codes)));
        });
    }

    /** 有開課的各年級科目。 */
    public static function subjects(array $term): array
    {
        [$from, $to] = Subjects::LEVELS[$term['level']];
        $grades = [];
        foreach (range($from, $to) as $grade) { $grades[$grade] = Subjects::of_grade($term, $grade); }
        return array_filter($grades);
    }

    /** 後台：每個年級一張表，合併的科目只有第一列填代號。 */
    public static function form(array $term): array
    {
        $codes = self::codes($term);
        $grades = [];
        foreach (self::subjects($term) as $grade => $rules) {
            $rows = [];
            foreach (self::groups($rules, $codes[$grade] ?? []) as $first => $group) {
                foreach ($group['ids'] as $id) {
                    $rows[] = ['id' => $id, 'base' => $rules[$id]['base'], 'name' => $rules[$id]['name'], 'first' => $id === $first, 'merged' => count($group['ids']) > 1,
                        'label' => $group['name'], 'code' => $group['code']];
                }
            }
            $grades[] = ['grade' => $grade, 'locked' => Periods::closed($term, $grade), 'rows' => $rows];
        }
        return $grades;
    }

    /** 前台下載區：各年級還沒有代號的科目。 */
    public static function gaps(array $term): array
    {
        $codes = self::codes($term);
        $lines = [];
        foreach (self::subjects($term) as $grade => $rules) {
            $names = array_column(array_filter(self::groups($rules, $codes[$grade] ?? []), static fn($group) => $group['code'] === ''), 'name');
            if ($names) { $lines[] = Page::l('upload_empty', $grade, implode('、', $names)); }
        }
        return $lines;
    }

    /** 整數，四捨五入；缺考以 0 分計，免計與未登錄完為空白。 */
    private static function value(array $result): string
    {
        return $result['state'] === Calculator::OK ? Notice::mean([$result['value']], 0) : '';
    }

    /**
     * @param array $groups 見 groups()
     * @return array{rows:array,missing:array} missing 為 班級 => 未登錄完的格數
     */
    public static function rows(array $reports, int $scope, array $groups): array
    {
        $rows = $missing = [];
        $groups = array_filter($groups, static fn($group) => $group['code'] !== '');
        usort($groups, static fn($a, $b) => (int)$a['code'] <=> (int)$b['code']);
        foreach ($reports as $report) {
            $regular = Notice::regular($report['components'], $scope);
            foreach ($report['students'] as $student) {
                foreach ($groups as $group) {
                    $daily = $exam = [];
                    foreach (array_intersect_key($student['subjects'], array_flip($group['ids'])) as $subject) {
                        $daily[] = ($regular ? Calculator::subject($regular, $subject['regular'], 2) : ['state' => Calculator::INCOMPLETE, 'value' => null]) + ['periods' => $subject['periods']];
                        $exam[] = $subject['exams'][$scope] + ['periods' => $subject['periods']];
                    }
                    if (!$exam) { continue; }
                    $pair = [Calculator::weighted($daily, 2), Calculator::weighted($exam, 2)];
                    foreach ($pair as $result) {
                        if ($result['state'] === Calculator::INCOMPLETE) { $missing[$report['class']['name']] = ($missing[$report['class']['name']] ?? 0) + 1; }
                    }
                    $rows[] = [$student['student_no'], $group['code'], self::value($pair[0]), self::value($pair[1])];
                }
            }
        }
        return ['rows' => $rows, 'missing' => $missing];
    }

    /** UTF-8 含 BOM、CRLF，與教育局上傳檔的格式一致。 */
    public static function csv(array $rows): string
    {
        $quote = static fn($text) => preg_match('/[",\r\n]/', $text) ? '"' . str_replace('"', '""', $text) . '"' : $text;
        return "\xEF\xBB\xBF" . implode('', array_map(static fn($row) => implode(',', array_map($quote, $row)) . "\r\n", $rows));
    }

    /** @param array $target 見 Access::notice()；$blank 為 true 時允許未登錄完的成績留空 */
    public static function download(array $target, int $scope, bool $blank): void
    {
        ['term' => $term, 'grade' => $grade, 'class' => $classId] = $target;
        $exams = array_values(array_filter(Terms::components((int)$term['id']), static fn($component) => (int)$component['is_exam'] === 1));
        $number = array_search($scope, array_map('intval', array_column($exams, 'id')), true);
        if ($number === false) { throw Failure::of('denied'); }
        $codes = self::codes($term)[$grade] ?? [];
        $groups = self::groups(Subjects::of_grade($term, $grade), $codes);
        if (!array_filter(array_column($groups, 'code'))) { throw Failure::of('upload_no_code', $grade); }
        $classes = array_values(array_filter(Db::rows('SELECT * FROM {classes} WHERE term_id=? AND grade=? ORDER BY name', (int)$term['id'], $grade),
            static fn($class) => !$classId || (int)$class['id'] === $classId));
        $data = $classes ? self::rows(Gradebook::reports($classes, $term), $scope, $groups) : ['rows' => [], 'missing' => []];
        if (!$data['rows']) { throw Failure::of('notice_none'); }
        if ($data['missing'] && !$blank) {
            throw Failure::of('upload_missing', array_sum($data['missing']), implode('、', array_map(static fn($name, $n) => Page::l('upload_missing_class', $name, $n), array_keys($data['missing']), $data['missing'])));
        }
        Sheet::send(Page::l('upload_file', $term['school_year'], $term['semester'], $number + 1, $classId ? $classes[0]['name'] : Page::l('upload_grade', $grade)) . '.csv',
            'text/csv; charset=utf-8', self::csv($data['rows']));
    }
}
