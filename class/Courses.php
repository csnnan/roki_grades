<?php
namespace XoopsModules\Roki_grades;

/** 課程查詢與刪除；匯入見 Setup。 */
final class Courses
{
    public static function get_all(int $termId): array
    {
        $courses = Db::rows('SELECT c.*,' . Subjects::NAME . ',k.name AS class_name,k.grade FROM {courses} c JOIN {subjects} s ON s.id=c.subject_id
            JOIN {classes} k ON k.id=c.class_id' . Subjects::JOIN . 'WHERE c.term_id=? ORDER BY k.grade,k.name,c.id', $termId);
        $names = Page::names(array_column($courses, 'teacher_uid'));
        foreach ($courses as &$course) { $course['teacher'] = $names[(int)$course['teacher_uid']] ?? ''; }
        return $courses;
    }

    public static function of_teacher(int $termId, int $uid): array
    {
        if ($uid === 0) { return []; }
        return Db::rows('SELECT c.id,' . Subjects::NAME . ',k.name AS class_name,k.grade FROM {courses} c JOIN {subjects} s ON s.id=c.subject_id
            JOIN {classes} k ON k.id=c.class_id' . Subjects::JOIN . 'WHERE c.term_id=? AND c.teacher_uid=? ORDER BY k.name,c.id', $termId, $uid);
    }

    public static function destroy(int $termId, int $id): void
    {
        Db::transaction(static function () use ($termId, $id) {
            $term = Terms::hold($termId);
            $course = Db::row('SELECT c.id,c.class_id,c.subject_id,' . Subjects::NAME . ',k.name AS class_name,k.grade FROM {courses} c JOIN {subjects} s ON s.id=c.subject_id
                JOIN {classes} k ON k.id=c.class_id' . Subjects::JOIN . 'WHERE c.id=? AND c.term_id=?', $id, $termId);
            if (!$course) { throw Failure::of('denied'); }
            if (Periods::closed($term, (int)$course['grade'])) { throw Failure::of('term_locked'); }
            $used = Db::row('SELECT x.id FROM {scores} x JOIN {components} m ON m.id=x.component_id AND m.term_id=? JOIN {enrollments} e ON e.student_id=x.student_id
                AND e.term_id=m.term_id WHERE e.class_id=? AND x.subject_id=? LIMIT 1', $termId, (int)$course['class_id'], (int)$course['subject_id']);
            if ($used) { throw Failure::of('course_used'); }
            Db::exec('DELETE FROM {courses} WHERE id=?', $id);
            Db::audit('course', $course['class_name'] . ' ' . $course['subject'] . ' deleted');
        });
    }
}
