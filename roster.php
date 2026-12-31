<?php
/** 名冊匯入、導師指派、綁定碼與家長帳號管理。 */
use XoopsModules\Roki_grades\{Classes, Codes, Failure, Mask, Page, Parents, Periods, Setup, Sheet, Terms};

require_once __DIR__ . '/header.php';
Page::allow('roster');
$error = '';
$term = $class = $done = null;
try {
    $term = Terms::pick(Page::int('term'));
    $op = Page::op();
    if ($term && Page::int('class')) { $class = Classes::get((int)$term['id'], Page::int('class')); }
    $back = 'roster.php?term=' . ($term['id'] ?? 0) . ($class ? '&class=' . $class['id'] : '');
    $student = Page::int('student', 'POST');
    switch ($op) {
        case 'roster_template':
            Sheet::download(Page::l('roster_template'), Setup::rosterTemplate());
            break;
        case 'roster_import':
            Page::check();
            if (!$term) { throw Failure::of('term_missing'); }
            Mask::choose('students');
            $done = Page::report($back, Setup::roster((int)$term['id'], Sheet::upload('file')));
            break;
        case 'passport_import':
            Page::check();
            if (!$term) { throw Failure::of('term_missing'); }
            Mask::choose('students');
            $done = Page::report($back, Setup::passport((int)$term['id'], Sheet::uploadAll('file')));
            break;
        case 'homeroom_update':
            Page::check();
            Classes::set_homeroom(Classes::required($class), Page::text('uname', 60));
            Page::go($back, Page::l('saved'));
            break;
        case 'code_student':
        case 'code_guardian':
            Page::check();
            // 明碼只在這次回應出現，不經轉址、不寫入紀錄。
            Page::printable('slips', Codes::issue(Classes::required($class), substr($op, 5)) + ['site' => XOOPS_URL, 'claim' => Page::url('claim.php'), 'register' => Page::url('parent/register.php')]);
            break;
        case 'student_toggle':
            Page::check();
            Classes::toggle(Classes::required($class), $student);
            Page::go($back, Page::l('saved'));
            break;
        case 'parent_reset':
            Page::check();
            // 一次性密碼只在這次回應出現，不經轉址、不寫入紀錄。
            Page::printable('parent_slip', Parents::reset(Classes::required($class), $student, Page::int('parent', 'POST')));
            break;
        case 'parent_toggle':
            Page::check();
            Parents::toggle(Classes::required($class), $student, Page::int('parent', 'POST'));
            Page::go($back, Page::l('saved'));
            break;
        case 'parent_unlink':
            Page::check();
            Parents::unlink(Classes::required($class), $student, Page::int('parent', 'POST'));
            Page::go($back, Page::l('saved'));
            break;
        case 'guardian_destroy':
            Page::check();
            Classes::unbind_guardian(Classes::required($class), $student, Page::int('guardian', 'POST'));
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
$classes = $term ? Classes::get_all((int)$term['id']) : [];
if ($class) { $class = array_column($classes, null, 'id')[$class['id']]; }
Page::manage('roster', ['error' => $error, 'terms' => Terms::all(), 'term' => $term, 'classes' => $classes, 'class' => $class, 'done' => $done, 'mask' => Mask::on('students'), 'locked' => $term && !$class ? Periods::alerts($term) : [],
    'students' => $class ? Classes::students((int)$class['id']) : []]);
