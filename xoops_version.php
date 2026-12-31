<?php
if (!defined('XOOPS_ROOT_PATH')) { exit; }
$modversion = [
    'name' => _MI_ROKIGRADES_NAME, 'version' => '1.10.4', 'description' => _MI_ROKIGRADES_DESC,
    'author' => 'Roki', 'credits' => 'Roki', 'license' => 'GPL-2.0-or-later', 'official' => 0,
    'dirname' => 'roki_grades', 'image' => 'assets/module.svg', 'hasMain' => 1, 'hasAdmin' => 1, 'system_menu' => 1,
    'adminindex' => 'admin/index.php', 'adminmenu' => 'admin/menu.php',
    'min_php' => '8.3', 'min_xoops' => '2.7.0',
    'onInstall' => 'include/install.php', 'onUninstall' => 'include/uninstall.php', 'onUpdate' => 'include/update.php',
];
$modversion['sqlfile']['mysql'] = 'sql/mysql.sql';
$modversion['tables'] = ['roki_grades_terms', 'roki_grades_components', 'roki_grades_classes', 'roki_grades_students',
    'roki_grades_enrollments', 'roki_grades_subjects', 'roki_grades_courses', 'roki_grades_scores', 'roki_grades_makeups',
    'roki_grades_guardians', 'roki_grades_codes', 'roki_grades_attempts', 'roki_grades_audit',
    'roki_grades_pending', 'roki_grades_parents', 'roki_grades_parent_students', 'roki_grades_parent_sessions', 'roki_grades_parent_attempts',
    'roki_grades_term_subjects', 'roki_grades_periods', 'roki_grades_teachers'];
$modversion['templates'] = [];
foreach (['roki_grades_index', 'roki_grades_print', 'roki_grades_sheets', 'roki_grades_notice_exam', 'roki_grades_notice_city', 'roki_grades_slips', 'roki_grades_parent_slip',
    'op_roki_grades_home', 'op_roki_grades_course', 'op_roki_grades_homeroom', 'op_roki_grades_card', 'op_roki_grades_claim',
    'op_roki_grades_parent_login', 'op_roki_grades_parent_home', 'op_roki_grades_parent_register', 'op_roki_grades_parent_claim', 'op_roki_grades_parent_password',
    'op_roki_grades_manage_terms', 'op_roki_grades_manage_roster', 'op_roki_grades_manage_courses', 'op_roki_grades_manage_subjects', 'op_roki_grades_manage_makeup', 'op_roki_grades_manage_notices', 'op_roki_grades_manage_bindings', 'op_roki_grades_manage_permissions', 'op_roki_grades_manage_audit', 'op_roki_grades_manage_simulate', 'op_roki_grades_admin_settings',
    'sub_roki_grades_term', 'sub_roki_grades_manage_timetable', 'sub_roki_grades_manage_mask', 'sub_roki_grades_filter', 'sub_roki_grades_card', 'sub_roki_grades_sheet', 'sub_roki_grades_simulating'] as $name) {
    $modversion['templates'][] = ['file' => $name . '.tpl', 'description' => $name];
}
$modversion['sub'] = [['name' => _MI_ROKIGRADES_CLAIM, 'url' => 'claim.php']];
// 自動綁定只處理此學校代碼的學生；空白代表不啟用。
$modversion['config'] = [['name' => 'school_code', 'title' => '_MI_ROKIGRADES_SCHOOL_CODE', 'description' => '_MI_ROKIGRADES_SCHOOL_CODE_DESC',
    'formtype' => 'textbox', 'valuetype' => 'text', 'default' => ''],
    ['name' => 'mask_students', 'title' => '_MI_ROKIGRADES_MASK_STUDENTS', 'description' => '_MI_ROKIGRADES_MASK_DESC', 'formtype' => 'yesno', 'valuetype' => 'int', 'default' => 1],
    ['name' => 'mask_teachers', 'title' => '_MI_ROKIGRADES_MASK_TEACHERS', 'description' => '_MI_ROKIGRADES_MASK_DESC', 'formtype' => 'yesno', 'valuetype' => 'int', 'default' => 1]];
