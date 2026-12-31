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

    /** 個別班級另訂的臺南市加權。 */
    private static function special(int $termId, int $grade): array
    {
        return Db::rows('SELECT c.id,c.subject_id,c.city_weight,' . self::NAME . ',k.name AS class_name FROM {courses} c JOIN {subjects} s ON s.id=c.subject_id
            JOIN {classes} k ON k.id=c.class_id' . self::JOIN . 'WHERE c.term_id=? AND k.grade=? AND c.city_weight IS NOT NULL ORDER BY k.name,c.id', $termId, $grade);
    }

    /** 出現最多次的倍數；次數相同時取較大者。 */
    public static function common(array $weights): string
    {
        $count = array_count_values($weights);
        uksort($count, static fn($a, $b) => [$count[$b], (float)$b] <=> [$count[$a], (float)$a]);
        return (string)array_key_first($count);
    }

    /**
     * 由配課表記錄臺南市加權：多數班級的倍數存為年級設定，不同的班級另存在課程。檔案沒有的班級維持原來的倍數。
     * 由呼叫端鎖定學期列。匯入不受段考鎖定限制，只在頁面提醒。
     * @param array $marks [科目編號 => [班級編號 => 倍數]]
     * @return array 因與其他科目合併計算而沒有更動的科目名稱
     */
    public static function record(array $term, int $grade, array $marks): array
    {
        $rules = self::of_grade($term, $grade);
        $merged = array_count_values(array_filter(array_column($rules, 'merge'), 'strlen'));
        $skipped = $log = [];
        foreach ($marks as $id => $given) {
            $rule = $rules[$id];
            // 合併計算的科目只有一個倍數，無法由單科的數字決定。
            if ($rule['merge'] !== '' && $merged[$rule['merge']] > 1) { $skipped[] = $rule['name']; continue; }
            $now = $own = $names = [];
            foreach (Db::rows('SELECT c.id,c.class_id,c.city_weight,k.name FROM {courses} c JOIN {classes} k ON k.id=c.class_id WHERE c.term_id=? AND k.grade=? AND c.subject_id=? ORDER BY k.name',
                (int)$term['id'], $grade, $id) as $row) {
                $own[$row['id']] = $row['city_weight'] === null ? null : Calculator::text(Calculator::units((string)$row['city_weight']));
                $now[$row['id']] = $given[$row['class_id']] ?? $own[$row['id']] ?? $rule['city_weight'];
                $names[$row['id']] = $row['name'];
            }
            $main = self::common($now);
            if ($main !== $rule['city_weight']) {
                Db::exec('UPDATE {term_subjects} SET city_weight=? WHERE term_id=? AND grade=? AND subject_id=?', $main, (int)$term['id'], $grade, $id);
                $log[] = $rule['name'] . ' / x' . $main;
            }
            foreach ($now as $course => $weight) {
                $weight = $weight === $main ? null : $weight;
                if ($weight === $own[$course]) { continue; }
                Db::exec('UPDATE {courses} SET city_weight=? WHERE id=?', $weight, $course);
                $log[] = $names[$course] . ' ' . $rule['name'] . ' / x' . ($weight ?? $main);
            }
        }
        foreach (array_chunk($log, 6) as $part) { Db::audit('rules', $term['id'] . '-' . $grade . ': ' . implode(', ', $part)); }
        return $skipped;
    }

    /** 儲存個別班級的臺南市加權：空白或與年級相同即取消。$cities 為 [科目編號 => 年級倍數]，$merges 為 [科目編號 => 合併名稱]。 */
    private static function saveSpecial(int $termId, int $grade, array $form, array $cities, array $merges): array
    {
        $merged = array_count_values(array_filter($merges, 'strlen'));
        $want = [];
        foreach (self::special($termId, $grade) as $row) {
            $want[(int)$row['id']] = $row + ['text' => trim(self::label($form, 'special', (int)$row['id'], 5))];
        }
        $add = array_map(static fn($key) => is_string($form[$key] ?? null) ? trim($form[$key]) : '', ['add_class' => 'add_class', 'add_subject' => 'add_subject', 'add_weight' => 'add_weight']);
        if (implode('', $add) !== '') {
            if (in_array('', $add, true)) { throw Failure::of('special_blank'); }
            $row = Db::row('SELECT c.id,c.subject_id,c.city_weight,' . self::NAME . ',k.name AS class_name FROM {courses} c JOIN {subjects} s ON s.id=c.subject_id
                JOIN {classes} k ON k.id=c.class_id' . self::JOIN . 'WHERE c.term_id=? AND k.grade=? AND k.id=? AND c.subject_id=?', $termId, $grade, (int)$add['add_class'], (int)$add['add_subject']);
            if (!$row) { throw Failure::of('special_none'); }
            $want[(int)$row['id']] = $row + ['text' => $add['add_weight']];
        }
        $log = [];
        foreach ($want as $id => $row) {
            $sid = (int)$row['subject_id'];
            $name = $row['class_name'] . ' ' . $row['subject'];
            $weight = $row['text'] === '' ? null : self::weight(['special' => [$id => $row['text']]], 'special', $id, $name);
            if ($weight === $cities[$sid]) { $weight = null; }
            if ($weight !== null && $merges[$sid] !== '' && $merged[$merges[$sid]] > 1) { throw Failure::of('special_merge', $name); }
            if (Db::exec('UPDATE {courses} SET city_weight=? WHERE id=?', $weight, $id)) { $log[] = $name . ' / x' . ($weight ?? $cities[$sid]); }
        }
        return $log;
    }

    /** @param array $form exam、written、diverse、exam_weight、city_weight、merge，皆以科目編號為鍵；special 以課程編號為鍵；add_class、add_subject、add_weight */
    public static function save(int $termId, int $grade, array $form): void
    {
        Db::transaction(static function () use ($termId, $grade, $form) {
            $term = Terms::hold($termId);
            // 考科、比例與倍數會改變已鎖定段考的成績。
            if (Periods::locked($term, $grade)) { throw Failure::of('rule_locked'); }
            $groups = $log = $cities = $merges = [];
            foreach (self::of_grade($term, $grade) as $id => $subject) {
                $name = $subject['name'];
                $ratio = [trim(self::label($form, 'written', $id, 5)), trim(self::label($form, 'diverse', $id, 5))];
                if (!preg_match('/^\d{1,3},\d{1,3}$/D', implode(',', $ratio)) || (int)$ratio[0] + (int)$ratio[1] !== 100) { throw Failure::of('rule_ratio', $name); }
                $exam = isset($form['exam'][$id]) ? 1 : 0;
                $weights = [self::weight($form, 'exam_weight', $id, $name), self::weight($form, 'city_weight', $id, $name)];
                $merge = self::label($form, 'merge', $id, 20);
                [$cities[$id], $merges[$id]] = [$weights[1], $merge];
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
            $log = array_merge($log, self::saveSpecial($termId, $grade, $form, $cities, $merges));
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
            'special' => array_map(static fn($row) => ['weight' => Calculator::text(Calculator::units((string)$row['city_weight']))] + $row, self::special((int)$term['id'], $grade)),
            'classes' => Db::rows('SELECT id,name FROM {classes} WHERE term_id=? AND grade=? ORDER BY name', (int)$term['id'], $grade),
            'homeroom' => array_map(static fn($k) => ['key' => $k, 'name' => Page::l('rank_homeroom_' . $k), 'chosen' => $term['rank_homeroom'] === $k], self::HOMEROOM),
            'family' => array_map(static fn($k) => ['key' => $k, 'name' => Page::l('rank_family_' . $k), 'chosen' => in_array($k, $family, true)], self::FAMILY)];
    }
}
