<?php
/** 學期、配分，以及各段次的鎖定、公布與開放時間。 */
use Xmf\Request;
use XoopsModules\Roki_grades\{Failure, Page, Periods, Terms};

require_once __DIR__ . '/header.php';
Page::allow('terms');
$error = '';
$term = null;
try {
    $term = Terms::pick(Page::int('term'));
    $op = Page::op();
    $id = (int)($term['id'] ?? 0);
    switch ($op) {
        case 'term_store':
            Page::check();
            $id = Terms::create(Page::int('year', 'POST'), Page::int('semester', 'POST'));
            Page::go('terms.php?term=' . $id, Page::l('saved'));
            break;
        case 'term_update':
            Page::check();
            Terms::saveSettings($id, Page::text('pass', 6), Page::int('decimals', 'POST'), Terms::items(
                Request::getArray('cid', [], 'POST'), Request::getArray('name', [], 'POST'), Request::getArray('weight', [], 'POST'), Request::getArray('kind', [], 'POST')));
            Page::go('terms.php?term=' . $id, Page::l('saved'));
            break;
        case 'term_current':
            Page::check();
            Terms::set_current($id);
            Page::go('terms.php?term=' . $id, Page::l('saved'));
            break;
        case 'period_lock':
        case 'period_unlock':
        case 'period_publish':
        case 'period_hide':
        case 'period_store':
        case 'period_destroy':
            Page::check();
            Periods::act($id, $op, Page::int('no', 'POST'), Page::int('grade', 'POST'));
            Page::go('terms.php?term=' . $id, Page::l('saved'));
            break;
        case 'period_update':
            Page::check();
            // 表單最後一欄未送達代表被截斷，不可當成清空。
            if (Request::getString('complete', '', 'POST') !== '1') { throw Failure::of('form_truncated'); }
            Periods::schedule($id, ['entry_from' => Request::getArray('entry_from', [], 'POST'), 'entry_to' => Request::getArray('entry_to', [], 'POST'),
                'view_from' => Request::getArray('view_from', [], 'POST'), 'view_to' => Request::getArray('view_to', [], 'POST')]);
            Page::go('terms.php?term=' . $id, Page::l('saved'));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::manage('terms', ['error' => $error, 'terms' => Terms::all(), 'term' => $term, 'year' => Terms::school_year()]
    + ($term ? ['components' => Terms::components((int)$term['id']), 'board' => Periods::board($term), 'settled' => Periods::settled($term)] + Periods::options($term) : []));
