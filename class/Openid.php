<?php
namespace XoopsModules\Roki_grades;

use Xmf\Request;

/**
 * 臺南市 OpenID 登入時自動綁定學生，並接上教師的課程與導師班。只採用本次回應中已簽章的資料；
 * 使用者可自行修改 XOOPS 個人資料，因此不可讀 users 的姓名、學校與班級來判斷身分。
 */
final class Openid
{
    private const PREFIX_LENGTH = 20; // 與 tad_login 的 LightOpenID 相同：去掉「http://axschema.org/」的長度。
    private const DOMAIN = '@cloud.tn.edu.tw';

    /** tad_login 登入成功後、轉址前呼叫。 */
    public static function capture(): void
    {
        global $xoopsModule, $xoopsUser;
        // 原本未登入、本次請求才登入，代表 tad_login 已通過簽章驗證；驗證失敗時不會有 xoopsUserId。
        if (is_object($xoopsUser) || !is_object($xoopsModule) || $xoopsModule->getVar('dirname') !== 'tad_login'
            || Request::getString('op') !== 'tn' || empty($_SESSION['xoopsUserId'])) {
            return;
        }
        $from = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? 'POST' : 'GET';
        $attributes = self::attributes(Request::get($from, Request::MASK_ALLOW_RAW));
        $teacher = self::teacher($attributes);
        $person = $teacher ?? self::person($attributes);
        $school = trim((string)self::school());
        if (!$person || $school === '' || $person['school'] !== $school) { return; }
        $uid = (int)$_SESSION['xoopsUserId'];
        if (strcasecmp(Page::names([$uid])[$uid] ?? '', $person['account'] . '_tn') !== 0) { return; }
        if ($teacher) { Teachers::link($uid, $teacher['account']); } else { self::bind($uid, $person); }
    }

    /** @return array{account:string,school:string}|null 教師的帳號與學校；學生或其他信箱為 null */
    public static function teacher(array $attributes): ?array
    {
        $mail = trim($attributes['contact/email'] ?? '');
        $account = str_contains($mail, '@') ? Teachers::account($mail) : '';
        return $account === '' ? null : ['account' => $account, 'school' => trim($attributes['tw/school/id'] ?? '')];
    }

    private static function school()
    {
        $module = xoops_getHandler('module')->getByDirname('roki_grades');
        return xoops_getHandler('config')->getConfigsByCat(0, (int)$module->getVar('mid'))['school_code'] ?? '';
    }

    /** @return array<string,string> 只含列於 openid.signed 的屬性，鍵值與 tad_login 一致 */
    public static function attributes(array $data): array
    {
        $signed = array_flip(explode(',', is_string($data['openid_signed'] ?? null) ? $data['openid_signed'] : ''));
        $text = static function (string $field) use ($data, $signed): string {
            $value = $data['openid_' . str_replace('.', '_', $field)] ?? '';
            return isset($signed[$field]) && is_string($value) ? $value : '';
        };
        $found = ['namePerson' => $text('sreg.fullname'), 'contact/email' => $text('sreg.email')];
        foreach (array_keys($signed) as $field) {
            if (!preg_match('/^(\w+)\.type\.(\w+)$/D', (string)$field, $match)) { continue; }
            $value = $text($match[1] . '.value.' . $match[2]);
            if ($value === '') { $value = $text($match[1] . '.value.' . $match[2] . '.1'); }
            if ($value !== '') { $found[substr($text($field), self::PREFIX_LENGTH)] = $value; }
        }
        return array_filter($found, static fn($value) => $value !== '');
    }

