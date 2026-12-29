<?php
/** 以家長綁定碼開通家長帳號。 */
use XoopsModules\Roki_grades\{Failure, Page, Parents, ParentSession};

require_once __DIR__ . '/header.php';
$error = '';
$input = ['code' => '', 'relation' => '', 'account' => ''];
try {
    switch (Page::op()) {
        case 'parent_store':
            Page::check();
            $input = ['code' => Page::text('code', 30), 'relation' => Page::text('relation', 20), 'account' => Page::text('account', 30)];
            Page::go('parent/index.php', Page::l('claim_done',
                Parents::register($input['code'], $input['relation'], $input['account'], Page::secret('password'), Page::secret('again'))));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::show('parent_register', ['error' => $error, 'input' => $input, 'signed_in' => ParentSession::parent() !== null]);
