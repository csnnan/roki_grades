<?php
/** 補考：段考缺考學生的補考分數（該次段考鎖定後），以及學期補考（以領域為單位，該年級全部鎖定後）。 */
use Xmf\Request;
use XoopsModules\Roki_grades\{Classes, Failure, Gradebook, Page, Periods, Terms};

require_once __DIR__ . '/header.php';
Page::allow('makeup');
$error = '';
$term = $class = null;
$scope = 0;
$exams = [];
$absences = ['rows' => [], 'base' => ''];
try {
    $term = Terms::pick(Page::int('term'));
    if ($term) { $exams = Terms::exams((int)$term['id']); }
    $op = Page::op();
    if ($term && Page::int('class')) { $class = Classes::get((int)$term['id'], Page::int('class')); }
    if ($term && Page::int('exam')) {
        $absences = Gradebook::absences((int)$term['id'], Page::int('exam'));
        $scope = Page::int('exam');
    }
    switch ($op) {
        case 'makeup_update':
            Page::check();
            if (!$class) { throw Failure::of('denied'); }
            $count = Gradebook::saveMakeups($class, Request::getArray('m', [], 'POST'));
            Page::go('makeup.php?term=' . $term['id'] . '&class=' . $class['id'], Page::l('saved_count', $count));
            break;
        case 'absence_update':
            Page::check();
            if (!$scope) { throw Failure::of('denied'); }
            $base = json_decode(Request::getString('base', '', 'POST'), true);
            if (!is_array($base) || Request::getString('complete', '', 'POST') !== '1') { throw Failure::of('form_truncated'); }
            $count = Gradebook::saveAbsences((int)$term['id'], $scope, Request::getArray('a', [], 'POST'), $base);
            Page::go('makeup.php?term=' . $term['id'] . '&exam=' . $scope, Page::l('saved_count', $count));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
// 補考分數已被他人改過時顯示最新資料，不還原舊輸入。
Page::manage('makeup', ['error' => $error, 'fresh' => $error === Page::l('absence_stale'), 'terms' => Terms::all(), 'term' => $term, 'class' => $class, 'exams' => $exams, 'scope' => $scope, 'absences' => $absences,
    'classes' => $term && !$scope ? Classes::get_all((int)$term['id']) : [], 'closed' => $class && Periods::closed($term, (int)$class['grade']),
    'rows' => $class && !$scope ? Gradebook::makeups($class, $term) : []]);
