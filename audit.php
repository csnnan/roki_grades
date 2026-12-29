<?php
/** 異動紀錄，唯讀；篩選與搜尋都在伺服器端查全部資料。 */
use Xmf\Request;
use XoopsModules\Roki_grades\{Audit, Page};

require_once __DIR__ . '/header.php';
Page::allow('audit');
Page::manage('audit', Audit::get_all(Page::int('page'), Page::query('q', 60), Request::getCmd('kind', '', 'GET')));
