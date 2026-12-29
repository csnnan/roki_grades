<?php
namespace XoopsModules\Roki_grades;

/** 家長頁的錯誤次數限制。先登記再驗證，平行送出也無法繞過；對象只存雜湊。 */
final class Limits
{
    private const WINDOW = 900;
    public const ACCOUNT = 5;
    public const SOURCE = 50;

    public static function source(): string
    {
        return 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    /**
     * @param array<string,int> $subjects 對象 => 允許的錯誤次數
     * @return array{ids:array,last:bool} last 代表這次再錯就會暫停
     */
    public static function begin(array $subjects): array
    {
        Db::exec('DELETE FROM {parent_attempts} WHERE created_at<?', time() - self::WINDOW);
        $ids = [];
        $last = false;
        foreach ($subjects as $subject => $max) {
            $hash = hash('sha256', $subject);
            $ids[] = $id = Db::insert('parent_attempts', ['subject' => $hash, 'created_at' => time()]);
            $count = (int)Db::row('SELECT COUNT(*) AS n FROM {parent_attempts} WHERE subject=? AND id<=?', $hash, $id)['n'];
            if ($count > $max) {
                // 已暫停時不累計，避免不斷重試讓暫停時間無限延長。
                self::clear($ids);
                throw Failure::of('claim_limited', intdiv(self::WINDOW, 60));
            }
            $last = $last || $count === $max;
        }
        return ['ids' => $ids, 'last' => $last];
    }

    public static function clear(array $ids): void
    {
        Db::exec('DELETE FROM {parent_attempts} WHERE id IN ?', $ids);
    }

    public static function forget(string $subject): void
    {
        Db::exec('DELETE FROM {parent_attempts} WHERE subject=?', hash('sha256', $subject));
    }
}
