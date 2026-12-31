<?php
namespace XoopsModules\Roki_grades;

/** 名冊與課程匯入。任何一列有誤即整批不寫入。 */
final class Setup
{
    public const ROSTER = ['grade' => 'grade', 'class' => 'class', 'seat' => 'seat', 'student_no' => 'student_no', 'name' => 'name', 'uname' => 'student_account'];
    /** 臺南市學生認證系統「查詢註冊帳號」的表格；帳號狀態、備用信箱等其餘欄位不讀取。 */
    public const PASSPORT = ['grade' => 'grade', 'class' => 'class', 'seat' => 'seat', 'student_no' => 'student_no', 'name' => 'name', 'openid' => 'passport_account'];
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

    /** 合併重複列的說明；沒有重複時為空字串。 */
    public static function merged(int $same): string
    {
        return $same ? Page::l('import_merged', $same) : '';
    }

    private static function field(array $record, string $key, int $length): string
    {
        $title = Page::l($key);
        $value = $record[$key] ?? '';
        if ($value === '') { throw Failure::of('field_required', $title); }
        if (mb_strlen($value, 'UTF-8') > $length) { throw Failure::of('field_long', $title, $length); }
        return $value;
    }

    /** 表單欄位 $form[$key]，規則與匯入檔的欄位相同。 */
    public static function text(array $form, int $key, string $title): string
    {
        return self::field([$title => is_string($form[$key] ?? null) ? trim($form[$key]) : ''], $title, 40);
    }

    /** @return array{text:string,notes:string[]} */
    public static function roster(int $termId, array $rows): array
    {
        $done = self::enroll($termId, Sheet::records($rows, self::titles(self::ROSTER), ['grade', 'class', 'seat', 'student_no', 'name']));
        return ['text' => Page::l('roster_done', $done['count']) . self::merged($done['same']), 'notes' => $done['notes']];
    }

    /**
     * 由學生認證系統複製的表格匯入，連同 OpenID 帳號；學生第一次登入時依帳號綁定（見 Openid::bind()）。
     * @param array $sheets [工作表名稱 => 列] @return array{text:string,notes:string[]}
     */
    public static function passport(int $termId, array $sheets): array
    {
        $records = self::passportRecords($sheets);
        // 班級已經以其他寫法（如 7年1班）建立時沿用，不另建一班。
        $rooms = [];
        foreach (Classes::get_all($termId) as $class) {
            $no = Openid::class_no($class['name'], (int)$class['grade']);
            if ($no) { $rooms[$class['grade'] . '-' . $no] = $class['name']; }
        }
        $done = self::enroll($termId, $records, $rooms);
        return ['text' => Page::l('passport_done', $done['count'], $done['openids']) . self::merged($done['same']), 'notes' => $done['notes']];
    }

    /** 各年級依序貼在同一張或不同工作表；略過標題之前的列與重複的標題列。 */
    public static function passportRecords(array $sheets): array
    {
        $records = Sheet::pasted($sheets, self::titles(self::PASSPORT), ['student_no', 'openid']);
        if (!$records) { throw Failure::of('passport_empty'); }
        return $records;
    }

    /** 認證系統的班級是班號（1、2…），換成本系統的班級名稱（701）；帳號一律小寫。 */
    public static function passportRow(array $record, array $rooms): array
    {
        $grade = self::field($record, 'grade', 2);
        $no = self::field($record, 'class', 2);
        if (!ctype_digit($grade) || !ctype_digit($no) || (int)$no < 1) { throw Failure::of('passport_class'); }
        $record['class'] = $rooms[(int)$grade . '-' . (int)$no] ?? sprintf('%d%02d', $grade, $no);
        $record['openid'] = strtolower($record['openid']);
        if ($record['openid'] !== '' && !preg_match('/^st\d{7}$/D', $record['openid'])) { throw Failure::of('passport_format'); }
        return $record;
    }

    /** 登記學生的 OpenID 帳號；以最新匯入為準。已綁定的網站帳號不受影響。 */
    private static function register(int $studentId, string $no, string $openid): void
    {
        $other = Db::row('SELECT id,student_no FROM {students} WHERE openid=? AND id<>?', $openid, $studentId);
        if ($other) {
            Db::exec('UPDATE {students} SET openid=NULL WHERE id=?', (int)$other['id']);
            Db::audit('student', $other['student_no'] . ' openid ' . $openid . ' > ' . $no);
        }
        Db::exec('UPDATE {students} SET openid=? WHERE id=?', $openid, $studentId);
    }

    /** 名冊中的所有學生，供匯入時比對。 */
    private static function known(): array
    {
        $known = ['id' => [], 'no' => [], 'bare' => [], 'openid' => []];
        foreach (Db::rows('SELECT id,student_no,name,name_key,openid FROM {students}') as $row) { self::remember($known, $row); }
        return $known;
    }

