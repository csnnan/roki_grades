<?php
namespace XoopsModules\Roki_grades;

/**
 * 段次：一次段考與它之前的平時成績，是鎖定、公布與開放時間的單位。
 * 每個段次有一列「全部年級」（grade＝0）的設定，需要時可替單一年級另設一列，該年級就只看自己那一列。
 * 狀態不另外排程：每次讀取時由手動操作與已到的時間推算，以最後發生的一個為準。
 */
final class Periods
{
    /** 學校所在時區；時間一律以臺灣時間輸入與判斷，不受主機或帳號的時區設定影響。 */
    private const ZONE = 'Asia/Taipei';
    private const TIMES = ['entry_from', 'entry_to', 'view_from', 'view_to'];
    private const BLANK = ['entry_from' => 0, 'entry_to' => 0, 'view_from' => 0, 'view_to' => 0,
        'locked' => 0, 'locked_at' => 0, 'published' => 0, 'published_at' => 0, 'final_hidden' => 0];

    // ---- 推算 ----

    /** 依順序分成段次：每個定期項目結束一段；最後一次段考之後的平時項目併入最後一段。@return array 段次（1 起算）=> 評量項目 */
    public static function split(array $components): array
    {
        $periods = $open = [];
        foreach ($components as $component) {
            $open[] = $component;
            if ((int)$component['is_exam']) { $periods[] = $open; $open = []; }
        }
        if ($open) {
            if ($periods) { array_push($periods[count($periods) - 1], ...$open); } else { $periods[] = $open; }
        }
        return $periods ? array_combine(range(1, count($periods)), $periods) : [];
    }

    /** 段次名稱取自其中的段考；沒有段考時用第一個項目。 */
    public static function name(array $items): string
    {
        foreach ($items as $item) { if ((int)$item['is_exam']) { return $item['name']; } }
        return $items[0]['name'];
    }

    /** 已發生事件中最後一個的 [結果, 是否手動]；同時發生時以手動為準。 */
    private static function latest(array $row, string $flag, array $events, int $now): array
    {
        $at = 0;
        $found = [null, false];
        foreach ([...$events, [(int)$row[$flag . '_at'], (int)$row[$flag], true]] as [$time, $value, $manual]) {
            if ($time > 0 && $time <= $now && $time >= $at) { $at = $time; $found = [$value, $manual]; }
        }
        return $found;
    }

    /** 結束時間含當分鐘，例如 23 時 59 分要到隔天 0 時 0 分才算結束。 */
    private static function end(int $time): int
    {
        return $time ? $time + 60 : 0;
    }

    /**
     * 一列設定在某個時間的狀態。
     * locked 不能登錄且可公布；waiting 登錄時間未到；published 公布開關；visible 學生與家長查得到；ended 查詢時間已過；draft 還沒對外公布過。
     */
    public static function state(array $row, int $now): array
    {
        $row += self::BLANK;
        [$lock, $lockManual] = self::latest($row, 'locked', [[(int)$row['entry_from'], 0, false], [self::end((int)$row['entry_to']), 1, false]], $now);
        [$show, $showManual] = self::latest($row, 'published', [[(int)$row['view_from'], 1, false], [self::end((int)$row['view_to']), 0, false]], $now);
        $locked = $lock === 1;
        $published = $show === 1;
        $ended = !$published && !$showManual && (int)$row['view_to'] > 0 && self::end((int)$row['view_to']) <= $now;
        return ['locked' => $locked, 'waiting' => $lock === null && (int)$row['entry_from'] > $now, 'published' => $published, 'visible' => $locked && $published, 'ended' => $ended,
            'draft' => !($locked && ($published || $ended)), 'lock_manual' => $lockManual && (int)$row['entry_to'] > 0, 'show_manual' => $showManual && (int)$row['view_from'] > 0,
            'final_hidden' => (int)$row['final_hidden'] === 1];
    }

    // ---- 查詢 ----

    /** @return array [段次][年級] => 設定列；0 為全部年級 */
    private static function rows(int $termId): array
    {
        $rows = [];
        foreach (Db::rows('SELECT * FROM {periods} WHERE term_id=? ORDER BY no,grade', $termId) as $row) { $rows[(int)$row['no']][(int)$row['grade']] = $row; }
        return $rows;
    }

