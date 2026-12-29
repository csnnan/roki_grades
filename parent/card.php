<?php
/** 家長查看子女已公布的成績單。 */
use XoopsModules\Roki_grades\{Failure, Gradebook, Page, Parents, ParentSession, Ranking, Terms};
use Xmf\Request;

require_once __DIR__ . '/header.php';
$parent = ParentSession::required();
try {
    $student = Parents::student((int)$parent['id'], Page::int('student'));
    $term = Terms::get(Page::int('term'));
    $card = Gradebook::familyCard($student, $term);
    switch (Page::op()) {
        case 'card_print':
            Page::printable('print', ['cards' => [$card]]);
            break;
        case 'sheet_print':
            Page::printable('sheets', ['sheets' => [Ranking::pick($card['sheets'], Page::int('scope'), Request::getCmd('kind', '', 'GET'))]]);
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    Page::go('parent/index.php', $e->getMessage());
}
Page::show('card', ['card' => $card, 'student' => $student, 'term' => (int)$term['id'], 'dir' => 'parent/']);
