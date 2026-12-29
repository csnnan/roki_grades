<?php
namespace XoopsModules\Roki_grades;

/** 學生／家長綁定碼。資料庫只存雜湊；明碼僅在產生當下列印一次。 */
final class Codes
{
    // 排除 0 O 1 I L 等易混淆字元。
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    private const LENGTH = 10;
    private const DAYS = 60;
    private const GUARDIAN_USES = 2;
    private const MAX_FAILURES = 5;
    private const WINDOW = 900;

    public static function random(int $length): string
    {
        $text = '';
        for ($i = 0; $i < $length; $i++) { $text .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)]; }
        return $text;
    }

    /**
     * 交易內鎖定有效的綁定碼並執行 $use，成功才扣一次使用次數。
     * @param string $kind 只接受此類綁定碼；空字串不限
     */
    public static function redeem(string $input, string $kind, callable $use)
    {
        $code = strtoupper((string)preg_replace('/[\s-]+/', '', $input));
        return Db::transaction(static function () use ($code, $kind, $use) {
            $row = Db::row('SELECT c.id,c.kind,c.student_id,s.name,s.uid,s.student_no FROM {codes} c JOIN {students} s ON s.id=c.student_id
                WHERE c.code_hash=? AND c.uses_left>0 AND c.expires_at>? FOR UPDATE', hash('sha256', $code), time());
            if (!$row || ($kind !== '' && $row['kind'] !== $kind)) { throw Failure::of('claim_invalid'); }
            $result = $use($row);
            Db::exec('UPDATE {codes} SET uses_left=uses_left-1 WHERE id=?', (int)$row['id']);
            return $result;
        });
    }

    /** 為全班產生新碼；同類舊碼立即失效。 */
    public static function issue(array $class, string $kind): array
    {
        if (!in_array($kind, ['student', 'guardian'], true)) { throw Failure::of('denied'); }
        $expires = time() + self::DAYS * 86400;
        $slips = Db::transaction(static function () use ($class, $kind, $expires) {
            $slips = [];
            foreach (Gradebook::roster((int)$class['id']) as $student) {
                if ($kind === 'student' && Db::row('SELECT id FROM {students} WHERE id=? AND uid IS NOT NULL', (int)$student['id'])) { continue; }
                $code = self::random(self::LENGTH);
                Db::exec('DELETE FROM {codes} WHERE student_id=? AND kind=?', (int)$student['id'], $kind);
                Db::insert('codes', ['student_id' => (int)$student['id'], 'kind' => $kind, 'code_hash' => hash('sha256', $code),
                    'uses_left' => $kind === 'guardian' ? self::GUARDIAN_USES : 1, 'expires_at' => $expires]);
                $slips[] = $student + ['code' => substr($code, 0, 5) . '-' . substr($code, 5)];
            }
            Db::audit('codes', $class['name'] . ' ' . $kind . ' count=' . count($slips));
            return $slips;
        });
        if (!$slips) { throw Failure::of('codes_none'); }
        return ['slips' => $slips, 'expires' => date('Y-m-d', $expires), 'kind' => $kind, 'class' => $class['name']];
    }

    /** @return string 綁定成功的學生姓名 */
    public static function claim(string $input, string $relation): string
    {
        $uid = Access::uid();
        if ($uid === 0) { throw Failure::of('denied'); }
        // 先登記這次嘗試再驗證，平行送出也無法繞過次數限制；成功後才移除。
        Db::exec('DELETE FROM {attempts} WHERE created_at<?', time() - self::WINDOW);
        $attempt = Db::insert('attempts', ['uid' => $uid, 'created_at' => time()]);
        $used = Db::row('SELECT COUNT(*) AS n FROM {attempts} WHERE uid=? AND id<=?', $uid, $attempt);
        if ((int)$used['n'] > self::MAX_FAILURES) { throw Failure::of('claim_limited', intdiv(self::WINDOW, 60)); }
        $name = self::redeem($input, '', static function ($row) use ($uid, $relation) {
            $studentId = (int)$row['student_id'];
            if ($row['kind'] === 'student') {
                Setup::bindStudent($studentId, $uid, 'code');
            } else {
                if ((int)$row['uid'] === $uid) { throw Failure::of('claim_self'); }
                if (Db::row('SELECT id FROM {guardians} WHERE uid=? AND student_id=?', $uid, $studentId)) { throw Failure::of('claim_exists'); }
                if (!in_array($relation, ['father', 'mother', 'guardian'], true)) { throw Failure::of('relation_required'); }
                Db::insert('guardians', ['uid' => $uid, 'student_id' => $studentId, 'relation' => $relation, 'created_at' => time()]);
                Db::audit('bind', $row['student_no'] . ' guardian uid=' . $uid);
            }
            return $row['name'];
        });
        Db::exec('DELETE FROM {attempts} WHERE id=?', $attempt);
        return $name;
    }
}
