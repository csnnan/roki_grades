<?php
namespace XoopsModules\Roki_grades;

/** 學生帳號的手動綁定、更換與解除，以及自動綁定的待處理名單。 */
final class Bindings
{
    public static function pending(): array
    {
        $rows = Db::rows('SELECT p.* FROM {pending} p ORDER BY p.seen_at DESC LIMIT 300');
        $names = Page::names(array_column($rows, 'uid'));
        foreach ($rows as &$row) {
            $row['account'] = $names[(int)$row['uid']] ?? '#' . $row['uid'];
            $row['reason'] = Page::l('pending_' . $row['reason']);
            $row['seen'] = date('Y-m-d', (int)$row['seen_at']);
            $row['class_name'] = Page::l('pending_class_name', $row['grade'], $row['class_no']);
        }
        return $rows;
    }

    public static function reason(int $uid): string
    {
        return Db::row('SELECT reason FROM {pending} WHERE uid=?', $uid)['reason'] ?? '';
    }

    public static function students(int $classId): array
    {
        $rows = Db::rows('SELECT s.id,s.student_no,s.name,s.uid,e.seat_no FROM {enrollments} e JOIN {students} s ON s.id=e.student_id
            WHERE e.class_id=? ORDER BY e.seat_no,s.student_no', $classId);
        $names = Page::names(array_column($rows, 'uid'));
        foreach ($rows as &$row) { $row['account'] = $row['uid'] === null ? '' : ($names[(int)$row['uid']] ?? '#' . $row['uid']); }
        return $rows;
    }

    private static function hold(string $studentNo): array
    {
        return Db::row('SELECT id,student_no,name,uid FROM {students} WHERE student_no=? FOR UPDATE', $studentNo) ?? throw Failure::of('student_unknown', $studentNo);
    }

    private static function why(string $why): string
    {
        return $why === '' ? throw Failure::of('binding_why_required') : $why;
    }

    /** 綁定或更換；舊帳號立即失效，並停止對此學生自動綁定。 */
    public static function update(string $studentNo, string $uname, string $why): string
    {
        self::why($why);
        $uid = Page::account($uname);
        if ($uid === 0) { throw Failure::of('account_required'); }
        return Db::transaction(static function () use ($studentNo, $uname, $uid, $why) {
            $student = self::hold($studentNo);
            $id = (int)$student['id'];
            if ((int)$student['uid'] === $uid) { throw Failure::of('binding_same'); }
            if (Db::row('SELECT id FROM {students} WHERE uid=?', $uid) || Db::row('SELECT id FROM {guardians} WHERE uid=? AND student_id=?', $uid, $id)) { throw Failure::of('account_bound'); }
            $old = $student['uid'] === null ? '-' : (Page::names([(int)$student['uid']])[(int)$student['uid']] ?? '#' . $student['uid']);
            Db::exec('UPDATE {students} SET uid=?,auto_bind=0 WHERE id=?', $uid, $id);
            Db::exec("DELETE FROM {codes} WHERE student_id=? AND kind='student'", $id);
            Db::exec('DELETE FROM {pending} WHERE uid=?', $uid);
            Db::audit('bind', $student['student_no'] . ' ' . $old . ' > ' . $uname . ' ' . $why);
            return $student['name'];
        });
    }

    public static function destroy(string $studentNo, string $why): string
    {
        self::why($why);
        return Db::transaction(static function () use ($studentNo, $why) {
            $student = self::hold($studentNo);
            if ($student['uid'] === null) { throw Failure::of('binding_none'); }
            $old = Page::names([(int)$student['uid']])[(int)$student['uid']] ?? '#' . $student['uid'];
            Db::exec('UPDATE {students} SET uid=NULL,auto_bind=0 WHERE id=?', (int)$student['id']);
            Db::exec("DELETE FROM {codes} WHERE student_id=? AND kind='student'", (int)$student['id']);
            Db::audit('unbind', $student['student_no'] . ' ' . $old . ' ' . $why);
            return $student['name'];
        });
    }
}
