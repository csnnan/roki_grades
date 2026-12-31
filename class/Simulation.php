<?php
namespace XoopsModules\Roki_grades;

/**
 * 身分模擬：在本模組內以另一個人的身分操作。只影響 Access 判斷的身分，不改變網站登入狀態，也不影響 parent/ 的家長頁。
 * 工作階段只記「誰在模擬誰」；雙方的資格每次請求都重新查核。寫入紀錄一律記真正操作的人。
 */
final class Simulation
{
    private const KEY = 'roki_grades_simulate';
    private const KINDS = ['account', 'student', 'parent'];

    private static ?string $seen = null;
    private static ?array $found = null;

    /** 登入者本人能不能使用；與目前模擬的身分無關。 */
    public static function allowed(): bool
    {
        return Rights::held(Access::real(), 'simulate');
    }

    public static function required(): void
    {
        if (!self::allowed()) { throw Failure::of('denied'); }
    }

    /** 本人登入期間留下的模擬狀態；換人登入即不採用。 */
    private static function state(): ?array
    {
        $state = $_SESSION[self::KEY] ?? null;
        return is_array($state) && (int)($state['by'] ?? 0) === Access::actor() && Access::actor() > 0 ? $state : null;
    }

    /**
     * 模擬對象；資格不符時丟例外。沒有網站帳號的學生與家長帳號，user 為 null。
     * @return array{kind:string,id:int,user:?\XoopsUser,name:string}
     */
    private static function find(string $kind, int $id): array
    {
        $user = null;
        $uid = $kind === 'account' ? $id : 0;
        $name = '';
        if ($kind === 'student') {
            $student = Db::row('SELECT student_no,name,uid FROM {students} WHERE id=?', $id) ?? throw Failure::of('simulate_missing');
            $uid = (int)$student['uid'];
            $name = Page::l('simulate_student_name', $student['name'], $student['student_no']);
        } elseif ($kind === 'parent') {
            $parent = Db::row('SELECT account FROM {parents} WHERE id=? AND active=1', $id) ?? throw Failure::of('simulate_missing');
            $name = Page::l('simulate_parent_name', $parent['account']);
        } elseif ($kind !== 'account') {
            throw Failure::of('denied');
        }
        if ($uid || $kind === 'account') {
            $user = $uid ? xoops_getHandler('member')->getUser($uid) : null;
            if (!is_object($user) || !$user->isActive()) { throw Failure::of('simulate_missing'); }
            if ($uid === Access::actor()) { throw Failure::of('simulate_self'); }
            // 只被授權模擬的人若能變成管理者，就等於取得全部權限。
            if ((Access::manages($user) && !Access::manages(Access::real())) || (Access::owns($user) && !Access::owns(Access::real()))) { throw Failure::of('simulate_admin'); }
            $name = $name ?: (string)$user->getVar('uname', 'n');
        }
        return ['kind' => $kind, 'id' => $id, 'user' => $user, 'name' => $name];
    }

    /** 目前模擬的對象；沒有在模擬或資格已失效時為 null。同一次請求內只查一次。 */
    public static function target(): ?array
    {
        $state = self::state();
        $key = json_encode($state);
        if ($key !== self::$seen) {
            self::$seen = $key;
            self::$found = null;
            if ($state && self::allowed()) {
                try { self::$found = self::find((string)$state['kind'], (int)$state['id']); } catch (Failure $e) { self::$found = null; }
            }
        }
        return self::$found;
    }

    /** 目前模擬對象的代號，沒有模擬時為空字串；供 Page::alive() 比對身分是否改變。 */
    public static function key(): string
    {
        $state = self::state();
        return $state ? '-' . $state['kind'] . (int)$state['id'] : '';
    }

    /** 頁面入口呼叫：模擬中途失去資格時立即停止，不可用登入者自己的身分繼續處理這次請求。 */
    public static function verify(): void
    {
        if (!isset($_SESSION[self::KEY]) || self::target()) { return; }
        unset($_SESSION[self::KEY]);
        Page::go('index.php', Page::l('simulate_ended'));
    }

    public static function start(string $kind, int $id): string
    {
        self::required();
        if (!in_array($kind, self::KINDS, true)) { throw Failure::of('denied'); }
        $target = self::find($kind, $id);
        self::stop();
        Db::audit('simulate', Page::l('simulate_log_start', $target['name']));
        $_SESSION[self::KEY] = ['by' => Access::actor(), 'kind' => $kind, 'id' => $id];
        return $target['name'];
    }

    public static function stop(): void
    {
        $target = self::target();
        unset($_SESSION[self::KEY]);
        if ($target) { Db::audit('simulate', Page::l('simulate_log_stop', $target['name'])); }
    }

    /** 模擬中寫入異動紀錄時，加在內容最前面的註記。 */
    public static function tag(): string
    {
        $target = self::target();
        return $target ? Page::l('simulate_log_tag', $target['name']) : '';
    }

    /** 頁面上方的提醒；沒有在模擬時為空陣列。 */
    public static function banner(): array
    {
        $target = self::target();
        if (!$target) { return []; }
        $module = $GLOBALS['xoopsModule'];
        $closed = $target['user'] && !xoops_getHandler('groupperm')->checkRight('module_read', (int)$module->getVar('mid'), $target['user']->getGroups());
        return ['name' => $target['name'], 'closed' => $closed, 'plain' => !$target['user']];
    }

    /** 模組內用得到的網站帳號，及其身分說明。 */
    public static function accounts(int $termId): array
    {
        $roles = [];
        $managers = [];
        foreach (Rights::holders() as $uid => $role) {
            $roles[$uid][] = Page::l($role);
            if ($role === 'simulate_manager' ? !Access::owns(Access::real()) : $role === 'simulate_manager_named' && !Access::manages(Access::real())) { $managers[$uid] = true; }
        }
        foreach (Db::rows('SELECT homeroom_uid AS uid,name FROM {classes} WHERE term_id=? AND homeroom_uid>0 ORDER BY grade,name', $termId) as $row) { $rooms[(int)$row['uid']][] = $row['name']; }
        foreach ($rooms ?? [] as $uid => $names) { $roles[$uid][] = Page::l('simulate_homeroom', implode('、', $names)); }
        foreach (Db::rows('SELECT teacher_uid AS uid,COUNT(*) AS n FROM {courses} WHERE term_id=? AND teacher_uid>0 GROUP BY teacher_uid', $termId) as $row) { $roles[(int)$row['uid']][] = Page::l('simulate_courses', $row['n']); }
        foreach (Db::rows('SELECT uid,COUNT(*) AS n FROM {guardians} GROUP BY uid') as $row) { $roles[(int)$row['uid']][] = Page::l('simulate_children', $row['n']); }
        unset($roles[Access::actor()]);
        $roles = array_diff_key($roles, $managers);
        $list = [];
        foreach (Page::names(array_keys($roles)) as $uid => $name) { $list[] = ['id' => $uid, 'name' => $name, 'roles' => implode('；', $roles[$uid])]; }
        usort($list, static fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
        return $list;
    }
}
