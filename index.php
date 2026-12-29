<?php
/** 首頁：依目前帳號身分列出可用的子女、課程與導師班。 */
use XoopsModules\Roki_grades\{Access, Bindings, Classes, Courses, Failure, Page, Rights, Terms};

require_once __DIR__ . '/header.php';
$can = Rights::mine();
try {
    switch (Page::op()) {
        case '':
            $term = Terms::pick(Page::int('term'));
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    Page::go('index.php', $e->getMessage());
}
Page::show('home', ['terms' => Terms::all(), 'term' => $term, 'can' => $can, 'menu' => Rights::menu($can, ''), 'students' => Access::family(),
    'pending' => Bindings::reason(Access::uid()),
    'courses' => $term ? Courses::of_teacher((int)$term['id'], Access::uid()) : [],
    'classes' => $term ? Classes::of_homeroom((int)$term['id'], Access::uid()) : [],
    // 其他人的課程與班級只在有權限時才送進頁面，篩選僅在瀏覽器端進行。
    'every' => $term && $can['scores'] ? Courses::get_all((int)$term['id']) : [],
    'all' => $term && $can['classes'] ? Classes::get_all((int)$term['id']) : []]);
