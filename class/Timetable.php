<?php
namespace XoopsModules\Roki_grades;

/**
 * 由好成績的配課表（各年級一張工作表，班級×科目）或欣河排課系統的課表（一列一門課）匯入導師與課程。
 * 也處理只填導師的範本。先預覽再寫入；姓名對應的網站帳號一律由管理者確認。
 */
final class Timetable
{
    private const MAX_PLAIN = 2097152;

    /** 語言檔中以 | 分隔的清單。 */
    private static function words(string $key): array
    {
        return explode('|', Page::l($key));
    }

    /** 已知科目：名稱 => [標準名稱, 領域]。以好成績配課表的科目為準；未列出的（社團、輔導課、空白課程等）預設不匯入。 */
    private static function known(): array
    {
        $known = [];
        foreach (self::words('timetable_subjects') as $item) {
            [$left, $aliases] = explode('=', $item);
            [$name, $domain] = explode('>', $left);
            foreach (array_filter([$name, ...explode(',', $aliases)]) as $alias) { $known[$alias] = [$name, $domain]; }
        }
        return $known;
    }

    /** 班級名稱 => 「年級-班號」；接受 101、701、一01、三1、七年3班。無法辨識為空字串。 */
    public static function room(string $name, string $level): string
    {
        $digits = array_flip(self::words('timetable_digits'));
        $first = mb_substr($name, 0, 1, 'UTF-8');
        $grade = ctype_digit($first) ? (int)$first : (int)($digits[$first] ?? -1) + 1;
        if ($grade < 1 || !preg_match('/^\D*(\d{1,2})\D*$/uD', mb_substr($name, 1, null, 'UTF-8'), $m) || (int)$m[1] === 0) { return ''; }
        // 國中的一、二、三年級在本系統是七、八、九年級。
        if ($level === 'junior' && $grade <= 3) { $grade += 6; }
        return $grade . '-' . (int)$m[1];
    }

    /**
     * 解析檔案。@param array $sheets [工作表名稱 => [列號 => 欄位]]
     * @return array kind、year、semester、subjects、teachers、rows [班級, 科目, [[教師, 節數], ...]]、changes [班級, 科目, 教師]
     */
    public static function parse(array $sheets): array
    {
        $sheets = array_filter($sheets, static fn($rows) => count($rows) > 1);
        $first = $sheets ? reset($sheets) : [];
        $header = $first ? reset($first) : [];
        $found = array_diff(self::words('timetable_columns'), $header) ? self::matrix($sheets) : self::listed($first);
        foreach ($found['teachers'] as $name) { if (mb_strlen($name, 'UTF-8') > 60) { throw Failure::of('field_long', Page::l('teacher'), 60); } }
        return $found;
    }

    /** 名稱 => 序號；第一次出現時加入清單。 */
    private static function index(array &$list, string $name): int
    {
        $at = array_search($name, $list, true);
        if ($at === false) { $list[] = $name; $at = count($list) - 1; }
        return $at;
    }

