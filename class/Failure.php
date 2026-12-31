<?php
namespace XoopsModules\Roki_grades;

/** 可直接顯示給使用者的錯誤；getMessage() 為已翻譯文字。 */
final class Failure extends \RuntimeException
{
    /** 看訊息就能確定是哪一欄的錯誤 => 欄位名稱；以空白分隔多欄。 */
    private const FIELDS = [
        'claim_invalid' => 'code', 'claim_self' => 'code', 'claim_exists' => 'code', 'student_bound' => 'code', 'relation_required' => 'relation',
        'parent_account_invalid' => 'account', 'parent_account_taken' => 'account', 'parent_login_failed' => 'account password',
        'parent_password_length' => 'password', 'parent_password_weak' => 'password', 'parent_password_same' => 'password',
        'parent_password_differs' => 'password again', 'parent_current_wrong' => 'current',
        'student_unknown' => 'student_no', 'binding_none' => 'student_no', 'binding_why_required' => 'why', 'binding_same' => 'uname',
        'account_unknown' => 'uname', 'account_required' => 'uname', 'account_bound' => 'uname',
        'simulate_missing' => 'uname', 'simulate_self' => 'uname', 'simulate_admin' => 'uname',
        'term_invalid' => 'year', 'term_exists' => 'year', 'settings_invalid' => 'pass', 'weight_total' => 'weight[]',
        'notice_ratio' => 'daily', 'school_invalid' => 'school', 'level_used' => 'level',
        'file_missing' => 'file', 'file_large' => 'file', 'file_xls' => 'file', 'file_empty' => 'file', 'file_encoding' => 'file',
        'file_invalid' => 'file', 'file_rows' => 'file', 'column_duplicate' => 'file', 'column_missing' => 'file',
        'timetable_format' => 'file', 'timetable_term' => 'file', 'timetable_terms' => 'file', 'timetable_classes' => 'file', 'passport_empty' => 'file', 'homeroom_empty' => 'file', 'teacher_empty' => 'file',
        'no_component_column' => 'file', 'exam_column' => 'file',
    ];
    /** @var array<string,string> 訊息 => 欄位名稱；入口檔只傳回訊息，由此查回欄位。 */
    private static array $fields = [];

    public static function of(string $key, ...$args): self
    {
        $message = Page::l($key, ...$args);
        self::$fields[$message] = self::FIELDS[$key] ?? '';
        return new self($message);
    }

    /** 訊息所指的欄位名稱；無法確定時為空字串。 */
    public static function field(string $message): string
    {
        return str_starts_with($message, Page::l('import_rejected')) ? 'file' : self::$fields[$message] ?? '';
    }
}