    private static function remember(array &$known, array $row): void
    {
        $id = (int)$row['id'];
        $known['id'][$id] = $row;
        $known['no'][$row['student_no']] = $id;
        if (ctype_digit($row['student_no'])) { $known['bare'][ltrim($row['student_no'], '0')][$id] = $id; }
        if ((string)$row['openid'] !== '') { $known['openid'][$row['openid']] = $id; }
    }

    /**
     * 檔案中的學生是名冊裡的哪一位，避免同一人建立兩次：學號相同；或姓名相同，而且學號只差開頭的 0
     * （貼到 Excel 時會被去掉）或 OpenID 帳號相同。只有姓名相同不算。
     * @return int 學生編號；0 代表名冊中沒有
     */
    public static function same(array $known, string $no, string $name, string $openid): int
    {
        if (isset($known['no'][$no])) { return $known['no'][$no]; }
        $ids = ctype_digit($no) ? $known['bare'][ltrim($no, '0')] ?? [] : [];
        if (isset($known['openid'][$openid])) { $ids[] = $known['openid'][$openid]; }
        $ids = array_unique(array_filter($ids, static fn($id) => Openid::same_name($known['id'][$id]['name'], $name)
            || Mask::of($known['id'][$id]['name'], $known['id'][$id]['name_key'] ?? '') === Mask::key($name)));
        return count($ids) === 1 ? reset($ids) : 0;
    }

