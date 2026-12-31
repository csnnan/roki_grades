<?php
namespace XoopsModules\Roki_grades;

/** 所有身分取自目前 XOOPS Session，不信任請求傳入的 uid。模擬身分時（Simulation）除 real()、actor() 外都以模擬對象判斷。 */
final class Access
{
    /** 真正登入的帳號。 */
    public static function real(): ?\XoopsUser
    {
        global $xoopsUser;
        return is_object($xoopsUser) && $xoopsUser->isActive() ? $xoopsUser : null;
    }

    /** 真正操作的人，供寫入紀錄；未登入為 0。 */
    public static function actor(): int
    {
        return (int)self::real()?->getVar('uid');
    }

    /** 目前身分的帳號；模擬沒有網站帳號的學生或家長時為 null。 */
    public static function user(): ?\XoopsUser
    {
        $target = Simulation::target();
        return $target ? $target['user'] : self::real();
    }

    public static function uid(): int
    {
        return (int)self::user()?->getVar('uid');
    }

    /** 可使用前台全部管理功能：模組管理者，或由後台指定的管理者。 */
    public static function manages(?\XoopsUser $user): bool
    {
        return $user && (self::owns($user) || Managers::has($user));
    }

    /** 該帳號是否為 XOOPS 的本模組管理者；只有他們能開站台後台並指定管理者。 */
    public static function owns(?\XoopsUser $user): bool
    {
        global $xoopsModule;
        return $user && is_object($xoopsModule) && $xoopsModule->getVar('dirname') === 'roki_grades' && $user->isAdmin((int)$xoopsModule->getVar('mid'));
    }

    public static function isAdmin(): bool
    {
        return self::manages(self::user());
    }

    /** @return array 可登錄此課程的課程資料，否則拒絕 */
    public static function course(int $id): array
    {
        $course = Db::row('SELECT c.*, ' . Subjects::NAME . ', k.name AS class_name, k.grade, t.level, t.school_year, t.semester, t.decimals
            FROM {courses} c JOIN {subjects} s ON s.id=c.subject_id JOIN {classes} k ON k.id=c.class_id
            JOIN {terms} t ON t.id=c.term_id' . Subjects::JOIN . 'WHERE c.id=?', $id);
        if (!$course || !(Rights::allowed('scores') || (self::uid() > 0 && (int)$course['teacher_uid'] === self::uid()))) {
            throw Failure::of('denied');
        }
        return $course;
    }

    public static function homeroom(int $classId): array
    {
        $class = Db::row('SELECT * FROM {classes} WHERE id=?', $classId);
        if (!$class || !(Rights::allowed('classes') || (self::uid() > 0 && (int)$class['homeroom_uid'] === self::uid()))) {
            throw Failure::of('denied');
        }
        return $class;
    }

    /**
     * 成績通知單的列印範圍。$target 為班級編號，或 g7 這類整個年級。
     * @return array{term:array,grade:int,class:int} class 為 0 代表整個年級
     */
    public static function notice(int $termId, string $target): array
    {
        if (preg_match('/^g(\d)$/D', $target, $match)) {
            if (!Rights::allowed('notices') && !Rights::allowed('classes')) { throw Failure::of('denied'); }
            return ['term' => Terms::get($termId), 'grade' => (int)$match[1], 'class' => 0];
        }
        $class = Rights::allowed('notices') ? Db::row('SELECT * FROM {classes} WHERE id=?', (int)$target) : self::homeroom((int)$target);
        if (!$class) { throw Failure::of('denied'); }
        return ['term' => Terms::get((int)$class['term_id']), 'grade' => (int)$class['grade'], 'class' => (int)$class['id']];
    }

    /** 目前帳號本人或子女；relation 空字串代表本人。 */
    public static function students(): array
    {
        $uid = self::uid();
        $target = Simulation::target();
        if ($uid === 0 && $target) {
            return $target['kind'] === 'parent' ? Parents::students($target['id']) : Db::rows("SELECT id,student_no,name,'' AS relation FROM {students} WHERE id=?", $target['id']);
        }
        if ($uid === 0) { return []; }
        return Db::rows("SELECT id,student_no,name,'' AS relation FROM {students} WHERE uid=?
            UNION ALL SELECT s.id,s.student_no,s.name,g.relation FROM {guardians} g JOIN {students} s ON s.id=g.student_id WHERE g.uid=?",
            $uid, $uid);
    }

    /** 首頁用：本人與子女，附關係名稱與可查學期。 */
    public static function family(): array
    {
        return array_map([self::class, 'member'], self::students());
    }

    public static function member(array $student): array
    {
        return ['relation' => Page::l('relation_' . ($student['relation'] === '' ? 'self' : $student['relation'])),
            'terms' => Terms::of_student((int)$student['id'])] + $student;
    }

    /** 只接受本人或已綁定子女的學生編號。 */
    public static function student(int $id): int
    {
        if (!in_array($id, array_map('intval', array_column(self::students(), 'id')), true)) { throw Failure::of('denied'); }
        return $id;
    }
}
