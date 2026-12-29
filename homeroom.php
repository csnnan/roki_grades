<?php
/** 導師班總表、匯出與全班學期成績單列印；段考的通知單見 notice.php。 */
use XoopsModules\Roki_grades\{Access, Failure, Gradebook, Page, Ranking, Sheet, Terms};

require_once __DIR__ . '/header.php';
try {
    $class = Access::homeroom(Page::int('id'));
    $term = Terms::get((int)$class['term_id']);
    $report = Gradebook::classReport($class, $term);
    $scopes = array_column(Ranking::scopes($report), null, 'id');
    $scope = $scopes[Page::int('scope')] ?? throw Failure::of('denied');
    $stats = Ranking::grade($term, (int)$class['grade']);
    $table = Ranking::table($report, $stats, $scope['id']);
    switch (Page::op()) {
        case 'report_print':
            Page::printable('print', ['cards' => Gradebook::cards($report, $stats)]);
            break;
        case 'report_export':
            Sheet::download($term['label'] . ' ' . $class['name'] . ' ' . $scope['name'], Ranking::export($table));
            break;
        case '':
            break;
        default:
            throw Failure::of('denied');
    }
} catch (Failure $e) {
    Page::go('index.php', $e->getMessage());
}
Page::show('homeroom', ['class' => $class, 'term' => $term, 'scopes' => array_values($scopes), 'scope' => $scope['id'], 'scope_name' => $scope['name'], 'table' => $table,
    // 導師依後台設定；非本班導師的管理者可看全部班級。
    'ranks' => Ranking::classes($report, $stats, $scope['id'], (int)$class['homeroom_uid'] === Access::uid() ? $term['rank_homeroom'] : 'all')]);
