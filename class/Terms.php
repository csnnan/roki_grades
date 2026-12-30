<?php
namespace XoopsModules\Roki_grades;

/** 學期與評量項目；各段次的鎖定、公布與開放時間見 Periods。 */
final class Terms
{
    public static function all(): array
    {
        return array_map([self::class, 'label'], Db::rows('SELECT * FROM {terms} ORDER BY school_year DESC,semester DESC'));
    }

    public static function label(array $term): array
    {
        $term['label'] = Page::l('term_label', $term['school_year'], $term['semester']);
        return $term;
    }

    public static function get(int $id): array
    {
        $term = Db::row('SELECT * FROM {terms} WHERE id=?', $id);
        if (!$term) { throw Failure::of('term_missing'); }
        return self::label($term);
    }

    /** 指定學期；未指定則取目前學期。沒有任何學期時回傳 null。 */
    public static function pick(int $id): ?array
    {
        if ($id > 0) { return self::get($id); }
        $term = Db::row('SELECT * FROM {terms} ORDER BY is_current DESC,school_year DESC,semester DESC LIMIT 1');
        return $term ? self::label($term) : null;
    }

    /** 交易內鎖定學期列，避免與鎖定／公布同時發生。 */
    public static function hold(int $id): array
    {
        $term = Db::row('SELECT * FROM {terms} WHERE id=? FOR UPDATE', $id);
        if (!$term) { throw Failure::of('term_missing'); }
        return self::label($term);
    }

    /** 交易內鎖定學期列，並確認段次尚未全部鎖定；$grade 為 0 時，所有年級都全部鎖定才拒絕。 */
    public static function open(int $id, int $grade = 0): array
    {
        $term = self::hold($id);
        if (Periods::closed($term, $grade)) { throw Failure::of('term_locked'); }
        return $term;
    }

    /** 今天所屬的民國學年度，8 月起算新學年。 */
    public static function school_year(): int
    {
        return (int)date('Y') - 1911 - ((int)date('n') < 8 ? 1 : 0);
    }

    /** 首頁「第一次設定」的六步。科目規則匯入時就有預設值、權限可以不指派，都無法判斷做完沒，狀態為 check。前三步齊了老師就能登錄。 */
    public static function setup(?array $term): array
    {
        $id = (int)($term['id'] ?? 0);
        $has = static fn(string $sql) => Db::row($sql . ' LIMIT 1', $id) !== null;
        $notice = $term ? Notice::settings($term) : ['school' => '', 'due' => []];
        $done = [
            'terms' => $term !== null,
            'roster' => $has('SELECT id FROM {enrollments} WHERE term_id=? AND active=1'),
            'courses' => $has('SELECT id FROM {courses} WHERE term_id=?') && !$has('SELECT id FROM {courses} WHERE term_id=? AND teacher_uid=0') && !$has('SELECT id FROM {classes} WHERE term_id=? AND homeroom_uid=0'),
            'subjects' => null,
            'permissions' => null,
            'notices' => $notice['school'] !== '' && !array_diff(array_column(self::exams($id), 'id'), array_keys($notice['due'])),
        ];
        $required = array_slice($done, 0, 3);
        $next = array_search(false, $required, true);
        $steps = [];
        foreach ($done as $page => $ok) {
            $no = count($steps) + 1;
            $steps[] = ['no' => $no, 'page' => $page, 'path' => $page . '.php' . ($id ? '?term=' . $id : ''), 'name' => Page::l('setup_' . $no), 'help' => Page::l('setup_' . $no . '_help'),
                'state' => $ok === null ? 'check' : ($ok ? 'done' : ($page === $next ? 'current' : 'todo'))];
        }
        return ['steps' => $steps, 'count' => count(array_filter($required)), 'open' => $next !== false, 'more' => $next === false && !$done['notices']];
    }

