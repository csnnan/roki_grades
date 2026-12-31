<?php
namespace XoopsModules\Roki_grades;

use Xmf\Request;

/**
 * 匯入時遮蔽姓名：姓名只存遮蔽後的文字，另存比對碼，供之後的匯入與 OpenID 登入確認是不是同一人。
 * 比對碼為空代表存的是完整姓名。學生與教師的開關分開，存於模組設定，沒有設定時一律視為開啟。
 */
final class Mask
{
    private const CHARACTER = 'O';
    private static array $on = [];

    /** @param string $kind students 或 teachers */
    public static function on(string $kind): bool
    {
        return self::$on[$kind] ??= Rights::setting('mask_' . $kind, '1') !== '0';
    }

    /** 採用匯入表單上的勾選並記住；表單沒有送出這一欄時沿用原設定。 */
    public static function choose(string $kind): void
    {
        $value = Request::getString('mask', '', 'POST');
        if (!in_array($value, ['0', '1'], true) || ($value === '1') === self::on($kind)) { return; }
        Rights::saveSetting('mask_' . $kind, $value);
        self::$on[$kind] = $value === '1';
        Db::audit('settings', 'mask_' . $kind . ': ' . $value);
    }

    private static function clean(string $name): string
    {
        return (string)preg_replace('/[\s\x{3000}]+/u', '', $name);
    }

    /** 只留第一個字與最後一個字；兩個字的留第一個字。課表用來區分同名者的括號編號保留。 */
    public static function name(string $name): string
    {
        $name = self::clean($name);
        [$name, $tail] = preg_match('/^(.+?)([（(].*)$/u', $name, $match) ? [$match[1], $match[2]] : [$name, ''];
        $length = mb_strlen($name, 'UTF-8');
        if ($length < 2) { return $name . $tail; }
        return mb_substr($name, 0, 1, 'UTF-8') . str_repeat(self::CHARACTER, max(1, $length - 2)) . ($length > 2 ? mb_substr($name, -1, null, 'UTF-8') : '') . $tail;
    }

    /** 比對碼：忽略空白；以網站的密鑰計算，不能直接看出姓名。更換資料庫密碼或網站路徑後要重新匯入。 */
    public static function key(string $name): string
    {
        return hash_hmac('sha256', 'name ' . self::clean($name), XOOPS_DB_PASS . XOOPS_ROOT_PATH);
    }

    /** 已存資料的比對碼；存完整姓名的由姓名算出。 */
    public static function of(string $name, ?string $key): string
    {
        return (string)$key !== '' ? (string)$key : self::key($name);
    }

    /** 要寫入資料庫的 [姓名, 比對碼]。 */
    public static function store(string $kind, string $name): array
    {
        return $name !== '' && self::on($kind) ? [self::name($name), self::key($name)] : [$name, ''];
    }
}
