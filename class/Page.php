<?php
namespace XoopsModules\Roki_grades;

use Xmf\Request;

/** 頁面共用：語系、Token、轉址與輸出。指派給樣板的字串一律先跳脫。 */
final class Page
{
    /** 需登入頁面的登入網址；空字串表示目前頁面不需登入。 */
    private static string $login = '';
    /** 目前身分的代號；送出前若已不同，不更換 Token。 */
    private static string $who = '';

    public static function l(string $key, ...$args): string
    {
        // 一般頁面用 _MD_，僅管理頁使用的用 _AM_（由 allow() 載入）。
        $text = $key;
        foreach (['_MD_ROKIGRADES_', '_AM_ROKIGRADES_'] as $prefix) {
            if (defined($prefix . strtoupper($key))) { $text = constant($prefix . strtoupper($key)); break; }
        }

        return $args ? vsprintf($text, $args) : $text;
    }

    /** 目前安裝的模組版本，取自 xoops_version.php。 */
    public static function version(): string
    {
        return (string)$GLOBALS['xoopsModule']->getInfo('version');
    }

    public static function url(string $path = ''): string
    {
        return XOOPS_URL . '/modules/roki_grades/' . $path;
    }

    /** assets 內最新的修改時間；只用模組版本時，同版本換檔後瀏覽器會繼續用快取的舊檔。 */
    private static function stamp(): int
    {
        return max(array_map('filemtime', glob(dirname(__DIR__) . '/assets/*')));
    }

    private static function asset(string $file): string
    {
        return self::url('assets/' . $file . '?v=' . self::stamp());
    }

    public static function requireLogin(): void
    {
        if (!Access::real()) { redirect_header(XOOPS_URL . '/user.php', 3, self::l('login_required')); exit; }
        self::alive(XOOPS_URL . '/user.php', Access::actor() . Simulation::key());
    }

    /** 通過登入檢查後呼叫：回應 assets/alive.js 送出前的查詢。自訂標頭只有同站腳本送得出來，故可附上新 Token。 */
    public static function alive(string $login, string $who): void
    {
        self::$login = $login;
        self::$who = $who;
        if (($_SERVER['HTTP_X_RG_ALIVE'] ?? '') === '') { return; }
        $GLOBALS['xoopsLogger']->activated = false;
        self::noStore();
        header('X-Rg-Token: ' . $GLOBALS['xoopsSecurity']->createToken());
        header('X-Rg-Who: ' . $who);
        http_response_code(204);
        exit;
    }

    /** 寫入型 op 開頭必呼叫：限 POST 且須帶有效的一次性 Token。 */
    public static function check(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { throw Failure::of('post_only'); }
        if (!$GLOBALS['xoopsSecurity']->check()) { throw Failure::of('token_expired'); }
    }

