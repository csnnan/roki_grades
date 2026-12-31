<?php
namespace XoopsModules\Roki_grades;

/** 舊版資料表升級到目前版本。可重複執行；只新增欄位、索引、資料表與預設設定，不改動既有成績。 */
final class Schema
{
    /** 1.3.0 起陸續新增的資料表；舊資料庫缺少時由升級程式建立。 */
    public const ADDED = ['pending', 'parents', 'parent_students', 'parent_sessions', 'parent_attempts', 'term_subjects', 'periods', 'teachers'];
    private const COLUMNS = [
        ['students', 'auto_bind', 'tinyint unsigned NOT NULL DEFAULT 1'],
        ['students', 'openid', 'varchar(20) NULL DEFAULT NULL UNIQUE'],
        ['audit', 'parent_id', 'int unsigned NOT NULL DEFAULT 0'],
        ['terms', 'level', "varchar(10) NOT NULL DEFAULT 'junior'"],
        ['terms', 'rank_homeroom', "varchar(5) NOT NULL DEFAULT 'own'"],
        ['terms', 'rank_family', "varchar(30) NOT NULL DEFAULT 'band'"],
        ['terms', 'rank_absent', 'tinyint unsigned NOT NULL DEFAULT 0'],
        ['terms', 'rank_makeup', 'tinyint unsigned NOT NULL DEFAULT 0'],
        ['terms', 'notice', 'text NULL'],
        ['classes', 'homeroom_name', "varchar(60) NOT NULL DEFAULT ''"],
        ['courses', 'teacher_name', "varchar(60) NOT NULL DEFAULT ''"],
        ['courses', 'city_weight', 'decimal(4,2) NULL'],
        ['students', 'name_key', "char(64) NOT NULL DEFAULT ''"],
        ['teachers', 'name_key', "char(64) NOT NULL DEFAULT ''"],
        ['classes', 'homeroom_key', "char(64) NOT NULL DEFAULT ''"],
        ['courses', 'teacher_key', "char(64) NOT NULL DEFAULT ''"],
        ['scores', 'part', 'tinyint unsigned NOT NULL DEFAULT 0'],
    ];

    public static function exists(string $table): bool
    {
        global $xoopsDB;
        return Db::row('SHOW TABLES LIKE ?', addcslashes($xoopsDB->prefix('roki_grades_' . $table), '_%\\')) !== null;
    }

    public static function upgrade(): void
    {
        $sql = (string)file_get_contents(dirname(__DIR__) . '/sql/mysql.sql');
        $periods = !self::exists('periods');
        foreach (self::ADDED as $table) {
            if (self::exists($table)) { continue; }
            if (!preg_match('/^CREATE TABLE roki_grades_' . $table . ' (\(.*?\) ENGINE=[^;]+);/ms', $sql, $match)) { throw new \LogicException('Missing table definition'); }
            Db::exec('CREATE TABLE {' . $table . '} ' . $match[1]);
        }
        // 1.6.0 起七、八年級的合併科目由「綜合活動」改稱「綜合」；只在首次升級時改名，之後的自訂不動。
        $rename = !Db::row('SHOW COLUMNS FROM {terms} LIKE ?', 'notice');
        foreach (self::COLUMNS as [$table, $column, $type]) {
            if (!Db::row('SHOW COLUMNS FROM {' . $table . '} LIKE ?', $column)) { Db::exec('ALTER TABLE {' . $table . '} ADD ' . $column . ' ' . $type); }
        }
        // 考科的定期評量有筆試（part 0，沿用原有成績）與多元（part 1）兩格。
        if (!Db::row('SHOW INDEX FROM {scores} WHERE Key_name=? AND Column_name=?', 'cell', 'part')) {
            Db::exec('ALTER TABLE {scores} DROP KEY cell, ADD UNIQUE KEY cell (component_id,subject_id,student_id,part)');
        }
        if (!Db::row('SHOW INDEX FROM {enrollments} WHERE Key_name=?', 'student')) { Db::exec('ALTER TABLE {enrollments} ADD KEY student (student_id)'); }
        // 升級流程不一定載入前台語言檔，而考科與評量類型的預設值要靠其中的科目名稱判斷。
        xoops_loadLanguage('main', 'roki_grades');
        if (!Db::row('SHOW COLUMNS FROM {components} LIKE ?', 'is_exam')) {
            Db::exec('ALTER TABLE {components} ADD is_exam tinyint unsigned NOT NULL DEFAULT 0');
            foreach (explode('|', Page::l('names_component')) as $word) { Db::exec('UPDATE {components} SET is_exam=1 WHERE name LIKE ?', '%' . $word . '%'); }
        }
        // 1.8.0 起鎖定與公布以段次為單位；只在首次升級時轉換，失敗就移除資料表，下次更新再轉換。
        if ($periods) {
            try { Periods::migrate(); } catch (\Throwable $error) { Db::exec('DROP TABLE {periods}'); throw $error; }
        }
        Subjects::seed();
        if ($rename) {
            [$new, $old] = [Page::l('category_general'), Page::l('category_general_old')];
            Db::exec('UPDATE {term_subjects} x JOIN {subjects} s ON s.id=x.subject_id SET x.title=? WHERE s.name=? AND x.title=? AND x.grade IN (7,8)', $new, $old, '');
            Db::exec('UPDATE {term_subjects} SET merge_name=? WHERE merge_name=? AND grade IN (7,8)', $new, $old);
        }
    }
}
