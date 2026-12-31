<?php
namespace XoopsModules\Roki_grades;

/**
 * 教師姓名與 OpenID 帳號的對應，由臺南市教師認證系統複製的表格匯入。
 * 表格另有身分證號碼、電話等個資，只讀取姓名與信箱兩欄，其餘不讀取、不保存，也不得寫進訊息或紀錄。
 */
final class Teachers
{
    private const COLUMNS = ['name' => 'name', 'mail' => 'teacher_mail'];
    private const DOMAIN = '@tn.edu.tw';

    public static function total(): int
    {
        return (int)Db::row('SELECT COUNT(*) AS n FROM {teachers}')['n'];
    }

    /** 信箱 => OpenID 帳號（@ 之前，一律小寫）；不是教師信箱時為空字串。 */
    public static function account(string $mail): string
    {
        $mail = strtolower($mail);
        if (str_ends_with($mail, self::DOMAIN)) { $mail = substr($mail, 0, -strlen(self::DOMAIN)); }
        // st 加 7 個數字是學生的帳號。
        return preg_match('/^(?!st\d{7}$)[a-z0-9][a-z0-9._-]{0,59}$/D', $mail) ? $mail : '';
    }

    /**
     * 重複的列合併：帳號相同視為同一人，姓名不同時以後面的為準。
     * @param array $sheets [工作表名稱 => 列] @return array{people:array<string,string>,same:int,notes:string[]} people 為帳號 => 姓名
     */
    public static function parse(array $sheets): array
    {
        $people = $notes = $owners = [];
        $same = 0;
        foreach (Sheet::pasted($sheets, Setup::titles(self::COLUMNS), ['name', 'mail']) as $line => $r) {
            if ($r['name'] === '') { $notes[] = Page::l('row_error', $line, Page::l('field_required', Page::l('name'))); continue; }
            if (mb_strlen($r['name'], 'UTF-8') > 60) { $notes[] = Page::l('row_error', $line, Page::l('field_long', Page::l('name'), 60)); continue; }
            $account = self::account($r['mail']);
            if ($account === '') { $notes[] = Page::l('row_error', $line, Page::l('teacher_mail_bad', $r['name'])); continue; }
            if (isset($people[$account])) {
                $same++;
                if (!Openid::same_name($people[$account], $r['name'])) { $notes[] = Page::l('teacher_renamed', $account, $people[$account], $r['name']); }
            }
            $people[$account] = $r['name'];
        }
        if (!$people) { throw Failure::of('teacher_empty'); }
        foreach ($people as $account => $name) { $owners[Mask::key($name)][] = $account; }
        foreach ($owners as $list) {
            if (count($list) > 1) { $notes[] = Page::l('teacher_namesake', $people[$list[0]], implode('、', $list)); }
        }
        return ['people' => $people, 'same' => $same, 'notes' => $notes];
    }

    /** 帳號已存在就更新姓名，不會重複建立；檔案中沒有的教師不刪除。@return array{text:string,notes:string[]} */
    public static function import(array $sheets): array
    {
        $found = self::parse($sheets);
        [$added, $linked] = Db::transaction(static function () use ($found) {
            $have = array_column(Db::rows('SELECT account FROM {teachers}'), 'account', 'account');
            foreach ($found['people'] as $account => $name) {
                Db::exec('INSERT INTO {teachers} (account,name,name_key) VALUES ? ON DUPLICATE KEY UPDATE name=VALUES(name),name_key=VALUES(name_key)', [(string)$account, ...Mask::store('teachers', $name)]);
            }
            $added = count(array_diff_key($found['people'], $have));
            Db::audit('import', 'teachers rows=' . count($found['people']) . ' new=' . $added);
            return [$added, self::catchUp()];
        });
        return ['text' => Page::l('teacher_done', count($found['people']), $added, count($found['people']) - $added) . Setup::merged($found['same'])
            . (array_sum($linked) ? Page::l('teacher_linked', $linked['courses'], $linked['classes']) : ''), 'notes' => $found['notes']];
    }

