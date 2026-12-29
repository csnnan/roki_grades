<?php
// 僅載入本模組命名空間；不修改 XOOPS 核心。
spl_autoload_register(static function ($name) {
    $prefix = 'XoopsModules\\Roki_grades\\';
    if (strncmp($name, $prefix, strlen($prefix)) !== 0) { return; }
    $relative = substr($name, strlen($prefix));
    if (preg_match('/^[A-Za-z][A-Za-z0-9_]*$/D', $relative)) {
        $path = dirname(__DIR__) . '/class/' . $relative . '.php';
        if (is_file($path)) { require_once $path; }
    }
});
