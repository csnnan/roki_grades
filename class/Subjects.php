<?php
namespace XoopsModules\Roki_grades;

/** 各學期、各年級的科目名稱、考科、兩種加權倍數，以及學制與名次設定。 */
final class Subjects
{
    /** 學制與年級範圍。 */
    public const LEVELS = ['junior' => [7, 9], 'elementary' => [1, 6]];
    /** 國中預設倍數：[段考加權, 臺南市加權]；段考倍數為 0 者預設不是考科。 */
    private const JUNIOR = ['chinese' => ['3', '5'], 'math' => ['3', '4'], 'english' => ['3', '3'], 'science' => ['3', '3'], 'history' => ['1', '1'],
        'geography' => ['1', '1'], 'civics' => ['1', '1'], 'social' => ['1', '1'], 'health' => ['0', '1'], 'pe' => ['0', '2'], 'general' => ['0', '3'], 'other' => ['0', '1']];
    /** 國小沒有既定倍數，考科一律先給 1，由學校自訂。 */
    private const ELEMENTARY_EXAMS = ['chinese', 'math', 'english', 'science', 'social'];
    public const HOMEROOM = ['none', 'own', 'all'];
    public const FAMILY = ['band', 'class', 'school'];
    /** 查詢課程時取得該年級的科目名稱；c、k、s 依序為課程、班級、科目。 */
    public const NAME = "COALESCE(NULLIF(x.title,''),s.name) AS subject";
    public const JOIN = ' LEFT JOIN {term_subjects} x ON x.term_id=c.term_id AND x.grade=k.grade AND x.subject_id=c.subject_id ';

    /** 依科目名稱判斷類別，只用來給預設值。 */
    public static function category(string $name): string
    {
        foreach (array_keys(self::JUNIOR) as $category) {
            if ($category !== 'other' && in_array($name, explode('|', Page::l('names_' . $category)), true)) { return $category; }
        }
        return 'other';
    }

    public static function defaults(string $name, int $grade, string $level): array
    {
        $category = self::category($name);
        $rule = ['title' => $category === 'science' ? Page::l('category_science') : '', 'written' => 50, 'merge_name' => ''];
        if ($level === 'elementary') {
            return $rule + ['is_exam' => in_array($category, self::ELEMENTARY_EXAMS, true) ? 1 : 0, 'exam_weight' => '1', 'city_weight' => '1'];
        }
        [$exam, $city] = self::JUNIOR[$category];
        // 輔導、童軍、家政：七、八年級合成「綜合」一科乘 3，九年級仍是三科、各乘 1。
        if ($category === 'general') {
            if ($grade === 9) { $city = '1'; } else { $rule['merge_name'] = Page::l('category_general'); if ($name === Page::l('category_general_old')) { $rule['title'] = $rule['merge_name']; } }
        }
        return $rule + ['is_exam' => $exam === '0' ? 0 : 1, 'exam_weight' => $exam === '0' ? '1' : $exam, 'city_weight' => $city];
    }