    /** @return array|null 學生身分的比對資料；教師、格式不符或資料不全時為 null */
    public static function person(array $attributes): ?array
    {
        $email = strtolower(trim($attributes['contact/email'] ?? ''));
        if (!preg_match('/^(st\d{7})' . preg_quote(self::DOMAIN, '/') . '$/D', $email, $match)) { return null; }
        $class = $attributes['du.tw/school/classStr'] ?? '';
        $pick = static fn(string $key, string $plain) => preg_match('/' . $key . '\W+(\d{1,2})\D/', $class, $m) ? (int)$m[1] : (int)($attributes[$plain] ?? 0);
        $person = ['account' => $match[1], 'name' => trim($attributes['namePerson'] ?? ''), 'school' => trim($attributes['tw/school/id'] ?? ''),
            'grade' => $pick('gradeId', '.tw/axschema/grade'), 'class_no' => $pick('classId', '.tw/axschema/class')];
        return $person['name'] === '' || mb_strlen($person['name'], 'UTF-8') > 60 || $person['grade'] < 1 || $person['class_no'] < 1 ? null : $person;
    }

    /** 名冊班級名稱對應 OpenID 的班級序號：接受 701、0701、7年1班，其他寫法不猜測。 */
    public static function class_no(string $className, int $grade): int
    {
        if (preg_match('/^0?(\d{1,2})(\d{2})$/D', $className, $m) || preg_match('/^(\d{1,2})\s*\x{5e74}\s*(\d{1,2})\s*\x{73ed}$/uD', $className, $m)) {
            return (int)$m[1] === $grade ? (int)$m[2] : 0;
        }
        return 0;
    }

    /** 比對姓名時忽略空白。 */
    public static function same_name(string $a, string $b): bool
    {
        $clean = static fn($name) => preg_replace('/[\s\x{3000}]+/u', '', $name);
        return $clean($a) !== '' && $clean($a) === $clean($b);
    }

    /** 學校已相符。先依匯入時登記的 OpenID 帳號找學生；沒有登記時，年級、班級、姓名在目前學期恰好對到一位才算。學生未綁定才綁定，否則列入待處理。 */
    private static function bind(int $uid, array $person): void
    {
        Db::transaction(static function () use ($uid, $person) {
            if (Db::row('SELECT id FROM {students} WHERE uid=?', $uid)) { return; }
            $term = Terms::pick(0);
            $rows = $term ? Db::rows('SELECT s.id,s.name,s.name_key,s.uid,s.auto_bind,s.openid FROM {enrollments} e JOIN {students} s ON s.id=e.student_id
                WHERE e.term_id=? AND e.active=1 AND s.openid=?', (int)$term['id'], $person['account']) : [];
            $rows = $rows || !$term ? $rows : Db::rows('SELECT s.id,s.name,s.name_key,s.uid,s.auto_bind,s.openid,k.name AS class_name FROM {enrollments} e JOIN {students} s ON s.id=e.student_id
                JOIN {classes} k ON k.id=e.class_id WHERE e.term_id=? AND e.active=1 AND k.grade=?', (int)$term['id'], $person['grade']);
            $rows = array_values(array_filter($rows, static fn($row) => $row['openid'] === $person['account'] || (self::class_no($row['class_name'], $person['grade']) === $person['class_no']
                && Mask::of($row['name'], $row['name_key']) === Mask::key($person['name']))));
            $reason = count($rows) === 1 ? '' : ($rows ? 'many' : 'unmatched');
            // 名冊已登記這位學生的帳號時，同班同名的其他帳號不能綁定。
            if ($reason === '' && ($rows[0]['openid'] ?? $person['account']) !== $person['account']) { $reason = 'other'; }
            if ($reason === '' && $rows[0]['uid'] !== null) { $reason = 'taken'; }
            if ($reason === '' && !(int)$rows[0]['auto_bind']) { $reason = 'manual'; }
            if ($reason === '') {
                try { Setup::bindStudent((int)$rows[0]['id'], $uid, 'openid'); return; } catch (Failure $e) { $reason = 'taken'; }
            }
            Db::exec('INSERT INTO {pending} (uid,name,grade,class_no,reason,seen_at) VALUES ?
                ON DUPLICATE KEY UPDATE name=VALUES(name),grade=VALUES(grade),class_no=VALUES(class_no),reason=VALUES(reason),seen_at=VALUES(seen_at)',
                [$uid, Mask::store('students', $person['name'])[0], $person['grade'], $person['class_no'], $reason, time()]);
        });
    }
}
