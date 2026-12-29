<?php
/** 家長登入、登出與子女列表。 */
use XoopsModules\Roki_grades\{Failure, Page, Parents, ParentSession};

require_once __DIR__ . '/header.php';
$error = $account = '';
try {
    switch (Page::op()) {
        case 'login_store':
            Page::check();
            $account = Page::text('account', 30);
            Parents::login($account, Page::secret('password'));
            Page::go('parent/index.php', Page::l('parent_logged_in'));
            break;
        case 'logout_store':
            Page::check();
            ParentSession::stop();
            Page::go('parent/index.php', Page::l('parent_logged_out'));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
if (!ParentSession::parent()) { Page::show('parent_login', ['error' => $error, 'account' => $account]); }
$parent = ParentSession::required();
Page::show('parent_home', ['error' => $error, 'account' => $parent['account'], 'students' => Parents::family((int)$parent['id'])]);
