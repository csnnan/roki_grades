<?php
namespace XoopsModules\Roki_grades;

/** 成績登錄與報表。 */
final class Gradebook
{
    private const AVERAGE_MIN = 5;

    /** 解析輸入：空白、0–100、缺（缺考）、免（免計）、補＋分數（補考，照常計分但預設不排名）。 */
    public static function parse(string $text): array
    {
        $text = trim($text);
        if ($text === '') { return ['score' => null, 'mark' => '']; }
        if ($text === Page::l('mark_absent')) { return ['score' => null, 'mark' => 'absent']; }
        if ($text === Page::l('mark_excused')) { return ['score' => null, 'mark' => 'excused']; }
        $prefix = Page::l('mark_makeup');
        $mark = str_starts_with($text, $prefix) ? 'makeup' : '';
        if ($mark !== '') { $text = trim(substr($text, strlen($prefix))); }
        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/D', $text) || Calculator::units($text) > 10000) { throw Failure::of('score_invalid', $text); }
        return ['score' => Calculator::text(Calculator::units($text)), 'mark' => $mark];
    }

    public static function cellText(?array $cell): string
    {
        if (!$cell) { return ''; }
        if ($cell['mark'] === 'absent') { return Page::l('mark_absent'); }
        if ($cell['mark'] === 'excused') { return Page::l('mark_excused'); }
        return $cell['score'] === null ? '' : ($cell['mark'] === 'makeup' ? Page::l('mark_makeup') : '') . Calculator::text(Calculator::units((string)$cell['score']));
    }

