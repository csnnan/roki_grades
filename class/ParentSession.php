<?php
namespace XoopsModules\Roki_grades;

use Xmf\Request;

/** 家長登入狀態。使用獨立 Cookie，資料庫只存權杖雜湊；停用、重設或改密碼時由伺服器端刪除。 */
final class ParentSession
{
    private const COOKIE = 'roki_grades_parent';
    private const IDLE = 1800;
    private const LIFE = 28800;

    private static function token(): string
    {
        $token = Request::getString(self::COOKIE, '', 'COOKIE');
        return preg_match('/^[a-f0-9]{64}$/D', $token) ? $token : '';
    }

    private static function cookie(string $value, int $expires): void
    {
        setcookie(self::COOKIE, $value, ['expires' => $expires, 'path' => parse_url(Page::url('parent/'), PHP_URL_PATH),
            'secure' => str_starts_with(XOOPS_URL, 'https://'), 'httponly' => true, 'samesite' => 'Lax']);
    }

    public static function start(int $parentId): void
    {
        self::stop();
        Db::exec('DELETE FROM {parent_sessions} WHERE seen_at<? OR created_at<?', time() - self::IDLE, time() - self::LIFE);
        $token = bin2hex(random_bytes(32));
        Db::insert('parent_sessions', ['token_hash' => hash('sha256', $token), 'parent_id' => $parentId, 'created_at' => time(), 'seen_at' => time()]);
        self::cookie($token, 0);
    }

    public static function stop(): void
    {
        $token = self::token();
        if ($token === '') { return; }
        Db::exec('DELETE FROM {parent_sessions} WHERE token_hash=?', hash('sha256', $token));
        self::cookie('', 1);
    }

    /** 目前登入的家長；未登入、逾時或已停用時為 null。 */
    public static function parent(): ?array
    {
        $token = self::token();
        if ($token === '') { return null; }
        $parent = Db::row('SELECT p.*,s.id AS session_id,s.seen_at FROM {parent_sessions} s JOIN {parents} p ON p.id=s.parent_id
            WHERE s.token_hash=? AND s.seen_at>? AND s.created_at>? AND p.active=1', hash('sha256', $token), time() - self::IDLE, time() - self::LIFE);
        if ($parent && (int)$parent['seen_at'] < time() - 30) { Db::exec('UPDATE {parent_sessions} SET seen_at=? WHERE id=?', time(), (int)$parent['session_id']); }
        return $parent;
    }

    /** 需登入的頁面使用；使用一次性密碼者必須先改密碼。 */
    public static function required(bool $changing = false): array
    {
        $parent = self::parent();
        if (!$parent) { Page::go('parent/index.php', Page::l('login_required')); }
        if ((int)$parent['must_change'] && !$changing) { Page::go('parent/password.php', Page::l('parent_must_change')); }
        Page::alive(Page::url('parent/index.php'), 'parent' . (int)$parent['id']);
        return $parent;
    }
}
