# 給 AI 與協作開發者

XOOPS 2.7 成績系統模組，PHP 8.3 以上，需要 TadTools。本檔適用所有 AI 工具，與使用者一律用正體中文溝通。

## 動手前先讀

- `docs/spec.md`：不變量（INV）、已定案的決定（§2）、實測陷阱（§3）。違反 INV 就是錯誤；規格沒寫的行為先問使用者，不要自行決定。
- `README.md`：安裝、學期流程、計分規則與權限。

## 版本

- 改版只把 `xoops_version.php` 版本號的第 3 碼加 1（1.10.1 → 1.10.2）。使用者特別說明時才動第 2 碼或第 1 碼。
- 新增資料表或欄位時，`sql/mysql.sql` 與 `class/Schema.php` 要一起改；升級必須可重複執行，不可改動既有成績。README 加上升級說明。

## 程式慣例

- 資料夾與 dirname 必須是 `roki_grades`，命名空間 `XoopsModules\Roki_grades`，語言常數 `_MD_`、`_AM_`、`_MI_ROKIGRADES_*`。
- 入口檔只負責流程，不寫 SQL、不定義函式；邏輯放 `class/`，一律靜態方法。SQL 只經由 `Db`，以 `?` 代入。
- 管理頁在載入資料前先呼叫 `Page::allow()`；每個寫入動作先呼叫 `Page::check()`（限 POST 並檢查 Token）。
- PHP 與樣板不寫中文，文字放 `language/tchinese_utf8/`。樣板輸出已由 `Page` 跳脫，不要重複跳脫或繞過。
- 新增樣板要登錄在 `xoops_version.php`。表單欄位要有標籤，表格要有 caption 與 scope。

## 不可以做

- 不可用 `users.name` 自動認定教師或學生身分；使用者能自行修改姓名，只能列為建議。
- 不可把真實姓名、學號、帳號、信箱、成績、學校代碼或主機資料寫進程式、文件、圖片、測試或提交訊息。
- 不可保存上傳的原始檔。
- 未經使用者同意，不可部署、推送或刪除資料。
