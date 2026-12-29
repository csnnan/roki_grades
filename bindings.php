<?php
/** 學生帳號綁定管理：待處理名單、綁定、更換與解除。限管理者與指定群組。 */
use XoopsModules\Roki_grades\{Bindings, Classes, Failure, Page, Terms};

require_once __DIR__ . '/header.php';
Page::allow('bind');
$error = '';
$class = null;
$input = [];
try {
    $term = Terms::pick(0);
    if ($term && Page::int('class')) { $class = Classes::get((int)$term['id'], Page::int('class')); }
    $back = 'bindings.php' . ($class ? '?class=' . $class['id'] : '');
    $op = Page::op();
    if ($op !== '') { $input = ['student_no' => Page::text('student_no', 30), 'uname' => Page::text('uname', 60), 'why' => Page::text('why', 100)]; }
    switch ($op) {
        case 'binding_update':
            Page::check();
            Page::go($back, Page::l('binding_done', Bindings::update($input['student_no'], $input['uname'], $input['why'])));
            break;
        case 'binding_destroy':
            Page::check();
            Page::go($back, Page::l('binding_removed', Bindings::destroy($input['student_no'], $input['why'])));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::manage('bindings', ['error' => $error, 'input' => $input, 'term' => $term ?? null, 'class' => $class, 'pending' => Bindings::pending(),
    'classes' => empty($term) ? [] : Classes::get_all((int)$term['id']), 'students' => $class ? Bindings::students((int)$class['id']) : []]);
