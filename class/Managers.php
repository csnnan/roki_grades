<?php
namespace XoopsModules\Roki_grades;

/**
 * 由站台後台逐人指定的管理者，可使用前台全部管理功能。
 * 以專用群組記錄：群組持有 roki_grades_manage 權限與本模組的存取權，第一次指定時建立；沒有網站後台或其他模組的權限。
 */
final class Managers
{
    public const RIGHT = 'roki_grades_manage';

    private static function mid(): int
    {
        global $xoopsModule;
        return (int)$xoopsModule->getVar('mid');
    }

    /** @return int[] 專用群組；尚未建立時為空 */
    public static function groups(): array
    {
        return array_map('intval', xoops_getHandler('groupperm')->getGroupIds(self::RIGHT, 1, self::mid()));
    }

    public static function has(\XoopsUser $user): bool
    {
        return xoops_getHandler('groupperm')->checkRight(self::RIGHT, 1, $user->getGroups(), self::mid(), false);
    }

    /** 由後台指定的管理者。 */
    public static function get_all(): array
    {
        return self::members(self::groups());
    }

    /** 原本就有權限的管理者：網站管理員，以及有本模組管理權的群組成員。只供查看，由網站的群組設定管理。 */
    public static function owners(): array
    {
        return self::members([(int)XOOPS_GROUP_ADMIN, ...array_map('intval', xoops_getHandler('groupperm')->getGroupIds('module_admin', self::mid(), 1))]);
    }

    /** @return array 每列為 id、name、real、groups（來自哪些群組），依帳號排序 */
    private static function members(array $groups): array
    {
        $member = xoops_getHandler('member');
        $titles = $member->getGroupList();
        $from = [];
        foreach (array_unique($groups) as $group) {
            foreach ($member->getUsersByGroup($group) as $uid) { $from[(int)$uid][] = htmlspecialchars_decode((string)($titles[$group] ?? ''), ENT_QUOTES); }
        }
        $real = Page::names(array_keys($from), 'name');
        $list = [];
        foreach (Page::names(array_keys($from)) as $uid => $name) { $list[] = ['id' => (int)$uid, 'name' => $name, 'real' => $real[$uid] ?? '', 'groups' => implode('、', $from[$uid])]; }
        usort($list, static fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
        return $list;
    }

    /** 只有真正的模組管理者能指定；被指定的人不能再指定別人。 */
    private static function required(): void
    {
        if (!Access::owns(Access::user())) { throw Failure::of('denied'); }
    }

    private static function group(): int
    {
        $groups = self::groups();
        if ($groups) { return $groups[0]; }
        $member = xoops_getHandler('member');
        $group = $member->createGroup();
        $group->setVar('name', Page::l('managers_group'));
        $group->setVar('description', Page::l('managers_group_note'));
        $group->setVar('group_type', '');
        if (!$member->insertGroup($group)) { throw new \RuntimeException('Group write failure'); }
        $id = (int)$group->getVar('groupid');
        $handler = xoops_getHandler('groupperm');
        if ($id < 1 || !$handler->addRight(self::RIGHT, 1, $id, self::mid()) || !$handler->addRight('module_read', self::mid(), $id, 1)) { throw new \RuntimeException('Permission write failure'); }
        return $id;
    }

    /** 一次指定多個帳號，以換行、逗號或頓號分隔；有任何一個帳號不存在就全部不指定。 */
    public static function add(string $unames): void
    {
        self::required();
        $unames = array_unique(array_filter(array_map('trim', preg_split('/[\r\n,，、;；]+/u', $unames) ?: []), 'strlen'));
        if (!$unames) { throw Failure::of('account_required'); }
        $uids = array_unique(array_map([Page::class, 'account'], $unames));
        Db::transaction(static function () use ($uids) {
            $uids = array_diff($uids, array_column(self::get_all(), 'id'));
            if (!$uids) { return; }
            $group = self::group();
            foreach ($uids as $uid) {
                if (!xoops_getHandler('member')->addUserToGroup($group, $uid)) { throw new \RuntimeException('Group write failure'); }
            }
            Db::audit('permission', Page::l('managers_log_add', implode('、', Page::names($uids))));
        });
    }

    public static function remove(int $uid): void
    {
        self::required();
        $names = array_column(self::get_all(), 'name', 'id');
        if (!isset($names[$uid])) { throw Failure::of('denied'); }
        Db::transaction(static function () use ($uid, $names) {
            foreach (self::groups() as $group) {
                if (!xoops_getHandler('member')->removeUsersFromGroup($group, [$uid])) { throw new \RuntimeException('Group write failure'); }
            }
            Db::audit('permission', Page::l('managers_log_remove', $names[$uid]));
        });
    }
}
