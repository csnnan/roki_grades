<?php
/** 任課教師登錄成績。 */
use Xmf\Request;
use XoopsModules\Roki_grades\{Access, Failure, Gradebook, Page, Sheet};

require_once __DIR__ . '/header.php';
$id = Page::int('id');
$error = '';
$result = null;
// 先讀輸入：頁面逾時（Token 失效）時才能保留老師剛輸入的成績；寫入仍須先通過 Page::check()。
$values = Request::getArray('s', [], 'POST');
$base = json_decode(Request::getString('base', '', 'POST'), true);
try {
    $course = Access::course($id);
} catch (Failure $e) {
    Page::go('index.php', $e->getMessage());
}
try {
    switch (Page::op()) {
        case 'score_update':
            Page::check();
            // 表單最後一欄未送達代表被 max_input_vars 截斷，不可當成已儲存。
            if (!is_array($base) || Request::getString('complete', '', 'POST') !== '1') { throw Failure::of('form_truncated'); }
            $result = Gradebook::save($course, $values, $base);
            break;
        case 'score_import':
            Page::check();
            $result = Gradebook::save($course, Gradebook::fromSheet($course, Sheet::upload('file')), null);
            break;
        case 'score_export':
            Sheet::download(Gradebook::title($course), Gradebook::export($course));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
    if ($result && !$result['conflicts']) { Page::go('course.php?id=' . $id, Page::l('saved_count', $result['changed'])); }
    if ($result) {
        $error = Page::l('conflicts', $result['changed']) . "\n" . implode("\n", $result['conflicts']);
        $values = null;
    }
} catch (Failure $e) {
    $error = $e->getMessage();
}
Page::show('course', Gradebook::grid($course, $values, $base) + ['error' => $error, 'fresh' => true]);