    /** 某年級第一次出現的科目：沿用同學制最近一次的設定，沒有就依科目名稱。 */
    public static function ensure(array $term, int $grade, int $subjectId, string $name): void
    {
        $termId = (int)$term['id'];
        if (Db::row('SELECT id FROM {term_subjects} WHERE term_id=? AND grade=? AND subject_id=?', $termId, $grade, $subjectId)) { return; }
        $rule = Db::row('SELECT x.title,x.is_exam,x.written,x.exam_weight,x.city_weight,x.merge_name FROM {term_subjects} x JOIN {terms} t ON t.id=x.term_id
            WHERE x.subject_id=? AND x.grade=? AND t.level=? ORDER BY t.school_year DESC,t.semester DESC LIMIT 1', $subjectId, $grade, $term['level'])
            ?? self::defaults($name, $grade, $term['level']);
        // 同年級已有同名科目（例如理化與地球科學）時各用原名，並合併計算，避免自然被乘兩次。
        $same = $rule['title'] === '' ? null : Db::row('SELECT x.id,x.title FROM {term_subjects} x JOIN {subjects} s ON s.id=x.subject_id
            WHERE x.term_id=? AND x.grade=? AND (x.title=? OR x.merge_name=? OR s.name=?) LIMIT 1', $termId, $grade, $rule['title'], $rule['title'], $rule['title']);
        if ($same) {
            Db::exec('UPDATE {term_subjects} SET title=?,merge_name=? WHERE id=?', '', $rule['title'], (int)$same['id']);
            $rule = ['title' => '', 'merge_name' => $rule['title']] + $rule;
        }
        Db::insert('term_subjects', ['term_id' => $termId, 'grade' => $grade, 'subject_id' => $subjectId] + $rule);
    }

    /** 匯入時依名稱找科目：先比對該年級自訂的名稱，再比對原名。 */
    public static function find(int $termId, int $grade, string $name): ?int
    {
        $row = Db::row('SELECT subject_id AS id FROM {term_subjects} WHERE term_id=? AND grade=? AND title=?', $termId, $grade, $name)
            ?? Db::row('SELECT id FROM {subjects} WHERE name=?', $name);
        return $row ? (int)$row['id'] : null;
    }

    /** 由舊版升級：未鎖定的學期套用預設考科；已鎖定的學期維持原計分。 */
    public static function seed(): void
    {
        if (Db::row('SELECT id FROM {term_subjects} LIMIT 1')) { return; }
        Db::transaction(static function () {
            foreach (Db::rows('SELECT * FROM {terms} WHERE locked=0') as $term) {
                foreach (Db::rows('SELECT k.grade,c.subject_id,s.name FROM {courses} c JOIN {classes} k ON k.id=c.class_id JOIN {subjects} s ON s.id=c.subject_id
                    WHERE c.term_id=? GROUP BY k.grade,c.subject_id,s.name ORDER BY k.grade,MIN(c.id)', (int)$term['id']) as $row) {
                    self::ensure($term, (int)$row['grade'], (int)$row['subject_id'], $row['name']);
                }
            }
        });
    }

    /** 某年級有開課的科目與規則，以科目編號為鍵。沒有設定的舊學期一律不是考科。 */
    public static function of_grade(array $term, int $grade): array
    {
        $rows = [];
        foreach (Db::rows('SELECT s.id,s.name AS base,x.title,x.is_exam,x.written,x.exam_weight,x.city_weight,x.merge_name FROM
            (SELECT c.subject_id,MIN(c.id) AS first FROM {courses} c JOIN {classes} k ON k.id=c.class_id WHERE c.term_id=? AND k.grade=? GROUP BY c.subject_id) o
            JOIN {subjects} s ON s.id=o.subject_id LEFT JOIN {term_subjects} x ON x.term_id=? AND x.grade=? AND x.subject_id=s.id ORDER BY o.first',
            (int)$term['id'], $grade, (int)$term['id'], $grade) as $row) {
            if ($row['title'] === null) { $row = ['title' => '', 'is_exam' => 0] + array_filter($row, 'is_string') + self::defaults($row['base'], $grade, $term['level']); }
            $rows[(int)$row['id']] = ['id' => (int)$row['id'], 'base' => $row['base'], 'name' => $row['title'] === '' ? $row['base'] : $row['title'], 'is_exam' => (int)$row['is_exam'],
                'written' => (int)$row['written'], 'exam_weight' => Calculator::text(Calculator::units((string)$row['exam_weight'])),
                'city_weight' => Calculator::text(Calculator::units((string)$row['city_weight'])), 'merge' => $row['merge_name']];
        }
        return $rows;
    }

    /** 學生與家長可看的名次項目。 */
    public static function family(array $term): array
    {
        return array_values(array_intersect(self::FAMILY, explode(',', (string)$term['rank_family'])));
    }

    private static function weight(array $form, string $key, int $id, string $name): string
    {
        $text = is_string($form[$key][$id] ?? null) ? trim($form[$key][$id]) : '';
        if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/D', $text)) { throw Failure::of('rule_weight', $name); }
        return Calculator::text(Calculator::units($text));
    }

    private static function label(array $form, string $key, int $id, int $length): string
    {
        $text = $form[$key][$id] ?? null;
        if (!is_string($text)) { throw Failure::of('denied'); }
        $text = trim($text);
        if (mb_strlen($text, 'UTF-8') > $length) { throw Failure::of('text_long', $length); }
        return $text;
    }

    /** 後台修改某年級的科目顯示名稱；空白代表用匯入名稱。由呼叫端鎖定學期列。 */
    public static function rename(array $term, int $grade, array $titles): void
    {
        $names = $log = [];
        foreach (self::of_grade($term, $grade) as $id => $subject) {
            $name = self::label(['title' => $titles], 'title', $id, 40);
            if ($name === '') { $name = $subject['base']; }
            if (isset($names[$name])) { throw Failure::of('rule_name', $name); }
            $names[$name] = true;
            if ($name === $subject['name']) { continue; }
            // 舊學期可能還沒有設定列，先以目前規則補上。
            Db::exec('INSERT INTO {term_subjects} (term_id,grade,subject_id,title,is_exam,written,exam_weight,city_weight,merge_name) VALUES ? ON DUPLICATE KEY UPDATE title=VALUES(title)',
                [(int)$term['id'], $grade, $id, $name === $subject['base'] ? '' : $name, $subject['is_exam'], $subject['written'], $subject['exam_weight'], $subject['city_weight'], $subject['merge']]);
            $log[] = $subject['name'] . ' > ' . $name;
        }
        foreach (array_chunk($log, 6) as $part) { Db::audit('rules', $term['id'] . '-' . $grade . ': ' . implode(', ', $part)); }
    }

    /** @param array $form exam、written、diverse、exam_weight、city_weight、merge，皆以科目編號為鍵 */
    public static function save(int $termId, int $grade, array $form): void
    {
        Db::transaction(static function () use ($termId, $grade, $form) {
            $term = Terms::hold($termId);
            // 考科、比例與倍數會改變已鎖定段考的成績。
            if (Periods::locked($term, $grade)) { throw Failure::of('rule_locked'); }
            $groups = $log = [];
            foreach (self::of_grade($term, $grade) as $id => $subject) {
                $name = $subject['name'];
                $ratio = [trim(self::label($form, 'written', $id, 5)), trim(self::label($form, 'diverse', $id, 5))];
                if (!preg_match('/^\d{1,3},\d{1,3}$/D', implode(',', $ratio)) || (int)$ratio[0] + (int)$ratio[1] !== 100) { throw Failure::of('rule_ratio', $name); }
                $exam = isset($form['exam'][$id]) ? 1 : 0;
                $weights = [self::weight($form, 'exam_weight', $id, $name), self::weight($form, 'city_weight', $id, $name)];
                $merge = self::label($form, 'merge', $id, 20);
                if ($merge !== '') {
                    // 合併後是一科，倍數必須相同；段考倍數只看考科。
                    foreach (['city' => $weights[1]] + ($exam ? ['exam' => $weights[0]] : []) as $kind => $weight) {
                        if (($groups[$merge][$kind] ?? $weight) !== $weight) { throw Failure::of('rule_merge', $merge); }
                        $groups[$merge][$kind] = $weight;
                    }
                }
                Db::exec('INSERT INTO {term_subjects} (term_id,grade,subject_id,title,is_exam,written,exam_weight,city_weight,merge_name) VALUES ?
                    ON DUPLICATE KEY UPDATE title=VALUES(title),is_exam=VALUES(is_exam),written=VALUES(written),exam_weight=VALUES(exam_weight),city_weight=VALUES(city_weight),merge_name=VALUES(merge_name)',
                    [$termId, $grade, $id, $name === $subject['base'] ? '' : $name, $exam, (int)$ratio[0], $weights[0], $weights[1], $merge]);
                $log[] = $name . ($exam ? ' ' . implode(':', $ratio) . ' x' . $weights[0] : '') . ' / x' . $weights[1] . ($merge === '' ? '' : ' (' . $merge . ')');
            }
            foreach (array_chunk($log, 6) as $part) { Db::audit('rules', $termId . '-' . $grade . ': ' . implode(', ', $part)); }
        });
    }

    /** 名次規則與顯示不影響成績，段考鎖定後仍可修改。 */
    public static function saveDisplay(int $termId, string $homeroom, array $family, bool $absent, bool $makeup): void
    {
        if (!in_array($homeroom, self::HOMEROOM, true) || array_diff($family, self::FAMILY)) { throw Failure::of('denied'); }
        Db::exec('UPDATE {terms} SET rank_homeroom=?,rank_family=?,rank_absent=?,rank_makeup=? WHERE id=?', $homeroom, implode(',', $family), $absent, $makeup, $termId);
        Db::audit('display', $termId . ': homeroom=' . $homeroom . ' family=' . ($family ? implode('+', $family) : 'none') . ' absent=' . (int)$absent . ' makeup=' . (int)$makeup);
    }

    /** 切換國中／國小；已有班級的學期不能切換，以免年級與規則不一致。 */
    public static function saveLevel(int $termId, string $level): void
    {
        if (!isset(self::LEVELS[$level])) { throw Failure::of('denied'); }
        Db::transaction(static function () use ($termId, $level) {
            $term = Terms::open($termId);
            if ($term['level'] === $level) { return; }
            if (Db::row('SELECT id FROM {classes} WHERE term_id=? LIMIT 1', $termId)) { throw Failure::of('level_used'); }
            Db::exec('UPDATE {terms} SET level=? WHERE id=?', $level, $termId);
            Db::audit('rules', $termId . ': level=' . $level);
        });
    }

    public static function checkGrade(array $term, string $grade): int
    {
        [$from, $to] = self::LEVELS[$term['level']];
        if (!ctype_digit($grade) || (int)$grade < $from || (int)$grade > $to) { throw Failure::of('grade_invalid', $from, $to); }
        return (int)$grade;
    }

    public static function levels(array $term): array
    {
        return array_map(static fn($k) => ['key' => $k, 'name' => Page::l('level_' . $k), 'chosen' => $term['level'] === $k], array_keys(self::LEVELS));
    }

    /** 管理頁資料。 */
    public static function form(array $term, int $grade): array
    {
        [$from, $to] = self::LEVELS[$term['level']];
        if ($grade < $from || $grade > $to) { $grade = $from; }
        $family = self::family($term);
        return ['grade' => $grade, 'grades' => range($from, $to), 'subjects' => array_values(self::of_grade($term, $grade)), 'locked' => (bool)Periods::locked($term, $grade),
            'homeroom' => array_map(static fn($k) => ['key' => $k, 'name' => Page::l('rank_homeroom_' . $k), 'chosen' => $term['rank_homeroom'] === $k], self::HOMEROOM),
            'family' => array_map(static fn($k) => ['key' => $k, 'name' => Page::l('rank_family_' . $k), 'chosen' => in_array($k, $family, true)], self::FAMILY)];
    }
}