    /** 欣河：一列一門課。 */
    private static function listed(array $rows): array
    {
        [$class, $subject, $teacher, $periods, $code, $number, $year, $semester] = [...self::words('timetable_columns'), ...self::words('timetable_optional')];
        $titles = ['class' => $class, 'subject' => $subject, 'teacher' => $teacher, 'periods' => $periods, 'code' => $code, 'number' => $number, 'year' => $year, 'semester' => $semester];
        $records = Sheet::records($rows, $titles, ['class', 'subject', 'periods', 'teacher']);
        $codes = $numbers = $terms = [];
        foreach ($records as $r) {
            $codes[$r['subject']][mb_substr($r['class'], 0, 1, 'UTF-8')][$r['code'] ?? ''] = true;
            if ($r['teacher'] !== '') { $numbers[$r['teacher']][$r['number'] ?? ''] = true; }
            $terms[($r['year'] ?? '') . '-' . ($r['semester'] ?? '')] = true;
        }
        if (count($terms) > 1) { throw Failure::of('timetable_terms'); }
        $found = ['kind' => 'xinhe', 'year' => (int)($r['year'] ?? 0), 'semester' => (int)($r['semester'] ?? 0), 'subjects' => [], 'teachers' => [], 'rows' => [], 'changes' => []];
        $cells = [];
        foreach ($records as $line => $r) {
            if ($r['class'] === '' || $r['subject'] === '') { throw new Failure(Page::l('row_error', $line, Page::l('timetable_blank'))); }
            self::periods($r['periods'], (string)$line);
            // 同年級以不同代碼開了同名科目（例如兩種體育專長）時，依代碼順序加上序號。
            $same = array_keys($codes[$r['subject']][mb_substr($r['class'], 0, 1, 'UTF-8')]);
            sort($same);
            $name = $r['subject'] . (count($same) > 1 ? array_search($r['code'], array_map('strval', $same), true) + 1 : '');
            $who = -1;
            // 同名教師以教師代碼區分。
            if ($r['teacher'] !== '') { $who = self::index($found['teachers'], $r['teacher'] . (count($numbers[$r['teacher']]) > 1 ? Page::l('timetable_same', $r['number']) : '')); }
            $cells[$r['class']][self::index($found['subjects'], $name)][] = [$who, $r['periods']];
        }
        foreach ($cells as $room => $subjects) { foreach ($subjects as $id => $list) { $found['rows'][] = [(string)$room, $id, self::teachers($list)]; } }
        return $found;
    }

    /** 同一門課的各列：有教師的列優先，同一教師的節數相加，節數多的在前。 */
    private static function teachers(array $list): array
    {
        $sum = [];
        foreach ($list as [$who, $periods]) { $sum[$who] = ($sum[$who] ?? 0) + Calculator::units($periods); }
        if (count($sum) > 1) { unset($sum[-1]); }
        arsort($sum);
        return array_map(static fn($who, $units) => [$who, Calculator::text($units)], array_keys($sum), $sum);
    }

    private static function periods(string $periods, string $line): void
    {
        if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/D', $periods) || Calculator::units($periods) === 0) { throw new Failure(Page::l('row_error', $line, Page::l('periods_invalid'))); }
    }

    /** 好成績：第一欄是班級，其餘欄位標題為「科目(節數)」。標題空白、緊接在科目右邊的欄位是期中更換的教師。 */
    private static function matrix(array $sheets): array
    {
        $found = ['kind' => 'haochengji', 'year' => 0, 'semester' => 0, 'subjects' => [], 'teachers' => [], 'rows' => [], 'changes' => []];
        $seen = [];
        foreach ($sheets as $rows) {
            $top = array_key_first($rows);
            $header = $rows[$top];
            unset($rows[$top]);
            if (($header[0] ?? '') !== Page::l('class')) { continue; }
            $width = max(array_map(static fn($row) => count($row), [$header, ...$rows]));
            $columns = [];
            $last = null;
            for ($i = 1; $i < $width; $i++) {
                if (preg_match('/^(.+?)\s*[(（]\s*(\d{1,2}(?:\.\d{1,2})?)\s*[)）]$/uD', $header[$i] ?? '', $m)) {
                    self::periods($m[2], $header[$i]);
                    $columns[$i] = $last = [self::index($found['subjects'], $m[1]), $m[2], false];
                } elseif (($header[$i] ?? '') === '' && $last) {
                    $columns[$i] = [$last[0], '', true];
                }
            }
            $adjusts = in_array(true, array_column($columns, 2), true) && array_filter($rows, static function ($row) use ($columns) {
                foreach ($columns as $i => $c) { if ($c[2] && ($row[$i] ?? '') !== '') { return true; } }
                return false;
            });
            foreach ($rows as $line => $row) {
                $room = $row[0] ?? '';
                if ($room === '') { continue; }
                foreach ($columns as $i => [$subject, $periods, $change]) {
                    $names = preg_split('/[、,，;；\/]\s*/u', $row[$i] ?? '', -1, PREG_SPLIT_NO_EMPTY);
                    if (!$names) { continue; }
                    $ids = array_map(static function ($name) use (&$found) { return self::index($found['teachers'], trim($name)); }, $names);
                    if ($change) { $found['changes'][] = [$room, $subject, $ids[0]]; continue; }
                    if (isset($seen[$room][$subject])) {
                        if ($seen[$room][$subject] === [$ids, $periods]) { continue; }
                        // 期中更換表會重列原教師；其他重複代表檔案有誤。
                        if ($adjusts) { continue; }
                        throw new Failure(Page::l('row_error', $line, Page::l('course_duplicate', $room, $found['subjects'][$subject])));
                    }
                    $seen[$room][$subject] = [$ids, $periods];
                    $found['rows'][] = [$room, $subject, array_map(static fn($id) => [$id, Calculator::text(Calculator::units($periods))], array_values(array_unique($ids)))];
                }
            }
        }
        if (!$found['rows']) { throw Failure::of('timetable_format'); }
        return $found;
    }