    public static function roster(int $classId): array
    {
        return Db::rows('SELECT s.id,s.student_no,s.name,e.seat_no FROM {enrollments} e JOIN {students} s ON s.id=e.student_id
            WHERE e.class_id=? AND e.active=1 ORDER BY e.seat_no,s.student_no', $classId);
    }

    public static function title(array $course): string
    {
        return Page::l('term_label', $course['school_year'], $course['semester']) . ' ' . $course['class_name'] . ' ' . $course['subject'];
    }

    private static function rule(array $course): array
    {
        return Subjects::of_grade(['id' => $course['term_id'], 'level' => $course['level']], (int)$course['grade'])[(int)$course['subject_id']];
    }

    /** 登錄欄位。考科的定期評量分成筆試（鍵為項目編號）與多元（編號加 d）兩欄。 */
    private static function columns(array $course): array
    {
        $rule = self::rule($course);
        $columns = [];
        foreach (Terms::components((int)$course['term_id']) as $component) {
            $id = (int)$component['id'];
            $split = (int)$component['is_exam'] && $rule['is_exam'];
            $columns[$id] = ['component' => $id, 'part' => 0, 'split' => $split, 'base' => $component['name'], 'name' => $component['name'] . ($split ? ' ' . Page::l('written') : '')];
            if ($split) { $columns[$id . 'd'] = ['part' => 1, 'name' => $component['name'] . ' ' . Page::l('diverse')] + $columns[$id]; }
        }
        return $columns;
    }

    /**
     * 登錄頁資料。$values、$base 為送出失敗時要保留的輸入與原快照。
     */
    public static function grid(array $course, ?array $values = null, $base = null): array
    {
        $components = Terms::components((int)$course['term_id']);
        $rule = self::rule($course);
        $columns = self::columns($course);
        $students = self::roster((int)$course['class_id']);
        $cells = self::cells((int)$course['term_id'], (int)$course['subject_id'], array_map('intval', array_column($students, 'id')));
        $entry = Periods::entry((int)$course['term_id'], (int)$course['grade']);
        // 有「代登成績」權限者不受鎖定與登錄時間限制。
        $proxy = Rights::allowed('scores');
        $current = [];
        foreach ($students as &$student) {
            $mine = $cells[$student['id']] ?? [];
            $result = self::subject($components, $rule, $mine, (int)$course['decimals']);
            $student['cells'] = [];
            foreach ($columns as $key => $column) {
                $text = self::cellText($mine[$key] ?? null);
                $current[$student['id']][$key] = $text;
                $shut = !$proxy && $entry['shut'][$column['component']];
                $shown = $shut ? $text : $values[$student['id']][$key] ?? $text;
                $student['cells'][] = ['key' => $key, 'name' => $column['name'], 'text' => is_string($shown) ? $shown : $text, 'locked' => $shut];
                if ($column['part'] === 1) { $student['cells'][] = ['key' => '', 'name' => '', 'text' => self::resultText($result['exams'][$column['component']]), 'locked' => true]; }
            }
            $student['final'] = self::resultText($result);
        }
        unset($student);
        $heads = [];
        foreach ($columns as $column) {
            $heads[] = $column['name'];
            if ($column['part'] === 1) { $heads[] = Page::l('exam_ratio', $column['base'], $rule['written'], 100 - $rule['written']); }
        }
        return ['id' => (int)$course['id'], 'title' => self::title($course), 'heads' => $heads, 'students' => $students, 'is_exam' => $rule['is_exam'],
            'locked' => !$proxy && !in_array(false, $entry['shut'], true), 'proxy' => $proxy && in_array(true, $entry['shut'], true), 'periods' => $entry['notes'], 'base' => json_encode($values !== null && is_array($base) ? $base : $current, JSON_UNESCAPED_UNICODE)];
    }

    /** 登錄頁的 Excel 內容；首列為標題，只含可填寫的欄位。 */
    public static function export(array $course): array
    {
        $rows = [array_merge([Page::l('seat'), Page::l('student_no'), Page::l('name')], array_column(self::columns($course), 'name'))];
        foreach (self::grid($course)['students'] as $student) {
            $cells = array_filter($student['cells'], static fn($cell) => $cell['key'] !== '');
            $rows[] = array_merge([(int)$student['seat_no'], $student['student_no'], $student['name']], array_map([self::class, 'number'], array_column($cells, 'text')));
        }
        return $rows;
    }

    /** 全班學期成績單（校內用）；名次比照學生與家長的顯示設定。 */
    public static function cards(array $report, array $stats): array
    {
        return array_map(static fn($student) => self::card($report, (int)$student['id'], true, $stats), $report['students']);
    }

    public static function number($text)
    {
        return is_numeric($text) ? (float)$text : (string)$text;
    }

    /** @return array [student_id][欄位鍵] => cell；鍵見 columns() */
    public static function cells(int $termId, int $subjectId, array $studentIds): array
    {
        $cells = [];
        foreach (Db::rows('SELECT x.student_id,x.component_id,x.score,x.mark,x.part FROM {scores} x JOIN {components} c ON c.id=x.component_id
            WHERE c.term_id=? AND x.subject_id=? AND x.student_id IN ?', $termId, $subjectId, $studentIds) as $row) {
            $cells[$row['student_id']][$row['component_id'] . ((int)$row['part'] ? 'd' : '')] = $row;
        }
        return $cells;
    }

    /**
     * 只寫入有變更的格子。$base 為使用者開啟頁面時看到的值；若資料庫已被他人改成不同值，該格不覆寫並列入衝突。
     * @param array      $values [student_id][欄位鍵] => 文字
     * @param array|null $base   同上；null 代表檔案匯入，直接以檔案為準
     * @return array{changed:int,conflicts:array<int,string>}
     */
    public static function save(array $course, array $values, ?array $base): array
    {
        return Db::transaction(static function () use ($course, $values, $base) {
            $termId = (int)$course['term_id'];
            $subjectId = (int)$course['subject_id'];
            Terms::hold($termId);
            $shut = Periods::entry($termId, (int)$course['grade'])['shut'];
            $proxy = Rights::allowed('scores');
            $students = array_column(self::roster((int)$course['class_id']), null, 'id');
            $columns = self::columns($course);
            $current = self::cells($termId, $subjectId, array_map('intval', array_keys($students)));
            $changed = 0;
            $conflicts = [];
            $log = [];
            foreach ($values as $studentId => $row) {
                if (!isset($students[$studentId]) || !is_array($row)) { throw Failure::of('denied'); }
                foreach ($row as $key => $text) {
                    if (!isset($columns[$key]) || !is_string($text)) { throw Failure::of('denied'); }
                    $column = $columns[$key];
                    $cell = self::parse($text);
                    $new = self::cellText($cell);
                    $old = self::cellText($current[$studentId][$key] ?? null);
                    $seen = $base === null ? $old : (string)($base[$studentId][$key] ?? '');
                    if ($new === $old || $new === $seen) { continue; }
                    // 沒有變更的格子可以照送（例如匯出檔原樣匯入）；要改不開放登錄的項目就整批不存；「代登成績」權限不受限，另在紀錄註明。
                    if ($shut[$column['component']] && !$proxy) { throw Failure::of('period_shut', $column['base']); }
                    $where = $students[$studentId]['name'] . '／' . $column['name'];
                    if ($old !== $seen) { $conflicts[] = Page::l('conflict_cell', $where, $old === '' ? Page::l('blank') : $old, $new === '' ? Page::l('blank') : $new); continue; }
                    if ($new === '') {
                        Db::exec('DELETE FROM {scores} WHERE component_id=? AND subject_id=? AND student_id=? AND part=?', $column['component'], $subjectId, (int)$studentId, $column['part']);
                    } else {
                        Db::exec('INSERT INTO {scores} (component_id,subject_id,student_id,part,score,mark,updated_uid,updated_at) VALUES ?
                            ON DUPLICATE KEY UPDATE score=VALUES(score),mark=VALUES(mark),updated_uid=VALUES(updated_uid),updated_at=VALUES(updated_at)',
                            [$column['component'], $subjectId, (int)$studentId, $column['part'], $cell['score'], $cell['mark'], Access::actor(), time()]);
                    }
                    $log[] = $students[$studentId]['student_no'] . ' ' . $column['name'] . ' ' . ($old === '' ? '-' : $old) . '>' . ($new === '' ? '-' : $new) . ($shut[$column['component']] ? Page::l('entry_proxy_mark') : '');
                    $changed++;
                }
            }
            // 每筆異動都留紀錄；分批以免超過欄位長度。
            $head = $course['class_name'] . ' ' . $course['subject'] . ': ';
            $line = '';
            foreach ($log as $entry) {
                if ($line !== '' && mb_strlen($head . $line . '; ' . $entry, 'UTF-8') > 400) { Db::audit('score', $head . $line); $line = ''; }
                $line .= ($line === '' ? '' : '; ') . $entry;
            }
            if ($line !== '') { Db::audit('score', $head . $line); }
            return ['changed' => $changed, 'conflicts' => $conflicts];
        });
    }

    /** 將試算表列轉成 save() 的格式；空白格不變更既有成績。 */
    public static function fromSheet(array $course, array $rows): array
    {
        $inputs = self::columns($course);
        $columns = ['student_no' => Page::l('student_no')];
        foreach ($inputs as $key => $input) {
            // 舊版匯出檔只有一欄定期成績，無法得知是筆試或多元，因此不猜。
            if ($input['split'] && in_array($input['base'], (array)reset($rows), true)) { throw Failure::of('exam_column', $input['base']); }
            $columns['c' . $key] = $input['name'];
        }
        $students = array_column(self::roster((int)$course['class_id']), null, 'student_no');
        $values = [];
        $errors = [];
        $records = Sheet::records($rows, $columns, ['student_no']);
        if (count((array)reset($records)) < 2) { throw Failure::of('no_component_column'); }
        foreach ($records as $number => $record) {
            $student = $students[$record['student_no']] ?? null;
            if (!$student) { $errors[] = Page::l('row_error', $number, Page::l('student_not_in_class', $record['student_no'])); continue; }
            if (isset($values[$student['id']])) { $errors[] = Page::l('row_error', $number, Page::l('student_duplicate', $record['student_no'])); continue; }
            $values[$student['id']] = [];
            foreach ($inputs as $key => $input) {
                $text = $record['c' . $key] ?? '';
                if ($text === '') { continue; }
                try { self::parse($text); } catch (Failure $e) { $errors[] = Page::l('row_error', $number, $e->getMessage()); continue; }
                $values[$student['id']][$key] = $text;
            }
        }
        if ($errors) { throw new Failure(Page::l('import_rejected') . "\n" . implode("\n", array_slice($errors, 0, 30))); }
        return $values;
    }

    /**
     * 一科的計算結果。考科的定期評量先合成筆試與多元，再與其他項目依配分加權。
     * regular 為各平時項目的原始格，exams 為各次定期成績，written 為其中的筆試，cells 為成績單上的文字，marks 為 [筆試, 多元] 的缺考／補考註記。
     */
    private static function subject(array $components, array $rule, array $mine, int $places): array
    {
        $effective = $regular = $exams = $written = $cells = $marks = [];
        foreach ($components as $component) {
            $id = (int)$component['id'];
            $main = $mine[$id] ?? null;
            $effective[$id] = $main ?? ['score' => null, 'mark' => ''];
            $cells[$id] = ['text' => self::cellText($main), 'parts' => []];
            if (!(int)$component['is_exam']) { $regular[$id] = $effective[$id]; continue; }
            $marks[$id] = [$main['mark'] ?? ''];
            $written[$id] = Calculator::exam($main, null, 100);
            $exams[$id] = $written[$id];
            if ($rule['is_exam']) {
                $marks[$id][] = $mine[$id . 'd']['mark'] ?? '';
                $exams[$id] = Calculator::exam($main, $mine[$id . 'd'] ?? null, $rule['written']);
                $effective[$id] = Calculator::cell($exams[$id]);
                $cells[$id] = ['text' => self::cellText($effective[$id]), 'parts' => [$cells[$id]['text'], self::cellText($mine[$id . 'd'] ?? null)]];
            }
        }
        return Calculator::subject($components, $effective, $places) + ['regular' => $regular, 'exams' => $exams, 'written' => $written, 'cells' => $cells, 'marks' => $marks];
    }

    /** 全班計算結果；所有報表共用同一套計算。 */
    public static function classReport(array $class, array $term, bool $includeInactive = false): array
    {
        return self::reports([$class], $term, $includeInactive)[0];
    }

    /** 同一學期多個班級的計算結果；校排與班排名需要整個年級。 */
    public static function reports(array $classes, array $term, bool $includeInactive = false): array
    {
        $ids = array_map('intval', array_column($classes, 'id'));
        $components = Terms::components((int)$term['id']);
        $courses = $students = $cells = $makeups = [];
        foreach (Db::rows('SELECT c.*,s.name AS subject FROM {courses} c JOIN {subjects} s ON s.id=c.subject_id WHERE c.class_id IN ? ORDER BY c.id', $ids) as $row) { $courses[$row['class_id']][] = $row; }
        foreach (Db::rows('SELECT s.id,s.student_no,s.name,e.class_id,e.seat_no,e.active FROM {enrollments} e JOIN {students} s ON s.id=e.student_id
            WHERE e.class_id IN ? AND (e.active=1 OR ?=1) ORDER BY e.seat_no,s.student_no', $ids, $includeInactive) as $row) { $students[$row['class_id']][] = $row; }
        $enrolled = 'SELECT student_id FROM {enrollments} WHERE class_id IN ?';
        foreach (Db::rows('SELECT x.student_id,x.subject_id,x.component_id,x.score,x.mark,x.part FROM {scores} x WHERE x.component_id IN ? AND x.student_id IN (' . $enrolled . ')',
            array_map('intval', array_column($components, 'id')), $ids) as $row) {
            $cells[$row['student_id']][$row['subject_id']][$row['component_id'] . ((int)$row['part'] ? 'd' : '')] = ['score' => $row['score'], 'mark' => $row['mark']];
        }
        foreach (Db::rows('SELECT student_id,domain,score FROM {makeups} WHERE term_id=? AND student_id IN (' . $enrolled . ')', (int)$term['id'], $ids) as $row) {
            $makeups[$row['student_id']][$row['domain']] = Calculator::units((string)$row['score']);
        }
        $rules = $views = [];
        foreach ($classes as $class) {
            $rules[(int)$class['grade']] ??= Subjects::of_grade($term, (int)$class['grade']);
            $views[(int)$class['grade']] ??= Periods::apply($term, (int)$class['grade'], $components);
        }
        return array_map(static fn($class) => self::report($class, ...$views[(int)$class['grade']], rules: $rules[(int)$class['grade']], courses: $courses[$class['id']] ?? [], students: $students[$class['id']] ?? [], cells: $cells, makeups: $makeups), $classes);
    }

    private static function report(array $class, array $term, array $components, array $rules, array $courses, array $students, array $cells, array $makeups): array
    {
        $places = (int)$term['decimals'];
        $pass = Calculator::units((string)$term['pass_score']);
        $domains = [];
        foreach ($courses as &$course) { $course['subject'] = $rules[$course['subject_id']]['name']; }
        unset($course);
        // 個別班級另訂的臺南市加權（例如體育班）優先於年級的倍數。
        foreach ($courses as $course) { if (($course['city_weight'] ?? null) !== null) { $rules[$course['subject_id']]['city_weight'] = (string)$course['city_weight']; } }
        foreach ($courses as $course) { $domains[$course['domain']][] = $course; }
        foreach ($students as &$student) {
            $mine = $cells[$student['id']] ?? [];
            $student['subjects'] = [];
            foreach ($courses as $course) {
                $sid = $course['subject_id'];
                $student['subjects'][$sid] = self::subject($components, $rules[$sid], $mine[$sid] ?? [], $places)
                    + ['periods' => Calculator::units((string)$course['periods'])];
            }
            $student['totals'] = [];
            foreach ($components as $component) {
                if ((int)$component['is_exam']) { $student['totals'][$component['id']] = self::totals($student['subjects'], $rules, (int)$component['id'], $term); }
            }
            $student['domains'] = [];
            $overall = [];
            foreach ($domains as $name => $list) {
                $items = [];
                $periods = 0;
                foreach ($list as $course) {
                    $result = $student['subjects'][$course['subject_id']];
                    $items[] = $result;
                    if ($result['state'] !== Calculator::EXEMPT) { $periods += $result['periods']; }
                }
                $domain = Calculator::weighted($items, $places);
                $domain['periods'] = $periods;
                $domain['original'] = $domain['value'];
                $domain['makeup'] = $makeups[$student['id']][$name] ?? null;
                if ($domain['state'] === Calculator::OK) { $domain['value'] = Calculator::makeup($domain['original'], $domain['makeup'], $pass); }
                $domain['failed'] = $domain['state'] === Calculator::OK && $domain['value'] < $pass;
                $student['domains'][$name] = $domain;
                $overall[] = $domain;
            }
            $student['overall'] = Calculator::weighted($overall, $places);
        }
        unset($student);
        return ['term' => $term, 'class' => $class, 'components' => $components, 'rules' => $rules, 'courses' => $courses, 'domains' => $domains, 'students' => $students];
    }

    /** 一次定期評量的兩種加權：段考加權只採計考科筆試，臺南市加權採計各科定期成績。 */
    private static function totals(array $subjects, array $rules, int $component, array $term): array
    {
        $items = ['exam' => [], 'city' => []];
        $ranked = ['exam' => true, 'city' => true];
        $skip = array_merge((int)$term['rank_absent'] ? [] : ['absent'], (int)$term['rank_makeup'] ? [] : ['makeup']);
        foreach ($subjects as $sid => $subject) {
            $rule = $rules[$sid];
            foreach ($rule['is_exam'] ? ['exam', 'city'] : ['city'] as $kind) {
                $items[$kind][$sid] = $subject[$kind === 'exam' ? 'written' : 'exams'][$component] + ['periods' => $subject['periods'], 'weight' => $rule[$kind . '_weight'], 'merge' => $rule['merge']];
                $marks = $kind === 'exam' ? array_slice($subject['marks'][$component], 0, 1) : $subject['marks'][$component];
                if ((float)$rule[$kind . '_weight'] > 0 && array_intersect($marks, $skip)) { $ranked[$kind] = false; }
            }
        }
        return ['exam' => Calculator::total($items['exam']) + ['ranked' => $ranked['exam']], 'city' => Calculator::total($items['city']) + ['ranked' => $ranked['city']]];
    }

    public static function resultText(array $result): string
    {
        return $result['state'] === Calculator::OK ? Calculator::text($result['value']) : Page::l('state_' . $result['state']);
    }

    /**
     * 學生與家長的成績單。只有開放名次或組距時才計算全年級。
     */
    public static function familyCard(int $studentId, array $term): array
    {
        $class = Classes::of_student((int)$term['id'], $studentId);
        $report = self::classReport($class, $term, true);
        $shown = array_filter(Ranking::scopes($report), static fn($scope) => $scope['published']);
        return self::card($report, $studentId, false, $shown && Subjects::family($term) ? Ranking::grade($term, (int)$class['grade']) : null)
            + ['windows' => Periods::windows($term, (int)$class['grade'])];
    }

    /**
     * 個人成績單。$staff=false 時只放入已公布內容，未公布的數值根本不會送到樣板。
     */
    public static function card(array $report, int $studentId, bool $staff, ?array $stats): array
    {
        $student = array_column($report['students'], null, 'id')[$studentId] ?? null;
        if (!$student) { throw Failure::of('denied'); }
        $final = $staff || (int)$report['term']['final_published'] === 1;
        $components = array_values(array_filter($report['components'], static fn($c) => $staff || (int)$c['published'] === 1));
        $rows = [];
        foreach ($report['domains'] as $name => $courses) {
            foreach ($courses as $i => $course) {
                $sid = $course['subject_id'];
                $scores = [];
                foreach ($components as $component) { $scores[] = $student['subjects'][$sid]['cells'][$component['id']]; }
                $row = ['domain' => $name, 'span' => $i === 0 ? count($courses) : 0, 'subject' => $course['subject'],
                    'periods' => Calculator::text(Calculator::units((string)$course['periods'])), 'scores' => $scores];
                if ($final) {
                    $domain = $student['domains'][$name];
                    $row['value'] = self::resultText($student['subjects'][$sid]);
                    $row['average'] = self::average($report, $sid);
                    $row['domain_value'] = self::resultText($domain);
                    $row['original'] = Calculator::text($domain['original']);
                    $row['makeup'] = Calculator::text($domain['makeup']);
                    $row['failed'] = $domain['failed'];
                    $row['letter'] = $domain['state'] === Calculator::OK ? Page::l('letter_' . Calculator::letter($domain['value'])) : '';
                }
                $rows[] = $row;
            }
        }
        return [
            'student_no' => $student['student_no'], 'name' => $student['name'], 'seat_no' => $student['seat_no'],
            'class' => $report['class']['name'], 'term' => $report['term']['label'], 'final' => $final,
            'draft' => $staff && $report['term']['final_draft'],
            'components' => array_map(static fn($c) => ['name' => $c['name'], 'weight' => Calculator::text(Calculator::units((string)$c['weight']))], $components),
            'overall_rank' => $final ? Ranking::overall($report, $stats, $studentId) : ['class' => '', 'school' => ''],
            'sheets' => $staff ? [] : Ranking::sheets($report, $stats, $studentId),
            'rows' => $rows, 'overall' => $final ? self::resultText($student['overall']) : '',
            'overall_letter' => $final && $student['overall']['state'] === Calculator::OK ? Page::l('letter_' . Calculator::letter($student['overall']['value'])) : '',
        ];
    }

    /** 班平均；人數過少時不顯示，避免反推個人成績。 */
    private static function average(array $report, $subjectId): string
    {
        $sum = 0;
        $count = 0;
        foreach ($report['students'] as $student) {
            $result = $student['subjects'][$subjectId];
            if ((int)$student['active'] === 1 && $result['state'] === Calculator::OK) { $sum += $result['value']; $count++; }
        }
        return $count < self::AVERAGE_MIN ? '—' : Calculator::text(intdiv(2 * $sum + $count * 10, 2 * $count * 10) * 10);
    }

    /** 需補考（領域原成績未達及格）的名單。 */
    public static function makeups(array $class, array $term): array
    {
        $report = self::classReport($class, $term);
        $pass = Calculator::units((string)$term['pass_score']);
        $rows = [];
        foreach ($report['students'] as $student) {
            foreach (array_keys($report['domains']) as $index => $name) {
                $domain = $student['domains'][$name];
                if ($domain['state'] !== Calculator::OK || $domain['original'] >= $pass) { continue; }
                $rows[] = ['student' => $student['id'], 'seat_no' => $student['seat_no'], 'student_no' => $student['student_no'], 'name' => $student['name'],
                    'index' => $index, 'domain' => (string)$name, 'original' => Calculator::text($domain['original']),
                    'makeup' => Calculator::text($domain['makeup']), 'value' => Calculator::text($domain['value'])];
            }
        }
        return $rows;
    }

    public static function saveMakeups(array $class, array $values): int
    {
        return Db::transaction(static function () use ($class, $values) {
            $term = Terms::hold((int)$class['term_id']);
            if (!Periods::closed($term, (int)$class['grade'])) { throw Failure::of('makeup_needs_lock'); }
            $report = self::classReport($class, $term);
            $domains = array_keys($report['domains']);
            $students = array_column($report['students'], null, 'id');
            $pass = Calculator::units((string)$term['pass_score']);
            $changed = 0;
            foreach ($values as $studentId => $row) {
                foreach ((array)$row as $index => $text) {
                    $student = $students[$studentId] ?? null;
                    if (!$student || !isset($domains[$index]) || !is_string($text)) { throw Failure::of('denied'); }
                    $name = $domains[$index];
                    $domain = $student['domains'][$name];
                    if ($domain['state'] !== Calculator::OK || $domain['original'] >= $pass) { throw Failure::of('denied'); }
                    $cell = self::parse($text);
                    if ($cell['mark'] !== '') { throw Failure::of('score_invalid', $text); }
                    $old = Calculator::text($domain['makeup']);
                    if ($old === (string)$cell['score']) { continue; }
                    if ($cell['score'] === null) {
                        Db::exec('DELETE FROM {makeups} WHERE term_id=? AND student_id=? AND domain=?', (int)$term['id'], (int)$studentId, $name);
                    } else {
                        Db::exec('INSERT INTO {makeups} (term_id,student_id,domain,score,updated_uid,updated_at) VALUES ?
                            ON DUPLICATE KEY UPDATE score=VALUES(score),updated_uid=VALUES(updated_uid),updated_at=VALUES(updated_at)',
                            [(int)$term['id'], (int)$studentId, $name, $cell['score'], Access::actor(), time()]);
                    }
                    Db::audit('makeup', $student['student_no'] . ' ' . $name . ' ' . ($old === '' ? '-' : $old) . '>' . ($cell['score'] ?? '-'));
                    $changed++;
                }
            }
            return $changed;
        });
    }

    /**
     * 某次段考缺考的學生，以及已補考的分數。只列該年級已鎖定的段考；鎖定前由任課教師自己登錄。
     * @return array [學生-科目-筆試或多元] => 資料；text 為補考分數，空白代表還是缺考
     */
    private static function absent(int $termId, int $scope): array
    {
        $component = array_column(Terms::components($termId), null, 'id')[$scope] ?? null;
        if (!$component || !(int)$component['is_exam']) { throw Failure::of('denied'); }
        $term = Terms::get($termId);
        $rows = $open = [];
        foreach (Db::rows('SELECT g.student_id,g.subject_id,g.part,g.score,g.mark,u.student_no,u.name,e.seat_no,k.grade,k.name AS class_name,x.is_exam,' . Subjects::NAME . ' FROM {scores} g
            JOIN {enrollments} e ON e.term_id=? AND e.student_id=g.student_id AND e.active=1 JOIN {students} u ON u.id=g.student_id JOIN {classes} k ON k.id=e.class_id
            JOIN {courses} c ON c.class_id=k.id AND c.subject_id=g.subject_id JOIN {subjects} s ON s.id=g.subject_id' . Subjects::JOIN . 'WHERE g.component_id=? AND g.mark IN ?
            AND (g.part=0 OR x.is_exam=1) ORDER BY k.grade,k.name,e.seat_no,c.id,g.part', $termId, $scope, ['absent', 'makeup']) as $row) {
            $grade = (int)$row['grade'];
            $open[$grade] ??= !(Periods::state_of($term, $grade, $scope)['locked'] ?? false);
            if ($open[$grade]) { continue; }
            $row['key'] = $row['student_id'] . '-' . $row['subject_id'] . '-' . $row['part'];
            $row['item'] = (int)$row['is_exam'] ? Page::l((int)$row['part'] ? 'diverse' : 'written') : Page::l('exam_score');
            $row['text'] = $row['mark'] === 'makeup' ? Calculator::text(Calculator::units((string)$row['score'])) : '';
            $row['exam'] = $component['name'];
            $rows[$row['key']] = $row;
        }
        return $rows;
    }

    /** 補考頁的缺考名單。 */
    public static function absences(int $termId, int $scope): array
    {
        $rows = self::absent($termId, $scope);
        return ['rows' => array_values($rows), 'base' => json_encode((object)array_column($rows, 'text', 'key'))];
    }

    /**
     * 登錄缺考學生的補考分數，存成「補＋分數」；清空就回到缺考。只能改名單上的格子。
     * @param array $values [鍵] => 分數；$base 為開啟頁面時的內容，已被他人改過就整批不存
     */
    public static function saveAbsences(int $termId, int $scope, array $values, array $base): int
    {
        return Db::transaction(static function () use ($termId, $scope, $values, $base) {
            Terms::hold($termId);
            $rows = self::absent($termId, $scope);
            $changed = 0;
            foreach ($values as $key => $text) {
                if (!is_string($text)) { throw Failure::of('denied'); }
                $cell = self::parse($text);
                if (!in_array($cell['mark'], ['', 'makeup'], true)) { throw Failure::of('score_invalid', $text); }
                $new = (string)$cell['score'];
                $seen = $base[$key] ?? null;
                if ($new === $seen) { continue; }
                $row = $rows[$key] ?? null;
                if (!$row || $row['text'] !== $seen) { throw Failure::of('absence_stale'); }
                Db::exec('UPDATE {scores} SET score=?,mark=?,updated_uid=?,updated_at=? WHERE component_id=? AND subject_id=? AND student_id=? AND part=?',
                    $cell['score'], $new === '' ? 'absent' : 'makeup', Access::actor(), time(), $scope, (int)$row['subject_id'], (int)$row['student_id'], (int)$row['part']);
                $shown = static fn(string $score) => $score === '' ? Page::l('mark_absent') : Page::l('mark_makeup') . $score;
                Db::audit('makeup', $row['class_name'] . ' ' . $row['student_no'] . ' ' . $row['subject'] . ' ' . $row['exam'] . ' ' . $row['item'] . ' ' . $shown($seen) . '>' . $shown($new));
                $changed++;
            }
            return $changed;
        });
    }
}
