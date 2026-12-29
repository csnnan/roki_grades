<?php
defined('XOOPS_ROOT_PATH') || exit('Restricted access');
require_once __DIR__ . '/autoloader.php';

/** 掛在核心轉址事件；tad_login 登入成功後會經過這裡。 */
class Roki_gradesCorePreload extends XoopsPreloadItem
{
    public static function eventCoreIncludeFunctionsRedirectheaderStart($args)
    {
        // 自動綁定失敗不可影響網站登入；紀錄不含個人資料。
        try {
            \XoopsModules\Roki_grades\Openid::capture();
        } catch (\Throwable $error) {
            error_log('roki_grades openid bind: ' . get_class($error) . ' line ' . $error->getLine());
        }
    }
}
