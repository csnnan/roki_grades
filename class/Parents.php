<?php
namespace XoopsModules\Roki_grades;

/** 只供成績查詢的家長帳號。身分與 XOOPS 登入完全分開，互不承認。 */
final class Parents
{
    private const RELATIONS = ['father', 'mother', 'guardian'];
    private const TEMP_DAYS = 7;
    private const TEMP_LENGTH = 10;

    public static function relation(string $relation): string
    {
        if (!in_array($relation, self::RELATIONS, true)) { throw Failure::of('relation_required'); }
        return $relation;
    }

    public static function account(string $account): string
    {
        $account = strtolower($account);
        if (!preg_match('/^[a-z0-9_]{6,20}$/D', $account)) { throw Failure::of('parent_account_invalid'); }
        return $account;
    }

    public static function password(string $password, string $again, string $account): string
    {
        // bcrypt 只採用前 72 位元組。
        if (mb_strlen($password, 'UTF-8') < 8 || strlen($password) > 72 || str_contains($password, "\0")) { throw Failure::of('parent_password_length'); }
        $lower = strtolower($password);
        if (count_chars($password, 3) === $password[0] || str_contains($lower, $account) || str_contains('01234567890123456789', $lower)
            || str_contains('98765432109876543210', $lower) || in_array($lower, ['password', 'password1', 'qwertyui', 'qwertyuiop', 'abcd1234', 'a1234567', 'abc12345'], true)) {
            throw Failure::of('parent_password_weak');
        }
        if (!hash_equals($password, $again)) { throw Failure::of('parent_password_differs'); }
        return password_hash($password, PASSWORD_DEFAULT);
    }

    private static function link(int $parentId, array $student, string $relation): void
    {
        if (Db::row('SELECT id FROM {parent_students} WHERE parent_id=? AND student_id=?', $parentId, (int)$student['student_id'])) { throw Failure::of('claim_exists'); }
        Db::insert('parent_students', ['parent_id' => $parentId, 'student_id' => (int)$student['student_id'], 'relation' => $relation, 'created_at' => time()]);
        Db::audit('bind', $student['student_no'] . ' guardian', $parentId);
    }

    /** 以家長綁定碼開通帳號並登入。 */
    public static function register(string $code, string $relation, string $account, string $password, string $again): string
    {
        $relation = self::relation($relation);
        $account = self::account($account);
        $hash = self::password($password, $again, $account);
        $try = Limits::begin(['code-' . Limits::source() => Limits::SOURCE]);
        [$id, $name] = Codes::redeem($code, 'guardian', static function ($student) use ($relation, $account, $hash) {
            if (Db::row('SELECT id FROM {parents} WHERE account=?', $account)) { throw Failure::of('parent_account_taken'); }
            $id = Db::insert('parents', ['account' => $account, 'pass_hash' => $hash, 'created_at' => time()]);
            Db::audit('parent', $account . ' created', $id);
            self::link($id, $student, $relation);
            return [$id, $student['name']];
        });
        Limits::clear($try['ids']);
        ParentSession::start($id);
        return $name;
    }

    /** 登入中的家長再加一位子女。 */
    public static function claim(int $parentId, string $code, string $relation): string
    {
        $relation = self::relation($relation);
        $try = Limits::begin(['code-parent:' . $parentId => Limits::ACCOUNT, 'code-' . Limits::source() => Limits::SOURCE]);
        $name = Codes::redeem($code, 'guardian', static function ($student) use ($parentId, $relation) {
            self::link($parentId, $student, $relation);
            return $student['name'];
        });
        Limits::clear($try['ids']);
        return $name;
    }

    public static function login(string $account, string $password): void
    {
        $account = strtolower($account);
        $try = Limits::begin(['login:' . $account => Limits::ACCOUNT, 'login-' . Limits::source() => Limits::SOURCE]);
        $parent = Db::row('SELECT * FROM {parents} WHERE account=?', $account);
        if (str_contains($password, "\0")) { $password = ''; }
        // 帳號不存在時也做一次同成本的雜湊，避免由回應時間判斷帳號是否存在。
        $valid = $parent ? password_verify($password, $parent['pass_hash']) : password_hash($password, PASSWORD_DEFAULT) === '';
        if (!$parent || !$valid) {
            if ($parent && $try['last']) { Db::audit('parent', $account . ' login paused', (int)$parent['id']); }
            throw Failure::of('parent_login_failed');
        }
        Limits::clear($try['ids']);
        if (!(int)$parent['active']) { throw Failure::of('parent_disabled'); }
        if ((int)$parent['must_change'] && (int)$parent['temp_expires_at'] < time()) { throw Failure::of('parent_temp_expired'); }
        Limits::forget('login:' . $account);
        if (password_needs_rehash($parent['pass_hash'], PASSWORD_DEFAULT)) {
            Db::exec('UPDATE {parents} SET pass_hash=? WHERE id=?', password_hash($password, PASSWORD_DEFAULT), (int)$parent['id']);
        }
        Db::exec('UPDATE {parents} SET last_login_at=? WHERE id=?', time(), (int)$parent['id']);
        ParentSession::start((int)$parent['id']);
    }

