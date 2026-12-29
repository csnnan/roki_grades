<?php
/** 解除安裝不刪除成績資料表；需要清除時由管理者備份後自行處理。 */
function xoops_module_pre_uninstall_rokigrades($module)
{
    $module->setInfo('tables', []);
    return true;
}