    private static function grades(array $term): array
    {
        return range(...Subjects::LEVELS[$term['level']]);
    }

    /** 某年級各段次適用的設定列與狀態。 */
    private static function of_grade(array $rows, array $split, int $grade, int $now): array
    {
        $states = [];
        foreach (array_keys($split) as $no) {
            $row = $rows[$no][$grade] ?? $rows[$no][0] ?? self::BLANK;
            $states[$no] = self::state($row, $now) + ['row' => $row];
        }
        return $states;
    }

    /** @param int $grade 0 代表所有年級 @return array [年級][段次] => 狀態 */
    private static function matrix(array $term, int $grade): array
    {
        $rows = self::rows((int)$term['id']);
        $split = self::split(Terms::components((int)$term['id']));
        $states = [];
        foreach ($grade ? [$grade] : self::grades($term) as $one) { $states[$one] = self::of_grade($rows, $split, $one, time()); }
        return $states;
    }

    private static function complete(array $states): bool
    {
        return $states && !in_array(false, array_column($states, 'locked'), true);
    }

    /** 該年級的段次是否全部鎖定；年級為 0 時須每個年級都全部鎖定。 */
    public static function closed(array $term, int $grade = 0): bool
    {
        foreach (self::matrix($term, $grade) as $states) { if (!self::complete($states)) { return false; } }
        return true;
    }

    /** 是否有任何一個年級的段次已全部鎖定；此時學期成績已定，不能改配分。 */
    public static function settled(array $term): bool
    {
        foreach (self::matrix($term, 0) as $states) { if (self::complete($states)) { return true; } }
        return false;
    }

    /** 已鎖定的段次編號；年級為 0 時任何一個年級鎖定都算。 */
    public static function locked(array $term, int $grade = 0): array
    {
        $locked = [];
        foreach (self::matrix($term, $grade) as $states) { foreach ($states as $no => $state) { if ($state['locked']) { $locked[$no] = $no; } } }
        return $locked;
    }

    /** 匯入不受鎖定限制，只提醒：已有段考鎖定的年級各一則。$grades 為 null 時檢查全部年級。 */
    public static function alerts(array $term, ?array $grades = null): array
    {
        $notes = [];
        foreach (array_unique(array_map('intval', $grades ?? self::grades($term))) as $grade) {
            if (self::locked($term, $grade)) { $notes[] = Page::l('import_locked', $grade); }
        }
        return $notes;
    }

    /** 某年級中，某評量項目所屬段次的狀態。 */
    public static function state_of(array $term, int $grade, int $componentId): ?array
    {
        $split = self::split(Terms::components((int)$term['id']));
        foreach (self::matrix($term, $grade)[$grade] as $no => $state) {
            if (in_array($componentId, array_map('intval', array_column($split[$no], 'id')), true)) { return $state; }
        }
        return null;
    }

    /** 登錄頁用：某年級每個評量項目能否登錄，以及要告訴教師的登錄時間。@return array{shut:array<int,bool>,notes:array} */
    public static function entry(int $termId, int $grade): array
    {
        $split = self::split(Terms::components($termId));
        $shut = $notes = [];
        $plain = true;
        foreach (self::of_grade(self::rows($termId), $split, $grade, time()) as $no => $state) {
            foreach ($split[$no] as $item) { $shut[(int)$item['id']] = $state['locked'] || $state['waiting']; }
            $to = (int)$state['row']['entry_to'];
            $text = Page::l('entry_open');
            if ($state['locked']) { $text = Page::l('locked'); }
            elseif ($state['waiting']) { $text = Page::l('entry_waiting', self::roc((int)$state['row']['entry_from'])); }
            elseif (self::end($to) > time()) { $text = Page::l('entry_until', self::roc($to)); }
            $plain = $plain && !$state['locked'] && !$to;
            $notes[] = ['name' => self::name($split[$no]), 'text' => $text];
        }
        return ['shut' => $shut, 'notes' => $plain ? [] : $notes];
    }

