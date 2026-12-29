<?php
/** 登入中的家長加入另一位子女。 */
use XoopsModules\Roki_grades\{Failure, Page, Parents, ParentSession};

require_once __DIR__ . '/header.php';
$parent = ParentSession::required();
$error = '';
try {
    switch (Page::op()) {
        case 'claim_store':
            Page::check();
            Page::go('parent/index.php', Page::l('claim_done', Parents::claim((int)$parent['id'], Page::text('code', 30), Page::text('relation', 20))));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::show('parent_claim', ['error' => $error]);
