<?php
namespace XoopsModules\Roki_grades;

/**
 * 段考成績單、臺南市成績單、名次、組距與班級比較。
 * 範圍（scope）為某一次定期評量的項目編號，0 代表學期成績；種類（kind）exam 為段考加權，city 為臺南市加權。
 * 兩種加權以總分排名，學期以總平均排名；同分並列，後面的名次跳過。
 */
final class Ranking
{
    public const KINDS = ['exam', 'city'];
    private const MIN = 5;
    /** 組距下限（百分之一分）。 */
    private const BANDS = [9000, 8000, 7000, 6000, 5000, 4000, 0];

    /** 可選的範圍。 */
    public static function scopes(array $report): array
    {
        $scopes = [['id' => 0, 'name' => Page::l('final'), 'published' => (int)$report['term']['final_published']]];
        foreach ($report['components'] as $component) {
            if ((int)$component['is_exam']) { $scopes[] = ['id' => (int)$component['id'], 'name' => $component['name'], 'published' => (int)$component['published']]; }
        }
        return $scopes;
    }

    /** 某範圍的總成績項目；沒有考科時不列段考加權。 */
    private static function totals(array $report, int $scope): array
    {
        if ($scope === 0) { return ['overall']; }
        foreach ($report['courses'] as $course) { if ($report['rules'][$course['subject_id']]['is_exam']) { return self::KINDS; } }
        return ['city'];
    }

    /** 一位學生在某範圍的結果。鍵：s＋科目為定期或學期成績，w＋科目為考科筆試，其餘為總成績。 */
    private static function results(array $report, array $student, int $scope): array
    {
        $results = [];
        foreach ($report['courses'] as $course) {
            $sid = $course['subject_id'];
            $subject = $student['subjects'][$sid];
            $results['s' . $sid] = $scope === 0 ? $subject : $subject['exams'][$scope];
            if ($scope !== 0 && $report['rules'][$sid]['is_exam']) { $results['w' . $sid] = $subject['written'][$scope]; }
        }
        foreach (self::totals($report, $scope) as $key) { $results[$key] = $scope === 0 ? $student['overall'] : $student['totals'][$scope][$key]; }
        return $results;
    }

    /** 全年級統計：[scope][鍵][班級編號][學生編號] => [分數, 排名用分數或 null（不排名）] */
    public static function grade(array $term, int $grade): array
    {
        $classes = Db::rows('SELECT * FROM {classes} WHERE term_id=? AND grade=? ORDER BY name', (int)$term['id'], $grade);
        $values = [];
        foreach (Gradebook::reports($classes, $term) as $report) {
            foreach (self::scopes($report) as $scope) {
                foreach ($report['students'] as $student) {
                    foreach (self::results($report, $student, $scope['id']) as $key => $result) {
                        if ($result['state'] !== Calculator::OK) { continue; }
                        $values[$scope['id']][$key][(int)$report['class']['id']][(int)$student['id']] = [$result['value'], ($result['ranked'] ?? true) ? $result['sum'] ?? $result['value'] : null];
                    }
                }
            }
        }
        return ['classes' => $classes, 'values' => $values];
    }

    private static function above(array $values, int $mine): int
    {
        return 1 + count(array_filter($values, static fn($value) => $value > $mine));
    }

    /** @return array{0:string,1:string} 班排、校排；不排名者為「不排」，尚無成績者為空字串 */
    private static function ranks(array $groups, int $classId, int $studentId, int $min = 1): array
    {
        $mine = $groups[$classId][$studentId] ?? null;
        if ($mine === null) { return ['', '']; }
        if ($mine[1] === null) { return [Page::l('rank_none'), Page::l('rank_none')]; }
        $lists = array_map(static fn($group) => array_filter(array_column($group, 1), 'is_int'), $groups);
        $all = array_merge(...array_values($lists));
        return [count($lists[$classId]) < $min ? '—' : (string)self::above($lists[$classId], $mine[1]), count($all) < $min ? '—' : (string)self::above($all, $mine[1])];
    }

    private static function cell(string $text, bool $failed = false): array
    {
        return ['text' => $text, 'failed' => $failed];
    }