    /**
     * 將某年級對學生與家長的公布狀態填入學期與評量項目：published 查得到，draft 還沒公布過。
     * 學期成績跟最後一次段考一起公布，且該年級所有段次都須鎖定。
     * @return array{0:array,1:array} [學期, 評量項目]
     */
    public static function apply(array $term, int $grade, array $components): array
    {
        $split = self::split($components);
        $states = self::of_grade(self::rows((int)$term['id']), $split, $grade, time());
        $shown = [];
        foreach ($split as $no => $items) { foreach ($items as $item) { $shown[] = ['published' => (int)$states[$no]['visible'], 'draft' => (int)$states[$no]['draft']] + $item; } }
        $last = $states ? end($states) : null;
        $ready = $last && self::complete($states) && !$last['final_hidden'];
        return [['final_published' => (int)($ready && $last['visible']), 'final_draft' => (int)!($ready && !$last['draft'])] + $term, $shown];
    }

    /** 學生與家長頁面顯示的查詢時間；沒有設定就不顯示。 */
    public static function windows(array $term, int $grade): array
    {
        $split = self::split(Terms::components((int)$term['id']));
        $list = [];
        foreach (self::of_grade(self::rows((int)$term['id']), $split, $grade, time()) as $no => $state) {
            if ((int)$state['row']['view_from']) { $list[] = ['name' => self::name($split[$no]), 'from' => self::roc((int)$state['row']['view_from']), 'to' => (int)$state['row']['view_to'] ? self::roc((int)$state['row']['view_to']) : '']; }
        }
        return $list;
    }

    // ---- 時間 ----

    private static function roc(int $time): string
    {
        $date = (new \DateTimeImmutable('@' . $time))->setTimezone(new \DateTimeZone(self::ZONE));
        return Page::l('period_time', (int)$date->format('Y') - 1911, $date->format('n'), $date->format('j'), $date->format('G'), (int)$date->format('i'));
    }


    private static function input(int $time): string
    {
        return $time ? (new \DateTimeImmutable('@' . $time))->setTimezone(new \DateTimeZone(self::ZONE))->format('Y-m-d\TH:i') : '';
    }

