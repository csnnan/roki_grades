<?php
namespace XoopsModules\Roki_grades;

/** 班級、在學狀態與帳號綁定的查詢和維護。 */
final class Classes
{
    public static function get(int $termId, int $id): array
    {
        $class = Db::row('SELECT * FROM {classes} WHERE id=? AND term_id=?', $id, $termId);
        if (!$class) { throw Failure::of('denied'); }
        return $class;
    }

    /** 需要指定班級的操作；未指定即拒絕。 */
    public static function required(?array $class): array
    {
        return $class ?? throw Failure::of('denied');
    }

    public static function get_all(int $termId): array
    {
        $classes = Db::rows('SELECT k.id,k.term_id,k.grade,k.name,k.homeroom_uid,k.homeroom_name,k.homeroom_key,COUNT(e.id) AS total FROM {classes} k
            LEFT JOIN {enrollments} e ON e.class_id=k.id AND e.active=1 WHERE k.term_id=?
            GROUP BY k.id,k.term_id,k.grade,k.name,k.homeroom_uid,k.homeroom_name,k.homeroom_key ORDER BY k.grade,k.name', $termId);
        $names = Page::names(array_column($classes, 'homeroom_uid'));
        foreach ($classes as &$class) { $class['homeroom'] = $names[(int)$class['homeroom_uid']] ?? ''; }
        return $classes;
    }

    /** 各班目前的導師；person 為姓名，沒有匯入過姓名時取帳號的姓名。 */
    public static function homerooms(int $termId): array
    {
        $classes = self::get_all($termId);
        $people = Page::names(array_column($classes, 'homeroom_uid'), 'name');
        foreach ($classes as &$class) { $class['person'] = $class['homeroom_name'] !== '' ? $class['homeroom_name'] : trim($people[(int)$class['homeroom_uid']] ?? ''); }
        return $classes;
    }

    public static function of_homeroom(int $termId, int $uid): array
    {
        if ($uid === 0) { return []; }
        return Db::rows('SELECT id,name,grade FROM {classes} WHERE term_id=? AND homeroom_uid=? ORDER BY name', $termId, $uid);
    }

    public static function of_student(int $termId, int $studentId): array
    {
        $class = Db::row('SELECT k.* FROM {enrollments} e JOIN {classes} k ON k.id=e.class_id WHERE e.term_id=? AND e.student_id=?', $termId, $studentId);
        if (!$class) { throw Failure::of('denied'); }
        return $class;
    }

    /** 班上學生與其學生、家長帳號。 */
    public static function students(int $classId): array
    {
        $students = Db::rows('SELECT s.id,s.student_no,s.name,s.uid,s.openid,e.seat_no,e.active FROM {enrollments} e JOIN {students} s ON s.id=e.student_id
            WHERE e.class_id=? ORDER BY e.seat_no,s.student_no', $classId);
        $guardians = Db::rows('SELECT id,uid,student_id,relation FROM {guardians} WHERE student_id IN ? ORDER BY id', array_map('intval', array_column($students, 'id')));
        $parents = Parents::of_students(array_map('intval', array_column($students, 'id')));
        $names = Page::names(array_merge(array_column($students, 'uid'), array_column($guardians, 'uid')));
        foreach ($students as &$student) {
            $student['account'] = $student['uid'] === null ? '' : ($names[(int)$student['uid']] ?? '#' . $student['uid']);
            $student['parents'] = $parents[$student['id']] ?? [];
            $student['guardians'] = [];
            foreach ($guardians as $guardian) {
                if ($guardian['student_id'] !== $student['id']) { continue; }
                $student['guardians'][] = ['id' => $guardian['id'], 'name' => $names[(int)$guardian['uid']] ?? '#' . $guardian['uid'],
                    'relation' => Page::l('relation_' . $guardian['relation'])];
            }
        }
        return $students;
    }

    public static function set_homeroom(array $class, string $uname): void
    {
        $uid = Page::account($uname);
        // 換了帳號就清掉課表匯入的導師姓名，以免名稱與帳號不是同一人。
        Db::exec("UPDATE {classes} SET homeroom_name=IF(homeroom_uid=?,homeroom_name,''),homeroom_key=IF(homeroom_uid=?,homeroom_key,''),homeroom_uid=? WHERE id=?", $uid, $uid, $uid, (int)$class['id']);
        Db::audit('homeroom', $class['name'] . ' ' . ($uname === '' ? '-' : $uname));
    }

    public static function enrolled(array $class, int $studentId): array
    {
        $row = Db::row('SELECT s.student_no,e.active FROM {enrollments} e JOIN {students} s ON s.id=e.student_id
            WHERE e.class_id=? AND e.student_id=?', (int)$class['id'], $studentId);
        if (!$row) { throw Failure::of('denied'); }
        return $row;
    }

    public static function toggle(array $class, int $studentId): void
    {
        $row = self::enrolled($class, $studentId);
        $active = 1 - (int)$row['active'];
        Db::exec('UPDATE {enrollments} SET active=? WHERE class_id=? AND student_id=?', $active, (int)$class['id'], $studentId);
        Db::audit('enrollment', $class['name'] . ' ' . $row['student_no'] . ' active=' . $active);
    }

    public static function unbind_guardian(array $class, int $studentId, int $guardianId): void
    {
        $row = self::enrolled($class, $studentId);
        Db::exec('DELETE FROM {guardians} WHERE id=? AND student_id=?', $guardianId, $studentId);
        Db::audit('unbind', $row['student_no'] . ' guardian');
    }
}
