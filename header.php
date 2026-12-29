<?php
// 前台共同入口；所有身分由 XOOPS 目前 Session 提供。
require_once dirname(__DIR__, 2) . '/mainfile.php';
require_once __DIR__ . '/preloads/autoloader.php';
xoops_loadLanguage('main', 'roki_grades');
\XoopsModules\Roki_grades\Page::requireLogin();
\XoopsModules\Roki_grades\Simulation::verify();
