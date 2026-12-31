<?php
namespace XoopsModules\Roki_grades;

/** 前台管理功能的分項權限，存於 XOOPS 群組權限表（每項一個名稱，項目編號固定為 1）。 */
final class Rights
{
    /** 功能 => 前台頁面；classes 與 scores 的入口在首頁。 */
    private const FEATURES = ['terms' => 'terms.php', 'roster' => 'roster.php', 'courses' => 'courses.php', 'subjects' => 'subjects.php',
        'makeup' => 'makeup.php', 'notices' => 'notices.php', 'bind' => 'bindings.php', 'classes' => '', 'scores' => '', 'audit' => 'audit.php', 'simulate' => 'simulate.php'];

    /** 選單圖示（Font Awesome，由佈景提供；沒有時只顯示文字）。 */
    private const ICONS = ['terms' => 'calendar-days', 'roster' => 'users', 'courses' => 'chalkboard-user', 'subjects' => 'scale-balanced', 'makeup' => 'pen-to-square',
        'notices' => 'print', 'bind' => 'link', 'audit' => 'clock-rotate-left', 'simulate' => 'user-gear', 'permissions' => 'key'];

    private static function mid(): int
    {
        global $xoopsModule;
        return (int)$xoopsModule->getVar('mid');
    }

    /** 每次請求都重新查核；permissions（功能權限頁）只限管理者，不能授權給群組。 */
    public static function allowed(string $feature): bool
    {
        return self::held(Access::user(), $feature);
    }

    public static function held(?\XoopsUser $user, string $feature): bool
    {
        if (!$user) { return false; }
        if (Access::manages($user)) { return true; }
        // 不採用核心「站台管理員一律通過」的捷徑；管理權由 isAdmin() 判斷。
        return isset(self::FEATURES[$feature])
            && xoops_getHandler('groupperm')->checkRight('roki_grades_' . $feature, 1, $user->getGroups(), self::mid(), false);
    }

    public static function required(string $feature): void
    {
        if (!self::allowed($feature)) { throw Failure::of('denied'); }
    }

    /** @return array<string,bool> 目前帳號各功能是否可用，樣板據此決定顯示哪些連結 */
    public static function mine(): array
    {
        $can = ['permissions' => Access::isAdmin()];
        foreach (array_keys(self::FEATURES) as $feature) { $can[$feature] = self::allowed($feature); }
        return $can;
    }

    /** 管理功能選單；只列出可用的頁面。 */
    public static function menu(array $can, string $now): array
    {
        $menu = [];
        foreach (self::FEATURES + ['permissions' => 'permissions.php'] as $feature => $path) {
            if ($path !== '' && $can[$feature]) { $menu[] = ['name' => Page::l('feature_' . $feature), 'path' => $path, 'icon' => self::ICONS[$feature], 'now' => $feature === $now]; }
        }
        return $menu;
    }

    /** 有管理權或任一功能權限的帳號。@return array<int,string> uid => simulate_manager、simulate_manager_named 或 simulate_staff_role */
    public static function holders(): array
    {
        $handler = xoops_getHandler('groupperm');
        $found = [];
        foreach (array_keys(self::FEATURES) as $feature) {
            foreach ($handler->getGroupIds('roki_grades_' . $feature, 1, self::mid()) as $group) { $found[(int)$group] = 'simulate_staff_role'; }
        }
        foreach (Managers::groups() as $group) { $found[$group] = 'simulate_manager_named'; }
        foreach ([XOOPS_GROUP_ADMIN, ...$handler->getGroupIds('module_admin', self::mid(), 1)] as $group) { $found[(int)$group] = 'simulate_manager'; }
        asort($found);
        $list = [];
        // 管理者最後才寫入時會蓋掉一般權限，因此先列管理者、已有的不再更動。
        foreach ($found as $group => $role) {
            foreach (xoops_getHandler('member')->getUsersByGroup($group) as $uid) { $list[(int)$uid] ??= $role; }
        }
        return $list;
    }

