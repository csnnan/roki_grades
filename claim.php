<?php
/** 學生或家長以綁定碼連結目前登入帳號。 */
use XoopsModules\Roki_grades\{Codes, Failure, Page};

require_once __DIR__ . '/header.php';
$error = '';
try {
    switch (Page::op()) {
        case 'claim_store':
            Page::check();
            Page::go('index.php', Page::l('claim_done', Codes::claim(Page::text('code', 30), Page::text('relation', 20))));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::show('claim', ['error' => $error]);
