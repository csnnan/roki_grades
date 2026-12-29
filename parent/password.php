<?php
/** 家長更改密碼；使用一次性密碼登入後必經此頁。 */
use XoopsModules\Roki_grades\{Failure, Page, Parents, ParentSession};

require_once __DIR__ . '/header.php';
$parent = ParentSession::required(true);
$error = '';
try {
    switch (Page::op()) {
        case 'password_update':
            Page::check();
            Parents::change_password($parent, Page::secret('current'), Page::secret('password'), Page::secret('again'));
            Page::go('parent/index.php', Page::l('parent_password_done'));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::show('parent_password', ['error' => $error, 'account' => $parent['account'], 'forced' => (int)$parent['must_change']]);