    /** 設定頁上方的提示：這一步的狀態與下一步。必要步驟與通知單都完成後不再顯示；下一步只連到有權限的頁面。 */
    public static function guide(string $page, ?array $term, array $menu): array
    {
        $setup = self::setup($term ?? self::pick(0));
        $here = array_column($setup['steps'], null, 'page')[$page] ?? null;
        if (!$here || (!$setup['open'] && !$setup['more'])) { return []; }
        $next = null;
        // 這一步還沒做完就不給下一步；必要步驟沒齊時，一律先回到第一個未完成的必要步驟。
        if (in_array($here['state'], ['done', 'check'], true) || ($setup['open'] && $here['state'] === 'todo')) {
            foreach ($setup['steps'] as $step) {
                if ($setup['open'] ? $step['state'] === 'current' : $step['no'] > $here['no'] && $step['state'] !== 'done') { $next = $step; break; }
            }
            if ($next && !in_array($next['page'] . '.php', array_column($menu, 'path'), true)) { $next = null; }
        }
        return ['text' => Page::l('setup_guide', $here['no'], $here['name']), 'state' => $here['state'], 'help' => $here['help'],
            'next' => $next ? ['path' => $next['path'], 'name' => Page::l('setup_next', $next['name'])] : null];
    }

    public static function components(int $termId): array
    {
        return Db::rows('SELECT * FROM {components} WHERE term_id=? ORDER BY sort,id', $termId);
    }

    /** 各次段考。 */
    public static function exams(int $termId): array
    {
        return array_values(array_filter(self::components($termId), static fn($component) => (int)$component['is_exam'] === 1));
    }

    public static function create(int $year, int $semester): int
    {
        if ($year < 80 || $year > 300 || !in_array($semester, [1, 2], true)) { throw Failure::of('term_invalid'); }
        return Db::transaction(static function () use ($year, $semester) {
            if (Db::row('SELECT id FROM {terms} WHERE school_year=? AND semester=?', $year, $semester)) { throw Failure::of('term_exists'); }
            $first = Db::row('SELECT id FROM {terms} LIMIT 1') === null;
            // 學制與名次設定沿用最近一個學期；科目設定在匯入課程時沿用。
            $last = Db::row('SELECT level,rank_homeroom,rank_family,rank_absent,rank_makeup,notice FROM {terms} ORDER BY school_year DESC,semester DESC LIMIT 1') ?? [];
            if ($last) { $last['notice'] = Notice::carry($last['notice']); }
            $id = Db::insert('terms', ['school_year' => $year, 'semester' => $semester, 'is_current' => $first ? 1 : 0] + $last);
            // 每次段考各有一欄平時成績；平時共 40%、段考共 60%，僅為起始值，「學期與公布」可改。
            foreach ([['default_regular1', '13.34'], ['default_exam1', '20'], ['default_regular2', '13.33'], ['default_exam2', '20'],
                ['default_regular3', '13.33'], ['default_exam3', '20']] as $i => [$key, $weight]) {
                Db::insert('components', ['term_id' => $id, 'name' => Page::l($key), 'weight' => $weight, 'sort' => $i + 1, 'is_exam' => $i % 2]);
            }
            Db::audit('term', $year . '-' . $semester . ' created');
            return $id;
        });
    }

