<?php
require_once dirname(__DIR__) . '/preloads/autoloader.php';

/** 安裝前檢查相依；重新安裝時沿用先前保留的資料表（舊版則補齊），只有首次安裝才執行 SQL。 */
function xoops_module_pre_install_roki_grades($module)
{
    global $xoopsDB;
    if (!is_file(XOOPS_ROOT_PATH . '/modules/tadtools/sweet-alert/sweet-alert.js')) {
        $module->setErrors(_MI_ROKIGRADES_NEED_TADTOOLS);
        return false;
    }
    if (!extension_loaded('zip')) {
        $module->setErrors(_MI_ROKIGRADES_NEED_ZIP);
        return false;
    }
    $added = array_map(static fn($name) => 'roki_grades_' . $name, \XoopsModules\Roki_grades\Schema::ADDED);
    $base = array_diff($module->getInfo('tables'), $added);
    $missing = 0;
    foreach ($base as $table) {
        $result = $xoopsDB->query('SHOW TABLES LIKE ' . $xoopsDB->quote(addcslashes($xoopsDB->prefix($table), '_%')));
        if (!$xoopsDB->isResultSet($result)) { return false; }
        if (!$xoopsDB->fetchRow($result)) { $missing++; }
    }
    if ($missing === 0) {
        $module->setInfo('sqlfile', []);
        return xoops_module_update_tables_roki_grades($module);
    }
    if ($missing !== count($base)) {
        $module->setErrors(_MI_ROKIGRADES_PARTIAL_TABLES);
        return false;
    }
    return true;
}

function xoops_module_update_tables_roki_grades($module)
{
    try {
        \XoopsModules\Roki_grades\Schema::upgrade();
        return true;
    } catch (\RuntimeException $error) {
        $module->setErrors(_MI_ROKIGRADES_UPGRADE_FAILED);
        return false;
    }
}
