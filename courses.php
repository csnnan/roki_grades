<?php
/** 課程、領域節數與任課教師。 */
use XoopsModules\Roki_grades\{Courses, Failure, Page, Setup, Sheet, Terms};

require_once __DIR__ . '/header.php';
Page::allow('courses');
$error = '';
$term = null;
try {
    $term = Terms::pick(Page::int('term'));
    $op = Page::op();
    $back = 'courses.php?term=' . ($term['id'] ?? 0);
    switch ($op) {
        case 'course_template':
            Sheet::download(Page::l('courses_template'), Setup::coursesTemplate());
            break;
        case 'course_import':
            Page::check();
            if (!$term) { throw Failure::of('term_missing'); }
            Page::go($back, Page::l('import_done', Setup::courses((int)$term['id'], Sheet::upload('file'))));
            break;
        case 'course_destroy':
            Page::check();
            if (!$term) { throw Failure::of('term_missing'); }
            Courses::destroy((int)$term['id'], Page::int('course', 'POST'));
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
Page::manage('courses', ['error' => $error, 'terms' => Terms::all(), 'term' => $term, 'courses' => $term ? Courses::get_all((int)$term['id']) : []]);