    /** 導師班總表：標題列與各學生資料，畫面與 Excel 共用。 */
    public static function table(array $report, array $stats, int $scope): array
    {
        $heads = [];
        foreach ($report['courses'] as $course) {
            if ($scope !== 0 && $report['rules'][$course['subject_id']]['is_exam']) {
                foreach (['written', 'diverse', 'exam_score'] as $part) { $heads[] = $course['subject'] . ' ' . Page::l($part); }
            } else { $heads[] = $course['subject']; }
        }
        if ($scope === 0) { foreach (array_keys($report['domains']) as $domain) { $heads[] = Page::l('domain_column', $domain); } }
        $totals = self::totals($report, $scope);
        foreach ($totals as $key) {
            if ($scope !== 0) { $heads[] = Page::l($key . '_total'); }
            array_push($heads, Page::l($key . '_average'), Page::l('rank_class'), Page::l('rank_school'));
        }
        $rows = [];
        foreach ($report['students'] as $student) {
            $cells = [];
            $results = self::results($report, $student, $scope);
            foreach ($report['courses'] as $course) {
                if ($scope !== 0 && $report['rules'][$course['subject_id']]['is_exam']) {
                    foreach ($student['subjects'][$course['subject_id']]['cells'][$scope]['parts'] as $text) { $cells[] = self::cell($text); }
                }
                $cells[] = self::cell(Gradebook::resultText($results['s' . $course['subject_id']]));
            }
            if ($scope === 0) { foreach ($student['domains'] as $domain) { $cells[] = self::cell(Gradebook::resultText($domain), $domain['failed']); } }
            foreach ($totals as $key) {
                if ($scope !== 0) { $cells[] = self::cell(Calculator::text($results[$key]['sum'] ?? null)); }
                $cells[] = self::cell(Gradebook::resultText($results[$key]));
                foreach (self::ranks($stats['values'][$scope][$key] ?? [], (int)$report['class']['id'], (int)$student['id']) as $rank) { $cells[] = self::cell($rank); }
            }
            $rows[] = ['seat_no' => $student['seat_no'], 'student_no' => $student['student_no'], 'name' => $student['name'], 'cells' => $cells];
        }
        return ['heads' => $heads, 'rows' => $rows];
    }

    /** 導師班總表的 Excel 內容；首列為標題。 */
    public static function export(array $table): array
    {
        $rows = [array_merge([Page::l('seat'), Page::l('student_no'), Page::l('name')], $table['heads'])];
        foreach ($table['rows'] as $row) {
            $rows[] = array_merge([(int)$row['seat_no'], $row['student_no'], $row['name']], array_map([Gradebook::class, 'number'], array_column($row['cells'], 'text')));
        }
        return $rows;
    }

    /** 各科班排名：各班平均在同年級中的名次。$mode 為 own 時只回傳自己班，其他班的數值不送進樣板。 */
    public static function classes(array $report, array $stats, int $scope, string $mode): ?array
    {
        if ($mode === 'none') { return null; }
        $own = (int)$report['class']['id'];
        $names = [];
        $table = [];
        $keys = [];
        foreach ($report['courses'] as $course) { $keys['s' . $course['subject_id']] = $course['subject']; }
        foreach (self::totals($report, $scope) as $key) { $keys[$key] = Page::l($key . '_total'); }
        foreach ($keys as $key => $name) {
            $names[] = $name;
            $averages = [];
            foreach ($stats['values'][$scope][$key] ?? [] as $classId => $values) {
                $n = count($values);
                $averages[$classId] = intdiv(2 * array_sum(array_column($values, 0)) + $n, 2 * $n);
            }
            foreach ($stats['classes'] as $class) {
                $id = (int)$class['id'];
                if ($mode !== 'all' && $id !== $own) { continue; }
                $table[$id] ??= ['name' => $class['name'], 'own' => $id === $own, 'cells' => []];
                $table[$id]['cells'][] = isset($averages[$id])
                    ? ['average' => Calculator::text($averages[$id]), 'rank' => self::above($averages, $averages[$id]), 'total' => count($averages)] : ['average' => '', 'rank' => '', 'total' => 0];
            }
        }
        return ['names' => $names, 'rows' => array_values($table)];
    }

    /** 學期總平均的班排與校排；依「科目與排名」設定，不開放者為空字串。 */
    public static function overall(array $report, ?array $stats, int $studentId): array
    {
        $allowed = Subjects::family($report['term']);
        $ranks = $stats ? self::ranks($stats['values'][0]['overall'] ?? [], (int)$report['class']['id'], $studentId, self::MIN) : ['', ''];
        return ['class' => in_array('class', $allowed, true) ? $ranks[0] : '', 'school' => in_array('school', $allowed, true) ? $ranks[1] : ''];
    }

