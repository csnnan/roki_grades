<?php
namespace XoopsModules\Roki_grades;

/**
 * 段考後發給學生的兩種通知單：exam 為紙筆成績通知單（考科筆試），city 為定期評量成績通知單（八大領域）。
 * 只供校內列印；學生與家長的線上頁面不使用本類別。分數與節數以「百分之一」整數運算。
 */
final class Notice
{
    /** 計入人數少於此數時不顯示平均、組距、五標與 PR，避免反推個人成績。 */
    private const MIN = 5;
    /** 紙筆通知單的科目順序。 */
    private const ORDER = ['chinese', 'english', 'math', 'science', 'history', 'geography', 'civics', 'social'];
    /** 領域順位（見語言檔 notice_domains）=> 至少保留的欄數：綜合活動可能是合併一科或輔導、童軍、家政三科。 */
    private const SLOTS = [6 => 3];
    private const NOTES = ['exam_notes' => 1000, 'city_notes' => 1500, 'city_school' => 1000];

    // ---- 設定 ----

    /** 該學期的通知單設定；沒有存過的項目用語言檔的預設文字。 */
    public static function settings(array $term): array
    {
        $saved = json_decode((string)($term['notice'] ?? ''), true);
        $saved = is_array($saved) ? $saved : [];
        $defaults = ['school' => '', 'daily' => 50, 'due' => []];
        foreach (array_keys(self::NOTES) as $key) { $defaults[$key] = Page::l('notice_default_' . $key); }
        return $saved + $defaults;
    }

    /** 新學期沿用校名、比例、說明與科目代號，不沿用更正截止日。 */
    public static function carry(?string $notice): ?string
    {
        $saved = json_decode((string)$notice, true);
        return is_array($saved) ? json_encode(['due' => []] + $saved, JSON_UNESCAPED_UNICODE) : null;
    }