    /** 導師範本：全部班級，帶入目前的導師。 */
    public static function homeroomTemplate(int $termId): array
    {
        $classes = Classes::homerooms($termId);
        if (!$classes) { throw Failure::of('homeroom_need'); }
        return [[Page::l('class'), Page::l('homeroom_person'), Page::l('homeroom')], ...array_map(static fn($class) => [$class['name'], $class['person'], $class['homeroom']], $classes)];
    }

    /** 導師範本 => 與課表相同的解析結果，走同一個預覽。姓名、帳號都留白的班級不更動。 */
    public static function homeroomFile(int $termId, array $rows): array
    {
        return self::homeroomRows($rows, array_column(Classes::homerooms($termId), null, 'name'));
    }

    /** @param array $now 班級名稱 => 目前的導師（person、homeroom） */
    public static function homeroomRows(array $rows, array $now): array
    {
        $found = ['kind' => 'template', 'year' => 0, 'semester' => 0, 'subjects' => [self::words('timetable_homeroom_names')[0]], 'teachers' => [], 'unames' => [], 'rows' => [], 'changes' => []];
        $keys = $seen = [];
        $titles = ['class' => Page::l('class'), 'name' => Page::l('homeroom_person'), 'uname' => Page::l('homeroom')];
        foreach (Sheet::records($rows, $titles, ['class']) as $line => $r) {
            $name = $r['name'] ?? '';
            $uname = $r['uname'] ?? '';
            if ($name === '' && $uname === '') { continue; }
            if ($r['class'] === '') { throw new Failure(Page::l('row_error', $line, Page::l('field_required', $titles['class']))); }
            if (($seen[$r['class']] ?? null) === [$name, $uname]) { continue; }
            if (isset($seen[$r['class']])) { throw new Failure(Page::l('row_error', $line, Page::l('homeroom_duplicate', $r['class']))); }
            if (max(mb_strlen($name, 'UTF-8'), mb_strlen($uname, 'UTF-8')) > 60) { throw new Failure(Page::l('row_error', $line, Page::l('field_long', Page::l('teacher'), 60))); }
            $seen[$r['class']] = [$name, $uname];
            // 範本帶有原導師的姓名與帳號；只改了其中一格時，另一格是舊的，不可採用。
            $was = ($now[$r['class']] ?? []) + ['person' => '', 'homeroom' => '', 'homeroom_key' => ''];
            $held = $was['homeroom_key'];
            $same = $name === $was['person'] || ($held !== '' && Mask::key($name) === $held);
            if ($name !== '' && $uname !== '' && $was['person'] !== '' && $was['homeroom'] !== '') {
                if ($uname === $was['homeroom'] && !$same) { $uname = ''; } elseif ($uname !== $was['homeroom'] && $same) { $name = ''; }
            }
            // 範本帶出的是遮蔽後的姓名；沒有改動時沿用原本的比對碼。
            $key = $name !== '' && $name === $was['person'] ? $held : '';
            $who = $keys[$name . "\n" . $uname . "\n" . $key] ??= count($found['teachers']);
            if ($key !== '') { $found['keys'][$who] = $key; }
            $found['teachers'][$who] = $name !== '' ? $name : $uname;
            $found['unames'][$who] = $uname;
            $found['rows'][] = [$r['class'], 0, [[$who, '1']]];
        }
        if (!$found['rows']) { throw Failure::of('homeroom_empty'); }
        return $found;
    }