    /** 表單的日期時間；空白為 0。 */
    public static function time(string $text): int
    {
        if ($text === '') { return 0; }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $text, new \DateTimeZone(self::ZONE));
        if (!$date || $date->format('Y-m-d\TH:i') !== $text || (int)$date->format('Y') < 2000 || (int)$date->format('Y') > 2099) { throw Failure::of('period_time_invalid'); }
        return $date->getTimestamp();
    }

    /** 檢查一列的四個時間；$name 用於錯誤訊息。 */
    public static function verify(array $times, string $name): void
    {
        [$from, $to, $start, $stop] = [$times['entry_from'], $times['entry_to'], $times['view_from'], $times['view_to']];
        if (!$from !== !$to) { throw Failure::of('period_entry_pair', $name); }
        if ($stop && !$start) { throw Failure::of('period_view_pair', $name); }
        if ($from > $to || ($stop && $start > $stop)) { throw Failure::of('period_order', $name); }
        if ($start && $to && $start <= $to) { throw Failure::of('period_overlap', $name); }
    }

    // ---- 管理頁 ----

    /** 「學期與公布」的表格：每個段次一列，另設時間的年級再各一列。 */
    public static function board(array $term): array
    {
        $rows = self::rows((int)$term['id']);
        $board = [];
        foreach (self::split(Terms::progress((int)$term['id'])) as $no => $items) {
            $own = array_diff(array_keys($rows[$no] ?? []), [0]);
            $rest = array_values(array_diff(self::grades($term), $own));
            foreach ([0, ...$own] as $grade) {
                if ($grade === 0 && !$rest) { continue; }
                $row = $rows[$no][$grade] ?? self::BLANK;
                $state = self::state($row, time());
                $covers = $grade ? [$grade] : $rest;
                $lines = [];
                foreach ($items as $item) {
                    $sum = static fn($i) => array_sum(array_map(static fn($g) => $item['progress'][$g][$i] ?? 0, $covers));
                    $lines[] = ['name' => $item['name'], 'weight' => $item['weight'], 'progress' => $sum(0) . ' / ' . $sum(1)];
                }
                $board[] = ['no' => $no, 'grade' => $grade, 'name' => self::name($items), 'scope' => self::scope($grade, $own ? $rest : []), 'items' => $lines,
                    'inputs' => array_map(static fn($key) => ['key' => $key, 'label' => Page::l($key), 'value' => self::input((int)$row[$key]), 'text' => (int)$row[$key] ? self::roc((int)$row[$key]) : ''], self::TIMES),
                    'notes' => self::notes($state), 'status' => Page::l('period_' . ($state['visible'] ? 'public' : ($state['locked'] ? 'ready' : 'open')))]
                    + array_intersect_key($state, ['locked' => 1, 'published' => 1, 'visible' => 1]);
            }
        }
        return $board;
    }

    private static function scope(int $grade, array $rest): string
    {
        if ($grade) { return Page::l('period_grades', (string)$grade); }
        return $rest ? Page::l('period_grades', implode('、', $rest)) : Page::l('period_all');
    }

    /** 狀態之外需要說明的情況。 */
    private static function notes(array $state): array
    {
        $on = ['waiting' => $state['waiting'], 'then' => !$state['locked'] && $state['published'], 'ended' => $state['ended'],
            'lock_manual' => $state['lock_manual'], 'show_manual' => $state['show_manual'], 'final' => $state['published'] && $state['final_hidden']];
        return array_map(static fn($key) => Page::l('period_note_' . $key), array_keys(array_filter($on)));
    }

    public static function options(array $term): array
    {
        $periods = [];
        foreach (self::split(Terms::components((int)$term['id'])) as $no => $items) { $periods[] = ['no' => $no, 'name' => self::name($items)]; }
        return ['periods' => $periods, 'grades' => self::grades($term)];
    }

    // ---- 寫入 ----

    private static function put(int $termId, int $no, int $grade, array $values): void
    {
        $row = array_intersect_key($values, self::BLANK);
        Db::exec('INSERT INTO {periods} (term_id,no,grade,' . implode(',', array_keys($row)) . ') VALUES ? ON DUPLICATE KEY UPDATE '
            . implode(',', array_map(static fn($key) => $key . '=VALUES(' . $key . ')', array_keys($row))), [$termId, $no, $grade, ...array_map('intval', array_values($row))]);
    }

    /** 手動操作。鎖定、公布以最後一次操作或已到的時間為準，直到下一個時間。 */
    public static function act(int $termId, string $action, int $no, int $grade): void
    {
        Db::transaction(static function () use ($termId, $action, $no, $grade) {
            $term = Terms::hold($termId);
            $items = self::split(Terms::components($termId))[$no] ?? throw Failure::of('denied');
            $rows = self::rows($termId)[$no] ?? [];
            $new = $action === 'period_store';
            // 沒有另設時間的年級只能由「全部年級」那一列操作。
            if ($grade !== 0 && (!in_array($grade, self::grades($term), true) || $new === isset($rows[$grade]))) { throw Failure::of($new ? 'period_exists' : 'denied'); }
            $row = $rows[$grade] ?? $rows[0] ?? self::BLANK;
            $now = time();
            switch ($action) {
                case 'period_lock':
                case 'period_unlock':
                    self::put($termId, $no, $grade, ['locked' => $action === 'period_lock' ? 1 : 0, 'locked_at' => $now]);
                    break;
                case 'period_publish':
                    if (!self::state($row, $now)['locked']) { throw Failure::of('publish_needs_lock'); }
                    self::put($termId, $no, $grade, ['published' => 1, 'published_at' => $now, 'final_hidden' => 0]);
                    break;
                case 'period_hide':
                    self::put($termId, $no, $grade, ['published' => 0, 'published_at' => $now]);
                    break;
                case 'period_store':
                    if ($grade === 0) { throw Failure::of('denied'); }
                    self::put($termId, $no, $grade, $row);
                    break;
                case 'period_destroy':
                    if ($grade === 0) { throw Failure::of('denied'); }
                    Db::exec('DELETE FROM {periods} WHERE term_id=? AND no=? AND grade=?', $termId, $no, $grade);
                    break;
                default:
                    throw Failure::of('denied');
            }
            Db::audit('state', $term['school_year'] . '-' . $term['semester'] . ' ' . self::name($items) . ' ' . self::scope($grade, []) . ' ' . Page::l('act_' . $action));
        });
    }

    /**
     * 儲存時間。改了哪一種時間，那一種狀態就改以新時間為準；清空時間則維持當下的狀態，改由手動操作。
     * @param array $form [entry_from 等][段次][年級] => 日期時間文字
     */
    public static function schedule(int $termId, array $form): void
    {
        Db::transaction(static function () use ($termId, $form) {
            $term = Terms::hold($termId);
            $rows = self::rows($termId);
            $now = time();
            foreach (self::split(Terms::components($termId)) as $no => $items) {
                foreach ([0 => self::BLANK] + ($rows[$no] ?? []) as $grade => $row) {
                    $row = $rows[$no][$grade] ?? $row;
                    // 每個年級都另設時，「全部年級」那一列不在表單上。
                    if (!isset($form['entry_from'][$no][$grade])) { continue; }
                    $label = self::name($items) . ' ' . self::scope($grade, []);
                    $times = [];
                    foreach (self::TIMES as $key) {
                        $text = $form[$key][$no][$grade] ?? null;
                        if (!is_string($text)) { throw Failure::of('denied'); }
                        $times[$key] = self::time(trim($text));
                    }
                    self::verify($times, $label);
                    $changed = static fn(string $kind) => $times[$kind . '_from'] !== (int)$row[$kind . '_from'] || $times[$kind . '_to'] !== (int)$row[$kind . '_to'];
                    $state = self::state($row, $now);
                    $values = $times;
                    foreach (['entry' => ['locked', $state['locked']], 'view' => ['published', $state['published']]] as $kind => [$flag, $value]) {
                        if (!$changed($kind)) { continue; }
                        $values += $times[$kind . '_from'] ? [$flag => 0, $flag . '_at' => 0] : [$flag => (int)$value, $flag . '_at' => $now];
                        if ($kind === 'view' && $times['view_from']) { $values['final_hidden'] = 0; }
                    }
                    if ($values === $times) { continue; }
                    self::put($termId, $no, $grade, $values);
                    $text = static fn(string $kind) => implode('~', array_map(static fn($key) => self::input($times[$kind . $key]) ?: '-', ['_from', '_to']));
                    Db::audit('state', $term['school_year'] . '-' . $term['semester'] . ' ' . $label . ' ' . Page::l('period_entry') . ' ' . $text('entry') . ' ' . Page::l('period_view') . ' ' . $text('view'));
                }
            }
        });
    }

    /** 改評量項目時：已鎖定段次的組成不能變；多出來的段次設定一併移除。由呼叫端鎖定學期列。 */
    public static function restructure(array $term, array $before, array $after): void
    {
        $shape = static fn(array $items) => array_map(static fn($item) => [(int)$item['id'], (int)$item['is_exam']], $items);
        [$old, $new] = [self::split($before), self::split($after)];
        foreach (self::locked($term) as $no) {
            if ($shape($old[$no]) !== $shape($new[$no] ?? [])) { throw Failure::of('period_shape', self::name($old[$no])); }
        }
        Db::exec('DELETE FROM {periods} WHERE term_id=? AND no>?', (int)$term['id'], count($new));
    }

    /**
     * 由 1.7.0 升級：已公布的段次改為「已鎖定已公布」，已鎖定的學期則各段次都鎖定。
     * 只公布了部分項目的段次一律先不公布；原本未公布的學期成績不會因升級而公開。
     */
    public static function migrate(): void
    {
        Db::transaction(static function () {
            foreach (Db::rows('SELECT * FROM {terms}') as $term) {
                $split = self::split(Terms::components((int)$term['id']));
                foreach ($split as $no => $items) {
                    $last = $no === count($split);
                    $published = !in_array(0, array_map('intval', array_column($items, 'published')), true) || ($last && (int)$term['final_published']);
                    if (!$published && !(int)$term['locked']) { continue; }
                    self::put((int)$term['id'], $no, 0, ['locked' => 1, 'locked_at' => time(), 'published' => (int)$published, 'published_at' => time(),
                        'final_hidden' => (int)($last && $published && !(int)$term['final_published'])]);
                }
            }
        });
    }
}