    private static function date(string $text): string
    {
        if ($text === '') { return ''; }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $text, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) { throw Failure::of('notice_date_invalid'); }
        return $text;
    }

    /** 不影響任何已登錄或學期成績，段考鎖定後仍可修改。 */
    public static function save(int $termId, string $school, string $daily, array $notes, array $due): void
    {
        if (!preg_match('/^\d{1,3}$/D', $daily) || (int)$daily > 100) { throw Failure::of('notice_ratio'); }
        $data = ['school' => $school, 'daily' => (int)$daily, 'due' => []];
        foreach (array_keys(self::NOTES) as $key) { $data[$key] = str_replace("\r", '', $notes[$key] ?? ''); }
        foreach (Terms::components($termId) as $component) {
            if (!(int)$component['is_exam']) { continue; }
            foreach (Ranking::KINDS as $kind) {
                $text = $due[$component['id']][$kind] ?? '';
                if (!is_string($text)) { throw Failure::of('denied'); }
                if (self::date(trim($text)) !== '') { $data['due'][$component['id']][$kind] = trim($text); }
            }
        }
        Db::transaction(static function () use ($termId, $data) {
            // 科目代號與代碼檔由 Upload、Catalog 管理，存通知單設定時原樣保留。
            self::store($termId, $data + array_intersect_key(self::settings(Terms::hold($termId)), ['codes' => 1, 'catalog' => 1]));
            Db::audit('notice', $termId . ': ' . $data['school'] . ' ' . $data['daily'] . ':' . (100 - $data['daily']) . ' ' . json_encode($data['due']));
        });
    }

    public static function store(int $termId, array $data): void
    {
        Db::exec('UPDATE {terms} SET notice=? WHERE id=?', json_encode($data, JSON_UNESCAPED_UNICODE), $termId);
    }

    /** 表單欄位名稱 => 長度上限。 */
    public static function limits(): array
    {
        return self::NOTES;
    }

    /** 管理頁資料。 */
    public static function form(array $term): array
    {
        $settings = self::settings($term);
        $exams = [];
        foreach (Terms::components((int)$term['id']) as $component) {
            if (!(int)$component['is_exam']) { continue; }
            $due = $settings['due'][$component['id']] ?? [];
            $exams[] = ['id' => (int)$component['id'], 'name' => $component['name'],
                'exam_due' => $due['exam'] ?? '', 'city_due' => $due['city'] ?? ''];
        }
        $grades = [];
        foreach (Classes::get_all((int)$term['id']) as $class) { $grades[(int)$class['grade']][] = ['id' => (int)$class['id'], 'name' => $class['name']]; }
        return ['settings' => $settings, 'exams' => $exams, 'grades' => $grades];
    }

    // ---- 共用 ----

    /** 語言檔的「名稱=別名,別名|…」對照：傳回 [順位, 通知單上的名稱]；沒列出的維持原名、排在後面。 */
    private static function alias(string $list, string $name): array
    {
        foreach (explode('|', Page::l($list)) as $i => $entry) {
            [$label, $names] = explode('=', $entry . '=');
            if ($name === $label || in_array($name, explode(',', $names), true)) { return [$i, $label]; }
        }
        return [99, $name];
    }

    /** 通知單上的科目名稱，例如 本土語文 → 本土。 */
    public static function subject(string $name): string
    {
        return self::alias('notice_subjects', $name)[1];
    }

    /** 成績文字；缺考、補考、免計與未完成一定標示。$marks 為組成這格的各個註記。 */
    private static function text(array $result, array $marks): string
    {
        if ($result['state'] === Calculator::EXEMPT) { return $marks ? Page::l('mark_excused') : '—'; }
        if ($result['state'] !== Calculator::OK) { return Page::l('state_incomplete'); }
        $value = Calculator::text($result['value']);
        $names = array_map(static fn($mark) => Page::l('mark_' . $mark), array_unique(array_intersect($marks, ['absent', 'makeup'])));
        if (!$names) { return $value; }
        if (count($marks) === 1) { return $marks[0] === 'absent' ? $names[0] : $names[0] . $value; }
        return $value . Page::l('notice_marked', implode('、', $names));
    }

    /** 年級、班、座號：[年級數字, 班, 座號]；班級名稱不是 701 這類寫法時班為空字串。 */
    private static function who(array $class, array $student): array
    {
        $grade = (int)$class['grade'] > 6 ? (int)$class['grade'] - 6 : (int)$class['grade'];
        $no = Openid::class_no($class['name'], (int)$class['grade']);
        $digits = explode('|', Page::l('notice_digits'));
        return ['name' => $student['name'], 'seat' => (int)$student['seat_no'], 'class' => (int)$class['id'],
            'full' => $no ? Page::l('notice_who', $digits[$grade - 1], $no, $student['seat_no']) : Page::l('notice_who_named', $class['name'], $student['seat_no']),
            'short' => $no ? Page::l('notice_who', $grade, $no, $student['seat_no']) : Page::l('notice_who_named', $class['name'], $student['seat_no'])];
    }

    private static function roc(string $date, string $key): string
    {
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        return Page::l($key, $year - 1911, $month, $day);
    }

    private static function lines(string $text): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", $text)), static fn($line) => $line !== ''));
    }

    /** 平均並四捨五入到指定小數位數，固定顯示位數；沒有資料或人數過少時為「—」。 */
    public static function mean(array $values, int $places, int $min = 1): string
    {
        $n = count($values);
        if ($n < max(1, $min)) { return '—'; }
        $step = 10 ** (2 - $places);
        $scaled = intdiv(2 * array_sum($values) + $n * $step, 2 * $n * $step);
        return $places === 0 ? (string)$scaled : sprintf('%d.%0' . $places . 'd', intdiv($scaled, 10 ** $places), $scaled % 10 ** $places);
    }

    // ---- 定期評量成績通知單（八大領域） ----

    /**
     * 某次定期評量對應的平時項目：平時與定期次數相同時依序配對；否則取上一次定期之後到這一次之前的平時項目，
     * 其間沒有就用更早的那一段。
     */
    public static function regular(array $components, int $scope): array
    {
        $exams = $regular = $segment = $last = [];
        $found = [];
        foreach ($components as $component) {
            if (!(int)$component['is_exam']) { $regular[] = $segment[] = $component; continue; }
            $exams[] = (int)$component['id'];
            if ($segment) { $last = $segment; $segment = []; }
            if ((int)$component['id'] === $scope) { $found = $last; }
        }
        return count($exams) === count($regular) ? [$regular[(int)array_search($scope, $exams, true)]] : $found;
    }

    /** 一班的欄位：依八大領域排列，設定為合併的科目併成一欄。 */
    private static function layout(array $report): array
    {
        $domains = [];
        foreach ($report['courses'] as $course) {
            $rule = $report['rules'][$course['subject_id']];
            [$at, $label] = self::alias('notice_domains', $course['domain']);
            $domains[$label]['at'] = $at;
            $domains[$label]['columns'][$rule['merge'] === '' ? 's' . $course['subject_id'] : 'm' . $rule['merge']][$course['subject_id']] = $course;
        }
        uasort($domains, static fn($a, $b) => $a['at'] <=> $b['at']);
        $layout = [];
        foreach ($domains as $label => $domain) {
            $columns = [];
            foreach ($domain['columns'] as $courses) {
                $rule = $report['rules'][array_key_first($courses)];
                [$at, $name] = self::alias('notice_subjects', count($courses) > 1 ? $rule['merge'] : $rule['name']);
                $periods = array_sum(array_map(static fn($course) => Calculator::units((string)$course['periods']), $courses));
                $columns[] = ['at' => $at, 'name' => $name, 'ids' => array_keys($courses), 'periods' => $periods];
            }
            usort($columns, static fn($a, $b) => $a['at'] <=> $b['at']);
            $layout[] = ['name' => $label, 'columns' => $columns, 'blank' => max(0, (self::SLOTS[$domain['at']] ?? 0) - count($columns))];
        }
        return $layout;
    }

    /** 一欄的日常、定期與該科成績。合併的科目先各自依節數平均；該科成績依比例計算，四捨五入到整數。 */
    private static function column(array $student, array $ids, array $regular, int $scope, int $percent): array
    {
        $daily = $exam = $dailyMarks = $examMarks = [];
        foreach ($ids as $id) {
            $subject = $student['subjects'][$id];
            $daily[] = Calculator::subject($regular, $subject['regular'], 2) + ['periods' => $subject['periods']];
            $exam[] = $subject['exams'][$scope] + ['periods' => $subject['periods']];
            foreach ($regular as $component) { $dailyMarks[] = $subject['regular'][$component['id']]['mark']; }
            array_push($examMarks, ...$subject['marks'][$scope]);
        }
        $daily = Calculator::weighted($daily, 2);
        $exam = Calculator::weighted($exam, 2);
        return ['daily' => self::text($daily, $dailyMarks), 'exam' => self::text($exam, $examMarks),
            'score' => Calculator::subject([['id' => 0, 'weight' => $percent], ['id' => 1, 'weight' => 100 - $percent]], [Calculator::cell($daily), Calculator::cell($exam)], 0)];
    }

    /** @param int $percent 日常成績所占百分比；只用於這張通知單，與學期配分無關 */
    public static function city(array $reports, int $scope, int $percent): array
    {
        $sheets = [];
        foreach ($reports as $report) {
            $layout = self::layout($report);
            if (!$layout) { continue; }
            $regular = self::regular($report['components'], $scope);
            $pass = Calculator::units((string)$report['term']['pass_score']);
            $heads = $columns = [];
            foreach ($layout as $domain) {
                $heads[] = ['name' => $domain['name'], 'span' => count($domain['columns']) + $domain['blank']];
                foreach ($domain['columns'] as $column) { $columns[] = ['name' => $column['name'], 'periods' => Calculator::text($column['periods'])]; }
                for ($i = 0; $i < $domain['blank']; $i++) { $columns[] = ['name' => '', 'periods' => '']; }
            }
            foreach ($report['students'] as $student) {
                $daily = $exam = $domains = [];
                $passed = 0;
                foreach ($layout as $i => $domain) {
                    $items = [];
                    foreach ($domain['columns'] as $column) {
                        $cell = self::column($student, $column['ids'], $regular, $scope, $percent);
                        $daily[] = $cell['daily'];
                        $exam[] = $cell['exam'];
                        $items[] = $cell['score'] + ['periods' => $column['periods']];
                    }
                    for ($j = 0; $j < $domain['blank']; $j++) { $daily[] = $exam[] = ''; }
                    $result = Calculator::weighted($items, 2);
                    $ok = $result['state'] === Calculator::OK;
                    if ($ok && $result['value'] >= $pass) { $passed++; }
                    $domains[] = ['span' => $heads[$i]['span'], 'average' => $ok ? Calculator::text($result['value']) : '—',
                        'note' => $ok ? Page::l($result['value'] >= $pass ? 'notice_pass' : 'notice_fail') : Page::l('state_' . $result['state'])];
                }
                $sheets[] = self::who($report['class'], $student) + ['heads' => $heads, 'columns' => $columns, 'width' => count($columns),
                    'daily' => $daily, 'exam' => $exam, 'domains' => $domains, 'passed' => $passed];
            }
        }
        return ['sheets' => $sheets];
    }

    // ---- 紙筆成績通知單（考科筆試） ----

    /** 頂標、前標、均標、後標、底標（一位小數）：依分數排序後，前或後 25%、50% 的考生平均，人數無條件進位。 */
    public static function norms(array $values): array
    {
        $n = count($values);
        if ($n < self::MIN) { return array_fill(0, 5, '—'); }
        rsort($values);
        $quarter = intdiv($n + 3, 4);
        $half = intdiv($n + 1, 2);
        return array_map(static fn($part) => self::mean($part, 1),
            [array_slice($values, 0, $quarter), array_slice($values, 0, $half), $values, array_slice($values, -$half), array_slice($values, -$quarter)]);
    }

    /** 領先同年級考生的百分比，無條件捨去；同分者 PR 相同。 */
    public static function pr(array $sums, int $mine): string
    {
        if (count($sums) < self::MIN) { return '—'; }
        return (string)intdiv(100 * count(array_filter($sums, static fn($sum) => $sum < $mine)), count($sums));
    }

    /** 組距人數：100、90–99、80–89……0–9 共 11 列。 */
    public static function bands(array $values): array
    {
        if (count($values) < self::MIN) { return array_fill(0, 11, '—'); }
        $counts = array_fill(0, 11, 0);
        foreach ($values as $value) { $counts[$value >= 10000 ? 0 : 10 - intdiv($value, 1000)]++; }
        return $counts;
    }

    /** 考科欄位：同一合併名稱併成一欄。鍵與 line() 相同。 */
    private static function subjects(array $rules): array
    {
        $groups = $columns = [];
        foreach ($rules as $rule) { if ($rule['is_exam']) { $groups[$rule['merge'] === '' ? 's' . $rule['id'] : 'm' . $rule['merge']][] = $rule; } }
        foreach ($groups as $key => $group) {
            $category = Subjects::category($group[0]['base']);
            $at = array_search($category, self::ORDER, true);
            $name = self::alias('notice_subjects', count($group) > 1 ? $group[0]['merge'] : $group[0]['name'])[1];
            $columns[$key] = ['at' => $at === false ? 99 : $at, 'name' => $name, 'weight' => $group[0]['exam_weight'],
                'used' => $category === 'science' && $group[0]['base'] !== $name ? Page::l('notice_base', $name, implode('、', array_column($group, 'base'))) : $name];
        }
        uasort($columns, static fn($a, $b) => $a['at'] <=> $b['at']);
        return $columns;
    }

    /**
     * 統計只計入「加權總分已完成且依 rank_absent／rank_makeup 可排名」的學生，因此各欄人數一致、均標等於年級平均。
     * @param array $reports 整個年級的計算結果
     */
    public static function exam(array $reports, int $scope): array
    {
        $columns = $reports ? self::subjects($reports[0]['rules']) : [];
        if (!$columns) { throw Failure::of('notice_no_exam'); }
        $values = $classes = $rows = [];
        $total = 0;
        foreach ($reports as $report) {
            foreach ($report['students'] as $student) {
                $total++;
                $result = $student['totals'][$scope]['exam'];
                $lines = [];
                foreach ($result['lines'] as $line) { $lines[$line['name'] === '' ? 's' . $line['keys'][0] : 'm' . $line['name']] = $line; }
                $cells = [];
                foreach (array_keys($columns) as $key) {
                    $marks = array_map(static fn($id) => $student['subjects'][$id]['marks'][$scope][0], $lines[$key]['keys'] ?? []);
                    $cells[] = isset($lines[$key]) ? self::text($lines[$key], $marks) : '—';
                }
                $ok = $result['state'] === Calculator::OK;
                $counted = $ok && $result['ranked'];
                if ($counted) {
                    $mine = array_filter(array_map(static fn($line) => $line['value'], $lines), 'is_int') + ['sum' => $result['sum'], 'average' => $result['value']];
                    foreach ($mine as $key => $value) { $values[$key][] = $value; $classes[$report['class']['id']][$key][] = $value; }
                }
                $rows[] = self::who($report['class'], $student) + ['cells' => $cells, 'mine' => $counted ? $result['sum'] : null,
                    'sum' => $ok ? Calculator::text($result['sum']) : Page::l('state_' . $result['state']), 'average' => $ok ? self::mean([$result['value']], 2) : '—'];
            }
        }
        $averages = static fn($set) => [...array_map(static fn($key) => self::mean($set[$key] ?? [], 2, self::MIN), array_keys($columns)),
            self::mean($set['sum'] ?? [], 0, self::MIN), self::mean($set['average'] ?? [], 2, self::MIN)];
        foreach ($classes as $id => $set) { $classes[$id] = $averages($set); }
        foreach ($rows as &$row) {
            $row['pr'] = $row['mine'] === null ? Page::l('notice_uncounted') : self::pr($values['sum'], $row['mine']);
            $row['class_average'] = $classes[$row['class']] ?? $averages([]);
            unset($row['mine']);
        }
        unset($row);
        $turn = static fn($names, $sets) => array_map(static fn($name, $i) => ['name' => $name, 'cells' => array_column($sets, $i)], $names, array_keys($names));
        $bandNames = ['100'];
        for ($i = 90; $i >= 0; $i -= 10) { $bandNames[] = Page::l('band_range', $i, $i + 9); }
        $counted = count($values['sum'] ?? []);
        $used = array_filter($columns, static fn($column) => (float)$column['weight'] > 0);
        return ['sheets' => $rows, 'names' => array_column($columns, 'name'), 'width' => count($columns) + 3, 'help' => explode('|', Page::l('notice_norms_help')), 'grade_average' => $averages($values), 'counted' => $counted, 'left' => $total - $counted,
            'bands' => $turn($bandNames, array_map(static fn($key) => self::bands($values[$key] ?? []), array_keys($columns))),
            'norms' => $turn(explode('|', Page::l('notice_norms')), array_map(static fn($key) => self::norms($values[$key] ?? []), [...array_keys($columns), 'sum'])),
            'used' => Page::l('notice_used', implode('、', array_map(static fn($column) => $column['used'] . '*' . $column['weight'], $used)),
                Calculator::text(100 * array_sum(array_map(static fn($column) => Calculator::units($column['weight']), $used))))];
    }

    // ---- 產生 ----

    /** @param int $classId 0 代表整個年級；$seat 0 代表全班 */
    public static function build(array $term, int $grade, int $classId, int $seat, int $scope, string $kind): array
    {
        if (!in_array($kind, Ranking::KINDS, true)) { throw Failure::of('denied'); }
        $exams = array_values(array_filter(Periods::apply($term, $grade, Terms::components((int)$term['id']))[1], static fn($component) => (int)$component['is_exam'] === 1));
        $number = array_search($scope, array_map('intval', array_column($exams, 'id')), true);
        if ($number === false) { throw Failure::of('denied'); }
        $classes = Db::rows('SELECT * FROM {classes} WHERE term_id=? AND grade=? ORDER BY name', (int)$term['id'], $grade);
        // 八大領域只看本人成績，不必計算整個年級。
        if ($kind === 'city' && $classId) { $classes = array_values(array_filter($classes, static fn($class) => (int)$class['id'] === $classId)); }
        $settings = self::settings($term);
        $reports = Gradebook::reports($classes, $term);
        $data = $kind === 'exam' ? self::exam($reports, $scope) : self::city($reports, $scope, (int)$settings['daily']);
        $data['sheets'] = array_values(array_filter($data['sheets'], static fn($sheet) => (!$classId || $sheet['class'] === $classId) && (!$seat || $sheet['seat'] === $seat)));
        if (!$data['sheets']) { throw Failure::of('notice_none'); }
        $due = $settings['due'][$scope][$kind] ?? '';
        $due = $due === '' ? [] : [self::roc($due, 'notice_due_' . $kind)];
        $data['notes'] = $kind === 'exam' ? array_merge([$data['used'], Page::l('notice_pr_note')], self::lines($settings['exam_notes']), $due) : array_merge(self::lines($settings['city_school']), $due);
        return $data + ['count' => count($data['sheets']), 'explain' => self::lines($settings['city_notes']), 'school' => $settings['school'], 'draft' => $exams[$number]['draft'],
            'title' => Page::l('notice_title_' . $kind, $settings['school'], $term['school_year'], $term['semester'], $number + 1),
            'number' => $number + 1, 'date' => self::roc(date('Y-m-d'), $kind === 'exam' ? 'notice_date_short' : 'notice_date_long')];
    }
}
