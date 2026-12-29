<?php
namespace XoopsModules\Roki_grades;

/** 異動紀錄查詢；寫入由 Db::audit() 在各交易內完成。 */
final class Audit
{
    private const SIZE = 100;
    private const KINDS = ['term', 'settings', 'state', 'rules', 'display', 'score', 'makeup', 'notice', 'student', 'enrollment', 'homeroom', 'course', 'import',
        'bind', 'unbind', 'codes', 'parent', 'permission', 'simulate'];

    /** 每個詞都須出現在內容、網站帳號或家長帳號。@return array{0:string,1:array} 條件與參數 */
    private static function where(string $query, string $kind): array
    {
        $sql = '1=1';
        $args = [];
        if (in_array($kind, self::KINDS, true)) { $sql .= ' AND a.action=?'; $args[] = $kind; }
        foreach (array_slice(preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5) as $word) {
            $like = '%' . addcslashes($word, '%_\\') . '%';
            $sql .= ' AND (a.detail COLLATE utf8mb4_general_ci LIKE ? OR a.uid IN ? OR a.parent_id IN (SELECT id FROM {parents} WHERE account LIKE ?))';
            array_push($args, $like, Page::accounts($like), mb_strtolower($like, 'UTF-8'));
        }
        return [$sql, $args];
    }

    public static function get_all(int $page, string $query, string $kind): array
    {
        [$where, $args] = self::where($query, $kind);
        $total = (int)Db::row('SELECT COUNT(*) AS n FROM {audit} a WHERE ' . $where, ...$args)['n'];
        $rows = Db::rows('SELECT a.* FROM {audit} a WHERE ' . $where . ' ORDER BY a.id DESC LIMIT ? OFFSET ?', ...[...$args, self::SIZE + 1, $page * self::SIZE]);
        $more = count($rows) > self::SIZE;
        $rows = array_slice($rows, 0, self::SIZE);
        $names = Page::names(array_column($rows, 'uid'));
        $parents = array_column(Db::rows('SELECT id,account FROM {parents} WHERE id IN ?', array_map('intval', array_column($rows, 'parent_id'))), 'account', 'id');
        foreach ($rows as &$row) {
            if ((int)$row['parent_id']) {
                $row['user'] = Page::l('audit_parent_user', $parents[$row['parent_id']] ?? '#' . $row['parent_id']);
            } else {
                $row['user'] = (int)$row['uid'] ? ($names[(int)$row['uid']] ?? '#' . $row['uid']) : Page::l('audit_system');
            }
            $row['time'] = formatTimestamp((int)$row['created_at'], 'Y-m-d H:i:s');
            $row['action'] = Page::l('audit_' . $row['action']);
        }
        return ['rows' => $rows, 'page' => $page, 'more' => $more, 'total' => $total, 'query' => $query, 'link' => rawurlencode($query), 'kind' => in_array($kind, self::KINDS, true) ? $kind : '',
            'kinds' => array_map(static fn($key) => ['key' => $key, 'name' => Page::l('audit_' . $key)], self::KINDS)];
    }
}
