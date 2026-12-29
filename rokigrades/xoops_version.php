<?php
if (!defined('XOOPS_ROOT_PATH')) { exit; }
$modversion = [
    'name' => _MI_ROKIGRADES_NAME, 'version' => '1.9.0', 'description' => _MI_ROKIGRADES_DESC,
    'author' => 'Roki', 'credits' => 'Roki', 'license' => 'GPL-2.0-or-later', 'official' => 0,
    'dirname' => 'rokigrades', 'image' => 'assets/module.svg', 'hasMain' => 1, 'hasAdmin' => 1, 'system_menu' => 1,
    'adminindex' => 'admin/index.php', 'adminmenu' => 'admin/menu.php',
    'min_php' => '8.3', 'min_xoops' => '2.7.0',
    'onInstall' => 'include/install.php', 'onUninstall' => 'include/uninstall.php', 'onUpdate' => 'include/update.php',
];
$modversion['sqlfile']['mysql'] = 'sql/mysql.sql';
$modversion['tables'] = ['rokigrades_terms', 'rokigrades_components', 'rokigrades_classes', 'rokigrades_students',
    'rokigrades_enrollments', 'rokigrades_subjects', 'rokigrades_courses', 'rokigrades_scores', 'rokigrades_makeups',
    'rokigrades_guardians', 'rokigrades_codes', 'rokigrades_attempts', 'rokigrades_audit',
    'rokigrades_pending', 'rokigrades_parents', 'rokigrades_parent_students', 'rokigrades_parent_sessions', 'rokigrades_parent_attempts',
    'rokigrades_term_subjects', 'rokigrades_periods'];
$modversion['templates'] = [];
foreach (['rokigrades_index', 'rokigrades_print', 'rokigrades_sheets', 'rokigrades_notice_exam', 'rokigrades_notice_city', 'rokigrades_slips', 'rokigrades_parent_slip',
    'op_rokigrades_home', 'op_rokigrades_course', 'op_rokigrades_homeroom', 'op_rokigrades_card', 'op_rokigrades_claim',
    'op_rokigrades_parent_login', 'op_rokigrades_parent_home', 'op_rokigrades_parent_register', 'op_rokigrades_parent_claim', 'op_rokigrades_parent_password',
    'op_rokigrades_manage_terms', 'op_rokigrades_manage_roster', 'op_rokigrades_manage_courses', 'op_rokigrades_manage_subjects', 'op_rokigrades_manage_makeup', 'op_rokigrades_manage_notices', 'op_rokigrades_manage_bindings', 'op_rokigrades_manage_permissions', 'op_rokigrades_manage_audit', 'op_rokigrades_manage_simulate', 'op_rokigrades_admin_settings',
    'sub_rokigrades_term', 'sub_rokigrades_filter', 'sub_rokigrades_card', 'sub_rokigrades_sheet', 'sub_rokigrades_simulating'] as $name) {
    $modversion['templates'][] = ['file' => $name . '.tpl', 'description' => $name];
}
$modversion['sub'] = [['name' => _MI_ROKIGRADES_CLAIM, 'url' => 'claim.php']];
// 自動綁定只處理此學校代碼的學生；空白代表不啟用。
$modversion['config'] = [['name' => 'school_code', 'title' => '_MI_ROKIGRADES_SCHOOL_CODE', 'description' => '_MI_ROKIGRADES_SCHOOL_CODE_DESC',
    'formtype' => 'textbox', 'valuetype' => 'text', 'default' => '']];