    /** 教師的比對碼。 */
    private static function key(array $found, int $who): string
    {
        return $found['keys'][$who] ?? Mask::key($found['teachers'][$who]);
    }

    /** 要寫入資料庫的 [教師姓名, 比對碼]；範本只填帳號時沒有姓名可記。 */
    private static function person(array $found, int $who): array
    {
        $name = $found['teachers'][$who] ?? '';
        if ($name === ($found['unames'][$who] ?? null)) { return ['', '']; }
        return isset($found['keys'][$who]) ? [$name, $found['keys'][$who]] : Mask::store('teachers', $name);
    }

    /** 班級 => 導師序號，取自自治課。 */
    public static function homerooms(array $found): array
    {
        $names = self::words('timetable_homeroom_names');
        $list = [];
        foreach ($found['rows'] as [$room, $subject, $teachers]) {
            if (in_array($found['subjects'][$subject], $names, true) && $teachers[0][0] >= 0) { $list[$room] ??= $teachers[0][0]; }
        }
        return $list;
    }

    /** 預覽頁帶回的解析結果；加上簽章，寫入時不必重新上傳也不怕被改。 */
    public static function pack(array $found): string
    {
        $body = base64_encode((string)gzcompress((string)json_encode($found, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 9));
        return self::sign($body) . '.' . $body;
    }

    private static function sign(string $body): string
    {
        return hash_hmac('sha256', 'timetable ' . Access::actor() . ' ' . $body, XOOPS_DB_PASS . XOOPS_ROOT_PATH);
    }

    public static function unpack(string $text): array
    {
        [$sign, $body] = explode('.', $text, 2) + ['', ''];
        if ($body === '' || !hash_equals(self::sign($body), $sign)) { throw Failure::of('timetable_expired'); }
        return json_decode((string)gzuncompress((string)base64_decode($body), self::MAX_PLAIN), true, 16, JSON_THROW_ON_ERROR);
    }

    /** 檔案中的班級 => 本學期的班級；沒有的列入 missing。 */
    private static function rooms(array $term, array $found): array
    {
        $own = $exact = $map = $missing = [];
        foreach (Classes::get_all((int)$term['id']) as $class) {
            $exact[$class['name']] = $class;
            $key = self::room($class['name'], $term['level']);
            if ($key !== '') { $own[$key] = $class; }
        }
        foreach (array_unique(array_map('strval', array_column($found['rows'], 0))) as $name) {
            $key = self::room($name, $term['level']);
            if (isset($exact[$name]) || isset($own[$key])) { $map[$name] = $exact[$name] ?? $own[$key]; } else { $missing[] = $name; }
        }
        if (!$map) { throw Failure::of('timetable_classes'); }
        return [$map, $missing, array_diff(array_column($exact, 'name'), array_column($map, 'name'))];
    }

    /** 之前匯入時管理者確認過的教師帳號（比對碼 => 帳號）；同一姓名對到不同帳號者不採用。 */
    private static function remembered(): array
    {
        $uids = [];
        foreach (Db::rows("SELECT teacher_name AS name,teacher_key AS name_key,teacher_uid AS uid FROM {courses} WHERE teacher_uid>0 AND teacher_name<>''
            UNION SELECT homeroom_name,homeroom_key,homeroom_uid FROM {classes} WHERE homeroom_uid>0 AND homeroom_name<>''") as $row) { $uids[Mask::of($row['name'], $row['name_key'])][(int)$row['uid']] = (int)$row['uid']; }
        $uids = array_map('current', array_filter($uids, static fn($list) => count($list) === 1));
        $names = Page::names($uids);
        return array_filter(array_map(static fn($uid) => $names[$uid] ?? '', $uids));
    }

    /** 網站上姓名相同的帳號。姓名可由使用者自行修改，因此只列為建議，不自動採用；學生帳號不列。 */
    private static function hints(array $names): array
    {
        $students = array_column(Db::rows('SELECT uid FROM {students} WHERE uid IS NOT NULL'), 'uid', 'uid');
        $member = xoops_getHandler('member');
        $groups = $member->getGroupList();
        $hints = [];
        foreach (Page::people($names) as $row) {
            if (isset($students[$row['uid']])) { continue; }
            $own = array_diff($member->getGroupsByUser((int)$row['uid']), [XOOPS_GROUP_USERS]);
            $hints[$row['name']][] = ['uname' => $row['uname'], 'groups' => implode('、', array_map(static fn($id) => htmlspecialchars_decode((string)($groups[$id] ?? $id), ENT_QUOTES), $own))];
        }
        return $hints;
    }

    private static function check(array $term, array $found): void
    {
        if ($found['year'] && ($found['year'] !== (int)$term['school_year'] || $found['semester'] !== (int)$term['semester'])) {
            throw Failure::of('timetable_term', $found['year'], $found['semester'], $term['label']);
        }
    }

    /** 預覽。@param bool $homeroom 只匯入導師 */
    public static function plan(array $term, array $found, bool $homeroom): array
    {
        self::check($term, $found);
        [$map, $missing, $rest] = self::rooms($term, $found);
        $plan = ['homeroom' => $homeroom, 'kind' => Page::l('timetable_kind_' . $found['kind']), 'data' => self::pack($found), 'rooms' => count($map), 'missing' => implode('、', $missing),
            'rest' => implode('、', $rest), 'subjects' => [], 'conflicts' => [], 'none' => '', 'changes' => [], 'locked' => []];
        $jobs = $lost = $moved = [];
        foreach (self::homerooms($found) as $room => $who) {
            if (!isset($map[$room])) { continue; }
            $jobs[$who]['rooms'][] = $map[$room]['name'];
            if ((int)$map[$room]['homeroom_uid'] && Mask::of($map[$room]['homeroom_name'], $map[$room]['homeroom_key']) !== self::key($found, $who) && $map[$room]['homeroom'] !== ($found['unames'][$who] ?? '')) { $moved[] = $map[$room]['name']; }
        }
        $have = array_merge(...array_column($jobs, 'rooms'));
        $plan['none'] = implode('、', array_diff(array_column($map, 'name'), $have));
        $plan['count'] = count($have);
        $plan['moved'] = count($moved);
        if (!$homeroom) {
            $jobs = array_map(static fn($job) => $job + ['count' => 0], $jobs);
            $plan = self::courses($term, $found, $map, $jobs, $lost) + $plan;
        }
        $plan['lost'] = count($lost);
        ksort($jobs);
        $known = self::remembered();
        $names = array_map(static fn($who) => $found['teachers'][$who], array_keys($jobs));
        $hints = self::hints($names);
        $match = Teachers::match(array_map(static fn($who) => self::key($found, $who), array_keys($jobs)));
        foreach ($jobs as $who => $job) {
            if (!$homeroom && !$job['count']) { continue; }
            $name = $found['teachers'][$who];
            $key = self::key($found, $who);
            $uname = ($found['unames'][$who] ?? '') ?: ($known[$key] ?? '');
            // 教師認證系統中只有一位同名者才帶入；同名者各有帳號時只列為建議。
            $own = $match[$key] ?? [];
            if ($uname === '' && count($own) === 1) { $uname = $own[0]['uname']; }
            $wait = $uname === '' ? implode('、', array_column(array_filter($own, static fn($x) => $x['uname'] === ''), 'account')) : '';
            $offer = array_column($hints[$name] ?? [], null, 'uname');
            foreach ($own as $x) { if ($x['uname'] !== '') { $offer[$x['uname']] ??= ['uname' => $x['uname'], 'groups' => '']; } }
            $plan['teachers'][] = ['id' => $who, 'name' => $name, 'uname' => $uname, 'hints' => $uname !== '' ? [] : array_values($offer), 'wait' => $wait, 'alone' => count($own) === 1,
                'rooms' => implode('、', $job['rooms'] ?? []), 'count' => $job['count'] ?? 0];
        }
        $plan['teachers'] ??= [];
        return $plan;
    }

    /** 課程部分的預覽：科目對照、一課多師、期中更換，以及鎖定的年級。 */
    private static function courses(array $term, array $found, array $map, array &$jobs, array &$lost): array
    {
        $known = self::known();
        $now = $owned = [];
        foreach (Courses::get_all((int)$term['id']) as $course) {
            $owned[$course['subject']] ??= $course['domain'];
            $now[$course['class_id'] . "\n" . $course['subject']] = $course;
        }
        $subjects = $conflicts = $changes = $count = $marks = [];
        $weighted = $found['kind'] === 'haochengji';
        foreach ($found['rows'] as [$room, $id, $teachers]) {
            if (!isset($map[$room])) { continue; }
            if ($weighted) { $marks[$id][$map[$room]['grade']][$map[$room]['name']] = $teachers[0][1]; }
            $count[$id][$map[$room]['grade']] = ($count[$id][$map[$room]['grade']] ?? 0) + 1;
            foreach ($teachers as [$who]) { if ($who >= 0) { $jobs[$who]['count'] = ($jobs[$who]['count'] ?? 0) + 1; } }
            if (count($teachers) > 1) {
                $conflicts[] = ['key' => $map[$room]['id'] . '_' . $id, 'room' => $map[$room]['name'], 'subject' => $found['subjects'][$id], 'periods' => $teachers[0][1],
                    'teachers' => array_map(static fn($t) => ['id' => $t[0], 'name' => $found['teachers'][$t[0]], 'periods' => $t[1]], $teachers)];
            }
        }
        $catalog = Catalog::get_all($term);
        foreach ($count as $id => $grades) {
            $label = $found['subjects'][$id];
            [$name, $domain] = $known[$label] ?? self::other($label, $catalog);
            $name = isset($owned[$label]) ? $label : $name;
            ksort($grades);
            $subjects[$id] = ['id' => $id, 'weights' => array_map(static fn($grade) => self::weights((int)$grade, $marks[$id][$grade] ?? []), array_keys($grades)), 'label' => $label, 'name' => $name, 'domain' => $owned[$name] ?? $domain, 'chosen' => $found['kind'] === 'haochengji' || isset($known[$label]) || isset($owned[$name]),
                'grades' => implode('、', array_map(static fn($grade, $n) => Page::l('timetable_grade', $grade, $n), array_keys($grades), $grades))];
        }
        // 先列預設要匯入的科目。
        uasort($subjects, static fn($a, $b) => [$b['chosen'], $a['id']] <=> [$a['chosen'], $b['id']]);
        foreach ($found['rows'] as [$room, $id, $teachers]) {
            $course = isset($map[$room]) && $subjects[$id]['chosen'] ? $now[$map[$room]['id'] . "\n" . $subjects[$id]['name']] ?? null : null;
            if ($course && (int)$course['teacher_uid'] && $teachers[0][0] >= 0 && Mask::of($course['teacher_name'], $course['teacher_key']) !== self::key($found, $teachers[0][0])) { $lost[] = $course['id']; }
        }
        foreach ($found['changes'] as [$room, $id, $who]) {
            if (!isset($map[$room])) { continue; }
            $jobs[$who]['count'] = ($jobs[$who]['count'] ?? 0) + 1;
            $changes[$found['subjects'][$id] . ' → ' . $found['teachers'][$who]][] = $map[$room]['name'];
        }
        return ['weighted' => $weighted, 'subjects' => $subjects, 'conflicts' => $conflicts, 'locked' => Periods::alerts($term, array_column($map, 'grade')),
            'changes' => array_map(static fn($name, $rooms) => $name . '：' . implode('、', $rooms), array_keys($changes), $changes)];
    }

    /** 預覽用的文字：年級的倍數，以及倍數不同的班級。 */
    private static function weights(int $grade, array $marks): string
    {
        if (!$marks) { return ''; }
        $main = Subjects::common($marks);
        $other = array_diff($marks, [$main]);
        return Page::l('timetable_weight', $grade, $main) . implode('', array_map(static fn($name, $x) => Page::l('timetable_weight_other', $name, $x), array_keys($other), $other));
    }

    /** 不在已知清單的科目：依好成績科目代碼檔補全名（可去掉結尾的年級數字），領域預設為彈性課程。 */
    private static function other(string $label, array $catalog): array
    {
        foreach ([$label, preg_replace('/\d+$/D', '', $label)] as $text) {
            foreach ($catalog as $row) { if ($text !== '' && in_array($text, [$row['name'], $row['short']], true)) { return [$row['name'], $row['domain'] ?: Page::l('timetable_other')]; } }
        }
        return [$label, Page::l('timetable_other')];
    }

    /** 教師序號 => uid；0 代表還沒有帳號。輸入的帳號優先於勾選的建議。 */
    private static function accounts(array $found, array $form): array
    {
        $uids = $errors = [];
        foreach ($found['teachers'] as $who => $name) {
            $typed = is_string($form['uname'][$who] ?? null) ? trim($form['uname'][$who]) : '';
            $uname = $typed !== '' ? $typed : (is_string($form['accept'][$who] ?? null) ? $form['accept'][$who] : '');
            try { $uids[$who] = Page::account($uname); } catch (Failure $e) { $errors[] = $name . '：' . $e->getMessage(); }
            if (count($errors) >= 30) { break; }
        }
        if ($errors) { throw new Failure(Page::l('import_rejected') . "\n" . implode("\n", $errors)); }
        return $uids;
    }

    /** 寫入各班導師。@return array{int,int} 班級數、導師沒有帳號的班級數 */
    private static function assign(array $map, array $found, array $uids): array
    {
        $count = $empty = 0;
        foreach (self::homerooms($found) as $room => $who) {
            if (!isset($map[$room])) { continue; }
            $count++;
            if (!$uids[$who]) { $empty++; }
            [$name, $key] = self::person($found, $who);
            if (Db::exec('UPDATE {classes} SET homeroom_uid=?,homeroom_name=?,homeroom_key=? WHERE id=?', $uids[$who], $name, $key, (int)$map[$room]['id'])) {
                Db::audit('homeroom', $map[$room]['name'] . ' ' . ($name !== '' ? $name : $found['unames'][$who] ?? '') . ' uid=' . $uids[$who]);
            }
        }
        return [$count, $empty];
    }

    public static function saveHomerooms(int $termId, array $found, array $form): string
    {
        return Db::transaction(static function () use ($termId, $found, $form) {
            $term = Terms::hold($termId);
            self::check($term, $found);
            [$map] = self::rooms($term, $found);
            [$count, $empty] = self::assign($map, $found, self::accounts($found, $form));
            Db::audit('import', 'homerooms ' . $found['kind'] . ' term#' . $termId . ' rows=' . $count);
            return Page::l('timetable_done_homeroom', $count, $empty);
        });
    }

    /** @param array $form pick、name、domain（以科目序號為鍵）、uname、accept（以教師序號為鍵）、who、periods（以「班級編號_科目序號」為鍵）、changes、weights、homerooms（一併匯入導師） */
    public static function saveCourses(int $termId, array $found, array $form): string
    {
        return Db::transaction(static function () use ($termId, $found, $form) {
            $term = Terms::hold($termId);
            self::check($term, $found);
            [$map] = self::rooms($term, $found);
            $uids = self::accounts($found, $form);
            $swap = $seen = $targets = $marks = $kept = [];
            if ($form['changes']) { foreach ($found['changes'] as [$room, $id, $who]) { $swap[$room . "\n" . $id] = $who; } }
            $count = $empty = 0;
            foreach ($found['rows'] as [$room, $id, $teachers]) {
                if (!isset($map[$room], $form['pick'][$id])) { continue; }
                $class = $map[$room];
                $grade = (int)$class['grade'];
                $targets[$id] ??= [Setup::text($form['name'], $id, 'subject'), Setup::text($form['domain'], $id, 'domain')];
                [$subject, $domain] = $targets[$id];
                if (isset($seen[$class['id'] . "\n" . $subject])) { throw Failure::of('course_duplicate', $class['name'], $subject); }
                $seen[$class['id'] . "\n" . $subject] = true;
                [$who, $periods] = $teachers[0];
                if (count($teachers) > 1) {
                    $key = $class['id'] . '_' . $id;
                    $who = (int)($form['who'][$key] ?? -1);
                    if (!in_array($who, array_column($teachers, 0), true)) { throw Failure::of('denied'); }
                    $periods = is_string($form['periods'][$key] ?? null) ? trim($form['periods'][$key]) : '';
                    self::periods($periods, $class['name'] . ' ' . $subject);
                }
                $who = $swap[$room . "\n" . $id] ?? $who;
                $subjectId = Subjects::find($termId, $grade, $subject);
                if (!$subjectId) { $subjectId = Db::insert('subjects', ['name' => $subject]); }
                Subjects::ensure($term, $grade, $subjectId, $subject);
                // 好成績標題括號內的數字就是臺南市加權。
                if ($form['weights'] && $found['kind'] === 'haochengji') { $marks[$grade][$subjectId][(int)$class['id']] = $teachers[0][1]; }
                // 檔案沒有教師時，保留課程原有的教師。
                Db::exec('INSERT INTO {courses} (term_id,class_id,subject_id,domain,periods,teacher_uid,teacher_name,teacher_key) VALUES ? ON DUPLICATE KEY UPDATE domain=VALUES(domain),periods=VALUES(periods)'
                    . ($who < 0 ? '' : ',teacher_uid=VALUES(teacher_uid),teacher_name=VALUES(teacher_name),teacher_key=VALUES(teacher_key)'),
                    [$termId, (int)$class['id'], $subjectId, $domain, $periods, $uids[$who] ?? 0, ...self::person($found, $who)]);
                $count++;
                if (!($uids[$who] ?? 0)) { $empty++; }
            }
            foreach ($marks as $grade => $list) { array_push($kept, ...Subjects::record($term, $grade, $list)); }
            $rooms = $form['homerooms'] ? self::assign($map, $found, $uids) : [0, 0];
            if (!$count && !$rooms[0]) { throw Failure::of('timetable_nothing'); }
            Db::audit('import', 'courses ' . $found['kind'] . ' term#' . $termId . ' rows=' . $count . ' homerooms=' . $rooms[0]);
            return Page::l('timetable_done_courses', $count, $empty) . ($rooms[0] ? Page::l('timetable_done_both', ...$rooms) : '') . ($kept ? Page::l('timetable_weight_kept', implode('、', array_unique($kept))) : '');
        });
    }
}
