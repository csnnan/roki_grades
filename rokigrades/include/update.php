<?php
require_once dirname(__DIR__) . '/preloads/autoloader.php';

/** 補齊 1.3.0 起各版新增的資料表與欄位，並轉換鎖定與公布狀態（1.8.0）；既有成績不變。可重複執行。 */
function xoops_module_update_rokigrades($module, $previousVersion = null)
{
    try {
        \XoopsModules\Rokigrades\Schema::upgrade();
    } catch (\RuntimeException $error) {
        $module->setErrors(_MI_ROKIGRADES_UPGRADE_FAILED);
        return false;
    }
    return true;
}