    /** 可指定權限的群組；網站管理員、全體註冊會員與訪客不可指定。 */
    public static function groups(): array
    {
        $handler = xoops_getHandler('groupperm');
        $holders = static fn(string $right, int $item, int $mid) => array_map('intval', $handler->getGroupIds($right, $item, $mid));
        $chosen = [];
        foreach (array_keys(self::FEATURES) as $feature) { $chosen[$feature] = $holders('roki_grades_' . $feature, 1, self::mid()); }
        $admins = $holders('module_admin', self::mid(), 1);
        $readers = $holders('module_read', self::mid(), 1);
        $groups = [];
        foreach (xoops_getHandler('member')->getGroupList() as $id => $name) {
            $id = (int)$id;
            if (in_array($id, [(int)XOOPS_GROUP_ADMIN, (int)XOOPS_GROUP_USERS, (int)XOOPS_GROUP_ANONYMOUS, ...Managers::groups()], true)) { continue; }
            $groups[] = ['id' => $id, 'name' => htmlspecialchars_decode((string)$name, ENT_QUOTES), 'admin' => in_array($id, $admins, true), 'reader' => in_array($id, $readers, true),
                'cells' => array_map(static fn($feature) => ['key' => $feature, 'name' => Page::l('feature_' . $feature), 'chosen' => in_array($id, $chosen[$feature], true)], array_keys(self::FEATURES))];
        }
        return $groups;
    }

    public static function features(): array
    {
        return array_map(static fn($feature) => Page::l('feature_' . $feature), array_keys(self::FEATURES));
    }

    /** @param array $form [群組編號 => [功能, ...]]；未列出的群組與功能即取消 */
    public static function save(array $form): void
    {
        if (!Access::isAdmin()) { throw Failure::of('denied'); }
        $handler = xoops_getHandler('groupperm');
        $groups = self::groups();
        $wanted = [];
        foreach ($groups as $group) { $wanted[$group['id']] = is_array($form[$group['id']] ?? null) ? array_intersect(array_keys(self::FEATURES), $form[$group['id']]) : []; }
        Db::transaction(static function () use ($handler, $groups, $wanted) {
            foreach (array_keys(self::FEATURES) as $feature) {
                if (!$handler->deleteByModule(self::mid(), 'roki_grades_' . $feature)) { throw new \RuntimeException('Permission write failure'); }
                foreach ($wanted as $id => $features) {
                    if (in_array($feature, $features, true) && !$handler->addRight('roki_grades_' . $feature, 1, $id, self::mid())) { throw new \RuntimeException('Permission write failure'); }
                }
            }
            foreach ($groups as $group) {
                $old = array_column(array_filter($group['cells'], static fn($cell) => $cell['chosen']), 'key');
                $new = array_values($wanted[$group['id']]);
                if ($old !== $new) { Db::audit('permission', $group['name'] . ': ' . ($new ? implode(', ', array_map(static fn($k) => Page::l('feature_' . $k), $new)) : '-')); }
            }
        });
    }

    private static function config(string $name): \XoopsObject
    {
        $criteria = new \CriteriaCompo(new \Criteria('conf_modid', (string)self::mid()));
        $criteria->add(new \Criteria('conf_name', $name));
        return xoops_getHandler('config')->getConfigs($criteria)[0] ?? throw new \RuntimeException('Missing config');
    }

    public static function school(): string
    {
        return (string)self::config('school_code')->getVar('conf_value', 'n');
    }

    /** 模組設定值。學生登入時由 tad_login 的頁面呼叫，不可用目前頁面的模組編號。 */
    public static function setting(string $name, string $default): string
    {
        $module = xoops_getHandler('module')->getByDirname('roki_grades');
        return (string)(xoops_getHandler('config')->getConfigsByCat(0, (int)$module->getVar('mid'))[$name] ?? $default);
    }

    /** 呼叫者須先查核權限。 */
    public static function saveSetting(string $name, string $value): void
    {
        $config = self::config($name);
        $config->setVar('conf_value', $value);
        if (!xoops_getHandler('config')->insertConfig($config)) { throw new \RuntimeException('Config write failure'); }
    }

    /** 學校代碼與站台後台「偏好設定」是同一個值；空白代表不自動綁定。 */
    public static function saveSchool(string $code): void
    {
        if (!Access::isAdmin()) { throw Failure::of('denied'); }
        if (!preg_match('/^(\d{6})?$/D', $code)) { throw Failure::of('school_invalid'); }
        self::saveSetting('school_code', $code);
        Db::audit('settings', 'school_code: ' . ($code === '' ? '-' : $code));
    }
}