    /** @param array $items [['id'=>int,'name'=>string,'weight'=>string,'is_exam'=>int], ...] */
    public static function saveSettings(int $id, string $pass, int $decimals, array $items): void
    {
        if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/D', $pass) || Calculator::units($pass) < 100 || Calculator::units($pass) > 10000
            || !in_array($decimals, [0, 1, 2], true)) {
            throw Failure::of('settings_invalid');
        }
        $total = 0;
        $names = [];
        foreach ($items as $item) {
            if ($item['name'] === '' || mb_strlen($item['name'], 'UTF-8') > 40 || isset($names[$item['name']])) { throw Failure::of('component_name'); }
            if (!preg_match('/^\d{1,3}(\.\d{1,2})?$/D', $item['weight'])) { throw Failure::of('component_weight'); }
            $names[$item['name']] = true;
            $total += Calculator::units($item['weight']);
        }
        if ($total !== 10000) { throw Failure::of('weight_total', Calculator::text($total)); }
        Db::transaction(static function () use ($id, $pass, $decimals, $items) {
            $term = self::hold($id);
            if (Periods::settled($term)) { throw Failure::of('settings_locked'); }
            $existing = array_column(self::components($id), null, 'id');
            Periods::restructure($term, array_values($existing), $items);
            $kept = array_filter(array_column($items, 'id'));
            foreach ($kept as $componentId) { if (!isset($existing[$componentId])) { throw Failure::of('denied'); } }
            foreach (array_diff(array_keys($existing), $kept) as $gone) {
                if (Db::row('SELECT id FROM {scores} WHERE component_id=? LIMIT 1', (int)$gone)) {
                    throw Failure::of('component_used', $existing[$gone]['name']);
                }
                Db::exec('DELETE FROM {components} WHERE id=?', (int)$gone);
            }
            // 先改成暫名，允許兩個項目互換名稱而不撞唯一鍵。
            foreach ($kept as $componentId) { Db::exec('UPDATE {components} SET name=? WHERE id=?', '#' . $componentId, $componentId); }
            foreach (array_values($items) as $i => $item) {
                if ($item['id']) {
                    Db::exec('UPDATE {components} SET name=?,weight=?,sort=?,is_exam=? WHERE id=?', $item['name'], $item['weight'], $i + 1, $item['is_exam'], $item['id']);
                } else {
                    Db::insert('components', ['term_id' => $id, 'name' => $item['name'], 'weight' => $item['weight'], 'sort' => $i + 1, 'is_exam' => $item['is_exam']]);
                }
            }
            Db::exec('UPDATE {terms} SET pass_score=?,decimals=? WHERE id=?', $pass, $decimals, $id);
            Db::audit('settings', $id . ': pass=' . $pass . ' decimals=' . $decimals . ' '
                . implode(', ', array_map(static fn($i) => $i['name'] . '=' . $i['weight'] . ($i['is_exam'] ? '*' : ''), $items)));
        });
    }

    public static function set_current(int $id): void
    {
        Db::transaction(static function () use ($id) {
            $term = self::hold($id);
            Db::exec('UPDATE {terms} SET is_current=(id=?)', $id);
            Db::audit('state', $term['school_year'] . '-' . $term['semester'] . ' ' . Page::l('act_term_current'));
        });
    }

    public static function of_student(int $studentId): array
    {
        return array_map([self::class, 'label'], Db::rows('SELECT t.* FROM {enrollments} e JOIN {terms} t ON t.id=e.term_id
            WHERE e.student_id=? ORDER BY t.school_year DESC,t.semester DESC', $studentId));
    }

    /** 各評量項目在各年級的 [已登錄, 應登錄] 格數；應登錄＝在學學生 × 課程，考科的定期評量有筆試與多元兩格。用來判斷能否鎖定。 */
    public static function progress(int $termId): array
    {
        $total = Db::rows('SELECT k.grade,COUNT(*) AS n,COALESCE(SUM(x.is_exam),0) AS exam FROM {courses} c JOIN {enrollments} e ON e.class_id=c.class_id AND e.active=1
            JOIN {classes} k ON k.id=c.class_id' . Subjects::JOIN . 'WHERE c.term_id=? GROUP BY k.grade', $termId);
        $done = [];
        foreach (Db::rows('SELECT x.component_id,k.grade,COUNT(*) AS n FROM {scores} x JOIN {components} m ON m.id=x.component_id
            JOIN {enrollments} e ON e.term_id=m.term_id AND e.student_id=x.student_id AND e.active=1
            JOIN {courses} c ON c.class_id=e.class_id AND c.subject_id=x.subject_id
            JOIN {classes} k ON k.id=c.class_id
            LEFT JOIN {term_subjects} r ON r.term_id=m.term_id AND r.grade=k.grade AND r.subject_id=x.subject_id WHERE m.term_id=? AND (x.part=0 OR (m.is_exam=1 AND r.is_exam=1)) GROUP BY x.component_id,k.grade', $termId) as $row) { $done[$row['component_id']][$row['grade']] = (int)$row['n']; }
        $components = self::components($termId);
        foreach ($components as &$component) {
            $component['progress'] = [];
            foreach ($total as $row) { $component['progress'][(int)$row['grade']] = [$done[$component['id']][$row['grade']] ?? 0, (int)$row['n'] + ((int)$component['is_exam'] ? (int)$row['exam'] : 0)]; }
        }
        return $components;
    }

    /** 將表單的平行陣列整理成評量項目；名稱與配分皆空白的列略過（既有項目即為刪除）。 */
    public static function items(array $ids, array $names, array $weights, array $kinds): array
    {
        $items = [];
        foreach ($names as $i => $name) {
            $weight = $weights[$i] ?? '';
            if (!is_string($name) || !is_string($weight)) { throw Failure::of('denied'); }
            $item = ['id' => (int)($ids[$i] ?? 0), 'name' => trim($name), 'weight' => trim($weight), 'is_exam' => ($kinds[$i] ?? '') === '1' ? 1 : 0];
            if ($item['name'] !== '' || $item['weight'] !== '') { $items[] = $item; }
        }
        return $items;
    }
}