    /**
     * 課表中教師的比對碼（Mask::key()）=> 對應的 OpenID 帳號與網站帳號。只採用由 tad_login 建立或登入過的網站帳號，
     * 因為任何人都能自行註冊同名的網站帳號。
     * @return array<string,array> 比對碼 => [[account, uname], ...]，uname 空字串代表還沒登入過網站
     */
    public static function match(array $keys): array
    {
        $owners = [];
        foreach (Db::rows('SELECT account,name,name_key FROM {teachers} ORDER BY account') as $row) { $owners[Mask::of($row['name'], $row['name_key'])][] = $row['account']; }
        $found = array_intersect_key($owners, array_flip($keys));
        $site = Page::verified(array_map(static fn($account) => $account . '_tn', array_merge(...array_values($found))));
        return array_map(static fn($list) => array_map(static fn($account) => ['account' => $account, 'uname' => $site[$account . '_tn'] ?? ''], $list), $found);
    }

    /** 教師以 OpenID 登入時呼叫；帳號取自已簽章的登入資料。 */
    public static function link(int $uid, string $account): void
    {
        Db::transaction(static function () use ($uid, $account) { self::attach([$account => $uid]); });
    }

    /** 匯入教師帳號後，接上先前已用 OpenID 登入過網站的老師；他們不必重新登入。 */
    private static function catchUp(): array
    {
        $accounts = array_column(Db::rows('SELECT account FROM {teachers}'), 'account');
        $site = Page::verified(array_map(static fn($account) => $account . '_tn', $accounts));
        $uids = [];
        foreach ($accounts as $account) { if (isset($site[$account . '_tn'])) { $uids[$account] = Page::account($site[$account . '_tn']); } }
        return self::attach($uids);
    }

    /**
     * 接上目前學期匯入時只有姓名、還沒有帳號的課程與導師班。姓名取自教師認證系統的匯入檔，不讀網站上可自行修改的姓名。
     * 已指派的不更動；同名者有多個帳號時無法判斷，由管理者自行選擇。
     * @param array<string,int> $uids OpenID 帳號 => 網站帳號編號
     * @return array{courses:int,classes:int}
     */
    private static function attach(array $uids): array
    {
        $total = ['courses' => 0, 'classes' => 0];
        $term = $uids ? Terms::pick(0) : null;
        if (!$term) { return $total; }
        $owners = $rows = [];
        foreach (Db::rows('SELECT account,name,name_key FROM {teachers}') as $row) { $owners[Mask::of($row['name'], $row['name_key'])][] = $row['account']; }
        foreach (['courses' => 'teacher', 'classes' => 'homeroom'] as $table => $who) {
            foreach (Db::rows("SELECT id,{$who}_name AS name,{$who}_key AS name_key FROM {" . $table . "} WHERE term_id=? AND {$who}_uid=0 AND {$who}_name<>''", (int)$term['id']) as $row) { $rows[Mask::of($row['name'], $row['name_key'])][$table][] = (int)$row['id']; }
        }
        foreach ($rows as $key => $tables) {
            $list = $owners[$key] ?? [];
            if (count($list) !== 1 || !isset($uids[$list[0]])) { continue; }
            $uid = $uids[$list[0]];
            $linked = [];
            foreach (['courses' => 'teacher', 'classes' => 'homeroom'] as $table => $who) {
                $linked[$table] = isset($tables[$table]) ? Db::exec('UPDATE {' . $table . "} SET {$who}_uid=? WHERE {$who}_uid=0 AND id IN ?", $uid, $tables[$table]) : 0;
                $total[$table] += $linked[$table];
            }
            if (array_sum($linked)) { Db::audit('bind', $list[0] . ' teacher uid=' . $uid . ' courses=' . $linked['courses'] . ' homerooms=' . $linked['classes']); }
        }
        return $total;
    }
}
