<?php
/**
 * 家長頁共同入口。本目錄沒有 xoops_version.php，核心不會檢查模組存取權，訪客因此只進得來這裡；
 * 身分一律由 ParentSession 判斷，不得使用 $xoopsUser。
 */
require_once dirname(__DIR__, 3) . '/mainfile.php';
require_once dirname(__DIR__) . '/preloads/autoloader.php';
xoops_loadLanguage('main', 'roki_grades');
$xoopsModule = xoops_getHandler('module')->getByDirname('roki_grades');
if (!is_object($xoopsModule) || !$xoopsModule->getVar('isactive')) { redirect_header(XOOPS_URL, 2, _MD_ROKIGRADES_DENIED); exit; }
