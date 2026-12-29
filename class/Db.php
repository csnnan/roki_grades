<?php
namespace XoopsModules\Roki_grades;

/** 沿用 XOOPS 連線。{name} 展開為本模組資料表，? 依型別安全代入。 */
final class Db
{
    private static bool $ready = false;

    private static function sql(string $sql, array $args): string
    {
        global $xoopsDB;
        if (!self::$ready) {
            // 站台連線可能是三位元組 utf8；姓名罕用字需要 utf8mb4。
            if (!$xoopsDB->queryF('SET NAMES utf8mb4')) { throw new \RuntimeException('Database charset failure'); }
            self::$ready = true;
        }
        $index = 0;
        $built = preg_replace_callback('/\{(\w+)\}|\?/', static function ($m) use (&$index, $args, $xoopsDB) {
            if (isset($m[1])) { return '`' . $xoopsDB->prefix('roki_grades_' . $m[1]) . '`'; }
            if (!array_key_exists($index, $args)) { throw new \LogicException('Missing SQL argument'); }
            return self::value($args[$index++]);
        }, $sql);
        if ($index !== count($args)) { throw new \LogicException('Unused SQL argument'); }
        return $built;
    }

    private static function value($value): string
    {
        global $xoopsDB;
        if ($value === null) { return 'NULL'; }
        if (is_int($value)) { return (string)$value; }
        if (is_bool($value)) { return $value ? '1' : '0'; }
        if (is_array($value)) {
            // 空集合以 NULL 表示，IN (NULL) 不會符合任何資料。
            return '(' . ($value ? implode(',', array_map([self::class, 'value'], $value)) : 'NULL') . ')';
        }
        return "'" . $xoopsDB->escape((string)$value) . "'";
    }

    public static function rows(string $sql, ...$args): array
    {
        global $xoopsDB;
        $result = $xoopsDB->query(self::sql($sql, $args));
        if (!$xoopsDB->isResultSet($result)) { throw new \RuntimeException('Database read failure: ' . $xoopsDB->error()); }
        $rows = [];
        while ($row = $xoopsDB->fetchArray($result)) { $rows[] = $row; }
        return $rows;
    }

    public static function row(string $sql, ...$args): ?array
    {
        return self::rows($sql, ...$args)[0] ?? null;
    }

    /** 回傳實際變更列數。 */
    public static function exec(string $sql, ...$args): int
    {
        global $xoopsDB;
        if (!$xoopsDB->queryF(self::sql($sql, $args))) { throw new \RuntimeException('Database write failure: ' . $xoopsDB->error()); }
        return (int)$xoopsDB->getAffectedRows();
    }

    public static function insert(string $table, array $values): int
    {
        global $xoopsDB;
        self::exec('INSERT INTO {' . $table . '} (' . implode(',', array_keys($values)) . ') VALUES ?', array_values($values));
        return (int)$xoopsDB->getInsertId();
    }

    public static function transaction(callable $work)
    {
        self::exec('START TRANSACTION');
        try {
            $result = $work();
            self::exec('COMMIT');
            return $result;
        } catch (\Throwable $error) {
            self::exec('ROLLBACK');
            throw $error;
        }
    }

    /** @param int $parent 由家長帳號進行的操作；此時不記錄同一瀏覽器的 XOOPS 帳號 */
    public static function audit(string $action, string $detail, int $parent = 0): void
    {
        self::insert('audit', ['uid' => $parent ? 0 : Access::actor(), 'parent_id' => $parent, 'action' => $action,
            'detail' => mb_substr(($parent ? '' : Simulation::tag()) . $detail, 0, 500, 'UTF-8'), 'created_at' => time()]);
    }
}
