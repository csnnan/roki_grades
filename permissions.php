<?php
/** 各群組的功能權限；只限模組管理者。學校代碼在站台後台。 */
use Xmf\Request;
use XoopsModules\Roki_grades\{Failure, Page, Rights};

require_once __DIR__ . '/header.php';
Page::allow('permissions');
$error = '';
try {
    switch (Page::op()) {
        case 'permission_update':
            Page::check();
            // 表單最後一欄未送達代表被截斷，不可當成取消權限。
            if (Request::getString('complete', '', 'POST') !== '1') { throw Failure::of('form_truncated'); }
            Rights::save(Request::getArray('rights', [], 'POST'));
            Page::go('permissions.php', Page::l('saved'));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::manage('permissions', ['error' => $error, 'features' => Rights::features(), 'groups' => Rights::groups()]);