    /** 變更後其他裝置全部登出。使用一次性密碼登入者不必再輸入舊密碼。 */
    public static function change_password(array $parent, string $current, string $password, string $again): void
    {
        $id = (int)$parent['id'];
        if (!(int)$parent['must_change']) {
            $try = Limits::begin(['login:' . $parent['account'] => Limits::ACCOUNT]);
            if (!password_verify($current, $parent['pass_hash'])) { throw Failure::of('parent_current_wrong'); }
            Limits::clear($try['ids']);
        }
        if (password_verify($password, $parent['pass_hash'])) { throw Failure::of('parent_password_same'); }
        $hash = self::password($password, $again, $parent['account']);
        Db::transaction(static function () use ($id, $hash, $parent) {
            Db::exec('UPDATE {parents} SET pass_hash=?,must_change=0,temp_expires_at=0 WHERE id=?', $hash, $id);
            Db::exec('DELETE FROM {parent_sessions} WHERE parent_id=?', $id);
            Db::audit('parent', $parent['account'] . ' password changed', $id);
        });
        ParentSession::start($id);
    }

    public static function students(int $parentId): array
    {
        return Db::rows('SELECT s.id,s.student_no,s.name,p.relation FROM {parent_students} p JOIN {students} s ON s.id=p.student_id WHERE p.parent_id=? ORDER BY p.id', $parentId);
    }

    public static function family(int $parentId): array
    {
        return array_map([Access::class, 'member'], self::students($parentId));
    }

    /** 只接受自己子女的學生編號。 */
    public static function student(int $parentId, int $id): int
    {
        if (!Db::row('SELECT id FROM {parent_students} WHERE parent_id=? AND student_id=?', $parentId, $id)) { throw Failure::of('denied'); }
        return $id;
    }

    /** 名冊頁用：各學生的家長帳號。 */
    public static function of_students(array $studentIds): array
    {
        $list = [];
        foreach (Db::rows('SELECT l.student_id,l.relation,p.id,p.account,p.active FROM {parent_students} l JOIN {parents} p ON p.id=l.parent_id
            WHERE l.student_id IN ? ORDER BY l.id', $studentIds) as $row) {
            $list[$row['student_id']][] = ['relation' => Page::l('relation_' . $row['relation'])] + $row;
        }
        return $list;
    }

    /** 管理操作的對象必須是該班學生的家長。 */
    private static function managed(array $class, int $studentId, int $parentId): array
    {
        $student = Classes::enrolled($class, $studentId);
        self::student($parentId, $studentId);
        return Db::row('SELECT * FROM {parents} WHERE id=?', $parentId) + ['student_no' => $student['student_no']];
    }

    /** 產生一次性密碼；明碼只在這次回應出現。 */
    public static function reset(array $class, int $studentId, int $parentId): array
    {
        $parent = self::managed($class, $studentId, $parentId);
        $password = Codes::random(self::TEMP_LENGTH);
        $expires = time() + self::TEMP_DAYS * 86400;
        Db::transaction(static function () use ($parent, $parentId, $password, $expires) {
            Db::exec('UPDATE {parents} SET pass_hash=?,must_change=1,temp_expires_at=? WHERE id=?', password_hash($password, PASSWORD_DEFAULT), $expires, $parentId);
            Db::exec('DELETE FROM {parent_sessions} WHERE parent_id=?', $parentId);
            Db::audit('parent', $parent['account'] . ' password reset');
        });
        Limits::forget('login:' . $parent['account']);
        return ['account' => $parent['account'], 'password' => $password, 'expires' => date('Y-m-d', $expires), 'url' => Page::url('parent/index.php')];
    }

    public static function toggle(array $class, int $studentId, int $parentId): void
    {
        $parent = self::managed($class, $studentId, $parentId);
        $active = 1 - (int)$parent['active'];
        Db::transaction(static function () use ($parent, $parentId, $active) {
            Db::exec('UPDATE {parents} SET active=? WHERE id=?', $active, $parentId);
            Db::exec('DELETE FROM {parent_sessions} WHERE parent_id=?', $parentId);
            Db::audit('parent', $parent['account'] . ' active=' . $active);
        });
    }

    public static function unlink(array $class, int $studentId, int $parentId): void
    {
        $parent = self::managed($class, $studentId, $parentId);
        Db::exec('DELETE FROM {parent_students} WHERE parent_id=? AND student_id=?', $parentId, $studentId);
        Db::audit('unbind', $parent['student_no'] . ' parent ' . $parent['account']);
    }
}
