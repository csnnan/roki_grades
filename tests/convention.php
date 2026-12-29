<?php
// 靜態規範檢查（依 OpenSpec-XOOPS-convention.md；xoops-lint 不在本機時的替代）：php tests/convention.php
error_reporting(-1);
$m = __DIR__ . '/../rokigrades/'; $bad = $n = 0;
$ok = static function (string $rule, string $file, bool $pass, string $info = '') use (&$n, &$bad, $m) { $n++; if (!$pass) { $bad++; echo 'FAIL ', str_replace($m, '', $file), ": $rule $info\n"; } };
$defined = [];
foreach (['main', 'admin', 'modinfo'] as $f) {
    preg_match_all("/define\('(\w+)'/", file_get_contents($m . "language/tchinese_utf8/$f.php"), $x);
    foreach ($x[1] as $c) { $ok("常數重複 $c", $f, !isset($defined[$c])); $defined[$c] = $f; }
}
$entries = array_merge(glob($m . '*.php'), glob($m . 'admin/*.php'), glob($m . 'parent/*.php'));
foreach (array_merge($entries, glob($m . 'class/*.php'), glob($m . 'include/*.php'), glob($m . 'preloads/*.php')) as $f) {
    $code = '';
    foreach (token_get_all(file_get_contents($f)) as $t) { if (!is_array($t)) { $code .= $t; } elseif (!in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true)) { $code .= $t[1]; } }
    $class = str_contains($f, '/class/');
    $ok('硬寫中文', $f, !preg_match('/[\x{4e00}-\x{9fff}]/u', $code));
    $ok('輸出 HTML', $f, !preg_match('/[\'"]\s*<\/?(div|p|span|table|a|br|form|script|b)\b/i', $code));
    $ok('mysqli／PDO／可變變數', $f, !preg_match('/mysqli_|new\s+\\\\?PDO|\$\$\w/', $code));
    $ok('直接取用請求變數', $f, !preg_match('/\$_(GET|REQUEST)\b/', $code));
    if (basename($f) !== 'Sheet.php') { $ok('自行處理上傳', $f, !str_contains($code, '$_FILES')); }
    if ($class) {
        $ok('命名空間', $f, str_contains($code, 'namespace XoopsModules\\Rokigrades;'));
        $ok('非靜態方法', $f, !preg_match('/(public|private|protected)\s+function/', $code));
    } elseif (in_array($f, $entries, true) && !in_array(basename($f), ['header.php', 'menu.php', 'xoops_version.php'], true)) {
        $ok('入口含 SQL', $f, !preg_match('/xoopsDB|\bDb::|\bSELECT\b/', $code));
        $ok('入口不得定義函式', $f, !preg_match('/\bfunction\b|\bfn\(/', $code));
        // 每個寫入 case 必先 Page::check()
        preg_match_all("/((?:case '\w+':\s*)+)(.*?)break;/s", $code, $x, PREG_SET_ORDER);
        foreach ($x as [, $names, $body]) {
            $read = preg_match('/_(template|export|print)\'/', $names);
            $ok('寫入缺 Token 檢查', $f, $read || str_starts_with(trim($body), 'Page::check();'), $names);
        }
    }
    preg_match_all("/(?:Page::l|self::l|Failure::of)\('(\w+)'(?=[,)])/", $code, $x);
    foreach ($x[1] as $k) {
        $where = $defined['_MD_ROKIGRADES_' . strtoupper($k)] ?? $defined['_AM_ROKIGRADES_' . strtoupper($k)] ?? null;
        $ok("語言鍵 $k", $f, $where !== null && ($where === 'main' || str_contains($code, 'Page::allow(') || in_array(basename($f), ['Rights.php', 'Setup.php', 'Audit.php', 'Subjects.php', 'Notice.php', 'Catalog.php', 'Simulation.php'], true)), (string)$where);
    }
}
$listed = [];
preg_match_all("/'((?:op_|sub_)?rokigrades_\w+)'/", explode("['templates'] = [];", file_get_contents($m . 'xoops_version.php'))[1], $x); $listed = $x[1];
foreach (glob($m . 'templates/*.tpl') as $f) {
    $s = file_get_contents($f); $name = basename($f, '.tpl');
    $ok('未登錄於 xoops_version', $f, in_array($name, $listed, true));
    $ok('硬寫中文', $f, !preg_match('/[\x{4e00}-\x{9fff}]/u', $s));
    $ok('h1／h2', $f, !preg_match('/<h[12]\b/', $s));
    $ok('表格缺 caption／thead', $f, substr_count($s, '<table') === substr_count($s, '<caption style="caption-side: top;">') && substr_count($s, '<table') === substr_count($s, '<thead>'));
    $ok('th 缺 scope', $f, !preg_match('/<th(?![^>]*scope=)[\s>]/', $s));
    $ok('原生對話框或 javascript:', $f, !preg_match('/javascript:|confirm\(|alert\(|smarty\.session/', $s));
    $ok('按鈕缺 type', $f, !preg_match('/<button(?! type=)/', $s));
    $ok('非按鈕 onclick', $f, !preg_match('/<(?!button)\w+[^>]*onclick/', $s));
    foreach (explode('<form', $s) as $i => $form) { if ($i && str_contains(explode('>', $form)[0], 'post')) { $ok('POST 表單缺 Token', $f, str_contains(explode('</form>', $form)[0], '$rg_token')); } }
    preg_match_all('/<(?:input|select)\b(?:<\{.*?\}>|[^>])*>/', $s, $x);
    foreach ($x[0] as $tag) {
        if (str_contains($tag, 'type="hidden"')) { continue; }
        $label = str_contains($tag, 'aria-label=') || (preg_match('/ id="([\w-]+)"/', $tag, $id) && str_contains($s, 'for="' . $id[1] . '"'));
        $ok('欄位缺標籤', $f, $label, $tag);
    }
    preg_match_all('/smarty\.const\.(\w+)/', $s, $x);
    foreach ($x[1] as $c) { $ok("常數 $c", $f, isset($defined[$c]) && ($defined[$c] === 'main' || preg_match('/manage|slip|admin/', $name))); }
}
foreach (glob($m . 'templates/op_rokigrades_manage_*.tpl') as $f) {
    $page = $m . substr(basename($f, '.tpl'), strlen('op_rokigrades_manage_')) . '.php';
    $ok('管理頁未先核對權限', $page, is_file($page) && preg_match('/header\.php\';\s*(?:Page::allow\(\'\w+\'\)|Page::simulator\(\));/', file_get_contents($page)) === 1);
}
foreach (glob($m . 'parent/*.php') as $f) { $ok('家長頁不得使用網站身分', $f, !preg_match('/\bAccess\b|Simulation|Bindings|Rights|Page::allow/', file_get_contents($f)) && !preg_match('/xoopsUser\b(?!。)/', preg_replace('!/\*.*?\*/!s', '', file_get_contents($f)))); }
foreach ($listed as $name) { $ok('樣板不存在', $name, is_file($m . "templates/$name.tpl")); }
$ok('原生對話框', 'assets/confirm.js', !preg_match('/window\.(confirm|alert)|\b(?<!\.)(confirm|alert)\(/', file_get_contents($m . 'assets/confirm.js')));
echo "$n checks, $bad failed\n"; exit($bad ? 1 : 0);
