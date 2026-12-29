<?php
/** 成績通知單：選擇範圍列印，以及校名、說明文字、比例與更正截止日；以及上傳教育局用的 CSV。 */
use Xmf\Request;
use XoopsModules\Roki_grades\{Access, Failure, Notice, Page, Terms, Upload};

require_once __DIR__ . '/header.php';
Page::allow('notices');
$error = '';
$term = null;
try {
    $term = Terms::pick(Page::int('term'));
    $op = Page::op();
    switch ($op) {
        case 'notice_update':
            Page::check();
            if (!$term) { throw Failure::of('term_missing'); }
            $notes = [];
            foreach (Notice::limits() as $key => $length) { $notes[$key] = Page::text($key, $length); }
            Notice::save((int)$term['id'], Page::text('school', 40), Page::text('daily', 5), $notes, Request::getArray('due', [], 'POST'));
            Page::go('notices.php?term=' . $term['id'], Page::l('saved'));
            break;
        case 'upload_export':
            Upload::download(Access::notice((int)($term['id'] ?? 0), Request::getCmd('class', '', 'GET')), Page::int('scope'), Page::int('blank') === 1);
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::manage('notices', ['error' => $error, 'terms' => Terms::all(), 'term' => $term] + ($term ? Notice::form($term) + ['gaps' => Upload::gaps($term)] : []));