    /** 目前動作；POST 只認表單欄位，GET 只認網址參數。 */
    public static function op(): string
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { return Request::getCmd('op', '', 'GET'); }
        // 超過 post_max_size 時 PHP 會清空 $_POST，另給明確訊息。
        if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { throw Failure::of('file_large'); }
        $op = Request::getCmd('op', '', 'POST');
        if ($op === '') { throw Failure::of('denied'); }
        return $op;
    }

    /** 網址上的查詢文字，過長即截短。 */
    public static function query(string $name, int $length): string
    {
        return mb_substr(trim(Request::getString($name, '', 'GET')), 0, $length, 'UTF-8');
    }

    public static function int(string $name, string $from = 'GET'): int { return max(0, Request::getInt($name, 0, $from)); }
    public static function text(string $name, int $length): string
    {
        $value = trim(Request::getString($name, '', 'POST'));
        if (mb_strlen($value, 'UTF-8') > $length) { throw Failure::of('text_long', $length); }
        return $value;
    }

    /** 密碼原樣取用，不去除標籤與空白。 */
    public static function secret(string $name): string
    {
        return Request::getString($name, '', 'POST', Request::MASK_ALLOW_RAW | Request::MASK_NO_TRIM);
    }

    /** 帳號名稱 → uid；空白為 0。 */
    public static function account(string $uname): int
    {
        if ($uname === '') { return 0; }
        global $xoopsDB;
        $result = $xoopsDB->query('SELECT uid FROM ' . $xoopsDB->prefix('users') . ' WHERE uname=' . $xoopsDB->quote($uname) . ' AND level>0');
        $row = $xoopsDB->isResultSet($result) ? $xoopsDB->fetchRow($result) : false;
        if (!$row) { throw Failure::of('account_unknown', $uname); }
        return (int)$row[0];
    }

    /** 姓名完全相同的有效帳號。@return array 每列為 uid、uname、name */
    public static function people(array $names): array
    {
        global $xoopsDB;
        if (!$names) { return []; }
        $result = $xoopsDB->query('SELECT uid,uname,name FROM ' . $xoopsDB->prefix('users') . ' WHERE level>0 AND name IN (' . implode(',', array_map([$xoopsDB, 'quote'], $names)) . ') ORDER BY uid');
        $rows = [];
        while ($xoopsDB->isResultSet($result) && ($row = $xoopsDB->fetchArray($result))) { $rows[] = $row; }
        return $rows;
    }

    /** 有效帳號中，確實由 tad_login 以外部帳號登入過的；自行註冊的同名帳號不算。@return array<string,string> 小寫帳號 => 帳號 */
    public static function verified(array $unames): array
    {
        global $xoopsDB;
        if (!$unames || !is_object(xoops_getHandler('module')->getByDirname('tad_login'))) { return []; }
        $list = ' WHERE uname IN (' . implode(',', array_map([$xoopsDB, 'quote'], $unames)) . ')';
        // 分兩次查詢，避免兩個資料表的定序不同而無法合併。
        $found = [];
        foreach (['users' => ' AND level>0', 'tad_login_random_pass' => " AND random_pass<>''"] as $table => $more) {
            $result = $xoopsDB->query('SELECT uname FROM ' . $xoopsDB->prefix($table) . $list . $more);
            $found[$table] = [];
            while ($xoopsDB->isResultSet($result) && ($row = $xoopsDB->fetchRow($result))) { $found[$table][strtolower($row[0])] = $row[0]; }
        }
        return array_intersect_key($found['users'], $found['tad_login_random_pass']);
    }

    /** 帳號名稱符合 LIKE 樣式的 uid；沒有就是空陣列。 */
    public static function accounts(string $like): array
    {
        global $xoopsDB;
        $result = $xoopsDB->query('SELECT uid FROM ' . $xoopsDB->prefix('users') . ' WHERE uname LIKE ' . $xoopsDB->quote($like));
        $uids = [];
        while ($xoopsDB->isResultSet($result) && ($row = $xoopsDB->fetchRow($result))) { $uids[] = (int)$row[0]; }
        return $uids;
    }

    /** @param string $field uname 帳號或 name 姓名 @return array<int,string> uid => 帳號 */
    public static function names(array $uids, string $field = 'uname'): array
    {
        global $xoopsDB;
        $uids = array_filter(array_unique(array_map('intval', $uids)));
        if (!$uids) { return []; }
        $result = $xoopsDB->query('SELECT uid,' . ($field === 'name' ? 'name' : 'uname') . ' FROM ' . $xoopsDB->prefix('users') . ' WHERE uid IN (' . implode(',', $uids) . ')');
        $names = [];
        while ($xoopsDB->isResultSet($result) && ($row = $xoopsDB->fetchRow($result))) { $names[(int)$row[0]] = $row[1]; }
        return $names;
    }

    public static function go(string $path, string $message): void
    {
        // 訊息會暫存於 utf8 的核心工作階段；罕用字改用字元實體，否則整筆寫入失敗。
        redirect_header(self::url($path), 2, mb_encode_numericentity(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'), [0x10000, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8'));
        exit;
    }

    /** 匯入結果：有需要核對的項目時留在本頁列出來，否則轉回清單。@param array $done text、notes */
    public static function report(string $path, array $done): array
    {
        if (!$done['notes']) { self::go($path, $done['text']); }
        return $done;
    }

    private static function escape($value)
    {
        if (is_array($value)) { return array_map([self::class, 'escape'], $value); }
        return is_string($value) ? htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : $value;
    }

    /** 送出失敗時要填回表單的原始輸入；密碼欄位與 Token 不得回到頁面，新增密碼欄位時要加進來。fresh 代表頁面須顯示最新資料，不還原。 */
    private static function old(array $data): string
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($data['error'] ?? '') === '' || !empty($data['fresh'])) { return ''; }
        $fields = array_filter(explode('&', (string)file_get_contents('php://input')),
            static fn($pair) => !in_array(urldecode(explode('=', $pair, 2)[0]), ['password', 'current', 'again', 'XOOPS_TOKEN_REQUEST'], true));
        return implode('&', $fields);
    }

    /** 送出失敗的動作；空字串表示不是送出失敗。keep.js 據此找到表單。 */
    private static function failed(array $data): string
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($data['error'] ?? '') !== '' ? Request::getCmd('op', '', 'POST') : '';
    }

    /** 瀏覽器標題，未跳脫。成績單不含學生姓名，以免留在共用電腦的瀏覽紀錄。 */
    private static function title(string $template, array $data): string
    {
        $name = match ($template) {
            'home' => self::l('home'),
            'card' => self::l('card') . ' ' . $data['card']['term'],
            'course' => $data['title'],
            'homeroom' => $data['term']['label'] . ' ' . $data['class']['name'],
            'claim' => self::l('claim'),
            'parent_claim' => self::l('parent_add'),
            'parent_password' => self::l('parent_change'),
            'parent_register' => self::l('parent_register'),
            'parent_login', 'parent_home' => self::l('parent_title'),
            'manage_bindings' => self::l('feature_bind'),
            default => self::l('feature_' . substr($template, strlen('manage_'))),
        };
        return $name . ' - ' . self::l('title');
    }

    private static function assign($tpl, array $data): void
    {
        $tpl->assign('rg', self::escape($data));
        $tpl->assign('rg_old', self::escape(self::old($data)));
        $tpl->assign('rg_op', self::failed($data));
        $tpl->assign('rg_field', Failure::field((string)($data['error'] ?? '')));
        $tpl->assign('rg_login', self::$login);
        $tpl->assign('rg_who', self::$who);
        $tpl->assign('rg_base', self::url());
        $tpl->assign('rg_version', self::version());
        $tpl->assign('rg_stamp', self::stamp());
        $tpl->assign('rg_token', $GLOBALS['xoopsSecurity']->getTokenHTML());
    }

    /** 需二次確認的表單所用的 TadTools SweetAlert。 */
    private static function confirmAssets($theme): void
    {
        $theme->addStylesheet('modules/tadtools/sweet-alert/sweet-alert.css');
        $theme->addScript('modules/tadtools/sweet-alert/sweet-alert.js');
        $theme->addScript(self::asset('confirm.js'));
    }

    /** 核心 footer.php 會在輸出前改寫 Cache-Control，因此等到標頭真正送出時才設定。 */
    private static function noStore(): void
    {
        header_register_callback(static function () {
            header('Cache-Control: private, no-store');
            header('Referrer-Policy: same-origin');
            // 核心在頁面送達後才寫入工作階段；先寫入，使用者立刻送出時 Token 才不會還沒存好。整頁此時已組好，不會再產生 Token。
            session_write_close();
        });
    }

    public static function show(string $template, array $data): void
    {
        global $xoopsTpl, $xoTheme, $xoopsConfig, $xoopsUser, $xoopsModule, $xoopsOption, $xoopsLogger, $xoopsUserIsAdmin, $xoopsRequestUri;
        $GLOBALS['xoopsOption']['template_main'] = 'roki_grades_index.tpl';
        $GLOBALS['xoopsOption']['xoops_pagetitle'] = self::escape(self::title($template, $data));
        $data['now_op'] = $template;
        // 家長頁有自己的標題。
        // 家長頁的身分與網站帳號無關，不受模擬影響。
        $data['titled'] = !str_starts_with($template, 'parent_') && ($data['dir'] ?? '') !== 'parent/';
        $data['simulating'] = $data['titled'] ? Simulation::banner() : [];
        // 個資頁面不可使用以群組為鍵的模組快取，否則同群組家長會看到彼此資料。
        $GLOBALS['xoopsConfig']['module_cache'][(int)$xoopsModule->getVar('mid')] = 0;
        require XOOPS_ROOT_PATH . '/header.php';
        self::noStore();
        $xoTheme->addStylesheet(self::asset('grades.css'));
        if (self::failed($data) !== '') { $xoTheme->addScript(self::asset('keep.js')); }
        if (self::$login !== '') { $xoTheme->addScript(self::asset('alive.js')); }
        if ($template === 'course') { $xoTheme->addScript(self::asset('entry.js')); }
        if ($template === 'home' || str_starts_with($template, 'manage_')) { $xoTheme->addScript(self::asset('filter.js')); }
        if (str_starts_with($template, 'manage_')) { self::confirmAssets($xoTheme); }
        self::assign($GLOBALS['xoopsTpl'], $data);
        require XOOPS_ROOT_PATH . '/footer.php';
        exit;
    }

    /** 前台管理頁的入口：先核對權限，再載入管理用語言檔。 */
    public static function allow(string $feature): void
    {
        try { Rights::required($feature); } catch (Failure $e) { self::go('index.php', $e->getMessage()); }
        xoops_loadLanguage('admin', 'roki_grades');
    }

    /** 身分模擬頁的入口；看登入者本人的權限，模擬中也能回來切換或結束。 */
    public static function simulator(): void
    {
        if (!Simulation::allowed()) { self::go('index.php', self::l('denied')); }
        xoops_loadLanguage('admin', 'roki_grades');
    }

    /** 前台管理頁；選單只列出目前帳號可用的功能。 */
    public static function manage(string $template, array $data): void
    {
        $can = Rights::mine();
        $menu = Rights::menu($can, $template === 'bindings' ? 'bind' : $template);
        self::show('manage_' . $template, ['can' => $can, 'owner' => Access::owns(Access::user()), 'menu' => $menu, 'guide' => Terms::guide($template, $data['term'] ?? null, $menu)] + $data);
    }

    /** 站台後台頁面；入口須先載入 cp_header.php。 */
    public static function backend(string $template, array $data): void
    {
        require_once XOOPS_ROOT_PATH . '/class/template.php';
        self::noStore();
        xoops_cp_header();
        $GLOBALS['xoTheme']->addStylesheet(self::asset('grades.css'));
        if (self::failed($data) !== '') { $GLOBALS['xoTheme']->addScript(self::asset('keep.js')); }
        if (self::$login !== '') { $GLOBALS['xoTheme']->addScript(self::asset('alive.js')); }
        $tpl = new \XoopsTpl();
        self::assign($tpl, $data + ['simulating' => Simulation::banner()]);
        $tpl->display('db:op_roki_grades_admin_' . $template . '.tpl');
        xoops_cp_footer();
        exit;
    }

    /** 列印用獨立頁面，不載入佈景。 */
    public static function printable(string $template, array $data): void
    {
        self::noStore();
        header('Content-Type: text/html; charset=UTF-8');
        require_once XOOPS_ROOT_PATH . '/class/template.php';
        $GLOBALS['xoopsLogger']->activated = false;
        $tpl = new \XoopsTpl();
        self::assign($tpl, $data);
        $tpl->display('db:roki_grades_' . $template . '.tpl');
        exit;
    }
}
