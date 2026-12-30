<?php
/** 課程、領域節數、任課教師與導師匯入。 */
use Xmf\Request;
use XoopsModules\Roki_grades\{Courses, Failure, Page, Setup, Sheet, Terms, Timetable};

require_once __DIR__ . '/header.php';
Page::allow('courses');
$error = '';
$term = $plan = null;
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
        case 'timetable_preview':
            Page::check();
            if (!$term) { throw Failure::of('term_missing'); }
            $plan = Timetable::plan($term, Timetable::parse(Sheet::uploadAll('file')), false);
            break;
        case 'timetable_courses':
            Page::check();
            if (!$term) { throw Failure::of('term_missing'); }
            $found = Timetable::unpack(Request::getString('data', '', 'POST'));
            // 有誤時回到預覽，不必重新上傳。
            $plan = Timetable::plan($term, $found, false);
            if (Request::getString('complete', '', 'POST') !== '1') { throw Failure::of('form_truncated'); }
            Page::go($back, Timetable::saveCourses((int)$term['id'], $found, ['pick' => Request::getArray('pick', [], 'POST'), 'name' => Request::getArray('name', [], 'POST'),
                'domain' => Request::getArray('domain', [], 'POST'), 'uname' => Request::getArray('uname', [], 'POST'), 'accept' => Request::getArray('accept', [], 'POST'),
                'who' => Request::getArray('who', [], 'POST'), 'periods' => Request::getArray('periods', [], 'POST'), 'changes' => Page::int('changes', 'POST') === 1, 'weights' => Page::int('weights', 'POST') === 1, 'homerooms' => Page::int('homerooms', 'POST') === 1]));
            break;
        case 'homeroom_template':
            if (!$term) { throw Failure::of('term_missing'); }
            Sheet::download(Page::l('homeroom_template'), Timetable::homeroomTemplate((int)$term['id']));
            break;
        case 'homeroom_preview':
            Page::check();
            if (!$term) { throw Failure::of('term_missing'); }
            $plan = Timetable::plan($term, Timetable::homeroomFile((int)$term['id'], Sheet::upload('file')), true);
            break;
        case 'timetable_homerooms':
            Page::check();
            if (!$term) { throw Failure::of('term_missing'); }
            $found = Timetable::unpack(Request::getString('data', '', 'POST'));
            // 有誤時回到預覽，不必重新上傳。
            $plan = Timetable::plan($term, $found, true);
            if (Request::getString('complete', '', 'POST') !== '1') { throw Failure::of('form_truncated'); }
            Page::go($back, Timetable::saveHomerooms((int)$term['id'], $found, ['uname' => Request::getArray('uname', [], 'POST'), 'accept' => Request::getArray('accept', [], 'POST')]));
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
Page::manage('courses', ['error' => $error, 'terms' => Terms::all(), 'term' => $term, 'plan' => $plan, 'courses' => $term && !$plan ? Courses::get_all((int)$term['id']) : []]);