    /**
     * 同一位學生重複出現時合併，以後面的列為準；不同學生的座號或 OpenID 帳號相同時照樣匯入並列出來。
     * @param array|null $rooms 由學生認證系統匯入時的「年級-班號」=> 班級名稱
     * @return array{count:int,same:int,openids:int,notes:string[]}
     */
    private static function enroll(int $termId, array $records, ?array $rooms = null): array
    {
        $done = $owners = $shared = $grades = $notes = $known = [];
        $term = null;
        $same = 0;
        self::run($records, static function ($record) use ($termId, $rooms, &$done, &$owners, &$shared, &$grades, &$notes, &$known, &$term, &$same) {
            $term ??= Terms::hold($termId);
            $known = $known ?: self::known();
            if ($rooms !== null) { $record = self::passportRow($record, $rooms); }
            $openid = $record['openid'] ?? '';
            $grade = self::field($record, 'grade', 2);
            $seat = self::field($record, 'seat', 3);
            $className = self::field($record, 'class', 40);
            $no = self::field($record, 'student_no', 30);
            $name = self::field($record, 'name', 60);
            Subjects::checkGrade($term, $grade);
            $grades[(int)$grade] = (int)$grade;
            if (!ctype_digit($seat) || (int)$seat < 1) { throw Failure::of('seat_invalid'); }

            $class = Db::row('SELECT id,grade FROM {classes} WHERE term_id=? AND name=?', $termId, $className);
            if ($class && (int)$class['grade'] !== (int)$grade) { throw Failure::of('grade_mismatch', $className); }
            $classId = $class ? (int)$class['id'] : Db::insert('classes', ['term_id' => $termId, 'grade' => (int)$grade, 'name' => $className]);
            $studentId = self::same($known, $no, $name, $openid);
            $student = $known['id'][$studentId] ?? null;
            $now = ['room' => $className, 'seat' => (int)$seat, 'name' => $name];
            if (isset($done[$studentId])) {
                $same++;
                if ($done[$studentId] !== $now) { $notes[] = Page::l('student_twice', $no, $done[$studentId]['name'] . ' ' . $done[$studentId]['room'] . '-' . $done[$studentId]['seat'], $name . ' ' . $className . '-' . (int)$seat); }
            }
            [$stored, $key] = Mask::store('students', $name);
            // 檔案中的姓名就是已遮蔽的文字時，沿用原本的比對碼。
            if ($student && $student['name_key'] !== '' && $student['name'] === $name) { [$stored, $key] = [$name, $student['name_key']]; }
            if (!$student) {
                $studentId = Db::insert('students', ['student_no' => $no, 'name' => $stored, 'name_key' => $key]);
                $student = ['id' => $studentId, 'openid' => null];
            } else {
                // 只差開頭的 0 時保留位數較多的學號。
                if (ltrim($no, '0') === ltrim($student['student_no'], '0') && strlen($no) < strlen($student['student_no'])) { $no = $student['student_no']; }
                if ($student['name'] !== $stored || $student['name_key'] !== $key || $student['student_no'] !== $no) {
                    Db::exec('UPDATE {students} SET name=?,name_key=?,student_no=? WHERE id=?', $stored, $key, $no, $studentId);
                    // 只是遮蔽或還原同一人的姓名時不記；遮蔽時紀錄中也不留完整姓名。
                    if ($student['student_no'] !== $no || Mask::of($student['name'], $student['name_key']) !== Mask::of($stored, $key)) {
                        Db::audit('student', $student['student_no'] . ' ' . Mask::store('students', $student['name'])[0] . '>' . $no . ' ' . $stored);
                    }
                    unset($known['no'][$student['student_no']]);
                }
            }
            $done[$studentId] = $now;
            if ($openid !== '') {
                // 兩位不同的學生使用同一個帳號時無法判斷是誰的，都不登記。
                if (($owners[$openid] ??= $studentId) !== $studentId) { $shared[$openid] = true; }
                if (isset($shared[$openid])) {
                    Db::exec('UPDATE {students} SET openid=NULL WHERE openid=?', $openid);
                    $openid = '';
                } elseif ($student['openid'] !== $openid) {
                    self::register($studentId, $no, $openid);
                }
            }
            self::remember($known, ['id' => $studentId, 'student_no' => $no, 'name' => $stored, 'name_key' => $key, 'openid' => $openid !== '' ? $openid : $student['openid']]);
            if (($record['uname'] ?? '') !== '') { self::bindStudent($studentId, Page::account($record['uname']), 'import'); }
            Db::exec('INSERT INTO {enrollments} (term_id,class_id,student_id,seat_no,active) VALUES ?
                ON DUPLICATE KEY UPDATE class_id=VALUES(class_id),seat_no=VALUES(seat_no),active=1', [$termId, $classId, $studentId, (int)$seat, 1]);
        });
        foreach (array_keys($shared) as $openid) { $notes[] = Page::l('passport_duplicate', $openid); }
        $seats = [];
        foreach ($done as $x) { $seats[$x['room'] . "\n" . $x['seat']][] = $x['name']; }
        foreach ($seats as $key => $names) { if (count($names) > 1) { $notes[] = Page::l('seat_duplicate', ...[...explode("\n", $key), implode('、', $names)]); } }
        $openids = count($owners) - count($shared);
        Db::audit('import', 'roster term#' . $termId . ' rows=' . count($done) . ($rooms === null ? '' : ' openid=' . $openids));
        return ['count' => count($done), 'same' => $same, 'openids' => $openids, 'notes' => [...Periods::alerts($term, $grades), ...$notes]];
    }

    /** @return array{text:string,notes:string[]} */
    public static function courses(int $termId, array $rows): array
    {
        $records = Sheet::records($rows, self::titles(self::COURSES), ['class', 'subject', 'periods']);
        $seen = $grades = [];
        $term = null;
        $same = 0;
        $count = self::run($records, static function ($record) use ($termId, &$seen, &$term, &$same, &$grades) {
            $term ??= Terms::hold($termId);
            $className = self::field($record, 'class', 40);
            $subject = self::field($record, 'subject', 40);
            $periods = self::field($record, 'periods', 5);
            $domain = ($record['domain'] ?? '') === '' ? $subject : self::field($record, 'domain', 40);
            if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/D', $periods) || Calculator::units($periods) === 0) { throw Failure::of('periods_invalid'); }
            // 完全相同的列只算一次；教師或節數不同時無法判斷以哪一列為準。
            $row = [$domain, Calculator::units($periods), $record['uname'] ?? ''];
            if (isset($seen[$className . "\n" . $subject])) {
                if ($seen[$className . "\n" . $subject] !== $row) { throw Failure::of('course_duplicate', $className, $subject); }
                $same++;
                return;
            }
            $seen[$className . "\n" . $subject] = $row;
            $class = Db::row('SELECT id,grade FROM {classes} WHERE term_id=? AND name=?', $termId, $className);
            if (!$class) { throw Failure::of('class_unknown', $className); }
            $grades[(int)$class['grade']] = (int)$class['grade'];
            $teacher = Page::account($record['uname'] ?? '');
            $subjectId = Subjects::find($termId, (int)$class['grade'], $subject);
            $subjectId ??= Db::insert('subjects', ['name' => $subject]);
            Subjects::ensure($term, (int)$class['grade'], $subjectId, $subject);
            // 換了帳號就清掉課表匯入的教師姓名，以免名稱與帳號不是同一人。
            Db::exec("INSERT INTO {courses} (term_id,class_id,subject_id,domain,periods,teacher_uid) VALUES ?
                ON DUPLICATE KEY UPDATE domain=VALUES(domain),periods=VALUES(periods),teacher_name=IF(teacher_uid=VALUES(teacher_uid),teacher_name,''),teacher_key=IF(teacher_uid=VALUES(teacher_uid),teacher_key,''),teacher_uid=VALUES(teacher_uid)",
                [$termId, (int)$class['id'], $subjectId, $domain, $periods, $teacher]);
        });
        Db::audit('import', 'courses term#' . $termId . ' rows=' . ($count - $same));
        return ['text' => Page::l('import_done', $count - $same) . self::merged($same), 'notes' => Periods::alerts($term, $grades)];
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
