<?php
/** 列印成績通知單：有「成績通知單」或「各班成績」權限者可印全年級，導師只能印自己班。 */
use Xmf\Request;
use XoopsModules\Roki_grades\{Access, Failure, Notice, Page};

require_once __DIR__ . '/header.php';
try {
    switch (Page::op()) {
        case 'notice_print':
            $target = Access::notice(Page::int('term'), Request::getCmd('class', '', 'GET'));
            $kind = Request::getCmd('kind', '', 'GET');
            Page::printable('notice_' . ($kind === 'exam' ? 'exam' : 'city'), Notice::build($target['term'], $target['grade'], $target['class'], Page::int('seat'), Page::int('scope'), $kind));
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    Page::go('index.php', $e->getMessage());
}
