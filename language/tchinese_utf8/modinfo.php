<?php
define('_MI_ROKIGRADES_NAME', '成績系統');
define('_MI_ROKIGRADES_DESC', '學期成績登錄、計算、補考及學生家長查詢');
define('_MI_ROKIGRADES_CLAIM', '綁定學生');
define('_MI_ROKIGRADES_NEED_TADTOOLS', '請先安裝 TadTools 模組，再安裝成績系統。');
define('_MI_ROKIGRADES_NEED_ZIP', '請先啟用 PHP 的 zip 擴充套件（匯入、匯出 XLSX 需要），再安裝成績系統。');
define('_MI_ROKIGRADES_PARTIAL_TABLES', '資料庫中只有部分成績系統資料表，請先由備份還原或自行移除後再安裝。');
define('_MI_ROKIGRADES_UPGRADE_FAILED', '成績系統資料表升級失敗，請保留現況並檢查資料庫權限。');
define('_MI_ROKIGRADES_SCHOOL_CODE', '學校代碼');
define('_MI_ROKIGRADES_SCHOOL_CODE_DESC', '六位數學校代碼。只有此校學生用臺南市 OpenID 登入時才會自動綁定；留空則不自動綁定。');
define('_MI_ROKIGRADES_SETTINGS', '成績設定');
define('_MI_ROKIGRADES_MASK_STUDENTS', '匯入學生時遮蔽姓名');
define('_MI_ROKIGRADES_MASK_TEACHERS', '匯入教師時遮蔽姓名');
define('_MI_ROKIGRADES_MASK_DESC', '開啟時只存遮蔽後的姓名（例如「王O明」）。與匯入頁上的勾選是同一個設定。');
