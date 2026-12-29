<?php
namespace XoopsModules\Roki_grades;

/** 名冊與課程匯入。任何一列有誤即整批不寫入。 */
final class Setup
{
    public const ROSTER = ['grade' => 'grade', 'class' => 'class', 'seat' => 'seat', 'student_no' => 'student_no', 'name' => 'name', 'uname' => 'student_account'];
    public const COURSES = ['class' => 'class', 'subject' => 'subject', 'domain' => 'domain', 'periods' => 'periods', 'uname' => 'teacher_account'];

    /** 欄位鍵 => 語言包中的標題 */
    public static function titles(array $columns): array
    {
        return array_map(static fn($key) => Page::l($key), $columns);
    }

    public static function rosterTemplate(): array
    {
        return [array_values(self::titles(self::ROSTER)), ['7', '701', '1', '1150001', Page::l('sample_student'), '']];
    }

    public static function coursesTemplate(): array
    {
        return [array_values(self::titles(self::COURSES)),
            ['701', Page::l('sample_chinese'), Page::l('sample_language'), '5', ''],
            ['701', Page::l('sample_english'), Page::l('sample_language'), '3', ''],
            ['701', Page::l('sample_math'), Page::l('sample_math'), '4', '']];
    }

    private static function run(array $records, callable $work): int
    {
        return Db::transaction(static function () use ($records, $work) {
            $errors = [];
            $count = 0;
            foreach ($records as $number => $record) {
                try { $work($record); $count++; } catch (Failure $e) { $errors[] = Page::l('row_error', $number, $e->getMessage()); }
                if (count($errors) >= 30) { break; }
            }
            // 拋出例外使整批交易復原。
            if ($errors) { throw new Failure(Page::l('import_rejected') . "\n" . implode("\n", $errors)); }
            return $count;
        });
    }

    private static function field(array $record, string $key, int $length): string
    {
        $title = Page::l($key);
        $value = $record[$key] ?? '';
        if ($value === '') { throw Failure::of('field_required', $title); }
        if (mb_strlen($value, 'UTF-8') > $length) { throw Failure::of('field_long', $title, $length); }
        return $value;
    }

