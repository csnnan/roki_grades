<?php
/** 身分模擬：選擇對象、開始與結束。資格看登入者本人，不看目前模擬的身分。 */
use XoopsModules\Roki_grades\{Classes, Failure, Page, Simulation, Terms};

require_once __DIR__ . '/header.php';
Page::simulator();
$error = '';
$term = $class = null;
try {
    $term = Terms::pick(Page::int('term'));
    if ($term && Page::int('class')) { $class = Classes::get((int)$term['id'], Page::int('class')); }
    switch (Page::op()) {
        case 'simulate_account':
            Page::check();
            $uid = Page::account(Page::text('uname', 60));
            if ($uid === 0) { throw Failure::of('simulate_missing'); }
            Page::go('index.php', Page::l('simulate_started', Simulation::start('account', $uid)));
            break;
        case 'simulate_start':
            Page::check();
            Page::go('index.php', Page::l('simulate_started', Simulation::start(Page::text('kind', 10), Page::int('id', 'POST'))));
            break;
        case 'simulate_stop':
            Page::check();
            Simulation::stop();
            Page::go('simulate.php', Page::l('simulate_stopped'));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::manage('simulate', ['error' => $error, 'terms' => Terms::all(), 'term' => $term, 'class' => $class, 'classes' => $term ? Classes::get_all((int)$term['id']) : [],
    'accounts' => $term ? Simulation::accounts((int)$term['id']) : [], 'students' => $class ? Classes::students((int)$class['id']) : []]);
