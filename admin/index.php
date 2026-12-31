<?php
/** 站台後台：指定管理者、學校代碼、學制、各年級科目名稱與教育局科目代號。只限模組管理者；其他管理功能都在前台。 */
use Xmf\Request;
use XoopsModules\Roki_grades\{Access, Catalog, Failure, Managers, Page, Rights, Sheet, Simulation, Subjects, Terms, Upload};

// cp_header.php 會核對模組管理權。
require_once dirname(__DIR__, 3) . '/include/cp_header.php';
require_once dirname(__DIR__) . '/preloads/autoloader.php';
xoops_loadLanguage('main', 'roki_grades');
Simulation::verify();
Page::allow('permissions');
// 模擬指定的管理者時也不能使用這一頁。
if (!Access::owns(Access::user())) { Page::go('index.php', Page::l('denied')); }
Page::alive(XOOPS_URL . '/user.php', Access::actor() . Simulation::key());
$error = '';
$term = null;
try {
    $term = Terms::pick(Page::int('term'));
    $id = (int)($term['id'] ?? 0);
    $back = 'admin/index.php?term=' . $id;
    switch (Page::op()) {
        case 'school_update':
            Page::check();
            Rights::saveSchool(Page::text('school', 10));
            Page::go($back, Page::l('saved'));
            break;
        case 'manager_store':
            Page::check();
            Managers::add(Page::text('uname', 2000));
            Page::go($back, Page::l('saved'));
            break;
        case 'manager_destroy':
            Page::check();
            Managers::remove(Page::int('manager', 'POST'));
            Page::go($back, Page::l('saved'));
            break;
        case 'level_update':
            Page::check();
            Subjects::saveLevel($id, Page::text('level', 10));
            Page::go($back, Page::l('saved'));
            break;
        case 'subject_update':
            Page::check();
            // 表單最後一欄未送達代表被截斷，不可當成清空。
            if (Request::getString('complete', '', 'POST') !== '1') { throw Failure::of('form_truncated'); }
            Upload::save($id, Request::getArray('title', [], 'POST'), Request::getArray('code', [], 'POST'));
            Page::go($back, Page::l('saved'));
            break;
        case 'catalog_import':
            Page::check();
            if (!$term) { throw Failure::of('term_missing'); }
            Page::go($back, Page::l('catalog_done', ...Catalog::import($id, Sheet::upload('file'))));
            break;
        case 'catalog_export':
            if (!$term) { throw Failure::of('term_missing'); }
            Catalog::download($term);
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::backend('settings', ['error' => $error, 'school' => Rights::school(), 'managers' => Managers::get_all(), 'owners' => Managers::owners(), 'terms' => Terms::all(), 'term' => $term]
    + ($term ? ['levels' => Subjects::levels($term), 'grades' => Upload::form($term), 'catalog' => Catalog::get_all($term), 'columns' => Catalog::columns(), 'gaps' => Upload::gaps($term)] : []));