    public static function roster(int $termId, array $rows): int
    {
        $records = Sheet::records($rows, self::titles(self::ROSTER), ['grade', 'class', 'seat', 'student_no', 'name']);
        $seenStudents = [];
        $seenSeats = [];
        $term = null;
        $closed = [];
        $count = self::run($records, static function ($record) use ($termId, &$seenStudents, &$seenSeats, &$term, &$closed) {
            $term ??= Terms::hold($termId);
            $grade = self::field($record, 'grade', 2);
            $seat = self::field($record, 'seat', 3);
            $className = self::field($record, 'class', 40);
            $no = self::field($record, 'student_no', 30);
            $name = self::field($record, 'name', 60);
            Subjects::checkGrade($term, $grade);
            if ($closed[(int)$grade] ??= Periods::closed($term, (int)$grade)) { throw Failure::of('term_locked'); }
            if (!ctype_digit($seat) || (int)$seat < 1) { throw Failure::of('seat_invalid'); }
            if (isset($seenStudents[$no])) { throw Failure::of('student_duplicate', $no); }
            $seatKey = $className . "\n" . (int)$seat;
            if (isset($seenSeats[$seatKey])) { throw Failure::of('seat_duplicate', $className, $seat); }
            $seenStudents[$no] = $seenSeats[$seatKey] = true;

            $class = Db::row('SELECT id,grade FROM {classes} WHERE term_id=? AND name=?', $termId, $className);
            if ($class && (int)$class['grade'] !== (int)$grade) { throw Failure::of('grade_mismatch', $className); }
            $classId = $class ? (int)$class['id'] : Db::insert('classes', ['term_id' => $termId, 'grade' => (int)$grade, 'name' => $className]);
            $student = Db::row('SELECT id,name FROM {students} WHERE student_no=?', $no);
            if (!$student) {
                $studentId = Db::insert('students', ['student_no' => $no, 'name' => $name]);
            } else {
                $studentId = (int)$student['id'];
                if ($student['name'] !== $name) {
                    Db::exec('UPDATE {students} SET name=? WHERE id=?', $name, $studentId);
                    Db::audit('student', $no . ' ' . $student['name'] . '>' . $name);
                }
            }
            if (($record['uname'] ?? '') !== '') { self::bindStudent($studentId, Page::account($record['uname']), 'import'); }
            Db::exec('INSERT INTO {enrollments} (term_id,class_id,student_id,seat_no,active) VALUES ?
                ON DUPLICATE KEY UPDATE class_id=VALUES(class_id),seat_no=VALUES(seat_no),active=1', [$termId, $classId, $studentId, (int)$seat, 1]);
        });
        Db::audit('import', 'roster term#' . $termId . ' rows=' . $count);
        return $count;
    }

    public static function courses(int $termId, array $rows): int
    {
        $records = Sheet::records($rows, self::titles(self::COURSES), ['class', 'subject', 'periods']);
        $seen = [];
        $term = null;
        $closed = $locked = [];
        $count = self::run($records, static function ($record) use ($termId, &$seen, &$term, &$closed, &$locked) {
            $term ??= Terms::hold($termId);
            $className = self::field($record, 'class', 40);
            $subject = self::field($record, 'subject', 40);
            $periods = self::field($record, 'periods', 5);
            $domain = ($record['domain'] ?? '') === '' ? $subject : self::field($record, 'domain', 40);
            if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/D', $periods) || Calculator::units($periods) === 0) { throw Failure::of('periods_invalid'); }
            if (isset($seen[$className . "\n" . $subject])) { throw Failure::of('course_duplicate', $className, $subject); }
            $seen[$className . "\n" . $subject] = true;
            $class = Db::row('SELECT id,grade FROM {classes} WHERE term_id=? AND name=?', $termId, $className);
            if (!$class) { throw Failure::of('class_unknown', $className); }
            if ($closed[(int)$class['grade']] ??= Periods::closed($term, (int)$class['grade'])) { throw Failure::of('term_locked'); }
            $teacher = Page::account($record['uname'] ?? '');
            $subjectId = Subjects::find($termId, (int)$class['grade'], $subject);
            // 新增課程或改節數、領域會影響已鎖定段考的加權與合併，因此有段考鎖定時只能換教師。
            if ($locked[(int)$class['grade']] ??= Periods::locked($term, (int)$class['grade'])) {
                $course = $subjectId ? Db::row('SELECT id,domain,periods FROM {courses} WHERE class_id=? AND subject_id=?', (int)$class['id'], $subjectId) : null;
                if (!$course || $course['domain'] !== $domain || Calculator::units((string)$course['periods']) !== Calculator::units($periods)) { throw Failure::of('course_locked', $className, $subject); }
                Db::exec('UPDATE {courses} SET teacher_uid=? WHERE id=?', $teacher, (int)$course['id']);
                return;
            }
            $subjectId ??= Db::insert('subjects', ['name' => $subject]);
            Subjects::ensure($term, (int)$class['grade'], $subjectId, $subject);
            Db::exec('INSERT INTO {courses} (term_id,class_id,subject_id,domain,periods,teacher_uid) VALUES ?
                ON DUPLICATE KEY UPDATE domain=VALUES(domain),periods=VALUES(periods),teacher_uid=VALUES(teacher_uid)',
                [$termId, (int)$class['id'], $subjectId, $domain, $periods, $teacher]);
        });
        Db::audit('import', 'courses term#' . $termId . ' rows=' . $count);
        return $count;
    }

    /** 一個學生只對應一個帳號，一個帳號也只能是一位學生。已綁定者不更換；更換只能由 Bindings::update() 進行。 */
    public static function bindStudent(int $studentId, int $uid, string $how): void
    {
        if ($uid < 1) { throw Failure::of('denied'); }
        $student = Db::row('SELECT uid,student_no FROM {students} WHERE id=? FOR UPDATE', $studentId);
        if (!$student) { throw Failure::of('denied'); }
        if ((int)$student['uid'] === $uid) { return; }
        if ($student['uid'] !== null) { throw Failure::of('student_bound'); }
        if (Db::row('SELECT id FROM {students} WHERE uid=?', $uid)) { throw Failure::of('account_bound'); }
        if (Db::row('SELECT id FROM {guardians} WHERE uid=? AND student_id=?', $uid, $studentId)) { throw Failure::of('account_bound'); }
        Db::exec('UPDATE {students} SET uid=? WHERE id=?', $uid, $studentId);
        Db::exec('DELETE FROM {pending} WHERE uid=?', $uid);
        Db::audit('bind', $student['student_no'] . ' student uid=' . $uid . ' ' . $how);
    }
}
