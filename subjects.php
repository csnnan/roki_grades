<?php
/** 各年級的考科與兩種加權，以及名次設定。科目名稱與學制在站台後台。 */
use Xmf\Request;
use XoopsModules\Roki_grades\{Failure, Page, Subjects, Terms};

require_once __DIR__ . '/header.php';
Page::allow('subjects');
$error = '';
$term = null;
$grade = Page::int('grade');
try {
    $term = Terms::pick(Page::int('term'));
    $op = Page::op();
    $id = (int)($term['id'] ?? 0);
    $back = 'subjects.php?term=' . $id . '&grade=' . $grade;
    switch ($op) {
        case 'rule_update':
            Page::check();
            Subjects::save($id, $grade, ['exam' => Request::getArray('exam', [], 'POST'),
                'written' => Request::getArray('written', [], 'POST'), 'diverse' => Request::getArray('diverse', [], 'POST'), 'merge' => Request::getArray('merge', [], 'POST'),
                'exam_weight' => Request::getArray('exam_weight', [], 'POST'), 'city_weight' => Request::getArray('city_weight', [], 'POST'),
                'special' => Request::getArray('special', [], 'POST'), 'add_class' => Page::text('add_class', 10), 'add_subject' => Page::text('add_subject', 10), 'add_weight' => Page::text('add_weight', 5)]);
            Page::go($back, Page::l('saved'));
            break;
        case 'display_update':
            Page::check();
            Subjects::saveDisplay($id, Page::text('homeroom', 10), Request::getArray('family', [], 'POST'), Page::int('absent', 'POST') === 1, Page::int('makeup', 'POST') === 1);
            Page::go($back, Page::l('saved'));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::manage('subjects', ['error' => $error, 'terms' => Terms::all(), 'term' => $term] + ($term ? Subjects::form($term, $grade) : []));