    /**
     * 一位學生的段考與臺南市成績單。只列已公布的段考；名次與組距依「科目與排名」設定。
     * @param array|null $stats 沒有開放任何名次項目時不必計算，傳 null
     */
    public static function sheets(array $report, ?array $stats, int $studentId): array
    {
        $sheets = [];
        $student = array_column($report['students'], null, 'id')[$studentId];
        foreach (self::scopes($report) as $scope) {
            if ($scope['id'] === 0 || !$scope['published']) { continue; }
            foreach (self::totals($report, $scope['id']) as $kind) { $sheets[] = self::sheet($report, $stats, $student, $scope, $kind); }
        }
        return $sheets;
    }

    /** 從 sheets() 的結果取出指定的一張；取不到即拒絕，未公布的自然不在其中。 */
    public static function pick(array $sheets, int $scope, string $kind): array
    {
        foreach ($sheets as $sheet) { if ($sheet['scope'] === $scope && $sheet['kind'] === $kind) { return $sheet; } }
        throw Failure::of('denied');
    }

    private static function sheet(array $report, ?array $stats, array $student, array $scope, string $kind): array
    {
        $allowed = Subjects::family($report['term']);
        $classId = (int)$report['class']['id'];
        $values = $stats['values'][$scope['id']] ?? [];
        $total = $student['totals'][$scope['id']][$kind];
        $show = $stats && in_array('band', $allowed, true);
        $rows = [];
        foreach ($total['lines'] as $line) {
            $merged = count($line['keys']) > 1;
            foreach ($line['keys'] as $sid) {
                $cell = $student['subjects'][$sid]['cells'][$scope['id']];
                $rows[] = ['name' => $report['rules'][$sid]['name'], 'group' => false, 'parts' => $kind === 'city' ? $cell['parts'] : [], 'score' => $kind === 'exam' ? $cell['parts'][0] : $cell['text'],
                    'weight' => $merged ? '' : Calculator::text($line['weight']), 'weighted' => $merged ? '' : Calculator::text($line['weighted']),
                    'bands' => $show ? self::bands($values[($kind === 'exam' ? 'w' : 's') . $sid] ?? [], $classId, (int)$student['id']) : []];
            }
            if ($merged) {
                $rows[] = ['name' => Page::l('merged', $line['name']), 'group' => true, 'parts' => [], 'score' => Calculator::text($line['value']),
                    'weight' => Calculator::text($line['weight']), 'weighted' => Calculator::text($line['weighted']), 'bands' => []];
            }
        }
        $ranks = self::ranks($values[$kind] ?? [], $classId, (int)$student['id'], self::MIN);
        return ['scope' => $scope['id'], 'kind' => $kind, 'title' => $scope['name'] . ' ' . Page::l($kind . '_sheet'), 'rows' => $rows, 'labels' => $show ? self::labels() : [],
            'student_no' => $student['student_no'], 'name' => $student['name'], 'seat_no' => $student['seat_no'], 'class' => $report['class']['name'], 'term' => $report['term']['label'],
            'sum' => Calculator::text($total['sum'] ?? null), 'average' => Gradebook::resultText($total),
            'bands' => $show ? self::bands($values[$kind] ?? [], $classId, (int)$student['id']) : [],
            'rank_class' => $stats && in_array('class', $allowed, true) ? $ranks[0] : '', 'rank_school' => $stats && in_array('school', $allowed, true) ? $ranks[1] : ''];
    }

    public static function band(int $value): int
    {
        foreach (self::BANDS as $i => $floor) { if ($value >= $floor) { return $i; } }
        return count(self::BANDS) - 1;
    }

    private static function counts(array $values): array
    {
        $counts = array_fill(0, count(self::BANDS), 0);
        foreach ($values as [$value]) { $counts[self::band($value)]++; }
        return $counts;
    }

    /** 各組距的班上與全年級人數；本人沒有成績或班上人數過少時為空陣列，避免反推個人成績。 */
    private static function bands(array $groups, int $classId, int $studentId): array
    {
        if (!isset($groups[$classId][$studentId]) || count($groups[$classId]) < self::MIN) { return []; }
        $all = self::counts(array_merge(...array_map('array_values', array_values($groups))));
        $mine = self::band($groups[$classId][$studentId][0]);
        $cells = [];
        foreach (self::counts($groups[$classId]) as $i => $count) { $cells[] = ['class' => $count, 'school' => $all[$i], 'mine' => $i === $mine]; }
        return $cells;
    }

    private static function labels(): array
    {
        $labels = [];
        foreach (self::BANDS as $i => $floor) {
            $labels[] = $i === 0 ? Page::l('band_top', intdiv($floor, 100)) : ($floor === 0 ? Page::l('band_bottom', intdiv(self::BANDS[$i - 1], 100))
                : Page::l('band_range', intdiv($floor, 100), intdiv(self::BANDS[$i - 1], 100) - 1));
        }
        return $labels;
    }
}
